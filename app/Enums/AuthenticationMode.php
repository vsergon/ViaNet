<?php

namespace App\Enums;

enum AuthenticationMode: string
{
    case AdOnly = 'ad_only';
    case MemberLogin = 'member_login';
    case AdPlusLogin = 'ad_plus_login';
    case GuestOnly = 'guest_only';
    case MemberOnly = 'member_only';
    case Payment = 'payment';
    case PaymentPlusAd = 'payment_plus_ad';

    /**
     * Whether this mode grants access to guests (without member credentials).
     */
    public function allowsGuest(): bool
    {
        return match ($this) {
            self::AdOnly, self::GuestOnly, self::AdPlusLogin, self::Payment, self::PaymentPlusAd => true,
            self::MemberLogin, self::MemberOnly => false,
        };
    }

    /**
     * Whether this mode permits member-credential-based login.
     */
    public function allowsMemberLogin(): bool
    {
        return match ($this) {
            self::MemberLogin, self::AdPlusLogin, self::MemberOnly => true,
            self::AdOnly, self::GuestOnly, self::Payment, self::PaymentPlusAd => false,
        };
    }

    /**
     * Whether guests in this mode must watch an advertisement before access is granted.
     */
    public function requiresAdForGuest(): bool
    {
        return match ($this) {
            self::AdOnly, self::AdPlusLogin, self::PaymentPlusAd => true,
            default => false,
        };
    }

    /**
     * Whether this mode requires payment for access.
     */
    public function requiresPayment(): bool
    {
        return match ($this) {
            self::Payment, self::PaymentPlusAd => true,
            default => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::AdOnly => 'Ad Only',
            self::MemberLogin => 'Member Login',
            self::AdPlusLogin => 'Ad + Login',
            self::GuestOnly => 'Guest Only',
            self::MemberOnly => 'Members Only',
            self::Payment => 'Payment Only',
            self::PaymentPlusAd => 'Payment + Ad',
        };
    }
}
