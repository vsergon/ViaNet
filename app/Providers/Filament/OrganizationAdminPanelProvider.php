<?php

namespace App\Providers\Filament;

use App\Filament\OrgAdmin\Pages\Dashboard;
use App\Filament\OrgAdmin\Widgets\MemberStatsWidget;
use App\Filament\OrgAdmin\Widgets\RecentSessionsWidget;
use App\Filament\OrgAdmin\Widgets\SessionStatsWidget;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class OrganizationAdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('organization-admin')
            ->path('portal-admin')
            ->login()
            ->colors([
                'primary' => Color::Blue,
            ])
            ->discoverResources(
                in: app_path('Filament/OrgAdmin/Resources'),
                for: 'App\Filament\OrgAdmin\Resources',
            )
            ->discoverPages(
                in: app_path('Filament/OrgAdmin/Pages'),
                for: 'App\Filament\OrgAdmin\Pages',
            )
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(
                in: app_path('Filament/OrgAdmin/Widgets'),
                for: 'App\Filament\OrgAdmin\Widgets',
            )
            ->widgets([
                AccountWidget::class,
                SessionStatsWidget::class,
                MemberStatsWidget::class,
                RecentSessionsWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
