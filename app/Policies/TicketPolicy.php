<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isActive() && ! $ticket->trashed()
            && ($user->id === $ticket->requester_id || $this->manage($user, $ticket));
    }

    public function manage(User $user, Ticket $ticket): bool
    {
        return $user->isActive() && ! $ticket->trashed()
            && ($user->isAdmin() || ($user->isIctOfficer() && $user->id === $ticket->assigned_to));
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->isActive() && $user->isAdmin()
            && ! $ticket->trashed() && $ticket->isOpen();
    }
}
