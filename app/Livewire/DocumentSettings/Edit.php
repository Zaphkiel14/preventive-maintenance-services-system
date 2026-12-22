<?php

namespace App\Livewire\DocumentSettings;

use App\Enums\DocumentBody;
use App\Livewire\Forms\DocumentTemplateForm;
use App\Models\DocumentTemplates;
use App\Support\DocumentLogo;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Add/edit modal for one document template (name: document-template-edit). Open it with the Livewire event
 * `edit-document-template`: a template id to edit, nothing to add. Saving dispatches `document-template-saved`.
 */
class Edit extends Component
{
    use WithFileUploads;

    public DocumentTemplateForm $form;

    public function mount(): void
    {
        $this->form->initialize();
    }

    #[On('edit-document-template')]
    public function open(?int $id = null): void
    {
        Gate::authorize('manage-maintenance-setup');

        if ($id === null) {
            $this->form->initialize();
        } else {
            $this->form->load(DocumentTemplates::query()->findOrFail($id));
        }

        unset($this->template, $this->logoPreview, $this->hasCustomLogo, $this->checklistCount);
        Flux::modal('document-template-edit')->show();
    }

    /** The logo saving would leave: the picked file, else the template's own, else the bundled seal. */
    #[Computed]
    public function logoPreview(): ?string
    {
        Gate::authorize('manage-maintenance-setup');

        if ($this->form->logo !== null && $this->getErrorBag()->missing('form.logo')) {
            $picked = DocumentLogo::encode((string) $this->form->logo->get());

            if ($picked !== null) {
                return $picked;
            }
        }

        return DocumentLogo::dataUri($this->form->use_default_logo ? null : $this->template()?->logo);
    }

    /** True when something other than the bundled seal would be used, so "Use default logo" has something to do. */
    #[Computed]
    public function hasCustomLogo(): bool
    {
        return $this->form->logo !== null || (! $this->form->use_default_logo && $this->template()?->logo !== null);
    }

    /** How many checklist versions a change to this template affects. */
    #[Computed]
    public function checklistCount(): int
    {
        return $this->template()?->checklistTemplates()->count() ?? 0;
    }

    #[Computed]
    public function template(): ?DocumentTemplates
    {
        return $this->form->id === null ? null : DocumentTemplates::query()->find($this->form->id);
    }

    /** Check a picked file straight away. */
    public function updatedFormLogo(): void
    {
        Gate::authorize('manage-maintenance-setup');
        $this->form->use_default_logo = false;
        unset($this->logoPreview, $this->hasCustomLogo);
        $this->form->validateOnly('logo');
    }

    /** Choose the bundled seal; it takes effect when the template is saved. */
    public function useDefaultLogo(): void
    {
        Gate::authorize('manage-maintenance-setup');
        $this->form->reset('logo');
        $this->form->resetValidation('logo');
        $this->form->use_default_logo = true;

        unset($this->logoPreview, $this->hasCustomLogo);
    }

    public function save(): void
    {
        Gate::authorize('manage-maintenance-setup');
        $this->form->store();

        unset($this->template, $this->logoPreview, $this->hasCustomLogo);
        Flux::modal('document-template-edit')->close();
        Flux::toast(variant: 'success', text: __('Document template saved.'));
        $this->dispatch('document-template-saved');
    }

    public function render(): View
    {
        return view('livewire.document-settings.edit', ['bodies' => DocumentBody::cases()]);
    }
}
