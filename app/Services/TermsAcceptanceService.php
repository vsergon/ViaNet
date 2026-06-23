<?php

namespace App\Services;

use App\Data\DeviceContext;
use App\Enums\AuthenticationEvent;
use App\Models\TermsAcceptance;
use App\Models\WifiSession;

/**
 * Tracks acceptance of the portal's Terms of Service.
 *
 * Every guest (and member) session must accept the terms before internet access
 * is granted. This service writes the acceptance record and logs the event.
 */
class TermsAcceptanceService
{
    public function __construct(
        private readonly PortalActivityLogger $logger,
    ) {}

    /**
     * Record that the user of the given session accepted the terms of service.
     *
     * @param  WifiSession        $session  The active portal session
     * @param  DeviceContext|null $device   Client device, used to capture the IP address
     */
    public function accept(WifiSession $session, ?DeviceContext $device = null): TermsAcceptance
    {
        $ipAddress = $device?->ipAddress ?? $session->ip_address ?? request()?->ip();

        $acceptance = TermsAcceptance::withoutGlobalScopes()->create([
            'organization_id' => $session->organization_id,
            'wifi_session_id' => $session->getKey(),
            'accepted_at'     => now(),
            'ip_address'      => $ipAddress,
        ]);

        $this->logger->log(
            organizationId: $session->organization_id,
            event:          AuthenticationEvent::TermsAccepted,
            session:        $session,
            device:         $device,
            metadata:       ['accepted_at' => $acceptance->accepted_at->toIso8601String()],
        );

        return $acceptance;
    }

    /**
     * Check whether the given session already has an accepted terms record.
     * Useful for validating state before granting access or serving ads.
     */
    public function hasAccepted(WifiSession $session): bool
    {
        return TermsAcceptance::withoutGlobalScopes()
            ->where('wifi_session_id', $session->getKey())
            ->where('organization_id', $session->organization_id)
            ->exists();
    }

    /**
     * Retrieve the most recent terms acceptance for a session, or null.
     */
    public function latestAcceptance(WifiSession $session): ?TermsAcceptance
    {
        return TermsAcceptance::withoutGlobalScopes()
            ->where('wifi_session_id', $session->getKey())
            ->where('organization_id', $session->organization_id)
            ->latest('accepted_at')
            ->first();
    }
}
