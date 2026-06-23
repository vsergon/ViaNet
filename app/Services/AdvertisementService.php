<?php

namespace App\Services;

use App\Data\AdCompletionResult;
use App\Data\DeviceContext;
use App\Enums\AuthenticationEvent;
use App\Models\AdClick;
use App\Models\AdImpression;
use App\Models\Advertisement;
use App\Models\WifiSession;

/**
 * Manages the advertisement flow within a captive portal session.
 *
 * Responsibilities:
 * - Selecting the appropriate advertisement for a session
 * - Recording ad impressions (views) and clicks
 * - Validating that an advertisement was watched long enough before
 *   internet access may be granted
 *
 * This service does NOT decide whether an ad is required — that comes from
 * AccessPolicyService. This service is called only when the portal has already
 * determined that an ad should be shown.
 */
class AdvertisementService
{
    /**
     * Minimum fraction of the ad duration that must be watched for a completion
     * to be considered valid. Defaults to 80 % if not overridden.
     */
    public const MINIMUM_WATCH_FRACTION = 0.8;

    public function __construct(
        private readonly PortalActivityLogger $logger,
    ) {}

    /**
     * Select the active advertisement for the given session's organization.
     *
     * Selects a random active advertisement belonging to the organization.
     * Future iterations may implement campaign-aware selection, frequency
     * capping, or daypart scheduling here.
     */
    public function selectForSession(WifiSession $session): ?Advertisement
    {
        return Advertisement::withoutGlobalScopes()
            ->where('organization_id', $session->organization_id)
            ->where('status', 'active')
            ->inRandomOrder()
            ->first();
    }

    /**
     * Record that an advertisement was served (displayed) to a session.
     */
    public function recordImpression(WifiSession $session, Advertisement $advertisement): AdImpression
    {
        $impression = AdImpression::withoutGlobalScopes()->create([
            'organization_id'  => $session->organization_id,
            'advertisement_id' => $advertisement->getKey(),
            'wifi_session_id'  => $session->getKey(),
            'viewed_at'        => now(),
        ]);

        $this->logger->log(
            organizationId: $session->organization_id,
            event:          AuthenticationEvent::AdServed,
            session:        $session,
            metadata:       [
                'advertisement_id' => $advertisement->getKey(),
                'title'            => $advertisement->title,
            ],
        );

        return $impression;
    }

    /**
     * Record that the user clicked on an advertisement.
     */
    public function recordClick(WifiSession $session, Advertisement $advertisement, ?DeviceContext $device = null): AdClick
    {
        $click = AdClick::withoutGlobalScopes()->create([
            'organization_id'  => $session->organization_id,
            'advertisement_id' => $advertisement->getKey(),
            'wifi_session_id'  => $session->getKey(),
            'clicked_at'       => now(),
        ]);

        $this->logger->log(
            organizationId: $session->organization_id,
            event:          AuthenticationEvent::AdClicked,
            session:        $session,
            device:         $device,
            metadata:       ['advertisement_id' => $advertisement->getKey()],
        );

        return $click;
    }

    /**
     * Mark the start of advertisement playback.
     */
    public function recordStarted(WifiSession $session, Advertisement $advertisement): void
    {
        $this->logger->log(
            organizationId: $session->organization_id,
            event:          AuthenticationEvent::AdStarted,
            session:        $session,
            metadata:       ['advertisement_id' => $advertisement->getKey()],
        );
    }

    /**
     * Validate an advertisement completion claim and, if valid, grant internet
     * access to the session.
     *
     * Validation rules:
     * 1. The impression must belong to this session and organization.
     * 2. The advertisement must be active.
     * 3. The reported watch time (seconds watched) must meet the minimum fraction
     *    of the advertisement's configured duration.
     *
     * @param  WifiSession  $session        The portal session claiming completion
     * @param  string       $impressionId   The AdImpression UUID recorded when the ad was served
     * @param  int|null     $secondsWatched Client-reported playback duration in seconds
     */
    public function completeAdvertisement(
        WifiSession $session,
        string $impressionId,
        ?int $secondsWatched = null,
    ): AdCompletionResult {
        // Load the impression, scoped to this session and organization
        $impression = AdImpression::withoutGlobalScopes()
            ->where('id', $impressionId)
            ->where('wifi_session_id', $session->getKey())
            ->where('organization_id', $session->organization_id)
            ->with('advertisement')
            ->first();

        if (! $impression) {
            $this->logger->log(
                organizationId: $session->organization_id,
                event:          AuthenticationEvent::AdCompletionRejected,
                session:        $session,
                metadata:       ['reason' => 'impression_not_found', 'impression_id' => $impressionId],
            );

            return AdCompletionResult::rejected($session, 'impression_not_found');
        }

        $advertisement = $impression->advertisement;

        if (! $advertisement || $advertisement->status !== 'active') {
            $this->logger->log(
                organizationId: $session->organization_id,
                event:          AuthenticationEvent::AdCompletionRejected,
                session:        $session,
                metadata:       ['reason' => 'advertisement_inactive', 'impression_id' => $impressionId],
            );

            return AdCompletionResult::rejected($session, 'advertisement_inactive');
        }

        // Validate watch time against the advertisement's required duration
        if ($advertisement->duration_seconds && $secondsWatched !== null) {
            $requiredSeconds = (int) ceil($advertisement->duration_seconds * self::MINIMUM_WATCH_FRACTION);

            if ($secondsWatched < $requiredSeconds) {
                $this->logger->log(
                    organizationId: $session->organization_id,
                    event:          AuthenticationEvent::AdCompletionRejected,
                    session:        $session,
                    metadata:       [
                        'reason'           => 'insufficient_watch_time',
                        'seconds_watched'  => $secondsWatched,
                        'seconds_required' => $requiredSeconds,
                        'impression_id'    => $impressionId,
                    ],
                );

                return AdCompletionResult::rejected($session, 'insufficient_watch_time');
            }
        }

        // Completion accepted — log the event and grant internet access
        $this->logger->log(
            organizationId: $session->organization_id,
            event:          AuthenticationEvent::AdCompleted,
            session:        $session,
            metadata:       [
                'advertisement_id' => $advertisement->getKey(),
                'seconds_watched'  => $secondsWatched,
                'impression_id'    => $impressionId,
            ],
        );

        $this->logger->log(
            organizationId: $session->organization_id,
            event:          AuthenticationEvent::InternetGranted,
            session:        $session,
            metadata:       ['granted_via' => 'ad_completion'],
        );

        return AdCompletionResult::accepted($session, $impression);
    }
}
