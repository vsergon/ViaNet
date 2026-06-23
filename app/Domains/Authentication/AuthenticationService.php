<?php

namespace App\Domains\Authentication;

use App\Models\Member;
use App\Models\Organization;
use App\Services\AuthenticationStrategies\AuthenticationStrategyInterface;
use Illuminate\Http\Request;

class AuthenticationService
{
    public function __construct(
        protected AuthenticationStrategyInterface $strategy,
    ) {}

    public function authenticate(Request $request, Organization $organization): array
    {
        return $this->strategy->authenticate($request, $organization);
    }

    public function login(Request $request, Organization $organization): array
    {
        if (method_exists($this->strategy, 'login')) {
            return $this->strategy->login($request, $organization);
        }

        return ['error' => 'Login not supported by current strategy'];
    }

    public function canAccess(Member $member = null): bool
    {
        return $this->strategy->canAccess($member);
    }
}
