<?php

namespace App\Enums;

enum PortalMode: string
{
    case Open = 'open';
    case Restricted = 'restricted';
    case Hybrid = 'hybrid';
    case Payment = 'payment';

    /**
     * Whether this mode allows unauthenticated / guest access at all.
     */
    public function allowsGuest(): bool
    {
        return match ($this) {
            self::Open, self::Hybrid, self::Payment => true,
            self::Restricted => false,
        };
    }

    /**
     * Whether this mode requires or supports member login.
     */
    public function allowsMemberLogin(): bool
    {
        return match ($this) {
            self::Restricted, self::Hybrid => true,
            self::Open, self::Payment => false,
        };
    }

    /**
     * Whether this mode requires payment for access.
     */
    public function requiresPayment(): bool
    {
        return match ($this) {
            self::Payment => true,
            self::Open, self::Restricted, self::Hybrid => false,
        };
    }

    /**
     * The default authentication flow identifier for this portal mode.
     */
    public function defaultFlow(): string
    {
        return match ($this) {
            self::Open => 'guest',
            self::Restricted => 'member_login',
            self::Hybrid => 'choice',
            self::Payment => 'payment',
        };
    }

    /**
     * The default authentication mode when no explicit setting is stored.
     */
    public function defaultAuthenticationMode(): AuthenticationMode
    {
        return match ($this) {
            self::Open => AuthenticationMode::GuestOnly,
            self::Restricted => AuthenticationMode::MemberOnly,
            self::Hybrid => AuthenticationMode::AdPlusLogin,
            self::Payment => AuthenticationMode::Payment,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open (Guest)',
            self::Restricted => 'Restricted (Members Only)',
            self::Hybrid => 'Hybrid (Guest + Members)',
            self::Payment => 'Payment (Voucher Purchase)',
        };
    }
}
