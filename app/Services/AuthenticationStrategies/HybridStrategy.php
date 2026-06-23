<?php

namespace App\Services\AuthenticationStrategies;

use App\Models\Advertisement;
use App\Models\Member;
use App\Models\Organization;
use App\Services\AdvertisementService;
use App\Services\TermsAcceptanceService;
use App\Services\WifiSessionService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class HybridStrategy
{
    public function __construct(
        protected AdvertisementService $advertisementService,
        protected TermsAcceptanceService $termsService,
        protected WifiSessionService $sessionService,
    ) {}

    public function authenticate(Request $request, Organization $organization): array
    {
        // Hybrid Flow:
        // Staff -> Login -> Internet
        // Visitor -> Advertisement -> Internet

        $userType = $request->input('user_type', 'visitor');

        if ($userType === 'staff') {
            return [
                'strategy' => 'hybrid',
                'requires_advertisement' => false,
                'requires_terms' => false,
                'requires_login' => true,
                'next_step' => 'login',
            ];
        }

        return [
            'strategy' => 'hybrid',
            'requires_advertisement' => true,
            'requires_terms' => true,
            'requires_login' => false,
            'advertisement' => $this->advertisementService->serveAdvertisement($organization),
            'next_step' => 'watch_advertisement',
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

        // Create session for staff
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

    public function afterAdvertisement(Request $request, Organization $organization): array
    {
        // After watching advertisement, visitor must accept terms
        return [
            'next_step' => 'accept_terms',
        ];
    }

    public function afterTerms(Request $request, Organization $organization): array
    {
        // After accepting terms, create session for visitor
        $session = $this->sessionService->createSession(
            organization: $organization,
            macAddress: $request->input('mac_address'),
            ipAddress: $request->ip(),
            deviceName: $request->userAgent() ?? 'Unknown',
            loginMethod: 'open_access',
            member: null,
        );

        $this->termsService->recordAcceptance(
            organization: $organization,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return [
            'success' => true,
            'session' => $session,
            'next_step' => 'internet_access',
        ];
    }

    public function canAccess(Member $member = null): bool
    {
        // Hybrid allows both members and visitors
        return true;
    }
}
