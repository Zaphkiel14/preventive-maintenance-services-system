<?php

namespace App\Enums;

/**
 * Which half of the printed page a section or header field sits in.
 */
enum PrintColumn: string
{
    case Left = 'left';
    case Right = 'right';

    public function label(): string
    {
        return match ($this) {
            self::Left => 'Left column',
            self::Right => 'Right column',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return 'zinc';
    }
}
