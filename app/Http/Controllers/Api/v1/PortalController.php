<?php

namespace App\Http\Controllers\Api\v1;

use App\Data\DeviceContext;
use App\Data\AdCompletionResult;
use App\Enums\AuthenticationEvent;
use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Jobs\DisconnectMikrotikUser;
use App\Http\Requests\Api\v1\PortalInitializeRequest;
use App\Http\Requests\Api\v1\PortalLoginRequest;
use App\Http\Requests\Api\v1\PortalCompleteAdvertisementRequest;
use App\Http\Requests\Api\v1\PortalAcceptTermsRequest;
use App\Http\Requests\Api\v1\PortalGrantAccessRequest;
use App\Http\Requests\Api\v1\PortalTerminateSessionRequest;
use App\Domains\Portal\PortalBlockRenderer;
use App\Domains\Portal\PortalService;
use App\Models\Organization;
use App\Models\WifiSession;
use App\Models\Payment;
use App\Services\AdvertisementService;
use App\Services\MikrotikService;
use App\Services\PortalAuthenticationService;
use App\Services\PortalActivityLogger;
use App\Services\TermsAcceptanceService;
use App\Services\WifiSessionService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PortalController extends Controller
{
    public function __construct(
        protected PortalAuthenticationService $portalAuthService,
        protected AdvertisementService $advertisementService,
        protected TermsAcceptanceService $termsService,
        protected WifiSessionService $sessionService,
        protected MikrotikService $mikrotikService,
        protected PortalActivityLogger $logger,
        protected PaymentService $paymentService,
    ) {}

    /**
     * Show portal landing page
     */
    public function showPortal(Request $request, string $slug): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->with('organizationSetting')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        $device = DeviceContext::fromRequest($request);
        $result = $this->portalAuthService->authenticateGuest($organization, $device);

        return response()->json([
            'success' => $result->success,
            'session_id' => $result->session?->getKey(),
            'next_step' => $result->nextStatus?->value,
            'event' => $result->event?->value,
            'metadata' => $result->metadata,
            'organization' => [
                'name' => $organization->name,
                'logo' => $organization->organizationSetting?->logo,
                'primary_color' => $organization->organizationSetting?->primary_color ?? '#0D6EFD',
                'secondary_color' => $organization->organizationSetting?->secondary_color ?? '#0A58CA',
            ],
        ]);
    }

    /**
     * Show login screen for member authentication
     */
    public function showLogin(Request $request, string $slug): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->with('organizationSetting')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        return response()->json([
            'organization' => [
                'name' => $organization->name,
                'logo' => $organization->organizationSetting?->logo,
                'primary_color' => $organization->organizationSetting?->primary_color ?? '#0D6EFD',
            ],
            'requires_member_number' => true,
            'requires_password' => true,
        ]);
    }

    /**
     * Authenticate member credentials
     */
    public function authenticateMember(PortalLoginRequest $request, string $slug): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        $device = DeviceContext::fromRequest($request);
        $result = $this->portalAuthService->authenticateMember(
            $organization,
            $request->member_number,
            $request->password,
            $device,
        );

        if (! $result->success) {
            throw ValidationException::withMessages([
                'credentials' => $result->failureReason ?? 'Authentication failed',
            ]);
        }

        return response()->json([
            'success' => true,
            'session_id' => $result->session->getKey(),
            'next_step' => $result->nextStatus->value,
            'event' => $result->event->value,
        ]);
    }

    /**
     * Show advertisement screen
     */
    public function showAdvertisement(Request $request, string $slug, string $sessionId): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        $session = WifiSession::where('id', $sessionId)
            ->where('organization_id', $organization->id)
            ->firstOrFail();

        $advertisement = $this->advertisementService->selectForSession($session);

        if (! $advertisement) {
            return response()->json([
                'success' => false,
                'message' => 'No active advertisement available',
            ], 404);
        }

        $impression = $this->advertisementService->recordImpression($session, $advertisement);
        $this->advertisementService->recordStarted($session, $advertisement);

        return response()->json([
            'success' => true,
            'advertisement' => [
                'id' => $advertisement->id,
                'title' => $advertisement->title,
                'content' => $advertisement->content,
                'image_url' => $advertisement->image_url,
                'video_url' => $advertisement->video_url,
                'duration_seconds' => $advertisement->duration_seconds,
                'click_url' => $advertisement->click_url,
            ],
            'impression_id' => $impression->id,
            'minimum_watch_seconds' => (int) ceil($advertisement->duration_seconds * AdvertisementService::MINIMUM_WATCH_FRACTION),
        ]);
    }

    /**
     * Complete advertisement viewing
     */
    public function completeAdvertisement(PortalCompleteAdvertisementRequest $request, string $slug, string $sessionId): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        $session = WifiSession::where('id', $sessionId)
            ->where('organization_id', $organization->id)
            ->firstOrFail();

        $result = $this->advertisementService->completeAdvertisement(
            $session,
            $request->impression_id,
            $request->seconds_watched,
        );

        if (! $result->accepted) {
            return response()->json([
                'success' => false,
                'message' => 'Advertisement completion rejected',
                'reason' => $result->rejectionReason,
            ], 400);
        }

        return response()->json([
            'success' => true,
            'session_id' => $session->getKey(),
            'next_step' => 'grant_access',
        ]);
    }

    /**
     * Accept terms and conditions
     */
    public function acceptTerms(PortalAcceptTermsRequest $request, string $slug, string $sessionId): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        $session = WifiSession::where('id', $sessionId)
            ->where('organization_id', $organization->id)
            ->firstOrFail();

        $device = DeviceContext::fromRequest($request);
        $result = $this->portalAuthService->acceptTerms($session, $device);

        return response()->json([
            'success' => true,
            'session_id' => $session->getKey(),
            'next_step' => $result->nextStatus->value,
            'event' => $result->event->value,
        ]);
    }

    /**
     * Grant internet access via MikroTik
     */
    public function grantAccess(PortalGrantAccessRequest $request, string $slug, string $sessionId): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        $session = WifiSession::where('id', $sessionId)
            ->where('organization_id', $organization->id)
            ->firstOrFail();

        $device = DeviceContext::fromRequest($request);

        // Authorize user on MikroTik
        $authorized = false;
        if ($session->member) {
            $authorized = $this->mikrotikService->authorizeUser(
                $session->member,
                $device->mac ?? $session->device_mac,
                $device->ipAddress ?? $session->ip_address,
            );
        } else {
            // For guest sessions, create a temporary hotspot user
            $username = 'guest_'.$session->id;
            $password = Str::random(16);
            $authorized = $this->mikrotikService->createHotspotUser(
                $username,
                $password,
                $organization->organizationSetting?->session_duration_minutes ?? 60,
            );
        }

        if (! $authorized) {
            $this->logger->logFailure(
                organizationId: $organization->id,
                event: AuthenticationEvent::InternetAccessDenied,
                reason: 'mikrotik_authorization_failed',
                session: $session,
                device: $device,
            );

            return response()->json([
                'success' => false,
                'message' => 'Failed to authorize on MikroTik router',
            ], 500);
        }

        $this->logger->log(
            organizationId: $organization->id,
            event: AuthenticationEvent::InternetGranted,
            session: $session,
            device: $device,
            metadata: ['granted_via' => 'mikrotik_authorization'],
        );

        return response()->json([
            'success' => true,
            'session_id' => $session->getKey(),
            'message' => 'Internet access granted',
            'session_expires_at' => $session->session_end?->toIso8601String(),
        ]);
    }

    /**
     * Terminate an active session
     */
    public function terminateSession(PortalTerminateSessionRequest $request, string $slug, string $sessionId): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        $session = WifiSession::where('id', $sessionId)
            ->where('organization_id', $organization->id)
            ->firstOrFail();

        $device = DeviceContext::fromRequest($request);

        DisconnectMikrotikUser::dispatch($session->getKey());

        // Update session end time
        $session->update(['session_end' => now()]);

        $this->logger->log(
            organizationId: $organization->id,
            event: AuthenticationEvent::SessionTerminated,
            session: $session,
            device: $device,
        );

        return response()->json([
            'success' => true,
            'message' => 'Session terminated successfully',
        ]);
    }

    /**
     * Logout current user
     */
    public function logout(Request $request, string $slug, string $sessionId): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        $session = WifiSession::where('id', $sessionId)
            ->where('organization_id', $organization->id)
            ->firstOrFail();

        $device = DeviceContext::fromRequest($request);

        $this->portalAuthService->logout($session, $device);

        DisconnectMikrotikUser::dispatch($session->getKey());

        // Update session end time
        $session->update(['session_end' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully',
        ]);
    }

    /**
     * Check session status
     */
    public function checkSession(Request $request, string $slug, string $sessionId): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        $session = WifiSession::where('id', $sessionId)
            ->where('organization_id', $organization->id)
            ->firstOrFail();

        $status = $this->portalAuthService->resolveSessionStatus($session);

        return response()->json([
            'success' => true,
            'session_id' => $session->getKey(),
            'status' => $status->value,
            'is_active' => $status === SessionStatus::InternetGranted,
            'is_expired' => $this->sessionService->isExpired($session),
            'session_start' => $session->session_start?->toIso8601String(),
            'session_end' => $session->session_end?->toIso8601String(),
        ]);
    }

    /**
     * Reconnect user with existing session
     */
    public function reconnectUser(Request $request, string $slug, string $sessionId): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        $session = WifiSession::where('id', $sessionId)
            ->where('organization_id', $organization->id)
            ->firstOrFail();

        $device = DeviceContext::fromRequest($request);

        // Check if session is expired
        if ($this->sessionService->isExpired($session)) {
            return response()->json([
                'success' => false,
                'message' => 'Session has expired',
                'requires_reauth' => true,
            ], 400);
        }

        // Re-authorize on MikroTik
        $authorized = false;
        if ($session->member) {
            $authorized = $this->mikrotikService->authorizeUser(
                $session->member,
                $device->mac ?? $session->device_mac,
                $device->ipAddress ?? $session->ip_address,
            );
        }

        if (! $authorized) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to re-authorize on MikroTik router',
            ], 500);
        }

        $this->logger->log(
            organizationId: $organization->id,
            event: AuthenticationEvent::ReturningVisitorDetected,
            session: $session,
            device: $device,
            metadata: ['reconnected' => true],
        );

        return response()->json([
            'success' => true,
            'session_id' => $session->getKey(),
            'message' => 'Reconnected successfully',
            'session_expires_at' => $session->session_end?->toIso8601String(),
        ]);
    }

    /**
     * Get portal configuration
     */
    public function getConfig(Request $request, string $slug): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->with('organizationSetting')
            ->firstOrFail();

        $settings = $organization->organizationSetting;
        $portalService = app(PortalService::class);
        $blockRenderer = app(PortalBlockRenderer::class);
        $homePage = $portalService->getHomePage($organization);

        return response()->json([
            'organization' => [
                'name' => $organization->name,
                'slug' => $organization->slug,
                'logo' => $settings->logo ?? null,
                'banner' => $settings->banner ?? null,
                'primary_color' => $settings->primary_color ?? '#0D6EFD',
                'secondary_color' => $settings->secondary_color ?? '#0A58CA',
            ],
            'portal_mode' => $settings->portal_mode ?? 'open',
            'authentication_mode' => $settings->authentication_mode ?? 'guest_only',
            'ad_required' => $settings->ad_required ?? false,
            'session_duration' => $settings->session_duration_minutes ?? 60,
            'homepage' => [
                'page_type' => $homePage?->page_type,
                'blocks' => $blockRenderer->resolveBlocks($homePage?->content, $organization),
            ],
        ]);
    }

    /**
     * Get available vouchers for purchase
     */
    public function getAvailableVouchers(Request $request, string $slug): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        $vouchers = $this->paymentService->getAvailableVouchers($organization);

        return response()->json([
            'success' => true,
            'vouchers' => $vouchers,
        ]);
    }

    /**
     * Initiate payment for voucher purchase
     */
    public function initiatePayment(Request $request, string $slug): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        $validated = $request->validate([
            'voucher_id' => 'required|uuid',
            'phone_number' => 'required|string',
            'use_ad_discount' => 'sometimes|boolean',
        ]);

        $voucher = \App\Models\Voucher::where('id', $validated['voucher_id'])
            ->where('organization_id', $organization->id)
            ->firstOrFail();

        if (!$voucher->isAvailableForPurchase()) {
            return response()->json([
                'success' => false,
                'message' => 'Voucher is not available for purchase',
            ], 400);
        }

        $useAdDiscount = $validated['use_ad_discount'] ?? false;

        if ($useAdDiscount && !$voucher->supportsAdDiscount()) {
            return response()->json([
                'success' => false,
                'message' => 'This voucher does not support ad discount',
            ], 400);
        }

        $result = $this->paymentService->initiateVoucherPayment(
            $voucher,
            $validated['phone_number'],
            $organization,
            null,
            $useAdDiscount,
        );

        if (!$result['success']) {
            return response()->json($result, 400);
        }

        return response()->json($result);
    }

    /**
     * Check payment status
     */
    public function checkPaymentStatus(Request $request, string $slug, string $paymentId): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        $payment = Payment::where('id', $paymentId)
            ->where('organization_id', $organization->id)
            ->firstOrFail();

        $result = $this->paymentService->checkPaymentStatus($payment);

        return response()->json($result);
    }

    /**
     * Complete payment and activate voucher
     */
    public function completePayment(Request $request, string $slug, string $paymentId): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        $payment = Payment::where('id', $paymentId)
            ->where('organization_id', $organization->id)
            ->firstOrFail();

        $device = DeviceContext::fromRequest($request);

        $result = $this->paymentService->completePaymentAndActivateVoucher(
            $payment,
            $device->mac ?? $request->ip(),
            $device->ipAddress ?? $request->ip(),
            $device->userAgent ?? 'Unknown',
        );

        if (!$result['success']) {
            return response()->json($result, 400);
        }

        return response()->json($result);
    }
}
