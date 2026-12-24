<?php

namespace App\Livewire\DocumentSettings;

use App\Livewire\Concerns\PaginatesTables;
use App\Models\DocumentTemplates;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The document templates checklists can print with.
 */
#[Title('Document settings')]
class Index extends Component
{
    use PaginatesTables;

    public function mount(): void
    {
        Gate::authorize('manage-maintenance-setup');
    }

    /**
     * By name, each with checklist_templates_count (the checklist versions using it).
     *
     * @return LengthAwarePaginator<int, DocumentTemplates>
     */
    #[Computed]
    public function templates(): LengthAwarePaginator
    {
        return $this->pageOf(DocumentTemplates::query()->withCount('checklistTemplates')->orderBy('name')->orderBy('id'));
    }

    #[On('document-template-saved')]
    public function refreshList(): void
    {
        unset($this->templates);
    }

    public function duplicate(int $id): void
    {
        Gate::authorize('manage-maintenance-setup');
        $copy = DocumentTemplates::query()->findOrFail($id)->duplicate();

        unset($this->templates);
        Flux::toast(variant: 'success', text: __(':name created.', ['name' => $copy->name]));
    }

    /** Delete a template no checklist version uses. */
    public function delete(int $id): void
    {
        Gate::authorize('manage-maintenance-setup');

        if (! DocumentTemplates::query()->findOrFail($id)->deleteIfUnused()) {
            Flux::toast(variant: 'danger', text: __('Checklists use this template, so it cannot be deleted.'));

            return;
        }

        unset($this->templates);
        Flux::toast(variant: 'success', text: __('Document template deleted.'));
    }

    public function render(): View
    {
        return view('livewire.document-settings.index');
    }
}
