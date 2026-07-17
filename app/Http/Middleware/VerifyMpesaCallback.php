<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyMpesaCallback
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid MPESA callback content type.',
            ], 400);
        }

        $payload = $request->json()->all();

        if (! isset($payload['Body']['stkCallback']) || ! is_array($payload['Body']['stkCallback'])) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid MPESA callback payload.',
            ], 400);
        }

        // Enable in production after configuring services.mpesa.whitelisted_ips.
        // $allowedIps = config('services.mpesa.whitelisted_ips', []);
        // if ($allowedIps !== [] && ! in_array($request->ip(), $allowedIps, true)) {
        //     return response()->json(['success' => false, 'message' => 'Unauthorized MPESA callback source.'], 403);
        // }

        return $next($request);
    }
}
