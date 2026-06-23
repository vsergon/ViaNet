<?php

namespace App\Services;

use App\Data\AuthenticationResult;
use App\Data\DeviceContext;
use App\Enums\AuthenticationEvent;
use App\Enums\LoginMethod;
use App\Enums\SessionStatus;
use App\Models\Member;
use App\Models\Organization;
use App\Models\WifiSession;
use Illuminate\Support\Facades\Hash;

/**
 * Orchestrates all captive portal authentication flows.
 *
 * This is the primary entry point for all portal authentication. It coordinates
 * three distinct flows:
 *
 *  1. Guest Flow — anonymous access subject to policy (terms, ads, or immediate)
 *  2. Member Flow — credential-based login, immediate internet access on success
 *  3. Hybrid Flow — user chooses between guest and member, then follows that path
 *
 * This service returns AuthenticationResult DTOs that tell the portal UI exactly
 * what the next step should be (terms, ad, or immediate access) so that it never
 * needs to read policy or session state directly.
 *
 * Multi-tenancy: Every operation is scoped to the organization. No global scopes
 * are used — WifiSession, Member, and log records are always created with an
 * explicit organization_id.
 *
 * Dependencies:
 *  - AccessPolicyService    — resolves what flows are permitted and their parameters
 *  - WifiSessionService     — creates sessions and detects returning visitors
 *  - TermsAcceptanceService — records and checks terms acceptance
 *  - PortalActivityLogger   — writes portal_activity_logs using AuthenticationEvent enums
 */
class PortalAuthenticationService
{
    public function __construct(
        private readonly AccessPolicyService    $accessPolicyService,
        private readonly WifiSessionService     $sessionService,
        private readonly TermsAcceptanceService $termsService,
        private readonly PortalActivityLogger   $logger,
    ) {}

    // ── Guest Flow ────────────────────────────────────────────────────────────

    /**
     * Authenticate a guest (anonymous) user.
     *
     * Flow:
     *  1. Check policy — guest access must be allowed.
     *  2. Check for a returning visitor within the grace period → resume session.
     *  3. Create a new guest session.
     *  4. Determine next step based on policy:
     *     - If terms not yet accepted → TermsPending
     *     - If ad required → AdViewing
     *     - Otherwise → InternetGranted
     *
     * @param  Organization|string  $organization  The tenant
     * @param  DeviceContext        $device        Client device context
     */
    public function authenticateGuest(Organization|string $organization, DeviceContext $device): AuthenticationResult
    {
        $organizationId = $this->organizationId($organization);
        $policy         = $this->accessPolicyService->policyFor($organizationId);

        $this->logger->log(
            organizationId: $organizationId,
            event:          AuthenticationEvent::GuestAccessAttempt,
            device:         $device,
        );

        // Policy check — guest access must be permitted
        if (! $policy['allows_guest_access']) {
            $this->logger->logFailure(
                organizationId: $organizationId,
                event:          AuthenticationEvent::GuestAccessDenied,
                reason:         'guest_access_not_allowed',
                device:         $device,
            );

            return AuthenticationResult::failure(
                event:         AuthenticationEvent::GuestAccessDenied,
                failureReason: 'guest_access_not_allowed',
            );
        }

        // Returning visitor check — skip terms & ads if within grace period
        $returningSession = $this->sessionService->findReturningVisitorSession($organizationId, $device);

        if ($returningSession) {
            $this->logger->log(
                organizationId: $organizationId,
                event:          AuthenticationEvent::ReturningVisitorDetected,
                session:        $returningSession,
                device:         $device,
            );

            $this->logger->log(
                organizationId: $organizationId,
                event:          AuthenticationEvent::InternetGranted,
                session:        $returningSession,
                device:         $device,
                metadata:       ['granted_via' => 'returning_visitor'],
            );

            return AuthenticationResult::success(
                session:    $returningSession,
                nextStatus: SessionStatus::InternetGranted,
                event:      AuthenticationEvent::ReturningVisitorDetected,
                metadata:   ['returning_visitor' => true],
            );
        }

        // Create a new guest session
        $session = $this->sessionService->createSession(
            organizationId: $organizationId,
            loginMethod:    LoginMethod::Guest,
            device:         $device,
        );

        $this->logger->log(
            organizationId: $organizationId,
            event:          AuthenticationEvent::GuestAccessAttempt,
            session:        $session,
            device:         $device,
        );

        // Determine the next step for the portal UI
        return $this->resolveGuestNextStep($session, $policy, $device);
    }

    // ── Member Flow ───────────────────────────────────────────────────────────

    /**
     * Authenticate a member using their member number and password.
     *
     * Flow:
     *  1. Check policy — member login must be allowed.
     *  2. Look up the member in the organization by member_number (must be active).
     *  3. Verify the password.
     *  4. Create a member session → internet access is granted immediately.
     *
     * @param  Organization|string  $organization  The tenant
     * @param  string               $memberNumber  The member's unique number within the org
     * @param  string               $password      Plain-text password to verify
     * @param  DeviceContext        $device        Client device context
     */
    public function authenticateMember(
        Organization|string $organization,
        string $memberNumber,
        string $password,
        DeviceContext $device,
    ): AuthenticationResult {
        $organizationId = $this->organizationId($organization);
        $policy         = $this->accessPolicyService->policyFor($organizationId);

        $this->logger->log(
            organizationId: $organizationId,
            event:          AuthenticationEvent::MemberLoginAttempt,
            device:         $device,
            metadata:       ['member_number' => $memberNumber],
        );

        // Policy check — member login must be permitted
        if (! $policy['allows_member_login']) {
            $this->logger->logFailure(
                organizationId: $organizationId,
                event:          AuthenticationEvent::MemberLoginDenied,
                reason:         'member_login_not_allowed',
                device:         $device,
                extraMetadata:  ['member_number' => $memberNumber],
            );

            return AuthenticationResult::failure(
                event:         AuthenticationEvent::MemberLoginDenied,
                failureReason: 'member_login_not_allowed',
            );
        }

        // Credential verification
        $member = Member::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->where('member_number', $memberNumber)
            ->where('status', 'active')
            ->first();

        if (! $member || ! Hash::check($password, $member->password)) {
            $this->logger->logFailure(
                organizationId: $organizationId,
                event:          AuthenticationEvent::InvalidMemberCredentials,
                reason:         'invalid_credentials',
                device:         $device,
                extraMetadata:  ['member_number' => $memberNumber],
            );

            return AuthenticationResult::failure(
                event:         AuthenticationEvent::InvalidMemberCredentials,
                failureReason: 'invalid_credentials',
            );
        }

        // Create session and grant immediate internet access
        $session = $this->sessionService->createSession(
            organizationId: $organizationId,
            loginMethod:    LoginMethod::Member,
            device:         $device,
            member:         $member,
        );

        $this->logger->log(
            organizationId: $organizationId,
            event:          AuthenticationEvent::MemberAuthenticated,
            session:        $session,
            metadata:       ['member_id' => $member->getKey()],
        );

        $this->logger->log(
            organizationId: $organizationId,
            event:          AuthenticationEvent::InternetGranted,
            session:        $session,
            metadata:       ['granted_via' => 'member_login'],
        );

        return AuthenticationResult::success(
            session:    $session,
            nextStatus: SessionStatus::InternetGranted,
            event:      AuthenticationEvent::MemberAuthenticated,
        );
    }

    // ── Hybrid Flow ───────────────────────────────────────────────────────────

    /**
     * Initiate the hybrid portal flow — user has chosen to proceed as a guest.
     *
     * In a hybrid portal, the user is first presented with a choice screen
     * (guest vs. member login). This method handles the "I'll proceed as guest"
     * selection and continues into the standard guest flow.
     *
     * @param  Organization|string  $organization  The tenant
     * @param  DeviceContext        $device        Client device context
     */
    public function hybridChooseGuest(Organization|string $organization, DeviceContext $device): AuthenticationResult
    {
        $organizationId = $this->organizationId($organization);

        $this->logger->log(
            organizationId: $organizationId,
            event:          AuthenticationEvent::HybridGuestChosen,
            device:         $device,
        );

        return $this->authenticateGuest($organizationId, $device);
    }

    /**
     * Initiate the hybrid portal flow — user has chosen to log in as a member.
     *
     * Logs the choice event, then delegates to the standard member authentication
     * flow. The credentials must be provided up-front (no two-step challenge).
     *
     * @param  Organization|string  $organization  The tenant
     * @param  string               $memberNumber  The member's unique number within the org
     * @param  string               $password      Plain-text password to verify
     * @param  DeviceContext        $device        Client device context
     */
    public function hybridChooseMember(
        Organization|string $organization,
        string $memberNumber,
        string $password,
        DeviceContext $device,
    ): AuthenticationResult {
        $organizationId = $this->organizationId($organization);

        $this->logger->log(
            organizationId: $organizationId,
            event:          AuthenticationEvent::HybridMemberChosen,
            device:         $device,
            metadata:       ['member_number' => $memberNumber],
        );

        return $this->authenticateMember($organizationId, $memberNumber, $password, $device);
    }

    // ── Post-Authentication Steps ─────────────────────────────────────────────

    /**
     * Record acceptance of the portal's Terms of Service for a session.
     *
     * After the terms are accepted, this method determines the next step:
     * - If an advertisement is required → AdViewing
     * - Otherwise → InternetGranted
     *
     * @param  WifiSession        $session  The active portal session
     * @param  DeviceContext|null $device   Client device context (for IP logging)
     */
    public function acceptTerms(WifiSession $session, ?DeviceContext $device = null): AuthenticationResult
    {
        $this->termsService->accept($session, $device);

        $policy = $this->accessPolicyService->policyFor($session->organization_id);

        if ($policy['ad_required']) {
            return AuthenticationResult::success(
                session:    $session,
                nextStatus: SessionStatus::AdViewing,
                event:      AuthenticationEvent::TermsAccepted,
            );
        }

        $this->logger->log(
            organizationId: $session->organization_id,
            event:          AuthenticationEvent::InternetGranted,
            session:        $session,
            device:         $device,
            metadata:       ['granted_via' => 'terms_only'],
        );

        return AuthenticationResult::success(
            session:    $session,
            nextStatus: SessionStatus::InternetGranted,
            event:      AuthenticationEvent::TermsAccepted,
        );
    }

    /**
     * Record that a member has explicitly logged out.
     *
     * Logs the event. Session revocation / MikroTik deauth is out of scope here.
     *
     * @param  WifiSession        $session  The session being terminated
     * @param  DeviceContext|null $device   Client device context
     */
    public function logout(WifiSession $session, ?DeviceContext $device = null): void
    {
        $this->logger->log(
            organizationId: $session->organization_id,
            event:          AuthenticationEvent::MemberLoggedOut,
            session:        $session,
            device:         $device,
        );
    }

    // ── Session Status Resolution ─────────────────────────────────────────────

    /**
     * Compute the current virtual SessionStatus for a WifiSession.
     *
     * SessionStatus is not persisted — it is derived at runtime from the session's
     * related records and timestamps. This method encapsulates that derivation so
     * that portal controllers and Filament resources have a single place to call.
     *
     * State machine:
     *   INITIATED → TERMS_PENDING → TERMS_ACCEPTED → AD_VIEWING → INTERNET_GRANTED → EXPIRED
     *
     * Member sessions skip directly to INTERNET_GRANTED upon creation.
     */
    public function resolveSessionStatus(WifiSession $session): SessionStatus
    {
        if ($this->sessionService->isExpired($session)) {
            return SessionStatus::Expired;
        }

        // Member sessions skip the terms/ad funnel
        if ($session->login_method === LoginMethod::Member->value) {
            return SessionStatus::InternetGranted;
        }

        // Returning visitor sessions also skip the funnel
        if ($session->login_method === LoginMethod::ReturningVisitor->value) {
            return SessionStatus::InternetGranted;
        }

        $policy = $this->accessPolicyService->policyFor($session->organization_id);

        $termsAccepted = $this->termsService->hasAccepted($session);

        if (! $termsAccepted) {
            return SessionStatus::TermsPending;
        }

        if ($policy['ad_required']) {
            // Check if internet_granted has been logged (ad completed)
            $internetGranted = \App\Models\PortalActivityLog::withoutGlobalScopes()
                ->where('wifi_session_id', $session->getKey())
                ->where('event_type', AuthenticationEvent::InternetGranted->value)
                ->exists();

            if ($internetGranted) {
                return SessionStatus::InternetGranted;
            }

            return SessionStatus::AdViewing;
        }

        return SessionStatus::InternetGranted;
    }

    // ── Private Helpers ───────────────────────────────────────────────────────

    /**
     * After a guest session is created, determine the next step based on policy.
     */
    private function resolveGuestNextStep(WifiSession $session, array $policy, DeviceContext $device): AuthenticationResult
    {
        // Terms acceptance is always required first for guest sessions
        $this->logger->log(
            organizationId: $session->organization_id,
            event:          AuthenticationEvent::TermsPresented,
            session:        $session,
            device:         $device,
        );

        if ($policy['ad_required']) {
            return AuthenticationResult::success(
                session:    $session,
                nextStatus: SessionStatus::TermsPending,
                event:      AuthenticationEvent::SessionCreated,
                metadata:   ['next_step' => 'terms_then_ad'],
            );
        }

        return AuthenticationResult::success(
            session:    $session,
            nextStatus: SessionStatus::TermsPending,
            event:      AuthenticationEvent::SessionCreated,
            metadata:   ['next_step' => 'terms_only'],
        );
    }

    private function organizationId(Organization|string $organization): string
    {
        return $organization instanceof Organization ? $organization->getKey() : $organization;
    }
}
