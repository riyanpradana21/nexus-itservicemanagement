<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    public const SUPER_ADMIN = 'super_admin';
    public const ORG_ADMIN = 'org_admin';
    public const DISPATCHER = 'dispatcher';
    public const PIC = 'pic';
    public const TECHNICIAN = 'technician';
    public const EXECUTIVE = 'executive';

    protected $fillable = ['name', 'slug', 'description', 'scope'];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'role_user')
            ->withPivot(['organization_id'])
            ->withTimestamps();
    }
}
