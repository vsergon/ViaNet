<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Voucher;
use App\Models\Organization;
use App\Models\WifiSession;
use App\Data\DeviceContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        protected MpesaService $mpesaService,
        protected VoucherService $voucherService,
        protected MikrotikService $mikrotikService,
    ) {}

    /**
     * Initiate payment for voucher purchase
     */
    public function initiateVoucherPayment(
        Voucher $voucher,
        string $phoneNumber,
        Organization $organization,
        ?string $memberId = null,
        bool $useAdDiscount = false,
    ): array {
        try {
            DB::beginTransaction();

            // Calculate price
            $finalPrice = $useAdDiscount && $voucher->supportsAdDiscount() 
                ? $voucher->ad_discounted_price 
                : $voucher->final_price;

            // Create payment record
            $payment = Payment::create([
                'organization_id' => $organization->id,
                'member_id' => $memberId,
                'voucher_id' => $voucher->id,
                'phone_number' => $phoneNumber,
                'amount' => $finalPrice,
                'currency' => $voucher->currency,
                'status' => 'pending',
                'payment_method' => 'mpesa',
                'package_type' => 'voucher_' . $voucher->duration_minutes . 'min',
                'metadata' => [
                    'voucher_name' => $voucher->name,
                    'voucher_duration' => $voucher->duration_minutes,
                    'original_price' => $voucher->price,
                    'discount_applied' => $voucher->discount_percentage,
                    'ad_discount_applied' => $useAdDiscount,
                    'ad_discount_percentage' => $useAdDiscount ? $voucher->ad_discount_percentage : null,
                ],
            ]);

            // Initiate STK Push
            $accountReference = 'VCHR-' . strtoupper(Str::random(8));
            $transactionDesc = "Voucher: {$voucher->name} ({$voucher->duration_minutes}min)";
            
            $stkResult = $this->mpesaService->stkPush(
                $phoneNumber,
                (int) $finalPrice,
                $accountReference,
                $transactionDesc,
                $payment
            );

            if (!$stkResult['success']) {
                $payment->markAsFailed($stkResult['error'] ?? 'STK Push failed');
                DB::rollBack();
                return [
                    'success' => false,
                    'error' => $stkResult['error'] ?? 'Payment initiation failed',
                ];
            }

            DB::commit();

            return [
                'success' => true,
                'payment' => $payment,
                'checkout_request_id' => $stkResult['checkout_request_id'],
                'merchant_request_id' => $stkResult['merchant_request_id'],
                'amount_paid' => $finalPrice,
                'message' => 'Payment initiated successfully. Please check your phone.',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payment initiation error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => 'Payment initiation failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Check payment status
     */
    public function checkPaymentStatus(Payment $payment): array
    {
        try {
            $transaction = $payment->transactions()
                ->where('transaction_type', 'stk_push')
                ->latest()
                ->first();

            if (!$transaction || !$transaction->checkout_request_id) {
                return [
                    'success' => false,
                    'error' => 'No active transaction found',
                ];
            }

            $statusResult = $this->mpesaService->checkPaymentStatus(
                $transaction->checkout_request_id,
                $transaction->merchant_request_id
            );

            if ($statusResult['success']) {
                // Update payment status based on result
                if ($statusResult['status'] === 'completed' && $payment->isPending()) {
                    $payment->markAsCompleted();
                } elseif ($statusResult['status'] === 'failed' && $payment->isPending()) {
                    $payment->markAsFailed($statusResult['result_desc'] ?? 'Payment failed');
                }
            }

            return [
                'success' => true,
                'payment' => $payment->fresh(),
                'status' => $statusResult['status'] ?? $payment->status,
            ];
        } catch (\Exception $e) {
            Log::error('Payment status check error', [
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => 'Failed to check payment status',
            ];
        }
    }

    /**
     * Complete payment and activate voucher
     */
    public function completePaymentAndActivateVoucher(
        Payment $payment,
        string $macAddress,
        string $ipAddress,
        ?string $deviceName = null,
    ): array {
        try {
            if (!$payment->isCompleted()) {
                return [
                    'success' => false,
                    'error' => 'Payment is not completed',
                ];
            }

            DB::beginTransaction();

            $voucher = $payment->voucher;
            $organization = $payment->organization;

            if (!$voucher) {
                return [
                    'success' => false,
                    'error' => 'Voucher not found',
                ];
            }

            // Create WiFi session
            $session = WifiSession::create([
                'organization_id' => $organization->id,
                'device_mac' => $macAddress,
                'device_name' => $deviceName ?? 'Unknown',
                'ip_address' => $ipAddress,
                'login_method' => 'payment',
                'session_start' => now(),
                'session_end' => now()->addMinutes($voucher->duration_minutes),
                'metadata' => [
                    'payment_id' => $payment->id,
                    'voucher_id' => $voucher->id,
                ],
            ]);

            // Authorize on MikroTik
            $authorized = $this->mikrotikService->createHotspotUser(
                'payment_' . $payment->id,
                $payment->transaction_reference,
                $voucher->duration_minutes,
                $voucher->accessProfile?->name ?? 'default',
            );

            if (!$authorized) {
                DB::rollBack();
                return [
                    'success' => false,
                    'error' => 'Failed to authorize on MikroTik router',
                ];
            }

            // Mark voucher as used
            $voucher->markAsUsed($session);

            // Update payment metadata
            $payment->update([
                'metadata' => array_merge($payment->metadata ?? [], [
                    'wifi_session_id' => $session->id,
                    'activated_at' => now()->toIso8601String(),
                ]),
            ]);

            DB::commit();

            return [
                'success' => true,
                'session' => $session,
                'voucher' => $voucher,
                'payment' => $payment,
                'message' => 'Payment completed and internet access granted',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payment completion error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => 'Failed to complete payment: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Get available vouchers for purchase
     */
    public function getAvailableVouchers(Organization $organization): array
    {
        return Voucher::where('organization_id', $organization->id)
            ->availableForPurchase()
            ->get()
            ->map(function ($voucher) {
                return [
                    'id' => $voucher->id,
                    'name' => $voucher->name,
                    'description' => $voucher->description,
                    'duration_minutes' => $voucher->duration_minutes,
                    'price' => $voucher->price,
                    'final_price' => $voucher->final_price,
                    'formatted_price' => $voucher->formatted_price,
                    'currency' => $voucher->currency,
                    'discount_percentage' => $voucher->discount_percentage,
                    'data_limit_mb' => $voucher->data_limit_mb,
                    'device_limit' => $voucher->device_limit,
                    'allows_ad_discount' => $voucher->allows_ad_discount,
                    'ad_discount_percentage' => $voucher->ad_discount_percentage,
                    'ad_discounted_price' => $voucher->ad_discounted_price,
                    'formatted_ad_discounted_price' => $voucher->formatted_ad_discounted_price,
                ];
            })
            ->toArray();
    }

    /**
     * Cancel pending payment
     */
    public function cancelPayment(Payment $payment): bool
    {
        if (!$payment->isPending()) {
            return false;
        }

        $payment->markAsCancelled();
        return true;
    }

    /**
     * Get payment statistics for organization
     */
    public function getPaymentStatistics(Organization $organization): array
    {
        $total = Payment::where('organization_id', $organization->id)->count();
        $completed = Payment::where('organization_id', $organization->id)->completed()->count();
        $pending = Payment::where('organization_id', $organization->id)->pending()->count();
        $failed = Payment::where('organization_id', $organization->id)->failed()->count();
        
        $totalRevenue = Payment::where('organization_id', $organization->id)
            ->completed()
            ->sum('amount');

        return [
            'total' => $total,
            'completed' => $completed,
            'pending' => $pending,
            'failed' => $failed,
            'success_rate' => $total > 0 ? round(($completed / $total) * 100, 2) : 0,
            'total_revenue' => $totalRevenue,
            'average_transaction_value' => $completed > 0 ? round($totalRevenue / $completed, 2) : 0,
        ];
    }
}
