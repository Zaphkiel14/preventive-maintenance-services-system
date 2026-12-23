<?php

namespace App\Enums;

/**
 * What an account may do: the role filter of the users page.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Staff => 'Staff',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::Admin => 'indigo',
            self::Staff => 'zinc',
        };
    }
}
