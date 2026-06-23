<?php

namespace App\Services;

use App\Data\DeviceContext;
use App\Enums\AuthenticationEvent;
use App\Models\Member;
use App\Models\PortalActivityLog;
use App\Models\WifiSession;

/**
 * Single-responsibility service for writing portal_activity_logs records.
 *
 * All portal authentication events, ad events, and session lifecycle events
 * are written through this service. Using AuthenticationEvent enum values
 * throughout ensures event_type consistency across the entire system.
 */
class PortalActivityLogger
{
    /**
     * Write a portal activity log entry.
     *
     * @param  array<string, mixed>  $metadata  Any supplemental data to store as JSONB.
     */
    public function log(
        string $organizationId,
        AuthenticationEvent $event,
        ?WifiSession $session = null,
        ?Member $member = null,
        ?DeviceContext $device = null,
        array $metadata = [],
    ): PortalActivityLog {
        return PortalActivityLog::withoutGlobalScopes()->create([
            'organization_id' => $organizationId,
            'wifi_session_id' => $session?->getKey(),
            'member_id'       => $member?->getKey() ?? $session?->member_id,
            'event_type'      => $event->value,
            'metadata'        => filled($metadata) ? $metadata : null,
            'ip_address'      => $device?->ipAddress ?? $session?->ip_address ?? request()?->ip(),
        ]);
    }

    /**
     * Write a failure event with a reason stored in metadata.
     */
    public function logFailure(
        string $organizationId,
        AuthenticationEvent $event,
        string $reason,
        ?DeviceContext $device = null,
        array $extraMetadata = [],
    ): PortalActivityLog {
        return $this->log(
            organizationId: $organizationId,
            event:          $event,
            device:         $device,
            metadata:       array_merge(['reason' => $reason], $extraMetadata),
        );
    }

    /**
     * Write a session-lifecycle event (session created, resumed, expired).
     */
    public function logSessionEvent(
        WifiSession $session,
        AuthenticationEvent $event,
        array $metadata = [],
    ): PortalActivityLog {
        return $this->log(
            organizationId: $session->organization_id,
            event:          $event,
            session:        $session,
            metadata:       $metadata,
        );
    }
}
