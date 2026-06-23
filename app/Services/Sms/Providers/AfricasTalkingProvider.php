<?php

namespace App\Services\Sms\Providers;

use App\Services\Sms\Contracts\SmsProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AfricasTalkingProvider implements SmsProviderInterface
{
    protected string $username;
    protected string $apiKey;
    protected bool $sandbox;
    protected string $baseUrl;

    public function __construct()
    {
        $config = config('services.sms.africas_talking');
        
        $this->username = $config['username'] ?? '';
        $this->apiKey = $config['api_key'] ?? '';
        $this->sandbox = $config['sandbox'] ?? false;
        $this->baseUrl = $this->sandbox 
            ? 'https://api.sandbox.africastalking.com/version1'
            : 'https://api.africastalking.com/version1';
    }

    /**
     * Send a single SMS message
     */
    public function send(string $to, string $message, ?string $from = null): array
    {
        try {
            $formattedPhone = $this->formatPhoneNumber($to);
            $senderId = $from ?? config('services.sms.from');

            Log::info('Africa\'s Talking SMS send', [
                'to' => $formattedPhone,
                'from' => $senderId,
                'message_length' => strlen($message),
            ]);

            $response = Http::asForm()
                ->withBasicAuth($this->username, $this->apiKey)
                ->post("{$this->baseUrl}/messaging", [
                    'username' => $this->username,
                    'to' => $formattedPhone,
                    'message' => $message,
                    'from' => $senderId,
                ]);

            $responseData = $response->json();

            if ($response->successful()) {
                $smsData = $responseData['SMSMessageData'] ?? [];
                $recipients = $smsData['Recipients'] ?? [];

                Log::info('Africa\'s Talking SMS sent successfully', [
                    'message_id' => $recipients[0]['messageId'] ?? null,
                    'status' => $recipients[0]['status'] ?? null,
                ]);

                return [
                    'success' => true,
                    'message_id' => $recipients[0]['messageId'] ?? null,
                    'status' => $recipients[0]['status'] ?? null,
                    'cost' => $recipients[0]['cost'] ?? null,
                    'response' => $responseData,
                ];
            }

            Log::error('Africa\'s Talking SMS send failed', [
                'status' => $response->status(),
                'response' => $responseData,
            ]);

            return [
                'success' => false,
                'error' => $responseData['errorMessage'] ?? 'SMS send failed',
                'response' => $responseData,
            ];
        } catch (\Exception $e) {
            Log::error('Africa\'s Talking SMS send exception', [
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
            $formattedRecipients = array_map([$this, 'formatPhoneNumber'], $recipients);
            $senderId = $from ?? config('services.sms.from');
            $recipientsString = implode(',', $formattedRecipients);

            Log::info('Africa\'s Talking bulk SMS send', [
                'recipients_count' => count($formattedRecipients),
                'from' => $senderId,
                'message_length' => strlen($message),
            ]);

            $response = Http::asForm()
                ->withBasicAuth($this->username, $this->apiKey)
                ->post("{$this->baseUrl}/messaging", [
                    'username' => $this->username,
                    'to' => $recipientsString,
                    'message' => $message,
                    'from' => $senderId,
                    'bulkSMSMode' => 1,
                ]);

            $responseData = $response->json();

            if ($response->successful()) {
                $smsData = $responseData['SMSMessageData'] ?? [];
                $recipientsData = $smsData['Recipients'] ?? [];

                Log::info('Africa\'s Talking bulk SMS sent successfully', [
                    'recipients_count' => count($recipientsData),
                ]);

                return [
                    'success' => true,
                    'recipients' => $recipientsData,
                    'total_cost' => $smsData['Message'] ?? null,
                    'response' => $responseData,
                ];
            }

            Log::error('Africa\'s Talking bulk SMS send failed', [
                'status' => $response->status(),
                'response' => $responseData,
            ]);

            return [
                'success' => false,
                'error' => $responseData['errorMessage'] ?? 'Bulk SMS send failed',
                'response' => $responseData,
            ];
        } catch (\Exception $e) {
            Log::error('Africa\'s Talking bulk SMS send exception', [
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
            Log::info('Africa\'s Talking delivery status query', [
                'message_id' => $messageId,
            ]);

            $response = Http::asForm()
                ->withBasicAuth($this->username, $this->apiKey)
                ->post("{$this->baseUrl}/messaging", [
                    'username' => $this->username,
                    'messageId' => $messageId,
                ]);

            $responseData = $response->json();

            if ($response->successful()) {
                return [
                    'success' => true,
                    'status' => $responseData['status'] ?? null,
                    'response' => $responseData,
                ];
            }

            return [
                'success' => false,
                'error' => 'Delivery status query failed',
                'response' => $responseData,
            ];
        } catch (\Exception $e) {
            Log::error('Africa\'s Talking delivery status exception', [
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
            $response = Http::asForm()
                ->withBasicAuth($this->username, $this->apiKey)
                ->post("{$this->baseUrl}/user", [
                    'username' => $this->username,
                ]);

            $responseData = $response->json();

            if ($response->successful()) {
                $userData = $responseData['UserData'] ?? [];

                return [
                    'success' => true,
                    'balance' => $userData['balance'] ?? '0',
                    'currency' => 'KES',
                    'response' => $responseData,
                ];
            }

            Log::error('Africa\'s Talking balance query failed', [
                'status' => $response->status(),
                'response' => $responseData,
            ]);

            return [
                'success' => false,
                'error' => 'Balance query failed',
                'response' => $responseData,
            ];
        } catch (\Exception $e) {
            Log::error('Africa\'s Talking balance query exception', [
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
        return preg_match('/^\+254[17]\d{8}$/', $formatted) === 1;
    }

    /**
     * Format phone number to provider's required format
     */
    public function formatPhoneNumber(string $phoneNumber): string
    {
        // Remove any non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phoneNumber);
        
        // If starts with 0, replace with 254
        if (str_starts_with($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        }
        
        // If starts with +, remove it
        if (str_starts_with($phone, '+')) {
            $phone = substr($phone, 1);
        }
        
        // Add + prefix for Africa's Talking
        return '+' . $phone;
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
            Log::error('Africa\'s Talking connection test failed', [
                'message' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
