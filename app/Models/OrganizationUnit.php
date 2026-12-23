<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrganizationUnit extends Model
{
    use HasFactory;

    public const UNIT_TYPES = [
        'DEPARTMENT' => 'Departemen',
        'DIVISION' => 'Divisi',
        'UNIT' => 'Unit Kerja',
        'BRANCH' => 'Cabang',
        'WORK_TEAM' => 'Tim Kerja',
    ];

    protected $fillable = [
        'organization_id', 'parent_id', 'name', 'code', 'unit_type', 'status',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
