<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Project;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketComment;
use App\Models\User;
use App\Services\KpiService;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function index(KpiService $kpiService)
    {
        $user = auth()->user();
        $orgIds = $user->isSuperAdmin() ? null : $user->organizationIds();

        $summary = $kpiService->calculateSummary(['period' => 'all'], $orgIds);
        $adminMetrics = $kpiService->adminMetrics($orgIds);

        $recentTickets = Ticket::with(['organization', 'category', 'technician', 'slaRecord'])
            ->forUser($user)
            ->latest()
            ->limit(8)
            ->get();

        $activeProjects = Project::with(['organization', 'pic', 'projectTickets.ticket', 'projectTickets.column'])
            ->forUser($user)
            ->whereIn('status', ['ACTIVE', 'PLANNED'])
            ->latest()
            ->limit(5)
            ->get();

        $statusCounts = [
            'OPEN' => $summary['open_tickets'],
            'IN_PROGRESS' => $summary['in_progress_tickets'],
            'IN_REVIEW' => $summary['in_review_tickets'],
            'DONE' => $summary['completed_tickets'],
        ];

        $unreadNotifications = $user->unreadNotifications()->latest()->limit(5)->get();

        return view('admin.dashboard', compact(
            'summary',
            'adminMetrics',
            'recentTickets',
            'activeProjects',
            'statusCounts',
            'unreadNotifications',
            'kpiService'
        ));
    }

    public function tickets(Request $request)
    {
        $user = auth()->user();
        $query = Ticket::with(['organization', 'unit', 'category', 'pic', 'technician', 'slaRecord'])
            ->forUser($user);

        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('reporter_name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($priority = $request->input('priority')) {
            $query->where('priority', $priority);
        }
        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }
        if ($orgId = $request->input('organization_id')) {
            $query->where('organization_id', $orgId);
        }

        $tickets = $query->latest()->paginate(15)->withQueryString();
        $organizations = Organization::when(! $user->isSuperAdmin(), fn ($q) => $q->whereIn('id', $user->organizationIds()))
            ->orderBy('name')->get();

        return view('admin.tickets.index', compact('tickets', 'organizations'));
    }

    public function showTicket(Ticket $ticket, KpiService $kpiService)
    {
        Gate::authorize('view', $ticket);
        $ticket->load([
            'organization.units',
            'unit',
            'category',
            'pic',
            'technician',
            'verifier',
            'slaRecord.policy',
            'rating',
            'assignments.technician',
            'assignments.pic',
            'assignments.assignedBy',
            'assignments.unit',
            'statusHistories',
            'comments.user',
            'attachments',
            'reviews.actor',
            'activeProjectLink.project',
        ]);

        $categories = TicketCategory::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $ticket->organization_id))
            ->orderBy('name')->get();

        $orgUsers = User::whereHas('organizations', fn ($q) => $q->where('organizations.id', $ticket->organization_id))
            ->orWhere('default_organization_id', $ticket->organization_id)
            ->with('roles')
            ->orderBy('name')->get();

        $technicians = $orgUsers->filter(fn (User $u) => $u->hasRole([Role::TECHNICIAN, Role::PIC, Role::ORG_ADMIN], $ticket->organization_id));
        $pics = $orgUsers->filter(fn (User $u) => $u->hasRole([Role::PIC, Role::ORG_ADMIN, Role::DISPATCHER], $ticket->organization_id));

        return view('admin.tickets.show', compact('ticket', 'categories', 'technicians', 'pics', 'kpiService'));
    }

    public function verifyTicket(Request $request, Ticket $ticket, TicketService $ticketService)
    {
        Gate::authorize('manage', $ticket);
        $validated = $request->validate([
            'priority' => ['required', 'in:LOW,MEDIUM,HIGH,CRITICAL'],
            'ticket_category_id' => ['nullable', 'exists:ticket_categories,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $ticketService->verify($ticket, auth()->user(), $validated['priority'], $validated['ticket_category_id'] ?? null, $validated['notes'] ?? null);

        return back()->with('success', 'Tiket berhasil diverifikasi.');
    }

    public function rejectTicket(Request $request, Ticket $ticket, TicketService $ticketService)
    {
        Gate::authorize('manage', $ticket);
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        $ticketService->reject($ticket, auth()->user(), $validated['reason']);

        return back()->with('success', 'Tiket ditolak dan alasan telah dicatat.');
    }

    public function assignTicket(Request $request, Ticket $ticket, TicketService $ticketService)
    {
        Gate::authorize('manage', $ticket);
        $validated = $request->validate([
            'organization_unit_id' => ['nullable', 'exists:organization_units,id'],
            'pic_id' => ['nullable', 'exists:users,id'],
            'technician_id' => ['nullable', 'exists:users,id'],
            'work_instructions' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $ticketService->assign($ticket, auth()->user(), $validated);

        return back()->with('success', 'Penugasan tiket berhasil disimpan.');
    }

    public function approveTicket(Request $request, Ticket $ticket, TicketService $ticketService)
    {
        Gate::authorize('manage', $ticket);
        $validated = $request->validate(['notes' => ['nullable', 'string', 'max:1000']]);
        $ticketService->approveCompletion($ticket, 'ADMIN', auth()->user(), $validated['notes'] ?? null);

        return back()->with('success', 'Tiket berhasil disetujui dan ditutup (DONE).');
    }

    public function commentTicket(Request $request, Ticket $ticket)
    {
        Gate::authorize('view', $ticket);
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'visibility' => ['required', 'in:PUBLIC,INTERNAL'],
        ]);

        TicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => auth()->id(),
            'author_name' => auth()->user()->name,
            'author_role' => 'STAFF',
            'visibility' => $validated['visibility'],
            'body' => $validated['body'],
        ]);

        return back()->with('success', 'Catatan berhasil ditambahkan.');
    }

    public function markNotificationsRead()
    {
        auth()->user()->unreadNotifications->markAsRead();
        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
