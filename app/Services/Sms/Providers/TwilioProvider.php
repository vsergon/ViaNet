<?php

namespace App\Services\Sms\Providers;

use App\Services\Sms\Contracts\SmsProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TwilioProvider implements SmsProviderInterface
{
    protected string $sid;
    protected string $token;
    protected string $from;
    protected ?string $whatsappFrom;
    protected string $baseUrl;

    public function __construct()
    {
        $config = config('services.sms.twilio');
        
        $this->sid = $config['sid'] ?? '';
        $this->token = $config['token'] ?? '';
        $this->from = $config['from'] ?? config('services.sms.from');
        $this->whatsappFrom = $config['whatsapp_from'] ?? null;
        $this->baseUrl = "https://api.twilio.com/2010-04-01/Accounts/{$this->sid}";
    }

    /**
     * Send a single SMS message
     */
    public function send(string $to, string $message, ?string $from = null): array
    {
        try {
            $formattedPhone = $this->formatPhoneNumber($to);
            $senderId = $from ?? $this->from;

            Log::info('Twilio SMS send', [
                'to' => $formattedPhone,
                'from' => $senderId,
                'message_length' => strlen($message),
            ]);

            $response = Http::asForm()
                ->withBasicAuth($this->sid, $this->token)
                ->post("{$this->baseUrl}/Messages.json", [
                    'From' => $senderId,
                    'To' => $formattedPhone,
                    'Body' => $message,
                ]);

            $responseData = $response->json();

            if ($response->successful()) {
                Log::info('Twilio SMS sent successfully', [
                    'message_id' => $responseData['sid'] ?? null,
                    'status' => $responseData['status'] ?? null,
                ]);

                return [
                    'success' => true,
                    'message_id' => $responseData['sid'] ?? null,
                    'status' => $responseData['status'] ?? null,
                    'direction' => $responseData['direction'] ?? null,
                    'response' => $responseData,
                ];
            }

            Log::error('Twilio SMS send failed', [
                'status' => $response->status(),
                'response' => $responseData,
            ]);

            return [
                'success' => false,
                'error' => $responseData['message'] ?? 'SMS send failed',
                'code' => $responseData['code'] ?? null,
                'response' => $responseData,
            ];
        } catch (\Exception $e) {
            Log::error('Twilio SMS send exception', [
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
        $results = [];
        $senderId = $from ?? $this->from;

        foreach ($recipients as $recipient) {
            $results[] = $this->send($recipient, $message, $senderId);
        }

        $successCount = count(array_filter($results, fn($r) => $r['success'] ?? false));

        Log::info('Twilio bulk SMS send completed', [
            'total' => count($recipients),
            'successful' => $successCount,
            'failed' => count($recipients) - $successCount,
        ]);

        return [
            'success' => $successCount === count($recipients),
            'total' => count($recipients),
            'successful' => $successCount,
            'failed' => count($recipients) - $successCount,
            'results' => $results,
        ];
    }

    /**
     * Get delivery status for a message
     */
    public function getDeliveryStatus(string $messageId): array
    {
        try {
            Log::info('Twilio delivery status query', [
                'message_id' => $messageId,
            ]);

            $response = Http::withBasicAuth($this->sid, $this->token)
                ->get("{$this->baseUrl}/Messages/{$messageId}.json");

            $responseData = $response->json();

            if ($response->successful()) {
                return [
                    'success' => true,
                    'status' => $responseData['status'] ?? null,
                    'error_code' => $responseData['errorCode'] ?? null,
                    'error_message' => $responseData['errorMessage'] ?? null,
                    'response' => $responseData,
                ];
            }

            return [
                'success' => false,
                'error' => 'Delivery status query failed',
                'response' => $responseData,
            ];
        } catch (\Exception $e) {
            Log::error('Twilio delivery status exception', [
                'message' => $e->getMessage(),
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
            $response = Http::withBasicAuth($this->sid, $this->token)
                ->get("{$this->baseUrl}.json");

            $responseData = $response->json();

            if ($response->successful()) {
                $account = $responseData['account'] ?? [];

                return [
                    'success' => true,
                    'balance' => $account['balance'] ?? null,
                    'currency' => 'USD',
                    'status' => $account['status'] ?? null,
                    'response' => $responseData,
                ];
            }

            Log::error('Twilio balance query failed', [
                'status' => $response->status(),
                'response' => $responseData,
            ]);

            return [
                'success' => false,
                'error' => 'Balance query failed',
                'response' => $responseData,
            ];
        } catch (\Exception $e) {
            Log::error('Twilio balance query exception', [
                'message' => $e->getMessage(),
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
        $formatted = $this->formatPhoneNumber($phoneNumber);
        // Twilio accepts various formats, but we'll validate E.164 format
        return preg_match('/^\+[1-9]\d{1,14}$/', $formatted) === 1;
    }

    /**
     * Format phone number to provider's required format (E.164)
     */
    public function formatPhoneNumber(string $phoneNumber): string
    {
        // Remove any non-numeric characters except +
        $phone = preg_replace('/[^0-9+]/', '', $phoneNumber);
        
        // If starts with 0, assume Kenya and replace with +254
        if (str_starts_with($phone, '0')) {
            $phone = '+254' . substr($phone, 1);
        }
        
        // If doesn't start with +, add it
        if (!str_starts_with($phone, '+')) {
            $phone = '+' . $phone;
        }
        
        return $phone;
    }

    /**
     * Send WhatsApp message
     */
    public function sendWhatsApp(string $to, string $message): array
    {
        if (!$this->whatsappFrom) {
            return [
                'success' => false,
                'error' => 'WhatsApp sender not configured',
            ];
        }

        try {
            $formattedPhone = $this->formatPhoneNumber($to);

            Log::info('Twilio WhatsApp send', [
                'to' => $formattedPhone,
                'from' => $this->whatsappFrom,
                'message_length' => strlen($message),
            ]);

            $response = Http::asForm()
                ->withBasicAuth($this->sid, $this->token)
                ->post("{$this->baseUrl}/Messages.json", [
                    'From' => $this->whatsappFrom,
                    'To' => "whatsapp:{$formattedPhone}",
                    'Body' => $message,
                ]);

            $responseData = $response->json();

            if ($response->successful()) {
                Log::info('Twilio WhatsApp sent successfully', [
                    'message_id' => $responseData['sid'] ?? null,
                    'status' => $responseData['status'] ?? null,
                ]);

                return [
                    'success' => true,
                    'message_id' => $responseData['sid'] ?? null,
                    'status' => $responseData['status'] ?? null,
                    'response' => $responseData,
                ];
            }

            Log::error('Twilio WhatsApp send failed', [
                'status' => $response->status(),
                'response' => $responseData,
            ]);

            return [
                'success' => false,
                'error' => $responseData['message'] ?? 'WhatsApp send failed',
                'code' => $responseData['code'] ?? null,
                'response' => $responseData,
            ];
        } catch (\Exception $e) {
            Log::error('Twilio WhatsApp send exception', [
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Test provider connection
     */
    public function testConnection(): bool
    {
        try {
            $balance = $this->getBalance();
            return $balance['success'] ?? false;
        } catch (\Exception $e) {
            Log::error('Twilio connection test failed', [
                'message' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
