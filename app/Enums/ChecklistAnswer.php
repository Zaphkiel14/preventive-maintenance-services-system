<?php

namespace App\Enums;

/**
 * The fixed answers of checklist items with choices. Number and text items hold free input instead.
 */
enum ChecklistAnswer: string
{
    case Pass = 'pass';
    case Fail = 'fail';
    case Yes = 'yes';
    case No = 'no';
    case Functional = 'functional';
    case NonFunctional = 'non_functional';
    case NeedsReplacement = 'needs_replacement';
    case Done = 'done';
    case NotDone = 'not_done';
    case NotApplicable = 'not_applicable';

    public function label(): string
    {
        return match ($this) {
            self::Pass => 'Pass',
            self::Fail => 'Fail',
            self::Yes => 'Yes',
            self::No => 'No',
            self::Functional => 'Functional',
            self::NonFunctional => 'Non-functional',
            self::NeedsReplacement => 'Needs replacement',
            self::Done => 'Done',
            self::NotDone => 'Not done',
            self::NotApplicable => 'N/A',
        };
    }

    /** The mark printed on the document. */
    public function symbol(): string
    {
        return match ($this) {
            self::Pass, self::Yes, self::Functional, self::Done => '✓',
            self::Fail, self::No, self::NonFunctional, self::NotDone => 'X',
            self::NeedsReplacement => 'NR',
            self::NotApplicable => 'N/A',
        };
    }

    /** The <flux:badge> colour. */
    public function color(): string
    {
        return match ($this) {
            self::NeedsReplacement => 'amber',
            self::NotApplicable => 'zinc',
            default => $this->isPassing() ? 'green' : 'red',
        };
    }

    /** True when passed, false when failed, null when the item does not apply. */
    public function isPassing(): ?bool
    {
        return match ($this) {
            self::Pass, self::Yes, self::Functional, self::Done => true,
            self::Fail, self::No, self::NonFunctional, self::NeedsReplacement, self::NotDone => false,
            self::NotApplicable => null,
        };
    }

    /**
     * The answers that report a problem with the equipment. "Not done" is unfinished work, not a fault.
     *
     * @return list<ChecklistAnswer>
     */
    public static function problems(): array
    {
        return [self::Fail, self::No, self::NonFunctional, self::NeedsReplacement];
    }

    /** The answer of an item in good order; null for number and text, which are typed. */
    public static function good(ChecklistResponseType $type): ?self
    {
        return match ($type) {
            ChecklistResponseType::PassFail => self::Pass,
            ChecklistResponseType::YesNo => self::Yes,
            ChecklistResponseType::ComponentStatus => self::Functional,
            ChecklistResponseType::TaskDone => self::Done,
            ChecklistResponseType::Number, ChecklistResponseType::Text => null,
        };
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
            ChecklistResponseType::ComponentStatus => [self::Functional, self::NonFunctional, self::NeedsReplacement, self::NotApplicable],
            ChecklistResponseType::TaskDone => [self::Done, self::NotDone, self::NotApplicable],
            ChecklistResponseType::Number, ChecklistResponseType::Text => [],
        };
    }
}
