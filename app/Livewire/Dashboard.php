<?php

namespace App\Livewire;

use App\Enums\DeviceStatusFilter;
use App\Enums\MaintenanceWorkFilter;
use App\Enums\RegistrationStatus;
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
 * What needs attention now and whether the work is keeping up. The figures cover everyone's equipment; only the open work
 * and visits are the signed-in user's own.
 */
#[Title('Dashboard')]
class Dashboard extends Component
{
    /** Rows shown in the list sections. */
    public const LIST_LIMIT = 6;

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
            'href' => route('maintenance.index', ['status' => $tile[0]->value]),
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
        return Devices::query()->workList()->withWorkStatus(MaintenanceWorkFilter::Overdue)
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

        foreach (app(MaintenanceCalendar::class)->counts($today, $today->addDays(6)) as $date => $counts) {
            $days[] = ['date' => $date, 'due' => $counts['due'], 'planned' => $counts['planned'], 'href' => route('schedule.index', ['day' => $date])];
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
        $onSchedule = Devices::query()->workList()->serviceable()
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
        return array_values(Devices::query()->workList()->withWorkStatus(MaintenanceWorkFilter::Overdue)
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
                'href' => route('maintenance.index', array_filter(['status' => MaintenanceWorkFilter::Overdue->value, 'location' => $row->office])),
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

    /** As the matching tab of the maintenance page counts it. */
    private function countOf(MaintenanceWorkFilter $filter): int
    {
        return Devices::query()->workList()->withWorkStatus($filter)->count();
    }
}
