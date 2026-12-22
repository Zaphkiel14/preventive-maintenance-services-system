<?php

namespace App\Livewire\ChecklistTemplates;

use App\Models\ChecklistTemplateFields;
use App\Models\ChecklistTemplateItems;
use App\Models\ChecklistTemplates;
use App\Models\ChecklistTemplateSections;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        return ChecklistTemplates::query()->with(['equipmentType', 'documentTemplate'])->withCount('maintenanceLogs')->findOrFail($this->templateId);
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

    /**
     * The sections in print order, each with its items. Items without a section are only in items().
     *
     * @return Collection<int, ChecklistTemplateSections>
     */
    #[Computed]
    public function sections(): Collection
    {
        return $this->template()->sections()->with('items')->get();
    }

    /**
     * The header fields in print order.
     *
     * @return Collection<int, ChecklistTemplateFields>
     */
    #[Computed]
    public function fields(): Collection
    {
        return $this->template()->fields()->get();
    }

    #[On('checklist-template-item-saved')]
    #[On('checklist-section-saved')]
    #[On('checklist-field-saved')]
    public function refreshItems(): void
    {
        unset($this->template, $this->items, $this->sections, $this->fields, $this->isLocked);
    }

    /** The details modal saved; follow it when it created a new version. */
    #[On('checklist-template-saved')]
    public function templateSaved(int $id): void
    {
        if ($id !== $this->templateId) {
            $this->redirectRoute('checklist-templates.show', $id, navigate: true);

            return;
        }

        $this->refreshItems();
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
        if (! $this->owns('items', $itemId)) {
            return;
        }

        $this->editable(fn (ChecklistTemplates $template, array $itemMap) => $template->items()->whereKey($itemMap[$itemId] ?? $itemId)->delete());
    }

    /** Delete a section together with its items. */
    public function deleteSection(int $id): void
    {
        if (! $this->owns('sections', $id)) {
            return;
        }

        $this->editable(function (ChecklistTemplates $template, array $itemMap, array $sectionMap) use ($id): void {
            $sectionId = $sectionMap[$id] ?? $id;
            $template->items()->where('section_id', $sectionId)->delete();
            $template->sections()->whereKey($sectionId)->delete();
        });
    }

    public function deleteField(int $id): void
    {
        if (! $this->owns('fields', $id)) {
            return;
        }

        $this->editable(fn (ChecklistTemplates $template, array $itemMap, array $sectionMap, array $fieldMap) => $template->fields()->whereKey($fieldMap[$id] ?? $id)->delete());
    }

    public function moveUp(int $itemId): void
    {
        $this->move($itemId, -1);
    }

    public function moveDown(int $itemId): void
    {
        $this->move($itemId, 1);
    }

    public function moveSectionUp(int $id): void
    {
        $this->moveWithinColumn('sections', $id, -1);
    }

    public function moveSectionDown(int $id): void
    {
        $this->moveWithinColumn('sections', $id, 1);
    }

    public function moveFieldUp(int $id): void
    {
        $this->moveWithinColumn('fields', $id, -1);
    }

    public function moveFieldDown(int $id): void
    {
        $this->moveWithinColumn('fields', $id, 1);
    }

    /**
     * Save a new order (for drag and drop): every item id of the template, in the order wanted.
     *
     * @param  list<int|string>  $orderedItemIds
     */
    public function reorder(array $orderedItemIds): void
    {
        Gate::authorize('manage-maintenance-setup');

        $ids = array_map(intval(...), $orderedItemIds);
        $own = $this->template()->items()->pluck('id')->map(fn ($id): int => (int) $id)->all();

        // Anything but each of this template's items exactly once is ignored, before a new version could be made.
        if (count($ids) !== count($own) || array_diff($own, $ids) !== []) {
            return;
        }

        $this->editable(function (ChecklistTemplates $template, array $itemMap) use ($ids): void {
            $this->renumber($template->items(), array_map(fn (int $id): int => $itemMap[$id] ?? $id, $ids));
        });
    }

    /**
     * Move an item within its section. A main item takes its sub-items with it and skips over its neighbour's; a
     * sub-item moves one row, so it can pass to the item above or below, but never to the top of the section.
     */
    private function move(int $itemId, int $direction): void
    {
        Gate::authorize('manage-maintenance-setup');

        $items = $this->template()->items()->get();
        $item = $items->firstWhere('id', $itemId);

        if ($item === null) {
            return;
        }

        $group = $items->where('section_id', $item->section_id)->values();

        if ($item->is_sub_item) {
            $ids = $group->pluck('id')->all();
            $index = (int) array_search($itemId, $ids, true);
            $target = $index + $direction;

            if ($target < 1 || $target >= count($ids)) {
                return;
            }

            [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
        } else {
            $blocks = [];

            foreach ($group as $row) {
                if ($row->is_sub_item && $blocks !== []) {
                    $blocks[count($blocks) - 1][] = $row->id;
                } else {
                    $blocks[] = [$row->id];
                }
            }

            $index = (int) collect($blocks)->search(fn (array $block): bool => $block[0] === $itemId);
            $target = $index + $direction;

            if ($target < 0 || $target >= count($blocks)) {
                return;
            }

            [$blocks[$index], $blocks[$target]] = [$blocks[$target], $blocks[$index]];
            $ids = array_merge(...$blocks);
        }

        // Put the section's new order back into the places its items held among all the template's items.
        $inGroup = array_flip($ids);
        $queue = $ids;
        $all = $items->map(function (ChecklistTemplateItems $row) use ($inGroup, &$queue): int {
            return isset($inGroup[$row->id]) ? (int) array_shift($queue) : $row->id;
        })->all();

        $this->editable(function (ChecklistTemplates $template, array $itemMap) use ($all): void {
            $this->renumber($template->items(), array_map(fn (int $id): int => $itemMap[$id] ?? $id, $all));
        });
    }

    /**
     * Swap a section or header field with its neighbour in the same printed column.
     *
     * @param  'sections'|'fields'  $relation
     */
    private function moveWithinColumn(string $relation, int $id, int $direction): void
    {
        Gate::authorize('manage-maintenance-setup');

        $rows = $this->template()->{$relation}()->get();
        $row = $rows->firstWhere('id', $id);

        if ($row === null) {
            return;
        }

        $column = $rows->where('print_column', $row->print_column)->values();
        $index = $column->search(fn ($other): bool => $other->id === $id);
        $neighbour = $column->get($index + $direction);

        if ($neighbour === null) {
            return;
        }

        $ids = $rows->map(fn ($other): int => match ($other->id) {
            $id => $neighbour->id,
            $neighbour->id => $id,
            default => $other->id,
        })->all();

        $this->editable(function (ChecklistTemplates $template, array $itemMap, array $sectionMap, array $fieldMap) use ($relation, $ids): void {
            $map = $relation === 'sections' ? $sectionMap : $fieldMap;
            $this->renumber($template->{$relation}(), array_map(fn (int $id): int => $map[$id] ?? $id, $ids));
        });
    }

    /**
     * Set sort_order from the list's order; ids that are not in the relation change nothing.
     *
     * @param  HasMany<covariant Model, ChecklistTemplates>  $relation
     * @param  array<int, int>  $orderedIds
     */
    private function renumber(HasMany $relation, array $orderedIds): void
    {
        foreach (array_values($orderedIds) as $position => $id) {
            $relation->clone()->whereKey($id)->update(['sort_order' => $position + 1]);
        }
    }

    /** Whether an id sent by the browser belongs to this template. */
    private function owns(string $relation, int $id): bool
    {
        Gate::authorize('manage-maintenance-setup');

        return $this->template()->{$relation}()->whereKey($id)->exists();
    }

    /**
     * Run a change on the template, or on a new version of it when it has maintenance logs (then redirect there).
     *
     * @param  callable(ChecklistTemplates, array<int, int>, array<int, int>, array<int, int>): mixed  $change
     */
    private function editable(callable $change): void
    {
        Gate::authorize('manage-maintenance-setup');
        $template = ChecklistTemplates::query()->findOrFail($this->templateId);
        $itemMap = $sectionMap = $fieldMap = [];
        $versioned = false;

        if ($template->isLocked()) {
            [$template, $itemMap, $sectionMap, $fieldMap] = $template->createNewVersion();
            $versioned = true;
        }

        $change($template, $itemMap, $sectionMap, $fieldMap);

        if ($versioned) {
            Flux::toast(variant: 'success', text: __('This checklist has maintenance logs, so version :version was created.', ['version' => $template->version]));
            $this->redirectRoute('checklist-templates.show', $template, navigate: true);

            return;
        }

        unset($this->items, $this->sections, $this->fields);
    }

    public function render(): View
    {
        return view('livewire.checklist-templates.show');
    }
}
