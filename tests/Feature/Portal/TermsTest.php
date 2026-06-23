<?php

namespace Tests\Feature\Portal;

use App\Models\Organization;
use App\Models\TermsAcceptance;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TermsTest extends TestCase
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

    public function test_terms_page_loads()
    {
        $response = $this->get(route('portal.terms'));

        $response->assertStatus(200);
        $response->assertSee('Terms of Service');
        $response->assertSee('Acceptance of Terms');
    }

    public function test_user_can_accept_terms()
    {
        $this->actingAs($this->member, 'web');

        $response = $this->post(route('portal.accept.terms'), [
            'accept_terms' => true,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('terms_acceptances', [
            'member_id' => $this->member->id,
        ]);
    }

    public function test_terms_acceptance_requires_checkbox()
    {
        $this->actingAs($this->member, 'web');

        $response = $this->post(route('portal.accept.terms'), [
            'accept_terms' => false,
        ]);

        $response->assertSessionHasErrors('accept_terms');
    }

    public function test_terms_acceptance_is_recorded()
    {
        $this->actingAs($this->member, 'web');

        $this->post(route('portal.accept.terms'), [
            'accept_terms' => true,
        ]);

        $acceptance = TermsAcceptance::where('member_id', $this->member->id)->first();
        
        $this->assertNotNull($acceptance);
        $this->assertEquals($this->organization->id, $acceptance->organization_id);
    }
}
