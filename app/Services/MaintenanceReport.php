<?php

namespace App\Services;

use App\Enums\MaintenanceKind;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * How much of the scheduled maintenance due in a range of days was done.
 *
 * Due in the range: completed scheduled logs whose `scheduled_on` falls in it, plus loggable devices whose next due
 * date does. A device counts once for each due date. A completed one is on time when finished by that date, else late;
 * an unfinished one is not done once the date has passed, else still to come. Completed scheduled work without a due
 * date, and follow-ups, are counted apart. Office and type are the device's current ones. Work not done is read from
 * current due dates, so a unit retired since drops out of past months.
 *
 * The month rows cover only the days of the range.
 *
 * Rates are percentages with one decimal, null when there is nothing to divide by: the completion rate is
 * done / (done + not done), the on-time rate on time / done.
 *
 * @phpstan-type Figures array{due: int, on_time: int, late: int, not_done: int, to_come: int, completion_rate: float|null, on_time_rate: float|null}
 * @phpstan-type MonthFigures array{month: string, due: int, on_time: int, late: int, not_done: int, to_come: int, completion_rate: float|null, on_time_rate: float|null}
 * @phpstan-type OfficeFigures array{office: string, value: string, due: int, on_time: int, late: int, not_done: int, to_come: int, completion_rate: float|null, on_time_rate: float|null}
 * @phpstan-type TypeFigures array{type: string, id: int|null, due: int, on_time: int, late: int, not_done: int, to_come: int, completion_rate: float|null, on_time_rate: float|null}
 * @phpstan-type TechnicianFigures array{id: int, name: string, on_time: int, late: int, follow_ups: int}
 * @phpstan-type Report array{totals: Figures, follow_ups: int, unscheduled: int, months: list<MonthFigures>, offices: list<OfficeFigures>, types: list<TypeFigures>, technicians: list<TechnicianFigures>}
 * @phpstan-type Comparison array{from: string, to: string, done: int, on_time_rate: float|null, done_change: int, on_time_rate_change: float|null}
 * @phpstan-type Entry array{device: int, due: string, outcome: 'on_time'|'late'|'not_done'|'to_come'}
 */
class MaintenanceReport
{
    /**
     * @return Report
     */
    public function build(CarbonImmutable $from, CarbonImmutable $to, string $location = '', string $equipmentTypeId = ''): array
    {
        $start = $from->startOfDay();
        $end = $to->startOfDay();
        $inScope = fn (): Builder => Devices::query()->withTrashed()->inOfficeAndType($location, $equipmentTypeId);
        $logs = fn (): Builder => MaintenanceLogs::query()->completed()
            ->when($location !== '' || $equipmentTypeId !== '', fn (Builder $query) => $query->whereIn('device_id', $inScope()->select('devices.id')));
        $finishedInRange = fn (): Builder => $logs()->whereDate('performed_at', '>=', $start)->whereDate('performed_at', '<=', $end);

        // Office and resolved type of every device in scope, in one query.
        $devices = $inScope()
            ->select(['devices.id', 'devices.location'])
            ->selectRaw('coalesce(devices.equipment_type_id, (select ims_item_type_mappings.equipment_type_id from ims_item_type_mappings '
                .'where ims_item_type_mappings.ims_inventory_item_id = devices.ims_inventory_item_id)) as resolved_type_id')
            ->toBase()->get()->keyBy('id');

        /** @var array<string, Entry> $entries keyed by device and due date */
        $entries = [];
        $technicians = [];

        $completed = $logs()->where('kind', MaintenanceKind::Scheduled)
            ->whereDate('scheduled_on', '>=', $start)->whereDate('scheduled_on', '<=', $end)
            ->orderBy('performed_at')->orderBy('id')
            ->toBase()->get(['device_id', 'scheduled_on', 'performed_at', 'performed_by']);

        foreach ($completed as $log) {
            $due = substr((string) $log->scheduled_on, 0, 10);
            $key = "{$log->device_id}|{$due}";

            // The first completion for a due date is the one that counts.
            if (isset($entries[$key])) {
                continue;
            }

            $outcome = substr((string) $log->performed_at, 0, 10) <= $due ? 'on_time' : 'late';
            $entries[$key] = ['device' => (int) $log->device_id, 'due' => $due, 'outcome' => $outcome];

            $technicians[(int) $log->performed_by] ??= ['on_time' => 0, 'late' => 0, 'follow_ups' => 0];
            $technicians[(int) $log->performed_by][$outcome]++;
        }

        $today = CarbonImmutable::today()->toDateString();
        $waiting = Devices::query()->loggable()->inOfficeAndType($location, $equipmentTypeId)
            ->whereDate('next_maintenance_due_on', '>=', $start)->whereDate('next_maintenance_due_on', '<=', $end)
            ->toBase()->get(['devices.id', 'next_maintenance_due_on']);

        foreach ($waiting as $device) {
            $due = substr((string) $device->next_maintenance_due_on, 0, 10);
            $entries["{$device->id}|{$due}"] ??= ['device' => (int) $device->id, 'due' => $due, 'outcome' => $due < $today ? 'not_done' : 'to_come'];
        }

        $followUps = $finishedInRange()->where('kind', MaintenanceKind::FollowUp)->toBase()->get(['performed_by']);

        foreach ($followUps as $log) {
            $technicians[(int) $log->performed_by] ??= ['on_time' => 0, 'late' => 0, 'follow_ups' => 0];
            $technicians[(int) $log->performed_by]['follow_ups']++;
        }

        $months = [];
        $offices = [];
        $types = [];

        if ($start->format('Y-m') !== $end->format('Y-m')) {
            for ($month = $start->startOfMonth(); $month->lessThanOrEqualTo($end); $month = $month->addMonth()) {
                $months[$month->format('Y-m')] = [];
            }
        }

        foreach ($entries as $entry) {
            $device = $devices->get($entry['device']);

            if ($months !== []) {
                $months[substr($entry['due'], 0, 7)][] = $entry['outcome'];
            }

            $offices[(string) ($device->location ?? '')][] = $entry['outcome'];
            $types[(int) ($device->resolved_type_id ?? 0)][] = $entry['outcome'];
        }

        $monthRows = [];

        foreach ($months as $month => $outcomes) {
            $monthRows[] = ['month' => (string) $month, ...$this->figures($outcomes)];
        }

        $officeRows = [];

        foreach ($offices as $office => $outcomes) {
            $office = (string) $office;
            $officeRows[] = ['office' => $office === '' ? __('No office recorded') : $office, 'value' => $office, ...$this->figures($outcomes)];
        }

        $typeNames = EquipmentTypes::query()->pluck('name', 'id');
        $typeRows = [];

        foreach ($types as $id => $outcomes) {
            $typeRows[] = ['type' => (string) ($typeNames[$id] ?? __('No equipment type')), 'id' => $id === 0 ? null : $id, ...$this->figures($outcomes)];
        }

        $names = User::query()->whereKey(array_keys($technicians))->pluck('name', 'id');
        $technicianRows = [];

        foreach ($technicians as $id => $counts) {
            $technicianRows[] = ['id' => $id, 'name' => (string) ($names[$id] ?? ''), ...$counts];
        }

        usort($officeRows, fn (array $a, array $b): int => strnatcasecmp($a['office'], $b['office']));
        usort($typeRows, fn (array $a, array $b): int => strnatcasecmp($a['type'], $b['type']));
        usort($technicianRows, fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));

        return [
            'totals' => $this->figures(array_column($entries, 'outcome')),
            'follow_ups' => $followUps->count(),
            'unscheduled' => $finishedInRange()->where('kind', MaintenanceKind::Scheduled)->whereNull('scheduled_on')->count(),
            'months' => $monthRows,
            'offices' => $officeRows,
            'types' => $typeRows,
            'technicians' => $technicianRows,
        ];
    }

    /**
     * Scheduled work finished (by performed_at) in the range, against the period of equal length just before it. A
     * range still running is cut at today, so both periods hold the same number of days. `from` and `to` are the
     * earlier period's; `done` and `on_time_rate` are this one's, and the changes are this one less the earlier.
     * Null when the range starts after today.
     *
     * @return Comparison|null
     */
    public function comparison(CarbonImmutable $from, CarbonImmutable $to, string $location = '', string $equipmentTypeId = ''): ?array
    {
        $start = $from->startOfDay();
        $today = CarbonImmutable::today();

        if ($start->greaterThan($today)) {
            return null;
        }

        $end = $to->startOfDay()->min($today);
        $previousEnd = $start->subDay();
        $previousStart = $previousEnd->subDays((int) $start->diffInDays($end));

        $current = $this->finishedScheduled($start, $end, $location, $equipmentTypeId);
        $previous = $this->finishedScheduled($previousStart, $previousEnd, $location, $equipmentTypeId);

        return [
            'from' => $previousStart->toDateString(),
            'to' => $previousEnd->toDateString(),
            'done' => $current['done'],
            'on_time_rate' => $current['on_time_rate'],
            'done_change' => $current['done'] - $previous['done'],
            'on_time_rate_change' => $current['on_time_rate'] === null || $previous['on_time_rate'] === null
                ? null
                : round($current['on_time_rate'] - $previous['on_time_rate'], 1),
        ];
    }

    /**
     * The on-time rate is over the work that had a due date.
     *
     * @return array{done: int, on_time_rate: float|null}
     */
    private function finishedScheduled(CarbonImmutable $from, CarbonImmutable $to, string $location, string $equipmentTypeId): array
    {
        $logs = MaintenanceLogs::query()->completed()->where('kind', MaintenanceKind::Scheduled)
            ->whereDate('performed_at', '>=', $from)->whereDate('performed_at', '<=', $to)
            ->when($location !== '' || $equipmentTypeId !== '', fn (Builder $query) => $query
                ->whereIn('device_id', Devices::query()->withTrashed()->inOfficeAndType($location, $equipmentTypeId)->select('devices.id')))
            ->toBase()->get(['scheduled_on', 'performed_at']);

        $dated = $logs->whereNotNull('scheduled_on');
        $onTime = $dated->filter(fn (object $log): bool => substr((string) $log->performed_at, 0, 10) <= substr((string) $log->scheduled_on, 0, 10))->count();

        return [
            'done' => $logs->count(),
            'on_time_rate' => $dated->isEmpty() ? null : round($onTime / $dated->count() * 100, 1),
        ];
    }

    /**
     * @param  list<'on_time'|'late'|'not_done'|'to_come'>  $outcomes
     * @return Figures
     */
    private function figures(array $outcomes): array
    {
        $count = array_count_values($outcomes);
        $onTime = $count['on_time'] ?? 0;
        $late = $count['late'] ?? 0;
        $notDone = $count['not_done'] ?? 0;
        $done = $onTime + $late;

        return [
            'due' => count($outcomes),
            'on_time' => $onTime,
            'late' => $late,
            'not_done' => $notDone,
            'to_come' => $count['to_come'] ?? 0,
            'completion_rate' => $done + $notDone === 0 ? null : round($done / ($done + $notDone) * 100, 1),
            'on_time_rate' => $done === 0 ? null : round($onTime / $done * 100, 1),
        ];
    }
}
