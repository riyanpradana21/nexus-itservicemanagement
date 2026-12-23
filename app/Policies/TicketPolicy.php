<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        if (! $user->belongsToOrganization($ticket->organization_id)) {
            return false;
        }
        if ($user->canOperateTickets($ticket->organization_id) || $user->isPic($ticket->organization_id) || $user->isExecutive($ticket->organization_id)) {
            return true;
        }
        return (int) $ticket->current_technician_id === (int) $user->id;
    }

    public function manage(User $user, Ticket $ticket): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        return $user->belongsToOrganization($ticket->organization_id)
            && $user->canOperateTickets($ticket->organization_id);
    }

    public function work(User $user, Ticket $ticket): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        if (! $user->belongsToOrganization($ticket->organization_id)) {
            return false;
        }
        if ($user->canOperateTickets($ticket->organization_id)) {
            return true;
        }
        return (int) $ticket->current_technician_id === (int) $user->id;
    }

    public function viewInternalAttachment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }
}
