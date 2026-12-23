<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectBoardColumn extends Model
{
    protected $fillable = ['project_board_id', 'code', 'name', 'position', 'maps_to_ticket_status', 'color'];

    public function board(): BelongsTo { return $this->belongsTo(ProjectBoard::class, 'project_board_id'); }
    public function projectTickets(): HasMany { return $this->hasMany(ProjectTicket::class)->where('is_active', true)->orderBy('board_position'); }
}
