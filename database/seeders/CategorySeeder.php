<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Hardware' => 'Laptops, desktops, monitors, printers and other equipment.',
            'Software' => 'Application errors, installations and licences.',
            'Network & VPN' => 'Wi-Fi, LAN, VPN and internet connectivity problems.',
            'Email & Accounts' => 'Email, password resets and account access.',
            'HR & Payroll' => 'Salary, leave, benefits and HR related complaints.',
            'Facilities' => 'Office space, air conditioning, furniture and maintenance.',
            'Workplace Complaint' => 'Conduct, harassment or other workplace concerns.',
            'Other' => 'Anything that does not fit another category.',
        ];

        foreach ($categories as $name => $description) {
            Category::updateOrCreate(['name' => $name], ['description' => $description, 'is_active' => true]);
        }
    }
}
