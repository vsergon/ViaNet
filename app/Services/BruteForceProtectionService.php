<?php

namespace App\Services;

use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class BruteForceProtectionService
{
    protected RateLimiter $limiter;

    public function __construct(RateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    public function recordFailedAttempt(string $identifier, string $type = 'login'): void
    {
        $key = $this->getKey($identifier, $type);
        $attempts = $this->limiter->hit($key, 60 * 15); // 15 minutes decay

        $maxAttempts = $this->getMaxAttempts($type);

        if ($attempts >= $maxAttempts) {
            $this->lockAccount($identifier, $type);
            Log::warning('Account locked due to brute force', [
                'identifier' => $identifier,
                'type' => $type,
                'attempts' => $attempts,
            ]);
        }
    }

    public function clearAttempts(string $identifier, string $type = 'login'): void
    {
        $key = $this->getKey($identifier, $type);
        $this->limiter->clear($key);
    }

    public function isLocked(string $identifier, string $type = 'login'): bool
    {
        $key = $this->getLockKey($identifier, $type);
        return $this->limiter->tooManyAttempts($key, 1);
    }

    public function getRemainingAttempts(string $identifier, string $type = 'login'): int
    {
        $key = $this->getKey($identifier, $type);
        $maxAttempts = $this->getMaxAttempts($type);
        $attempts = $this->limiter->attempts($key);

        return max(0, $maxAttempts - $attempts);
    }

    public function getLockTimeRemaining(string $identifier, string $type = 'login'): int
    {
        $key = $this->getLockKey($identifier, $type);
        return $this->limiter->availableIn($key);
    }

    protected function lockAccount(string $identifier, string $type): void
    {
        $lockKey = $this->getLockKey($identifier, $type);
        $lockDuration = $this->getLockDuration($type);
        $this->limiter->hit($lockKey, $lockDuration);
    }

    protected function getKey(string $identifier, string $type): string
    {
        return sha1("{$type}:{$identifier}");
    }

    protected function getLockKey(string $identifier, string $type): string
    {
        return sha1("lock:{$type}:{$identifier}");
    }

    protected function getMaxAttempts(string $type): int
    {
        return match($type) {
            'login' => config('auth.max_login_attempts', 5),
            'password_reset' => config('auth.max_password_reset_attempts', 3),
            'voucher_redemption' => config('auth.max_voucher_attempts', 10),
            default => 5,
        };
    }

    protected function getLockDuration(string $type): int
    {
        return match($type) {
            'login' => 60 * 30, // 30 minutes
            'password_reset' => 60 * 60, // 1 hour
            'voucher_redemption' => 60 * 15, // 15 minutes
            default => 60 * 30,
        };
    }
}
