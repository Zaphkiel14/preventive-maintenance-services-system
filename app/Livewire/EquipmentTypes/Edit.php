<?php

namespace App\Livewire\EquipmentTypes;

use App\Enums\MaintenanceFrequency;
use App\Livewire\Forms\EquipmentTypeForm;
use App\Models\EquipmentTypes;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Create/edit modal (name: equipment-type-edit). Open it with the Livewire event `edit-equipment-type`
 * (an id to edit, nothing to create).
 */
class Edit extends Component
{
    public EquipmentTypeForm $form;

    public function mount(): void
    {
        $this->form->initialize();
    }

    #[On('edit-equipment-type')]
    public function open(?int $id = null): void
    {
        Gate::authorize('manage-maintenance-setup');
        if ($id === null) {
            $this->form->initialize();
        } else {
            $this->form->load(EquipmentTypes::query()->findOrFail($id));
        }

        Flux::modal('equipment-type-edit')->show();
    }

    public function save(): void
    {
        Gate::authorize('manage-maintenance-setup');
        $type = $this->form->store();

        Flux::modal('equipment-type-edit')->close();
        Flux::toast(variant: 'success', text: __(':name saved.', ['name' => $type->name]));
        $this->dispatch('equipment-type-saved', id: $type->id);
    }

    public function render(): View
    {
        return view('livewire.equipment-types.edit', ['frequencies' => MaintenanceFrequency::cases()]);
    }
}
