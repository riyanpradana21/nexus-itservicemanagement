<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectTicket extends Model
{
    protected $fillable = [
        'project_id', 'ticket_id', 'project_board_column_id', 'board_position',
        'is_active', 'blocked_reason', 'added_by', 'added_at', 'removed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'added_at' => 'datetime',
            'removed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function ticket(): BelongsTo { return $this->belongsTo(Ticket::class); }
    public function column(): BelongsTo { return $this->belongsTo(ProjectBoardColumn::class, 'project_board_column_id'); }
    public function addedBy(): BelongsTo { return $this->belongsTo(User::class, 'added_by'); }
}
