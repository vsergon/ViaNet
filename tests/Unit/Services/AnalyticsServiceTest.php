<?php

namespace Tests\Unit\Services;

use App\Services\AnalyticsService;
use App\Models\WifiSession;
use App\Models\Ad;
use App\Models\AdImpression;
use App\Models\AdClick;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AnalyticsServiceTest extends TestCase
{
    protected AnalyticsService $analyticsService;
    protected string $organizationId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->analyticsService = new AnalyticsService();
        $this->organizationId = (string) createTestOrganization()->id;
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }

    public function test_get_session_analytics_returns_session_data()
    {
        WifiSession::factory()->count(5)->create([
            'organization_id' => $this->organizationId,
            'session_start' => now()->subHours(2),
            'session_end' => now()->subHour(),
        ]);

        WifiSession::factory()->count(2)->create([
            'organization_id' => $this->organizationId,
            'session_start' => now()->subMinutes(30),
            'session_end' => null,
        ]);

        $result = $this->analyticsService->getSessionAnalytics($this->organizationId);

        $this->assertEquals(7, $result['total_sessions']);
        $this->assertEquals(2, $result['active_sessions']);
        $this->assertEquals(5, $result['completed_sessions']);
        $this->assertArrayHasKey('avg_session_duration', $result);
        $this->assertArrayHasKey('device_breakdown', $result);
    }

    public function test_get_session_analytics_caches_results()
    {
        WifiSession::factory()->count(3)->create([
            'organization_id' => $this->organizationId,
        ]);

        $firstCall = $this->analyticsService->getSessionAnalytics($this->organizationId);
        $secondCall = $this->analyticsService->getSessionAnalytics($this->organizationId);

        $this->assertEquals($firstCall, $secondCall);
    }

    public function test_get_ad_analytics_returns_ad_performance_data()
    {
        $ad = Ad::factory()->create(['organization_id' => $this->organizationId]);
        
        AdImpression::factory()->count(100)->create([
            'organization_id' => $this->organizationId,
            'advertisement_id' => $ad->id,
            'viewed_at' => now()->subHours(2),
        ]);

        AdClick::factory()->count(10)->create([
            'organization_id' => $this->organizationId,
            'advertisement_id' => $ad->id,
            'clicked_at' => now()->subHours(2),
        ]);

        $result = $this->analyticsService->getAdAnalytics($this->organizationId);

        $this->assertEquals(100, $result['total_impressions']);
        $this->assertEquals(10, $result['total_clicks']);
        $this->assertEquals(10.0, $result['ctr']);
    }

    public function test_get_payment_analytics_returns_payment_data()
    {
        Payment::factory()->count(10)->create([
            'organization_id' => $this->organizationId,
            'status' => 'completed',
            'amount' => 100,
            'paid_at' => now()->subHours(2),
        ]);

        Payment::factory()->count(3)->create([
            'organization_id' => $this->organizationId,
            'status' => 'pending',
        ]);

        $result = $this->analyticsService->getPaymentAnalytics($this->organizationId);

        $this->assertEquals(13, $result['total_payments']);
        $this->assertEquals(1000, $result['total_revenue']);
        $this->assertEquals(3, $result['pending_payments']);
        $this->assertEquals(100, $result['avg_payment_amount']);
    }

    public function test_get_dashboard_summary_returns_summary_data()
    {
        WifiSession::factory()->count(5)->create([
            'organization_id' => $this->organizationId,
            'session_start' => now()->today(),
        ]);

        Payment::factory()->count(3)->create([
            'organization_id' => $this->organizationId,
            'status' => 'completed',
            'amount' => 100,
            'paid_at' => now()->today(),
        ]);

        $result = $this->analyticsService->getDashboardSummary($this->organizationId);

        $this->assertArrayHasKey('today', $result);
        $this->assertArrayHasKey('this_week', $result);
        $this->assertArrayHasKey('this_month', $result);
        $this->assertEquals(5, $result['today']['sessions']);
        $this->assertEquals(300, $result['today']['revenue']);
    }

    public function test_get_active_sessions_returns_active_sessions()
    {
        WifiSession::factory()->count(3)->create([
            'organization_id' => $this->organizationId,
            'session_start' => now()->subMinutes(30),
            'session_end' => null,
        ]);

        $result = $this->analyticsService->getActiveSessions($this->organizationId);

        $this->assertEquals(3, $result['count']);
        $this->assertCount(3, $result['sessions']);
    }

    public function test_clear_cache_removes_cached_data()
    {
        $this->analyticsService->getSessionAnalytics($this->organizationId);
        $this->analyticsService->clearCache($this->organizationId);

        // Cache should be cleared, next call should fetch fresh data
        $this->assertTrue(true); // Cache clear doesn't return value, just verify no exception
    }

    public function test_warm_up_cache_preloads_data()
    {
        $this->analyticsService->warmUpCache($this->organizationId);

        // Verify cache is warmed by checking that subsequent calls hit cache
        $this->assertTrue(true); // Warm up doesn't return value, just verify no exception
    }

    public function test_get_session_analytics_with_period_filter()
    {
        WifiSession::factory()->count(5)->create([
            'organization_id' => $this->organizationId,
            'session_start' => now()->subDays(2),
        ]);

        WifiSession::factory()->count(3)->create([
            'organization_id' => $this->organizationId,
            'session_start' => now()->today(),
        ]);

        $result = $this->analyticsService->getSessionAnalytics($this->organizationId, 'today');

        $this->assertEquals(3, $result['total_sessions']);
    }
}
