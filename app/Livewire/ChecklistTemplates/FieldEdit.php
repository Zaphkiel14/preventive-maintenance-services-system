<?php

namespace App\Livewire\ChecklistTemplates;

use App\Enums\ChecklistFieldSource;
use App\Enums\PrintColumn;
use App\Livewire\Forms\ChecklistTemplateFieldForm;
use App\Models\ChecklistTemplates;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Add/edit modal for one header field (name: checklist-field-edit), placed on the template page with the template id. Open it with the
 * Livewire event `edit-checklist-field`: an id to edit, nothing to add. Saving on a template that has maintenance logs creates a
 * new version and redirects to it.
 */
class FieldEdit extends Component
{
    #[Locked]
    public int $templateId;

    public ChecklistTemplateFieldForm $form;

    public bool $willCreateVersion = false;

    public function mount(int $templateId): void
    {
        $this->templateId = $templateId;
        $this->form->initialize();
    }

    #[On('edit-checklist-field')]
    public function open(?int $id = null): void
    {
        Gate::authorize('manage-maintenance-setup');
        $template = ChecklistTemplates::query()->findOrFail($this->templateId);

        if ($id === null) {
            $this->form->initialize();
        } else {
            $this->form->load($template->fields()->whereKey($id)->firstOrFail());
        }

        $this->willCreateVersion = $template->isLocked();

        Flux::modal('checklist-field-edit')->show();
    }

    public function save(): void
    {
        Gate::authorize('manage-maintenance-setup');
        $original = ChecklistTemplates::query()->findOrFail($this->templateId);
        $template = $this->form->store($original);

        Flux::modal('checklist-field-edit')->close();

        if ($template->isNot($original)) {
            Flux::toast(variant: 'success', text: __('This checklist has maintenance logs, so version :version was created.', ['version' => $template->version]));
            $this->redirectRoute('checklist-templates.show', $template, navigate: true);

            return;
        }

        Flux::toast(variant: 'success', text: __('Field saved.'));
        $this->dispatch('checklist-field-saved');
    }

    public function render(): View
    {
        return view('livewire.checklist-templates.field-edit', [
            'columns' => PrintColumn::cases(),
            'sources' => ChecklistFieldSource::cases(),
        ]);
    }
}
