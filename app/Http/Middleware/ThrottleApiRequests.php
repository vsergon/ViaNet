<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ThrottleApiRequests
{
    protected RateLimiter $limiter;

    public function __construct(RateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    public function handle(Request $request, Closure $next, int $maxAttempts = 100, int $decayMinutes = 1): Response
    {
        $key = $this->resolveRequestSignature($request);

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            return $this->buildResponse($key, $maxAttempts);
        }

        $this->limiter->hit($key, $decayMinutes * 60);

        $response = $next($request);

        return $response->withHeaders([
            'X-RateLimit-Limit' => $maxAttempts,
            'X-RateLimit-Remaining' => $maxAttempts - $this->limiter->attempts($key),
            'X-RateLimit-Reset' => $this->limiter->availableIn($key),
        ]);
    }

    protected function resolveRequestSignature(Request $request): string
    {
        // Use API token if available, otherwise use IP
        if ($request->bearerToken()) {
            return sha1('api:' . $request->bearerToken());
        }

        return sha1('api:' . $request->ip());
    }

    protected function buildResponse(string $key, int $maxAttempts): Response
    {
        $seconds = $this->limiter->availableIn($key);

        return response()->json([
            'success' => false,
            'message' => 'API rate limit exceeded. Please try again later.',
            'retry_after' => $seconds,
        ], 429);
    }
}
