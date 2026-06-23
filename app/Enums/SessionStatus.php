<?php

namespace App\Enums;

/**
 * Represents the logical state of a captive portal session.
 *
 * This is a virtual/computed status — the wifi_sessions table does not persist
 * this column. It is derived at runtime from the presence of related records
 * (terms_acceptances, portal_activity_logs) and the session's time bounds.
 *
 * State machine:
 *   INITIATED → TERMS_PENDING → TERMS_ACCEPTED → AD_VIEWING → INTERNET_GRANTED → EXPIRED
 *
 * For member sessions:
 *   INITIATED → INTERNET_GRANTED → EXPIRED
 *
 * For returning visitor sessions:
 *   INITIATED → INTERNET_GRANTED (immediately, grace period applies)
 */
enum SessionStatus: string
{
    /** Session record was created but no action has been taken yet. */
    case Initiated = 'initiated';

    /** Terms of service must be accepted before proceeding. */
    case TermsPending = 'terms_pending';

    /** Terms have been accepted; if ad required, must view ad next. */
    case TermsAccepted = 'terms_accepted';

    /** Guest is currently viewing / waiting for advertisement to complete. */
    case AdViewing = 'ad_viewing';

    /** All prerequisites met; internet access is granted. */
    case InternetGranted = 'internet_granted';

    /** Session has passed its session_end timestamp. */
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Initiated => 'Initiated',
            self::TermsPending => 'Pending Terms Acceptance',
            self::TermsAccepted => 'Terms Accepted',
            self::AdViewing => 'Viewing Advertisement',
            self::InternetGranted => 'Internet Access Granted',
            self::Expired => 'Session Expired',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::TermsAccepted, self::AdViewing, self::InternetGranted], true);
    }

    public function hasAccess(): bool
    {
        return $this === self::InternetGranted;
    }
}
