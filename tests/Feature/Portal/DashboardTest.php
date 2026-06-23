<?php

namespace Tests\Feature\Portal;

use App\Models\Member;
use App\Models\Organization;
use App\Models\WifiSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $organization;
    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->organization = Organization::factory()->create();
        $this->member = Member::factory()->create([
            'organization_id' => $this->organization->id,
        ]);
    }

    public function test_dashboard_requires_authentication()
    {
        $response = $this->get(route('portal.dashboard'));

        $response->assertRedirect(route('portal.login'));
    }

    public function test_authenticated_user_can_access_dashboard()
    {
        $session = WifiSession::factory()->create([
            'organization_id' => $this->organization->id,
            'member_id' => $this->member->id,
            'session_start' => now()->subMinutes(30),
            'session_end' => null,
        ]);

        $this->actingAs($this->member, 'web');
        $response = $this->get(route('portal.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Welcome back');
        $response->assertSee('Current Session');
    }

    public function test_dashboard_shows_active_session_info()
    {
        $session = WifiSession::factory()->create([
            'organization_id' => $this->organization->id,
            'member_id' => $this->member->id,
            'session_start' => now()->subMinutes(30),
            'session_end' => null,
            'device_mac' => '00:11:22:33:44:55',
        ]);

        $this->actingAs($this->member, 'web');
        $response = $this->get(route('portal.dashboard'));

        $response->assertSee('00:11:22:33:44:55');
        $response->assertSee('Active');
    }

    public function test_dashboard_shows_quick_actions()
    {
        $session = WifiSession::factory()->create([
            'organization_id' => $this->organization->id,
            'member_id' => $this->member->id,
            'session_start' => now()->subMinutes(30),
            'session_end' => null,
        ]);

        $this->actingAs($this->member, 'web');
        $response = $this->get(route('portal.dashboard'));

        $response->assertSee('Purchase Voucher');
        $response->assertSee('Session History');
        $response->assertSee('Get Support');
    }
}
