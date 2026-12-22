<?php

namespace App\Livewire\ChecklistTemplates;

use App\Enums\ChecklistResponseType;
use App\Livewire\Forms\ChecklistTemplateItemForm;
use App\Models\ChecklistTemplates;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Add/edit modal for one checklist item (name: checklist-item-edit), placed on the template page with the
 * template id: `<livewire:checklist-templates.item-edit :template-id="$template->id" />`. Open it with the Livewire
 * event `edit-checklist-item`: an item id to edit, nothing (or a sectionId) to add. Saving on a template that has maintenance logs
 * creates a new version and redirects to it.
 */
class ItemEdit extends Component
{
    #[Locked]
    public int $templateId;

    public ChecklistTemplateItemForm $form;

    public bool $willCreateVersion = false;

    public function mount(int $templateId): void
    {
        $this->templateId = $templateId;
        $this->form->initialize();
    }

    #[On('edit-checklist-item')]
    public function open(?int $id = null, ?int $sectionId = null): void
    {
        Gate::authorize('manage-maintenance-setup');
        $template = ChecklistTemplates::query()->findOrFail($this->templateId);

        if ($id === null) {
            $this->form->initialize($sectionId === null ? null : $template->sections()->whereKey($sectionId)->firstOrFail()->id);
        } else {
            $this->form->load($template->items()->whereKey($id)->firstOrFail());
        }

        $this->willCreateVersion = $template->isLocked();

        Flux::modal('checklist-item-edit')->show();
    }

    public function save(): void
    {
        Gate::authorize('manage-maintenance-setup');
        $original = ChecklistTemplates::query()->findOrFail($this->templateId);
        $template = $this->form->store($original);

        Flux::modal('checklist-item-edit')->close();

        if ($template->isNot($original)) {
            Flux::toast(variant: 'success', text: __('This checklist has maintenance logs, so version :version was created.', ['version' => $template->version]));
            $this->redirectRoute('checklist-templates.show', $template, navigate: true);

            return;
        }

        Flux::toast(variant: 'success', text: __('Item saved.'));
        $this->dispatch('checklist-template-item-saved');
    }

    public function render(): View
    {
        return view('livewire.checklist-templates.item-edit', [
            'responseTypes' => ChecklistResponseType::cases(),
            'sections' => ChecklistTemplates::query()->findOrFail($this->templateId)->sections,
        ]);
    }
}
