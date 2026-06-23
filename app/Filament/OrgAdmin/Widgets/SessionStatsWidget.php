<?php

namespace App\Filament\OrgAdmin\Widgets;

use App\Models\WifiSession;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SessionStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $orgId = auth()->user()?->organization_id;

        $total = WifiSession::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->count();

        $today = WifiSession::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->whereDate('session_start', today())
            ->count();

        $thisWeek = WifiSession::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->where('session_start', '>=', now()->startOfWeek())
            ->count();

        $guestSessions = WifiSession::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->where('login_method', 'guest')
            ->whereDate('session_start', today())
            ->count();

        $memberSessions = WifiSession::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->where('login_method', 'member')
            ->whereDate('session_start', today())
            ->count();

        return [
            Stat::make('Total Sessions', number_format($total))
                ->description("{$today} today · {$thisWeek} this week")
                ->descriptionIcon('heroicon-o-wifi')
                ->color('primary'),

            Stat::make('Today — Guest', $guestSessions)
                ->description('Anonymous sessions today')
                ->descriptionIcon('heroicon-o-user')
                ->color('info'),

            Stat::make('Today — Member', $memberSessions)
                ->description('Authenticated sessions today')
                ->descriptionIcon('heroicon-o-identification')
                ->color('success'),
        ];
    }
}

