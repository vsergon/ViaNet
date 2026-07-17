<?php

use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\Portal\PortalExperienceController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Carbon;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/health', HealthCheckController::class);

Route::prefix('portal')->name('portal.')->group(function () {
    Route::view('/', 'portal.login')->name('home');
    Route::redirect('/login', '/portal')->name('login');
    Route::view('/purchase', 'portal.purchase')->name('purchase');

    Route::get('/dashboard', function () {
        return view('portal.dashboard', [
            'session' => (object) [
                'session_start' => Carbon::now()->subMinutes(12),
            ],
            'advertisements' => collect(),
        ]);
    })->name('dashboard');

    Route::get('/terms', function () {
        return view('portal.terms', [
            'acceptanceRequired' => false,
        ]);
    })->name('terms');

    Route::view('/pricing', 'portal.purchase')->name('pricing');
    Route::get('/support', fn () => view('portal.terms', ['acceptanceRequired' => false]))->name('support');
    Route::get('/privacy', fn () => view('portal.terms', ['acceptanceRequired' => false]))->name('privacy');
    Route::redirect('/history', '/portal/dashboard')->name('history');

    Route::post('/login/phone', fn () => redirect()->route('portal.dashboard'))->name('login.phone');
    Route::post('/login/voucher', fn () => redirect()->route('portal.dashboard'))->name('login.voucher');
    Route::post('/payment/initiate', fn () => redirect()->route('portal.dashboard'))->name('payment.initiate');
    Route::post('/terms/accept', fn () => redirect()->route('portal.dashboard'))->name('accept.terms');
});

Route::prefix('portal/{slug}')
    ->name('portal.experience.')
    ->middleware(['throttle.portal'])
    ->where(['slug' => '[a-z0-9\-]+'])
    ->group(function () {
        Route::get('/', [PortalExperienceController::class, 'show'])->name('show');
        Route::post('/start', [PortalExperienceController::class, 'startGuest'])->name('start');
        Route::get('/terms', [PortalExperienceController::class, 'showTerms'])->name('terms');
        Route::post('/terms', [PortalExperienceController::class, 'acceptTerms'])->name('terms.accept');
        Route::get('/ad', [PortalExperienceController::class, 'showAdvertisement'])->name('ad');
        Route::post('/ad/complete', [PortalExperienceController::class, 'completeAdvertisement'])->name('ad.complete');
        Route::post('/login/member', [PortalExperienceController::class, 'memberLogin'])->name('login.member');
        Route::post('/login/voucher', [PortalExperienceController::class, 'voucherLogin'])->name('login.voucher');
        Route::get('/connect', [PortalExperienceController::class, 'connect'])->name('connect');
        Route::get('/success', [PortalExperienceController::class, 'success'])->name('success');
        Route::get('/session', [PortalExperienceController::class, 'sessionDashboard'])->name('dashboard');
        Route::post('/logout', [PortalExperienceController::class, 'logout'])->name('logout');
        Route::get('/payment', [PortalExperienceController::class, 'showPaymentLanding'])->name('payment');
    });
