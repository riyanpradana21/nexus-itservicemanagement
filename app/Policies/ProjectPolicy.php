<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Project $project): bool
    {
        return $user->isSuperAdmin() || $user->belongsToOrganization($project->organization_id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isOrgAdmin() || $user->isDispatcher();
    }

    public function update(User $user, Project $project): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        if (! $user->belongsToOrganization($project->organization_id)) {
            return false;
        }
        return $user->isOrgAdmin($project->organization_id)
            || $user->isDispatcher($project->organization_id)
            || (int) $project->pic_id === (int) $user->id;
    }

    public function moveCard(User $user, Project $project): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        if (! $user->belongsToOrganization($project->organization_id)) {
            return false;
        }
        if ($user->isExecutive($project->organization_id) && ! $user->canManageOrganization($project->organization_id)) {
            return false;
        }
        return $user->canOperateTickets($project->organization_id)
            || (int) $project->pic_id === (int) $user->id
            || $project->members()->where('user_id', $user->id)->exists();
    }
}
