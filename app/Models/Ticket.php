<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_OPEN = 'OPEN';
    public const STATUS_IN_PROGRESS = 'IN_PROGRESS';
    public const STATUS_IN_REVIEW = 'IN_REVIEW';
    public const STATUS_DONE = 'DONE';

    public const STATUSES = [
        self::STATUS_OPEN => 'Open',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_IN_REVIEW => 'In Review',
        self::STATUS_DONE => 'Done',
    ];

    public const PRIORITIES = [
        'LOW' => 'Rendah',
        'MEDIUM' => 'Sedang',
        'HIGH' => 'Tinggi',
        'CRITICAL' => 'Kritis',
    ];

    public const TYPES = [
        'INCIDENT' => 'Incident / Gangguan',
        'SERVICE_REQUEST' => 'Service Request / Layanan',
    ];

    protected $fillable = [
        'ticket_number', 'tracking_token_hash', 'organization_id', 'organization_unit_id',
        'ticket_service_type_id', 'ticket_category_id', 'type', 'priority', 'status',
        'reporter_name', 'reporter_phone', 'reporter_email', 'reporter_user_id',
        'title', 'description', 'location', 'latitude', 'longitude',
        'current_pic_id', 'current_technician_id', 'verified_by', 'verified_at',
        'rejected_at', 'rejection_reason', 'first_response_at', 'started_at',
        'submitted_for_review_at', 'review_deadline_at', 'completed_at', 'completion_source',
        'due_at', 'progress_percent', 'work_instructions', 'completion_notes',
        'reopen_count', 'last_reopened_at', 'objection_count', 'has_active_objection',
    ];

    protected $hidden = ['tracking_token_hash'];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'rejected_at' => 'datetime',
            'first_response_at' => 'datetime',
            'started_at' => 'datetime',
            'submitted_for_review_at' => 'datetime',
            'review_deadline_at' => 'datetime',
            'completed_at' => 'datetime',
            'due_at' => 'datetime',
            'last_reopened_at' => 'datetime',
            'has_active_objection' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class, 'organization_unit_id');
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(TicketServiceType::class, 'ticket_service_type_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'ticket_category_id');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_pic_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_technician_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class)->latest('assigned_at');
    }

    public function currentAssignment(): HasOne
    {
        return $this->hasOne(TicketAssignment::class)->where('is_current', true)->latestOfMany();
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class)->orderBy('created_at');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class)->orderBy('created_at');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class)->orderBy('created_at');
    }

    public function publicAttachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class)->where('visibility', 'PUBLIC')->orderBy('created_at');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(TicketReview::class)->latest('reviewed_at');
    }

    public function slaRecord(): HasOne
    {
        return $this->hasOne(TicketSlaRecord::class);
    }

    public function rating(): HasOne
    {
        return $this->hasOne(CustomerRating::class);
    }

    public function projectLinks(): HasMany
    {
        return $this->hasMany(ProjectTicket::class);
    }

    public function activeProjectLink(): HasOne
    {
        return $this->hasOne(ProjectTicket::class)->where('is_active', true);
    }

    public function isOverdue(): bool
    {
        return $this->status !== self::STATUS_DONE
            && $this->due_at !== null
            && $this->due_at->isPast();
    }

    public function isRejected(): bool
    {
        return $this->rejected_at !== null;
    }

    public function scopeForUser($query, User $user)
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        $orgIds = $user->organizationIds();
        $query->whereIn('tickets.organization_id', $orgIds);

        if ($user->isTechnician() && ! $user->canOperateTickets() && ! $user->isPic() && ! $user->isExecutive()) {
            $query->where('tickets.current_technician_id', $user->id);
        }

        return $query;
    }

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', trim($plainToken));
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_OPEN => 'bg-sky-50 text-sky-700 ring-sky-200',
            self::STATUS_IN_PROGRESS => 'bg-amber-50 text-amber-700 ring-amber-200',
            self::STATUS_IN_REVIEW => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
            self::STATUS_DONE => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            default => 'bg-slate-100 text-slate-700 ring-slate-200',
        };
    }

    public function getPriorityBadgeClassAttribute(): string
    {
        return match ($this->priority) {
            'CRITICAL' => 'bg-rose-50 text-rose-700 ring-rose-200',
            'HIGH' => 'bg-orange-50 text-orange-700 ring-orange-200',
            'MEDIUM' => 'bg-blue-50 text-blue-700 ring-blue-200',
            'LOW' => 'bg-slate-100 text-slate-600 ring-slate-200',
            default => 'bg-slate-100 text-slate-600 ring-slate-200',
        };
    }
}
