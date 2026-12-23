<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerRating extends Model
{
    protected $fillable = [
        'ticket_id', 'organization_id', 'overall_rating',
        'service_quality_rating', 'work_quality_rating',
        'feedback', 'submitted_at', 'is_valid',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'is_valid' => 'boolean',
        ];
    }

    public function ticket(): BelongsTo { return $this->belongsTo(Ticket::class); }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
}
