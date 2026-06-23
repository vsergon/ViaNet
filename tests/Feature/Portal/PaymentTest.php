<?php

namespace Tests\Feature\Portal;

use App\Models\Organization;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();
        $this->organization = Organization::factory()->create();
    }

    public function test_purchase_page_loads()
    {
        $response = $this->get(route('portal.purchase'));

        $response->assertStatus(200);
        $response->assertSee('Purchase WiFi Voucher');
        $response->assertSee('1 Hour');
        $response->assertSee('6 Hours');
        $response->assertSee('24 Hours');
    }

    public function test_user_can_initiate_payment()
    {
        Http::fake([
            '*/oauth/v1/generate*' => Http::response([
                'access_token' => 'test_token',
                'expires_in' => 3600,
            ]),
            '*/stkpush/v1/processrequest' => Http::response([
                'MerchantRequestID' => 'ws_CO_123456',
                'CheckoutRequestID' => 'ws_CO_123456',
                'ResponseCode' => '0',
                'ResponseDescription' => 'Success',
            ]),
        ]);

        $response = $this->post(route('portal.payment.initiate'), [
            'phone' => '0712345678',
            'package_type' => '1_hour',
            'amount' => 50,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('payments', [
            'phone_number' => '254712345678',
            'amount' => 50,
            'status' => 'pending',
        ]);
    }

    public function test_payment_validation_requires_phone_number()
    {
        $response = $this->post(route('portal.payment.initiate'), [
            'phone' => '',
            'package_type' => '1_hour',
            'amount' => 50,
        ]);

        $response->assertSessionHasErrors('phone');
    }

    public function test_payment_validation_requires_package_type()
    {
        $response = $this->post(route('portal.payment.initiate'), [
            'phone' => '0712345678',
            'package_type' => '',
            'amount' => 50,
        ]);

        $response->assertSessionHasErrors('package_type');
    }

    public function test_payment_callback_updates_payment_status()
    {
        $payment = Payment::factory()->create([
            'status' => 'pending',
        ]);

        $callbackData = [
            'Body' => [
                'stkCallback' => [
                    'MerchantRequestID' => 'ws_CO_123456',
                    'CheckoutRequestID' => 'ws_CO_123456',
                    'ResultCode' => '0',
                    'ResultDesc' => 'Success',
                    'CallbackMetadata' => [
                        'Item' => [
                            ['Name' => 'MpesaReceiptNumber', 'Value' => 'ABC123'],
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->post(route('portal.payment.callback'), $callbackData);

        $response->assertStatus(200);
        $payment->refresh();
        $this->assertEquals('completed', $payment->status);
    }
}
