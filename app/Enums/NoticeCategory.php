<?php

namespace App\Enums;

enum NoticeCategory: string
{
    case GENERAL = 'general';
    case MAINTENANCE = 'maintenance';
    case ANNOUNCEMENT = 'announcement';
    case ALERT = 'alert';
    case PROMOTION = 'promotion';
    case POLICY = 'policy';

    public function getLabel(): string
    {
        return match($this) {
            self::GENERAL => 'General',
            self::MAINTENANCE => 'Maintenance',
            self::ANNOUNCEMENT => 'Announcement',
            self::ALERT => 'Alert',
            self::PROMOTION => 'Promotion',
            self::POLICY => 'Policy',
        };
    }

    public function getIcon(): string
    {
        return match($this) {
            self::GENERAL => 'heroicon-o-information-circle',
            self::MAINTENANCE => 'heroicon-o-wrench-screwdriver',
            self::ANNOUNCEMENT => 'heroicon-o-megaphone',
            self::ALERT => 'heroicon-o-exclamation-triangle',
            self::PROMOTION => 'heroicon-o-tag',
            self::POLICY => 'heroicon-o-document-text',
        };
    }
}
