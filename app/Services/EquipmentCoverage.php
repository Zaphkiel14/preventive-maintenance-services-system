<?php

namespace App\Services;

use App\Enums\MaintenanceKind;
use App\Enums\MaintenanceWorkFilter;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * How much equipment there is and how much of it is serviced. Equipment means the loggable devices, under their current
 * office and resolved type. Read-only units, and serviceable ones that are not ready (no type, or an inactive one), are
 * counted apart and are in no percentage.
 *
 * A unit is serviced when a scheduled maintenance was completed within the dates, both ends included; else serviced at
 * another time once its cycle has started; else never serviced. Follow-ups never count. Overdue overlaps all three.
 *
 * @phpstan-type CoverageFigures array{total: int, serviced: int, other_time: int, never_serviced: int, overdue: int, percent: float|null}
 * @phpstan-type CoverageType array{id: int|null, type: string, total: int, serviced: int, other_time: int, never_serviced: int, overdue: int, percent: float|null}
 * @phpstan-type CoverageOffice array{office: string, value: string, total: int, serviced: int, other_time: int, never_serviced: int, overdue: int, percent: float|null}
 * @phpstan-type Coverage array{totals: CoverageFigures, types: list<CoverageType>, offices: list<CoverageOffice>, read_only: int, not_ready: int}
 * @phpstan-type Upcoming array{total: int, until: string, weeks: list<array{week: string, total: int, types: array<int, int>}>, types: list<array{id: int, type: string, total: int}>}
 */
class EquipmentCoverage
{
    /** The resolved type of a row of devices: its override, else the mapping for its IMS item. */
    private const TYPE_SQL = 'coalesce(devices.equipment_type_id, (select ims_item_type_mappings.equipment_type_id from ims_item_type_mappings '
        .'where ims_item_type_mappings.ims_inventory_item_id = devices.ims_inventory_item_id)) as resolved_type_id';

    public function __construct(private MaintenanceSchedule $schedule) {}

    /**
     * The same number of queries however many offices, types or devices there are.
     *
     * @return Coverage
     */
    public function build(CarbonImmutable $from, CarbonImmutable $to, string $location = '', string $equipmentTypeId = ''): array
    {
        $rows = $this->equipment($location, $equipmentTypeId)
            ->select(['devices.id', 'devices.location', 'devices.maintenance_cycle_started_on'])
            ->selectRaw(self::TYPE_SQL)
            ->toBase()->get();

        $serviced = $this->servicedIds($from, $to, $location, $equipmentTypeId);
        $overdue = array_flip($this->equipment($location, $equipmentTypeId)->withWorkStatus(MaintenanceWorkFilter::Overdue)->pluck('devices.id')->all());

        $empty = ['total' => 0, 'serviced' => 0, 'other_time' => 0, 'never_serviced' => 0, 'overdue' => 0];
        $totals = $empty;
        $offices = [];
        $types = [];

        foreach ($rows as $row) {
            $status = isset($serviced[$row->id]) ? 'serviced' : ($row->maintenance_cycle_started_on !== null ? 'other_time' : 'never_serviced');
            $office = (string) $row->location;
            $type = (int) $row->resolved_type_id;
            $offices[$office] ??= $empty;
            $types[$type] ??= $empty;

            foreach (['total', $status, ...(isset($overdue[$row->id]) ? ['overdue'] : [])] as $key) {
                $totals[$key]++;
                $offices[$office][$key]++;
                $types[$type][$key]++;
            }
        }

        $officeRows = [];

        foreach ($offices as $office => $counts) {
            $office = (string) $office;
            $officeRows[] = ['office' => $office === '' ? __('No office recorded') : $office, 'value' => $office, ...$this->withPercent($counts)];
        }

        $names = EquipmentTypes::query()->pluck('name', 'id');
        $typeRows = [];

        foreach ($types as $id => $counts) {
            $typeRows[] = ['id' => $id === 0 ? null : $id, 'type' => (string) ($names[$id] ?? __('No equipment type')), ...$this->withPercent($counts)];
        }

        usort($officeRows, fn (array $a, array $b): int => strnatcasecmp($a['office'], $b['office']));
        usort($typeRows, fn (array $a, array $b): int => strnatcasecmp($a['type'], $b['type']));

        return [
            'totals' => $this->withPercent($totals),
            'types' => $typeRows,
            'offices' => $officeRows,
            'read_only' => Devices::query()->readOnly()->inOfficeAndType($location, $equipmentTypeId)->count(),
            'not_ready' => Devices::query()->serviceable()->inOfficeAndType($location, $equipmentTypeId)
                ->whereNotIn('devices.id', Devices::query()->loggable()->select('devices.id'))->count(),
        ];
    }

    /**
     * The equipment serviced within the dates, as device id => position.
     *
     * @return array<int, int>
     */
    public function servicedIds(CarbonImmutable $from, CarbonImmutable $to, string $location = '', string $equipmentTypeId = ''): array
    {
        return array_flip($this->equipment($location, $equipmentTypeId)
            ->whereHas('maintenanceLogs', fn (Builder $log) => $log->completed()->where('kind', MaintenanceKind::Scheduled)
                ->whereDate('performed_at', '>=', $from)->whereDate('performed_at', '<=', $to))
            ->pluck('devices.id')->map(fn (mixed $id): int => (int) $id)->values()->all());
    }

    /**
     * The units behind the figures, never serviced first, then soonest due, with their type and last scheduled log.
     *
     * @return Builder<Devices>
     */
    public function units(string $location = '', string $equipmentTypeId = ''): Builder
    {
        return $this->equipment($location, $equipmentTypeId)
            ->with(['equipmentType', 'itemTypeMapping.equipmentType', 'latestScheduledLog'])
            ->orderByRaw('case when devices.maintenance_cycle_started_on is null then 0 else 1 end')
            ->orderByRaw('case when devices.next_maintenance_due_on is null then 1 else 0 end')
            ->orderBy('devices.next_maintenance_due_on')
            ->orderBy('devices.id');
    }

    /**
     * The longest overdue equipment.
     *
     * @return Collection<int, Devices>
     */
    public function longestOverdue(string $location = '', string $equipmentTypeId = '', int $limit = 5): Collection
    {
        return $this->equipment($location, $equipmentTypeId)
            ->withWorkStatus(MaintenanceWorkFilter::Overdue)
            ->with(['equipmentType', 'itemTypeMapping.equipmentType', 'latestScheduledLog'])
            ->orderBy('devices.next_maintenance_due_on')
            ->orderBy('devices.id')
            ->limit($limit)
            ->get();
    }

    /**
     * Maintenance due from today to $until, by week (starting Sunday) and equipment type: current due dates, plus the later
     * cycles that fall in the period. The totals count due dates, not units; one unit can be due more than once.
     *
     * @return Upcoming
     */
    public function upcoming(CarbonImmutable $until, string $location = '', string $equipmentTypeId = ''): array
    {
        $today = CarbonImmutable::today();
        $until = $until->startOfDay();

        $byType = $this->schedule->expectedDatesByType($this->equipment($location, $equipmentTypeId), $today, $until);

        $current = $this->equipment($location, $equipmentTypeId)
            ->whereDate('next_maintenance_due_on', '>=', $today)->whereDate('next_maintenance_due_on', '<=', $until)
            ->select(['devices.next_maintenance_due_on'])
            ->selectRaw(self::TYPE_SQL)
            ->toBase()->get();

        foreach ($current as $row) {
            $date = substr((string) $row->next_maintenance_due_on, 0, 10);
            $type = (int) $row->resolved_type_id;
            $byType[$type][$date] = ($byType[$type][$date] ?? 0) + 1;
        }

        $byWeek = [];
        $typeTotals = [];

        foreach ($byType as $type => $dates) {
            foreach ($dates as $date => $count) {
                $week = CarbonImmutable::parse($date)->startOfWeek(CarbonInterface::SUNDAY)->toDateString();
                $byWeek[$week][$type] = ($byWeek[$week][$type] ?? 0) + $count;
                $typeTotals[$type] = ($typeTotals[$type] ?? 0) + $count;
            }
        }

        $weeks = [];

        // Weeks with nothing due are kept, so a chart has no gaps.
        for ($week = $today->startOfWeek(CarbonInterface::SUNDAY); $week->lessThanOrEqualTo($until); $week = $week->addWeek()) {
            $counts = $byWeek[$week->toDateString()] ?? [];
            $weeks[] = ['week' => $week->toDateString(), 'total' => array_sum($counts), 'types' => $counts];
        }

        $names = EquipmentTypes::query()->pluck('name', 'id');
        $types = [];

        foreach ($typeTotals as $id => $total) {
            $types[] = ['id' => $id, 'type' => (string) ($names[$id] ?? __('No equipment type')), 'total' => $total];
        }

        usort($types, fn (array $a, array $b): int => strnatcasecmp($a['type'], $b['type']));

        return [
            'total' => array_sum($typeTotals),
            'until' => $until->toDateString(),
            'weeks' => $weeks,
            'types' => $types,
        ];
    }

    /** @return Builder<Devices> */
    private function equipment(string $location, string $equipmentTypeId): Builder
    {
        return Devices::query()->loggable()->inOfficeAndType($location, $equipmentTypeId);
    }

    /**
     * @param  array{total: int, serviced: int, other_time: int, never_serviced: int, overdue: int}  $counts
     * @return CoverageFigures
     */
    private function withPercent(array $counts): array
    {
        return [...$counts, 'percent' => $counts['total'] === 0 ? null : round($counts['serviced'] / $counts['total'] * 100, 1)];
    }
}
