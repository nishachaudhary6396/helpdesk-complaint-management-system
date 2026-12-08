<?php

namespace Tests\Feature;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_create_a_ticket(): void
    {
        $employee = User::factory()->employee()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs($employee)->post(route('tickets.store'), [
            'subject' => 'Printer is broken',
            'description' => 'It prints blank pages.',
            'category_id' => $category->id,
            'priority' => 'high',
        ]);

        $ticket = Ticket::first();
        $response->assertRedirect(route('tickets.show', $ticket));

        $this->assertSame('HD-'.str_pad((string) $ticket->id, 6, '0', STR_PAD_LEFT), $ticket->ticket_number);
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertSame(TicketPriority::High, $ticket->priority);
        $this->assertSame($employee->id, $ticket->created_by);
        $this->assertNull($ticket->assigned_to);
        $this->assertDatabaseHas('ticket_activities', ['ticket_id' => $ticket->id, 'action' => 'created']);
    }

    public function test_ticket_creation_is_validated(): void
    {
        $employee = User::factory()->employee()->create();
        $inactive = Category::factory()->create(['is_active' => false]);

        $this->actingAs($employee)->post(route('tickets.store'), [
            'subject' => '',
            'description' => '',
            'category_id' => $inactive->id,
            'priority' => 'banana',
        ])->assertSessionHasErrors(['subject', 'description', 'category_id', 'priority']);

        $this->assertSame(0, Ticket::count());
    }

    public function test_agent_can_claim_an_unassigned_ticket(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create();

        $this->actingAs($agent)->post(route('tickets.claim', $ticket))->assertRedirect();

        $ticket->refresh();
        $this->assertSame($agent->id, $ticket->assigned_to);
        $this->assertSame(TicketStatus::InProgress, $ticket->status);
        $this->assertDatabaseHas('ticket_activities', ['ticket_id' => $ticket->id, 'action' => 'assigned']);
    }

    public function test_agent_cannot_claim_a_ticket_that_is_already_assigned(): void
    {
        $owner = User::factory()->agent()->create();
        $other = User::factory()->agent()->create();
        $ticket = Ticket::factory()->assignedTo($owner)->create();

        $this->actingAs($other)->post(route('tickets.claim', $ticket))->assertForbidden();
        $this->assertSame($owner->id, $ticket->fresh()->assigned_to);
    }

    public function test_admin_can_assign_and_unassign_a_ticket(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create();

        $this->actingAs($admin)->post(route('tickets.assign', $ticket), ['assigned_to' => $agent->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($agent->id, $ticket->fresh()->assigned_to);

        $this->actingAs($admin)->post(route('tickets.assign', $ticket), ['assigned_to' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($ticket->fresh()->assigned_to);
    }

    public function test_tickets_can_only_be_assigned_to_active_agents(): void
    {
        $admin = User::factory()->admin()->create();
        $ticket = Ticket::factory()->create();

        $employee = User::factory()->employee()->create();
        $inactiveAgent = User::factory()->agent()->inactive()->create();

        foreach ([$employee, $inactiveAgent] as $invalid) {
            $this->actingAs($admin)->post(route('tickets.assign', $ticket), ['assigned_to' => $invalid->id])
                ->assertSessionHasErrors('assigned_to');
        }

        $this->assertNull($ticket->fresh()->assigned_to);
    }

    public function test_agents_and_employees_cannot_assign_tickets(): void
    {
        $agent = User::factory()->agent()->create();
        $employee = User::factory()->employee()->create();
        $ticket = Ticket::factory()->create(['created_by' => $employee->id]);

        $this->actingAs($agent)->post(route('tickets.assign', $ticket), ['assigned_to' => $agent->id])->assertForbidden();
        $this->actingAs($employee)->post(route('tickets.assign', $ticket), ['assigned_to' => $agent->id])->assertForbidden();
    }

    public function test_staff_can_update_status_and_priority_and_changes_are_logged(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->priority(TicketPriority::Low)->assignedTo($agent)->create();

        $this->actingAs($agent)->patch(route('tickets.update', $ticket), [
            'status' => 'resolved',
            'priority' => 'urgent',
        ])->assertSessionHasNoErrors();

        $ticket->refresh();
        $this->assertSame(TicketStatus::Resolved, $ticket->status);
        $this->assertSame(TicketPriority::Urgent, $ticket->priority);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertNull($ticket->closed_at);

        $this->assertDatabaseHas('ticket_activities', ['ticket_id' => $ticket->id, 'action' => 'status_changed']);
        $this->assertDatabaseHas('ticket_activities', ['ticket_id' => $ticket->id, 'action' => 'priority_changed']);
    }

    public function test_moving_a_ticket_back_to_open_clears_resolution_timestamps(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->status(TicketStatus::Closed)->create();

        $this->actingAs($agent)->patch(route('tickets.update', $ticket), [
            'status' => 'open',
            'priority' => $ticket->priority->value,
        ]);

        $ticket->refresh();
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertNull($ticket->resolved_at);
        $this->assertNull($ticket->closed_at);
    }

    public function test_agent_starting_work_on_an_unassigned_ticket_takes_ownership(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create();

        $this->actingAs($agent)->patch(route('tickets.update', $ticket), [
            'status' => 'in_progress',
            'priority' => $ticket->priority->value,
        ]);

        $this->assertSame($agent->id, $ticket->fresh()->assigned_to);
    }

    public function test_employee_cannot_change_status_or_priority(): void
    {
        $employee = User::factory()->employee()->create();
        $ticket = Ticket::factory()->create(['created_by' => $employee->id]);

        $this->actingAs($employee)->patch(route('tickets.update', $ticket), [
            'status' => 'closed',
            'priority' => 'urgent',
        ])->assertForbidden();

        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
    }

    public function test_status_update_rejects_invalid_values(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create();

        $this->actingAs($agent)->patch(route('tickets.update', $ticket), ['status' => 'nope', 'priority' => 'nope'])
            ->assertSessionHasErrors(['status', 'priority']);
    }

    public function test_requester_can_close_and_reopen_their_ticket(): void
    {
        $employee = User::factory()->employee()->create();
        $ticket = Ticket::factory()->create(['created_by' => $employee->id]);

        $this->actingAs($employee)->post(route('tickets.close', $ticket))->assertRedirect();
        $this->assertSame(TicketStatus::Closed, $ticket->fresh()->status);
        $this->assertNotNull($ticket->fresh()->closed_at);

        $this->actingAs($employee)->post(route('tickets.reopen', $ticket))->assertRedirect();
        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
        $this->assertNull($ticket->fresh()->closed_at);
    }

    public function test_employee_cannot_close_or_reopen_someone_elses_ticket(): void
    {
        $employee = User::factory()->employee()->create();
        $ticket = Ticket::factory()->status(TicketStatus::Resolved)->create();

        $this->actingAs($employee)->post(route('tickets.close', $ticket))->assertForbidden();
        $this->actingAs($employee)->post(route('tickets.reopen', $ticket))->assertForbidden();
    }

    public function test_comments_can_be_added_and_employees_cannot_post_internal_notes(): void
    {
        $employee = User::factory()->employee()->create();
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['created_by' => $employee->id]);

        $this->actingAs($employee)->post(route('tickets.comments.store', $ticket), [
            'body' => 'Any update on this?',
            'is_internal' => '1', // must be ignored for employees
        ])->assertRedirect();

        $this->assertDatabaseHas('ticket_comments', ['ticket_id' => $ticket->id, 'user_id' => $employee->id, 'is_internal' => false]);

        $this->actingAs($agent)->post(route('tickets.comments.store', $ticket), [
            'body' => 'Escalating to vendor.',
            'is_internal' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('ticket_comments', ['ticket_id' => $ticket->id, 'user_id' => $agent->id, 'is_internal' => true]);
    }

    public function test_comment_body_is_required_and_closed_tickets_reject_comments(): void
    {
        $employee = User::factory()->employee()->create();
        $open = Ticket::factory()->create(['created_by' => $employee->id]);
        $closed = Ticket::factory()->status(TicketStatus::Closed)->create(['created_by' => $employee->id]);

        $this->actingAs($employee)->post(route('tickets.comments.store', $open), ['body' => ''])
            ->assertSessionHasErrors('body');

        $this->actingAs($employee)->post(route('tickets.comments.store', $closed), ['body' => 'Hello?'])
            ->assertForbidden();
    }
}
