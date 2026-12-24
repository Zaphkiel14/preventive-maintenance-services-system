<?php

namespace App\Livewire\ChecklistTemplates;

use App\Enums\MaintenanceFrequency;
use App\Livewire\Concerns\PaginatesTables;
use App\Livewire\Concerns\SortsTable;
use App\Models\ChecklistTemplates;
use App\Models\EquipmentTypes;
use App\Services\MaintenanceSchedule;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Checklists')]
class Index extends Component
{
    use PaginatesTables;
    use SortsTable;

    /** A sortOptions() key, or '' for the default order (by type, newest version first). */
    public string $sortBy = '';

    public string $sortDirection = 'asc';

    /** Equipment type id to filter by; null shows every type. */
    public ?int $equipmentTypeId = null;

    /**
     * Templates in the chosen order, by default newest version first within each type. Each has items_count and maintenance_logs_count; a template
     * with logs is locked (editing it creates a new version).
     *
     * @return LengthAwarePaginator<int, ChecklistTemplates>
     */
    #[Computed]
    public function templates(): LengthAwarePaginator
    {
        $query = ChecklistTemplates::query()
            ->with('equipmentType')
            ->withCount(['items', 'maintenanceLogs'])
            ->when($this->equipmentTypeId !== null, fn ($query) => $query->where('equipment_type_id', $this->equipmentTypeId));

        return $this->pageOf($this->applySort($query)->orderBy('id'));
    }

    /** @return array<string, string> */
    public function sortOptions(): array
    {
        return [
            'name' => __('Checklist'),
            'equipment_type' => __('Equipment type'),
            'frequency' => __('Frequency'),
            'version' => __('Version'),
            'items_count' => __('Items'),
            'status' => __('Status'),
        ];
    }

    public function updated(string $property): void
    {
        if ($property === 'equipmentTypeId') {
            $this->resetPage();
        }
    }

    protected function afterSort(): void
    {
        $this->resetPage();
        unset($this->templates);
    }

    /**
     * @param  Builder<ChecklistTemplates>  $query
     * @return Builder<ChecklistTemplates>
     */
    private function applySort(Builder $query): Builder
    {
        $direction = $this->sortDirection();

        return match ($this->sortColumn()) {
            'name' => $query->orderByRaw('lower(name) '.$direction),
            'equipment_type' => $query->orderByRaw('(select lower(equipment_types.name) from equipment_types where equipment_types.id = checklist_templates.equipment_type_id) '.$direction),
            // Shortest interval first, not alphabetically.
            'frequency' => $this->orderByRank($query, 'frequency', array_values(collect(MaintenanceFrequency::cases())
                ->sortBy(fn (MaintenanceFrequency $frequency): int => $frequency->months())
                ->map(fn (MaintenanceFrequency $frequency): string => $frequency->value)
                ->all()), $direction),
            'version' => $query->orderBy('version', $direction),
            'items_count' => $query->orderBy('items_count', $direction),
            'status' => $query->orderBy('is_active', $direction),
            default => $query->orderBy('equipment_type_id')->orderByDesc('version'),
        };
    }

    /**
     * @return Collection<int, EquipmentTypes>
     */
    #[Computed]
    public function equipmentTypes(): Collection
    {
        return EquipmentTypes::query()->orderBy('name')->get();
    }

    #[On('checklist-template-saved')]
    public function refreshList(): void
    {
        unset($this->templates);
    }

    /** Make the template the only active one of its type. */
    public function activate(int $id): void
    {
        Gate::authorize('manage-maintenance-setup');
        ChecklistTemplates::query()->findOrFail($id)->activate();

        unset($this->templates);
        Flux::toast(variant: 'success', text: __('Checklist activated.'));
    }

    public function deactivate(int $id): void
    {
        Gate::authorize('manage-maintenance-setup');
        ChecklistTemplates::query()->findOrFail($id)->deactivate();

        unset($this->templates);
        Flux::toast(variant: 'success', text: __('Checklist deactivated.'));
    }

    /** Delete a template no maintenance log used. */
    public function delete(int $id): void
    {
        Gate::authorize('manage-maintenance-setup');
        $template = ChecklistTemplates::query()->findOrFail($id);

        if ($template->isLocked()) {
            Flux::toast(variant: 'danger', text: __('This checklist has maintenance logs. Deactivate it instead.'));

            return;
        }

        $template->delete();
        app(MaintenanceSchedule::class)->refreshType($template->equipment_type_id);

        unset($this->templates);
        Flux::toast(variant: 'success', text: __('Checklist deleted.'));
    }

    public function render(): View
    {
        return view('livewire.checklist-templates.index');
    }
}
