<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'job_title',
        'is_active',
        'default_organization_id',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function defaultOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'default_organization_id');
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class)
            ->withPivot(['organization_unit_id', 'is_primary', 'joined_at'])
            ->withTimestamps();
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user')
            ->withPivot(['organization_id'])
            ->withTimestamps();
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'current_technician_id');
    }

    public function supervisedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'current_pic_id');
    }

    public function assignmentHistories(): HasMany
    {
        return $this->hasMany(TicketAssignment::class, 'technician_id');
    }

    public function coordinatedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'pic_id');
    }

    public function projectMemberships(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function hasRole(string|array $slugs, ?int $organizationId = null): bool
    {
        $slugs = (array) $slugs;
        $roles = $this->relationLoaded('roles') ? $this->roles : $this->roles()->get();

        return $roles->contains(function (Role $role) use ($slugs, $organizationId) {
            if (! in_array($role->slug, $slugs, true)) {
                return false;
            }
            if ($role->slug === Role::SUPER_ADMIN || $organizationId === null) {
                return true;
            }
            return $role->pivot->organization_id === null
                || (int) $role->pivot->organization_id === (int) $organizationId;
        });
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SUPER_ADMIN);
    }

    public function isOrgAdmin(?int $organizationId = null): bool
    {
        return $this->hasRole(Role::ORG_ADMIN, $organizationId);
    }

    public function isDispatcher(?int $organizationId = null): bool
    {
        return $this->hasRole(Role::DISPATCHER, $organizationId);
    }

    public function isPic(?int $organizationId = null): bool
    {
        return $this->hasRole(Role::PIC, $organizationId);
    }

    public function isTechnician(?int $organizationId = null): bool
    {
        return $this->hasRole(Role::TECHNICIAN, $organizationId);
    }

    public function isExecutive(?int $organizationId = null): bool
    {
        return $this->hasRole(Role::EXECUTIVE, $organizationId);
    }

    public function canManageOrganization(?int $organizationId = null): bool
    {
        return $this->isSuperAdmin() || $this->isOrgAdmin($organizationId);
    }

    public function canOperateTickets(?int $organizationId = null): bool
    {
        return $this->hasRole([Role::SUPER_ADMIN, Role::ORG_ADMIN, Role::DISPATCHER], $organizationId);
    }

    public function hasPermission(string $permissionSlug, ?int $organizationId = null): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->roles()
            ->where(function ($q) use ($organizationId) {
                $q->whereNull('role_user.organization_id');
                if ($organizationId !== null) {
                    $q->orWhere('role_user.organization_id', $organizationId);
                }
            })
            ->whereHas('permissions', fn ($q) => $q->where('slug', $permissionSlug))
            ->exists();
    }

    public function organizationIds(): array
    {
        if ($this->isSuperAdmin()) {
            return Organization::pluck('id')->all();
        }

        $orgIds = $this->organizations()->pluck('organizations.id')->all();
        if ($this->default_organization_id && ! in_array($this->default_organization_id, $orgIds, true)) {
            $orgIds[] = $this->default_organization_id;
        }

        return array_values(array_unique($orgIds));
    }

    public function belongsToOrganization(int $organizationId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return in_array($organizationId, $this->organizationIds(), true);
    }

    public function primaryRoleName(): string
    {
        $role = $this->relationLoaded('roles') ? $this->roles->first() : $this->roles()->first();
        return $role?->name ?? 'User';
    }

    public function defaultDashboardRoute(): string
    {
        if ($this->isSuperAdmin() || $this->isOrgAdmin() || $this->isDispatcher() || $this->isPic()) {
            return route('admin.dashboard');
        }
        if ($this->isExecutive()) {
            return route('executive.dashboard');
        }
        if ($this->isTechnician()) {
            return route('technician.dashboard');
        }
        return route('admin.dashboard');
    }
}
