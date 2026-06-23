<?php

namespace App\Services;

use App\Models\WifiSession;
use App\Models\Router;
use App\Services\SmsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Session Monitor Service
 * 
 * This service provides real-time session management and monitoring capabilities.
 * Handles session lifecycle, timeout detection, and cleanup.
 * 
 * Features:
 * - Real-time session tracking
 * - Session timeout detection
 * - Automatic session cleanup
 * - Session statistics
 * - Router integration
 * - Notification on session events
 */
class SessionMonitorService
{
    protected SmsService $smsService;
    protected int $sessionTimeout;
    protected int $monitoringInterval;
    protected string $cachePrefix;

    public function __construct(SmsService $smsService)
    {
        $this->smsService = $smsService;
        $this->sessionTimeout = config('session.timeout', 3600); // Default 1 hour
        $this->monitoringInterval = config('session.monitoring_interval', 300); // Default 5 minutes
        $this->cachePrefix = 'session_monitor:';
    }

    /**
     * Get cache key
     */
    protected function cacheKey(string $key): string
    {
        return $this->cachePrefix . $key;
    }

    /**
     * Start monitoring a session
     */
    public function startSession(WifiSession $session): void
    {
        $session->update([
            'session_start' => now(),
            'session_end' => null,
        ]);

        // Cache session for fast access
        Cache::put(
            $this->cacheKey("session:{$session->id}"),
            $session,
            $this->sessionTimeout
        );

        // Add to active sessions list
        $this->addToActiveSessions($session);

        Log::info('Session started', [
            'session_id' => $session->id,
            'organization_id' => $session->organization_id,
            'member_id' => $session->member_id,
            'device_mac' => $session->device_mac,
        ]);
    }

    /**
     * End a session
     */
    public function endSession(WifiSession $session, ?string $reason = null): void
    {
        $session->update([
            'session_end' => now(),
        ]);

        // Remove from cache
        Cache::forget($this->cacheKey("session:{$session->id}"));
        $this->removeFromActiveSessions($session);

        Log::info('Session ended', [
            'session_id' => $session->id,
            'organization_id' => $session->organization_id,
            'reason' => $reason,
            'duration' => $session->session_start ? $session->session_start->diffInMinutes(now()) : 0,
        ]);
    }

    /**
     * Check and expire timed-out sessions
     */
    public function checkExpiredSessions(): array
    {
        $expiredSessions = WifiSession::whereNull('session_end')
            ->where('session_start', '<', now()->subSeconds($this->sessionTimeout))
            ->get();

        $results = [
            'total_checked' => WifiSession::whereNull('session_end')->count(),
            'expired_count' => $expiredSessions->count(),
            'expired_sessions' => [],
        ];

        foreach ($expiredSessions as $session) {
            $this->endSession($session, 'timeout');
            $results['expired_sessions'][] = [
                'id' => $session->id,
                'organization_id' => $session->organization_id,
                'member_id' => $session->member_id,
                'duration' => $session->session_start ? $session->session_start->diffInMinutes(now()) : 0,
            ];
        }

        if ($expiredSessions->count() > 0) {
            Log::info('Expired sessions cleaned up', $results);
        }

        return $results;
    }

    /**
     * Get active sessions for an organization
     */
    public function getActiveSessions(string $organizationId): array
    {
        $cacheKey = $this->cacheKey("active:{$organizationId}");

        return Cache::remember($cacheKey, 60, function () use ($organizationId) {
            $sessions = WifiSession::where('organization_id', $organizationId)
                ->whereNull('session_end')
                ->with('member')
                ->get();

            return [
                'count' => $sessions->count(),
                'sessions' => $sessions->map(fn($session) => [
                    'id' => $session->id,
                    'member_id' => $session->member_id,
                    'member_name' => $session->member?->name,
                    'member_phone' => $session->member?->phone,
                    'device_mac' => $session->device_mac,
                    'device_name' => $session->device_name,
                    'ip_address' => $session->ip_address,
                    'session_start' => $session->session_start,
                    'duration_minutes' => $session->session_start ? now()->diffInMinutes($session->session_start) : 0,
                    'time_remaining' => $this->sessionTimeout - ($session->session_start ? now()->diffInSeconds($session->session_start) : 0),
                ])->toArray(),
            ];
        });
    }

    /**
     * Get session statistics for an organization
     */
    public function getSessionStatistics(string $organizationId, ?string $period = null): array
    {
        $cacheKey = $this->cacheKey("stats:{$organizationId}:{$period}");

        return Cache::remember($cacheKey, 300, function () use ($organizationId, $period) {
            $query = WifiSession::where('organization_id', $organizationId);

            if ($period) {
                $query = $this->applyPeriodFilter($query, 'session_start', $period);
            }

            $sessions = $query->get();

            return [
                'total_sessions' => $sessions->count(),
                'active_sessions' => $sessions->whereNull('session_end')->count(),
                'completed_sessions' => $sessions->whereNotNull('session_end')->count(),
                'avg_session_duration' => $this->calculateAvgDuration($sessions),
                'total_session_time' => $this->calculateTotalDuration($sessions),
                'unique_users' => $sessions->whereNotNull('member_id')->distinct('member_id')->count(),
                'peak_concurrent' => $this->calculatePeakConcurrent($sessions),
            ];
        });
    }

    /**
     * Get session by ID (with cache)
     */
    public function getSession(string $sessionId): ?WifiSession
    {
        $cacheKey = $this->cacheKey("session:{$sessionId}");

        return Cache::remember($cacheKey, 300, function () use ($sessionId) {
            return WifiSession::find($sessionId);
        });
    }

    /**
     * Check if a session is active
     */
    public function isSessionActive(string $sessionId): bool
    {
        $session = $this->getSession($sessionId);
        
        if (!$session) {
            return false;
        }

        if ($session->session_end) {
            return false;
        }

        // Check if session has timed out
        if ($session->session_start && $session->session_start->lt(now()->subSeconds($this->sessionTimeout))) {
            $this->endSession($session, 'timeout');
            return false;
        }

        return true;
    }

    /**
     * Get session time remaining
     */
    public function getSessionTimeRemaining(string $sessionId): int
    {
        $session = $this->getSession($sessionId);
        
        if (!$session || !$session->session_start || $session->session_end) {
            return 0;
        }

        $elapsed = now()->diffInSeconds($session->session_start);
        $remaining = $this->sessionTimeout - $elapsed;

        return max(0, $remaining);
    }

    /**
     * Extend session time
     */
    public function extendSession(string $sessionId, int $additionalSeconds): bool
    {
        $session = $this->getSession($sessionId);
        
        if (!$session || $session->session_end) {
            return false;
        }

        // This would typically involve updating the session start time
        // or implementing a separate session duration field
        // For now, we'll just log the extension request
        Log::info('Session extension requested', [
            'session_id' => $sessionId,
            'additional_seconds' => $additionalSeconds,
        ]);

        return true;
    }

    /**
     * Send session expiry warning
     */
    public function sendExpiryWarning(string $sessionId): bool
    {
        $session = $this->getSession($sessionId);
        
        if (!$session || !$session->member || !$session->member->phone) {
            return false;
        }

        $timeRemaining = $this->getSessionTimeRemaining($sessionId);
        $minutesRemaining = ceil($timeRemaining / 60);

        $this->smsService->sendSessionExpiry($session->member->phone, $minutesRemaining);

        Log::info('Session expiry warning sent', [
            'session_id' => $sessionId,
            'member_id' => $session->member_id,
            'minutes_remaining' => $minutesRemaining,
        ]);

        return true;
    }

    /**
     * Monitor all sessions (scheduled task)
     */
    public function monitorAllSessions(): array
    {
        $results = [
            'timestamp' => now()->toIso8601String(),
            'expired_sessions' => $this->checkExpiredSessions(),
            'active_sessions_by_org' => [],
            'warnings_sent' => 0,
        ];

        // Get all organizations with active sessions
        $organizations = DB::table('wifi_sessions')
            ->whereNull('session_end')
            ->distinct()
            ->pluck('organization_id');

        foreach ($organizations as $orgId) {
            $activeSessions = $this->getActiveSessions($orgId);
            $results['active_sessions_by_org'][$orgId] = $activeSessions['count'];

            // Check for sessions nearing expiry (less than 10 minutes)
            foreach ($activeSessions['sessions'] as $sessionData) {
                if ($sessionData['time_remaining'] > 0 && $sessionData['time_remaining'] <= 600) {
                    if ($this->sendExpiryWarning($sessionData['id'])) {
                        $results['warnings_sent']++;
                    }
                }
            }
        }

        Log::info('Session monitoring completed', $results);

        return $results;
    }

    /**
     * Add session to active sessions cache
     */
    protected function addToActiveSessions(WifiSession $session): void
    {
        $key = $this->cacheKey("active_set:{$session->organization_id}");
        $activeSet = Cache::get($key, []);
        
        if (!in_array($session->id, $activeSet)) {
            $activeSet[] = $session->id;
            Cache::put($key, $activeSet, 3600);
        }
    }

    /**
     * Remove session from active sessions cache
     */
    protected function removeFromActiveSessions(WifiSession $session): void
    {
        $key = $this->cacheKey("active_set:{$session->organization_id}");
        $activeSet = Cache::get($key, []);
        
        $activeSet = array_filter($activeSet, fn($id) => $id !== $session->id);
        Cache::put($key, array_values($activeSet), 3600);
    }

    /**
     * Calculate average session duration
     */
    protected function calculateAvgDuration($sessions): float
    {
        $durations = $sessions
            ->whereNotNull('session_start')
            ->whereNotNull('session_end')
            ->map(fn($session) => $session->session_start->diffInMinutes($session->session_end));

        return $durations->isNotEmpty() ? round($durations->avg(), 2) : 0;
    }

    /**
     * Calculate total session duration
     */
    protected function calculateTotalDuration($sessions): int
    {
        return $sessions
            ->whereNotNull('session_start')
            ->whereNotNull('session_end')
            ->sum(fn($session) => $session->session_start->diffInMinutes($session->session_end));
    }

    /**
     * Calculate peak concurrent sessions
     */
    protected function calculatePeakConcurrent($sessions): int
    {
        // Simplified peak calculation - count active sessions at any point
        // For accurate peak, would need to analyze session intervals
        return $sessions->whereNull('session_end')->count();
    }

    /**
     * Apply period filter to query
     */
    protected function applyPeriodFilter($query, string $dateField, string $period): mixed
    {
        $now = now();

        return match ($period) {
            'today' => $query->where($dateField, '>=', $now->copy()->startOfDay()),
            'yesterday' => $query->whereBetween($dateField, [
                $now->copy()->subDay()->startOfDay(),
                $now->copy()->subDay()->endOfDay(),
            ]),
            'this_week' => $query->where($dateField, '>=', $now->copy()->startOfWeek()),
            'last_week' => $query->whereBetween($dateField, [
                $now->copy()->subWeek()->startOfWeek(),
                $now->copy()->subWeek()->endOfWeek(),
            ]),
            'this_month' => $query->where($dateField, '>=', $now->copy()->startOfMonth()),
            'last_month' => $query->whereBetween($dateField, [
                $now->copy()->subMonth()->startOfMonth(),
                $now->copy()->subMonth()->endOfMonth(),
            ]),
            'this_year' => $query->where($dateField, '>=', $now->copy()->startOfYear()),
            'last_7_days' => $query->where($dateField, '>=', $now->copy()->subDays(7)),
            'last_30_days' => $query->where($dateField, '>=', $now->copy()->subDays(30)),
            'last_90_days' => $query->where($dateField, '>=', $now->copy()->subDays(90)),
            default => $query,
        };
    }

    /**
     * Clear session monitor cache
     */
    public function clearCache(?string $organizationId = null): void
    {
        if ($organizationId) {
            Cache::forget($this->cacheKey("active:{$organizationId}"));
            Cache::forget($this->cacheKey("active_set:{$organizationId}"));
            Cache::forgetMatching($this->cacheKey("stats:{$organizationId}:*"));
        } else {
            Cache::forgetMatching($this->cachePrefix . '*');
        }

        Log::info('Session monitor cache cleared', [
            'organization_id' => $organizationId,
        ]);
    }

    /**
     * Get monitoring configuration
     */
    public function getConfiguration(): array
    {
        return [
            'session_timeout' => $this->sessionTimeout,
            'monitoring_interval' => $this->monitoringInterval,
            'cache_prefix' => $this->cachePrefix,
        ];
    }
}
