<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Services\KpiService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerformanceController extends Controller
{
    public function index(Request $request, KpiService $kpiService)
    {
        $user = auth()->user();
        $orgIds = $user->isSuperAdmin() ? null : $user->organizationIds();
        $filters = $request->only(['period', 'from', 'to', 'organization_id', 'priority', 'category_id']);
        $filters['period'] = $filters['period'] ?? 'all';

        $summary = $kpiService->calculateSummary($filters, $orgIds);
        $orgLeaderboard = $kpiService->organizationLeaderboard($filters, $orgIds);
        $techLeaderboard = $kpiService->technicianLeaderboard($filters, $orgIds);
        $adminMetrics = $kpiService->adminMetrics($orgIds);

        $organizations = Organization::when($orgIds !== null, fn ($q) => $q->whereIn('id', $orgIds))->orderBy('name')->get();
        $categories = TicketCategory::where('is_active', true)->orderBy('name')->get();

        return view('admin.performance.index', compact(
            'summary', 'orgLeaderboard', 'techLeaderboard', 'adminMetrics',
            'organizations', 'categories', 'filters', 'kpiService'
        ));
    }

    public function organizations(Request $request, KpiService $kpiService)
    {
        $user = auth()->user();
        $orgIds = $user->isSuperAdmin() ? null : $user->organizationIds();
        $filters = $request->only(['period', 'from', 'to', 'organization_id']);
        $filters['period'] = $filters['period'] ?? 'all';
        $rows = $kpiService->organizationLeaderboard($filters, $orgIds);

        return view('admin.performance.organizations', compact('rows', 'filters', 'kpiService'));
    }

    public function technicians(Request $request, KpiService $kpiService)
    {
        $user = auth()->user();
        $orgIds = $user->isSuperAdmin() ? null : $user->organizationIds();
        $filters = $request->only(['period', 'from', 'to', 'organization_id']);
        $filters['period'] = $filters['period'] ?? 'all';
        $rows = $kpiService->technicianLeaderboard($filters, $orgIds);
        $picRows = $kpiService->picLeaderboard($filters, $orgIds);

        return view('admin.performance.technicians', compact('rows', 'picRows', 'filters', 'kpiService'));
    }

    public function projects(Request $request)
    {
        $user = auth()->user();
        $projects = Project::with(['organization', 'pic', 'projectTickets.ticket', 'projectTickets.column'])
            ->forUser($user)
            ->orderBy('name')
            ->get()
            ->map(fn (Project $p) => ['project' => $p, 'progress' => $p->calculateProgress()]);

        return view('admin.performance.projects', compact('projects'));
    }

    public function reports(Request $request, KpiService $kpiService)
    {
        $user = auth()->user();
        $orgIds = $user->isSuperAdmin() ? null : $user->organizationIds();
        $organizations = Organization::when($orgIds !== null, fn ($q) => $q->whereIn('id', $orgIds))->orderBy('name')->get();
        $filters = $request->only(['period', 'from', 'to', 'organization_id', 'status', 'type']);
        $filters['period'] = $filters['period'] ?? 'all';

        $tickets = $kpiService->buildTicketQuery($filters, $orgIds)
            ->with(['organization', 'technician', 'slaRecord', 'rating'])
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('type'), fn ($q, $t) => $q->where('type', $t))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.performance.reports', compact('tickets', 'organizations', 'filters', 'kpiService'));
    }

    public function exportCsv(Request $request, KpiService $kpiService): StreamedResponse
    {
        $user = auth()->user();
        $orgIds = $user->isSuperAdmin() ? null : $user->organizationIds();
        $filters = $request->only(['period', 'from', 'to', 'organization_id', 'status', 'type']);
        $filters['period'] = $filters['period'] ?? 'all';
        $reportType = $request->input('report', 'tickets');

        $filename = "nexus-{$reportType}-report-" . now('Asia/Makassar')->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($reportType, $filters, $orgIds, $kpiService, $request) {
            $out = fopen('php://output', 'w');

            if ($reportType === 'organizations') {
                fputcsv($out, ['Organization', 'Type', 'Total Tickets', 'Completed', 'Active', 'Completion Rate (%)', 'SLA Compliance (%)', 'Avg Response (min)', 'Avg Resolution (min)', 'Reopen Rate (%)', 'Avg Rating']);
                foreach ($kpiService->organizationLeaderboard($filters, $orgIds) as $row) {
                    fputcsv($out, [
                        $row['organization']->name, $row['organization']->type,
                        $row['total_tickets'], $row['completed_tickets'], $row['active_tickets'],
                        $row['completion_rate'], $row['sla_compliance'],
                        $row['avg_response_minutes'], $row['avg_resolution_minutes'],
                        $row['reopen_rate'], $row['avg_rating'],
                    ]);
                }
            } elseif ($reportType === 'technicians') {
                fputcsv($out, ['Technician', 'Assigned', 'Completed', 'Active Workload', 'SLA Compliance (%)', 'Avg Response (min)', 'Avg Resolution (min)', 'Reopened', 'Avg Rating']);
                foreach ($kpiService->technicianLeaderboard($filters, $orgIds) as $row) {
                    fputcsv($out, [
                        $row['technician']->name, $row['total_tickets'], $row['completed_tickets'],
                        $row['active_workload'], $row['sla_compliance'],
                        $row['avg_response_minutes'], $row['avg_resolution_minutes'],
                        $row['reopened_tickets'], $row['avg_rating'],
                    ]);
                }
            } else {
                fputcsv($out, ['Ticket Number', 'Organization', 'Type', 'Priority', 'Status', 'Reporter', 'Title', 'Location', 'Technician', 'SLA Status', 'Rating', 'Created At', 'Completed At']);
                $tickets = $kpiService->buildTicketQuery($filters, $orgIds)
                    ->with(['organization', 'technician', 'slaRecord', 'rating'])
                    ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
                    ->when($request->input('type'), fn ($q, $t) => $q->where('type', $t))
                    ->latest()->get();

                foreach ($tickets as $t) {
                    fputcsv($out, [
                        $t->ticket_number, $t->organization?->name, $t->type, $t->priority, $t->status,
                        $t->reporter_name, $t->title, $t->location, $t->technician?->name ?? '-',
                        $t->slaRecord?->sla_status ?? '-', $t->rating?->overall_rating ?? '-',
                        $t->created_at?->timezone('Asia/Makassar')->format('Y-m-d H:i'),
                        $t->completed_at?->timezone('Asia/Makassar')->format('Y-m-d H:i') ?? '-',
                    ]);
                }
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
