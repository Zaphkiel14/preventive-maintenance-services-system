<?php

namespace App\Livewire\Devices;

use App\Livewire\Forms\UnregisteredDeviceForm;
use App\Models\EquipmentTypes;
use App\Services\AdministrativeAreas\AdministrativeAreaService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

/**
 * Modal (name: record-unregistered-device) for equipment that exists only on paper. Open it with the Livewire
 * event `record-unregistered-device`. On save it dispatches `device-recorded` (id) and redirects to the device.
 *
 * `duplicates` lists the existing devices that look like this one. While it is not empty the device is not saved:
 * show "This looks like ..., open it instead" for each. A match with `overridable` true (same serial) can be
 * overridden by ticking `form.confirmDuplicate`; a property-number match never can.
 */
class RecordUnregistered extends Component
{
    public UnregisteredDeviceForm $form;

    /**
     * @var list<array{id: int, match: 'serial'|'property_number', overridable: bool, deleted: bool, source: string, property_number: string|null, serial_number: string|null, description: string|null, brand: string|null, model: string|null}>
     */
    public array $duplicates = [];

    public function mount(): void
    {
        $this->form->initialize();
    }

    #[On('record-unregistered-device')]
    public function open(): void
    {
        $this->form->initialize();
        $this->duplicates = [];

        Flux::modal('record-unregistered-device')->show();
    }

    /** A changed serial or property number invalidates an earlier duplicate check and confirmation. */
    public function updatedFormSerialNumber(): void
    {
        $this->resetDuplicates();
    }

    public function updatedFormPropertyNumber(): void
    {
        $this->resetDuplicates();
    }

    public function save(): void
    {
        $this->form->validate();

        $this->duplicates = $this->form->duplicates();

        if ($this->form->isBlockedByDuplicates()) {
            return;
        }

        $device = $this->form->store();

        Flux::modal('record-unregistered-device')->close();
        Flux::toast(variant: 'success', text: __('Recorded. It will be sent to IMS for registration.'));
        $this->dispatch('device-recorded', id: $device->id);

        $this->redirectRoute('devices.show', $device, navigate: true);
    }

    /**
     * Location choices grouped by top-level area. Empty while the API is unavailable with no earlier list;
     * the location is optional, so recording still works.
     *
     * @return Collection<int, array{label: string, options: Collection<array-key, string>}>
     */
    #[Computed]
    public function locationOptions(): Collection
    {
        try {
            return app(AdministrativeAreaService::class)->groupedOptions();
        } catch (Throwable $e) {
            report($e);

            return collect();
        }
    }

    private function resetDuplicates(): void
    {
        $this->duplicates = [];
        $this->form->confirmDuplicate = false;
    }

    public function render(): View
    {
        return view('livewire.devices.record-unregistered', [
            'types' => EquipmentTypes::query()->active()->orderBy('name')->get(),
        ]);
    }
}
