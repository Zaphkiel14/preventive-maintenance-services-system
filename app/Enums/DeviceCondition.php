<?php

namespace App\Enums;

/**
 * The condition a device is left in after maintenance.
 */
enum DeviceCondition: string
{
    case Serviceable = 'serviceable';
    case NeedsRepair = 'needs_repair';
    case Unserviceable = 'unserviceable';

    public function label(): string
    {
        return match ($this) {
            self::Serviceable => 'Serviceable',
            self::NeedsRepair => 'Needs repair',
            self::Unserviceable => 'Unserviceable',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::Serviceable => 'green',
            self::NeedsRepair => 'amber',
            self::Unserviceable => 'red',
        };
    }
}
