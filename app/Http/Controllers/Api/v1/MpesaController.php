<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Services\MpesaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MpesaController extends Controller
{
    public function callback(Request $request, MpesaService $mpesaService): JsonResponse
    {
        $processed = $mpesaService->handleCallback($request->json()->all());

        return response()->json([
            'success' => $processed,
        ], $processed ? 200 : 422);
    }
}
