<?php

namespace App\Http\Controllers\Executive;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Ticket;
use App\Services\KpiService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, KpiService $kpiService)
    {
        $user = auth()->user();
        $orgIds = $user->isSuperAdmin() ? null : $user->organizationIds();
        $period = $request->input('period', 'all');
        $filters = ['period' => $period];

        $summary = $kpiService->calculateSummary($filters, $orgIds);
        $orgLeaderboard = $kpiService->organizationLeaderboard($filters, $orgIds);
        $techLeaderboard = $kpiService->technicianLeaderboard($filters, $orgIds);

        $projects = Project::with(['organization', 'pic', 'projectTickets.ticket', 'projectTickets.column'])
            ->forUser($user)
            ->get();

        $projectStats = [
            'active' => $projects->where('status', 'ACTIVE')->count(),
            'completed' => $projects->where('status', 'COMPLETED')->count(),
            'delayed' => $projects->filter(fn (Project $p) => $p->isDelayed())->count(),
            'total' => $projects->count(),
        ];

        $criticalTickets = Ticket::with(['organization', 'technician', 'slaRecord'])
            ->forUser($user)
            ->where('priority', 'CRITICAL')
            ->where('status', '!=', Ticket::STATUS_DONE)
            ->latest()
            ->limit(6)
            ->get();

        $projectProgressItems = $projects->take(6)->map(fn (Project $p) => [
            'project' => $p,
            'progress' => $p->calculateProgress(),
        ]);

        return view('executive.dashboard', compact(
            'summary', 'orgLeaderboard', 'techLeaderboard',
            'projectStats', 'criticalTickets', 'projectProgressItems',
            'period', 'kpiService'
        ));
    }
}
