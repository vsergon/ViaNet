<?php

namespace App\Data;

use App\Models\AdImpression;
use App\Models\WifiSession;

/**
 * The result of an advertisement completion validation attempt.
 *
 * Returned by AdvertisementService::completeAdvertisement().
 * Tells the portal whether the completion was valid and whether
 * internet access may now be granted to the session.
 */
final readonly class AdCompletionResult
{
    public function __construct(
        public bool $valid,
        public WifiSession $session,
        public ?AdImpression $impression,
        public bool $internetGranted,
        public ?string $rejectionReason = null,
    ) {}

    public static function accepted(
        WifiSession $session,
        AdImpression $impression,
    ): self {
        return new self(
            valid: true,
            session: $session,
            impression: $impression,
            internetGranted: true,
        );
    }

    public static function rejected(
        WifiSession $session,
        string $reason,
    ): self {
        return new self(
            valid: false,
            session: $session,
            impression: null,
            internetGranted: false,
            rejectionReason: $reason,
        );
    }
}
