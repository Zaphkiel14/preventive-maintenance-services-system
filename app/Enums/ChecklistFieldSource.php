<?php

namespace App\Enums;

/**
 * Where a header field on a checklist gets its value.
 */
enum ChecklistFieldSource: string
{
    case Text = 'text';
    case DeviceModel = 'device_model';
    case DeviceSerial = 'device_serial';
    case StartedAt = 'started_at';
    case FinishedAt = 'finished_at';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Typed on the log',
            self::DeviceModel => 'Device model',
            self::DeviceSerial => 'Device serial number',
            self::StartedAt => 'Date & time started',
            self::FinishedAt => 'Date & time finished',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::Text => 'zinc',
            self::DeviceModel, self::DeviceSerial => 'blue',
            self::StartedAt, self::FinishedAt => 'amber',
        };
    }

    /** True when the value is stored on the log field itself; the two times live on the log. */
    public function isStored(): bool
    {
        return $this !== self::StartedAt && $this !== self::FinishedAt;
    }
}
