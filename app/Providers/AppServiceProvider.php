<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AccessPolicyService;
use App\Services\AdvertisementService;
use App\Services\AuthenticationStrategies\AuthenticationStrategyInterface;
use App\Services\AuthenticationStrategies\HybridStrategy;
use App\Services\AuthenticationStrategies\MemberOnlyStrategy;
use App\Services\AuthenticationStrategies\OpenAccessStrategy;
use App\Services\PortalActivityLogger;
use App\Services\PortalAuthenticationService;
use App\Services\TermsAcceptanceService;
use App\Services\WifiSessionService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Portal authentication service graph — registered as singletons so that
        // policy lookups are not duplicated within a single request.
        $this->app->singleton(AccessPolicyService::class);
        $this->app->singleton(PortalActivityLogger::class);

        $this->app->singleton(WifiSessionService::class, function ($app) {
            return new WifiSessionService(
                accessPolicyService: $app->make(AccessPolicyService::class),
                logger:              $app->make(PortalActivityLogger::class),
            );
        });

        $this->app->singleton(TermsAcceptanceService::class, function ($app) {
            return new TermsAcceptanceService(
                logger: $app->make(PortalActivityLogger::class),
            );
        });

        $this->app->singleton(AdvertisementService::class, function ($app) {
            return new AdvertisementService(
                logger: $app->make(PortalActivityLogger::class),
            );
        });

        $this->app->singleton(PortalAuthenticationService::class, function ($app) {
            return new PortalAuthenticationService(
                accessPolicyService: $app->make(AccessPolicyService::class),
                sessionService:      $app->make(WifiSessionService::class),
                termsService:        $app->make(TermsAcceptanceService::class),
                logger:              $app->make(PortalActivityLogger::class),
            );
        });

        // Register authentication strategies
        $this->app->bind(AuthenticationStrategyInterface::class, function ($app) {
            $organization = $app->make('current_organization');

            if (! $organization) {
                return $app->make(OpenAccessStrategy::class);
            }

            $mode = $organization->organizationSetting?->authentication_mode ?? 'open_access';

            return match ($mode) {
                'member_only' => $app->make(MemberOnlyStrategy::class),
                'hybrid'      => $app->make(HybridStrategy::class),
                default       => $app->make(OpenAccessStrategy::class),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register role-based Gates so any part of the application can use:
        //   Gate::allows('super_admin') or $user->can('super_admin')
        Gate::define(User::ROLE_SUPER_ADMIN, fn (User $user): bool => $user->isSuperAdmin());
        Gate::define(User::ROLE_ORGANIZATION_ADMIN, fn (User $user): bool => $user->isOrganizationAdmin());

        // Register action-based Gates
        Gate::define('suspend_organization', fn (User $user) => $user->isSuperAdmin());
        Gate::define('activate_organization', fn (User $user) => $user->isSuperAdmin());
        Gate::define('manage_platform_settings', fn (User $user) => $user->isSuperAdmin());
        Gate::define('view_analytics', fn (User $user) => $user->isOrganizationAdmin() || $user->isSuperAdmin());
        Gate::define('manage_members', fn (User $user) => $user->isOrganizationAdmin());
        Gate::define('manage_campaigns', fn (User $user) => $user->isOrganizationAdmin());
        Gate::define('manage_advertisements', fn (User $user) => $user->isOrganizationAdmin());
        Gate::define('manage_portal_pages', fn (User $user) => $user->isOrganizationAdmin());
        Gate::define('manage_media', fn (User $user) => $user->isOrganizationAdmin());
        Gate::define('manage_settings', fn (User $user) => $user->isOrganizationAdmin());
        Gate::define('terminate_session', fn (User $user) => $user->isOrganizationAdmin() || $user->isSuperAdmin());
    }
}
