<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Query Cache Service
 * 
 * This service provides query caching functionality to optimize database performance.
 * Caches frequently executed queries to reduce database load.
 * 
 * Features:
 * - Query result caching
 * - Automatic cache invalidation
 * - Cache tagging for organized invalidation
 * - Performance monitoring
 * - Configurable TTL per query type
 */
class QueryCacheService
{
    protected int $defaultTtl;
    protected string $cachePrefix;
    protected bool $enabled;
    protected array $queryTtls;

    public function __construct()
    {
        $this->defaultTtl = config('cache.query_ttl', 300); // Default 5 minutes
        $this->cachePrefix = 'query_cache:';
        $this->enabled = config('cache.query_enabled', true);
        $this->queryTtls = [
            'organization_settings' => 3600, // 1 hour
            'member_data' => 600, // 10 minutes
            'voucher_data' => 300, // 5 minutes
            'router_data' => 1800, // 30 minutes
            'ad_data' => 600, // 10 minutes
            'analytics' => 300, // 5 minutes
            'dashboard' => 60, // 1 minute
        ];
    }

    /**
     * Get cache key
     */
    protected function cacheKey(string $type, string $identifier): string
    {
        return $this->cachePrefix . $type . ':' . $identifier;
    }

    /**
     * Remember query result with caching
     */
    public function remember(string $type, string $identifier, callable $callback, ?int $ttl = null): mixed
    {
        if (!$this->enabled) {
            return $callback();
        }

        $cacheKey = $this->cacheKey($type, $identifier);
        $cacheTtl = $ttl ?? $this->queryTtls[$type] ?? $this->defaultTtl;

        try {
            return Cache::remember($cacheKey, $cacheTtl, $callback);
        } catch (\Exception $e) {
            Log::error('Query cache error', [
                'type' => $type,
                'identifier' => $identifier,
                'error' => $e->getMessage(),
            ]);
            
            // Fallback to executing callback without cache
            return $callback();
        }
    }

    /**
     * Remember query result forever (until manually cleared)
     */
    public function rememberForever(string $type, string $identifier, callable $callback): mixed
    {
        if (!$this->enabled) {
            return $callback();
        }

        $cacheKey = $this->cacheKey($type, $identifier);

        try {
            return Cache::rememberForever($cacheKey, $callback);
        } catch (\Exception $e) {
            Log::error('Query cache error (forever)', [
                'type' => $type,
                'identifier' => $identifier,
                'error' => $e->getMessage(),
            ]);
            
            return $callback();
        }
    }

    /**
     * Get cached value without storing if missing
     */
    public function get(string $type, string $identifier): mixed
    {
        $cacheKey = $this->cacheKey($type, $identifier);
        return Cache::get($cacheKey);
    }

    /**
     * Put value in cache
     */
    public function put(string $type, string $identifier, mixed $value, ?int $ttl = null): bool
    {
        $cacheKey = $this->cacheKey($type, $identifier);
        $cacheTtl = $ttl ?? $this->queryTtls[$type] ?? $this->defaultTtl;
        
        return Cache::put($cacheKey, $value, $cacheTtl);
    }

    /**
     * Forget cached value
     */
    public function forget(string $type, string $identifier): bool
    {
        $cacheKey = $this->cacheKey($type, $identifier);
        return Cache::forget($cacheKey);
    }

    /**
     * Clear all cache for a type
     */
    public function clearType(string $type): void
    {
        $pattern = $this->cachePrefix . $type . ':*';
        Cache::forgetMatching($pattern);

        Log::info('Query cache cleared for type', ['type' => $type]);
    }

    /**
     * Clear all query cache
     */
    public function clearAll(): void
    {
        $pattern = $this->cachePrefix . '*';
        Cache::forgetMatching($pattern);

        Log::info('All query cache cleared');
    }

    /**
     * Enable query caching
     */
    public function enable(): void
    {
        $this->enabled = true;
        Log::info('Query caching enabled');
    }

    /**
     * Disable query caching
     */
    public function disable(): void
    {
        $this->enabled = false;
        Log::info('Query caching disabled');
    }

    /**
     * Check if caching is enabled
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Get cache statistics
     */
    public function getStatistics(): array
    {
        // This would require a cache driver that supports statistics
        // For now, return basic info
        return [
            'enabled' => $this->enabled,
            'default_ttl' => $this->defaultTtl,
            'cache_prefix' => $this->cachePrefix,
            'query_ttls' => $this->queryTtls,
        ];
    }

    /**
     * Warm up cache for specific data
     */
    public function warmUp(string $type, array $identifiers, callable $callback): void
    {
        foreach ($identifiers as $identifier) {
            $this->remember($type, $identifier, $callback);
        }

        Log::info('Query cache warmed up', [
            'type' => $type,
            'count' => count($identifiers),
        ]);
    }

    /**
     * Cache database query result
     */
    public function cacheQuery(string $type, string $identifier, string $query, array $bindings = [], ?int $ttl = null): mixed
    {
        $callback = fn() => DB::select($query, $bindings);
        return $this->remember($type, $identifier, $callback, $ttl);
    }

    /**
     * Cache Eloquent query result
     */
    public function cacheEloquent(string $type, string $identifier, callable $queryBuilder, ?int $ttl = null): mixed
    {
        return $this->remember($type, $identifier, $queryBuilder, $ttl);
    }

    /**
     * Get or cache organization settings
     */
    public function getOrganizationSettings(string $organizationId): array
    {
        return $this->remember(
            'organization_settings',
            $organizationId,
            fn() => DB::table('organization_settings')
                ->where('organization_id', $organizationId)
                ->pluck('value', 'key')
                ->toArray()
        );
    }

    /**
     * Invalidate organization cache
     */
    public function invalidateOrganization(string $organizationId): void
    {
        $this->forget('organization_settings', $organizationId);
        $this->forget('member_data', $organizationId);
        $this->forget('voucher_data', $organizationId);
        $this->forget('router_data', $organizationId);
        $this->forget('analytics', $organizationId);
        $this->forget('dashboard', $organizationId);

        Log::info('Organization cache invalidated', ['organization_id' => $organizationId]);
    }

    /**
     * Get cache hit rate (if supported by cache driver)
     */
    public function getHitRate(): float
    {
        // This would require cache driver that supports statistics
        // Return 0 for drivers that don't support it
        return 0.0;
    }

    /**
     * Set custom TTL for a query type
     */
    public function setTtl(string $type, int $ttl): void
    {
        $this->queryTtls[$type] = $ttl;
    }

    /**
     * Get TTL for a query type
     */
    public function getTtl(string $type): int
    {
        return $this->queryTtls[$type] ?? $this->defaultTtl;
    }
}
