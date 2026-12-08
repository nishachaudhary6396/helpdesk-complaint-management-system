@extends('layouts.app')

@section('title', $ticket->ticket_number)

@section('content')
    @php($user = auth()->user())

    <div class="mb-3">
        <a href="{{ route('tickets.index') }}" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Back to tickets</a>
    </div>

    <div class="row g-4">
        {{-- ============ LEFT: ticket + conversation ============ --}}
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="text-muted small">{{ $ticket->ticket_number }}</div>
                            <h1 class="h4 mb-0">{{ $ticket->subject }}</h1>
                        </div>
                        <div class="d-flex gap-1">
                            <x-priority-badge :priority="$ticket->priority" />
                            <x-status-badge :status="$ticket->status" />
                        </div>
                    </div>

                    <div class="text-muted small mb-3">
                        Raised by <strong>{{ $ticket->creator->name }}</strong>
                        @if ($ticket->creator->department) ({{ $ticket->creator->department }}) @endif
                        &middot; {{ $ticket->created_at->format('d M Y, H:i') }}
                    </div>

                    <p class="ticket-description mb-0">{{ $ticket->description }}</p>
                </div>
            </div>

            <div id="comments">
                <h2 class="h5 mb-3">Conversation <span class="text-muted fw-normal">({{ $comments->count() }})</span></h2>

                @forelse ($comments as $comment)
                    <div class="card mb-3 {{ $comment->is_internal ? 'comment-internal' : '' }}">
                        <div class="card-body py-3">
                            <div class="d-flex justify-content-between mb-1">
                                <div>
                                    <strong>{{ $comment->user->name }}</strong>
                                    <x-role-badge :role="$comment->user->role" />
                                    @if ($comment->is_internal)
                                        <span class="badge text-bg-warning"><i class="bi bi-eye-slash"></i> Internal note</span>
                                    @endif
                                </div>
                                <span class="text-muted small">{{ $comment->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="ticket-description">{{ $comment->body }}</div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted">No comments yet.</p>
                @endforelse

                @can('comment', $ticket)
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="{{ route('tickets.comments.store', $ticket) }}" novalidate>
                                @csrf
                                <label for="body" class="form-label fw-semibold">Add a comment</label>
                                <textarea id="body" name="body" rows="4" maxlength="3000"
                                          class="form-control @error('body') is-invalid @enderror" required>{{ old('body') }}</textarea>
                                @error('body') <div class="invalid-feedback">{{ $message }}</div> @enderror

                                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                                    @if ($user->isStaff())
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_internal" id="is_internal" value="1" @checked(old('is_internal'))>
                                            <label class="form-check-label small" for="is_internal">Internal note (hidden from the requester)</label>
                                        </div>
                                    @else
                                        <span></span>
                                    @endif
                                    <button type="submit" class="btn btn-primary">Post comment</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="alert alert-secondary mb-0">This ticket is closed, so new comments are disabled.</div>
                @endcan
            </div>
        </div>

        {{-- ============ RIGHT: details & actions ============ --}}
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header bg-white"><strong>Details</strong></div>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Category</span><span>{{ $ticket->category?->name ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Assigned to</span><span>{{ $ticket->assignee?->name ?? 'Unassigned' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Last updated</span><span>{{ $ticket->updated_at->diffForHumans() }}</span></li>
                    @if ($ticket->resolved_at)
                        <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Resolved</span><span>{{ $ticket->resolved_at->format('d M Y, H:i') }}</span></li>
                    @endif
                    @if ($ticket->closed_at)
                        <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Closed</span><span>{{ $ticket->closed_at->format('d M Y, H:i') }}</span></li>
                    @endif
                </ul>
            </div>

            {{-- Requester actions --}}
            @canany(['close', 'reopen'], $ticket)
                <div class="card mb-3">
                    <div class="card-header bg-white"><strong>Your ticket</strong></div>
                    <div class="card-body d-grid gap-2">
                        @can('close', $ticket)
                            <form method="POST" action="{{ route('tickets.close', $ticket) }}" onsubmit="return confirm('Close this ticket?');">
                                @csrf
                                <button class="btn btn-outline-secondary w-100" type="submit"><i class="bi bi-check2-circle me-1"></i>Close ticket</button>
                            </form>
                        @endcan
                        @can('reopen', $ticket)
                            <form method="POST" action="{{ route('tickets.reopen', $ticket) }}">
                                @csrf
                                <button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-arrow-counterclockwise me-1"></i>Reopen ticket</button>
                            </form>
                        @endcan
                    </div>
                </div>
            @endcanany

            {{-- Staff: status & priority --}}
            @can('manage', $ticket)
                <div class="card mb-3">
                    <div class="card-header bg-white"><strong>Manage ticket</strong></div>
                    <div class="card-body">
                        @can('claim', $ticket)
                            <form method="POST" action="{{ route('tickets.claim', $ticket) }}" class="mb-3">
                                @csrf
                                <button class="btn btn-success w-100" type="submit"><i class="bi bi-hand-index-thumb me-1"></i>Assign to me</button>
                            </form>
                        @endcan

                        <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                            @csrf
                            @method('PATCH')

                            <div class="mb-3">
                                <label for="status" class="form-label small mb-1">Status</label>
                                <select id="status" name="status" class="form-select form-select-sm @error('status') is-invalid @enderror">
                                    @foreach (\App\Enums\TicketStatus::cases() as $status)
                                        <option value="{{ $status->value }}" @selected($ticket->status === $status)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                                @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-3">
                                <label for="priority" class="form-label small mb-1">Priority</label>
                                <select id="priority" name="priority" class="form-select form-select-sm @error('priority') is-invalid @enderror">
                                    @foreach (\App\Enums\TicketPriority::cases() as $priority)
                                        <option value="{{ $priority->value }}" @selected($ticket->priority === $priority)>{{ $priority->label() }}</option>
                                    @endforeach
                                </select>
                                @error('priority') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <button class="btn btn-dark btn-sm w-100" type="submit">Save changes</button>
                        </form>
                    </div>
                </div>
            @endcan

            {{-- Admin: assignment --}}
            @can('assign', $ticket)
                <div class="card mb-3">
                    <div class="card-header bg-white"><strong>Assignment</strong></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('tickets.assign', $ticket) }}">
                            @csrf
                            <label for="assigned_to" class="form-label small mb-1">Support agent</label>
                            <select id="assigned_to" name="assigned_to" class="form-select form-select-sm mb-3 @error('assigned_to') is-invalid @enderror">
                                <option value="">— Unassigned —</option>
                                @foreach ($agents as $agent)
                                    <option value="{{ $agent->id }}" @selected($ticket->assigned_to === $agent->id)>{{ $agent->name }}</option>
                                @endforeach
                            </select>
                            @error('assigned_to') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
                            <button class="btn btn-dark btn-sm w-100" type="submit">Assign</button>
                        </form>
                    </div>
                </div>
            @endcan

            {{-- Activity log --}}
            <div class="card">
                <div class="card-header bg-white"><strong>Activity</strong></div>
                <ul class="list-group list-group-flush small">
                    @foreach ($activities as $activity)
                        <li class="list-group-item">
                            <div>{{ $activity->description }}</div>
                            <div class="text-muted">{{ $activity->user->name }} &middot; {{ $activity->created_at->diffForHumans() }}</div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endsection
