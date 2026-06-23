<?php

namespace App\Filament\OrgAdmin\Pages;

use App\Filament\OrgAdmin\Widgets\AdPerformanceWidget;
use App\Filament\OrgAdmin\Widgets\AuthEventBreakdownWidget;
use App\Filament\OrgAdmin\Widgets\SessionsByDayWidget;
use App\Filament\OrgAdmin\Widgets\SessionStatsWidget;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;

class AnalyticsPage extends Page
{
    protected static ?string $navigationLabel = 'Analytics';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament-panels::pages.page';

    public static function getNavigationGroup(): string|\UnitEnum|null
    {
        return 'Analytics';
    }

    public static function getNavigationIcon(): string|\BackedEnum|\Illuminate\Contracts\Support\Htmlable|null
    {
        return 'heroicon-o-chart-bar';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isOrganizationAdmin() ?? false;
    }

    protected function getHeaderWidgets(): array
    {
        return [
            SessionStatsWidget::class,
            SessionsByDayWidget::class,
            AdPerformanceWidget::class,
            AuthEventBreakdownWidget::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 2;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make($this->getHeaderWidgetsColumns())
                ->schema(fn (): array => $this->getWidgetsSchemaComponents($this->getHeaderWidgets())),
        ]);
    }
}
