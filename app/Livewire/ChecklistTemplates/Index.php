<?php

namespace App\Livewire\ChecklistTemplates;

use App\Models\ChecklistTemplates;
use App\Models\EquipmentTypes;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Checklists')]
class Index extends Component
{
    /** Equipment type id to filter by; null shows every type. */
    public ?int $equipmentTypeId = null;

    /**
     * Templates, newest version first within each type. Each has items_count and maintenance_logs_count; a template
     * with logs is locked (editing it creates a new version).
     *
     * @return Collection<int, ChecklistTemplates>
     */
    #[Computed]
    public function templates(): Collection
    {
        return ChecklistTemplates::query()
            ->with('equipmentType')
            ->withCount(['items', 'maintenanceLogs'])
            ->when($this->equipmentTypeId !== null, fn ($query) => $query->where('equipment_type_id', $this->equipmentTypeId))
            ->orderBy('equipment_type_id')
            ->orderByDesc('version')
            ->get();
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
        ChecklistTemplates::query()->findOrFail($id)->update(['is_active' => false]);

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

        unset($this->templates);
        Flux::toast(variant: 'success', text: __('Checklist deleted.'));
    }

    public function render(): View
    {
        return view('livewire.checklist-templates.index');
    }
}
