<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Backup Enabled
    |--------------------------------------------------------------------------
    |
    | Whether the backup system is enabled.
    |
    */
    'enabled' => env('BACKUP_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Backup Disk
    |--------------------------------------------------------------------------
    |
    | The storage disk to use for backups.
    |
    */
    'disk' => env('BACKUP_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Retention Days
    |--------------------------------------------------------------------------
    |
    | Number of days to keep backups before rotation.
    |
    */
    'retention_days' => env('BACKUP_RETENTION_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Backup Directories
    |--------------------------------------------------------------------------
    |
    | Directories to include in media backups.
    |
    */
    'directories' => [
        'public',
        'storage/app/public',
    ],

    /*
    |--------------------------------------------------------------------------
    | Backup Schedule
    |--------------------------------------------------------------------------
    |
    | Cron schedule for automatic backups.
    | Default: Daily at 2 AM
    |
    */
    'schedule' => env('BACKUP_SCHEDULE', '0 2 * * *'),

    /*
    |--------------------------------------------------------------------------
    | Database Backup
    |--------------------------------------------------------------------------
    |
    | Database backup configuration.
    |
    */
    'database' => [
        'compress' => true,
        'timeout' => 3600, // 1 hour
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    |
    | Notification settings for backup success/failure.
    |
    */
    'notifications' => [
        'on_success' => env('BACKUP_NOTIFY_SUCCESS', false),
        'on_failure' => env('BACKUP_NOTIFY_FAILURE', true),
        'email' => env('BACKUP_NOTIFY_EMAIL'),
    ],

];
