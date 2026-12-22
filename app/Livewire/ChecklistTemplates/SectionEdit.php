<?php

namespace App\Livewire\ChecklistTemplates;

use App\Enums\PrintColumn;
use App\Livewire\Forms\ChecklistTemplateSectionForm;
use App\Models\ChecklistTemplates;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Add/edit modal for one section (name: checklist-section-edit), placed on the template page with the template id. Open it with the
 * Livewire event `edit-checklist-section`: an id to edit, nothing to add. Saving on a template that has maintenance logs creates a
 * new version and redirects to it.
 */
class SectionEdit extends Component
{
    #[Locked]
    public int $templateId;

    public ChecklistTemplateSectionForm $form;

    public bool $willCreateVersion = false;

    public function mount(int $templateId): void
    {
        $this->templateId = $templateId;
        $this->form->initialize();
    }

    #[On('edit-checklist-section')]
    public function open(?int $id = null): void
    {
        Gate::authorize('manage-maintenance-setup');
        $template = ChecklistTemplates::query()->findOrFail($this->templateId);

        if ($id === null) {
            $this->form->initialize();
        } else {
            $this->form->load($template->sections()->whereKey($id)->firstOrFail());
        }

        $this->willCreateVersion = $template->isLocked();

        Flux::modal('checklist-section-edit')->show();
    }

    public function save(): void
    {
        Gate::authorize('manage-maintenance-setup');
        $original = ChecklistTemplates::query()->findOrFail($this->templateId);
        $template = $this->form->store($original);

        Flux::modal('checklist-section-edit')->close();

        if ($template->isNot($original)) {
            Flux::toast(variant: 'success', text: __('This checklist has maintenance logs, so version :version was created.', ['version' => $template->version]));
            $this->redirectRoute('checklist-templates.show', $template, navigate: true);

            return;
        }

        Flux::toast(variant: 'success', text: __('Section saved.'));
        $this->dispatch('checklist-section-saved');
    }

    public function render(): View
    {
        return view('livewire.checklist-templates.section-edit', [
            'columns' => PrintColumn::cases(),
        ]);
    }
}
