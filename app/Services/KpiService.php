<?php

namespace App\Services;

use App\Models\CustomerRating;
use App\Models\Organization;
use App\Models\Project;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class KpiService
{
    public function resolvePeriod(string $period = 'this_month', ?string $from = null, ?string $to = null): array
    {
        $now = now('Asia/Makassar');

        return match ($period) {
            'today' => [$now->copy()->startOfDay()->utc(), $now->copy()->endOfDay()->utc()],
            'this_week' => [$now->copy()->startOfWeek()->utc(), $now->copy()->endOfWeek()->utc()],
            'this_year' => [$now->copy()->startOfYear()->utc(), $now->copy()->endOfYear()->utc()],
            'custom' => [
                $from ? Carbon::parse($from, 'Asia/Makassar')->startOfDay()->utc() : $now->copy()->startOfMonth()->utc(),
                $to ? Carbon::parse($to, 'Asia/Makassar')->endOfDay()->utc() : $now->copy()->endOfDay()->utc(),
            ],
            'all' => [Carbon::create(2020, 1, 1)->utc(), $now->copy()->endOfDay()->utc()],
            default => [$now->copy()->startOfMonth()->utc(), $now->copy()->endOfMonth()->utc()],
        };
    }

    public function buildTicketQuery(array $filters, ?array $allowedOrgIds = null): Builder
    {
        [$start, $end] = $this->resolvePeriod($filters['period'] ?? 'all', $filters['from'] ?? null, $filters['to'] ?? null);

        $query = Ticket::query()->whereBetween('created_at', [$start, $end]);

        if ($allowedOrgIds !== null) {
            $query->whereIn('organization_id', $allowedOrgIds);
        }
        if (! empty($filters['organization_id'])) {
            $query->where('organization_id', $filters['organization_id']);
        }
        if (! empty($filters['department_id'])) {
            $query->where('organization_unit_id', $filters['department_id']);
        }
        if (! empty($filters['category_id'])) {
            $query->where('ticket_category_id', $filters['category_id']);
        }
        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }
        if (! empty($filters['technician_id'])) {
            $query->where('current_technician_id', $filters['technician_id']);
        }
        if (! empty($filters['pic_id'])) {
            $query->where('current_pic_id', $filters['pic_id']);
        }

        return $query;
    }

    public function calculateSummary(array $filters = [], ?array $allowedOrgIds = null): array
    {
        $tickets = $this->buildTicketQuery($filters, $allowedOrgIds)
            ->with(['slaRecord', 'rating'])
            ->get();

        return $this->computeFromCollection($tickets);
    }

    public function computeFromCollection(Collection $tickets): array
    {
        $total = $tickets->count();
        $completed = $tickets->where('status', Ticket::STATUS_DONE)->count();
        $open = $tickets->where('status', Ticket::STATUS_OPEN)->count();
        $inProgress = $tickets->where('status', Ticket::STATUS_IN_PROGRESS)->count();
        $inReview = $tickets->where('status', Ticket::STATUS_IN_REVIEW)->count();
        $active = $open + $inProgress + $inReview;

        // Completion Rate = Completed Tickets / Eligible Tickets x 100%
        $eligibleTickets = $tickets->whereNull('rejected_at')->count();
        $completionRate = $eligibleTickets > 0 ? round(($completed / $eligibleTickets) * 100, 1) : 0.0;

        // SLA Compliance = Tickets Meeting SLA / Tickets With Matured SLA x 100%
        $maturedSla = $tickets->filter(function (Ticket $t) {
            return $t->slaRecord && $t->slaRecord->resolution_due_at !== null
                && ($t->status === Ticket::STATUS_DONE || $t->slaRecord->resolution_due_at->isPast());
        });
        $slaMetCount = $maturedSla->filter(fn (Ticket $t) => $t->slaRecord->resolution_met === true)->count();
        $slaMaturedCount = $maturedSla->count();
        $slaCompliance = $slaMaturedCount > 0 ? round(($slaMetCount / $slaMaturedCount) * 100, 1) : 0.0;

        // Average Response Time = Total First Response Duration / Tickets With First Response
        $withResponse = $tickets->whereNotNull('first_response_at');
        $avgResponseMinutes = $withResponse->count() > 0
            ? round($withResponse->avg(fn (Ticket $t) => max(0, $t->created_at->diffInMinutes($t->first_response_at))), 1)
            : 0.0;

        // Average Resolution Time = Total Resolution Duration / Completed Tickets
        $completedTickets = $tickets->where('status', Ticket::STATUS_DONE)->whereNotNull('completed_at');
        $avgResolutionMinutes = $completedTickets->count() > 0
            ? round($completedTickets->avg(fn (Ticket $t) => max(0, $t->created_at->diffInMinutes($t->completed_at))), 1)
            : 0.0;

        // Overdue Rate
        $overdueCount = $tickets->filter(fn (Ticket $t) => $t->isOverdue())->count();
        $overdueRate = $active > 0 ? round(($overdueCount / $active) * 100, 1) : 0.0;

        // Reopen Rate = Reopened Tickets / Tickets Previously Completed (or reviewed/completed) x 100%
        $previouslyCompletedOrReviewed = $tickets->filter(fn (Ticket $t) => $t->status === Ticket::STATUS_DONE || $t->reopen_count > 0 || $t->submitted_for_review_at !== null)->count();
        $reopenedCount = $tickets->where('reopen_count', '>', 0)->count();
        $reopenRate = $previouslyCompletedOrReviewed > 0 ? round(($reopenedCount / $previouslyCompletedOrReviewed) * 100, 1) : 0.0;

        // Customer Satisfaction = Average Valid Ratings
        $ratings = $tickets->pluck('rating')->filter(fn (?CustomerRating $r) => $r && $r->is_valid);
        $avgRating = $ratings->count() > 0 ? round($ratings->avg('overall_rating'), 2) : 0.0;

        return [
            'total_tickets' => $total,
            'eligible_tickets' => $eligibleTickets,
            'completed_tickets' => $completed,
            'active_tickets' => $active,
            'open_tickets' => $open,
            'in_progress_tickets' => $inProgress,
            'in_review_tickets' => $inReview,
            'overdue_tickets' => $overdueCount,
            'reopened_tickets' => $reopenedCount,
            'completion_rate' => $completionRate,
            'sla_compliance' => $slaCompliance,
            'sla_met_count' => $slaMetCount,
            'sla_matured_count' => $slaMaturedCount,
            'avg_response_minutes' => $avgResponseMinutes,
            'response_sample_size' => $withResponse->count(),
            'avg_resolution_minutes' => $avgResolutionMinutes,
            'resolution_sample_size' => $completedTickets->count(),
            'overdue_rate' => $overdueRate,
            'reopen_rate' => $reopenRate,
            'avg_rating' => $avgRating,
            'rating_sample_size' => $ratings->count(),
        ];
    }

    public function organizationLeaderboard(array $filters = [], ?array $allowedOrgIds = null): Collection
    {
        $orgs = Organization::query()
            ->when($allowedOrgIds !== null, fn ($q) => $q->whereIn('id', $allowedOrgIds))
            ->when(! empty($filters['organization_id']), fn ($q) => $q->where('id', $filters['organization_id']))
            ->orderBy('name')
            ->get();

        return $orgs->map(function (Organization $org) use ($filters) {
            $orgFilters = array_merge($filters, ['organization_id' => $org->id]);
            $kpi = $this->calculateSummary($orgFilters, [$org->id]);
            return array_merge(['organization' => $org], $kpi);
        });
    }

    /**
     * Technician KPI attributed using assignment history so reassignments don't skew metrics.
     */
    public function technicianLeaderboard(array $filters = [], ?array $allowedOrgIds = null): Collection
    {
        [$start, $end] = $this->resolvePeriod($filters['period'] ?? 'all', $filters['from'] ?? null, $filters['to'] ?? null);

        $techs = User::query()
            ->whereHas('roles', fn ($q) => $q->where('slug', Role::TECHNICIAN))
            ->when($allowedOrgIds !== null, fn ($q) => $q->whereHas('organizations', fn ($q2) => $q2->whereIn('organizations.id', $allowedOrgIds)))
            ->when(! empty($filters['organization_id']), fn ($q) => $q->whereHas('organizations', fn ($q2) => $q2->where('organizations.id', $filters['organization_id'])))
            ->orderBy('name')
            ->get();

        return $techs->map(function (User $tech) use ($start, $end, $allowedOrgIds) {
            $assignmentTicketIds = TicketAssignment::query()
                ->where('technician_id', $tech->id)
                ->whereBetween('assigned_at', [$start, $end])
                ->when($allowedOrgIds !== null, fn ($q) => $q->whereIn('organization_id', $allowedOrgIds))
                ->pluck('ticket_id')
                ->unique();

            $tickets = Ticket::with(['slaRecord', 'rating'])
                ->whereIn('id', $assignmentTicketIds)
                ->get();

            $activeWorkload = Ticket::where('current_technician_id', $tech->id)
                ->whereIn('status', [Ticket::STATUS_OPEN, Ticket::STATUS_IN_PROGRESS, Ticket::STATUS_IN_REVIEW])
                ->count();

            $kpi = $this->computeFromCollection($tickets);
            $kpi['active_workload'] = $activeWorkload;

            return array_merge(['technician' => $tech], $kpi);
        });
    }

    public function picLeaderboard(array $filters = [], ?array $allowedOrgIds = null): Collection
    {
        $pics = User::query()
            ->whereHas('roles', fn ($q) => $q->where('slug', Role::PIC))
            ->when($allowedOrgIds !== null, fn ($q) => $q->whereHas('organizations', fn ($q2) => $q2->whereIn('organizations.id', $allowedOrgIds)))
            ->orderBy('name')
            ->get();

        return $pics->map(function (User $pic) use ($allowedOrgIds) {
            $projects = Project::where('pic_id', $pic->id)
                ->when($allowedOrgIds !== null, fn ($q) => $q->whereIn('organization_id', $allowedOrgIds))
                ->get();
            $tickets = Ticket::with(['slaRecord', 'rating'])
                ->where('current_pic_id', $pic->id)
                ->when($allowedOrgIds !== null, fn ($q) => $q->whereIn('organization_id', $allowedOrgIds))
                ->get();

            $totalProjects = $projects->count();
            $completedProjects = $projects->where('status', 'COMPLETED')->count();
            $delayedProjects = $projects->filter(fn (Project $p) => $p->isDelayed())->count();

            return array_merge([
                'pic' => $pic,
                'projects_coordinated' => $totalProjects,
                'completed_projects' => $completedProjects,
                'delayed_projects' => $delayedProjects,
                'project_completion_rate' => $totalProjects > 0 ? round(($completedProjects / $totalProjects) * 100, 1) : 0.0,
            ], $this->computeFromCollection($tickets));
        });
    }

    public function adminMetrics(?array $allowedOrgIds = null): array
    {
        $base = Ticket::query()->when($allowedOrgIds !== null, fn ($q) => $q->whereIn('organization_id', $allowedOrgIds));

        $verified = (clone $base)->whereNotNull('verified_at')->count();
        $pendingVerification = (clone $base)->where('status', Ticket::STATUS_OPEN)->whereNull('verified_at')->count();

        $assignedTickets = (clone $base)->whereNotNull('first_response_at')->get(['created_at', 'first_response_at']);
        $avgAssignmentSpeed = $assignedTickets->count() > 0
            ? round($assignedTickets->avg(fn (Ticket $t) => max(0, $t->created_at->diffInMinutes($t->first_response_at))), 1)
            : 0.0;

        return [
            'tickets_verified' => $verified,
            'pending_verification' => $pendingVerification,
            'avg_assignment_speed_minutes' => $avgAssignmentSpeed,
        ];
    }

    public function formatDuration(float|int|null $minutes): string
    {
        if ($minutes === null || $minutes <= 0) {
            return '0 mnt';
        }
        $minutes = (int) round($minutes);
        if ($minutes < 60) {
            return "{$minutes} mnt";
        }
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;
        if ($hours < 24) {
            return $mins > 0 ? "{$hours}j {$mins}m" : "{$hours}j";
        }
        $days = intdiv($hours, 24);
        $remHours = $hours % 24;
        return $remHours > 0 ? "{$days}h {$remHours}j" : "{$days}h";
    }
}
