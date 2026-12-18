<?php

namespace App\Enums;

/**
 * Whether a maintenance log is still being filled in.
 */
enum MaintenanceLogStatus: string
{
    case Draft = 'draft';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Completed => 'Completed',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::Draft => 'amber',
            self::Completed => 'green',
        };
    }
}
