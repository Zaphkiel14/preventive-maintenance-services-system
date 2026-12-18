<?php

namespace App\Livewire\ChecklistTemplates;

use App\Models\ChecklistTemplateItems;
use App\Models\ChecklistTemplates;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The builder for one template. Every change to a template that has maintenance logs first creates a new version
 * and redirects here to it, so history is never rewritten.
 */
class Show extends Component
{
    #[Locked]
    public int $templateId;

    public function mount(ChecklistTemplates $template): void
    {
        Gate::authorize('manage-maintenance-setup');
        $this->templateId = $template->id;
    }

    #[Computed]
    public function template(): ChecklistTemplates
    {
        return ChecklistTemplates::query()->with('equipmentType')->withCount('maintenanceLogs')->findOrFail($this->templateId);
    }

    /**
     * @return Collection<int, ChecklistTemplateItems>
     */
    #[Computed]
    public function items(): Collection
    {
        return $this->template()->items()->get();
    }

    /** True when the template has maintenance logs, so an edit will create a new version. */
    #[Computed]
    public function isLocked(): bool
    {
        return $this->template()->maintenance_logs_count > 0;
    }

    #[On('checklist-template-item-saved')]
    public function refreshItems(): void
    {
        unset($this->template, $this->items, $this->isLocked);
    }

    public function activate(): void
    {
        Gate::authorize('manage-maintenance-setup');
        $this->template()->activate();

        unset($this->template);
        Flux::toast(variant: 'success', text: __('Checklist activated.'));
    }

    public function deactivate(): void
    {
        Gate::authorize('manage-maintenance-setup');
        $this->template()->update(['is_active' => false]);

        unset($this->template);
        Flux::toast(variant: 'success', text: __('Checklist deactivated.'));
    }

    public function deleteItem(int $itemId): void
    {
        $this->editable(fn (ChecklistTemplates $template, array $itemMap) => $template->items()->whereKey($itemMap[$itemId] ?? $itemId)->delete());
    }

    public function moveUp(int $itemId): void
    {
        $this->move($itemId, -1);
    }

    public function moveDown(int $itemId): void
    {
        $this->move($itemId, 1);
    }

    /**
     * Save a new order (for drag and drop): every item id of the template, in the order wanted.
     *
     * @param  list<int|string>  $orderedItemIds
     */
    public function reorder(array $orderedItemIds): void
    {
        $this->editable(function (ChecklistTemplates $template, array $itemMap) use ($orderedItemIds): void {
            $ids = collect($orderedItemIds)->map(fn ($id): int => $itemMap[(int) $id] ?? (int) $id);
            $this->renumber($template, $ids->all());
        });
    }

    private function move(int $itemId, int $direction): void
    {
        $this->editable(function (ChecklistTemplates $template, array $itemMap) use ($itemId, $direction): void {
            $ids = $template->items()->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
            $index = array_search($itemMap[$itemId] ?? $itemId, $ids, true);

            if ($index === false) {
                return;
            }

            $target = $index + $direction;

            if ($target < 0 || $target >= count($ids)) {
                return;
            }

            [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
            $this->renumber($template, $ids);
        });
    }

    /**
     * @param  array<int, int>  $orderedIds
     */
    private function renumber(ChecklistTemplates $template, array $orderedIds): void
    {
        foreach (array_values($orderedIds) as $position => $id) {
            $template->items()->whereKey($id)->update(['sort_order' => $position + 1]);
        }
    }

    /**
     * Run a change on the template, or on a new version of it when it has maintenance logs (then redirect there).
     *
     * @param  callable(ChecklistTemplates, array<int, int>): mixed  $change
     */
    private function editable(callable $change): void
    {
        Gate::authorize('manage-maintenance-setup');
        $template = ChecklistTemplates::query()->findOrFail($this->templateId);
        $itemMap = [];
        $versioned = false;

        if ($template->isLocked()) {
            [$template, $itemMap] = $template->createNewVersion();
            $versioned = true;
        }

        $change($template, $itemMap);

        if ($versioned) {
            Flux::toast(variant: 'success', text: __('This checklist has maintenance logs, so version :version was created.', ['version' => $template->version]));
            $this->redirectRoute('checklist-templates.show', $template, navigate: true);

            return;
        }

        unset($this->items);
    }

    public function render(): View
    {
        return view('livewire.checklist-templates.show');
    }
}
