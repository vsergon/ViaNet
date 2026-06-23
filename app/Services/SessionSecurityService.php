<?php

namespace App\Services;

use App\Models\User;
use App\Models\WifiSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SessionSecurityService
{
    public function __construct(
        protected BruteForceProtectionService $bruteForceService,
    ) {}

    /**
     * Check if a session has exceeded the timeout period
     */
    public function isSessionExpired(string $sessionId): bool
    {
        $timeout = config('session.lifetime', 120); // minutes
        $key = "session:{$sessionId}:last_activity";
        
        $lastActivity = Cache::get($key);
        
        if (! $lastActivity) {
            return true;
        }

        return now()->diffInMinutes($lastActivity) > $timeout;
    }

    /**
     * Update session last activity timestamp
     */
    public function updateSessionActivity(string $sessionId): void
    {
        $key = "session:{$sessionId}:last_activity";
        Cache::put($key, now(), config('session.lifetime', 120) * 60);
    }

    /**
     * Check if user has exceeded concurrent session limit
     */
    public function hasExceededConcurrentSessions(User $user): bool
    {
        $maxSessions = config('auth.max_concurrent_sessions', 5);
        
        $activeSessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('last_activity', '>', now()->subMinutes(config('session.lifetime', 120)))
            ->count();

        return $activeSessions >= $maxSessions;
    }

    /**
     * Revoke all sessions for a user except the current one
     */
    public function revokeAllSessions(User $user, ?string $exceptSessionId = null): int
    {
        $query = DB::table('sessions')->where('user_id', $user->id);

        if ($exceptSessionId) {
            $query->where('id', '!=', $exceptSessionId);
        }

        return $query->delete();
    }

    /**
     * Revoke a specific session
     */
    public function revokeSession(string $sessionId): bool
    {
        return DB::table('sessions')->where('id', $sessionId)->delete() > 0;
    }

    /**
     * Validate session IP address
     */
    public function validateSessionIp(string $sessionId, string $currentIp): bool
    {
        $key = "session:{$sessionId}:ip";
        $storedIp = Cache::get($key);

        if (! $storedIp) {
            // First time, store the IP
            Cache::put($key, $currentIp, config('session.lifetime', 120) * 60);
            return true;
        }

        // Check if IP validation is enabled
        if (! config('session.validate_ip', false)) {
            return true;
        }

        return $storedIp === $currentIp;
    }

    /**
     * Validate session user agent
     */
    public function validateSessionUserAgent(string $sessionId, string $currentUserAgent): bool
    {
        $key = "session:{$sessionId}:user_agent";
        $storedUserAgent = Cache::get($key);

        if (! $storedUserAgent) {
            // First time, store the user agent
            Cache::put($key, $currentUserAgent, config('session.lifetime', 120) * 60);
            return true;
        }

        // Check if user agent validation is enabled
        if (! config('session.validate_user_agent', false)) {
            return true;
        }

        return $storedUserAgent === $currentUserAgent;
    }

    /**
     * Validate session device fingerprint
     */
    public function validateSessionFingerprint(string $sessionId, string $currentFingerprint): bool
    {
        $key = "session:{$sessionId}:fingerprint";
        $storedFingerprint = Cache::get($key);

        if (! $storedFingerprint) {
            // First time, store the fingerprint
            Cache::put($key, $currentFingerprint, config('session.lifetime', 120) * 60);
            return true;
        }

        // Check if fingerprint validation is enabled
        if (! config('session.validate_fingerprint', false)) {
            return true;
        }

        return $storedFingerprint === $currentFingerprint;
    }

    /**
     * Store session security context
     */
    public function storeSessionContext(string $sessionId, string $ip, string $userAgent, ?string $fingerprint = null): void
    {
        $ttl = config('session.lifetime', 120) * 60;

        Cache::put("session:{$sessionId}:ip", $ip, $ttl);
        Cache::put("session:{$sessionId}:user_agent", $userAgent, $ttl);
        Cache::put("session:{$sessionId}:last_activity", now(), $ttl);

        if ($fingerprint) {
            Cache::put("session:{$sessionId}:fingerprint", $fingerprint, $ttl);
        }
    }

    /**
     * Clear session security context
     */
    public function clearSessionContext(string $sessionId): void
    {
        Cache::forget("session:{$sessionId}:ip");
        Cache::forget("session:{$sessionId}:user_agent");
        Cache::forget("session:{$sessionId}:fingerprint");
        Cache::forget("session:{$sessionId}:last_activity");
    }

    /**
     * Get active session count for a user
     */
    public function getActiveSessionCount(User $user): int
    {
        return DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('last_activity', '>', now()->subMinutes(config('session.lifetime', 120)))
            ->count();
    }

    /**
     * Get all active sessions for a user
     */
    public function getActiveSessions(User $user): array
    {
        return DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('last_activity', '>', now()->subMinutes(config('session.lifetime', 120)))
            ->get()
            ->map(function ($session) {
                return [
                    'id' => $session->id,
                    'ip_address' => Cache::get("session:{$session->id}:ip"),
                    'user_agent' => Cache::get("session:{$session->id}:user_agent"),
                    'last_activity' => $session->last_activity,
                ];
            })
            ->toArray();
    }

    /**
     * Validate complete session security
     */
    public function validateSessionSecurity(string $sessionId, string $ip, string $userAgent, ?string $fingerprint = null): array
    {
        $errors = [];

        if ($this->isSessionExpired($sessionId)) {
            $errors[] = 'session_expired';
        }

        if (! $this->validateSessionIp($sessionId, $ip)) {
            $errors[] = 'ip_mismatch';
        }

        if (! $this->validateSessionUserAgent($sessionId, $userAgent)) {
            $errors[] = 'user_agent_mismatch';
        }

        if ($fingerprint && ! $this->validateSessionFingerprint($sessionId, $fingerprint)) {
            $errors[] = 'fingerprint_mismatch';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }
}
