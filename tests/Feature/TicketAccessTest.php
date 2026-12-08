<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_only_sees_their_own_tickets(): void
    {
        $me = User::factory()->employee()->create();
        $other = User::factory()->employee()->create();

        $mine = Ticket::factory()->create(['created_by' => $me->id, 'subject' => 'My own problem']);
        $theirs = Ticket::factory()->create(['created_by' => $other->id, 'subject' => 'Somebody elses problem']);

        $this->actingAs($me)->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('My own problem')
            ->assertDontSee('Somebody elses problem');
    }

    public function test_employee_cannot_open_another_employees_ticket(): void
    {
        $me = User::factory()->employee()->create();
        $ticket = Ticket::factory()->create();

        $this->actingAs($me)->get(route('tickets.show', $ticket))->assertForbidden();
        $this->actingAs($me)->post(route('tickets.comments.store', $ticket), ['body' => 'hi'])->assertForbidden();
    }

    public function test_agents_and_admins_can_open_any_ticket(): void
    {
        $ticket = Ticket::factory()->create();

        foreach ([User::factory()->agent()->create(), User::factory()->admin()->create()] as $staff) {
            $this->actingAs($staff)->get(route('tickets.show', $ticket))
                ->assertOk()
                ->assertSee($ticket->ticket_number);
        }
    }

    public function test_internal_notes_are_hidden_from_the_requester_but_visible_to_staff(): void
    {
        $employee = User::factory()->employee()->create();
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['created_by' => $employee->id]);

        TicketComment::create(['ticket_id' => $ticket->id, 'user_id' => $agent->id, 'body' => 'Public reply text', 'is_internal' => false]);
        TicketComment::create(['ticket_id' => $ticket->id, 'user_id' => $agent->id, 'body' => 'Secret staff note', 'is_internal' => true]);

        $this->actingAs($employee)->get(route('tickets.show', $ticket))
            ->assertSee('Public reply text')
            ->assertDontSee('Secret staff note');

        $this->actingAs($agent)->get(route('tickets.show', $ticket))
            ->assertSee('Public reply text')
            ->assertSee('Secret staff note');
    }

    public function test_only_admins_can_reach_user_and_category_management(): void
    {
        $routes = [route('users.index'), route('users.create'), route('categories.index'), route('categories.create')];

        foreach (['employee', 'agent'] as $role) {
            $user = User::factory()->{$role}()->create();
            foreach ($routes as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }
        }

        $admin = User::factory()->admin()->create();
        foreach ($routes as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_staff_can_filter_tickets_but_employees_cannot_widen_their_scope(): void
    {
        $agent = User::factory()->agent()->create();
        $employee = User::factory()->employee()->create();

        Ticket::factory()->create(['subject' => 'Assigned to agent', 'assigned_to' => $agent->id]);
        Ticket::factory()->create(['subject' => 'Nobody has this one']);
        Ticket::factory()->create(['subject' => 'Employee own ticket', 'created_by' => $employee->id]);

        $this->actingAs($agent)->get(route('tickets.index', ['assigned' => 'unassigned']))
            ->assertSee('Nobody has this one')
            ->assertDontSee('Assigned to agent');

        $this->actingAs($agent)->get(route('tickets.index', ['assigned' => 'me']))
            ->assertSee('Assigned to agent')
            ->assertDontSee('Nobody has this one');

        // The assigned filter is ignored for employees; they still only see their own tickets.
        $this->actingAs($employee)->get(route('tickets.index', ['assigned' => 'unassigned']))
            ->assertSee('Employee own ticket')
            ->assertDontSee('Nobody has this one');
    }

    public function test_search_filters_by_subject_and_ticket_number(): void
    {
        $agent = User::factory()->agent()->create();
        $a = Ticket::factory()->create(['subject' => 'Broken keyboard']);
        Ticket::factory()->create(['subject' => 'Wifi dropping']);

        $this->actingAs($agent)->get(route('tickets.index', ['q' => 'keyboard']))
            ->assertSee('Broken keyboard')->assertDontSee('Wifi dropping');

        $this->actingAs($agent)->get(route('tickets.index', ['q' => $a->fresh()->ticket_number]))
            ->assertSee('Broken keyboard')->assertDontSee('Wifi dropping');
    }
}
