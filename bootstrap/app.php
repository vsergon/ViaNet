<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'org.set' => \App\Http\Middleware\SetOrganizationContext::class,
            'org.ensure' => \App\Http\Middleware\EnsureOrganizationIsSet::class,
            'throttle.portal' => \App\Http\Middleware\RateLimitPortal::class,
            'throttle.rate_limit' => \App\Http\Middleware\RateLimitMiddleware::class,
            'throttle.login' => \App\Http\Middleware\ThrottleLoginAttempts::class,
            'throttle.api' => \App\Http\Middleware\ThrottleApiRequests::class,
            'mpesa.verify' => \App\Http\Middleware\VerifyMpesaCallback::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
