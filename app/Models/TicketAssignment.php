<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketAssignment extends Model
{
    protected $fillable = [
        'ticket_id', 'organization_id', 'organization_unit_id',
        'pic_id', 'technician_id', 'previous_pic_id', 'previous_technician_id',
        'assigned_by', 'notes', 'assigned_at', 'unassigned_at', 'is_current',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'unassigned_at' => 'datetime',
            'is_current' => 'boolean',
        ];
    }

    public function ticket(): BelongsTo { return $this->belongsTo(Ticket::class); }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function unit(): BelongsTo { return $this->belongsTo(OrganizationUnit::class, 'organization_unit_id'); }
    public function pic(): BelongsTo { return $this->belongsTo(User::class, 'pic_id'); }
    public function technician(): BelongsTo { return $this->belongsTo(User::class, 'technician_id'); }
    public function previousPic(): BelongsTo { return $this->belongsTo(User::class, 'previous_pic_id'); }
    public function previousTechnician(): BelongsTo { return $this->belongsTo(User::class, 'previous_technician_id'); }
    public function assignedBy(): BelongsTo { return $this->belongsTo(User::class, 'assigned_by'); }
}
