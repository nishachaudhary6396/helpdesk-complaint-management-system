<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $data = match (true) {
            $user->isAdmin() => $this->adminData(),
            $user->isAgent() => $this->agentData($user),
            default => $this->employeeData($user),
        };

        return view('dashboard', $data + ['user' => $user]);
    }

    private function statusCounts(?int $userId = null): array
    {
        $counts = Ticket::query()
            ->when($userId, fn ($q) => $q->where('created_by', $userId))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $result = [];
        foreach (TicketStatus::cases() as $status) {
            $result[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return $result;
    }

    private function employeeData(User $user): array
    {
        return [
            'statusCounts' => $this->statusCounts($user->id),
            'recentTickets' => Ticket::with(['category', 'assignee'])
                ->where('created_by', $user->id)
                ->latest()->limit(5)->get(),
        ];
    }

    private function agentData(User $user): array
    {
        return [
            'stats' => [
                'unassigned' => Ticket::active()->whereNull('assigned_to')->count(),
                'mine' => Ticket::active()->where('assigned_to', $user->id)->count(),
                'urgent' => Ticket::active()->where('priority', TicketPriority::Urgent->value)->count(),
                'resolved' => Ticket::where('assigned_to', $user->id)
                    ->where('status', TicketStatus::Resolved->value)->count(),
            ],
            'queue' => Ticket::with(['category', 'creator'])
                ->active()->whereNull('assigned_to')
                ->orderByPriority()->oldest()->limit(6)->get(),
            'myTickets' => Ticket::with(['category', 'creator'])
                ->active()->where('assigned_to', $user->id)
                ->orderByPriority()->oldest()->limit(6)->get(),
        ];
    }

    private function adminData(): array
    {
        $priorityCounts = Ticket::active()
            ->selectRaw('priority, COUNT(*) as total')
            ->groupBy('priority')
            ->pluck('total', 'priority');

        return [
            'statusCounts' => $this->statusCounts(),
            'totalTickets' => Ticket::count(),
            'unassigned' => Ticket::active()->whereNull('assigned_to')->count(),
            'priorityCounts' => collect(TicketPriority::cases())->mapWithKeys(
                fn ($p) => [$p->value => (int) ($priorityCounts[$p->value] ?? 0)]
            ),
            'userCounts' => collect(Role::cases())->mapWithKeys(
                fn ($r) => [$r->value => User::where('role', $r->value)->count()]
            ),
            'agentWorkload' => User::assignableAgents()
                ->withCount([
                    'assignedTickets as active_count' => fn ($q) => $q->active(),
                    'assignedTickets as resolved_count' => fn ($q) => $q->where('status', TicketStatus::Resolved->value),
                ])->get(),
            'categoryStats' => Category::withCount('tickets')->orderByDesc('tickets_count')->limit(6)->get(),
            'recentTickets' => Ticket::with(['category', 'creator', 'assignee'])->latest()->limit(6)->get(),
        ];
    }
}
