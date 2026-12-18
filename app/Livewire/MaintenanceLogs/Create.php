<?php

namespace App\Livewire\MaintenanceLogs;

use App\Enums\MaintenanceBlocker;
use App\Livewire\Forms\MaintenanceLogForm;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\MaintenanceLogs;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The start page for a device's maintenance. If the user already has a draft for the device it redirects straight to
 * it; otherwise it shows the device and checklist with a Start button (nothing is created by just visiting).
 */
#[Title('Log maintenance')]
class Create extends Component
{
    #[Locked]
    public int $deviceId;

    public MaintenanceLogForm $form;

    public function mount(Devices $device): void
    {
        $this->deviceId = $device->id;
        $this->form->initialize($device);

        $draft = MaintenanceLogs::query()->draft()->where('device_id', $device->id)->where('performed_by', auth()->id())->first();

        if ($draft !== null) {
            $this->redirectRoute('maintenance-logs.edit', $draft, navigate: true);
        }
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
        $log = $this->form->store();

        $this->redirectRoute('maintenance-logs.edit', $log, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.maintenance-logs.create');
    }
}
