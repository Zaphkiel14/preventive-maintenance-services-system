<?php

namespace App\Enums;

/**
 * The status choices on the devices list filter.
 */
enum DeviceStatusFilter: string
{
    case Loggable = 'loggable';
    case NeedsClassification = 'needs_classification';
    case Due = 'due';
    case ReadOnly = 'read_only';

    public function label(): string
    {
        return match ($this) {
            self::Loggable => 'Ready for maintenance',
            self::NeedsClassification => 'Needs classification',
            self::Due => 'Due or overdue',
            self::ReadOnly => 'Read-only (returned, transferred, disposed)',
        };
    }
}
