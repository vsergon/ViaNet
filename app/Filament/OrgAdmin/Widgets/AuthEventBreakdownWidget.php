<?php

namespace App\Filament\OrgAdmin\Widgets;

use App\Enums\AuthenticationEvent;
use App\Models\PortalActivityLog;
use Filament\Widgets\ChartWidget;

class AuthEventBreakdownWidget extends ChartWidget
{
    protected ?string $heading = 'Authentication Events — Last 7 Days';

    protected static ?int $sort = 6;

    protected function getData(): array
    {
        $orgId = auth()->user()?->organization_id;

        $events = [
            AuthenticationEvent::GuestAccessAttempt->value,
            AuthenticationEvent::MemberLoginAttempt->value,
            AuthenticationEvent::AuthenticationFailed->value,
            AuthenticationEvent::TermsAccepted->value,
            AuthenticationEvent::AdCompleted->value,
            AuthenticationEvent::InternetGranted->value,
        ];

        $counts = PortalActivityLog::withoutGlobalScopes()
            ->where('organization_id', $orgId)
            ->where('created_at', '>=', now()->subDays(7))
            ->whereIn('event_type', $events)
            ->selectRaw('event_type, count(*) as total')
            ->groupBy('event_type')
            ->pluck('total', 'event_type');

        return [
            'datasets' => [
                [
                    'data' => collect($events)->map(fn ($e) => $counts->get($e, 0))->values()->all(),
                    'backgroundColor' => [
                        'rgba(99, 102, 241, 0.8)',
                        'rgba(34, 197, 94, 0.8)',
                        'rgba(239, 68, 68, 0.8)',
                        'rgba(251, 191, 36, 0.8)',
                        'rgba(59, 130, 246, 0.8)',
                        'rgba(16, 185, 129, 0.8)',
                    ],
                ],
            ],
            'labels' => collect($events)
                ->map(fn ($e) => AuthenticationEvent::from($e)->label())
                ->values()
                ->all(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}

