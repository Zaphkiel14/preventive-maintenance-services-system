<?php

namespace App\Livewire\EquipmentTypes;

use App\Enums\MaintenanceFrequency;
use App\Livewire\Concerns\PaginatesTables;
use App\Livewire\Concerns\SortsTable;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Services\MaintenanceSchedule;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The equipment types, with the number of devices each one covers and the frequency actually in use.
 *
 * @property-read array<int, array{frequency: MaintenanceFrequency, fromChecklist: bool}> $frequenciesInUse
 */
#[Title('Equipment types')]
class Index extends Component
{
    use PaginatesTables;
    use SortsTable;

    public string $search = '';

    public string $sortBy = 'name';

    public string $sortDirection = 'asc';

    /**
     * `devices_count` counts by resolved type: a device's own override, else the type mapped to its IMS item.
     *
     * @return LengthAwarePaginator<int, EquipmentTypes>
     */
    #[Computed]
    public function types(): LengthAwarePaginator
    {
        $query = EquipmentTypes::query()
            ->withCount(['itemMappings', 'checklistTemplates'])
            ->addSelect(['devices_count' => Devices::query()->ofResolvedType(DB::raw('equipment_types.id'))->selectRaw('count(*)')])
            ->when($this->search !== '', fn ($query) => $query->where(function ($query): void {
                $query->where('name', 'like', "%{$this->search}%")->orWhere('code', 'like', "%{$this->search}%");
            }));

        if ($this->sortColumn() !== 'default_frequency') {
            return $this->pageOf($this->applySort($query)->orderBy('id'));
        }

        // By the frequency in use, shortest first. The database can't order by it, so every type is sorted, then paged.
        $frequencies = $this->frequenciesInUse;

        return $this->pageOfItems($query->orderBy('id')->get()->toBase()
            ->sortBy(fn (EquipmentTypes $type): int => $frequencies[$type->id]['frequency']->months(), descending: $this->sortDirection() === 'desc')
            ->values());
    }

    /**
     * The frequency maintenance is really scheduled by, per type id: the active checklist's, else the type's default.
     *
     * @return array<int, array{frequency: MaintenanceFrequency, fromChecklist: bool}>
     */
    #[Computed]
    public function frequenciesInUse(): array
    {
        $checklists = app(MaintenanceSchedule::class)->checklistFrequencies();
        $inUse = [];

        foreach (EquipmentTypes::query()->get() as $type) {
            $inUse[$type->id] = [
                'frequency' => $checklists->get($type->id) ?? $type->default_frequency,
                'fromChecklist' => $checklists->has($type->id),
            ];
        }

        return $inUse;
    }

    /** @return array<string, string> */
    public function sortOptions(): array
    {
        return [
            'name' => __('Name'),
            'code' => __('Code'),
            'default_frequency' => __('Frequency'),
            'devices_count' => __('Devices'),
            'item_mappings_count' => __('Mapped items'),
            'checklist_templates_count' => __('Checklists'),
            'is_active' => __('Status'),
        ];
    }

    public function updated(string $property): void
    {
        if ($property === 'search') {
            $this->resetPage();
        }
    }

    protected function afterSort(): void
    {
        $this->resetPage();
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
        unset($this->types, $this->frequenciesInUse);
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
