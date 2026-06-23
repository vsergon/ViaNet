<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Redis;

class HealthCheckController extends Controller
{
    /**
     * Health check endpoint
     */
    public function __invoke()
    {
        $checks = [
            'status' => 'healthy',
            'timestamp' => now()->toIso8601String(),
            'checks' => [
                'database' => $this->checkDatabase(),
                'cache' => $this->checkCache(),
                'redis' => $this->checkRedis(),
                'storage' => $this->checkStorage(),
                'queue' => $this->checkQueue(),
            ],
        ];

        // Determine overall health status
        $allHealthy = collect($checks['checks'])->every(fn($check) => $check['status'] === 'healthy');
        $checks['status'] = $allHealthy ? 'healthy' : 'unhealthy';

        $statusCode = $allHealthy ? 200 : 503;

        return response()->json($checks, $statusCode);
    }

    /**
     * Check database connection
     */
    protected function checkDatabase(): array
    {
        try {
            DB::connection()->getPdo();
            return [
                'status' => 'healthy',
                'message' => 'Database connection successful',
                'connection' => DB::connection()->getDatabaseName(),
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'message' => 'Database connection failed',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check cache connection
     */
    protected function checkCache(): array
    {
        try {
            Cache::put('health_check', 'ok', 60);
            $value = Cache::get('health_check');
            
            if ($value === 'ok') {
                return [
                    'status' => 'healthy',
                    'message' => 'Cache connection successful',
                    'driver' => config('cache.default'),
                ];
            }

            return [
                'status' => 'unhealthy',
                'message' => 'Cache read/write failed',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'message' => 'Cache connection failed',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check Redis connection
     */
    protected function checkRedis(): array
    {
        try {
            if (config('cache.default') === 'redis') {
                Redis::ping();
                return [
                    'status' => 'healthy',
                    'message' => 'Redis connection successful',
                ];
            }

            return [
                'status' => 'skipped',
                'message' => 'Redis not configured as default cache',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'message' => 'Redis connection failed',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check storage connection
     */
    protected function checkStorage(): array
    {
        try {
            $disk = Storage::disk('local');
            $disk->put('health_check.txt', 'ok');
            $exists = $disk->exists('health_check.txt');
            $disk->delete('health_check.txt');

            if ($exists) {
                return [
                    'status' => 'healthy',
                    'message' => 'Storage connection successful',
                    'disk' => 'local',
                ];
            }

            return [
                'status' => 'unhealthy',
                'message' => 'Storage write/read failed',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'message' => 'Storage connection failed',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check queue connection
     */
    protected function checkQueue(): array
    {
        try {
            $queue = config('queue.default');
            
            if ($queue === 'database') {
                DB::table(config('queue.tables.jobs'))->count();
                return [
                    'status' => 'healthy',
                    'message' => 'Queue connection successful',
                    'driver' => 'database',
                ];
            }

            if ($queue === 'redis') {
                Redis::ping();
                return [
                    'status' => 'healthy',
                    'message' => 'Queue connection successful',
                    'driver' => 'redis',
                ];
            }

            return [
                'status' => 'skipped',
                'message' => 'Queue driver not configured',
                'driver' => $queue,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'message' => 'Queue connection failed',
                'error' => $e->getMessage(),
            ];
        }
    }
}
