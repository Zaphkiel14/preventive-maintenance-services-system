<?php

namespace App\Services;

use App\Models\Devices;
use App\Models\MaintenanceLogs;
use App\Models\MaintenanceVisitDevices;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * What falls on which day: due dates, planned visits and finished work. Read-only units are left out of everything
 * except finished work, which is history.
 *
 * The filters are `location` (an office label), `equipmentTypeId` (a resolved type) and `assignedTo` (a user id, which
 * narrows the planned visits only); empty or missing means all.
 */
class MaintenanceCalendar
{
    public function __construct(private MaintenanceSchedule $schedule) {}

    /**
     * The counts for every day from $from to $to, keyed Y-m-d.
     *
     * @param  array{location?: string, equipmentTypeId?: string, assignedTo?: int|null}  $filters
     * @return array<string, array{overdue: int, due: int, planned: int, done: int, expected: int}>
     */
    public function counts(CarbonImmutable $from, CarbonImmutable $to, array $filters = []): array
    {
        $days = [];

        for ($day = $from->startOfDay(); $day->lessThanOrEqualTo($to); $day = $day->addDay()) {
            $days[$day->toDateString()] = ['overdue' => 0, 'due' => 0, 'planned' => 0, 'done' => 0, 'expected' => 0];
        }

        $today = CarbonImmutable::today()->toDateString();

        foreach ($this->dueCounts($from, $to, $filters) as $day => $total) {
            if (isset($days[$day])) {
                $days[$day][$day < $today ? 'overdue' : 'due'] = $total;
            }
        }

        foreach (['planned' => $this->plannedCounts($from, $to, $filters), 'done' => $this->doneCounts($from, $to, $filters)] as $key => $counts) {
            foreach ($counts as $day => $total) {
                if (isset($days[$day])) {
                    $days[$day][$key] = $total;
                }
            }
        }

        $projected = $this->matching(Devices::query()->loggable(), $filters);

        foreach ($this->schedule->expectedDates($projected, $from, $to) as $day => $total) {
            if (isset($days[$day])) {
                $days[$day]['expected'] = $total;
            }
        }

        return $days;
    }

    /**
     * The devices due on a day or serviced on it, ordered by office (none last). Loaded: equipmentType,
     * itemTypeMapping.equipmentType, openLog.performer, and maintenanceLogs holding only those completed that day.
     *
     * @param  array{location?: string, equipmentTypeId?: string, assignedTo?: int|null}  $filters
     * @return Builder<Devices>
     */
    public function dayDevices(CarbonImmutable $day, array $filters = []): Builder
    {
        $date = $day->toDateString();
        $completedThatDay = fn ($log) => $log->completed()->whereDate('performed_at', $date);

        return $this->matching(Devices::query(), $filters)
            ->where(function (Builder $query) use ($date, $completedThatDay): void {
                $query->where(fn (Builder $query) => $query->workList()->serviceable()->whereDate('next_maintenance_due_on', $date))
                    ->orWhereHas('maintenanceLogs', $completedThatDay);
            })
            ->with(['equipmentType', 'itemTypeMapping.equipmentType', 'openLog.performer', 'maintenanceLogs' => $completedThatDay])
            ->orderByRaw("case when devices.location is null or devices.location = '' then 1 else 0 end")
            ->orderBy('location')
            ->orderBy('description')
            ->orderBy('id');
    }

    /**
     * The offices with the most equipment outstanding (overdue or due) from $from to $to, most first, then by name.
     * `value` is the location to filter on; '' for equipment with no office recorded.
     *
     * @param  array{location?: string, equipmentTypeId?: string, assignedTo?: int|null}  $filters
     * @return list<array{office: string, value: string, overdue: int, due: int}>
     */
    public function officeCounts(CarbonImmutable $from, CarbonImmutable $to, array $filters, int $limit): array
    {
        $today = CarbonImmutable::today()->toDateString();

        return array_values($this->outstanding($from, $to, $filters)
            ->toBase()
            ->selectRaw("nullif(location, '') as office")
            ->selectRaw('sum(case when date(next_maintenance_due_on) < ? then 1 else 0 end) as overdue', [$today])
            ->selectRaw('sum(case when date(next_maintenance_due_on) >= ? then 1 else 0 end) as due', [$today])
            ->groupByRaw("nullif(location, '')")
            ->orderByRaw('count(*) desc')
            ->orderBy('office')
            ->limit($limit)
            ->get()
            ->map(fn (object $row): array => [
                'office' => $row->office ?? __('No office recorded'),
                'value' => $row->office ?? '',
                'overdue' => (int) $row->overdue,
                'due' => (int) $row->due,
            ])
            ->all());
    }

    /**
     * The devices with a due date from $from to $to that still wants doing.
     *
     * @param  array{location?: string, equipmentTypeId?: string, assignedTo?: int|null}  $filters
     * @return Builder<Devices>
     */
    private function outstanding(CarbonImmutable $from, CarbonImmutable $to, array $filters): Builder
    {
        return $this->matching(Devices::query()->workList()->serviceable(), $filters)
            ->whereDate('next_maintenance_due_on', '>=', $from)
            ->whereDate('next_maintenance_due_on', '<=', $to);
    }

    /**
     * @param  Builder<Devices>  $query
     * @param  array{location?: string, equipmentTypeId?: string, assignedTo?: int|null}  $filters
     * @return Builder<Devices>
     */
    private function matching(Builder $query, array $filters): Builder
    {
        $location = $filters['location'] ?? '';
        $typeId = $filters['equipmentTypeId'] ?? '';

        return $query
            ->when($location !== '', fn (Builder $query) => $query->where('devices.location', $location))
            ->when($typeId !== '', fn (Builder $query) => $query->ofResolvedType((int) $typeId));
    }

    /**
     * @param  array{location?: string, equipmentTypeId?: string, assignedTo?: int|null}  $filters
     * @return array<string, int>
     */
    private function dueCounts(CarbonImmutable $from, CarbonImmutable $to, array $filters): array
    {
        $rows = $this->outstanding($from, $to, $filters)
            ->toBase()
            ->selectRaw('date(next_maintenance_due_on) as day, count(*) as total')
            ->groupByRaw('date(next_maintenance_due_on)')
            ->pluck('total', 'day');

        return array_map(intval(...), $rows->all());
    }

    /**
     * Devices waiting in visits, by the visit's day.
     *
     * @param  array{location?: string, equipmentTypeId?: string, assignedTo?: int|null}  $filters
     * @return array<string, int>
     */
    private function plannedCounts(CarbonImmutable $from, CarbonImmutable $to, array $filters): array
    {
        $rows = MaintenanceVisitDevices::query()
            ->join('maintenance_visits', 'maintenance_visits.id', '=', 'maintenance_visit_devices.maintenance_visit_id')
            ->whereNull('maintenance_visit_devices.maintenance_log_id')
            ->whereDate('maintenance_visits.visit_on', '>=', $from)
            ->whereDate('maintenance_visits.visit_on', '<=', $to)
            ->when($filters['assignedTo'] ?? null, fn (Builder $query, int $userId) => $query->where('maintenance_visits.assigned_to', $userId))
            ->whereIn('maintenance_visit_devices.device_id', $this->matching(Devices::query()->serviceable(), $filters)->select('devices.id'))
            ->toBase()
            ->selectRaw('date(maintenance_visits.visit_on) as day, count(*) as total')
            ->groupByRaw('date(maintenance_visits.visit_on)')
            ->pluck('total', 'day');

        return array_map(intval(...), $rows->all());
    }

    /**
     * Devices with a maintenance completed on each day.
     *
     * @param  array{location?: string, equipmentTypeId?: string, assignedTo?: int|null}  $filters
     * @return array<string, int>
     */
    private function doneCounts(CarbonImmutable $from, CarbonImmutable $to, array $filters): array
    {
        $rows = MaintenanceLogs::query()
            ->completed()
            ->whereDate('performed_at', '>=', $from)
            ->whereDate('performed_at', '<=', $to)
            ->whereIn('device_id', $this->matching(Devices::query(), $filters)->select('devices.id'))
            ->toBase()
            ->selectRaw('date(performed_at) as day, count(distinct device_id) as total')
            ->groupByRaw('date(performed_at)')
            ->pluck('total', 'day');

        return array_map(intval(...), $rows->all());
    }
}
