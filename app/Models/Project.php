<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUSES = [
        'PLANNED' => 'Planned',
        'ACTIVE' => 'Active',
        'ON_HOLD' => 'On Hold',
        'COMPLETED' => 'Completed',
        'CANCELLED' => 'Cancelled',
    ];

    protected $fillable = [
        'organization_id', 'organization_unit_id', 'pic_id', 'created_by',
        'code', 'name', 'description', 'status', 'priority',
        'start_date', 'target_completion_date', 'actual_completion_date',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'target_completion_date' => 'date',
            'actual_completion_date' => 'date',
        ];
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function unit(): BelongsTo { return $this->belongsTo(OrganizationUnit::class, 'organization_unit_id'); }
    public function pic(): BelongsTo { return $this->belongsTo(User::class, 'pic_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function members(): HasMany { return $this->hasMany(ProjectMember::class); }
    public function boards(): HasMany { return $this->hasMany(ProjectBoard::class); }
    public function defaultBoard(): HasOne { return $this->hasOne(ProjectBoard::class)->where('is_default', true); }
    public function projectTickets(): HasMany { return $this->hasMany(ProjectTicket::class)->where('is_active', true); }
    public function allProjectTickets(): HasMany { return $this->hasMany(ProjectTicket::class); }
    public function activities(): HasMany { return $this->hasMany(ProjectActivity::class)->latest('created_at'); }
    public function progressReports(): HasMany { return $this->hasMany(ProjectProgressReport::class)->latest('report_date'); }

    public function calculateProgress(): array
    {
        $links = $this->relationLoaded('projectTickets')
            ? $this->projectTickets
            : $this->projectTickets()->with(['ticket', 'column'])->get();

        $total = $links->count();
        $completed = 0;
        $open = 0;
        $inProgress = 0;
        $inReview = 0;
        $blocked = 0;
        $overdue = 0;

        foreach ($links as $link) {
            $ticket = $link->ticket;
            if (! $ticket) continue;

            if ($link->column?->code === 'BLOCKED') {
                $blocked++;
            }

            match ($ticket->status) {
                Ticket::STATUS_DONE => $completed++,
                Ticket::STATUS_OPEN => $open++,
                Ticket::STATUS_IN_PROGRESS => $inProgress++,
                Ticket::STATUS_IN_REVIEW => $inReview++,
                default => null,
            };

            if ($ticket->isOverdue()) {
                $overdue++;
            }
        }

        $percent = $total > 0 ? round(($completed / $total) * 100, 1) : 0.0;

        return [
            'total_tickets' => $total,
            'completed_tickets' => $completed,
            'open_tickets' => $open,
            'in_progress_tickets' => $inProgress,
            'in_review_tickets' => $inReview,
            'blocked_tickets' => $blocked,
            'overdue_tickets' => $overdue,
            'progress_percent' => $percent,
        ];
    }

    public function isDelayed(): bool
    {
        return ! in_array($this->status, ['COMPLETED', 'CANCELLED'], true)
            && $this->target_completion_date !== null
            && $this->target_completion_date->isPast();
    }

    public function scopeForUser($query, User $user)
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }
        return $query->whereIn('organization_id', $user->organizationIds());
    }
}
