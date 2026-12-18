<?php

namespace App\Enums;

/**
 * The kind of action taken on a device during maintenance.
 */
enum MaintenanceActionType: string
{
    case Cleaned = 'cleaned';
    case PartReplaced = 'part_replaced';
    case SoftwareUpdated = 'software_updated';
    case Repaired = 'repaired';
    case Escalated = 'escalated';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cleaned => 'Cleaned',
            self::PartReplaced => 'Part replaced',
            self::SoftwareUpdated => 'Software updated',
            self::Repaired => 'Repaired',
            self::Escalated => 'Escalated',
            self::Other => 'Other',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::Cleaned => 'blue',
            self::PartReplaced => 'amber',
            self::SoftwareUpdated => 'cyan',
            self::Repaired => 'green',
            self::Escalated => 'red',
            self::Other => 'zinc',
        };
    }
}
