<?php

namespace Tests\Feature\Portal;

use App\Models\Notice;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\PortalPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalExperienceTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organization = Organization::create([
            'name' => 'Grand Hotel',
            'slug' => 'grand-hotel',
            'category' => 'hotel',
            'status' => 'active',
        ]);

        OrganizationSetting::create([
            'organization_id' => $this->organization->id,
            'portal_mode' => 'hybrid',
            'authentication_mode' => 'ad_plus_login',
            'ad_required' => false,
            'session_duration_minutes' => 60,
            'returning_visitor_grace_minutes' => 30,
            'primary_color' => '#7c3aed',
            'secondary_color' => '#5b21b6',
            'ad_enabled' => false,
            'analytics_enabled' => true,
        ]);

        PortalPage::create([
            'organization_id' => $this->organization->id,
            'page_name' => 'Welcome',
            'page_type' => 'splash',
            'content' => [
                'headline' => 'Welcome to Grand Hotel WiFi',
                'subtitle' => 'Enjoy premium guest connectivity.',
                'primary_button_text' => 'Connect Now',
            ],
            'status' => 'active',
        ]);

        Notice::create([
            'organization_id' => $this->organization->id,
            'title' => 'Spa Promotion',
            'content' => '20% off spa treatments today.',
            'category' => 'promotion',
            'priority' => 'normal',
            'publish_at' => now()->subHour(),
            'expire_at' => now()->addDay(),
            'status' => 'published',
        ]);
    }

    public function test_org_scoped_portal_home_renders_branded_experience(): void
    {
        $response = $this->get(route('portal.experience.show', $this->organization->slug));

        $response->assertOk();
        $response->assertSee('Grand Hotel');
        $response->assertSee('Welcome to Grand Hotel WiFi');
        $response->assertSee('Spa Promotion');
        $response->assertSee('Connect to Internet');
        $response->assertSee('--portal-primary: #7c3aed');
    }

    public function test_legacy_portal_routes_remain_available(): void
    {
        $response = $this->get(route('portal.home'));

        $response->assertOk();
        $response->assertSee('Connect to WiFi');
    }

    public function test_portal_login_alias_redirects_to_legacy_home(): void
    {
        $response = $this->get(route('portal.login'));

        $response->assertRedirect('/portal');
    }

    public function test_portal_api_config_is_available(): void
    {
        $response = $this->getJson('/api/v1/portal/'.$this->organization->slug.'/config');

        $response->assertOk();
        $response->assertJsonPath('organization.name', 'Grand Hotel');
        $response->assertJsonPath('organization.primary_color', '#7c3aed');
    }
}
