<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaPolicy extends Model
{
    protected $fillable = [
        'organization_id', 'ticket_category_id', 'sla_calendar_id',
        'ticket_type', 'priority', 'name', 'response_target_minutes',
        'resolution_target_minutes', 'use_business_hours', 'pause_on_statuses', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'use_business_hours' => 'boolean',
            'pause_on_statuses' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function category(): BelongsTo { return $this->belongsTo(TicketCategory::class, 'ticket_category_id'); }
    public function calendar(): BelongsTo { return $this->belongsTo(SlaCalendar::class, 'sla_calendar_id'); }
}
