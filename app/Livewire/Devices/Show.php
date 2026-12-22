<?php

namespace App\Livewire\Devices;

use App\Enums\MaintenanceBlocker;
use App\Enums\MaintenanceLogStatus;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\RegistrationRequests;
use App\Services\MaintenanceSchedule;
use App\Services\RegistrationOutbox;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Device')]
class Show extends Component
{
    use WithPagination;

    #[Locked]
    public int $deviceId;

    /** The equipment type chosen in the override form. */
    public ?int $overrideTypeId = null;

    public function mount(Devices $device): void
    {
        $this->deviceId = $device->id;
        $this->overrideTypeId = $device->equipment_type_id;
    }

    /** The device, with equipmentType, itemTypeMapping.equipmentType and the latest completed log loaded. */
    #[Computed]
    public function device(): Devices
    {
        return Devices::query()
            ->with(['equipmentType', 'itemTypeMapping.equipmentType', 'latestCompletedLog'])
            ->findOrFail($this->deviceId);
    }

    /** The type in force (override, else mapping), or null when the device needs classification. */
    #[Computed]
    public function resolvedType(): ?EquipmentTypes
    {
        return $this->device()->resolvedEquipmentType();
    }

    /**
     * Maintenance history, newest first, 10 a page (page name "history"), with performer and checklist loaded.
     *
     * @return LengthAwarePaginator<int, MaintenanceLogs>
     */
    #[Computed]
    public function logs(): LengthAwarePaginator
    {
        return $this->device()->maintenanceLogs()
            ->with(['performer', 'checklistTemplate'])
            // Unfinished work first; a cancelled log has no finish time, so it sits at the day it was called off.
            ->orderByRaw('case when status in (?, ?) then 0 else 1 end', [MaintenanceLogStatus::Draft->value, MaintenanceLogStatus::Pending->value])
            ->orderByRaw('coalesce(performed_at, cancelled_at) desc')
            ->orderByDesc('id')
            ->paginate(10, pageName: 'history');
    }

    /**
     * The device's registration requests, newest first: status (->label(), ->color(); Failed means IMS refused it as
     * invalid or duplicate),
eason (why IMS rejected it), last_error, ttempts, submitted_at,
esolved_at,
     * external_ref and created_at.
     *
     * @return Collection<int, RegistrationRequests>
     */
    #[Computed]
    public function registrationRequests(): Collection
    {
        return $this->device()->registrationRequests()->latest('id')->get();
    }

    /** Whether to offer Resubmit registration: the request was rejected or refused by IMS and a person can try again. */
    #[Computed]
    public function canResubmit(): bool
    {
        return app(RegistrationOutbox::class)->canResubmit($this->device());
    }

    /** Send the registration request to IMS again, as a new request. The device goes back to Pending; the 15-minute run sends it. */
    public function resubmitRegistration(RegistrationOutbox $outbox): void
    {
        abort_unless($outbox->canResubmit($this->device()), 403);

        $outbox->resubmit($this->device());

        $this->refreshDevice();
        unset($this->registrationRequests);
        Flux::toast(variant: 'success', text: __('Registration will be sent to IMS again shortly.'));
    }

    /** Whether the Log maintenance button should be offered (links to maintenance-logs.create). */
    #[Computed]
    public function canLog(): bool
    {
        return $this->logBlocker() === null;
    }

    /** Why maintenance cannot be logged (its ->label() is a message); a NoChecklist blocker should link to the checklists page. */
    #[Computed]
    public function logBlocker(): ?MaintenanceBlocker
    {
        return $this->device()->maintenanceBlocker();
    }

    /** The unfinished maintenance on this device, whoever's it is (in progress or pending), with performer. */
    #[Computed]
    public function openLog(): ?MaintenanceLogs
    {
        return MaintenanceLogs::query()->open()->with('performer')->where('device_id', $this->deviceId)->latest('id')->first();
    }

    /**
     * The active types a device can be overridden to.
     *
     * @return Collection<int, EquipmentTypes>
     */
    #[Computed]
    public function overrideOptions(): Collection
    {
        return EquipmentTypes::query()->active()->orderBy('name')->get();
    }

    /** Set the device's own equipment type, replacing the one mapped from its IMS item. Active types only. */
    public function saveTypeOverride(): void
    {
        $validated = $this->validate([
            'overrideTypeId' => ['required', 'integer', Rule::exists(EquipmentTypes::class, 'id')->where('is_active', true)],
        ]);

        $this->device()->update(['equipment_type_id' => $validated['overrideTypeId']]);
        $this->refreshDueDate();

        $this->refreshDevice();
        Flux::toast(variant: 'success', text: __('Equipment type set for this device.'));
    }

    /** Remove the override; the type mapped from the IMS item applies again, or the device needs classification. */
    public function clearTypeOverride(): void
    {
        $this->device()->update(['equipment_type_id' => null]);
        $this->refreshDueDate();
        $this->overrideTypeId = null;

        $this->refreshDevice();
        Flux::toast(variant: 'success', text: __('Equipment type override removed.'));
    }

    private function refreshDueDate(): void
    {
        app(MaintenanceSchedule::class)->refreshUnserviced(Devices::query()->whereKey($this->deviceId));
    }

    private function refreshDevice(): void
    {
        unset($this->device, $this->resolvedType, $this->canLog, $this->logBlocker, $this->canResubmit, $this->openLog);
    }

    public function render(): View
    {
        return view('livewire.devices.show');
    }
}
