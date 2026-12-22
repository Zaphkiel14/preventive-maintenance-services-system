<?php

namespace App\Livewire\MaintenanceLogs;

use App\Enums\MaintenanceBlocker;
use App\Enums\MaintenanceKind;
use App\Livewire\Forms\MaintenanceLogForm;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\MaintenanceLogs;
use App\Services\MaintenanceSchedule;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The start page for a device's maintenance. If the user already has an unfinished log for the device it redirects
 * straight to it; otherwise it shows the device and checklist with a Start button (nothing is created by just
 * visiting). `?followUp={completed log id}` opens it as a follow-up of that log.
 */
#[Title('Log maintenance')]
class Create extends Component
{
    #[Locked]
    public int $deviceId;

    public MaintenanceLogForm $form;

    /** A MaintenanceKind value; only one of allowedKinds() is accepted. */
    public string $kind = '';

    /** The completed log the follow-up was opened from. */
    #[Locked]
    public ?int $followUpOfId = null;

    public function mount(Devices $device, MaintenanceSchedule $schedule): void
    {
        $this->deviceId = $device->id;
        $this->form->initialize($device);

        $own = MaintenanceLogs::query()->open()->where('device_id', $device->id)->where('performed_by', auth()->id())->first();

        if ($own !== null) {
            $this->redirectRoute('maintenance-logs.edit', $own, navigate: true);

            return;
        }

        $this->kind = $schedule->defaultKind($this->device())->value;

        $requested = request()->integer('followUp');

        if ($requested > 0 && $device->maintenanceLogs()->completed()->whereKey($requested)->exists()) {
            $this->followUpOfId = $requested;
            $this->kind = MaintenanceKind::FollowUp->value;
        }
    }

    /** @return list<MaintenanceKind> */
    #[Computed]
    public function allowedKinds(): array
    {
        return app(MaintenanceSchedule::class)->allowedKinds($this->device());
    }

    /** Someone else's unfinished log, which stops a new one; with performer. */
    #[Computed]
    public function openLog(): ?MaintenanceLogs
    {
        return $this->device()->maintenanceLogs()->open()->with('performer')->where('performed_by', '!=', auth()->id())->first();
    }

    /** The completed log a follow-up would be linked to: the one asked for, else the latest. */
    #[Computed]
    public function followUpSource(): ?MaintenanceLogs
    {
        $completed = $this->device()->maintenanceLogs()->completed()->with('performer');

        return $this->followUpOfId === null
            ? $completed->latest('performed_at')->latest('id')->first()
            : $completed->whereKey($this->followUpOfId)->first();
    }

    #[Computed]
    public function device(): Devices
    {
        return Devices::query()->with(['equipmentType', 'itemTypeMapping.equipmentType'])->findOrFail($this->deviceId);
    }

    /** Why a log cannot be started, or null when it can. A NoChecklist blocker should link to the checklists page. */
    #[Computed]
    public function blocker(): ?MaintenanceBlocker
    {
        return $this->device()->maintenanceBlocker();
    }

    /** The checklist the log will follow (null when blocked). */
    #[Computed]
    public function checklist(): ?ChecklistTemplates
    {
        return $this->blocker() === null ? $this->device()->activeChecklist()?->loadCount('items') : null;
    }

    /** Create the draft (or resume the existing one) and open it. */
    public function start(): void
    {
        $this->form->kind = $this->kind;
        $this->form->follow_up_of_id = $this->followUpOfId;

        $log = $this->form->store();

        $this->redirectRoute('maintenance-logs.edit', $log, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.maintenance-logs.create');
    }
}
