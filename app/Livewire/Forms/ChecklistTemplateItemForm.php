<?php

namespace App\Livewire\Forms;

use App\Enums\ChecklistResponseType;
use App\Models\ChecklistTemplateItems;
use App\Models\ChecklistTemplates;
use App\Models\ChecklistTemplateSections;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class ChecklistTemplateItemForm extends Form
{
    #[Locked]
    public ?int $id = null;

    public string $label = '';

    public string $response_type = '';

    public bool $is_required = true;

    public ?string $guidance = null;

    /** The section the item prints in, or null for none. */
    public ?int $section_id = null;

    /** Printed indented under the item above it, marked with >>. */
    public bool $is_sub_item = false;

    public function initialize(?int $sectionId = null): void
    {
        $this->reset();
        $this->resetValidation();
        $this->response_type = ChecklistResponseType::PassFail->value;
        $this->section_id = $sectionId;
    }

    public function load(ChecklistTemplateItems $item): void
    {
        $this->resetValidation();
        $this->id = $item->id;
        $this->label = $item->label;
        $this->response_type = $item->response_type->value;
        $this->is_required = $item->is_required;
        $this->guidance = $item->guidance;
        $this->section_id = $item->section_id;
        $this->is_sub_item = $item->is_sub_item;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:255'],
            'response_type' => ['required', Rule::enum(ChecklistResponseType::class)],
            'is_required' => ['boolean'],
            'guidance' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Save the item on the template. When the template has maintenance logs, a new version is created first and the item
     * is saved there (the edited item is matched to its copy). Returns the template the item now belongs to. An item
     * moved to another section goes to its end, taking its sub-items along.
     */
    public function store(ChecklistTemplates $template): ChecklistTemplates
    {
        $validated = $this->validate([
            ...$this->rules(),
            'section_id' => ['nullable', 'integer', Rule::exists(ChecklistTemplateSections::class, 'id')->where('checklist_template_id', $template->id)],
            'is_sub_item' => ['boolean'],
        ]);
        $itemId = $this->id;
        $sectionId = $validated['section_id'] === null ? null : (int) $validated['section_id'];

        if ($itemId !== null) {
            $template->items()->whereKey($itemId)->firstOrFail();
        }

        if ($template->isLocked()) {
            [$template, $itemMap, $sectionMap] = $template->createNewVersion();
            $itemId = $itemId === null ? null : $itemMap[$itemId];
            $sectionId = $sectionId === null ? null : $sectionMap[$sectionId];
        }

        $values = [
            'label' => $validated['label'],
            'response_type' => $validated['response_type'],
            'is_required' => $validated['is_required'],
            'guidance' => filled($validated['guidance'] ?? null) ? $validated['guidance'] : null,
            'section_id' => $sectionId,
            'is_sub_item' => $validated['is_sub_item'],
        ];

        $last = (int) $template->items()->max('sort_order');

        if ($itemId === null) {
            $template->items()->create([...$values, 'sort_order' => $last + 1]);

            return $template;
        }

        $item = $template->items()->whereKey($itemId)->firstOrFail();

        if ($item->section_id === $sectionId) {
            $item->update($values);

            return $template;
        }

        $subItems = $item->is_sub_item ? collect() : $template->items()->where('section_id', $item->section_id)->get()
            ->skipUntil(fn (ChecklistTemplateItems $other): bool => $other->is($item))
            ->skip(1)
            ->takeWhile(fn (ChecklistTemplateItems $other): bool => $other->is_sub_item);

        $item->update([...$values, 'sort_order' => ++$last]);

        foreach ($subItems as $subItem) {
            $subItem->update(['section_id' => $sectionId, 'sort_order' => ++$last]);
        }

        return $template;
    }
}
