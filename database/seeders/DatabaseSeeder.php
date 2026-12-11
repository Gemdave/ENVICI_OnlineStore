<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Load the demo data used for testing and client demonstrations.
    public function run(): void
    {
        $this->call(DemoSeeder::class);
    }
}
