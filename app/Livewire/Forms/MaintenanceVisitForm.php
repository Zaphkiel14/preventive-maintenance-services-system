<?php

namespace App\Livewire\Forms;

use App\Enums\MaintenanceVisitStatus;
use App\Models\Devices;
use App\Models\MaintenanceVisits;
use App\Models\User;
use App\Notifications\VisitAssigned;
use App\Services\MaintenanceSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Form;

/**
 * Plans a visit and changes its unfinished part. A device waits in one visit at most. Administrators plan for anyone;
 * everyone else only for themselves.
 */
class MaintenanceVisitForm extends Form
{
    #[Locked]
    public ?int $visitId = null;

    /** Y-m-d, as <x-date-picker> sends it. */
    public ?string $visit_on = '';

    /** An office label, MaintenanceVisits::NO_OFFICE, or '' while none is chosen. */
    public string $location = '';

    /** A user id. Ignored for anyone but an administrator. */
    public string $assigned_to = '';

    public ?string $note = '';

    /** @var array<int, int|string> The waiting devices to have on the visit. */
    public array $device_ids = [];

    /** @return array<string, string> */
    public function validationAttributes(): array
    {
        return [
            'visit_on' => __('visit date'),
            'location' => __('office'),
            'assigned_to' => __('technician'),
            'device_ids' => __('equipment'),
        ];
    }

    /** A new visit on $date when that is today or later, else today. */
    public function initialize(?string $date = null): void
    {
        $this->reset();
        $this->resetValidation();

        $day = $this->parseDay($date);
        $this->visit_on = ($day !== null && $day->greaterThanOrEqualTo(today()) ? $day : CarbonImmutable::today())->toDateString();
        $this->assigned_to = (string) Auth::id();
    }

    public function load(MaintenanceVisits $visit): void
    {
        $this->authorizeChange($visit);

        $this->reset();
        $this->resetValidation();
        $this->visitId = $visit->id;
        $this->visit_on = $visit->visit_on->toDateString();
        $this->location = $visit->location ?? MaintenanceVisits::NO_OFFICE;
        // A deactivated technician can't keep it: the administrator has to pick someone else.
        $this->assigned_to = $visit->assignee->isActive() ? (string) $visit->assigned_to : '';
        $this->note = $visit->note ?? '';
        $this->keepAvailable($this->waitingIds($visit));
    }

    /** True when some devices of the visit were already serviced, which fixes its office. */
    public function hasFinishedDevices(): bool
    {
        return $this->visitId !== null
            && MaintenanceVisits::query()->findOrFail($this->visitId)->visitDevices()->whereNotNull('maintenance_log_id')->exists();
    }

    /**
     * The devices that may be on this visit: loggable, in the chosen office, with their service period begun by the
     * visit day, waiting in no other visit and not serviced on this one. Unfinished maintenance rules a device out
     * unless it is on this visit already. Loaded: equipmentType, itemTypeMapping.equipmentType.
     *
     * @return Collection<int, Devices>
     */
    public function availableDevices(): Collection
    {
        $day = $this->parseDay($this->visit_on);

        if ($this->location === '' || $day === null) {
            return new Collection;
        }

        $visit = $this->visitId === null ? null : MaintenanceVisits::query()->findOrFail($this->visitId);

        if ($visit !== null) {
            $this->authorizeChange($visit);
        }

        $own = $visit === null ? [] : $this->waitingIds($visit);
        // While the office is the visit's own, its waiting devices stay even if IMS has since moved them.
        $keepsOffice = $visit !== null && ($visit->location ?? MaintenanceVisits::NO_OFFICE) === $this->location;
        $schedule = app(MaintenanceSchedule::class);
        $frequencies = $schedule->frequencies();

        return Devices::query()
            ->loggable()
            ->where(function (Builder $query) use ($own, $keepsOffice): void {
                $query->where(fn (Builder $query) => $this->location === MaintenanceVisits::NO_OFFICE
                    ? $query->whereNull('location')->orWhere('location', '')
                    : $query->where('location', $this->location))
                    ->when($keepsOffice, fn (Builder $query) => $query->orWhereIn('devices.id', $own));
            })
            ->where(function (Builder $query) use ($own): void {
                $query->whereDoesntHave('maintenanceLogs', fn (Builder $log) => $log->open())
                    ->orWhereIn('devices.id', $own);
            })
            ->whereDoesntHave('visitDevices', function (Builder $row): void {
                $row->where(function (Builder $row): void {
                    $row->whereNull('maintenance_log_id')
                        ->when($this->visitId !== null, fn (Builder $row) => $row->where('maintenance_visit_id', '!=', $this->visitId));
                })->orWhere(fn (Builder $row) => $row->whereNotNull('maintenance_log_id')->where('maintenance_visit_id', $this->visitId ?? 0));
            })
            ->with(['equipmentType', 'itemTypeMapping.equipmentType'])
            ->orderByRaw('case when next_maintenance_due_on is null then 1 else 0 end')
            ->orderBy('next_maintenance_due_on')
            ->orderBy('id')
            ->get()
            ->filter(fn (Devices $device): bool => $schedule->periodHasBegun($device, $day, $frequencies))
            ->values();
    }

    /**
     * Tick the devices to start with: those already waiting on the visit when its office is unchanged, else the overdue
     * ones and those due by the end of the visit's month.
     */
    public function resetDevices(): void
    {
        $visit = $this->visitId === null ? null : MaintenanceVisits::query()->findOrFail($this->visitId);

        if ($visit !== null && ($visit->location ?? MaintenanceVisits::NO_OFFICE) === $this->location) {
            $this->keepAvailable($this->waitingIds($visit));

            return;
        }

        $end = $this->parseDay($this->visit_on)?->endOfMonth()->toDateString();

        $this->device_ids = $end === null ? [] : $this->availableDevices()
            ->filter(fn (Devices $device): bool => $device->next_maintenance_due_on !== null && $device->next_maintenance_due_on->toDateString() <= $end)
            ->modelKeys();
    }

    /** Drop the ticks that are no longer offered. */
    public function keepAvailableDevices(): void
    {
        // With no day nothing is offered; keep the ticks until there is one again.
        if ($this->parseDay($this->visit_on) === null) {
            return;
        }

        $this->keepAvailable($this->selectedIds());
    }

    /** @return list<int> */
    public function selectedIds(): array
    {
        $ids = array_values(array_unique(array_map(intval(...), $this->device_ids)));
        sort($ids);

        return $ids;
    }

    public function store(): MaintenanceVisits
    {
        $visit = $this->visitId === null ? null : MaintenanceVisits::query()->findOrFail($this->visitId);

        if ($visit !== null) {
            $this->authorizeChange($visit);
        }

        // Whatever the request says.
        if (! Auth::user()?->is_admin) {
            $this->assigned_to = (string) Auth::id();
        }

        $hasFinished = $this->hasFinishedDevices();

        // The finished devices belong to that office, so it stays.
        if ($visit !== null && $hasFinished) {
            $this->location = $visit->location ?? MaintenanceVisits::NO_OFFICE;
        }

        $this->validate([
            'visit_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.today()->addMonthsNoOverflow(12)->endOfMonth()->toDateString()],
            'location' => ['required', 'string', 'max:255'],
            'assigned_to' => ['required', 'integer', Rule::exists(User::class, 'id')->where(fn ($query) => $query->where('email', 'not like', '%'.User::SERVICE_DOMAIN)->whereNull('deactivated_at'))],
            'note' => ['nullable', 'string', 'max:1000'],
            'device_ids' => [$hasFinished ? 'present' : 'required', 'array'],
            'device_ids.*' => ['integer'],
        ]);

        $selected = $this->selectedIds();
        $waiting = $visit === null ? [] : $this->waitingIds($visit);
        $locked = array_values(array_unique([...$selected, ...$waiting]));

        $previousAssignee = null;

        $saved = DB::transaction(function () use ($selected, $locked, $hasFinished, &$previousAssignee): MaintenanceVisits {
            // Devices first, in id order, so two saves can't both take one and can't deadlock.
            Devices::query()->withTrashed()->whereKey($locked)->orderBy('id')->lockForUpdate()->get(['id']);

            $visit = null;

            if ($this->visitId !== null) {
                $visit = MaintenanceVisits::query()->lockForUpdate()->findOrFail($this->visitId);
                $this->authorizeChange($visit);
                $previousAssignee = $visit->assigned_to;
            }

            // After the devices and the visit: the technician may have been deactivated since validation.
            if (! User::query()->active()->whereKey((int) $this->assigned_to)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['form.assigned_to' => __('Choose an active technician.')]);
            }

            if (array_diff($selected, $this->availableDevices()->modelKeys()) !== []) {
                $this->keepAvailable($selected);

                throw ValidationException::withMessages(['form.device_ids' => __('Some of the chosen equipment can no longer be added to this visit. Check the list and save again.')]);
            }

            $attributes = [
                'visit_on' => $this->visit_on,
                'location' => $this->location === MaintenanceVisits::NO_OFFICE ? null : $this->location,
                'assigned_to' => (int) $this->assigned_to,
                'note' => blank($this->note) ? null : trim((string) $this->note),
            ];

            if ($visit === null) {
                $visit = MaintenanceVisits::query()->create([...$attributes, 'created_by' => Auth::id()]);
            } else {
                $visit->update($attributes);
            }

            // Read-only units can't be ticked, so they stay until the visit is removed.
            $visit->visitDevices()
                ->whereNull('maintenance_log_id')
                ->whereNotIn('device_id', $selected)
                ->whereHas('device', fn (Builder $device) => $device->serviceable())
                ->delete();

            $present = $visit->visitDevices()->pluck('device_id')->all();

            foreach (array_diff($selected, $present) as $deviceId) {
                $visit->visitDevices()->create(['device_id' => $deviceId]);
            }

            if (! $hasFinished && $visit->visitDevices()->doesntExist()) {
                throw ValidationException::withMessages(['form.device_ids' => __('Choose at least one piece of equipment.')]);
            }

            return $visit;
        });

        $actor = Auth::user();

        if ($actor !== null && $saved->assigned_to !== $previousAssignee) {
            VisitAssigned::tell($saved->assignee()->firstOrFail(), $actor, collect([$saved]));
        }

        return $saved;
    }

    /** Only the person it is assigned to or an administrator, and only while something is left to do. */
    private function authorizeChange(MaintenanceVisits $visit): void
    {
        $user = Auth::user();

        abort_unless($user !== null && $visit->canBeChangedBy($user), 403);
        abort_if(in_array($visit->status(), [MaintenanceVisitStatus::Done, MaintenanceVisitStatus::Closed], true), 403);
    }

    /**
     * @return list<int>
     */
    private function waitingIds(MaintenanceVisits $visit): array
    {
        return array_values($visit->visitDevices()->whereNull('maintenance_log_id')->pluck('device_id')->map(fn (mixed $id): int => (int) $id)->all());
    }

    /**
     * @param  list<int>  $ids
     */
    private function keepAvailable(array $ids): void
    {
        $this->device_ids = array_values(array_intersect($ids, $this->availableDevices()->modelKeys()));
    }

    private function parseDay(?string $date): ?CarbonImmutable
    {
        if ($date === null || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return CarbonImmutable::createFromDate((int) $parts[1], (int) $parts[2], (int) $parts[3])->startOfDay();
    }
}
