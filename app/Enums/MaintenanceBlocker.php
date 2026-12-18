<?php

namespace App\Enums;

/**
 * Why maintenance cannot be logged on a device right now.
 */
enum MaintenanceBlocker: string
{
    case NotActive = 'not_active';
    case NeedsClassification = 'needs_classification';
    case InactiveType = 'inactive_type';
    case NoChecklist = 'no_checklist';

    /** A message for the technician. */
    public function label(): string
    {
        return match ($this) {
            self::NotActive => 'This equipment is no longer active in IMS, so it is read-only.',
            self::NeedsClassification => 'This equipment has no equipment type yet. Map its IMS item to a type first.',
            self::InactiveType => 'The equipment type of this device is inactive.',
            self::NoChecklist => 'There is no active checklist for this equipment type yet.',
        };
    }
}
