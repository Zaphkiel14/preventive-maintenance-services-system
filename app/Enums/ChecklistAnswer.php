<?php

namespace App\Enums;

/**
 * The fixed answers of pass/fail and yes/no checklist items. Number and text items hold free input instead.
 */
enum ChecklistAnswer: string
{
    case Pass = 'pass';
    case Fail = 'fail';
    case Yes = 'yes';
    case No = 'no';

    public function label(): string
    {
        return match ($this) {
            self::Pass => 'Pass',
            self::Fail => 'Fail',
            self::Yes => 'Yes',
            self::No => 'No',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return $this->isPassing() ? 'green' : 'red';
    }

    /** Pass and Yes count as passed; Fail and No as failed. */
    public function isPassing(): bool
    {
        return $this === self::Pass || $this === self::Yes;
    }

    /**
     * The answers a response type accepts (empty for number and text).
     *
     * @return list<ChecklistAnswer>
     */
    public static function forType(ChecklistResponseType $type): array
    {
        return match ($type) {
            ChecklistResponseType::PassFail => [self::Pass, self::Fail],
            ChecklistResponseType::YesNo => [self::Yes, self::No],
            ChecklistResponseType::Number, ChecklistResponseType::Text => [],
        };
    }
}
