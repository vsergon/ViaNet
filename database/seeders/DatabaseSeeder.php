<?php

namespace Database\Seeders;

use App\Models\User;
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
        $this->call([
            SuperAdminSeeder::class,
            OrganizationAdminSeeder::class,
        ]);

        // Optionally add sample data
        if ($this->command->confirm('Would you like to seed sample data?', false)) {
            $this->call(SampleDataSeeder::class);
        }
    }
}
