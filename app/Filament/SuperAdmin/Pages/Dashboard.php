<?php

namespace App\Filament\SuperAdmin\Pages;

use App\Filament\SuperAdmin\Widgets\OrganizationStatsWidget;
use App\Filament\SuperAdmin\Widgets\RecentOrganizationsWidget;
use App\Filament\SuperAdmin\Widgets\SystemOverviewWidget;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\AccountWidget;

class Dashboard extends BaseDashboard
{
    public function getWidgets(): array
    {
        return [
            AccountWidget::class,
            SystemOverviewWidget::class,
            OrganizationStatsWidget::class,
            RecentOrganizationsWidget::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 2;
    }
}
