<?php

namespace App\Services;

use App\Models\Ad;
use App\Models\AdClick;
use App\Models\AdImpression;
use App\Models\Payment;
use App\Models\WifiSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Analytics Service
 * 
 * This service provides analytics data with caching for performance optimization.
 * Caches frequently accessed analytics data to reduce database load.
 * 
 * Features:
 * - Session analytics
 * - Ad performance analytics
 * - Payment analytics
 * - Real-time dashboard data
 * - Cached aggregate queries
 */
class AnalyticsService
{
    protected int $cacheTtl;
    protected string $cachePrefix;

    public function __construct()
    {
        $this->cacheTtl = config('cache.ttl', 300); // Default 5 minutes
        $this->cachePrefix = 'analytics:';
    }

    /**
     * Get cache key with prefix
     */
    protected function cacheKey(string $key): string
    {
        return $this->cachePrefix . $key;
    }

    /**
     * Get session analytics for an organization
     */
    public function getSessionAnalytics(string $organizationId, ?string $period = null): array
    {
        $cacheKey = $this->cacheKey("sessions:{$organizationId}:{$period}");

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($organizationId, $period) {
            $query = WifiSession::where('organization_id', $organizationId);

            if ($period) {
                $query = $this->applyPeriodFilter($query, 'session_start', $period);
            }

            $sessions = $query->get();

            return [
                'total_sessions' => $sessions->count(),
                'active_sessions' => $sessions->whereNull('session_end')->count(),
                'completed_sessions' => $sessions->whereNotNull('session_end')->count(),
                'avg_session_duration' => $this->calculateAvgSessionDuration($sessions),
                'total_unique_users' => $sessions->whereNotNull('member_id')->distinct('member_id')->count(),
                'device_breakdown' => $this->getDeviceBreakdown($sessions),
                'login_method_breakdown' => $this->getLoginMethodBreakdown($sessions),
                'peak_hours' => $this->getPeakHours($sessions),
            ];
        });
    }

    /**
     * Get ad performance analytics
     */
    public function getAdAnalytics(string $organizationId, ?string $period = null): array
    {
        $cacheKey = $this->cacheKey("ads:{$organizationId}:{$period}");

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($organizationId, $period) {
            $impressionsQuery = AdImpression::where('organization_id', $organizationId);
            $clicksQuery = AdClick::where('organization_id', $organizationId);

            if ($period) {
                $impressionsQuery = $this->applyPeriodFilter($impressionsQuery, 'viewed_at', $period);
                $clicksQuery = $this->applyPeriodFilter($clicksQuery, 'clicked_at', $period);
            }

            $impressions = $impressionsQuery->get();
            $clicks = $clicksQuery->get();

            $totalImpressions = $impressions->count();
            $totalClicks = $clicks->count();
            $ctr = $totalImpressions > 0 ? ($totalClicks / $totalImpressions) * 100 : 0;

            return [
                'total_impressions' => $totalImpressions,
                'total_clicks' => $totalClicks,
                'ctr' => round($ctr, 2),
                'top_performing_ads' => $this->getTopPerformingAds($organizationId, $period),
                'impressions_by_hour' => $this->getImpressionsByHour($impressions),
                'clicks_by_hour' => $this->getClicksByHour($clicks),
            ];
        });
    }

    /**
     * Get payment analytics
     */
    public function getPaymentAnalytics(string $organizationId, ?string $period = null): array
    {
        $cacheKey = $this->cacheKey("payments:{$organizationId}:{$period}");

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($organizationId, $period) {
            $query = Payment::where('organization_id', $organizationId);

            if ($period) {
                $query = $this->applyPeriodFilter($query, 'created_at', $period);
            }

            $payments = $query->get();

            return [
                'total_payments' => $payments->count(),
                'total_revenue' => $payments->where('status', 'completed')->sum('amount'),
                'pending_payments' => $payments->where('status', 'pending')->count(),
                'failed_payments' => $payments->where('status', 'failed')->count(),
                'avg_payment_amount' => $payments->where('status', 'completed')->avg('amount'),
                'payment_method_breakdown' => $payments->groupBy('payment_method')->map(fn($group) => [
                    'count' => $group->count(),
                    'total' => $group->sum('amount'),
                ]),
                'revenue_by_day' => $this->getRevenueByDay($payments),
                'package_type_breakdown' => $payments->whereNotNull('package_type')->groupBy('package_type')->map(fn($group) => [
                    'count' => $group->count(),
                    'total' => $group->sum('amount'),
                ]),
            ];
        });
    }

    /**
     * Get dashboard summary (real-time)
     */
    public function getDashboardSummary(string $organizationId): array
    {
        $cacheKey = $this->cacheKey("dashboard:{$organizationId}");

        return Cache::remember($cacheKey, 60, function () use ($organizationId) {
            $now = now();
            $todayStart = $now->copy()->startOfDay();
            $weekStart = $now->copy()->startOfWeek();
            $monthStart = $now->copy()->startOfMonth();

            return [
                'today' => [
                    'sessions' => WifiSession::where('organization_id', $organizationId)
                        ->where('session_start', '>=', $todayStart)
                        ->count(),
                    'revenue' => Payment::where('organization_id', $organizationId)
                        ->where('status', 'completed')
                        ->where('paid_at', '>=', $todayStart)
                        ->sum('amount'),
                    'impressions' => AdImpression::where('organization_id', $organizationId)
                        ->where('viewed_at', '>=', $todayStart)
                        ->count(),
                    'clicks' => AdClick::where('organization_id', $organizationId)
                        ->where('clicked_at', '>=', $todayStart)
                        ->count(),
                ],
                'this_week' => [
                    'sessions' => WifiSession::where('organization_id', $organizationId)
                        ->where('session_start', '>=', $weekStart)
                        ->count(),
                    'revenue' => Payment::where('organization_id', $organizationId)
                        ->where('status', 'completed')
                        ->where('paid_at', '>=', $weekStart)
                        ->sum('amount'),
                ],
                'this_month' => [
                    'sessions' => WifiSession::where('organization_id', $organizationId)
                        ->where('session_start', '>=', $monthStart)
                        ->count(),
                    'revenue' => Payment::where('organization_id', $organizationId)
                        ->where('status', 'completed')
                        ->where('paid_at', '>=', $monthStart)
                        ->sum('amount'),
                ],
                'active_sessions' => WifiSession::where('organization_id', $organizationId)
                    ->whereNull('session_end')
                    ->count(),
            ];
        });
    }

    /**
     * Get real-time active sessions
     */
    public function getActiveSessions(string $organizationId): array
    {
        $cacheKey = $this->cacheKey("active_sessions:{$organizationId}");

        return Cache::remember($cacheKey, 30, function () use ($organizationId) {
            $sessions = WifiSession::where('organization_id', $organizationId)
                ->whereNull('session_end')
                ->with('member')
                ->get();

            return [
                'count' => $sessions->count(),
                'sessions' => $sessions->map(fn($session) => [
                    'id' => $session->id,
                    'member_id' => $session->member_id,
                    'member_name' => $session->member?->name,
                    'device_mac' => $session->device_mac,
                    'device_name' => $session->device_name,
                    'ip_address' => $session->ip_address,
                    'session_start' => $session->session_start,
                    'duration_minutes' => $session->session_start ? now()->diffInMinutes($session->session_start) : 0,
                ]),
            ];
        });
    }

    /**
     * Clear analytics cache for an organization
     */
    public function clearCache(string $organizationId): void
    {
        $patterns = [
            "analytics:sessions:{$organizationId}:*",
            "analytics:ads:{$organizationId}:*",
            "analytics:payments:{$organizationId}:*",
            "analytics:dashboard:{$organizationId}",
            "analytics:active_sessions:{$organizationId}",
        ];

        foreach ($patterns as $pattern) {
            Cache::forget($pattern);
        }

        Log::info('Analytics cache cleared', ['organization_id' => $organizationId]);
    }

    /**
     * Clear all analytics cache
     */
    public function clearAllCache(): void
    {
        Cache::forgetMatching($this->cachePrefix . '*');

        Log::info('All analytics cache cleared');
    }

    /**
     * Apply period filter to query
     */
    protected function applyPeriodFilter($query, string $dateField, string $period): mixed
    {
        $now = now();

        return match ($period) {
            'today' => $query->where($dateField, '>=', $now->copy()->startOfDay()),
            'yesterday' => $query->whereBetween($dateField, [
                $now->copy()->subDay()->startOfDay(),
                $now->copy()->subDay()->endOfDay(),
            ]),
            'this_week' => $query->where($dateField, '>=', $now->copy()->startOfWeek()),
            'last_week' => $query->whereBetween($dateField, [
                $now->copy()->subWeek()->startOfWeek(),
                $now->copy()->subWeek()->endOfWeek(),
            ]),
            'this_month' => $query->where($dateField, '>=', $now->copy()->startOfMonth()),
            'last_month' => $query->whereBetween($dateField, [
                $now->copy()->subMonth()->startOfMonth(),
                $now->copy()->subMonth()->endOfMonth(),
            ]),
            'this_year' => $query->where($dateField, '>=', $now->copy()->startOfYear()),
            'last_7_days' => $query->where($dateField, '>=', $now->copy()->subDays(7)),
            'last_30_days' => $query->where($dateField, '>=', $now->copy()->subDays(30)),
            'last_90_days' => $query->where($dateField, '>=', $now->copy()->subDays(90)),
            default => $query,
        };
    }

    /**
     * Calculate average session duration
     */
    protected function calculateAvgSessionDuration($sessions): float
    {
        $durations = $sessions
            ->whereNotNull('session_start')
            ->whereNotNull('session_end')
            ->map(fn($session) => $session->session_start->diffInMinutes($session->session_end));

        return $durations->isNotEmpty() ? round($durations->avg(), 2) : 0;
    }

    /**
     * Get device breakdown
     */
    protected function getDeviceBreakdown($sessions): array
    {
        return $sessions
            ->whereNotNull('device_name')
            ->groupBy('device_name')
            ->map(fn($group) => $group->count())
            ->sortDesc()
            ->take(10)
            ->toArray();
    }

    /**
     * Get login method breakdown
     */
    protected function getLoginMethodBreakdown($sessions): array
    {
        return $sessions
            ->whereNotNull('login_method')
            ->groupBy('login_method')
            ->map(fn($group) => $group->count())
            ->toArray();
    }

    /**
     * Get peak hours
     */
    protected function getPeakHours($sessions): array
    {
        return $sessions
            ->whereNotNull('session_start')
            ->groupBy(fn($session) => $session->session_start->hour)
            ->map(fn($group) => $group->count())
            ->sortDesc()
            ->take(5)
            ->toArray();
    }

    /**
     * Get top performing ads
     */
    protected function getTopPerformingAds(string $organizationId, ?string $period): array
    {
        $query = Ad::where('organization_id', $organizationId);

        if ($period) {
            $query->whereHas('impressions', function ($q) use ($period) {
                $this->applyPeriodFilter($q, 'viewed_at', $period);
            });
        }

        return $query
            ->withCount(['impressions', 'clicks'])
            ->get()
            ->map(fn($ad) => [
                'id' => $ad->id,
                'title' => $ad->title,
                'impressions' => $ad->impressions_count,
                'clicks' => $ad->clicks_count,
                'ctr' => $ad->impressions_count > 0 
                    ? round(($ad->clicks_count / $ad->impressions_count) * 100, 2) 
                    : 0,
            ])
            ->sortByDesc('ctr')
            ->take(10)
            ->values()
            ->toArray();
    }

    /**
     * Get impressions by hour
     */
    protected function getImpressionsByHour($impressions): array
    {
        return $impressions
            ->whereNotNull('viewed_at')
            ->groupBy(fn($impression) => $impression->viewed_at->hour)
            ->map(fn($group) => $group->count())
            ->sortKeys()
            ->toArray();
    }

    /**
     * Get clicks by hour
     */
    protected function getClicksByHour($clicks): array
    {
        return $clicks
            ->whereNotNull('clicked_at')
            ->groupBy(fn($click) => $click->clicked_at->hour)
            ->map(fn($group) => $group->count())
            ->sortKeys()
            ->toArray();
    }

    /**
     * Get revenue by day
     */
    protected function getRevenueByDay($payments): array
    {
        return $payments
            ->where('status', 'completed')
            ->whereNotNull('paid_at')
            ->groupBy(fn($payment) => $payment->paid_at->format('Y-m-d'))
            ->map(fn($group) => $group->sum('amount'))
            ->sortKeys()
            ->toArray();
    }

    /**
     * Warm up cache for an organization
     */
    public function warmUpCache(string $organizationId): void
    {
        Log::info('Warming up analytics cache', ['organization_id' => $organizationId]);

        $periods = [null, 'today', 'this_week', 'this_month', 'last_30_days'];

        foreach ($periods as $period) {
            $this->getSessionAnalytics($organizationId, $period);
            $this->getAdAnalytics($organizationId, $period);
            $this->getPaymentAnalytics($organizationId, $period);
        }

        $this->getDashboardSummary($organizationId);
        $this->getActiveSessions($organizationId);

        Log::info('Analytics cache warmed up', ['organization_id' => $organizationId]);
    }
}
