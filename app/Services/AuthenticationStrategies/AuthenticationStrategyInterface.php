<?php

namespace App\Services\AuthenticationStrategies;

use App\Models\Member;
use App\Models\Organization;
use Illuminate\Http\Request;

interface AuthenticationStrategyInterface
{
    public function authenticate(Request $request, Organization $organization): array;

    public function canAccess(Member $member = null): bool;
}
