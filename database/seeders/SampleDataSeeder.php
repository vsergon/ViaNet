<?php

namespace Database\Seeders;

use App\Models\Advertisement;
use App\Models\Campaign;
use App\Models\Member;
use App\Models\MemberGroup;
use App\Models\OrganizationSetting;
use App\Models\PortalPage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $organization = \App\Models\Organization::where('slug', 'demo-org')->first();

        if (! $organization) {
            $this->command->error('Demo organization not found. Please run OrganizationAdminSeeder first.');
            return;
        }

        // Create organization settings
        OrganizationSetting::firstOrCreate(
            ['organization_id' => $organization->id],
            [
                'portal_mode' => 'hybrid',
                'authentication_mode' => 'hybrid',
                'ad_required' => true,
                'session_duration_minutes' => 60,
                'returning_visitor_grace_minutes' => 30,
                'primary_color' => '#0D6EFD',
                'secondary_color' => '#0A58CA',
                'ad_enabled' => true,
                'analytics_enabled' => true,
            ]
        );

        // Create member groups
        $groups = [
            ['name' => 'Students', 'description' => 'Student members'],
            ['name' => 'Staff', 'description' => 'Staff members'],
            ['name' => 'Visitors', 'description' => 'Visitor members'],
        ];

        foreach ($groups as $group) {
            MemberGroup::firstOrCreate(
                [
                    'organization_id' => $organization->id,
                    'name' => $group['name'],
                ],
                [
                    'description' => $group['description'],
                ]
            );
        }

        // Create sample members
        $memberGroup = MemberGroup::where('organization_id', $organization->id)->first();

        for ($i = 1; $i <= 10; $i++) {
            Member::firstOrCreate(
                [
                    'organization_id' => $organization->id,
                    'member_number' => 'MEM'.str_pad($i, 4, '0', STR_PAD_LEFT),
                ],
                [
                    'member_group_id' => $memberGroup?->id,
                    'full_name' => "Sample Member {$i}",
                    'email' => "member{$i}@example.com",
                    'phone' => '+25470000000'.$i,
                    'password' => Hash::make('password'),
                    'member_type' => 'standard',
                    'status' => 'active',
                ]
            );
        }

        // Create sample campaign
        $campaign = Campaign::firstOrCreate(
            [
                'organization_id' => $organization->id,
                'name' => 'Summer Campaign',
            ],
            [
                'start_date' => now()->subDays(7),
                'end_date' => now()->addDays(30),
                'status' => 'active',
            ]
        );

        // Create sample advertisements
        $ads = [
            ['title' => 'Welcome Ad', 'media_type' => 'image', 'duration_seconds' => 10],
            ['title' => 'Promotion Ad', 'media_type' => 'image', 'duration_seconds' => 15],
            ['title' => 'Event Ad', 'media_type' => 'video', 'duration_seconds' => 30],
        ];

        foreach ($ads as $ad) {
            $advertisement = Advertisement::firstOrCreate(
                [
                    'organization_id' => $organization->id,
                    'title' => $ad['title'],
                ],
                [
                    'description' => 'Sample advertisement for '.$ad['title'],
                    'media_type' => $ad['media_type'],
                    'file_path' => '/storage/sample-'.$ad['media_type'].'.jpg',
                    'duration_seconds' => $ad['duration_seconds'],
                    'status' => 'active',
                ]
            );

            // Attach to campaign
            if ($campaign && ! $campaign->advertisements()->where('advertisements.id', $advertisement->id)->exists()) {
                $campaign->advertisements()->attach($advertisement->id);
            }
        }

        // Create sample portal pages
        $pages = [
            ['page_name' => 'Landing Page', 'page_type' => 'landing'],
            ['page_name' => 'Login Page', 'page_type' => 'login'],
            ['page_name' => 'Terms Page', 'page_type' => 'terms'],
        ];

        foreach ($pages as $page) {
            PortalPage::firstOrCreate(
                [
                    'organization_id' => $organization->id,
                    'page_name' => $page['page_name'],
                ],
                [
                    'page_type' => $page['page_type'],
                    'content' => [
                        'blocks' => [
                            ['type' => 'hero', 'content' => 'Welcome to our WiFi'],
                        ],
                    ],
                    'status' => 'active',
                ]
            );
        }

        $this->command->info('Sample data seeded successfully.');
    }
}
