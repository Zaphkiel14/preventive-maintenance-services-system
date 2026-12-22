<?php

namespace App\Livewire\ChecklistTemplates;

use App\Enums\MaintenanceFrequency;
use App\Livewire\Forms\ChecklistTemplateForm;
use App\Models\ChecklistTemplates;
use App\Models\DocumentTemplates;
use App\Models\EquipmentTypes;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Create/edit modal (name: checklist-template-edit). Open it with the Livewire event `edit-checklist-template`:
 * a template id to edit, or an equipment type id (`typeId`) to create one. The equipment type of an existing
 * template is fixed. `willCreateVersion` is true when saving will create a new version because logs exist.
 */
class Edit extends Component
{
    public ChecklistTemplateForm $form;

    public bool $willCreateVersion = false;

    public function mount(): void
    {
        $this->form->initialize();
    }

    #[On('edit-checklist-template')]
    public function open(?int $id = null, ?int $typeId = null): void
    {
        Gate::authorize('manage-maintenance-setup');
        if ($id === null) {
            $this->form->initialize($typeId === null ? null : EquipmentTypes::query()->find($typeId));
            $this->willCreateVersion = false;
        } else {
            $template = ChecklistTemplates::query()->findOrFail($id);
            $this->form->load($template);
            $this->willCreateVersion = $template->isLocked();
        }

        Flux::modal('checklist-template-edit')->show();
    }

    public function save(): void
    {
        Gate::authorize('manage-maintenance-setup');
        $template = $this->form->store();

        Flux::modal('checklist-template-edit')->close();
        Flux::toast(variant: 'success', text: __(':name saved (version :version).', ['name' => $template->name, 'version' => $template->version]));
        $this->dispatch('checklist-template-saved', id: $template->id);
    }

    public function render(): View
    {
        return view('livewire.checklist-templates.edit', [
            'types' => EquipmentTypes::query()->orderBy('name')->get(),
            'frequencies' => MaintenanceFrequency::cases(),
            'documentTemplates' => DocumentTemplates::query()->orderBy('name')->get(),
        ]);
    }
}
