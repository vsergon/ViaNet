<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Lang;

class ThrottleLoginAttempts
{
    protected RateLimiter $limiter;

    public function __construct(RateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    public function handle(Request $request, Closure $next, int $maxAttempts = 5, int $decayMinutes = 15): Response
    {
        $key = $this->resolveRequestSignature($request);

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            return $this->buildResponse($key, $maxAttempts);
        }

        $this->limiter->hit($key, $decayMinutes * 60);

        $response = $next($request);

        // If authentication failed, increment the counter
        if ($response->status() === 401 || $response->status() === 422) {
            $this->limiter->hit($key, $decayMinutes * 60);
        }

        return $response;
    }

    protected function resolveRequestSignature(Request $request): string
    {
        return sha1(
            $request->ip() . '|login|' . ($request->input('member_number') ?? $request->input('email') ?? $request->input('username'))
        );
    }

    protected function buildResponse(string $key, int $maxAttempts): Response
    {
        $seconds = $this->limiter->availableIn($key);

        return response()->json([
            'success' => false,
            'message' => 'Too many login attempts. Please try again in ' . $seconds . ' seconds.',
            'retry_after' => $seconds,
        ], 429);
    }
}
