<?php

namespace App\Services;

use App\Enums\AuthenticationMode;
use App\Enums\PortalMode;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use Carbon\CarbonInterface;

/**
 * Resolves the access policy for an organization from its OrganizationSetting.
 *
 * This is the single source of truth for what authentication flows are permitted,
 * whether ads are required, session durations, and returning-visitor grace periods.
 * All portal authentication logic delegates policy decisions to this service.
 */
class AccessPolicyService
{
    /**
     * Resolve the full access policy for an organization.
     *
     * Returns a structured array that captures every decision point needed by
     * PortalAuthenticationService so that authentication logic never reads
     * OrganizationSetting directly.
     *
     * @return array{
     *   portal_mode: PortalMode,
     *   authentication_mode: AuthenticationMode,
     *   flow: string,
     *   ad_required: bool,
     *   ad_enabled: bool,
     *   session_duration_minutes: int|null,
     *   returning_visitor_grace_minutes: int|null,
     *   allows_guest_access: bool,
     *   allows_member_login: bool,
     *   requires_terms: bool,
     * }
     */
    public function policyFor(Organization|string $organization): array
    {
        $organizationId = $this->organizationId($organization);
        $settings       = $this->settingsFor($organizationId);

        $portalMode = $this->resolvePortalMode($settings);
        $authMode   = $this->resolveAuthenticationMode($settings, $portalMode);

        return [
            'portal_mode'                    => $portalMode,
            'authentication_mode'            => $authMode,
            'flow'                           => $portalMode->defaultFlow(),
            'ad_required'                    => $authMode->requiresAdForGuest() || ($settings?->ad_required ?? false),
            'ad_enabled'                     => $settings?->ad_enabled ?? false,
            'session_duration_minutes'       => $settings?->session_duration_minutes,
            'returning_visitor_grace_minutes'=> $settings?->returning_visitor_grace_minutes,
            'allows_guest_access'            => $authMode->allowsGuest() && $portalMode->allowsGuest(),
            'allows_member_login'            => $authMode->allowsMemberLogin() && $portalMode->allowsMemberLogin(),
            'requires_terms'                 => true, // Terms acceptance is always required before access
        ];
    }

    /**
     * Fetch the raw OrganizationSetting row, bypassing tenant scopes.
     * Returns null when no settings have been saved for the organization yet.
     */
    public function settingsFor(string $organizationId): ?OrganizationSetting
    {
        return OrganizationSetting::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->first();
    }

    /**
     * Calculate the absolute timestamp at which a new session should expire.
     * Returns null when no session duration is configured (unlimited session).
     */
    public function sessionExpiresAt(Organization|string $organization): ?CarbonInterface
    {
        $duration = $this->policyFor($organization)['session_duration_minutes'];

        if (! $duration) {
            return null;
        }

        return now()->addMinutes($duration);
    }

    /**
     * Whether the portal requires an advertisement to be watched before granting
     * guest internet access.
     */
    public function requiresAdvertisement(Organization|string $organization): bool
    {
        return (bool) $this->policyFor($organization)['ad_required'];
    }

    /**
     * Whether guest access (without member credentials) is permitted.
     */
    public function allowsGuestAccess(Organization|string $organization): bool
    {
        return (bool) $this->policyFor($organization)['allows_guest_access'];
    }

    /**
     * Whether member-credential-based login is permitted.
     */
    public function allowsMemberLogin(Organization|string $organization): bool
    {
        return (bool) $this->policyFor($organization)['allows_member_login'];
    }

    // ── Private Helpers ───────────────────────────────────────────────────────

    private function resolvePortalMode(?OrganizationSetting $settings): PortalMode
    {
        if ($settings?->portal_mode) {
            return PortalMode::from($settings->portal_mode);
        }

        return PortalMode::Open;
    }

    private function resolveAuthenticationMode(?OrganizationSetting $settings, PortalMode $portalMode): AuthenticationMode
    {
        if ($settings?->authentication_mode) {
            return AuthenticationMode::from($settings->authentication_mode);
        }

        return $portalMode->defaultAuthenticationMode();
    }

    private function organizationId(Organization|string $organization): string
    {
        return $organization instanceof Organization ? $organization->getKey() : $organization;
    }
}
