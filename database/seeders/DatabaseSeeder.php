<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\ShipFromAddress;
use App\Models\User;
use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin2@example.com',
            'role' => User::ROLE_ADMIN,
            'is_approved' => true,
        ]);

        $customer = User::factory()->pending()->create([
            'name' => 'Sample Customer',
            'email' => 'customer2@example.com',
        ]);

        Customer::factory()->create([
            'user_id' => $customer->id,
            'margin_percent' => 0,
        ]);

        ShipFromAddress::factory()->default()->create([
            'user_id' => $customer->id,
            'nickname' => 'Main Warehouse',
            'name' => 'Sample Customer',
            'phone' => '813-555-5555',
            'company' => 'Sample Customer LLC',
            'address_line1' => '123 Any Street',
            'address_line2' => null,
            'city' => 'Tampa',
            'state' => 'FL',
            'postal_code' => '33614',
            'country_code' => 'US',
            'is_residential' => false,
        ]);

        Setting::set('default_margin_percent', 0);
    }
}
