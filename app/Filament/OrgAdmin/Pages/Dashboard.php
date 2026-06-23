<?php

namespace App\Filament\OrgAdmin\Pages;

use App\Filament\OrgAdmin\Widgets\MemberStatsWidget;
use App\Filament\OrgAdmin\Widgets\RecentSessionsWidget;
use App\Filament\OrgAdmin\Widgets\SessionStatsWidget;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\AccountWidget;

class Dashboard extends BaseDashboard
{
    public function getWidgets(): array
    {
        return [
            AccountWidget::class,
            SessionStatsWidget::class,
            MemberStatsWidget::class,
            RecentSessionsWidget::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 2;
    }
}
