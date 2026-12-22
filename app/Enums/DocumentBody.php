<?php

namespace App\Enums;

/**
 * The layout of a printed checklist. A new one needs a case here and its view.
 */
enum DocumentBody: string
{
    case ComputerMaintenanceLegacy = 'computer_maintenance_legacy';

    public function label(): string
    {
        return match ($this) {
            self::ComputerMaintenanceLegacy => 'Computer maintenance checklist (paper form)',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return 'blue';
    }

    /** The Blade view that prints it. */
    public function view(): string
    {
        return match ($this) {
            self::ComputerMaintenanceLegacy => 'pdf.computer-maintenance-checklist',
        };
    }
}
