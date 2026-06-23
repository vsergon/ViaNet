<?php

namespace App\Filament\OrgAdmin\Widgets;

use App\Models\Member;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MemberStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $orgId = auth()->user()?->organization_id;

        $total = Member::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->count();

        $active = Member::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->where('status', 'active')
            ->count();

        $newThisMonth = Member::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        return [
            Stat::make('Total Members', number_format($total))
                ->description("{$active} active")
                ->descriptionIcon('heroicon-o-user-group')
                ->color('primary'),

            Stat::make('Active Members', $active)
                ->description('Currently active accounts')
                ->color('success'),

            Stat::make('New This Month', $newThisMonth)
                ->descriptionIcon('heroicon-o-arrow-trending-up')
                ->color('info'),
        ];
    }
}

