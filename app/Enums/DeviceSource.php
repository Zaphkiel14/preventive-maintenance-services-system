<?php

namespace App\Enums;

/**
 * Where a device record comes from.
 */
enum DeviceSource: string
{
    case Ims = 'ims';
    case Unregistered = 'unregistered';

    public function label(): string
    {
        return match ($this) {
            self::Ims => 'In IMS',
            self::Unregistered => 'Not in IMS',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::Ims => 'green',
            self::Unregistered => 'amber',
        };
    }
}
