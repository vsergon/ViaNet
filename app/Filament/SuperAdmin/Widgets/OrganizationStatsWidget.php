<?php

namespace App\Filament\SuperAdmin\Widgets;

use App\Models\Organization;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrganizationStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $byPlan = Organization::withoutGlobalScopes()
            ->selectRaw('subscription_plan, count(*) as total')
            ->groupBy('subscription_plan')
            ->pluck('total', 'subscription_plan');

        $newThisMonth = Organization::withoutGlobalScopes()
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $suspended = Organization::withoutGlobalScopes()
            ->where('status', 'suspended')
            ->count();

        return [
            Stat::make('Enterprise', $byPlan->get('enterprise', 0))
                ->description('Enterprise plan')
                ->color('success'),

            Stat::make('New This Month', $newThisMonth)
                ->description('Newly registered organizations')
                ->descriptionIcon('heroicon-o-arrow-trending-up')
                ->color('info'),

            Stat::make('Suspended', $suspended)
                ->description('Organizations suspended')
                ->descriptionIcon('heroicon-o-no-symbol')
                ->color($suspended > 0 ? 'danger' : 'gray'),
        ];
    }
}

