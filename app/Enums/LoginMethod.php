<?php

namespace App\Enums;

enum LoginMethod: string
{
    case Guest = 'guest';
    case Member = 'member';
    case ReturningVisitor = 'returning_visitor';

    public function label(): string
    {
        return match ($this) {
            self::Guest => 'Guest',
            self::Member => 'Member Login',
            self::ReturningVisitor => 'Returning Visitor',
        };
    }

    /**
     * Whether this login method indicates an identified member session.
     */
    public function isMemberSession(): bool
    {
        return $this === self::Member;
    }

    /**
     * Whether this login method is considered an anonymous/unidentified session.
     */
    public function isAnonymous(): bool
    {
        return in_array($this, [self::Guest, self::ReturningVisitor], true);
    }
}
