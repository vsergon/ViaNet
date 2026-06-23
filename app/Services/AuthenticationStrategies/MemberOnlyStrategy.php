<?php

namespace App\Services\AuthenticationStrategies;

use App\Models\Member;
use App\Models\Organization;
use App\Services\WifiSessionService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MemberOnlyStrategy
{
    public function __construct(
        protected WifiSessionService $sessionService,
    ) {}

    public function authenticate(Request $request, Organization $organization): array
    {
        // Member Only Flow:
        // 1. Login with credentials
        // 2. Validate membership
        // 3. Grant Internet Access

        return [
            'strategy' => 'member_only',
            'requires_advertisement' => false,
            'requires_terms' => false,
            'requires_login' => true,
            'next_step' => 'login',
        ];
    }

    public function login(Request $request, Organization $organization): array
    {
        $credentials = $request->validate([
            'member_number' => 'required|string',
            'password' => 'required|string',
        ]);

        $member = Member::where('organization_id', $organization->id)
            ->where('member_number', $credentials['member_number'])
            ->first();

        if (! $member) {
            throw ValidationException::withMessages([
                'member_number' => 'Invalid credentials.',
            ]);
        }

        if (! $member->validatePassword($credentials['password'])) {
            throw ValidationException::withMessages([
                'password' => 'Invalid credentials.',
            ]);
        }

        if ($member->status !== 'active') {
            throw ValidationException::withMessages([
                'member_number' => 'Your membership is not active.',
            ]);
        }

        // Create session
        $session = $this->sessionService->createSession(
            organization: $organization,
            macAddress: $request->input('mac_address'),
            ipAddress: $request->ip(),
            deviceName: $request->userAgent() ?? 'Unknown',
            loginMethod: 'member_login',
            member: $member,
        );

        return [
            'success' => true,
            'member' => $member,
            'session' => $session,
            'next_step' => 'internet_access',
        ];
    }

    public function canAccess(Member $member = null): bool
    {
        // Member only requires valid member
        return $member && $member->status === 'active';
    }
}
