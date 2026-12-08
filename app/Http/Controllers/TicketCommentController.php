<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketCommentController extends Controller
{
    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('comment', $ticket);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:3000'],
            'is_internal' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();

        $ticket->comments()->create([
            'user_id' => $user->id,
            'body' => $data['body'],
            // Only staff may leave internal notes; for employees the flag is ignored.
            'is_internal' => $user->isStaff() && $request->boolean('is_internal'),
        ]);

        // Touch the ticket so "last updated" reflects the new activity.
        $ticket->touch();

        return redirect()->to(route('tickets.show', $ticket).'#comments')
            ->with('success', 'Comment added.');
    }
}
