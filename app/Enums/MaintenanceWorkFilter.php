<?php

namespace App\Enums;

/**
 * The tabs of the maintenance work list.
 */
enum MaintenanceWorkFilter: string
{
    case All = 'all';
    case Overdue = 'overdue';
    case DueSoon = 'due_soon';
    case NeverServiced = 'never_serviced';
    case InProgress = 'in_progress';
    case Pending = 'pending';

    /** How far ahead "due soon" looks, in days. */
    public const DUE_SOON_DAYS = 30;

    public function label(): string
    {
        return match ($this) {
            self::All => 'All',
            self::Overdue => 'Overdue',
            self::DueSoon => 'Due soon',
            self::NeverServiced => 'Never serviced',
            self::InProgress => 'In progress',
            self::Pending => 'Pending',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::All => 'zinc',
            self::Overdue => 'red',
            self::DueSoon => 'amber',
            self::NeverServiced => 'blue',
            self::InProgress => 'cyan',
            self::Pending => 'orange',
        };
    }
}
