<?php

namespace App\Enums;

enum PortalMode: string
{
    case Open = 'open';
    case Restricted = 'restricted';
    case Hybrid = 'hybrid';

    /**
     * Whether this mode allows unauthenticated / guest access at all.
     */
    public function allowsGuest(): bool
    {
        return match ($this) {
            self::Open, self::Hybrid => true,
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
            self::Open => false,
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
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open (Guest)',
            self::Restricted => 'Restricted (Members Only)',
            self::Hybrid => 'Hybrid (Guest + Members)',
        };
    }
}
