<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Creates a demo organization and a default organization_admin user for it.
 *
 * Safe to run multiple times — uses firstOrCreate on both records.
 */
class OrganizationAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Create a demo organization if one does not exist
        $organization = Organization::withoutGlobalScopes()->firstOrCreate(
            ['slug' => 'demo-org'],
            [
                'name'              => 'Demo Organization',
                'category'          => 'other',
                'status'            => 'active',
                'subscription_plan' => 'starter',
            ],
        );

        // Create the organization admin user
        $user = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => 'orgadmin@vianet.local'],
            [
                'name'            => 'Organization Admin',
                'organization_id' => $organization->id,
                'phone'           => null,
                'password'        => Hash::make('password'),
                'role'            => User::ROLE_ORGANIZATION_ADMIN,
                'status'          => 'active',
            ],
        );

        // Ensure role and org are correct even if the record already existed
        $dirty = false;

        if ($user->role !== User::ROLE_ORGANIZATION_ADMIN) {
            $user->role = User::ROLE_ORGANIZATION_ADMIN;
            $dirty = true;
        }

        if (! $user->organization_id) {
            $user->organization_id = $organization->id;
            $dirty = true;
        }

        if ($dirty) {
            $user->save();
        }

        $this->command->info("Organization Admin: {$user->email}  (org: {$organization->name}, id: {$user->id})");
    }
}
