<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organization extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPES = [
        'ENTERPRISE' => 'Enterprise / Perusahaan Swasta',
        'GOVERNMENT' => 'Pemerintah Pusat',
        'PROVINCIAL_GOVERNMENT' => 'Pemerintah Provinsi',
        'REGENCY_CITY_GOVERNMENT' => 'Pemerintah Kabupaten/Kota',
        'DISTRICT' => 'Kecamatan',
        'VILLAGE' => 'Pemerintah Desa',
        'SCHOOL' => 'Sekolah',
        'UNIVERSITY' => 'Perguruan Tinggi',
        'OTHER_INSTITUTION' => 'Organisasi / Institusi Lainnya',
    ];

    protected $fillable = [
        'name', 'code', 'type', 'logo_path', 'address',
        'phone', 'email', 'status', 'timezone', 'settings',
    ];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    public function units(): HasMany
    {
        return $this->hasMany(OrganizationUnit::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['organization_unit_id', 'is_primary', 'joined_at'])
            ->withTimestamps();
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(TicketCategory::class);
    }

    public function slaPolicies(): HasMany
    {
        return $this->hasMany(SlaPolicy::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(CustomerRating::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
