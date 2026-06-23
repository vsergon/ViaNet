<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * MPESA Service
 * 
 * This service provides complete MPESA mobile payment integration with STK Push,
 * callback handling, payment status checking, and transaction validation.
 * 
 * Features:
 * - STK Push for customer payments
 * - Subscription billing
 * - Voucher purchases
 * - Payment status checking
 * - Callback handling
 * - Transaction validation
 * - Account balance inquiry
 */
class MpesaService
{
    protected ?string $consumerKey;
    protected ?string $consumerSecret;
    protected ?string $passkey;
    protected ?string $shortcode;
    protected ?string $environment;
    protected ?string $callbackUrl;
    protected ?string $confirmationUrl;
    protected ?string $validationUrl;
    protected int $timeout;
    protected ?string $accessToken;
    protected ?int $tokenExpiry;

    // MPESA API Endpoints
    protected array $endpoints = [
        'sandbox' => [
            'auth' => 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials',
            'stk_push' => 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest',
            'query' => 'https://sandbox.safaricom.co.ke/mpesa/stkpushquery/v1/query',
            'callback' => 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/confirm',
            'balance' => 'https://sandbox.safaricom.co.ke/mpesa/accountbalance/v1/query',
        ],
        'production' => [
            'auth' => 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials',
            'stk_push' => 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest',
            'query' => 'https://api.safaricom.co.ke/mpesa/stkpushquery/v1/query',
            'callback' => 'https://api.safaricom.co.ke/mpesa/stkpush/v1/confirm',
            'balance' => 'https://api.safaricom.co.ke/mpesa/accountbalance/v1/query',
        ],
    ];

    public function __construct()
    {
        $this->consumerKey = config('services.mpesa.consumer_key');
        $this->consumerSecret = config('services.mpesa.consumer_secret');
        $this->passkey = config('services.mpesa.passkey');
        $this->shortcode = config('services.mpesa.shortcode');
        $this->environment = config('services.mpesa.environment', 'sandbox');
        $this->callbackUrl = config('services.mpesa.callback_url');
        $this->confirmationUrl = config('services.mpesa.confirmation_url');
        $this->validationUrl = config('services.mpesa.validation_url');
        $this->timeout = config('services.mpesa.timeout', 60);
        $this->accessToken = null;
        $this->tokenExpiry = null;
    }

    /**
     * Get MPESA API endpoint based on environment
     */
    protected function getEndpoint(string $type): string
    {
        return $this->endpoints[$this->environment][$type] ?? $this->endpoints['sandbox'][$type];
    }

    /**
     * Generate and cache access token
     */
    protected function getAccessToken(): string
    {
        // Return cached token if still valid
        if ($this->accessToken && $this->tokenExpiry && now()->lt($this->tokenExpiry)) {
            return $this->accessToken;
        }

        try {
            $response = Http::withBasicAuth($this->consumerKey, $this->consumerSecret)
                ->timeout($this->timeout)
                ->get($this->getEndpoint('auth'));

            if ($response->successful()) {
                $data = $response->json();
                $this->accessToken = $data['access_token'];
                // Token expires in 1 hour, set expiry to 55 minutes to be safe
                $this->tokenExpiry = now()->addMinutes(55);
                
                Log::info('MPESA access token generated successfully');
                return $this->accessToken;
            }

            Log::error('MPESA access token generation failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new \Exception('Failed to generate MPESA access token');
        } catch (\Exception $e) {
            Log::error('MPESA authentication error', [
                'message' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Format phone number to MPESA format (254...)
     */
    protected function formatPhoneNumber(string $phoneNumber): string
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
        
        return $phone;
    }

    /**
     * Generate timestamp for STK Push
     */
    protected function generateTimestamp(): string
    {
        return now()->format('YmdHis');
    }

    /**
     * Generate password for STK Push
     */
    protected function generatePassword(): string
    {
        $timestamp = $this->generateTimestamp();
        $password = base64_encode($this->shortcode . $this->passkey . $timestamp);
        return $password;
    }

    /**
     * Initiate STK Push payment request
     */
    public function stkPush(string $phoneNumber, int $amount, string $accountReference, string $transactionDesc, ?Payment $payment = null): array
    {
        try {
            $formattedPhone = $this->formatPhoneNumber($phoneNumber);
            $timestamp = $this->generateTimestamp();
            $password = $this->generatePassword();
            $accessToken = $this->getAccessToken();

            $payload = [
                'BusinessShortCode' => $this->shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => 'CustomerPayBillOnline',
                'Amount' => $amount,
                'PartyA' => $formattedPhone,
                'PartyB' => $this->shortcode,
                'PhoneNumber' => $formattedPhone,
                'CallBackURL' => $this->callbackUrl,
                'AccountReference' => $accountReference,
                'TransactionDesc' => $transactionDesc,
            ];

            Log::info('MPESA STK Push request', [
                'phone_number' => $formattedPhone,
                'amount' => $amount,
                'account_reference' => $accountReference,
                'transaction_desc' => $transactionDesc,
            ]);

            $response = Http::withToken($accessToken)
                ->timeout($this->timeout)
                ->acceptJson()
                ->post($this->getEndpoint('stk_push'), $payload);

            $responseData = $response->json();

            // Log transaction if payment model is provided
            if ($payment) {
                PaymentTransaction::create([
                    'payment_id' => $payment->id,
                    'transaction_type' => 'stk_push',
                    'merchant_request_id' => $responseData['MerchantRequestID'] ?? null,
                    'checkout_request_id' => $responseData['CheckoutRequestID'] ?? null,
                    'response_code' => $responseData['ResponseCode'] ?? null,
                    'response_message' => $responseData['ResponseDescription'] ?? null,
                    'request_payload' => $payload,
                    'response_payload' => $responseData,
                    'processed_at' => now(),
                ]);
            }

            if ($response->successful() && ($responseData['ResponseCode'] ?? '') === '0') {
                Log::info('MPESA STK Push successful', [
                    'merchant_request_id' => $responseData['MerchantRequestID'],
                    'checkout_request_id' => $responseData['CheckoutRequestID'],
                ]);

                return [
                    'success' => true,
                    'merchant_request_id' => $responseData['MerchantRequestID'],
                    'checkout_request_id' => $responseData['CheckoutRequestID'],
                    'response_code' => $responseData['ResponseCode'],
                    'response_description' => $responseData['ResponseDescription'],
                    'customer_message' => $responseData['CustomerMessage'],
                ];
            }

            Log::error('MPESA STK Push failed', [
                'status' => $response->status(),
                'response' => $responseData,
            ]);

            return [
                'success' => false,
                'error' => $responseData['ResponseDescription'] ?? 'STK Push request failed',
                'response_code' => $responseData['ResponseCode'] ?? null,
                'response' => $responseData,
            ];
        } catch (\Exception $e) {
            Log::error('MPESA STK Push exception', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check payment status
     */
    public function checkPaymentStatus(string $checkoutRequestId, ?string $merchantRequestId = null): array
    {
        try {
            $timestamp = $this->generateTimestamp();
            $password = $this->generatePassword();
            $accessToken = $this->getAccessToken();

            $payload = [
                'BusinessShortCode' => $this->shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'CheckoutRequestID' => $checkoutRequestId,
            ];

            Log::info('MPESA payment status query', [
                'checkout_request_id' => $checkoutRequestId,
                'merchant_request_id' => $merchantRequestId,
            ]);

            $response = Http::withToken($accessToken)
                ->timeout($this->timeout)
                ->acceptJson()
                ->post($this->getEndpoint('query'), $payload);

            $responseData = $response->json();

            if ($response->successful()) {
                $resultCode = $responseData['ResultCode'] ?? null;
                
                // Update transaction record if exists
                $transaction = PaymentTransaction::where('checkout_request_id', $checkoutRequestId)
                    ->orWhere('merchant_request_id', $merchantRequestId)
                    ->first();

                if ($transaction) {
                    $transaction->update([
                        'result_code' => $resultCode,
                        'result_desc' => $responseData['ResultDesc'] ?? null,
                        'response_payload' => $responseData,
                        'processed_at' => now(),
                    ]);
                }

                Log::info('MPESA payment status query successful', [
                    'result_code' => $resultCode,
                    'result_desc' => $responseData['ResultDesc'] ?? null,
                ]);

                return [
                    'success' => true,
                    'result_code' => $resultCode,
                    'result_desc' => $responseData['ResultDesc'] ?? null,
                    'status' => $resultCode === '0' ? 'completed' : ($resultCode === '1032' ? 'pending' : 'failed'),
                    'response' => $responseData,
                ];
            }

            Log::error('MPESA payment status query failed', [
                'status' => $response->status(),
                'response' => $responseData,
            ]);

            return [
                'success' => false,
                'error' => 'Payment status query failed',
                'response' => $responseData,
            ];
        } catch (\Exception $e) {
            Log::error('MPESA payment status query exception', [
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Process subscription payment
     */
    public function processSubscription(string $phoneNumber, string $plan, int $amount, ?Payment $payment = null): array
    {
        $accountReference = 'SUB-' . strtoupper(Str::random(8));
        $transactionDesc = "Subscription: {$plan}";

        return $this->stkPush($phoneNumber, $amount, $accountReference, $transactionDesc, $payment);
    }

    /**
     * Process voucher purchase
     */
    public function purchaseVoucher(string $phoneNumber, int $quantity, int $durationMinutes, ?Payment $payment = null): array
    {
        $amount = $quantity * 50; // Example pricing: 50 KES per voucher
        $accountReference = 'VOU-' . strtoupper(Str::random(8));
        $transactionDesc = "Voucher Purchase: {$quantity} x {$durationMinutes}min";

        return $this->stkPush($phoneNumber, $amount, $accountReference, $transactionDesc, $payment);
    }

    /**
     * Handle MPESA callback
     */
    public function handleCallback(array $callbackData): bool
    {
        try {
            Log::info('MPESA callback received', [
                'callback_data' => $callbackData,
            ]);

            $stkCallback = $callbackData['Body']['stkCallback'] ?? null;
            
            if (!$stkCallback) {
                Log::error('Invalid MPESA callback structure');
                return false;
            }

            $merchantRequestId = $stkCallback['MerchantRequestID'] ?? null;
            $checkoutRequestId = $stkCallback['CheckoutRequestID'] ?? null;
            $resultCode = $stkCallback['ResultCode'] ?? null;
            $resultDesc = $stkCallback['ResultDesc'] ?? null;

            // Find the transaction
            $transaction = PaymentTransaction::where('checkout_request_id', $checkoutRequestId)
                ->orWhere('merchant_request_id', $merchantRequestId)
                ->first();

            if (!$transaction) {
                Log::error('Transaction not found for callback', [
                    'checkout_request_id' => $checkoutRequestId,
                    'merchant_request_id' => $merchantRequestId,
                ]);
                return false;
            }

            // Update transaction
            $transaction->update([
                'result_code' => $resultCode,
                'result_desc' => $resultDesc,
                'response_payload' => $callbackData,
                'processed_at' => now(),
            ]);

            // Update payment status
            $payment = $transaction->payment;
            if ($payment) {
                if ($resultCode === '0') {
                    // Payment successful
                    $callbackMetadata = $stkCallback['CallbackMetadata']['Item'] ?? [];
                    $mpesaReceipt = null;
                    $transactionDate = null;
                    $phoneNumber = null;
                    $amount = null;

                    foreach ($callbackMetadata as $item) {
                        switch ($item['Name']) {
                            case 'MpesaReceiptNumber':
                                $mpesaReceipt = $item['Value'];
                                break;
                            case 'TransactionDate':
                                $transactionDate = $item['Value'];
                                break;
                            case 'PhoneNumber':
                                $phoneNumber = $item['Value'];
                                break;
                            case 'Amount':
                                $amount = $item['Value'];
                                break;
                        }
                    }

                    $payment->markAsCompleted($mpesaReceipt);
                    $payment->update([
                        'metadata' => array_merge($payment->metadata ?? [], [
                            'callback_metadata' => $callbackMetadata,
                            'transaction_date' => $transactionDate,
                        ]),
                    ]);

                    Log::info('Payment marked as completed', [
                        'payment_id' => $payment->id,
                        'mpesa_receipt' => $mpesaReceipt,
                    ]);
                } else {
                    // Payment failed
                    $payment->markAsFailed($resultDesc);
                    
                    Log::info('Payment marked as failed', [
                        'payment_id' => $payment->id,
                        'reason' => $resultDesc,
                    ]);
                }
            }

            return true;
        } catch (\Exception $e) {
            Log::error('MPESA callback processing exception', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return false;
        }
    }

    /**
     * Validate MPESA transaction
     */
    public function validateTransaction(string $transactionId): array
    {
        try {
            $payment = Payment::where('mpesa_receipt_number', $transactionId)->first();

            if (!$payment) {
                return [
                    'valid' => false,
                    'error' => 'Transaction not found',
                ];
            }

            return [
                'valid' => $payment->isCompleted(),
                'amount' => $payment->amount,
                'phone_number' => $payment->phone_number,
                'transaction_date' => $payment->paid_at,
                'status' => $payment->status,
            ];
        } catch (\Exception $e) {
            Log::error('MPESA transaction validation exception', [
                'message' => $e->getMessage(),
            ]);

            return [
                'valid' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Refund transaction (not fully supported by MPESA STK Push)
     */
    public function refundTransaction(string $transactionId, int $amount, string $remark): array
    {
        Log::info('MPESA refund requested', [
            'transaction_id' => $transactionId,
            'amount' => $amount,
            'remark' => $remark,
        ]);

        // Note: MPESA STK Push doesn't support direct refunds
        // This would need to be handled via B2C or manual process
        // For now, we'll update the payment status
        
        try {
            $payment = Payment::where('mpesa_receipt_number', $transactionId)
                ->orWhere('transaction_reference', $transactionId)
                ->first();

            if (!$payment) {
                return [
                    'success' => false,
                    'error' => 'Transaction not found',
                ];
            }

            $payment->update([
                'status' => 'refunded',
                'metadata' => array_merge($payment->metadata ?? [], [
                    'refund_amount' => $amount,
                    'refund_remark' => $remark,
                    'refunded_at' => now()->toIso8601String(),
                ]),
            ]);

            return [
                'success' => true,
                'refund_id' => 'REF-' . strtoupper(Str::random(8)),
                'status' => 'processed',
                'message' => 'Refund processed successfully (manual processing required)',
            ];
        } catch (\Exception $e) {
            Log::error('MPESA refund exception', [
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
    public function getAccountBalance(): array
    {
        try {
            $timestamp = $this->generateTimestamp();
            $password = $this->generatePassword();
            $accessToken = $this->getAccessToken();

            $payload = [
                'Initiator' => 'testapi',
                'SecurityCredential' => $password,
                'CommandID' => 'AccountBalance',
                'PartyA' => $this->shortcode,
                'IdentifierType' => '4',
                'Remarks' => 'Account Balance Check',
                'QueueTimeOutURL' => $this->callbackUrl,
                'ResultURL' => $this->callbackUrl,
            ];

            $response = Http::withToken($accessToken)
                ->timeout($this->timeout)
                ->acceptJson()
                ->post($this->getEndpoint('balance'), $payload);

            if ($response->successful()) {
                $responseData = $response->json();
                
                return [
                    'success' => true,
                    'balance' => $responseData['Result']['AccountBalance'] ?? 0,
                    'currency' => 'KES',
                    'response' => $responseData,
                ];
            }

            Log::error('MPESA account balance query failed', [
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return [
                'success' => false,
                'error' => 'Account balance query failed',
            ];
        } catch (\Exception $e) {
            Log::error('MPESA account balance exception', [
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Test MPESA connection
     */
    public function testConnection(): bool
    {
        try {
            $token = $this->getAccessToken();
            return !empty($token);
        } catch (\Exception $e) {
            Log::error('MPESA connection test failed', [
                'message' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Validate phone number format
     */
    public function validatePhoneNumber(string $phoneNumber): bool
    {
        $formatted = $this->formatPhoneNumber($phoneNumber);
        return preg_match('/^254[17]\d{8}$/', $formatted) === 1;
    }
}
