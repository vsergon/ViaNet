<?php

use App\Http\Controllers\Api\v1\MpesaController;
use App\Http\Controllers\Api\v1\PortalController;
use Illuminate\Support\Facades\Route;

Route::post('/mpesa/callback', [MpesaController::class, 'callback'])
    ->middleware('mpesa.verify')
    ->name('portal.payment.callback');

Route::prefix('v1/portal/{slug}')
    ->middleware(['throttle.portal'])
    ->where(['slug' => '[a-z0-9\-]+'])
    ->group(function () {
        Route::get('/', [PortalController::class, 'showPortal']);
        Route::get('/config', [PortalController::class, 'getConfig']);
        Route::get('/login', [PortalController::class, 'showLogin']);
        Route::post('/login', [PortalController::class, 'authenticateMember']);
        Route::get('/sessions/{sessionId}/advertisement', [PortalController::class, 'showAdvertisement']);
        Route::post('/sessions/{sessionId}/advertisement/complete', [PortalController::class, 'completeAdvertisement']);
        Route::post('/sessions/{sessionId}/terms', [PortalController::class, 'acceptTerms']);
        Route::post('/sessions/{sessionId}/grant', [PortalController::class, 'grantAccess']);
        Route::post('/sessions/{sessionId}/terminate', [PortalController::class, 'terminateSession']);
        Route::post('/sessions/{sessionId}/logout', [PortalController::class, 'logout']);
        Route::get('/sessions/{sessionId}', [PortalController::class, 'checkSession']);
        Route::post('/sessions/{sessionId}/reconnect', [PortalController::class, 'reconnectUser']);
        
        // Payment routes
        Route::get('/vouchers', [PortalController::class, 'getAvailableVouchers']);
        Route::post('/payment/initiate', [PortalController::class, 'initiatePayment']);
        Route::get('/payment/{paymentId}/status', [PortalController::class, 'checkPaymentStatus']);
        Route::post('/payment/{paymentId}/complete', [PortalController::class, 'completePayment']);
    });
