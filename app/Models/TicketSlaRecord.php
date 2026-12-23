<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketSlaRecord extends Model
{
    protected $fillable = [
        'ticket_id', 'sla_policy_id', 'sla_calendar_id',
        'response_target_minutes', 'resolution_target_minutes',
        'response_due_at', 'resolution_due_at',
        'first_response_elapsed_minutes', 'resolution_elapsed_minutes',
        'first_response_business_minutes', 'resolution_business_minutes',
        'response_met', 'resolution_met', 'sla_status', 'paused_minutes', 'evaluated_at',
    ];

    protected function casts(): array
    {
        return [
            'response_due_at' => 'datetime',
            'resolution_due_at' => 'datetime',
            'evaluated_at' => 'datetime',
            'response_met' => 'boolean',
            'resolution_met' => 'boolean',
        ];
    }

    public function ticket(): BelongsTo { return $this->belongsTo(Ticket::class); }
    public function policy(): BelongsTo { return $this->belongsTo(SlaPolicy::class, 'sla_policy_id'); }
    public function calendar(): BelongsTo { return $this->belongsTo(SlaCalendar::class, 'sla_calendar_id'); }

    public function isMatured(): bool
    {
        return $this->resolution_due_at !== null
            && ($this->ticket?->status === Ticket::STATUS_DONE || $this->resolution_due_at->isPast());
    }
}
