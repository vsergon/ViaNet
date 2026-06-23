<?php

namespace App\Services;

use App\Models\Voucher;
use App\Models\WifiSession;
use App\Models\AccessProfile;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VoucherService
{
    public function __construct(
        protected MikrotikService $mikrotikService,
    ) {}

    /**
     * Generate a single voucher
     */
    public function generateVoucher(
        Organization $organization,
        int $durationMinutes = 60,
        ?int $dataLimitMb = null,
        int $deviceLimit = 1,
        ?AccessProfile $accessProfile = null,
        ?int $expiresAfterHours = null,
        ?string $generatedBy = null,
    ): Voucher {
        $expiresAt = $expiresAfterHours ? now()->addHours($expiresAfterHours) : null;

        return Voucher::create([
            'organization_id' => $organization->id,
            'access_profile_id' => $accessProfile?->id,
            'code' => Voucher::generateCode(),
            'duration_minutes' => $durationMinutes,
            'data_limit_mb' => $dataLimitMb,
            'device_limit' => $deviceLimit,
            'expires_at' => $expiresAt,
            'status' => 'active',
            'generated_by' => $generatedBy,
        ]);
    }

    /**
     * Generate bulk vouchers
     */
    public function generateBulkVouchers(
        Organization $organization,
        int $count,
        int $durationMinutes = 60,
        ?int $dataLimitMb = null,
        int $deviceLimit = 1,
        ?AccessProfile $accessProfile = null,
        ?int $expiresAfterHours = null,
        ?string $generatedBy = null,
    ): array {
        $vouchers = [];
        $expiresAt = $expiresAfterHours ? now()->addHours($expiresAfterHours) : null;

        DB::beginTransaction();
        try {
            for ($i = 0; $i < $count; $i++) {
                $voucher = Voucher::create([
                    'organization_id' => $organization->id,
                    'access_profile_id' => $accessProfile?->id,
                    'code' => Voucher::generateCode(),
                    'duration_minutes' => $durationMinutes,
                    'data_limit_mb' => $dataLimitMb,
                    'device_limit' => $deviceLimit,
                    'expires_at' => $expiresAt,
                    'status' => 'active',
                    'generated_by' => $generatedBy,
                ]);

                $vouchers[] = $voucher;
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        return $vouchers;
    }

    /**
     * Redeem a voucher
     */
    public function redeemVoucher(
        string $code,
        Organization $organization,
        string $macAddress,
        string $ipAddress,
        ?string $deviceName = null,
    ): array {
        $voucher = Voucher::where('code', $code)
            ->where('organization_id', $organization->id)
            ->active()
            ->first();

        if (! $voucher) {
            return [
                'success' => false,
                'message' => 'Invalid or expired voucher code',
            ];
        }

        // Check device limit
        if ($this->getActiveSessionCount($voucher) >= $voucher->device_limit) {
            return [
                'success' => false,
                'message' => 'Voucher device limit reached',
            ];
        }

        // Create WiFi session
        $session = WifiSession::create([
            'organization_id' => $organization->id,
            'device_mac' => $macAddress,
            'device_name' => $deviceName ?? 'Unknown',
            'ip_address' => $ipAddress,
            'login_method' => 'voucher',
            'session_start' => now(),
            'session_end' => now()->addMinutes($voucher->duration_minutes),
        ]);

        // Authorize on MikroTik
        $authorized = $this->mikrotikService->createHotspotUser(
            'voucher_' . $voucher->code,
            $voucher->code,
            $voucher->duration_minutes,
            $voucher->accessProfile?->name ?? 'default',
        );

        if (! $authorized) {
            return [
                'success' => false,
                'message' => 'Failed to authorize on MikroTik router',
            ];
        }

        // Mark voucher as used
        $voucher->markAsUsed($session);

        return [
            'success' => true,
            'session' => $session,
            'voucher' => $voucher,
            'message' => 'Voucher redeemed successfully',
        ];
    }

    /**
     * Get active session count for a voucher
     */
    protected function getActiveSessionCount(Voucher $voucher): int
    {
        return WifiSession::where('login_method', 'voucher')
            ->where('session_start', '>=', now()->subMinutes($voucher->duration_minutes))
            ->whereHas('portalActivityLogs', function ($query) use ($voucher) {
                $query->where('metadata->voucher_id', $voucher->id);
            })
            ->count();
    }

    /**
     * Validate voucher
     */
    public function validateVoucher(string $code, Organization $organization): array
    {
        $voucher = Voucher::where('code', $code)
            ->where('organization_id', $organization->id)
            ->first();

        if (! $voucher) {
            return [
                'valid' => false,
                'reason' => 'not_found',
            ];
        }

        if ($voucher->isExpired()) {
            return [
                'valid' => false,
                'reason' => 'expired',
            ];
        }

        if ($voucher->isUsed()) {
            return [
                'valid' => false,
                'reason' => 'already_used',
            ];
        }

        if ($voucher->isRevoked()) {
            return [
                'valid' => false,
                'reason' => 'revoked',
            ];
        }

        return [
            'valid' => true,
            'voucher' => $voucher,
        ];
    }

    /**
     * Revoke voucher
     */
    public function revokeVoucher(Voucher $voucher): bool
    {
        $voucher->markAsRevoked();

        // Remove from MikroTik if active
        $this->mikrotikService->deleteHotspotUser('voucher_' . $voucher->code);

        return true;
    }

    /**
     * Get voucher usage statistics
     */
    public function getVoucherStatistics(Organization $organization): array
    {
        $total = Voucher::where('organization_id', $organization->id)->count();
        $active = Voucher::where('organization_id', $organization->id)->active()->count();
        $used = Voucher::where('organization_id', $organization->id)->where('status', 'used')->count();
        $expired = Voucher::where('organization_id', $organization->id)->where('status', 'expired')->count();
        $revoked = Voucher::where('organization_id', $organization->id)->where('status', 'revoked')->count();

        return [
            'total' => $total,
            'active' => $active,
            'used' => $used,
            'expired' => $expired,
            'revoked' => $revoked,
            'usage_rate' => $total > 0 ? round(($used / $total) * 100, 2) : 0,
        ];
    }

    /**
     * Clean up expired vouchers
     */
    public function cleanupExpiredVouchers(int $daysOld = 30): int
    {
        $cutoffDate = now()->subDays($daysOld);

        return Voucher::where('status', 'expired')
            ->where('expires_at', '<', $cutoffDate)
            ->delete();
    }
}
