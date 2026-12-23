<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Project;
use App\Models\ProjectBoardColumn;
use App\Models\ProjectMember;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $projects = Project::with(['organization', 'unit', 'pic', 'members', 'projectTickets.ticket', 'projectTickets.column'])
            ->forUser($user)
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('organization_id'), fn ($q, $o) => $q->where('organization_id', $o))
            ->when($request->string('search')->trim()->value(), fn ($q, $s) => $q->where(fn ($sub) => $sub->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%")))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $organizations = Organization::when(! $user->isSuperAdmin(), fn ($q) => $q->whereIn('id', $user->organizationIds()))->orderBy('name')->get();

        return view('admin.projects.index', compact('projects', 'organizations'));
    }

    public function create()
    {
        Gate::authorize('create', Project::class);
        $user = auth()->user();
        $organizations = Organization::with('units')->when(! $user->isSuperAdmin(), fn ($q) => $q->whereIn('id', $user->organizationIds()))->orderBy('name')->get();
        $users = User::where('is_active', true)->orderBy('name')->get();

        return view('admin.projects.create', compact('organizations', 'users'));
    }

    public function store(Request $request, ProjectService $projectService)
    {
        Gate::authorize('create', Project::class);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'code' => ['nullable', 'string', 'max:40', 'unique:projects,code'],
            'description' => ['nullable', 'string', 'max:3000'],
            'organization_id' => ['required', 'exists:organizations,id'],
            'organization_unit_id' => ['nullable', 'exists:organization_units,id'],
            'pic_id' => ['nullable', 'exists:users,id'],
            'priority' => ['required', 'in:LOW,MEDIUM,HIGH,CRITICAL'],
            'status' => ['required', 'in:' . implode(',', array_keys(Project::STATUSES))],
            'start_date' => ['nullable', 'date'],
            'target_completion_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        if (! auth()->user()->isSuperAdmin() && ! auth()->user()->belongsToOrganization((int) $validated['organization_id'])) {
            abort(403);
        }

        $project = $projectService->createProject($validated, auth()->user());

        return redirect()->route('admin.projects.show', $project)->with('success', 'Proyek berhasil dibuat beserta Kanban Board.');
    }

    public function show(Project $project)
    {
        Gate::authorize('view', $project);
        $project->load([
            'organization', 'unit', 'pic',
            'members.user',
            'projectTickets.ticket.technician',
            'projectTickets.ticket.pic',
            'projectTickets.column',
            'activities.user',
            'defaultBoard.columns',
        ]);

        $progress = $project->calculateProgress();
        $availableTickets = Ticket::where('organization_id', $project->organization_id)
            ->whereDoesntHave('projectLinks', fn ($q) => $q->where('is_active', true))
            ->latest()
            ->limit(50)
            ->get();

        $orgUsers = User::whereHas('organizations', fn ($q) => $q->where('organizations.id', $project->organization_id))
            ->orWhere('default_organization_id', $project->organization_id)
            ->orderBy('name')->get();

        return view('admin.projects.show', compact('project', 'progress', 'availableTickets', 'orgUsers'));
    }

    public function board(Project $project, Request $request)
    {
        Gate::authorize('view', $project);
        $project->load(['organization', 'pic', 'defaultBoard.columns']);
        $board = $project->defaultBoard;

        $links = $project->projectTickets()
            ->with(['ticket.unit', 'ticket.pic', 'ticket.technician', 'ticket.slaRecord', 'column'])
            ->get();

        if ($search = $request->string('search')->trim()->value()) {
            $needle = strtolower($search);
            $links = $links->filter(fn ($l) => str_contains(strtolower($l->ticket->title), $needle) || str_contains(strtolower($l->ticket->ticket_number), $needle));
        }
        if ($priority = $request->input('priority')) {
            $links = $links->filter(fn ($l) => $l->ticket->priority === $priority);
        }

        $cardsByColumn = $board->columns->mapWithKeys(function ($col) use ($links) {
            return [$col->id => $links->where('project_board_column_id', $col->id)->sortBy('board_position')->values()];
        });

        $availableTickets = Ticket::where('organization_id', $project->organization_id)
            ->whereDoesntHave('projectLinks', fn ($q) => $q->where('is_active', true))
            ->latest()->limit(30)->get();

        return view('admin.projects.board', compact('project', 'board', 'cardsByColumn', 'availableTickets'));
    }

    public function moveCard(Request $request, Project $project, ProjectService $projectService)
    {
        Gate::authorize('moveCard', $project);
        $validated = $request->validate([
            'ticket_id' => ['required', 'exists:tickets,id'],
            'column_id' => ['required', 'exists:project_board_columns,id'],
            'position' => ['nullable', 'integer', 'min:0'],
            'blocked_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $ticket = Ticket::findOrFail($validated['ticket_id']);
        $column = ProjectBoardColumn::with('board')->findOrFail($validated['column_id']);

        try {
            $link = $projectService->moveCard($project, $ticket, $column, (int) ($validated['position'] ?? 0), auth()->user(), $validated['blocked_reason'] ?? null);
            return response()->json([
                'ok' => true,
                'column_code' => $link->column->code,
                'ticket_status' => $link->ticket->status,
                'progress' => $project->fresh()->calculateProgress(),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function addTicket(Request $request, Project $project, ProjectService $projectService)
    {
        Gate::authorize('update', $project);
        $validated = $request->validate(['ticket_id' => ['required', 'exists:tickets,id']]);
        $ticket = Ticket::findOrFail($validated['ticket_id']);

        try {
            $projectService->addTicket($project, $ticket, auth()->user());
            return back()->with('success', "Tiket {$ticket->ticket_number} ditambahkan ke proyek.");
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['ticket_id' => $e->getMessage()]);
        }
    }

    public function removeTicket(Project $project, Ticket $ticket, ProjectService $projectService)
    {
        Gate::authorize('update', $project);
        $projectService->removeTicket($project, $ticket, auth()->user());

        return back()->with('success', "Tiket {$ticket->ticket_number} dikeluarkan dari proyek.");
    }

    public function addMember(Request $request, Project $project)
    {
        Gate::authorize('update', $project);
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'member_role' => ['required', 'in:PIC,COORDINATOR,TECHNICIAN,OBSERVER'],
        ]);

        ProjectMember::updateOrCreate(
            ['project_id' => $project->id, 'user_id' => $validated['user_id']],
            ['member_role' => $validated['member_role'], 'joined_at' => now()]
        );

        return back()->with('success', 'Anggota proyek berhasil ditambahkan.');
    }

    public function reports(Project $project)
    {
        Gate::authorize('view', $project);
        $project->load([
            'organization', 'pic', 'members.user',
            'projectTickets.ticket.technician', 'projectTickets.ticket.unit', 'projectTickets.column',
            'activities.user', 'progressReports.generator',
        ]);

        $progress = $project->calculateProgress();

        return view('admin.projects.reports', compact('project', 'progress'));
    }

    public function exportReportCsv(Project $project): StreamedResponse
    {
        Gate::authorize('view', $project);
        $project->load(['projectTickets.ticket.technician', 'projectTickets.column']);

        return response()->streamDownload(function () use ($project) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Ticket Number', 'Title', 'Priority', 'Workflow Status', 'Kanban Column', 'Technician', 'Due Date', 'Blocked Reason']);
            foreach ($project->projectTickets as $link) {
                $t = $link->ticket;
                fputcsv($out, [
                    $t?->ticket_number,
                    $t?->title,
                    $t?->priority,
                    $t?->status,
                    $link->column?->code,
                    $t?->technician?->name ?? '-',
                    $t?->due_at?->timezone('Asia/Makassar')->format('Y-m-d H:i') ?? '-',
                    $link->blocked_reason ?? '',
                ]);
            }
            fclose($out);
        }, "project-{$project->code}-report.csv", ['Content-Type' => 'text/csv']);
    }
}
