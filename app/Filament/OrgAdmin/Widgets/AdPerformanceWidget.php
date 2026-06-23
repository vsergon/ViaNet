<?php

namespace App\Filament\OrgAdmin\Widgets;

use App\Models\AdClick;
use App\Models\AdImpression;
use App\Models\Advertisement;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdPerformanceWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 5;

    protected ?string $heading = 'Advertisement Performance';

    protected function getStats(): array
    {
        $orgId = auth()->user()?->organization_id;

        $impressions = AdImpression::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->count();

        $impressionsToday = AdImpression::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->whereDate('viewed_at', today())
            ->count();

        $clicks = AdClick::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->count();

        $ctr = $impressions > 0
            ? round(($clicks / $impressions) * 100, 2)
            : 0;

        $activeAds = Advertisement::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->where('status', 'active')
            ->count();

        return [
            Stat::make('Total Impressions', number_format($impressions))
                ->description("{$impressionsToday} today")
                ->descriptionIcon('heroicon-o-eye')
                ->color('primary'),

            Stat::make('Total Clicks', number_format($clicks))
                ->color('info'),

            Stat::make('Click-Through Rate', "{$ctr}%")
                ->description("{$activeAds} active ads")
                ->descriptionIcon('heroicon-o-cursor-arrow-rays')
                ->color($ctr >= 2 ? 'success' : 'warning'),
        ];
    }
}

