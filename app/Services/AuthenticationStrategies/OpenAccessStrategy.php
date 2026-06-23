<?php

namespace App\Services\AuthenticationStrategies;

use App\Models\Advertisement;
use App\Models\Member;
use App\Models\Organization;
use App\Models\WifiSession;
use App\Services\AdvertisementService;
use App\Services\TermsAcceptanceService;
use App\Services\WifiSessionService;
use Illuminate\Http\Request;

class OpenAccessStrategy
{
    public function __construct(
        protected AdvertisementService $advertisementService,
        protected TermsAcceptanceService $termsService,
        protected WifiSessionService $sessionService,
    ) {}

    public function authenticate(Request $request, Organization $organization): array
    {
        // Open Access Flow:
        // 1. Serve Advertisement
        // 2. Accept Terms
        // 3. Grant Internet Access

        $advertisement = $this->advertisementService->serveAdvertisement($organization);

        return [
            'strategy' => 'open_access',
            'requires_advertisement' => true,
            'requires_terms' => true,
            'requires_login' => false,
            'advertisement' => $advertisement,
            'next_step' => 'watch_advertisement',
        ];
    }

    public function afterAdvertisement(Request $request, Organization $organization): array
    {
        // After watching advertisement, user must accept terms
        return [
            'next_step' => 'accept_terms',
        ];
    }

    public function afterTerms(Request $request, Organization $organization): array
    {
        // After accepting terms, create session and grant access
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
        // Open access doesn't require member login
        return true;
    }
}
