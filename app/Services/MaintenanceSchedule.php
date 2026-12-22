<?php

namespace App\Services;

use App\Enums\MaintenanceFrequency;
use App\Enums\MaintenanceKind;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The only place maintenance due dates are worked out.
 *
 * A device that was never serviced is due one interval after it was recorded. Its first scheduled service anchors a
 * fixed cycle: every later due date is the anchor plus a whole number of intervals, so servicing early or late never
 * shifts the dates. Follow-ups and pending work never move them.
 */
class MaintenanceSchedule
{
    /** The most days after a scheduled maintenance in which the next visit is still taken to be a follow-up. */
    private const FOLLOW_UP_DAYS = 30;

    /** The active checklist's frequency, else the type's default, else quarterly. */
    public function interval(Devices $device): MaintenanceFrequency
    {
        return $device->activeChecklist()->frequency
            ?? $device->resolvedEquipmentType()->default_frequency
            ?? MaintenanceFrequency::Quarterly;
    }

    /**
     * The first day a scheduled maintenance for the current due date may be done: one interval before it. Null when the
     * device has no due date.
     */
    public function periodStart(Devices $device): ?CarbonImmutable
    {
        $due = $device->next_maintenance_due_on;

        return $due === null ? null : CarbonImmutable::instance($due)->subMonthsNoOverflow($this->interval($device)->months())->startOfDay();
    }

    /**
     * What may be started now. Scheduled: never serviced, or the current period has begun. Follow-up: after at least
     * one completed log.
     *
     * @return list<MaintenanceKind>
     */
    public function allowedKinds(Devices $device): array
    {
        $kinds = [];
        $periodStart = $device->isNeverServiced() ? null : $this->periodStart($device);

        if ($periodStart === null || CarbonImmutable::today()->greaterThanOrEqualTo($periodStart)) {
            $kinds[] = MaintenanceKind::Scheduled;
        }

        if ($device->maintenanceLogs()->completed()->exists()) {
            $kinds[] = MaintenanceKind::FollowUp;
        }

        return $kinds;
    }

    /**
     * The kind offered first. Follow-up only when the device is not overdue and its last scheduled maintenance was
     * done recently: within 30 days, or half the interval when that is shorter. Otherwise scheduled, so that servicing
     * a device early still counts for its coming due date.
     */
    public function defaultKind(Devices $device): MaintenanceKind
    {
        $allowed = $this->allowedKinds($device);

        if (count($allowed) === 1) {
            return $allowed[0];
        }

        $today = CarbonImmutable::today();
        $due = $device->next_maintenance_due_on;
        $periodStart = $this->periodStart($device);

        if ($due === null || $periodStart === null || $due->lessThan($today)) {
            return MaintenanceKind::Scheduled;
        }

        $days = min(self::FOLLOW_UP_DAYS, intdiv((int) $periodStart->diffInDays($due), 2));
        $doneRecently = $device->maintenanceLogs()->completed()
            ->where('kind', MaintenanceKind::Scheduled)
            ->where('performed_at', '>=', $today->subDays($days))
            ->exists();

        return $doneRecently ? MaintenanceKind::FollowUp : MaintenanceKind::Scheduled;
    }

    /**
     * Apply a completion to the device and return the due date that results (the unchanged one for a follow-up). Call
     * it inside the completing transaction, with the device row locked and before the log is marked completed.
     */
    public function recordCompletion(Devices $device, MaintenanceKind $kind, CarbonImmutable $performedAt): ?CarbonImmutable
    {
        $due = $device->next_maintenance_due_on === null ? null : CarbonImmutable::instance($device->next_maintenance_due_on)->startOfDay();

        if ($kind === MaintenanceKind::FollowUp) {
            return $due;
        }

        $performed = $performedAt->startOfDay();
        $interval = $this->interval($device);
        $anchor = $this->anchor($device);

        if ($anchor === null) {
            $anchor = $performed;
            $next = $interval->addTo($performed);
        } elseif ($due !== null && $performed->lessThan($due->subMonthsNoOverflow($interval->months()))) {
            // An older paper record, entered late.
            $next = $due;
        } else {
            $floor = $due === null || $performed->greaterThan($due) ? $performed : $due;
            $steps = 0;

            // Counted from the anchor each time, so a cycle that starts on the 31st does not drift to the 28th.
            do {
                $next = $anchor->addMonthsNoOverflow(++$steps * $interval->months());
            } while ($next->lessThanOrEqualTo($floor));
        }

        $device->update(['maintenance_cycle_started_on' => $anchor->toDateString(), 'next_maintenance_due_on' => $next->toDateString()]);

        return $next;
    }

    /**
     * Set the due date of the never-serviced devices (all of them, or those $devices selects): one interval after the
     * day they were recorded, none while they have no equipment type. Returns how many changed.
     *
     * @param  Builder<Devices>|null  $devices
     */
    public function refreshUnserviced(?Builder $devices = null): int
    {
        // One lookup for every type, instead of one per device.
        $frequencies = ChecklistTemplates::query()->where('is_active', true)->has('items')->orderByDesc('version')->get()
            ->unique('equipment_type_id')
            ->pluck('frequency', 'equipment_type_id');
        $changed = 0;

        ($devices ?? Devices::query())
            ->whereNull('maintenance_cycle_started_on')
            ->whereDoesntHave('maintenanceLogs', fn (Builder $log) => $log->completed())
            ->with(['equipmentType', 'itemTypeMapping.equipmentType'])
            ->chunkById(500, function (Collection $chunk) use ($frequencies, &$changed): void {
                $idsByDue = [];

                foreach ($chunk as $device) {
                    $type = $device->resolvedEquipmentType();
                    $due = $type === null || $device->created_at === null
                        ? null
                        : ($frequencies->get($type->id) ?? $type->default_frequency)->addTo($device->created_at)->toDateString();

                    if ($due !== $device->next_maintenance_due_on?->toDateString()) {
                        $idsByDue[$due ?? ''][] = $device->id;
                    }
                }

                foreach ($idsByDue as $due => $ids) {
                    $changed += Devices::query()->whereKey($ids)->whereNull('maintenance_cycle_started_on')
                        ->update(['next_maintenance_due_on' => $due === '' ? null : $due]);
                }
            });

        return $changed;
    }

    /** Refresh the never-serviced devices of one equipment type. */
    public function refreshType(int $equipmentTypeId): int
    {
        return $this->refreshUnserviced(Devices::query()->ofResolvedType($equipmentTypeId));
    }

    /** The day the cycle started, else the earliest completed service on record, else null. */
    private function anchor(Devices $device): ?CarbonImmutable
    {
        $start = $device->maintenance_cycle_started_on ?? $device->maintenanceLogs()->completed()->oldest('performed_at')->first()?->performed_at;

        return $start === null ? null : CarbonImmutable::instance($start)->startOfDay();
    }
}
