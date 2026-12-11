<?php

namespace Database\Seeders;

use App\Models\CustomerProfile;
use App\Models\EmployeeProfile;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    // Create demo staff, customers and catalogue items (safe to run once on a fresh database).
    public function run(): void
    {
        if (User::where('email', 'admin@envici.test')->exists()) {
            return;
        }

        // Helper: create an already-verified user with the password "password".
        $make = function (string $name, string $email, string $role): User {
            $user = new User(['name' => $name, 'email' => $email, 'password' => 'password', 'role' => $role, 'is_active' => true]);
            $user->forceFill(['email_verified_at' => now()])->save();

            return $user;
        };

        // Staff: one admin and two employees (one on commission, one on a fixed rate).
        $make('Alex Admin', 'admin@envici.test', 'admin');

        $commission = $make('Casey Commission', 'commission@envici.test', 'employee');
        EmployeeProfile::create(['user_id' => $commission->id, 'employee_type' => 'commission', 'fixed_commission_bp' => 0, 'admin_fee_bp' => 500]);

        $fixed = $make('Frankie Fixed', 'staff@envici.test', 'employee');
        EmployeeProfile::create(['user_id' => $fixed->id, 'employee_type' => 'non_commission', 'fixed_commission_bp' => 1200, 'admin_fee_bp' => 500]);

        // Customers: one unallocated, one allocated to the commission employee.
        $customer1 = $make('Cathy Customer', 'customer1@envici.test', 'customer');
        CustomerProfile::create(['user_id' => $customer1->id]);

        $customer2 = $make('Dan Customer', 'customer2@envici.test', 'customer');
        CustomerProfile::create(['user_id' => $customer2->id, 'allocated_employee_id' => $commission->id]);

        // Catalogue (prices in cents).
        $items = [
            ['Classic cotton T-shirt', 'Soft 180gsm cotton tee, available for front or back print.', 18500],
            ['Heavyweight hoodie', 'Brushed-fleece pullover hoodie with kangaroo pocket.', 42500],
            ['Ceramic coffee mug', '330ml white ceramic mug, dishwasher safe, full-wrap print.', 9500],
            ['Six-panel cap', 'Adjustable cotton cap with an embroidery-friendly front panel.', 12000],
            ['Canvas tote bag', 'Natural 280gsm canvas tote with reinforced handles.', 8500],
            ['Business cards (box of 500)', '400gsm matt laminated cards, double-sided print.', 35000],
            ['Insulated water bottle', '500ml stainless steel bottle that keeps drinks cold for 24 hours.', 21000],
            ['Roll-up banner stand', 'Aluminium roll-up stand with a printed 850 x 2000mm banner.', 99000],
            ['Pop-up banner stand', 'Lightweight pop-up banner stand with carry bag.', 115000],
        ];
        foreach ($items as [$name, $description, $price]) {
            Item::create(['name' => $name, 'description' => $description, 'base_price_cents' => $price]);
        }

        // A retired item that is hidden from customers, with two substitutes (to demonstrate the unavailable-item flow).
        $retired = Item::create([
            'name' => 'Pull-up banner (retired)',
            'description' => 'Our previous banner model. No longer offered.',
            'base_price_cents' => 89000,
            'hidden_from_customers' => true,
        ]);
        $retired->substitutes()->attach(Item::whereIn('name', ['Roll-up banner stand', 'Pop-up banner stand'])->pluck('id')->all());
    }
}
