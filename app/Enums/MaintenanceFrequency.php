<?php

namespace App\Enums;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * How often a device type is serviced.
 */
enum MaintenanceFrequency: string
{
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case SemiAnnual = 'semi_annual';
    case Annual = 'annual';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Monthly',
            self::Quarterly => 'Quarterly',
            self::SemiAnnual => 'Every 6 months',
            self::Annual => 'Yearly',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::Monthly => 'blue',
            self::Quarterly => 'cyan',
            self::SemiAnnual => 'indigo',
            self::Annual => 'violet',
        };
    }

    /** How many months apart two services are. */
    public function months(): int
    {
        return match ($this) {
            self::Monthly => 1,
            self::Quarterly => 3,
            self::SemiAnnual => 6,
            self::Annual => 12,
        };
    }

    /** The date one interval after $date (no month overflow: 31 Jan + 1 month is 28/29 Feb). */
    public function addTo(DateTimeInterface $date): CarbonImmutable
    {
        return CarbonImmutable::instance($date)->addMonthsNoOverflow($this->months());
    }
}
