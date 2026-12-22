<?php

namespace App\Enums;

/**
 * Common reasons a maintenance is left pending, offered as one-click text for the reason field.
 */
enum PendingReasonPreset: string
{
    case InUse = 'in_use';
    case CustodianUnavailable = 'custodian_unavailable';
    case OfficeClosed = 'office_closed';
    case NotLocated = 'not_located';
    case AwaitingParts = 'awaiting_parts';
    case NeedsRepair = 'needs_repair';
    case NoPower = 'no_power';
    case NoUtilities = 'no_utilities';
    case OutForRepair = 'out_for_repair';

    /** The full sentence written into the reason field. */
    public function label(): string
    {
        return match ($this) {
            self::InUse => 'The device is in use by the end user.',
            self::CustodianUnavailable => 'The custodian is not available.',
            self::OfficeClosed => 'The office is closed.',
            self::NotLocated => 'The unit could not be located.',
            self::AwaitingParts => 'Waiting for replacement parts.',
            self::NeedsRepair => 'The unit needs repair before maintenance can continue.',
            self::NoPower => 'The unit does not power on.',
            self::NoUtilities => 'There is no power or network at the location.',
            self::OutForRepair => 'The unit is out for repair.',
        };
    }

    public function color(): string
    {
        return 'zinc';
    }
}
