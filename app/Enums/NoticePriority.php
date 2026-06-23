<?php

namespace App\Enums;

enum NoticePriority: string
{
    case URGENT = 'urgent';
    case HIGH = 'high';
    case NORMAL = 'normal';
    case LOW = 'low';

    public function getLabel(): string
    {
        return match($this) {
            self::URGENT => 'Urgent',
            self::HIGH => 'High',
            self::NORMAL => 'Normal',
            self::LOW => 'Low',
        };
    }

    public function getColor(): string
    {
        return match($this) {
            self::URGENT => 'danger',
            self::HIGH => 'warning',
            self::NORMAL => 'info',
            self::LOW => 'gray',
        };
    }
}
