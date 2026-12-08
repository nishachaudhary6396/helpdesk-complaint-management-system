@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h1 class="h3 mb-0">Welcome back, {{ $user->name }}</h1>
            <span class="text-muted">Signed in as <x-role-badge :role="$user->role" /></span>
        </div>
        <a href="{{ route('tickets.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Ticket</a>
    </div>

    {{-- =================== EMPLOYEE =================== --}}
    @if ($user->isEmployee())
        <div class="row g-3 mb-4">
            @foreach (\App\Enums\TicketStatus::cases() as $status)
                <div class="col-6 col-lg-3">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="text-muted small text-uppercase">{{ $status->label() }}</div>
                            <div class="display-6 text-{{ $status->badge() }}">{{ $statusCounts[$status->value] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <strong>My recent tickets</strong>
                <a href="{{ route('tickets.index') }}" class="small">View all</a>
            </div>
            @include('tickets._table', ['rows' => $recentTickets, 'showRequester' => false])
        </div>

    {{-- =================== AGENT =================== --}}
    @elseif ($user->isAgent())
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card stat-card h-100"><div class="card-body">
                    <div class="text-muted small text-uppercase">Unassigned queue</div>
                    <div class="display-6 text-primary">{{ $stats['unassigned'] }}</div>
                </div></div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card stat-card h-100"><div class="card-body">
                    <div class="text-muted small text-uppercase">Assigned to me</div>
                    <div class="display-6 text-warning">{{ $stats['mine'] }}</div>
                </div></div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card stat-card h-100"><div class="card-body">
                    <div class="text-muted small text-uppercase">Urgent (active)</div>
                    <div class="display-6 text-danger">{{ $stats['urgent'] }}</div>
                </div></div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card stat-card h-100"><div class="card-body">
                    <div class="text-muted small text-uppercase">Resolved by me</div>
                    <div class="display-6 text-success">{{ $stats['resolved'] }}</div>
                </div></div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <strong>My active tickets</strong>
                <a href="{{ route('tickets.index', ['assigned' => 'me']) }}" class="small">View all</a>
            </div>
            @include('tickets._table', ['rows' => $myTickets, 'showRequester' => true])
        </div>

        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <strong>Unassigned queue <span class="text-muted fw-normal">(highest priority first)</span></strong>
                <a href="{{ route('tickets.index', ['assigned' => 'unassigned']) }}" class="small">View all</a>
            </div>
            @include('tickets._table', ['rows' => $queue, 'showRequester' => true])
        </div>

    {{-- =================== ADMIN =================== --}}
    @else
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card stat-card h-100"><div class="card-body">
                    <div class="text-muted small text-uppercase">Total tickets</div>
                    <div class="display-6">{{ $totalTickets }}</div>
                </div></div>
            </div>
            @foreach ([\App\Enums\TicketStatus::Open, \App\Enums\TicketStatus::InProgress, \App\Enums\TicketStatus::Resolved] as $status)
                <div class="col-6 col-lg-3">
                    <div class="card stat-card h-100"><div class="card-body">
                        <div class="text-muted small text-uppercase">{{ $status->label() }}</div>
                        <div class="display-6 text-{{ $status->badge() }}">{{ $statusCounts[$status->value] }}</div>
                    </div></div>
                </div>
            @endforeach
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header bg-white"><strong>Active tickets by priority</strong></div>
                    <div class="card-body">
                        @php($activeTotal = max($priorityCounts->sum(), 1))
                        @foreach (\App\Enums\TicketPriority::cases() as $priority)
                            <div class="d-flex justify-content-between small mb-1">
                                <span>{{ $priority->label() }}</span><span>{{ $priorityCounts[$priority->value] }}</span>
                            </div>
                            <div class="progress mb-3" style="height: 8px;">
                                <div class="progress-bar bg-{{ $priority->badge() }}" style="width: {{ round($priorityCounts[$priority->value] / $activeTotal * 100) }}%"></div>
                            </div>
                        @endforeach
                        <div class="small text-muted">Unassigned active tickets: <strong>{{ $unassigned }}</strong></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header bg-white"><strong>Agent workload</strong></div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light"><tr><th>Agent</th><th class="text-end">Active</th><th class="text-end">Resolved</th></tr></thead>
                            <tbody>
                            @forelse ($agentWorkload as $agent)
                                <tr><td>{{ $agent->name }}</td><td class="text-end">{{ $agent->active_count }}</td><td class="text-end">{{ $agent->resolved_count }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-muted text-center py-3">No agents yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header bg-white"><strong>Top categories</strong></div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light"><tr><th>Category</th><th class="text-end">Tickets</th></tr></thead>
                            <tbody>
                            @forelse ($categoryStats as $category)
                                <tr><td>{{ $category->name }}</td><td class="text-end">{{ $category->tickets_count }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="text-muted text-center py-3">No categories yet.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white small text-muted">
                        Users: {{ $userCounts['employee'] }} employees &middot; {{ $userCounts['agent'] }} agents &middot; {{ $userCounts['admin'] }} admins
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <strong>Latest tickets</strong>
                <a href="{{ route('tickets.index') }}" class="small">View all</a>
            </div>
            @include('tickets._table', ['rows' => $recentTickets, 'showRequester' => true])
        </div>
    @endif
@endsection
