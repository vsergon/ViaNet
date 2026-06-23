<?php

namespace App\Filament\SuperAdmin\Widgets;

use App\Models\Organization;
use App\Models\User;
use App\Models\WifiSession;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SystemOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalOrganizations = Organization::withoutGlobalScopes()->count();
        $activeOrganizations = Organization::withoutGlobalScopes()->where('status', 'active')->count();
        $totalUsers = User::withoutGlobalScopes()->count();
        $totalSessions = WifiSession::withoutGlobalScopes()->count();
        $todaySessions = WifiSession::withoutGlobalScopes()
            ->whereDate('session_start', today())
            ->count();

        return [
            Stat::make('Total Organizations', $totalOrganizations)
                ->description("{$activeOrganizations} active")
                ->descriptionIcon('heroicon-o-building-office-2')
                ->color('primary'),

            Stat::make('Platform Users', $totalUsers)
                ->description('Admins across all orgs')
                ->descriptionIcon('heroicon-o-users')
                ->color('info'),

            Stat::make('Total WiFi Sessions', number_format($totalSessions))
                ->description("{$todaySessions} today")
                ->descriptionIcon('heroicon-o-wifi')
                ->color('success'),
        ];
    }
}

