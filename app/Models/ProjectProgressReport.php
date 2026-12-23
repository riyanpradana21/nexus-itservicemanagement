<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectProgressReport extends Model
{
    protected $fillable = [
        'project_id', 'generated_by', 'total_tickets', 'completed_tickets',
        'open_tickets', 'in_progress_tickets', 'in_review_tickets',
        'blocked_tickets', 'overdue_tickets', 'progress_percent', 'summary', 'report_date',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'progress_percent' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function generator(): BelongsTo { return $this->belongsTo(User::class, 'generated_by'); }
}
