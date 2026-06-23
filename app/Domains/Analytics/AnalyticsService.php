<?php

namespace App\Domains\Analytics;

use App\Models\AdImpression;
use App\Models\AdClick;
use App\Models\PortalActivityLog;
use App\Models\WifiSession;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function getOrganizationStats(int $organizationId): array
    {
        return [
            'total_members' => \App\Models\Member::where('organization_id', $organizationId)->count(),
            'active_sessions' => WifiSession::where('organization_id', $organizationId)
                ->where('status', 'active')
                ->count(),
            'total_sessions_today' => WifiSession::where('organization_id', $organizationId)
                ->whereDate('start_time', today())
                ->count(),
            'ad_impressions_today' => AdImpression::where('organization_id', $organizationId)
                ->whereDate('viewed_at', today())
                ->count(),
            'ad_clicks_today' => AdClick::where('organization_id', $organizationId)
                ->whereDate('clicked_at', today())
                ->count(),
        ];
    }

    public function getDailyVisits(int $organizationId, int $days = 30): array
    {
        return PortalActivityLog::where('organization_id', $organizationId)
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->where('created_at', '>=', now()->subDays($days))
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get()
            ->toArray();
    }

    public function getAdPerformance(int $organizationId): array
    {
        return Advertisement::where('organization_id', $organizationId)
            ->withCount(['adImpressions', 'adClicks'])
            ->get()
            ->map(fn ($ad) => [
                'id' => $ad->id,
                'title' => $ad->title,
                'impressions' => $ad->ad_impressions_count,
                'clicks' => $ad->ad_clicks_count,
                'ctr' => $ad->ad_impressions_count > 0
                    ? round(($ad->ad_clicks_count / $ad->ad_impressions_count) * 100, 2)
                    : 0,
            ])
            ->toArray();
    }
}
