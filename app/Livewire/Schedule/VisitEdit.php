<?php

namespace App\Livewire\Schedule;

use App\Livewire\Forms\MaintenanceVisitForm;
use App\Models\Devices;
use App\Models\MaintenanceVisits;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Plan/change modal (name: visit-edit). Open it with the Livewire event `edit-visit` (an id to change, else a new visit,
 * optionally on a date). Dispatches `visit-saved`.
 *
 * @property-read Collection<int, Devices> $availableDevices
 */
class VisitEdit extends Component
{
    public MaintenanceVisitForm $form;

    /** True once the user has ticked or unticked a device, so that changing the day no longer ticks afresh. */
    #[Locked]
    public bool $ticksChanged = false;

    public function mount(): void
    {
        $this->form->initialize();
    }

    #[On('edit-visit')]
    public function open(?int $id = null, ?string $date = null): void
    {
        if ($id === null) {
            $this->form->initialize($date);
        } else {
            $this->form->load(MaintenanceVisits::query()->findOrFail($id));
        }

        $this->ticksChanged = false;
        $this->forgetLists();
        Flux::modal('visit-edit')->show();
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'form.device_ids')) {
            $this->ticksChanged = true;
        }

        // Another office starts afresh.
        if ($property === 'form.location') {
            $this->ticksChanged = false;
            $this->form->resetDevices();
        }

        // A new, untouched visit is ticked for its day; a saved or hand-picked one keeps what is still offered.
        if ($property === 'form.visit_on') {
            $this->form->visitId === null && ! $this->ticksChanged ? $this->form->resetDevices() : $this->form->keepAvailableDevices();
        }

        $this->forgetLists();
    }

    public function save(): void
    {
        $visit = $this->form->store();

        Flux::modal('visit-edit')->close();
        Flux::toast(variant: 'success', text: __('Visit saved.'));
        $this->dispatch('visit-saved', id: $visit->id);
    }

    /**
     * @return Collection<int, Devices>
     */
    #[Computed]
    public function availableDevices(): Collection
    {
        return $this->form->availableDevices();
    }

    /** How many of the ticked devices are due before the visit day. */
    #[Computed]
    public function lateCount(): int
    {
        $selected = $this->form->selectedIds();
        $day = (string) $this->form->visit_on;

        return $this->availableDevices
            ->filter(fn (Devices $device): bool => in_array($device->id, $selected, true)
                && $device->next_maintenance_due_on !== null
                && $device->next_maintenance_due_on->toDateString() < $day)
            ->count();
    }

    /**
     * Who a visit can be given to; empty for anyone but an administrator.
     *
     * @return array<int, string> names keyed by user id
     */
    #[Computed]
    public function technicians(): array
    {
        if (! Auth::user()?->is_admin) {
            return [];
        }

        return User::query()->where('email', 'not like', '%@service.invalid')->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * The offices with equipment that can be serviced.
     *
     * @return array<int|string, string> labels keyed by the value to put in form.location
     */
    #[Computed]
    public function locations(): array
    {
        $offices = [];
        $hasNone = false;

        foreach (Devices::query()->loggable()->distinct()->orderBy('location')->pluck('location') as $location) {
            if (blank($location)) {
                $hasNone = true;
            } else {
                $offices[(string) $location] = (string) $location;
            }
        }

        // Not a spread, which would renumber an office named like a number.
        return $hasNone ? $offices + [MaintenanceVisits::NO_OFFICE => __('No office recorded')] : $offices;
    }

    public function render(): View
    {
        return view('livewire.schedule.visit-edit');
    }

    private function forgetLists(): void
    {
        unset($this->availableDevices, $this->lateCount);
    }
}
