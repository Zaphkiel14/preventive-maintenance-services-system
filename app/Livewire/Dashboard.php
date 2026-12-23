<?php

namespace App\Livewire;

use App\Enums\DeviceStatusFilter;
use App\Enums\MaintenanceWorkFilter;
use App\Enums\RegistrationStatus;
use App\Livewire\Concerns\FiltersByOfficeAndType;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\MaintenanceVisits;
use App\Services\MaintenanceCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * What needs attention now and whether the work is keeping up. The office and equipment type filters narrow the figures
 * and carry into the links; my open work and visits, and the setup gaps, are never filtered. The view's islands need
 * `always: true` so that they follow a filter change.
 *
 * @property-read bool $hasFilters
 */
#[Title('Dashboard')]
class Dashboard extends Component
{
    use FiltersByOfficeAndType;

    /** Rows shown in the list sections. */
    public const LIST_LIMIT = 6;

    public function clearFilters(): void
    {
        $this->reset('location', 'equipmentTypeId');
    }

    #[Computed]
    public function hasFilters(): bool
    {
        return $this->location !== '' || $this->equipmentTypeId !== '';
    }

    /** The maintenance tab for $filter, under the same filters. */
    public function maintenanceUrl(MaintenanceWorkFilter $filter): string
    {
        return route('maintenance.index', ['status' => $filter->value, ...$this->filterQuery()]);
    }

    /**
     * @return list<array{label: string, value: int, note: string, icon: string, tone: string, href: string}>
     */
    #[Computed]
    public function tiles(): array
    {
        $tiles = [
            [MaintenanceWorkFilter::Overdue, __('Overdue'), __('past their due date'), 'exclamation-triangle'],
            [MaintenanceWorkFilter::DueSoon, __('Due in :days days', ['days' => MaintenanceWorkFilter::DUE_SOON_DAYS]), __('coming up, today included'), 'calendar-days'],
            [MaintenanceWorkFilter::InProgress, __('In progress'), __('being serviced now'), 'wrench-screwdriver'],
            [MaintenanceWorkFilter::Pending, __('Pending'), __('set aside, waiting'), 'pause-circle'],
        ];

        return array_map(fn (array $tile): array => [
            'label' => $tile[1],
            'value' => $this->countOf($tile[0]),
            'note' => $tile[2],
            'icon' => $tile[3],
            'tone' => $tile[0]->color(),
            'href' => $this->maintenanceUrl($tile[0]),
        ], $tiles);
    }

    /**
     * My unfinished maintenance, newest first. Loaded: device.
     *
     * @return Collection<int, MaintenanceLogs>
     */
    #[Computed]
    public function myLogs(): Collection
    {
        return MaintenanceLogs::query()->open()->where('performed_by', Auth::id())->with('device')->latest('id')->get();
    }

    /**
     * My visits for today or missed, oldest first. Loaded: visitDevices.device.
     *
     * @return Collection<int, MaintenanceVisits>
     */
    #[Computed]
    public function myVisits(): Collection
    {
        return MaintenanceVisits::query()->open()
            ->where('assigned_to', Auth::id())
            ->whereDate('visit_on', '<=', today())
            ->with('visitDevices.device')
            ->orderBy('visit_on')
            ->orderBy('id')
            ->get();
    }

    /**
     * The most overdue devices. Loaded: equipmentType, itemTypeMapping.equipmentType, openLog.performer.
     *
     * @return Collection<int, Devices>
     */
    #[Computed]
    public function needsAttention(): Collection
    {
        return $this->workList()->withWorkStatus(MaintenanceWorkFilter::Overdue)
            ->with(['equipmentType', 'itemTypeMapping.equipmentType', 'openLog.performer'])
            ->orderBy('next_maintenance_due_on')
            ->orderBy('id')
            ->limit(self::LIST_LIMIT)
            ->get();
    }

    /**
     * Today and the six days after.
     *
     * @return list<array{date: string, due: int, planned: int, href: string}>
     */
    #[Computed]
    public function nextSevenDays(): array
    {
        $today = CarbonImmutable::today();
        $days = [];

        foreach (app(MaintenanceCalendar::class)->counts($today, $today->addDays(6), ['location' => $this->location, 'equipmentTypeId' => $this->equipmentTypeId, 'assignedTo' => null]) as $date => $counts) {
            $days[] = ['date' => $date, 'due' => $counts['due'], 'planned' => $counts['planned'], 'href' => route('schedule.index', ['day' => $date, ...$this->filterQuery()])];
        }

        return $days;
    }

    /**
     * Every serviceable device with a due date, split by how close it is.
     *
     * @return list<array{label: string, value: int, tone: string}>
     */
    #[Computed]
    public function scheduleStatus(): array
    {
        $onSchedule = $this->workList()->serviceable()
            ->whereDate('next_maintenance_due_on', '>', today()->addDays(MaintenanceWorkFilter::DUE_SOON_DAYS))
            ->count();

        return [
            ['label' => __('Overdue'), 'value' => $this->countOf(MaintenanceWorkFilter::Overdue), 'tone' => 'red'],
            ['label' => __('Due in :days days', ['days' => MaintenanceWorkFilter::DUE_SOON_DAYS]), 'value' => $this->countOf(MaintenanceWorkFilter::DueSoon), 'tone' => 'amber'],
            ['label' => __('On schedule'), 'value' => $onSchedule, 'tone' => 'green'],
        ];
    }

    /**
     * Maintenance completed in each of the last 12 months, oldest first. `month` is the first day of the month.
     *
     * @return list<array{month: string, completed: int}>
     */
    #[Computed]
    public function completedPerMonth(): array
    {
        $first = CarbonImmutable::today()->startOfMonth()->subMonths(11);
        $months = [];

        for ($i = 0; $i < 12; $i++) {
            $months[$first->addMonths($i)->format('Y-m')] = 0;
        }

        $perDay = MaintenanceLogs::query()->completed()
            ->whereDate('performed_at', '>=', $first)
            // By the device's current office and type, as the calendar counts finished work.
            ->when($this->hasFilters, fn (Builder $query) => $query->whereIn('device_id', Devices::query()->inOfficeAndType($this->location, $this->equipmentTypeId)->select('devices.id')))
            ->toBase()
            ->selectRaw('date(performed_at) as day, count(*) as total')
            ->groupByRaw('date(performed_at)')
            ->pluck('total', 'day');

        foreach ($perDay as $day => $total) {
            $month = substr((string) $day, 0, 7);

            if (isset($months[$month])) {
                $months[$month] += (int) $total;
            }
        }

        $rows = [];

        foreach ($months as $month => $completed) {
            $rows[] = ['month' => "{$month}-01", 'completed' => $completed];
        }

        return $rows;
    }

    /**
     * The six offices with the most overdue devices.
     *
     * @return list<array{office: string, count: int, href: string}>
     */
    #[Computed]
    public function overdueByOffice(): array
    {
        return array_values($this->workList()->withWorkStatus(MaintenanceWorkFilter::Overdue)
            ->toBase()
            ->selectRaw("nullif(location, '') as office, count(*) as total")
            ->groupByRaw("nullif(location, '')")
            ->orderByDesc('total')
            ->orderBy('office')
            ->limit(self::LIST_LIMIT)
            ->get()
            ->map(fn (object $row): array => [
                'office' => $row->office ?? __('No office recorded'),
                'count' => (int) $row->total,
                // The list can't filter on "no office", so that row opens every overdue device.
                'href' => route('maintenance.index', [
                    'status' => MaintenanceWorkFilter::Overdue->value,
                    ...$this->filterQuery(),
                    ...($row->office === null ? [] : ['location' => $row->office]),
                ]),
            ])
            ->all());
    }

    /**
     * Setup gaps that keep equipment from being serviced; empty for anyone but an administrator.
     *
     * @return list<array{label: string, count: int, href: string}>
     */
    #[Computed]
    public function setupIssues(): array
    {
        if (! Gate::allows('manage-maintenance-setup')) {
            return [];
        }

        $issues = [
            [
                'label' => __('Devices without an equipment type'),
                'count' => Devices::query()->unclassified()->serviceable()->count(),
                'href' => route('devices.index', ['status' => DeviceStatusFilter::NeedsClassification->value]),
            ],
            [
                'label' => __('Equipment types without a checklist'),
                'count' => EquipmentTypes::query()->active()
                    ->whereDoesntHave('checklistTemplates', fn (Builder $template) => $template->where('is_active', true)->has('items'))
                    ->count(),
                'href' => route('checklist-templates.index'),
            ],
            [
                'label' => __('Registrations rejected by IMS'),
                'count' => Devices::query()->where('registration_status', RegistrationStatus::Rejected)->count(),
                'href' => route('devices.index', ['source' => 'unregistered']),
            ],
        ];

        return array_values(array_filter($issues, fn (array $issue): bool => $issue['count'] > 0));
    }

    public function render(): View
    {
        return view('livewire.dashboard');
    }

    /**
     * The work list under the filters.
     *
     * @return Builder<Devices>
     */
    private function workList(): Builder
    {
        return Devices::query()->workList()->inOfficeAndType($this->location, $this->equipmentTypeId);
    }

    /**
     * The set filters as query parameters, which the maintenance and schedule pages both read.
     *
     * @return array<string, string>
     */
    private function filterQuery(): array
    {
        return array_filter(['location' => $this->location, 'equipmentTypeId' => $this->equipmentTypeId], fn (string $value): bool => $value !== '');
    }

    /** As the matching tab of the maintenance page counts it. */
    private function countOf(MaintenanceWorkFilter $filter): int
    {
        return $this->workList()->withWorkStatus($filter)->count();
    }
}
