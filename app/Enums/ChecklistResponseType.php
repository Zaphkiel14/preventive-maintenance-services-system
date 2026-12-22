<?php

namespace App\Enums;

/**
 * The kind of answer a checklist item takes.
 */
enum ChecklistResponseType: string
{
    case PassFail = 'pass_fail';
    case YesNo = 'yes_no';
    case ComponentStatus = 'component_status';
    case TaskDone = 'task_done';
    case Number = 'number';
    case Text = 'text';

    public function label(): string
    {
        return match ($this) {
            self::PassFail => 'Pass / Fail',
            self::YesNo => 'Yes / No',
            self::ComponentStatus => 'Component status',
            self::TaskDone => 'Task done',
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
            self::ComponentStatus => 'purple',
            self::TaskDone => 'teal',
            self::Number => 'amber',
            self::Text => 'zinc',
        };
    }

    /** True when the answer is picked from ChecklistAnswer::forType() rather than typed. */
    public function hasChoices(): bool
    {
        return $this !== self::Number && $this !== self::Text;
    }
}
