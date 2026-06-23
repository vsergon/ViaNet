<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Sentry\State\Hub;
use Sentry\State\Scope;

class SentryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (config('services.sentry.dsn') && app()->environment('production')) {
            $this->configureSentry();
        }
    }

    protected function configureSentry(): void
    {
        $hub = Hub::getCurrent();
        
        $hub->configureScope(function (Scope $scope): void {
            $scope->setTag('environment', app()->environment());
            $scope->setTag('laravel_version', app()->version());
            
            if (auth()->check()) {
                $scope->setUser([
                    'id' => auth()->id(),
                    'email' => auth()->user()?->email,
                ]);
            }
        });
    }
}
