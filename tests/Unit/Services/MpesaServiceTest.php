<?php

namespace Tests\Unit\Services;

use App\Services\MpesaService;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class MpesaServiceTest extends TestCase
{
    protected MpesaService $mpesaService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mpesaService = new MpesaService();
    }

    public function test_it_formats_phone_number_correctly()
    {
        $this->assertEquals('254712345678', $this->mpesaService->formatPhoneNumber('0712345678'));
        $this->assertEquals('254712345678', $this->mpesaService->formatPhoneNumber('+254712345678'));
        $this->assertEquals('254712345678', $this->mpesaService->formatPhoneNumber('254712345678'));
    }

    public function test_it_validates_phone_number_format()
    {
        $this->assertTrue($this->mpesaService->validatePhoneNumber('0712345678'));
        $this->assertTrue($this->mpesaService->validatePhoneNumber('+254712345678'));
        $this->assertFalse($this->mpesaService->validatePhoneNumber('12345678'));
        $this->assertFalse($this->mpesaService->validatePhoneNumber('07123456789'));
    }

    public function test_it_generates_timestamp()
    {
        $timestamp = $this->mpesaService->generateTimestamp();
        $this->assertMatchesRegularExpression('/^\d{14}$/', $timestamp);
    }

    public function test_it_generates_password()
    {
        Config::set('services.mpesa.shortcode', '174379');
        Config::set('services.mpesa.passkey', 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919');
        
        $password = $this->mpesaService->generatePassword();
        $this->assertIsString($password);
        $this->assertNotEmpty($password);
    }

    public function test_stk_push_returns_success_response_on_successful_request()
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
                'ResponseDescription' => 'Success. Request accepted for processing',
                'CustomerMessage' => 'Success. Request accepted for processing',
            ]),
        ]);

        $result = $this->mpesaService->stkPush('0712345678', 100, 'TEST123', 'Test payment');

        $this->assertTrue($result['success']);
        $this->assertEquals('0', $result['response_code']);
        $this->assertArrayHasKey('merchant_request_id', $result);
        $this->assertArrayHasKey('checkout_request_id', $result);
    }

    public function test_stk_push_returns_error_on_failed_request()
    {
        Http::fake([
            '*/oauth/v1/generate*' => Http::response([
                'access_token' => 'test_token',
                'expires_in' => 3600,
            ]),
            '*/stkpush/v1/processrequest' => Http::response([
                'ResponseCode' => '1',
                'ResponseDescription' => 'Invalid request',
            ], 400),
        ]);

        $result = $this->mpesaService->stkPush('0712345678', 100, 'TEST123', 'Test payment');

        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('error', $result);
    }

    public function test_check_payment_status_returns_status()
    {
        Http::fake([
            '*/oauth/v1/generate*' => Http::response([
                'access_token' => 'test_token',
                'expires_in' => 3600,
            ]),
            '*/stkpushquery/v1/query' => Http::response([
                'ResponseCode' => '0',
                'ResultCode' => '0',
                'ResultDesc' => 'The service request is processed successfully.',
            ]),
        ]);

        $result = $this->mpesaService->checkPaymentStatus('ws_CO_123456');

        $this->assertTrue($result['success']);
        $this->assertEquals('0', $result['result_code']);
        $this->assertEquals('completed', $result['status']);
    }

    public function test_handle_callback_updates_payment_status()
    {
        $payment = Payment::factory()->create(['status' => 'pending']);
        $transaction = PaymentTransaction::factory()->create([
            'payment_id' => $payment->id,
            'checkout_request_id' => 'ws_CO_123456',
        ]);

        $callbackData = [
            'Body' => [
                'stkCallback' => [
                    'MerchantRequestID' => 'ws_CO_123456',
                    'CheckoutRequestID' => 'ws_CO_123456',
                    'ResultCode' => '0',
                    'ResultDesc' => 'The service request is processed successfully.',
                    'CallbackMetadata' => [
                        'Item' => [
                            ['Name' => 'MpesaReceiptNumber', 'Value' => 'ABC123'],
                            ['Name' => 'TransactionDate', 'Value' => '20240118120000'],
                        ],
                    ],
                ],
            ],
        ];

        $result = $this->mpesaService->handleCallback($callbackData);

        $this->assertTrue($result);
        $payment->refresh();
        $this->assertEquals('completed', $payment->status);
        $this->assertEquals('ABC123', $payment->mpesa_receipt_number);
    }

    public function test_validate_transaction_returns_payment_details()
    {
        $payment = Payment::factory()->create([
            'status' => 'completed',
            'mpesa_receipt_number' => 'ABC123',
            'amount' => 100,
            'phone_number' => '254712345678',
        ]);

        $result = $this->mpesaService->validateTransaction('ABC123');

        $this->assertTrue($result['valid']);
        $this->assertEquals(100, $result['amount']);
        $this->assertEquals('254712345678', $result['phone_number']);
    }

    public function test_test_connection_returns_true_on_valid_credentials()
    {
        Http::fake([
            '*/oauth/v1/generate*' => Http::response([
                'access_token' => 'test_token',
                'expires_in' => 3600,
            ]),
        ]);

        $result = $this->mpesaService->testConnection();

        $this->assertTrue($result);
    }
}
