<?php

namespace Tests\Unit\Services;

use App\Services\SmsService;
use App\Services\Sms\Providers\AfricasTalkingProvider;
use App\Services\Sms\Providers\TwilioProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class SmsServiceTest extends TestCase
{
    protected SmsService $smsService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->smsService = new SmsService();
    }

    public function test_it_uses_africas_talking_provider_by_default()
    {
        Config::set('services.sms.provider', 'africas_talking');
        $smsService = new SmsService();
        $this->assertEquals('africas_talking', $smsService->getProviderName());
    }

    public function test_it_can_switch_to_twilio_provider()
    {
        Config::set('services.sms.provider', 'twilio');
        $smsService = new SmsService();
        $this->assertEquals('twilio', $smsService->getProviderName());
    }

    public function test_send_returns_success_on_successful_send()
    {
        Http::fake([
            '*/version1/messaging' => Http::response([
                'SMSMessageData' => [
                    'Recipients' => [
                        [
                            'messageId' => 'MSG123',
                            'status' => 'Success',
                            'cost' => 'KES 1.00',
                        ],
                    ],
                ],
            ]),
        ]);

        $result = $this->smsService->send('254712345678', 'Test message');

        $this->assertTrue($result['success']);
        $this->assertEquals('MSG123', $result['message_id']);
    }

    public function test_send_returns_error_on_failed_send()
    {
        Http::fake([
            '*/version1/messaging' => Http::response([
                'errorMessage' => 'Invalid credentials',
            ], 401),
        ]);

        $result = $this->smsService->send('254712345678', 'Test message');

        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('error', $result);
    }

    public function test_send_bulk_sends_to_multiple_recipients()
    {
        Http::fake([
            '*/version1/messaging' => Http::response([
                'SMSMessageData' => [
                    'Recipients' => [
                        ['messageId' => 'MSG1', 'status' => 'Success'],
                        ['messageId' => 'MSG2', 'status' => 'Success'],
                    ],
                ],
            ]),
        ]);

        $result = $this->smsService->sendBulk(
            ['254712345678', '254712345679'],
            'Test message'
        );

        $this->assertTrue($result['success']);
        $this->assertEquals(2, $result['total']);
        $this->assertEquals(2, $result['successful']);
    }

    public function test_get_delivery_status_returns_status()
    {
        Http::fake([
            '*/version1/messaging' => Http::response([
                'status' => 'Delivered',
            ]),
        ]);

        $result = $this->smsService->getDeliveryStatus('MSG123');

        $this->assertTrue($result['success']);
        $this->assertEquals('Delivered', $result['status']);
    }

    public function test_get_balance_returns_account_balance()
    {
        Http::fake([
            '*/version1/user' => Http::response([
                'UserData' => [
                    'balance' => 'KES 1000.00',
                ],
            ]),
        ]);

        $result = $this->smsService->getBalance();

        $this->assertTrue($result['success']);
        $this->assertEquals('KES 1000.00', $result['balance']);
    }

    public function test_validate_phone_number_returns_true_for_valid_numbers()
    {
        $this->assertTrue($this->smsService->validatePhoneNumber('0712345678'));
        $this->assertTrue($this->smsService->validatePhoneNumber('+254712345678'));
    }

    public function test_validate_phone_number_returns_false_for_invalid_numbers()
    {
        $this->assertFalse($this->smsService->validatePhoneNumber('12345678'));
        $this->assertFalse($this->smsService->validatePhoneNumber('07123456789'));
    }

    public function test_send_otp_generates_otp_message()
    {
        Http::fake([
            '*/version1/messaging' => Http::response([
                'SMSMessageData' => [
                    'Recipients' => [['messageId' => 'MSG123', 'status' => 'Success']],
                ],
            ]),
        ]);

        $result = $this->smsService->sendOtp('254712345678', '123456');

        $this->assertTrue($result['success']);
    }

    public function test_send_welcome_generates_welcome_message()
    {
        Http::fake([
            '*/version1/messaging' => Http::response([
                'SMSMessageData' => [
                    'Recipients' => [['messageId' => 'MSG123', 'status' => 'Success']],
                ],
            ]),
        ]);

        $result = $this->smsService->sendWelcome('254712345678', 'John');

        $this->assertTrue($result['success']);
    }

    public function test_send_payment_confirmation_generates_confirmation_message()
    {
        Http::fake([
            '*/version1/messaging' => Http::response([
                'SMSMessageData' => [
                    'Recipients' => [['messageId' => 'MSG123', 'status' => 'Success']],
                ],
            ]),
        ]);

        $result = $this->smsService->sendPaymentConfirmation('254712345678', 100.00, 'REF123');

        $this->assertTrue($result['success']);
    }

    public function test_test_connection_returns_true_on_valid_credentials()
    {
        Http::fake([
            '*/version1/user' => Http::response([
                'UserData' => ['balance' => 'KES 1000.00'],
            ]),
        ]);

        $result = $this->smsService->testConnection();

        $this->assertTrue($result);
    }
}
