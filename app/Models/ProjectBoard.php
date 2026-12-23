<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectBoard extends Model
{
    public const DEFAULT_COLUMNS = [
        ['code' => 'BACKLOG', 'name' => 'Backlog', 'position' => 1, 'maps_to_ticket_status' => null, 'color' => 'slate'],
        ['code' => 'TO_DO', 'name' => 'To Do', 'position' => 2, 'maps_to_ticket_status' => null, 'color' => 'sky'],
        ['code' => 'IN_PROGRESS', 'name' => 'In Progress', 'position' => 3, 'maps_to_ticket_status' => 'IN_PROGRESS', 'color' => 'amber'],
        ['code' => 'IN_REVIEW', 'name' => 'In Review', 'position' => 4, 'maps_to_ticket_status' => 'IN_REVIEW', 'color' => 'indigo'],
        ['code' => 'DONE', 'name' => 'Done', 'position' => 5, 'maps_to_ticket_status' => 'DONE', 'color' => 'emerald'],
        ['code' => 'BLOCKED', 'name' => 'Blocked', 'position' => 6, 'maps_to_ticket_status' => null, 'color' => 'rose'],
    ];

    protected $fillable = ['project_id', 'name', 'is_default'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function columns(): HasMany { return $this->hasMany(ProjectBoardColumn::class)->orderBy('position'); }
}
