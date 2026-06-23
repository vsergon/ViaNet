<?php

namespace Tests\Feature\Portal;

use App\Models\Member;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();
        $this->organization = Organization::factory()->create();
    }

    public function test_login_page_loads()
    {
        $response = $this->get(route('portal.login'));

        $response->assertStatus(200);
        $response->assertSee('Connect to WiFi');
        $response->assertSee('Phone Number');
        $response->assertSee('Voucher Code');
    }

    public function test_user_can_submit_phone_number()
    {
        $response = $this->post(route('portal.login.phone'), [
            'phone' => '0712345678',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
    }

    public function test_phone_number_validation_requires_valid_format()
    {
        $response = $this->post(route('portal.login.phone'), [
            'phone' => 'invalid',
        ]);

        $response->assertSessionHasErrors('phone');
    }

    public function test_user_can_submit_voucher_code()
    {
        $voucher = \App\Models\Voucher::factory()->create([
            'organization_id' => $this->organization->id,
            'status' => 'active',
        ]);

        $response = $this->post(route('portal.login.voucher'), [
            'voucher' => $voucher->code,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
    }

    public function test_voucher_validation_requires_code()
    {
        $response = $this->post(route('portal.login.voucher'), [
            'voucher' => '',
        ]);

        $response->assertSessionHasErrors('voucher');
    }

    public function test_invalid_voucher_returns_error()
    {
        $response = $this->post(route('portal.login.voucher'), [
            'voucher' => 'INVALID123',
        ]);

        $response->assertSessionHasErrors();
    }
}
