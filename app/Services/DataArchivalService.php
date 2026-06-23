<?php

namespace App\Services;

use App\Models\WifiSession;
use App\Models\AdImpression;
use App\Models\AdClick;
use App\Models\AuditLog;
use App\Models\PortalActivityLog;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Data Archival Service
 * 
 * This service handles archival of old data to maintain database performance.
 * Archives old sessions, logs, and other data that is no longer frequently accessed.
 * 
 * Features:
 * - Automatic archival of old data
 * - Configurable retention periods
 * - Export to JSON/CSV for long-term storage
 * - Soft delete with metadata
 * - Scheduled archival jobs
 */
class DataArchivalService
{
    protected int $sessionRetentionDays;
    protected int $impressionRetentionDays;
    protected int $clickRetentionDays;
    protected int $auditLogRetentionDays;
    protected int $activityLogRetentionDays;
    protected int $transactionRetentionDays;
    protected string $archiveStorageDisk;
    protected bool $enabled;

    public function __construct()
    {
        $this->sessionRetentionDays = config('archival.session_retention_days', 90);
        $this->impressionRetentionDays = config('archival.impression_retention_days', 180);
        $this->clickRetentionDays = config('archival.click_retention_days', 180);
        $this->auditLogRetentionDays = config('archival.audit_log_retention_days', 365);
        $this->activityLogRetentionDays = config('archival.activity_log_retention_days', 90);
        $this->transactionRetentionDays = config('archival.transaction_retention_days', 365);
        $this->archiveStorageDisk = config('archival.storage_disk', 'local');
        $this->enabled = config('archival.enabled', true);
    }

    /**
     * Archive old WiFi sessions
     */
    public function archiveOldSessions(?int $days = null): array
    {
        if (!$this->enabled) {
            return ['status' => 'disabled', 'archived_count' => 0];
        }

        $retentionDays = $days ?? $this->sessionRetentionDays;
        $cutoffDate = now()->subDays($retentionDays);

        $sessions = WifiSession::where('session_end', '<', $cutoffDate)
            ->whereNull('archived_at')
            ->get();

        $archivedCount = 0;
        $errors = [];

        foreach ($sessions as $session) {
            try {
                // Export session data
                $this->exportSession($session);

                // Mark as archived
                $session->update([
                    'archived_at' => now(),
                    'metadata' => array_merge($session->metadata ?? [], [
                        'archived_date' => now()->toIso8601String(),
                        'archived_reason' => 'retention_period_exceeded',
                    ]),
                ]);

                $archivedCount++;
            } catch (\Exception $e) {
                $errors[] = [
                    'session_id' => $session->id,
                    'error' => $e->getMessage(),
                ];
                Log::error('Failed to archive session', [
                    'session_id' => $session->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Sessions archived', [
            'count' => $archivedCount,
            'errors' => count($errors),
        ]);

        return [
            'status' => 'completed',
            'archived_count' => $archivedCount,
            'errors' => $errors,
            'cutoff_date' => $cutoffDate->toIso8601String(),
        ];
    }

    /**
     * Archive old ad impressions
     */
    public function archiveOldImpressions(?int $days = null): array
    {
        if (!$this->enabled) {
            return ['status' => 'disabled', 'archived_count' => 0];
        }

        $retentionDays = $days ?? $this->impressionRetentionDays;
        $cutoffDate = now()->subDays($retentionDays);

        $impressions = AdImpression::where('viewed_at', '<', $cutoffDate)
            ->whereNull('archived_at')
            ->limit(10000) // Batch limit
            ->get();

        $archivedCount = 0;
        $errors = [];

        foreach ($impressions as $impression) {
            try {
                $this->exportImpression($impression);
                $impression->update(['archived_at' => now()]);
                $archivedCount++;
            } catch (\Exception $e) {
                $errors[] = [
                    'impression_id' => $impression->id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        Log::info('Ad impressions archived', [
            'count' => $archivedCount,
            'errors' => count($errors),
        ]);

        return [
            'status' => 'completed',
            'archived_count' => $archivedCount,
            'errors' => $errors,
        ];
    }

    /**
     * Archive old ad clicks
     */
    public function archiveOldClicks(?int $days = null): array
    {
        if (!$this->enabled) {
            return ['status' => 'disabled', 'archived_count' => 0];
        }

        $retentionDays = $days ?? $this->clickRetentionDays;
        $cutoffDate = now()->subDays($retentionDays);

        $clicks = AdClick::where('clicked_at', '<', $cutoffDate)
            ->whereNull('archived_at')
            ->limit(10000)
            ->get();

        $archivedCount = 0;
        $errors = [];

        foreach ($clicks as $click) {
            try {
                $this->exportClick($click);
                $click->update(['archived_at' => now()]);
                $archivedCount++;
            } catch (\Exception $e) {
                $errors[] = [
                    'click_id' => $click->id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        Log::info('Ad clicks archived', [
            'count' => $archivedCount,
            'errors' => count($errors),
        ]);

        return [
            'status' => 'completed',
            'archived_count' => $archivedCount,
            'errors' => $errors,
        ];
    }

    /**
     * Archive old audit logs
     */
    public function archiveOldAuditLogs(?int $days = null): array
    {
        if (!$this->enabled) {
            return ['status' => 'disabled', 'archived_count' => 0];
        }

        $retentionDays = $days ?? $this->auditLogRetentionDays;
        $cutoffDate = now()->subDays($retentionDays);

        $logs = AuditLog::where('created_at', '<', $cutoffDate)
            ->whereNull('archived_at')
            ->limit(10000)
            ->get();

        $archivedCount = 0;
        $errors = [];

        foreach ($logs as $log) {
            try {
                $this->exportAuditLog($log);
                $log->update(['archived_at' => now()]);
                $archivedCount++;
            } catch (\Exception $e) {
                $errors[] = [
                    'log_id' => $log->id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        Log::info('Audit logs archived', [
            'count' => $archivedCount,
            'errors' => count($errors),
        ]);

        return [
            'status' => 'completed',
            'archived_count' => $archivedCount,
            'errors' => $errors,
        ];
    }

    /**
     * Archive old portal activity logs
     */
    public function archiveOldActivityLogs(?int $days = null): array
    {
        if (!$this->enabled) {
            return ['status' => 'disabled', 'archived_count' => 0];
        }

        $retentionDays = $days ?? $this->activityLogRetentionDays;
        $cutoffDate = now()->subDays($retentionDays);

        $logs = PortalActivityLog::where('created_at', '<', $cutoffDate)
            ->whereNull('archived_at')
            ->limit(10000)
            ->get();

        $archivedCount = 0;
        $errors = [];

        foreach ($logs as $log) {
            try {
                $this->exportActivityLog($log);
                $log->update(['archived_at' => now()]);
                $archivedCount++;
            } catch (\Exception $e) {
                $errors[] = [
                    'log_id' => $log->id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        Log::info('Portal activity logs archived', [
            'count' => $archivedCount,
            'errors' => count($errors),
        ]);

        return [
            'status' => 'completed',
            'archived_count' => $archivedCount,
            'errors' => $errors,
        ];
    }

    /**
     * Archive old payment transactions
     */
    public function archiveOldTransactions(?int $days = null): array
    {
        if (!$this->enabled) {
            return ['status' => 'disabled', 'archived_count' => 0];
        }

        $retentionDays = $days ?? $this->transactionRetentionDays;
        $cutoffDate = now()->subDays($retentionDays);

        $transactions = PaymentTransaction::where('created_at', '<', $cutoffDate)
            ->whereNull('archived_at')
            ->limit(10000)
            ->get();

        $archivedCount = 0;
        $errors = [];

        foreach ($transactions as $transaction) {
            try {
                $this->exportTransaction($transaction);
                $transaction->update(['archived_at' => now()]);
                $archivedCount++;
            } catch (\Exception $e) {
                $errors[] = [
                    'transaction_id' => $transaction->id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        Log::info('Payment transactions archived', [
            'count' => $archivedCount,
            'errors' => count($errors),
        ]);

        return [
            'status' => 'completed',
            'archived_count' => $archivedCount,
            'errors' => $errors,
        ];
    }

    /**
     * Run all archival jobs
     */
    public function archiveAll(): array
    {
        $results = [
            'sessions' => $this->archiveOldSessions(),
            'impressions' => $this->archiveOldImpressions(),
            'clicks' => $this->archiveOldClicks(),
            'audit_logs' => $this->archiveOldAuditLogs(),
            'activity_logs' => $this->archiveOldActivityLogs(),
            'transactions' => $this->archiveOldTransactions(),
        ];

        $totalArchived = array_sum(array_column($results, 'archived_count'));
        $totalErrors = array_sum(array_map(fn($r) => count($r['errors'] ?? []), $results));

        Log::info('All archival jobs completed', [
            'total_archived' => $totalArchived,
            'total_errors' => $totalErrors,
        ]);

        return [
            'status' => 'completed',
            'total_archived' => $totalArchived,
            'total_errors' => $totalErrors,
            'details' => $results,
        ];
    }

    /**
     * Export session data to storage
     */
    protected function exportSession(WifiSession $session): void
    {
        $data = $session->toArray();
        $filename = "sessions/{$session->id}_{$session->created_at->format('Y-m-d')}.json";
        
        Storage::disk($this->archiveStorageDisk)->put(
            $filename,
            json_encode($data, JSON_PRETTY_PRINT)
        );
    }

    /**
     * Export impression data to storage
     */
    protected function exportImpression(AdImpression $impression): void
    {
        $data = $impression->toArray();
        $filename = "impressions/{$impression->id}_{$impression->created_at->format('Y-m-d')}.json";
        
        Storage::disk($this->archiveStorageDisk)->put(
            $filename,
            json_encode($data, JSON_PRETTY_PRINT)
        );
    }

    /**
     * Export click data to storage
     */
    protected function exportClick(AdClick $click): void
    {
        $data = $click->toArray();
        $filename = "clicks/{$click->id}_{$click->created_at->format('Y-m-d')}.json";
        
        Storage::disk($this->archiveStorageDisk)->put(
            $filename,
            json_encode($data, JSON_PRETTY_PRINT)
        );
    }

    /**
     * Export audit log data to storage
     */
    protected function exportAuditLog(AuditLog $log): void
    {
        $data = $log->toArray();
        $filename = "audit_logs/{$log->id}_{$log->created_at->format('Y-m-d')}.json";
        
        Storage::disk($this->archiveStorageDisk)->put(
            $filename,
            json_encode($data, JSON_PRETTY_PRINT)
        );
    }

    /**
     * Export activity log data to storage
     */
    protected function exportActivityLog(PortalActivityLog $log): void
    {
        $data = $log->toArray();
        $filename = "activity_logs/{$log->id}_{$log->created_at->format('Y-m-d')}.json";
        
        Storage::disk($this->archiveStorageDisk)->put(
            $filename,
            json_encode($data, JSON_PRETTY_PRINT)
        );
    }

    /**
     * Export transaction data to storage
     */
    protected function exportTransaction(PaymentTransaction $transaction): void
    {
        $data = $transaction->toArray();
        $filename = "transactions/{$transaction->id}_{$transaction->created_at->format('Y-m-d')}.json";
        
        Storage::disk($this->archiveStorageDisk)->put(
            $filename,
            json_encode($data, JSON_PRETTY_PRINT)
        );
    }

    /**
     * Get archival statistics
     */
    public function getStatistics(): array
    {
        return [
            'enabled' => $this->enabled,
            'retention_periods' => [
                'sessions' => $this->sessionRetentionDays,
                'impressions' => $this->impressionRetentionDays,
                'clicks' => $this->clickRetentionDays,
                'audit_logs' => $this->auditLogRetentionDays,
                'activity_logs' => $this->activityLogRetentionDays,
                'transactions' => $this->transactionRetentionDays,
            ],
            'storage_disk' => $this->archiveStorageDisk,
            'pending_archival' => [
                'sessions' => WifiSession::whereNull('archived_at')
                    ->where('session_end', '<', now()->subDays($this->sessionRetentionDays))
                    ->count(),
                'impressions' => AdImpression::whereNull('archived_at')
                    ->where('viewed_at', '<', now()->subDays($this->impressionRetentionDays))
                    ->count(),
                'clicks' => AdClick::whereNull('archived_at')
                    ->where('clicked_at', '<', now()->subDays($this->clickRetentionDays))
                    ->count(),
            ],
        ];
    }

    /**
     * Enable archival
     */
    public function enable(): void
    {
        $this->enabled = true;
        Log::info('Data archival enabled');
    }

    /**
     * Disable archival
     */
    public function disable(): void
    {
        $this->enabled = false;
        Log::info('Data archival disabled');
    }

    /**
     * Permanently delete archived records (use with caution)
     */
    public function purgeArchived(string $type, ?int $daysOld = null): array
    {
        $cutoffDate = $daysOld 
            ? now()->subDays($daysOld) 
            : now()->subDays(30); // Default: delete archived records older than 30 days

        $deletedCount = 0;

        $query = match ($type) {
            'sessions' => WifiSession::whereNotNull('archived_at')->where('archived_at', '<', $cutoffDate),
            'impressions' => AdImpression::whereNotNull('archived_at')->where('archived_at', '<', $cutoffDate),
            'clicks' => AdClick::whereNotNull('archived_at')->where('archived_at', '<', $cutoffDate),
            'audit_logs' => AuditLog::whereNotNull('archived_at')->where('archived_at', '<', $cutoffDate),
            'activity_logs' => PortalActivityLog::whereNotNull('archived_at')->where('archived_at', '<', $cutoffDate),
            'transactions' => PaymentTransaction::whereNotNull('archived_at')->where('archived_at', '<', $cutoffDate),
            default => throw new \InvalidArgumentException("Unknown archival type: {$type}"),
        };

        $deletedCount = $query->delete();

        Log::warning('Archived records purged', [
            'type' => $type,
            'count' => $deletedCount,
            'cutoff_date' => $cutoffDate->toIso8601String(),
        ]);

        return [
            'status' => 'completed',
            'deleted_count' => $deletedCount,
            'type' => $type,
            'cutoff_date' => $cutoffDate->toIso8601String(),
        ];
    }
}
