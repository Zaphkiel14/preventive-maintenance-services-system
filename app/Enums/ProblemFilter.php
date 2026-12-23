<?php

namespace App\Enums;

/**
 * The tabs of the Problems page.
 */
enum ProblemFilter: string
{
    /** Equipment whose latest completed maintenance found a failed item or one to replace. */
    case Parts = 'parts';
    /** Maintenance set aside with a reason. */
    case Pending = 'pending';
    /** Equipment its latest completed maintenance left unserviceable. */
    case Unserviceable = 'unserviceable';
    /** Parts recorded on completed maintenance. */
    case PartsUsed = 'parts_used';

    public function label(): string
    {
        return match ($this) {
            self::Parts => 'Failed or needs replacement',
            self::Pending => 'Pending',
            self::Unserviceable => 'Unserviceable',
            self::PartsUsed => 'Parts used',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::Parts => 'amber',
            self::Pending => 'orange',
            self::Unserviceable => 'red',
            self::PartsUsed => 'blue',
        };
    }
}
