<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    public function run(): void
    {
        if (Ticket::exists()) {
            return; // don't duplicate demo tickets on re-seed
        }

        $employees = User::where('role', Role::Employee->value)->get();
        $agents = User::where('role', Role::Agent->value)->get();
        $categories = Category::all();

        if ($employees->isEmpty() || $agents->isEmpty() || $categories->isEmpty()) {
            return;
        }

        $samples = [
            ['Laptop will not boot after update', 'My laptop shows a black screen after the latest Windows update. I have tried restarting several times.'],
            ['VPN keeps disconnecting', 'The VPN drops every 10-15 minutes while working from home, which interrupts video calls.'],
            ['Cannot access shared finance folder', 'I get an "access denied" message when opening the Finance shared drive since Monday.'],
            ['Salary slip for last month missing', 'The payslip for last month is not visible in the portal. Please check.'],
            ['Air conditioning too cold on 3rd floor', 'The AC on the 3rd floor is set far too low and several people are uncomfortable.'],
            ['Request to install design software', 'I need Figma installed on my workstation for the upcoming marketing project.'],
            ['Printer on 2nd floor is jammed', 'The shared printer keeps showing a paper jam error even though no paper is stuck.'],
            ['Colleague behaviour in meetings', 'I would like to raise a concern about repeated disrespectful comments during team meetings.'],
            ['Email not syncing on phone', 'Work email stopped syncing on my mobile since I changed my password.'],
            ['Monitor flickering', 'My second monitor flickers every few minutes. Cable was replaced but the issue remains.'],
            ['Password reset link not arriving', 'I requested a password reset three times but never received the email.'],
            ['Desk chair broken', 'The hydraulic lift on my chair is broken and I cannot adjust the height.'],
        ];

        $statuses = [
            TicketStatus::Open, TicketStatus::Open, TicketStatus::Open, TicketStatus::InProgress,
            TicketStatus::InProgress, TicketStatus::InProgress, TicketStatus::Resolved,
            TicketStatus::Resolved, TicketStatus::Closed, TicketStatus::Open, TicketStatus::InProgress, TicketStatus::Closed,
        ];

        foreach ($samples as $i => [$subject, $description]) {
            $status = $statuses[$i];
            $requester = $employees[$i % $employees->count()];
            $agent = $agents[$i % $agents->count()];
            $assigned = $status === TicketStatus::Open && $i % 2 === 0 ? null : $agent;

            $ticket = Ticket::factory()
                ->status($status)
                ->create([
                    'subject' => $subject,
                    'description' => $description,
                    'category_id' => $categories[$i % $categories->count()]->id,
                    'priority' => ['low', 'medium', 'high', 'urgent'][$i % 4],
                    'created_by' => $requester->id,
                    'assigned_to' => $assigned?->id,
                    'created_at' => now()->subDays(12 - $i),
                    'updated_at' => now()->subDays(12 - $i),
                ]);

            $ticket->logActivity($requester, 'created', 'Ticket created');

            if ($assigned) {
                $ticket->logActivity($agent, 'assigned', "Assigned to {$agent->name}");
                $ticket->comments()->create([
                    'user_id' => $agent->id,
                    'body' => 'Thanks for reporting this. I am looking into it now and will update you shortly.',
                ]);
                $ticket->comments()->create([
                    'user_id' => $agent->id,
                    'body' => 'Checked the logs - looks like a known issue. Escalating to the vendor if the workaround fails.',
                    'is_internal' => true,
                ]);
            }

            if ($status !== TicketStatus::Open) {
                $ticket->logActivity($agent, 'status_changed', "Status changed from Open to {$status->label()}");
            }
        }
    }
}
