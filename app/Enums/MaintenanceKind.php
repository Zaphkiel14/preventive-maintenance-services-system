<?php

namespace App\Enums;

/**
 * Whether a maintenance is the periodic service or a follow-up to an earlier one.
 */
enum MaintenanceKind: string
{
    case Scheduled = 'scheduled';
    case FollowUp = 'follow_up';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::FollowUp => 'Follow-up',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::Scheduled => 'blue',
            self::FollowUp => 'violet',
        };
    }
}
