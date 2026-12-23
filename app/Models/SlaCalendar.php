<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaCalendar extends Model
{
    protected $fillable = [
        'organization_id', 'name', 'timezone', 'work_days',
        'work_start_time', 'work_end_time', 'holidays', 'is_default',
    ];

    protected function casts(): array
    {
        return [
            'work_days' => 'array',
            'holidays' => 'array',
            'is_default' => 'boolean',
        ];
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
}
