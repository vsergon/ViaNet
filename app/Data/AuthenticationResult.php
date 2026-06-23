<?php

namespace App\Data;

use App\Enums\AuthenticationEvent;
use App\Enums\SessionStatus;
use App\Models\WifiSession;

/**
 * The result returned from any PortalAuthenticationService authentication call.
 *
 * Contains the outcome of the authentication attempt:
 * - Whether it succeeded
 * - The created/reused WifiSession (if successful)
 * - The next expected status/step for the portal UI
 * - A failure reason if authentication was denied
 * - The event that was recorded for this outcome
 */
final readonly class AuthenticationResult
{
    public function __construct(
        public bool $success,
        public ?WifiSession $session,
        public SessionStatus $nextStatus,
        public AuthenticationEvent $event,
        public ?string $failureReason = null,
        public array $metadata = [],
    ) {}

    public static function success(
        WifiSession $session,
        SessionStatus $nextStatus,
        AuthenticationEvent $event,
        array $metadata = [],
    ): self {
        return new self(
            success: true,
            session: $session,
            nextStatus: $nextStatus,
            event: $event,
            metadata: $metadata,
        );
    }

    public static function failure(
        AuthenticationEvent $event,
        string $failureReason,
        array $metadata = [],
    ): self {
        return new self(
            success: false,
            session: null,
            nextStatus: SessionStatus::Initiated,
            event: $event,
            failureReason: $failureReason,
            metadata: $metadata,
        );
    }

    /**
     * Whether the session has been granted internet access immediately
     * (i.e., no further steps like terms or ad are required).
     */
    public function hasImmediateAccess(): bool
    {
        return $this->success && $this->nextStatus === SessionStatus::InternetGranted;
    }

    /**
     * Whether the portal should present the terms acceptance screen next.
     */
    public function requiresTermsAcceptance(): bool
    {
        return $this->success && $this->nextStatus === SessionStatus::TermsPending;
    }

    /**
     * Whether the portal should display an advertisement next.
     */
    public function requiresAdView(): bool
    {
        return $this->success && $this->nextStatus === SessionStatus::AdViewing;
    }
}
