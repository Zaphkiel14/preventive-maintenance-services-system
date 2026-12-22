<?php

namespace App\Livewire\EquipmentTypes;

use App\Enums\MaintenanceFrequency;
use App\Livewire\Concerns\SortsTable;
use App\Models\EquipmentTypes;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Equipment types')]
class Index extends Component
{
    use SortsTable;

    public string $search = '';

    public string $sortBy = 'name';

    public string $sortDirection = 'asc';

    /**
     * @return Collection<int, EquipmentTypes>
     */
    #[Computed]
    public function types(): Collection
    {
        $query = EquipmentTypes::query()
            ->withCount(['devices', 'itemMappings', 'checklistTemplates'])
            ->when($this->search !== '', fn ($query) => $query->where(function ($query): void {
                $query->where('name', 'like', "%{$this->search}%")->orWhere('code', 'like', "%{$this->search}%");
            }));

        return $this->applySort($query)->orderBy('id')->get();
    }

    /** @return array<string, string> */
    public function sortOptions(): array
    {
        return [
            'name' => __('Name'),
            'code' => __('Code'),
            'default_frequency' => __('Default frequency'),
            'devices_count' => __('Devices'),
            'item_mappings_count' => __('Mapped items'),
            'checklist_templates_count' => __('Checklists'),
            'is_active' => __('Status'),
        ];
    }

    /** The list is not paginated: only drop the computed copy. */
    protected function afterSort(): void
    {
        unset($this->types);
    }

    /**
     * @param  Builder<EquipmentTypes>  $query
     * @return Builder<EquipmentTypes>
     */
    private function applySort(Builder $query): Builder
    {
        $direction = $this->sortDirection();

        return match ($this->sortColumn()) {
            'code' => $query->orderByRaw('lower(code) '.$direction),
            // Shortest interval first, not alphabetically.
            'default_frequency' => $this->orderByRank($query, 'default_frequency', array_values(collect(MaintenanceFrequency::cases())
                ->sortBy(fn (MaintenanceFrequency $frequency): int => $frequency->months())
                ->map(fn (MaintenanceFrequency $frequency): string => $frequency->value)
                ->all()), $direction),
            'devices_count' => $query->orderBy('devices_count', $direction),
            'item_mappings_count' => $query->orderBy('item_mappings_count', $direction),
            'checklist_templates_count' => $query->orderBy('checklist_templates_count', $direction),
            'is_active' => $query->orderBy('is_active', $direction),
            default => $query->orderBy('name', $direction),
        };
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
