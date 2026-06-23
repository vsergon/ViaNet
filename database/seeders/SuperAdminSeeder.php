<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates a default super_admin user.
 *
 * Safe to run multiple times — uses firstOrCreate so it won't
 * duplicate the record on repeated runs.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => 'superadmin@vianet.local'],
            [
                'name'     => 'Super Admin',
                'phone'    => null,
                'password' => Hash::make('password'),
                'role'     => User::ROLE_SUPER_ADMIN,
                'status'   => 'active',
            ],
        );

        // Ensure role is correct even if the record already existed
        if ($user->role !== User::ROLE_SUPER_ADMIN) {
            $user->assignRole(User::ROLE_SUPER_ADMIN);
        }

        $this->command->info("Super Admin: {$user->email}  (id: {$user->id})");
    }
}
