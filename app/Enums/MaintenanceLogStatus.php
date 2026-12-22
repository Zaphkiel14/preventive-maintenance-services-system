<?php

namespace App\Enums;

/**
 * Where a maintenance log stands: being filled in, waiting on something, finished, or called off. Completed and
 * cancelled are final.
 */
enum MaintenanceLogStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /** Still unfinished, so its performer can change it. */
    public function isOpen(): bool
    {
        return $this === self::Draft || $this === self::Pending;
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'In progress',
            self::Pending => 'Pending',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::Draft => 'amber',
            self::Pending => 'orange',
            self::Completed => 'green',
            self::Cancelled => 'zinc',
        };
    }
}
