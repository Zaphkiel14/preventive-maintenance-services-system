<?php

namespace App\Enums;

/**
 * Where a unit of equipment stands against the dates of a report. Each unit has exactly one.
 */
enum CoverageStatus: string
{
    case Serviced = 'serviced';
    case ServicedOtherTime = 'serviced_other_time';
    case NeverServiced = 'never_serviced';

    public function label(): string
    {
        return match ($this) {
            self::Serviced => 'Serviced in these dates',
            self::ServicedOtherTime => 'Serviced at another time',
            self::NeverServiced => 'Never serviced',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::Serviced => 'green',
            self::ServicedOtherTime => 'zinc',
            self::NeverServiced => 'blue',
        };
    }
}
