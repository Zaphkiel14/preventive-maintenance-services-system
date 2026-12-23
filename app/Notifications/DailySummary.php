<?php

namespace App\Notifications;

use App\Models\MaintenanceVisits;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Ramsey\Uuid\Uuid;

/**
 * The morning notice: a person's visits for today, tomorrow and missed; administrators also the overdue equipment and
 * the rejected registrations. One per person per day, since the id comes from both.
 */
class DailySummary extends Reminder
{
    /** Visits named under each count. */
    private const NAMED = 3;

    /**
     * @param  list<array{date: string, office: string}>  $visits  missed, today's and tomorrow's, oldest first
     */
    public function __construct(
        public string $date,
        public array $visits,
        public int $overdue = 0,
        public int $rejected = 0,
    ) {}

    /**
     * @param  Collection<int, MaintenanceVisits>  $visits
     */
    public static function for(int $userId, CarbonImmutable $day, Collection $visits, int $overdue, int $rejected): self
    {
        $summary = new self($day->toDateString(), array_values($visits->map(fn (MaintenanceVisits $visit): array => [
            'date' => $visit->visit_on->toDateString(),
            'office' => $visit->location ?? 'No office recorded',
        ])->all()), $overdue, $rejected);

        $summary->id = Uuid::uuid5(Uuid::NAMESPACE_URL, "pmss:daily-summary:{$userId}:{$day->toDateString()}")->toString();

        return $summary;
    }

    public function isEmpty(): bool
    {
        return $this->visits === [] && $this->overdue === 0 && $this->rejected === 0;
    }

    public function title(): string
    {
        return __('Your summary for :date', ['date' => CarbonImmutable::parse($this->date)->format('M j')]);
    }

    public function lines(): array
    {
        $tomorrow = CarbonImmutable::parse($this->date)->addDay()->toDateString();
        $groups = [
            'Visits today' => array_filter($this->visits, fn (array $visit): bool => $visit['date'] === $this->date),
            'Visits tomorrow' => array_filter($this->visits, fn (array $visit): bool => $visit['date'] === $tomorrow),
            'Missed visits' => array_filter($this->visits, fn (array $visit): bool => $visit['date'] < $this->date),
        ];
        $lines = [];

        foreach ($groups as $label => $visits) {
            if ($visits === []) {
                continue;
            }

            $named = array_map(fn (array $visit): string => $visit['office'].' ('.CarbonImmutable::parse($visit['date'])->format('M j').')', array_slice($visits, 0, self::NAMED));
            $more = count($visits) - count($named);

            $lines[] = $label.': '.count($visits).' – '.implode(', ', $named).($more > 0 ? " and {$more} more" : '');
        }

        if ($this->overdue > 0) {
            $lines[] = 'Overdue equipment: '.number_format($this->overdue);
        }

        if ($this->rejected > 0) {
            $lines[] = 'Registrations rejected by IMS: '.number_format($this->rejected);
        }

        return $lines === [] ? [__('Nothing needs your attention.')] : $lines;
    }

    /** The most pressing of what it reports: today, tomorrow, the oldest missed visit, then the administrator's lists. */
    public function link(): array
    {
        $tomorrow = CarbonImmutable::parse($this->date)->addDay()->toDateString();
        $dates = array_column($this->visits, 'date');
        $day = in_array($this->date, $dates, true) ? $this->date : (in_array($tomorrow, $dates, true) ? $tomorrow : ($dates[0] ?? null));

        return match (true) {
            $day !== null => ['route' => 'schedule.index', 'params' => ['day' => $day, 'mine' => '1']],
            $this->overdue > 0 => ['route' => 'maintenance.index', 'params' => ['status' => 'overdue']],
            $this->rejected > 0 => ['route' => 'devices.index', 'params' => ['source' => 'unregistered']],
            default => ['route' => 'schedule.index', 'params' => []],
        };
    }
}
