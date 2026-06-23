<?php

namespace App\Services;

use App\Services\Sms\Contracts\SmsProviderInterface;
use App\Services\Sms\Providers\AfricasTalkingProvider;
use App\Services\Sms\Providers\TwilioProvider;
use Illuminate\Support\Facades\Log;

/**
 * SMS Service
 * 
 * This service provides SMS functionality with provider abstraction.
 * Supports multiple SMS providers (Africa's Talking, Twilio) with easy switching.
 * 
 * Features:
 * - Single and bulk SMS sending
 * - Delivery status tracking
 * - Account balance checking
 * - Phone number validation and formatting
 * - Provider abstraction for easy switching
 */
class SmsService
{
    protected SmsProviderInterface $provider;
    protected string $providerName;

    public function __construct()
    {
        $this->providerName = config('services.sms.provider', 'africas_talking');
        $this->provider = $this->resolveProvider();
    }

    /**
     * Resolve the SMS provider based on configuration
     */
    protected function resolveProvider(): SmsProviderInterface
    {
        return match ($this->providerName) {
            'twilio' => new TwilioProvider(),
            default => new AfricasTalkingProvider(),
        };
    }

    /**
     * Send a single SMS message
     */
    public function send(string $to, string $message, ?string $from = null): array
    {
        try {
            Log::info('SMS send initiated', [
                'provider' => $this->providerName,
                'to' => $to,
                'message_length' => strlen($message),
            ]);

            return $this->provider->send($to, $message, $from);
        } catch (\Exception $e) {
            Log::error('SMS send failed', [
                'provider' => $this->providerName,
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send bulk SMS messages
     */
    public function sendBulk(array $recipients, string $message, ?string $from = null): array
    {
        try {
            Log::info('Bulk SMS send initiated', [
                'provider' => $this->providerName,
                'recipients_count' => count($recipients),
                'message_length' => strlen($message),
            ]);

            return $this->provider->sendBulk($recipients, $message, $from);
        } catch (\Exception $e) {
            Log::error('Bulk SMS send failed', [
                'provider' => $this->providerName,
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get delivery status for a message
     */
    public function getDeliveryStatus(string $messageId): array
    {
        try {
            return $this->provider->getDeliveryStatus($messageId);
        } catch (\Exception $e) {
            Log::error('SMS delivery status query failed', [
                'provider' => $this->providerName,
                'message_id' => $messageId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get account balance
     */
    public function getBalance(): array
    {
        try {
            return $this->provider->getBalance();
        } catch (\Exception $e) {
            Log::error('SMS balance query failed', [
                'provider' => $this->providerName,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Validate phone number format
     */
    public function validatePhoneNumber(string $phoneNumber): bool
    {
        return $this->provider->validatePhoneNumber($phoneNumber);
    }

    /**
     * Format phone number to provider's required format
     */
    public function formatPhoneNumber(string $phoneNumber): string
    {
        return $this->provider->formatPhoneNumber($phoneNumber);
    }

    /**
     * Test provider connection
     */
    public function testConnection(): bool
    {
        try {
            return $this->provider->testConnection();
        } catch (\Exception $e) {
            Log::error('SMS connection test failed', [
                'provider' => $this->providerName,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Send OTP (One-Time Password) message
     */
    public function sendOtp(string $to, string $otp, int $expiryMinutes = 10): array
    {
        $message = "Your verification code is: {$otp}. This code expires in {$expiryMinutes} minutes. Do not share this code with anyone.";
        
        return $this->send($to, $message);
    }

    /**
     * Send welcome message
     */
    public function sendWelcome(string $to, string $name): array
    {
        $message = "Welcome to ViaNet, {$name}! You're now connected. Enjoy fast and reliable internet access.";
        
        return $this->send($to, $message);
    }

    /**
     * Send payment confirmation
     */
    public function sendPaymentConfirmation(string $to, float $amount, string $reference): array
    {
        $message = "Payment of KES {$amount} received successfully. Reference: {$reference}. Thank you for your payment.";
        
        return $this->send($to, $message);
    }

    /**
     * Send session expiry notification
     */
    public function sendSessionExpiry(string $to, int $minutesRemaining): array
    {
        $message = "Your internet session will expire in {$minutesRemaining} minutes. Top up to continue enjoying our services.";
        
        return $this->send($to, $message);
    }

    /**
     * Send voucher code
     */
    public function sendVoucher(string $to, string $voucherCode, int $durationMinutes): array
    {
        $message = "Your voucher code is: {$voucherCode}. Valid for {$durationMinutes} minutes. Connect and enter this code to access the internet.";
        
        return $this->send($to, $message);
    }

    /**
     * Send WhatsApp message (Twilio only)
     */
    public function sendWhatsApp(string $to, string $message): array
    {
        if ($this->providerName !== 'twilio') {
            return [
                'success' => false,
                'error' => 'WhatsApp is only available with Twilio provider',
            ];
        }

        try {
            /** @var TwilioProvider $provider */
            $provider = $this->provider;
            return $provider->sendWhatsApp($to, $message);
        } catch (\Exception $e) {
            Log::error('WhatsApp send failed', [
                'provider' => $this->providerName,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get current provider name
     */
    public function getProviderName(): string
    {
        return $this->providerName;
    }

    /**
     * Switch provider dynamically
     */
    public function switchProvider(string $providerName): void
    {
        $this->providerName = $providerName;
        $this->provider = $this->resolveProvider();

        Log::info('SMS provider switched', [
            'new_provider' => $providerName,
        ]);
    }
}
