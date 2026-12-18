<?php

namespace App\Livewire\EquipmentTypes;

use App\Models\EquipmentTypes;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Equipment types')]
class Index extends Component
{
    public string $search = '';

    /**
     * @return Collection<int, EquipmentTypes>
     */
    #[Computed]
    public function types(): Collection
    {
        return EquipmentTypes::query()
            ->withCount(['devices', 'itemMappings', 'checklistTemplates'])
            ->when($this->search !== '', fn ($query) => $query->where(function ($query): void {
                $query->where('name', 'like', "%{$this->search}%")->orWhere('code', 'like', "%{$this->search}%");
            }))
            ->orderBy('name')
            ->get();
    }

    /** Rerender after the edit modal saves. */
    #[On('equipment-type-saved')]
    public function refreshList(): void
    {
        unset($this->types);
    }

    public function toggleActive(int $id): void
    {
        Gate::authorize('manage-maintenance-setup');
        $type = EquipmentTypes::query()->findOrFail($id);
        $type->update(['is_active' => ! $type->is_active]);

        unset($this->types);
        Flux::toast(variant: 'success', text: $type->is_active ? __('Equipment type activated.') : __('Equipment type deactivated.'));
    }

    /**
     * Delete a type nothing uses. One with devices, mappings or templates can only be deactivated.
     */
    public function delete(int $id): void
    {
        Gate::authorize('manage-maintenance-setup');
        $type = EquipmentTypes::query()->withCount(['devices', 'itemMappings', 'checklistTemplates'])->findOrFail($id);

        if ($type->devices_count > 0 || $type->item_mappings_count > 0 || $type->checklist_templates_count > 0) {
            Flux::toast(variant: 'danger', text: __('This type is in use. Deactivate it instead.'));

            return;
        }

        $type->delete();

        unset($this->types);
        Flux::toast(variant: 'success', text: __('Equipment type deleted.'));
    }

    public function render(): View
    {
        return view('livewire.equipment-types.index');
    }
}
