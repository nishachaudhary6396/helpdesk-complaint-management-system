<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $tickets = Ticket::with(['category', 'creator', 'assignee'])
            ->visibleTo($user)
            ->filter($request->only(['q', 'status', 'priority', 'category_id', 'assigned']), $user)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'categories' => Category::orderBy('name')->get(),
            'agents' => $user->isStaff() ? User::assignableAgents()->get() : collect(),
            'filters' => $request->only(['q', 'status', 'priority', 'category_id', 'assigned']),
        ]);
    }

    public function create(): View
    {
        return view('tickets.create', [
            'categories' => Category::active()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => ['required', Rule::exists('categories', 'id')->where('is_active', true)],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
        ]);

        $ticket = Ticket::create($data + [
            'created_by' => $request->user()->id,
            'status' => TicketStatus::Open->value,
        ]);

        $ticket->logActivity($request->user(), 'created', 'Ticket created');

        return redirect()->route('tickets.show', $ticket)
            ->with('success', "Ticket {$ticket->ticket_number} has been submitted.");
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $user = $request->user();
        $ticket->load(['category', 'creator', 'assignee']);

        // Internal notes are hidden from employees.
        $comments = $ticket->comments()
            ->with('user')
            ->when(! $user->isStaff(), fn ($q) => $q->where('is_internal', false))
            ->get();

        return view('tickets.show', [
            'ticket' => $ticket,
            'comments' => $comments,
            'activities' => $ticket->activities()->with('user')->get(),
            'agents' => $user->isAdmin() ? User::assignableAgents()->get() : collect(),
        ]);
    }

    /** Staff: update status and priority. */
    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('manage', $ticket);

        $data = $request->validate([
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
        ]);

        $user = $request->user();
        $newStatus = TicketStatus::from($data['status']);
        $newPriority = TicketPriority::from($data['priority']);

        if ($ticket->status !== $newStatus) {
            $ticket->logActivity($user, 'status_changed',
                "Status changed from {$ticket->status->label()} to {$newStatus->label()}");
            $ticket->applyStatus($newStatus);

            // An agent who starts working on an unassigned ticket takes ownership of it.
            if ($user->isAgent() && $newStatus === TicketStatus::InProgress && $ticket->assigned_to === null) {
                $ticket->assigned_to = $user->id;
                $ticket->logActivity($user, 'assigned', "Assigned to {$user->name}");
            }
        }

        if ($ticket->priority !== $newPriority) {
            $ticket->logActivity($user, 'priority_changed',
                "Priority changed from {$ticket->priority->label()} to {$newPriority->label()}");
            $ticket->priority = $newPriority;
        }

        $ticket->save();

        return back()->with('success', 'Ticket updated.');
    }

    /** Admin: assign (or unassign) a ticket to a support agent. */
    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('assign', $ticket);

        $data = $request->validate([
            'assigned_to' => [
                'nullable',
                Rule::exists('users', 'id')->where('role', 'agent')->where('is_active', true),
            ],
        ]);

        $agent = $data['assigned_to'] ? User::find($data['assigned_to']) : null;

        if ($ticket->assigned_to !== $agent?->id) {
            $ticket->assigned_to = $agent?->id;
            $ticket->save();

            $ticket->logActivity($request->user(), 'assigned',
                $agent ? "Assigned to {$agent->name}" : 'Ticket unassigned');
        }

        return back()->with('success', $agent ? "Ticket assigned to {$agent->name}." : 'Ticket unassigned.');
    }

    /** Agent: pick up an unassigned ticket. */
    public function claim(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('claim', $ticket);

        $user = $request->user();

        $ticket->assigned_to = $user->id;
        if ($ticket->status === TicketStatus::Open) {
            $ticket->applyStatus(TicketStatus::InProgress);
        }
        $ticket->save();

        $ticket->logActivity($user, 'assigned', "{$user->name} picked up this ticket");

        return back()->with('success', 'You are now handling this ticket.');
    }

    /** Requester: close their own ticket. */
    public function close(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('close', $ticket);

        $ticket->applyStatus(TicketStatus::Closed);
        $ticket->save();
        $ticket->logActivity($request->user(), 'status_changed', 'Ticket closed by requester');

        return back()->with('success', 'Ticket closed.');
    }

    /** Requester: reopen a resolved / closed ticket. */
    public function reopen(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('reopen', $ticket);

        $ticket->applyStatus(TicketStatus::Open);
        $ticket->save();
        $ticket->logActivity($request->user(), 'status_changed', 'Ticket reopened by requester');

        return back()->with('success', 'Ticket reopened.');
    }
}
