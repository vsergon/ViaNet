<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationIsSet
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user) {
            return $next($request);
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        if (! $user->organization_id) {
            abort(403, 'Your account is not assigned to an organization. Please contact support.');
        }

        if ($user->organization->status !== 'active') {
            abort(403, 'Your organization is currently suspended. Please contact support.');
        }

        return $next($request);
    }
}
