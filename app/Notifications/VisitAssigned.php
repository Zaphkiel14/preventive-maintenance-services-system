<?php

namespace App\Notifications;

use App\Models\MaintenanceVisits;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Someone else gave you a visit, or several at once.
 */
class VisitAssigned extends Reminder
{
    public function __construct(
        public string $from,
        public int $count,
        public ?string $date,
        public string $office = '',
        public string $note = '',
    ) {}

    /**
     * Tell the receiver, unless they did it themselves. Call after the change is committed; a failure is reported and
     * never reaches the caller.
     *
     * @param  Collection<int, MaintenanceVisits>  $visits
     */
    public static function tell(User $receiver, User $actor, Collection $visits): void
    {
        $first = $visits->sortBy('visit_on')->first();

        if ($first === null || $receiver->is($actor)) {
            return;
        }

        $one = $visits->count() === 1;

        rescue(fn () => $receiver->notify(new self(
            $actor->name,
            $visits->count(),
            $one ? $first->visit_on->toDateString() : null,
            $one ? ($first->location ?? 'No office recorded') : '',
            $one ? (string) $first->note : '',
        )));
    }

    public function title(): string
    {
        return $this->count === 1 ? __('A visit was assigned to you') : __(':count visits were assigned to you', ['count' => $this->count]);
    }

    public function lines(): array
    {
        if ($this->date === null) {
            return ["{$this->from} handed them to you."];
        }

        $lines = [$this->office.', '.date('M j, Y', (int) strtotime($this->date))." – from {$this->from}"];

        if ($this->note !== '') {
            $lines[] = "Note: {$this->note}";
        }

        return $lines;
    }

    public function link(): array
    {
        return ['route' => 'schedule.index', 'params' => ['mine' => '1', ...($this->date === null ? [] : ['day' => $this->date])]];
    }
}
