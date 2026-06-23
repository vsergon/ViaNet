<?php

namespace App\Services;

use App\Data\DeviceContext;
use App\Enums\AuthenticationEvent;
use App\Enums\LoginMethod;
use App\Models\Member;
use App\Models\WifiSession;

/**
 * Handles the creation and lifecycle management of WifiSession records.
 *
 * This service is responsible for:
 * - Creating new sessions with correct fingerprinting and expiry
 * - Detecting returning visitors within a grace period
 * - Expiring sessions that have passed their session_end timestamp
 *
 * It does NOT make policy decisions — those come from AccessPolicyService.
 */
class WifiSessionService
{
    public function __construct(
        private readonly AccessPolicyService   $accessPolicyService,
        private readonly PortalActivityLogger  $logger,
    ) {}

    /**
     * Create a new WiFi session for a guest or member.
     *
     * @param  string        $organizationId  Tenant identifier
     * @param  LoginMethod   $loginMethod     The type of authentication used
     * @param  DeviceContext $device          Client device information
     * @param  Member|null   $member          The authenticated member (null for guests)
     */
    public function createSession(
        string $organizationId,
        LoginMethod $loginMethod,
        DeviceContext $device,
        ?Member $member = null,
    ): WifiSession {
        $session = WifiSession::withoutGlobalScopes()->create([
            'organization_id'    => $organizationId,
            'member_id'          => $member?->getKey(),
            'device_mac'         => $device->mac,
            'device_name'        => $device->deviceName,
            'ip_address'         => $device->ipAddress ?? request()?->ip(),
            'browser'            => $device->browser,
            'operating_system'   => $device->operatingSystem,
            'device_fingerprint' => $this->fingerprint($organizationId, $device),
            'login_method'       => $loginMethod->value,
            'session_start'      => now(),
            'session_end'        => $this->accessPolicyService->sessionExpiresAt($organizationId),
        ]);

        $this->logger->logSessionEvent($session, AuthenticationEvent::SessionCreated);

        return $session;
    }

    /**
     * Check whether a device has an active session within the grace period
     * configured for returning visitors.
     *
     * A returning visitor is identified by their device fingerprint matching
     * a recent session for the same organization.
     */
    public function isReturningVisitor(string $organizationId, DeviceContext $device): bool
    {
        $policy = $this->accessPolicyService->policyFor($organizationId);
        $graceMinutes = $policy['returning_visitor_grace_minutes'];

        if (! $graceMinutes || ! $device->hasFingerprintSignals()) {
            return false;
        }

        return WifiSession::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->where('device_fingerprint', $this->fingerprint($organizationId, $device))
            ->where('session_start', '>=', now()->subMinutes($graceMinutes))
            ->where(function ($query) {
                $query->whereNull('session_end')
                    ->orWhere('session_end', '>', now());
            })
            ->exists();
    }

    /**
     * Find the most recent active session for a returning visitor.
     * Returns null if no qualifying session exists.
     */
    public function findReturningVisitorSession(string $organizationId, DeviceContext $device): ?WifiSession
    {
        $policy = $this->accessPolicyService->policyFor($organizationId);
        $graceMinutes = $policy['returning_visitor_grace_minutes'];

        if (! $graceMinutes || ! $device->hasFingerprintSignals()) {
            return null;
        }

        return WifiSession::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->where('device_fingerprint', $this->fingerprint($organizationId, $device))
            ->where('session_start', '>=', now()->subMinutes($graceMinutes))
            ->where(function ($query) {
                $query->whereNull('session_end')
                    ->orWhere('session_end', '>', now());
            })
            ->latest('session_start')
            ->first();
    }

    /**
     * Compute whether a given WifiSession is currently expired.
     * A session with no session_end is treated as never-expiring.
     */
    public function isExpired(WifiSession $session): bool
    {
        if (! $session->session_end) {
            return false;
        }

        return $session->session_end->isPast();
    }

    /**
     * Produce a deterministic SHA-256 fingerprint for a device within a tenant.
     *
     * The fingerprint is scoped to the organization so that the same physical
     * device appears as different fingerprints across tenants.
     */
    public function fingerprint(string $organizationId, DeviceContext $device): string
    {
        return hash('sha256', implode('|', [
            $organizationId,
            $device->mac            ?? '',
            $device->browser        ?? '',
            $device->operatingSystem?? '',
            $device->deviceName     ?? '',
        ]));
    }
}
