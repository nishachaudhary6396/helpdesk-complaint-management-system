{{-- Expects: $rows (collection of Ticket), $showRequester (bool) --}}
<div class="table-responsive">
    <table class="table table-hover mb-0">
        <thead class="table-light">
            <tr>
                <th>Ticket</th>
                <th>Subject</th>
                <th>Category</th>
                <th>Priority</th>
                <th>Status</th>
                @if ($showRequester) <th>Requester</th> @endif
                <th>Assigned to</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($rows as $ticket)
            <tr>
                <td class="text-nowrap"><a href="{{ route('tickets.show', $ticket) }}" class="fw-semibold text-decoration-none">{{ $ticket->ticket_number }}</a></td>
                <td>{{ \Illuminate\Support\Str::limit($ticket->subject, 50) }}</td>
                <td>{{ $ticket->category?->name ?? '—' }}</td>
                <td><x-priority-badge :priority="$ticket->priority" /></td>
                <td><x-status-badge :status="$ticket->status" /></td>
                @if ($showRequester) <td>{{ $ticket->creator?->name }}</td> @endif
                <td>{{ $ticket->assignee?->name ?? 'Unassigned' }}</td>
                <td class="text-nowrap text-muted small">{{ $ticket->created_at->diffForHumans() }}</td>
            </tr>
        @empty
            <tr><td colspan="{{ $showRequester ? 8 : 7 }}" class="text-center text-muted py-4">No tickets to show.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
