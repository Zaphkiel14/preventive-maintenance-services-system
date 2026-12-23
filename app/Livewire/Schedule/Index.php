<?php

namespace App\Livewire\Schedule;

use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceVisits;
use App\Services\MaintenanceCalendar;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The maintenance calendar: a month of due dates, planned visits and finished work, and one day's detail (modal
 * `schedule-day`).
 *
 * @property-read list<list<array{date: string, inMonth: bool, isToday: bool, overdue: int, due: int, planned: int, done: int, expected: int}>> $weeks
 */
#[Title('Schedule')]
class Index extends Component
{
    use WithPagination;

    private const MONTHS_BACK = 24;

    private const MONTHS_AHEAD = 12;

    private const MONTH_VISIT_LIMIT = 10;

    private const MONTH_OFFICE_LIMIT = 8;

    /** Y-m. */
    #[Url]
    public string $month = '';

    /** The chosen day (Y-m-d), or '' for none. */
    #[Url]
    public string $day = '';

    #[Url]
    public string $location = '';

    /** Resolved equipment type id, or '' for all. */
    #[Url]
    public string $equipmentTypeId = '';

    /** Show only my own visits. */
    #[Url]
    public bool $mine = false;

    public function mount(): void
    {
        $this->day = $this->validDay($this->day);

        if ($this->month === '' && $this->day !== '') {
            $this->month = substr($this->day, 0, 7);
        }

        $this->month = $this->validMonth($this->month);

        if ($this->day !== '') {
            Flux::modal('schedule-day')->show();
        }

        if (request()->boolean('plan')) {
            $this->dispatch('edit-visit', date: $this->day === '' ? null : $this->day);
        }
    }

    public function updated(string $property): void
    {
        if ($property === 'month') {
            $this->month = $this->validMonth($this->month);
        }

        if ($property === 'day') {
            $this->day = $this->validDay($this->day);
        }

        $this->resetPage('dayPage');
    }

    public function previousMonth(): void
    {
        $this->showMonth($this->firstOfMonth()->subMonth());
    }

    public function nextMonth(): void
    {
        $this->showMonth($this->firstOfMonth()->addMonth());
    }

    public function goToToday(): void
    {
        $this->showMonth(CarbonImmutable::today());
    }

    public function openDay(string $date): void
    {
        $this->day = $this->validDay($date);
        $this->resetPage('dayPage');

        if ($this->day !== '') {
            Flux::modal('schedule-day')->show();
        }
    }

    public function closeDay(): void
    {
        $this->day = '';
        $this->resetPage('dayPage');
        Flux::modal('schedule-day')->close();
    }

    public function removeVisit(int $id): void
    {
        $visit = MaintenanceVisits::query()->findOrFail($id);
        $user = Auth::user();

        abort_unless($user !== null && $visit->canBeChangedBy($user), 403);
        // Fully serviced visits are history: there is nothing left to drop.
        abort_if($visit->deviceCount() > 0 && $visit->doneCount() === $visit->deviceCount(), 403);

        $visit->remove();
        $this->refreshCalendar();
        Flux::toast(variant: 'success', text: __('Visit removed.'));
    }

    #[On('visit-saved')]
    public function refreshCalendar(): void
    {
        unset($this->canGoBack, $this->canGoForward, $this->weeks, $this->visits, $this->dayDevices, $this->dayCounts);
        unset($this->monthSummary, $this->monthVisits, $this->monthVisitsTotal, $this->monthOffices);
    }

    #[Computed]
    public function canGoBack(): bool
    {
        return $this->firstOfMonth()->greaterThan($this->earliestMonth());
    }

    #[Computed]
    public function canGoForward(): bool
    {
        return $this->firstOfMonth()->lessThan($this->latestMonth());
    }

    /**
     * The month as rows of seven days, Sunday first, padded with the neighbouring months.
     *
     * @return list<list<array{date: string, inMonth: bool, isToday: bool, overdue: int, due: int, planned: int, done: int, expected: int}>>
     */
    #[Computed]
    public function weeks(): array
    {
        $first = $this->firstOfMonth();
        $counts = app(MaintenanceCalendar::class)->counts(
            $first->startOfWeek(CarbonInterface::SUNDAY),
            $first->endOfMonth()->endOfWeek(CarbonInterface::SATURDAY),
            $this->filters(),
        );
        $today = CarbonImmutable::today()->toDateString();
        $days = [];

        foreach ($counts as $date => $totals) {
            $days[] = ['date' => $date, 'inMonth' => str_starts_with($date, $this->month), 'isToday' => $date === $today, ...$totals];
        }

        return array_chunk($days, 7);
    }

    /**
     * @return array{overdue: int, due: int, planned: int, done: int, expected: int}
     */
    #[Computed]
    public function dayCounts(): array
    {
        $day = $this->chosenDay();

        if ($day === null) {
            return ['overdue' => 0, 'due' => 0, 'planned' => 0, 'done' => 0, 'expected' => 0];
        }

        return app(MaintenanceCalendar::class)->counts($day, $day, $this->filters())[$day->toDateString()];
    }

    /**
     * The visits of the chosen day. Loaded: assignee, visitDevices.maintenanceLog and visitDevices.device with its
     * equipmentType, itemTypeMapping.equipmentType and openLog.performer.
     *
     * @return Collection<int, MaintenanceVisits>
     */
    #[Computed]
    public function visits(): Collection
    {
        $day = $this->chosenDay();

        if ($day === null) {
            return new Collection;
        }

        return $this->visitQuery()
            ->whereDate('visit_on', $day)
            ->with([
                'assignee',
                'visitDevices.maintenanceLog',
                'visitDevices.device.equipmentType',
                'visitDevices.device.itemTypeMapping.equipmentType',
                'visitDevices.device.openLog.performer',
            ])
            ->orderBy('location')
            ->orderBy('id')
            ->get();
    }

    /**
     * The month in view as totals of its own days; the padding days are left out.
     *
     * @return array{overdue: int, due: int, planned: int, done: int, expected: int}
     */
    #[Computed]
    public function monthSummary(): array
    {
        $summary = ['overdue' => 0, 'due' => 0, 'planned' => 0, 'done' => 0, 'expected' => 0];

        foreach ($this->weeks as $week) {
            foreach ($week as $day) {
                if (! $day['inMonth']) {
                    continue;
                }

                foreach (array_keys($summary) as $key) {
                    $summary[$key] += $day[$key];
                }
            }
        }

        return $summary;
    }

    /**
     * Up to ten visits of the month with work left, soonest first. Loaded: assignee and visitDevices.device.
     *
     * @return Collection<int, MaintenanceVisits>
     */
    #[Computed]
    public function monthVisits(): Collection
    {
        return $this->monthVisitQuery()
            ->with(['assignee', 'visitDevices.device'])
            ->orderBy('visit_on')
            ->orderBy('id')
            ->limit(self::MONTH_VISIT_LIMIT)
            ->get();
    }

    #[Computed]
    public function monthVisitsTotal(): int
    {
        return $this->monthVisitQuery()->count();
    }

    /**
     * The offices with the most equipment outstanding in the month; see MaintenanceCalendar::officeCounts().
     *
     * @return list<array{office: string, value: string, overdue: int, due: int}>
     */
    #[Computed]
    public function monthOffices(): array
    {
        $first = $this->firstOfMonth();

        return app(MaintenanceCalendar::class)->officeCounts($first, $first->endOfMonth(), $this->filters(), self::MONTH_OFFICE_LIMIT);
    }

    /**
     * One page of the devices due or serviced on the chosen day; see MaintenanceCalendar::dayDevices().
     *
     * @return LengthAwarePaginator<int, Devices>
     */
    #[Computed]
    public function dayDevices(): LengthAwarePaginator
    {
        $day = $this->chosenDay();

        if ($day === null) {
            return Devices::query()->whereRaw('1 = 0')->paginate(20, pageName: 'dayPage');
        }

        return app(MaintenanceCalendar::class)->dayDevices($day, $this->filters())->paginate(20, pageName: 'dayPage');
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function locations(): array
    {
        return array_values(Devices::query()->workList()->whereNotNull('location')->where('location', '!=', '')->distinct()->orderBy('location')
            ->pluck('location')->map(fn (mixed $location): string => (string) $location)->all());
    }

    /**
     * @return Collection<int, EquipmentTypes>
     */
    #[Computed]
    public function equipmentTypes(): Collection
    {
        return EquipmentTypes::query()->orderBy('name')->get();
    }

    public function render(): View
    {
        return view('livewire.schedule.index');
    }

    /**
     * @return array{location: string, equipmentTypeId: string, assignedTo: int|null}
     */
    private function filters(): array
    {
        return [
            'location' => $this->location,
            'equipmentTypeId' => $this->equipmentTypeId,
            'assignedTo' => $this->mine ? (int) Auth::id() : null,
        ];
    }

    /** @return Builder<MaintenanceVisits> */
    private function visitQuery(): Builder
    {
        return MaintenanceVisits::query()
            ->when($this->mine, fn (Builder $query) => $query->where('assigned_to', Auth::id()))
            ->when($this->location !== '', fn (Builder $query) => $query->where('location', $this->location))
            ->when($this->equipmentTypeId !== '', fn (Builder $query) => $query->whereHas(
                'visitDevices.device',
                fn (Builder $device) => $device->ofResolvedType((int) $this->equipmentTypeId),
            ));
    }

    /** @return Builder<MaintenanceVisits> */
    private function monthVisitQuery(): Builder
    {
        $first = $this->firstOfMonth();

        return $this->visitQuery()
            ->open()
            ->whereDate('visit_on', '>=', $first)
            ->whereDate('visit_on', '<=', $first->endOfMonth());
    }

    private function showMonth(CarbonImmutable $month): void
    {
        // Stepping past either end stays there.
        $this->month = $month->startOfMonth()->max($this->earliestMonth())->min($this->latestMonth())->format('Y-m');
        $this->day = '';
        $this->resetPage('dayPage');
        $this->refreshCalendar();
    }

    private function firstOfMonth(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validMonth($this->month).'-01')->startOfDay();
    }

    private function earliestMonth(): CarbonImmutable
    {
        return CarbonImmutable::today()->startOfMonth()->subMonths(self::MONTHS_BACK);
    }

    private function latestMonth(): CarbonImmutable
    {
        return CarbonImmutable::today()->startOfMonth()->addMonths(self::MONTHS_AHEAD);
    }

    /** $month when it is a month within range, else the current one. */
    private function validMonth(string $month): string
    {
        $valid = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1
            && $month >= $this->earliestMonth()->format('Y-m')
            && $month <= $this->latestMonth()->format('Y-m');

        return $valid ? $month : CarbonImmutable::today()->format('Y-m');
    }

    /** '' for none, $day when it is a date within range, else today. */
    private function validDay(string $day): string
    {
        if ($day === '') {
            return '';
        }

        $valid = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $day, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
            && $day >= $this->earliestMonth()->toDateString()
            && $day <= $this->latestMonth()->endOfMonth()->toDateString();

        return $valid ? $day : CarbonImmutable::today()->toDateString();
    }

    private function chosenDay(): ?CarbonImmutable
    {
        $day = $this->validDay($this->day);

        return $day === '' ? null : CarbonImmutable::parse($day)->startOfDay();
    }
}
