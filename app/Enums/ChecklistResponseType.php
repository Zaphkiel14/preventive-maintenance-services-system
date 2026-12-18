<?php

namespace App\Enums;

/**
 * The kind of answer a checklist item takes.
 */
enum ChecklistResponseType: string
{
    case PassFail = 'pass_fail';
    case YesNo = 'yes_no';
    case Number = 'number';
    case Text = 'text';

    public function label(): string
    {
        return match ($this) {
            self::PassFail => 'Pass / Fail',
            self::YesNo => 'Yes / No',
            self::Number => 'Number',
            self::Text => 'Text',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::PassFail => 'green',
            self::YesNo => 'blue',
            self::Number => 'amber',
            self::Text => 'zinc',
        };
    }
}
