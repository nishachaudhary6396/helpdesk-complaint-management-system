<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    /** Staff can open any ticket; employees only their own. */
    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isStaff() || $ticket->created_by === $user->id;
    }

    /** Change status / priority. */
    public function manage(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }

    /** Assign to any agent (admins only). */
    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    /** An agent can pick up an unassigned, still-active ticket. */
    public function claim(User $user, Ticket $ticket): bool
    {
        return $user->isAgent()
            && $ticket->assigned_to === null
            && $ticket->status->isActive();
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket) && $ticket->status !== TicketStatus::Closed;
    }

    /** The requester can close their own ticket once they are happy with it. */
    public function close(User $user, Ticket $ticket): bool
    {
        return $ticket->created_by === $user->id && $ticket->status !== TicketStatus::Closed;
    }

    /** The requester can reopen a resolved / closed ticket if the problem returns. */
    public function reopen(User $user, Ticket $ticket): bool
    {
        return $ticket->created_by === $user->id
            && in_array($ticket->status, [TicketStatus::Resolved, TicketStatus::Closed], true);
    }
}
