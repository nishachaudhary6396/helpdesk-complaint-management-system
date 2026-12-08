@extends('layouts.app')

@section('title', auth()->user()->isStaff() ? 'All Tickets' : 'My Tickets')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h1 class="h3 mb-0">{{ auth()->user()->isStaff() ? 'All Tickets' : 'My Tickets' }}</h1>
        <a href="{{ route('tickets.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Ticket</a>
    </div>

    <form method="GET" action="{{ route('tickets.index') }}" class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1" for="q">Search</label>
                <input type="text" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Subject or ticket #">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="status">Status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach (\App\Enums\TicketStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="priority">Priority</label>
                <select id="priority" name="priority" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach (\App\Enums\TicketPriority::cases() as $priority)
                        <option value="{{ $priority->value }}" @selected(($filters['priority'] ?? '') === $priority->value)>{{ $priority->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1" for="category_id">Category</label>
                <select id="category_id" name="category_id" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            @if (auth()->user()->isStaff())
                <div class="col-md-2">
                    <label class="form-label small mb-1" for="assigned">Assigned</label>
                    <select id="assigned" name="assigned" class="form-select form-select-sm">
                        <option value="">Anyone</option>
                        <option value="me" @selected(($filters['assigned'] ?? '') === 'me')>Me</option>
                        <option value="unassigned" @selected(($filters['assigned'] ?? '') === 'unassigned')>Unassigned</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" @selected((string) ($filters['assigned'] ?? '') === (string) $agent->id)>{{ $agent->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-md-1 d-grid">
                <button class="btn btn-sm btn-dark" type="submit">Filter</button>
            </div>
        </div>
        @if (array_filter($filters))
            <div class="mt-2"><a href="{{ route('tickets.index') }}" class="small">Clear filters</a></div>
        @endif
    </form>

    <div class="card">
        @include('tickets._table', ['rows' => $tickets, 'showRequester' => auth()->user()->isStaff()])
        @if ($tickets->hasPages())
            <div class="card-footer bg-white">{{ $tickets->links() }}</div>
        @endif
    </div>
@endsection
