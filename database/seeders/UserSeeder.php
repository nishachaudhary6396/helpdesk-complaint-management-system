<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Demo accounts - every password is "password". Change these before any real deployment.
     */
    public function run(): void
    {
        $users = [
            ['Alex Admin', 'admin@helpdesk.test', Role::Admin, 'IT'],
            ['Sam Support', 'agent1@helpdesk.test', Role::Agent, 'IT Support'],
            ['Priya Support', 'agent2@helpdesk.test', Role::Agent, 'IT Support'],
            ['Eva Employee', 'employee1@helpdesk.test', Role::Employee, 'Finance'],
            ['Rahul Employee', 'employee2@helpdesk.test', Role::Employee, 'Sales'],
            ['Nina Employee', 'employee3@helpdesk.test', Role::Employee, 'HR'],
        ];

        foreach ($users as [$name, $email, $role, $department]) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => 'password', // hashed by the model cast
                    'role' => $role->value,
                    'department' => $department,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
