<?php

namespace App\Enums;

/**
 * Where a planned visit stands. Worked out from its day and its devices, never stored.
 */
enum MaintenanceVisitStatus: string
{
    case Planned = 'planned';
    case Missed = 'missed';
    case Done = 'done';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Planned',
            self::Missed => 'Missed',
            self::Done => 'Done',
            self::Closed => 'No longer serviceable',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::Planned => 'blue',
            self::Missed => 'red',
            self::Done => 'green',
            self::Closed => 'zinc',
        };
    }
}
