<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditService
{
    public function log(
        string $action,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $user = null,
        string $actorType = 'USER',
        ?int $organizationId = null
    ): AuditLog {
        $request = request();

        return AuditLog::create([
            'organization_id' => $organizationId ?? ($auditable->organization_id ?? null),
            'user_id' => $user?->id ?? ($actorType === 'USER' ? auth()->id() : null),
            'actor_type' => $actorType,
            'action' => $action,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request?->ip(),
            'user_agent' => substr((string) $request?->userAgent(), 0, 500),
            'created_at' => now(),
        ]);
    }
}
