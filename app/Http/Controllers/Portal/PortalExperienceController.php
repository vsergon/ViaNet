<?php

namespace App\Http\Controllers\Portal;

use App\Data\DeviceContext;
use App\Domains\Portal\PortalBlockRenderer;
use App\Domains\Portal\PortalService;
use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\MemberLoginRequest;
use App\Http\Requests\Portal\VoucherLoginRequest;
use App\Jobs\DisconnectMikrotikUser;
use App\Models\Organization;
use App\Models\WifiSession;
use App\Services\AccessPolicyService;
use App\Services\AdvertisementService;
use App\Services\MikrotikService;
use App\Services\PortalAuthenticationService;
use App\Services\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PortalExperienceController extends Controller
{
    public function __construct(
        protected PortalService $portalService,
        protected PortalBlockRenderer $blockRenderer,
        protected PortalAuthenticationService $authService,
        protected AccessPolicyService $policyService,
        protected VoucherService $voucherService,
        protected AdvertisementService $advertisementService,
        protected MikrotikService $mikrotikService,
    ) {}

    public function show(Request $request, string $slug): View
    {
        $organization = $this->resolveOrganization($slug);
        $branding = $this->portalService->brandingFor($organization);
        $policy = $this->policyService->policyFor($organization);
        $page = $this->portalService->getHomePage($organization);
        $blocks = $this->blockRenderer->resolveBlocks($page?->content, $organization);
        $notices = $this->portalService->getPublishedNotices($organization);
        $session = $this->currentWifiSession($slug);

        return view('portal.experience.home', [
            'organization' => $organization,
            'branding' => $branding,
            'policy' => $policy,
            'blocks' => $blocks,
            'notices' => $notices,
            'session' => $session,
            'sessionStatus' => $session ? $this->authService->resolveSessionStatus($session) : null,
        ]);
    }

    public function startGuest(Request $request, string $slug): RedirectResponse
    {
        $organization = $this->resolveOrganization($slug);
        $device = DeviceContext::fromRequest($request);
        $result = $this->authService->authenticateGuest($organization, $device);

        if (! $result->success) {
            return back()->withErrors([
                'access' => $this->humanizeFailure($result->failureReason),
            ]);
        }

        $this->rememberSession($slug, $result->session);

        return $this->redirectForStatus($slug, $result->nextStatus, $result->session);
    }

    public function showTerms(Request $request, string $slug): View|RedirectResponse
    {
        $organization = $this->resolveOrganization($slug);
        $session = $this->requireSession($slug);

        if (! $session) {
            return redirect()->route('portal.experience.show', $slug);
        }

        $status = $this->authService->resolveSessionStatus($session);

        if ($status === SessionStatus::InternetGranted) {
            return redirect()->route('portal.experience.success', $slug);
        }

        if ($status !== SessionStatus::TermsPending) {
            return $this->redirectForStatus($slug, $status, $session);
        }

        $page = $this->portalService->getPageForStep($organization, 'terms');
        $branding = $this->portalService->brandingFor($organization);

        return view('portal.experience.terms', [
            'organization' => $organization,
            'branding' => $branding,
            'session' => $session,
            'page' => $page,
            'termsBody' => $page?->content['body'] ?? $this->defaultTermsBody($organization),
        ]);
    }

    public function acceptTerms(Request $request, string $slug): RedirectResponse
    {
        $organization = $this->resolveOrganization($slug);
        $session = $this->requireSession($slug);

        if (! $session) {
            return redirect()->route('portal.experience.show', $slug);
        }

        $device = DeviceContext::fromRequest($request);
        $result = $this->authService->acceptTerms($session, $device);

        return $this->redirectForStatus($slug, $result->nextStatus, $session->fresh());
    }

    public function showAdvertisement(Request $request, string $slug): View|RedirectResponse
    {
        $organization = $this->resolveOrganization($slug);
        $session = $this->requireSession($slug);

        if (! $session) {
            return redirect()->route('portal.experience.show', $slug);
        }

        $status = $this->authService->resolveSessionStatus($session);

        if ($status === SessionStatus::InternetGranted) {
            return redirect()->route('portal.experience.success', $slug);
        }

        if ($status !== SessionStatus::AdViewing) {
            return $this->redirectForStatus($slug, $status, $session);
        }

        $advertisement = $this->advertisementService->selectForSession($session);

        if (! $advertisement) {
            return redirect()
                ->route('portal.experience.connect', $slug)
                ->with('status', 'No advertisement available. Proceeding to connect.');
        }

        $impression = $this->advertisementService->recordImpression($session, $advertisement);
        $this->advertisementService->recordStarted($session, $advertisement);

        return view('portal.experience.advertisement', [
            'organization' => $organization,
            'branding' => $this->portalService->brandingFor($organization),
            'session' => $session,
            'advertisement' => $advertisement,
            'impressionId' => $impression->id,
            'minimumWatchSeconds' => (int) ceil($advertisement->duration_seconds * AdvertisementService::MINIMUM_WATCH_FRACTION),
        ]);
    }

    public function completeAdvertisement(Request $request, string $slug): RedirectResponse
    {
        $organization = $this->resolveOrganization($slug);
        $session = $this->requireSession($slug);

        if (! $session) {
            return redirect()->route('portal.experience.show', $slug);
        }

        $validated = $request->validate([
            'impression_id' => ['required', 'uuid'],
            'seconds_watched' => ['required', 'integer', 'min:0'],
        ]);

        $result = $this->advertisementService->completeAdvertisement(
            $session,
            $validated['impression_id'],
            (int) $validated['seconds_watched'],
        );

        if (! $result->valid) {
            return back()->withErrors([
                'advertisement' => $result->rejectionReason ?? 'Please watch the full advertisement.',
            ]);
        }

        return redirect()->route('portal.experience.connect', $slug);
    }

    public function memberLogin(MemberLoginRequest $request, string $slug): RedirectResponse
    {
        $organization = $this->resolveOrganization($slug);
        $device = DeviceContext::fromRequest($request);

        $result = $this->authService->authenticateMember(
            $organization,
            $request->validated('member_number'),
            $request->validated('password'),
            $device,
        );

        if (! $result->success) {
            return back()->withErrors([
                'credentials' => $this->humanizeFailure($result->failureReason),
            ])->withInput($request->except('password'));
        }

        $this->rememberSession($slug, $result->session);

        return $this->redirectForStatus($slug, $result->nextStatus, $result->session);
    }

    public function voucherLogin(VoucherLoginRequest $request, string $slug): RedirectResponse
    {
        $organization = $this->resolveOrganization($slug);
        $device = DeviceContext::fromRequest($request);

        $validation = $this->voucherService->validateVoucher(
            $request->validated('voucher'),
            $organization,
        );

        if (! $validation['valid']) {
            return back()->withErrors([
                'voucher' => $this->voucherFailureMessage($validation['reason'] ?? 'invalid'),
            ]);
        }

        $result = $this->voucherService->redeemVoucher(
            $request->validated('voucher'),
            $organization,
            $device->mac ?? '00:00:00:00:00:00',
            $device->ipAddress ?? $request->ip(),
            $device->deviceName,
        );

        if (! ($result['success'] ?? false)) {
            return back()->withErrors([
                'voucher' => $result['message'] ?? 'Unable to redeem voucher.',
            ]);
        }

        $session = $result['session'] ?? null;

        if ($session instanceof WifiSession) {
            $this->rememberSession($slug, $session);

            return redirect()->route('portal.experience.success', $slug);
        }

        return back()->withErrors(['voucher' => 'Unable to start session from voucher.']);
    }

    public function connect(Request $request, string $slug): RedirectResponse
    {
        $organization = $this->resolveOrganization($slug);
        $session = $this->requireSession($slug);

        if (! $session) {
            return redirect()->route('portal.experience.show', $slug);
        }

        $status = $this->authService->resolveSessionStatus($session);

        if ($status !== SessionStatus::InternetGranted) {
            return $this->redirectForStatus($slug, $status, $session);
        }

        $device = DeviceContext::fromRequest($request);
        $authorized = $this->authorizeOnRouter($session, $organization, $device);

        if (! $authorized) {
            return back()->withErrors([
                'connect' => 'Unable to authorize internet access right now. Please try again.',
            ]);
        }

        return redirect()
            ->route('portal.experience.success', $slug)
            ->with('status', 'You are now connected to the internet.');
    }

    public function success(Request $request, string $slug): View|RedirectResponse
    {
        $organization = $this->resolveOrganization($slug);
        $session = $this->requireSession($slug);

        if (! $session) {
            return redirect()->route('portal.experience.show', $slug);
        }

        $status = $this->authService->resolveSessionStatus($session);

        if ($status !== SessionStatus::InternetGranted) {
            return $this->redirectForStatus($slug, $status, $session);
        }

        $page = $this->portalService->getPageForStep($organization, 'success');

        return view('portal.experience.success', [
            'organization' => $organization,
            'branding' => $this->portalService->brandingFor($organization),
            'session' => $session,
            'page' => $page,
        ]);
    }

    public function sessionDashboard(Request $request, string $slug): View|RedirectResponse
    {
        $organization = $this->resolveOrganization($slug);
        $session = $this->requireSession($slug);

        if (! $session) {
            return redirect()->route('portal.experience.show', $slug);
        }

        return view('portal.experience.dashboard', [
            'organization' => $organization,
            'branding' => $this->portalService->brandingFor($organization),
            'session' => $session,
            'sessionStatus' => $this->authService->resolveSessionStatus($session),
        ]);
    }

    public function logout(Request $request, string $slug): RedirectResponse
    {
        $this->resolveOrganization($slug);
        $session = $this->requireSession($slug);

        if ($session) {
            $device = DeviceContext::fromRequest($request);
            $this->authService->logout($session, $device);
            DisconnectMikrotikUser::dispatch($session->getKey());
            $session->update(['session_end' => now()]);
        }

        $this->forgetSession($slug);

        return redirect()
            ->route('portal.experience.show', $slug)
            ->with('status', 'You have been disconnected.');
    }

    protected function resolveOrganization(string $slug): Organization
    {
        $organization = Organization::query()
            ->where('slug', $slug)
            ->where('status', 'active')
            ->with('organizationSetting')
            ->firstOrFail();

        app()->instance('current_organization', $organization);

        return $organization;
    }

    protected function currentWifiSession(string $slug): ?WifiSession
    {
        $sessionId = session("portal_wifi_session.{$slug}");

        if (! $sessionId) {
            return null;
        }

        return WifiSession::query()->find($sessionId);
    }

    protected function requireSession(string $slug): ?WifiSession
    {
        return $this->currentWifiSession($slug);
    }

    protected function rememberSession(string $slug, WifiSession $session): void
    {
        session(["portal_wifi_session.{$slug}" => $session->getKey()]);
    }

    protected function forgetSession(string $slug): void
    {
        session()->forget("portal_wifi_session.{$slug}");
    }

    protected function redirectForStatus(string $slug, SessionStatus $status, WifiSession $session): RedirectResponse
    {
        return match ($status) {
            SessionStatus::TermsPending => redirect()->route('portal.experience.terms', $slug),
            SessionStatus::AdViewing => redirect()->route('portal.experience.ad', $slug),
            SessionStatus::InternetGranted => redirect()->route('portal.experience.connect', $slug),
            SessionStatus::Expired => redirect()
                ->route('portal.experience.show', $slug)
                ->withErrors(['access' => 'Your session has expired. Please connect again.']),
            default => redirect()->route('portal.experience.show', $slug),
        };
    }

    protected function authorizeOnRouter(WifiSession $session, Organization $organization, DeviceContext $device): bool
    {
        if ($session->member) {
            return $this->mikrotikService->authorizeUser(
                $session->member,
                $device->mac ?? $session->device_mac,
                $device->ipAddress ?? $session->ip_address,
            );
        }

        $username = 'guest_'.$session->id;
        $password = Str::random(16);

        return $this->mikrotikService->createHotspotUser(
            $username,
            $password,
            $organization->organizationSetting?->session_duration_minutes ?? 60,
        );
    }

    protected function humanizeFailure(?string $reason): string
    {
        return match ($reason) {
            'guest_access_not_allowed' => 'Guest access is not available for this network.',
            'member_login_not_allowed' => 'Member login is not enabled for this portal.',
            'invalid_credentials' => 'The member number or password is incorrect.',
            default => 'Unable to continue. Please contact support.',
        };
    }

    protected function voucherFailureMessage(string $reason): string
    {
        return match ($reason) {
            'expired' => 'This voucher has expired.',
            'already_used' => 'This voucher has already been used.',
            'revoked' => 'This voucher is no longer valid.',
            default => 'Invalid voucher code.',
        };
    }

    protected function defaultTermsBody(Organization $organization): string
    {
        return '<p>By connecting to '.$organization->name.' WiFi, you agree to use the network responsibly and comply with applicable laws.</p>';
    }

    public function showPaymentLanding(Request $request, string $slug): View
    {
        $organization = $this->resolveOrganization($slug);
        $settings = $organization->organizationSetting;

        return view('portal.payment-landing', [
            'organization' => $organization,
            'settings' => $settings,
        ]);
    }
}
