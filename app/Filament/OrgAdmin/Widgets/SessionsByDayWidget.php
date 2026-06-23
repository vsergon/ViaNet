<?php

namespace App\Filament\OrgAdmin\Widgets;

use App\Models\WifiSession;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class SessionsByDayWidget extends ChartWidget
{
    protected ?string $heading = 'Sessions — Last 30 Days';

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    protected function getData(): array
    {
        $orgId = auth()->user()?->organization_id;

        $days = collect(range(29, 0))->map(fn (int $daysAgo) => now()->subDays($daysAgo)->toDateString());

        $sessionsByDay = WifiSession::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->where('session_start', '>=', now()->subDays(30)->startOfDay())
            ->selectRaw("date(session_start) as day, count(*) as total")
            ->groupBy('day')
            ->pluck('total', 'day');

        $guestByDay = WifiSession::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->where('login_method', 'guest')
            ->where('session_start', '>=', now()->subDays(30)->startOfDay())
            ->selectRaw("date(session_start) as day, count(*) as total")
            ->groupBy('day')
            ->pluck('total', 'day');

        $memberByDay = WifiSession::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->where('login_method', 'member')
            ->where('session_start', '>=', now()->subDays(30)->startOfDay())
            ->selectRaw("date(session_start) as day, count(*) as total")
            ->groupBy('day')
            ->pluck('total', 'day');

        return [
            'datasets' => [
                [
                    'label'           => 'Total',
                    'data'            => $days->map(fn ($d) => $sessionsByDay->get($d, 0))->values()->all(),
                    'borderColor'     => 'rgb(99, 102, 241)',
                    'backgroundColor' => 'rgba(99, 102, 241, 0.1)',
                    'fill'            => true,
                ],
                [
                    'label'           => 'Guest',
                    'data'            => $days->map(fn ($d) => $guestByDay->get($d, 0))->values()->all(),
                    'borderColor'     => 'rgb(148, 163, 184)',
                    'backgroundColor' => 'rgba(148, 163, 184, 0.1)',
                ],
                [
                    'label'           => 'Member',
                    'data'            => $days->map(fn ($d) => $memberByDay->get($d, 0))->values()->all(),
                    'borderColor'     => 'rgb(34, 197, 94)',
                    'backgroundColor' => 'rgba(34, 197, 94, 0.1)',
                ],
            ],
            'labels' => $days->map(fn ($d) => Carbon::parse($d)->format('M d'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}

