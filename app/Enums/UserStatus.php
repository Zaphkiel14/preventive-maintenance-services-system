<?php

namespace App\Enums;

/**
 * Whether an account can sign in.
 */
enum UserStatus: string
{
    case Active = 'active';
    case Deactivated = 'deactivated';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Deactivated => 'Deactivated',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::Active => 'green',
            self::Deactivated => 'zinc',
        };
    }
}
