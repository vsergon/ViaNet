<?php

namespace App\Enums;

/**
 * Canonical event types written to portal_activity_logs.
 *
 * These are the only values that should appear in the event_type column.
 * All service code must use this enum rather than inline strings to ensure
 * consistency across the portal activity log and any downstream analytics.
 */
enum AuthenticationEvent: string
{
    // ── Access Attempts ─────────────────────────────────────────────────────
    /** A guest attempted to start a portal session. */
    case GuestAccessAttempt = 'guest_access_attempt';

    /** A member attempted to log in with credentials. */
    case MemberLoginAttempt = 'member_login_attempt';

    /** A returning visitor was detected via device fingerprint grace period. */
    case ReturningVisitorDetected = 'returning_visitor_detected';

    // ── Failures ─────────────────────────────────────────────────────────────
    /** Authentication failed (invalid credentials, disallowed mode, etc.). */
    case AuthenticationFailed = 'authentication_failed';

    /** Member credentials were invalid. */
    case InvalidMemberCredentials = 'invalid_member_credentials';

    /** Guest access is not permitted under the current portal policy. */
    case GuestAccessDenied = 'guest_access_denied';

    /** Member login is not permitted under the current portal policy. */
    case MemberLoginDenied = 'member_login_denied';

    // ── Session Lifecycle ────────────────────────────────────────────────────
    /** A new WiFi session was successfully created. */
    case SessionCreated = 'session_created';

    /** A session was resumed (returning visitor reuse). */
    case SessionResumed = 'session_resumed';

    /** A session has expired and access was revoked. */
    case SessionExpired = 'session_expired';

    // ── Terms & Conditions ───────────────────────────────────────────────────
    /** Terms of service were presented to the user. */
    case TermsPresented = 'terms_presented';

    /** Terms of service were accepted. */
    case TermsAccepted = 'terms_accepted';

    // ── Advertisement Events ─────────────────────────────────────────────────
    /** An advertisement was served / displayed to the session. */
    case AdServed = 'ad_served';

    /** The user started watching an advertisement. */
    case AdStarted = 'ad_started';

    /** The advertisement was viewed (impression recorded). */
    case AdViewed = 'ad_viewed';

    /** The user clicked on the advertisement. */
    case AdClicked = 'ad_clicked';

    /** The advertisement completed playback successfully. */
    case AdCompleted = 'ad_completed';

    /** Advertisement completion validation failed (e.g. watch-time too short). */
    case AdCompletionRejected = 'ad_completion_rejected';

    // ── Internet Access ──────────────────────────────────────────────────────
    /** Internet access was granted to the session. */
    case InternetGranted = 'internet_granted';

    /** Internet access was revoked (session ended / expired). */
    case InternetRevoked = 'internet_revoked';

    // ── Member Session Events ────────────────────────────────────────────────
    /** Member authenticated successfully. */
    case MemberAuthenticated = 'member_authenticated';

    /** Member explicitly logged out. */
    case MemberLoggedOut = 'member_logged_out';

    // ── Hybrid Flow ──────────────────────────────────────────────────────────
    /** In a hybrid portal, user chose to proceed as guest. */
    case HybridGuestChosen = 'hybrid_guest_chosen';

    /** In a hybrid portal, user chose to log in as a member. */
    case HybridMemberChosen = 'hybrid_member_chosen';

    public function label(): string
    {
        return match ($this) {
            self::GuestAccessAttempt => 'Guest Access Attempt',
            self::MemberLoginAttempt => 'Member Login Attempt',
            self::ReturningVisitorDetected => 'Returning Visitor Detected',
            self::AuthenticationFailed => 'Authentication Failed',
            self::InvalidMemberCredentials => 'Invalid Member Credentials',
            self::GuestAccessDenied => 'Guest Access Denied',
            self::MemberLoginDenied => 'Member Login Denied',
            self::SessionCreated => 'Session Created',
            self::SessionResumed => 'Session Resumed',
            self::SessionExpired => 'Session Expired',
            self::TermsPresented => 'Terms Presented',
            self::TermsAccepted => 'Terms Accepted',
            self::AdServed => 'Advertisement Served',
            self::AdStarted => 'Advertisement Started',
            self::AdViewed => 'Advertisement Viewed',
            self::AdClicked => 'Advertisement Clicked',
            self::AdCompleted => 'Advertisement Completed',
            self::AdCompletionRejected => 'Advertisement Completion Rejected',
            self::InternetGranted => 'Internet Access Granted',
            self::InternetRevoked => 'Internet Access Revoked',
            self::MemberAuthenticated => 'Member Authenticated',
            self::MemberLoggedOut => 'Member Logged Out',
            self::HybridGuestChosen => 'Hybrid: Guest Chosen',
            self::HybridMemberChosen => 'Hybrid: Member Login Chosen',
        };
    }

    /**
     * Whether this event represents a successful access grant.
     */
    public function grantsAccess(): bool
    {
        return $this === self::InternetGranted;
    }

    /**
     * Whether this event represents a failure that should be alerted on.
     */
    public function isFailure(): bool
    {
        return in_array($this, [
            self::AuthenticationFailed,
            self::InvalidMemberCredentials,
            self::GuestAccessDenied,
            self::MemberLoginDenied,
            self::AdCompletionRejected,
        ], true);
    }
}
