<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\AdImpression;
use App\Models\AdClick;
use App\Models\PortalActivityLog;
use App\Models\WifiSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    /**
     * Get organization analytics overview
     */
    public function overview(Request $request)
    {
        $this->authorize('view_analytics');

        $organizationId = auth()->user()->organization_id;

        $stats = [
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

        return response()->json($stats);
    }

    /**
     * Get portal visits data
     */
    public function portalVisits(Request $request)
    {
        $this->authorize('view_analytics');

        $organizationId = auth()->user()->organization_id;

        $visits = PortalActivityLog::where('organization_id', $organizationId)
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->limit(30)
            ->get();

        return response()->json($visits);
    }

    /**
     * Get advertisement performance
     */
    public function adPerformance(Request $request)
    {
        $this->authorize('view_analytics');

        $organizationId = auth()->user()->organization_id;

        $performance = \App\Models\Advertisement::where('organization_id', $organizationId)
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
            ]);

        return response()->json($performance);
    }

    /**
     * Get session statistics
     */
    public function sessionStats(Request $request)
    {
        $this->authorize('view_analytics');

        $organizationId = auth()->user()->organization_id;

        $sessions = WifiSession::where('organization_id', $organizationId)
            ->select(DB::raw('DATE(start_time) as date'), DB::raw('COUNT(*) as count'))
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->limit(30)
            ->get();

        return response()->json($sessions);
    }
}
