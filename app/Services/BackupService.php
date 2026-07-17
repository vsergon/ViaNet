<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * Backup Service
 * 
 * This service handles database and media backups for the application.
 * Supports multiple storage destinations and backup rotation.
 * 
 * Features:
 * - Database backups (MySQL dump)
 * - Media file backups
 * - Scheduled backups
 * - Backup rotation (keep last N backups)
 * - Multiple storage destinations
 * - Backup verification
 */
class BackupService
{
    protected string $backupDisk;
    protected int $retentionDays;
    protected bool $enabled;
    protected array $backupDirectories;

    public function __construct()
    {
        $this->backupDisk = config('backup.disk', 'local');
        $this->retentionDays = config('backup.retention_days', 30);
        $this->enabled = config('backup.enabled', true);
        $this->backupDirectories = config('backup.directories', [
            'public',
            'storage/app/public',
        ]);
    }

    /**
     * Perform full backup (database + media)
     */
    public function fullBackup(): array
    {
        if (!$this->enabled) {
            return ['status' => 'disabled', 'message' => 'Backup is disabled'];
        }

        $timestamp = now()->format('Y-m-d_H-i-s');
        $backupId = Str::uuid()->toString();

        $results = [
            'backup_id' => $backupId,
            'timestamp' => $timestamp,
            'database' => $this->backupDatabase($backupId, $timestamp),
            'media' => $this->backupMedia($backupId, $timestamp),
        ];

        $success = $results['database']['success'] && $results['media']['success'];

        Log::info('Full backup completed', [
            'backup_id' => $backupId,
            'success' => $success,
            'database_size' => $results['database']['size'] ?? 0,
            'media_size' => $results['media']['size'] ?? 0,
        ]);

        return [
            'status' => $success ? 'success' : 'partial',
            'backup_id' => $backupId,
            'timestamp' => $timestamp,
            'details' => $results,
        ];
    }

    /**
     * Backup database
     */
    public function backupDatabase(?string $backupId = null, ?string $timestamp = null): array
    {
        if (!$this->enabled) {
            return ['status' => 'disabled', 'success' => false];
        }

        $backupId = $backupId ?? Str::uuid()->toString();
        $timestamp = $timestamp ?? now()->format('Y-m-d_H-i-s');
        $filename = "database_{$timestamp}.sql.gz";
        $path = "backups/database/{$filename}";

        try {
            $database = config('database.connections.mysql.database');
            $username = config('database.connections.mysql.username');
            $password = config('database.connections.mysql.password');
            $host = config('database.connections.mysql.host');
            $port = config('database.connections.mysql.port', 3306);

            // Build mysqldump command
            $command = sprintf(
                'mysqldump -h %s -P %s -u %s -p%s %s | gzip > /tmp/%s',
                escapeshellarg($host),
                escapeshellarg((string) $port),
                escapeshellarg($username),
                escapeshellarg($password),
                escapeshellarg($database),
                escapeshellarg($filename)
            );

            $process = Process::fromShellCommandline($command);
            $process->setTimeout(3600); // 1 hour timeout
            $process->run();

            if (!$process->isSuccessful()) {
                throw new \Exception('Database backup failed: ' . $process->getErrorOutput());
            }

            // Store backup
            $localPath = "/tmp/{$filename}";
            $fileSize = filesize($localPath);

            Storage::disk($this->backupDisk)->put($path, file_get_contents($localPath));
            unlink($localPath);

            // Store backup metadata
            $this->storeBackupMetadata('database', $backupId, $timestamp, $path, $fileSize);

            Log::info('Database backup completed', [
                'backup_id' => $backupId,
                'filename' => $filename,
                'size' => $fileSize,
            ]);

            return [
                'status' => 'success',
                'success' => true,
                'filename' => $filename,
                'path' => $path,
                'size' => $fileSize,
            ];
        } catch (\Exception $e) {
            Log::error('Database backup failed', [
                'backup_id' => $backupId,
                'error' => $e->getMessage(),
            ]);

            return [
                'status' => 'failed',
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Backup media files
     */
    public function backupMedia(?string $backupId = null, ?string $timestamp = null): array
    {
        if (!$this->enabled) {
            return ['status' => 'disabled', 'success' => false];
        }

        $backupId = $backupId ?? Str::uuid()->toString();
        $timestamp = $timestamp ?? now()->format('Y-m-d_H-i-s');
        $filename = "media_{$timestamp}.zip";
        $path = "backups/media/{$filename}";

        try {
            $zip = new \ZipArchive();
            $tempPath = tempnam(sys_get_temp_dir(), 'media_backup_');

            if ($zip->open($tempPath, \ZipArchive::CREATE) !== true) {
                throw new \Exception('Cannot create zip file');
            }

            $totalSize = 0;

            foreach ($this->backupDirectories as $directory) {
                $fullPath = base_path($directory);
                
                if (is_dir($fullPath)) {
                    $files = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($fullPath),
                        \RecursiveIteratorIterator::LEAVES_ONLY
                    );

                    foreach ($files as $file) {
                        if (!$file->isDir()) {
                            $relativePath = substr($file->getRealPath(), strlen(base_path()) + 1);
                            $zip->addFile($file->getRealPath(), $relativePath);
                            $totalSize += $file->getSize();
                        }
                    }
                }
            }

            $zip->close();

            $fileSize = filesize($tempPath);
            Storage::disk($this->backupDisk)->put($path, file_get_contents($tempPath));
            unlink($tempPath);

            // Store backup metadata
            $this->storeBackupMetadata('media', $backupId, $timestamp, $path, $fileSize);

            Log::info('Media backup completed', [
                'backup_id' => $backupId,
                'filename' => $filename,
                'size' => $fileSize,
            ]);

            return [
                'status' => 'success',
                'success' => true,
                'filename' => $filename,
                'path' => $path,
                'size' => $fileSize,
            ];
        } catch (\Exception $e) {
            Log::error('Media backup failed', [
                'backup_id' => $backupId,
                'error' => $e->getMessage(),
            ]);

            return [
                'status' => 'failed',
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Store backup metadata
     */
    protected function storeBackupMetadata(string $type, string $backupId, string $timestamp, string $path, int $size): void
    {
        $metadata = [
            'backup_id' => $backupId,
            'type' => $type,
            'timestamp' => $timestamp,
            'path' => $path,
            'size' => $size,
            'created_at' => now()->toIso8601String(),
        ];

        $metadataPath = "backups/metadata/{$type}_{$timestamp}.json";
        Storage::disk($this->backupDisk)->put($metadataPath, json_encode($metadata, JSON_PRETTY_PRINT));
    }

    /**
     * Restore database from backup
     */
    public function restoreDatabase(string $filename): array
    {
        try {
            $path = "backups/database/{$filename}";
            
            if (!Storage::disk($this->backupDisk)->exists($path)) {
                throw new \Exception('Backup file not found');
            }

            $localPath = tempnam(sys_get_temp_dir(), 'db_restore_');
            file_put_contents($localPath, Storage::disk($this->backupDisk)->get($path));

            $database = config('database.connections.mysql.database');
            $username = config('database.connections.mysql.username');
            $password = config('database.connections.mysql.password');
            $host = config('database.connections.mysql.host');
            $port = config('database.connections.mysql.port', 3306);

            // Decompress and restore
            $command = sprintf(
                'gunzip -c %s | mysql -h %s -P %s -u %s -p%s %s',
                escapeshellarg($localPath),
                escapeshellarg($host),
                escapeshellarg((string) $port),
                escapeshellarg($username),
                escapeshellarg($password),
                escapeshellarg($database)
            );

            $process = Process::fromShellCommandline($command);
            $process->setTimeout(3600);
            $process->run();

            unlink($localPath);

            if (!$process->isSuccessful()) {
                throw new \Exception('Database restore failed: ' . $process->getErrorOutput());
            }

            Log::info('Database restore completed', ['filename' => $filename]);

            return [
                'status' => 'success',
                'filename' => $filename,
            ];
        } catch (\Exception $e) {
            Log::error('Database restore failed', [
                'filename' => $filename,
                'error' => $e->getMessage(),
            ]);

            return [
                'status' => 'failed',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * List all backups
     */
    public function listBackups(?string $type = null): array
    {
        $backups = [];

        if ($type === null || $type === 'database') {
            $databaseBackups = Storage::disk($this->backupDisk)->files('backups/database');
            foreach ($databaseBackups as $backup) {
                $backups[] = [
                    'type' => 'database',
                    'filename' => basename($backup),
                    'path' => $backup,
                    'size' => Storage::disk($this->backupDisk)->size($backup),
                    'created_at' => Storage::disk($this->backupDisk)->lastModified($backup),
                ];
            }
        }

        if ($type === null || $type === 'media') {
            $mediaBackups = Storage::disk($this->backupDisk)->files('backups/media');
            foreach ($mediaBackups as $backup) {
                $backups[] = [
                    'type' => 'media',
                    'filename' => basename($backup),
                    'path' => $backup,
                    'size' => Storage::disk($this->backupDisk)->size($backup),
                    'created_at' => Storage::disk($this->backupDisk)->lastModified($backup),
                ];
            }
        }

        // Sort by created_at descending
        usort($backups, fn($a, $b) => $b['created_at'] <=> $a['created_at']);

        return $backups;
    }

    /**
     * Delete old backups (rotation)
     */
    public function rotateBackups(?string $type = null): array
    {
        $cutoffDate = now()->subDays($this->retentionDays);
        $backups = $this->listBackups($type);
        $deletedCount = 0;
        $errors = [];

        foreach ($backups as $backup) {
            $backupDate = \Carbon\Carbon::createFromTimestamp($backup['created_at']);
            
            if ($backupDate->lt($cutoffDate)) {
                try {
                    Storage::disk($this->backupDisk)->delete($backup['path']);
                    
                    // Also delete metadata if exists
                    $metadataPath = "backups/metadata/{$backup['type']}_" . str_replace(
                        ['database_', 'media_', '.sql.gz', '.zip'],
                        ['', '', '', ''],
                        $backup['filename']
                    ) . ".json";
                    
                    if (Storage::disk($this->backupDisk)->exists($metadataPath)) {
                        Storage::disk($this->backupDisk)->delete($metadataPath);
                    }
                    
                    $deletedCount++;
                } catch (\Exception $e) {
                    $errors[] = [
                        'filename' => $backup['filename'],
                        'error' => $e->getMessage(),
                    ];
                }
            }
        }

        Log::info('Backup rotation completed', [
            'deleted_count' => $deletedCount,
            'errors' => count($errors),
        ]);

        return [
            'status' => 'completed',
            'deleted_count' => $deletedCount,
            'errors' => $errors,
        ];
    }

    /**
     * Get backup statistics
     */
    public function getStatistics(): array
    {
        $backups = $this->listBackups();
        $totalSize = array_sum(array_column($backups, 'size'));
        $databaseBackups = array_filter($backups, fn($b) => $b['type'] === 'database');
        $mediaBackups = array_filter($backups, fn($b) => $b['type'] === 'media');

        return [
            'enabled' => $this->enabled,
            'total_backups' => count($backups),
            'total_size' => $totalSize,
            'total_size_human' => $this->formatBytes($totalSize),
            'database_backups' => count($databaseBackups),
            'media_backups' => count($mediaBackups),
            'retention_days' => $this->retentionDays,
            'backup_disk' => $this->backupDisk,
            'latest_database' => !empty($databaseBackups) ? $databaseBackups[0] : null,
            'latest_media' => !empty($mediaBackups) ? $mediaBackups[0] : null,
        ];
    }

    /**
     * Format bytes to human readable
     */
    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }

    /**
     * Enable backup
     */
    public function enable(): void
    {
        $this->enabled = true;
        Log::info('Backup enabled');
    }

    /**
     * Disable backup
     */
    public function disable(): void
    {
        $this->enabled = false;
        Log::info('Backup disabled');
    }

    /**
     * Check if backup is enabled
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }
}
