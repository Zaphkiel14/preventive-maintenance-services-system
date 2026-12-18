<?php

namespace App\Enums;

/**
 * Where a device stands in being registered with the IMS.
 */
enum RegistrationStatus: string
{
    case NotRequired = 'not_required';
    case Pending = 'pending';
    case Submitted = 'submitted';
    case Linked = 'linked';
    case Rejected = 'rejected';
    /** A request IMS refused as invalid or duplicate (never sent on). Only used on requests, never on a device. */
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::NotRequired => 'Not required',
            self::Pending => 'Pending',
            self::Submitted => 'Submitted to IMS',
            self::Linked => 'Linked',
            self::Rejected => 'Rejected',
            self::Failed => 'Failed',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::NotRequired => 'zinc',
            self::Pending => 'amber',
            self::Submitted => 'blue',
            self::Linked => 'green',
            self::Rejected => 'red',
            self::Failed => 'red',
        };
    }
}
