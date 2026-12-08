<?php

namespace Database\Factories;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subject' => fake()->sentence(6),
            'description' => fake()->paragraphs(2, true),
            'category_id' => Category::factory(),
            'priority' => fake()->randomElement(TicketPriority::cases())->value,
            'status' => TicketStatus::Open->value,
            'created_by' => User::factory(),
            'assigned_to' => null,
        ];
    }

    public function status(TicketStatus $status): static
    {
        return $this->state(function () use ($status) {
            return match ($status) {
                TicketStatus::Resolved => ['status' => $status->value, 'resolved_at' => now()],
                TicketStatus::Closed => ['status' => $status->value, 'resolved_at' => now(), 'closed_at' => now()],
                default => ['status' => $status->value],
            };
        });
    }

    public function priority(TicketPriority $priority): static
    {
        return $this->state(fn () => ['priority' => $priority->value]);
    }

    public function assignedTo(User $agent): static
    {
        return $this->state(fn () => ['assigned_to' => $agent->id]);
    }
}
