<?php

namespace App\Livewire\Forms;

use App\Enums\ChecklistResponseType;
use App\Models\ChecklistTemplateItems;
use App\Models\ChecklistTemplates;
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

    public function initialize(): void
    {
        $this->reset();
        $this->resetValidation();
        $this->response_type = ChecklistResponseType::PassFail->value;
    }

    public function load(ChecklistTemplateItems $item): void
    {
        $this->resetValidation();
        $this->id = $item->id;
        $this->label = $item->label;
        $this->response_type = $item->response_type->value;
        $this->is_required = $item->is_required;
        $this->guidance = $item->guidance;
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
     * is saved there (the edited item is matched to its copy). Returns the template the item now belongs to.
     */
    public function store(ChecklistTemplates $template): ChecklistTemplates
    {
        $validated = $this->validate();
        $itemId = $this->id;

        if ($template->isLocked()) {
            [$template, $itemMap] = $template->createNewVersion();
            $itemId = $itemId === null ? null : ($itemMap[$itemId] ?? null);
        }

        $values = [
            'label' => $validated['label'],
            'response_type' => $validated['response_type'],
            'is_required' => $validated['is_required'],
            'guidance' => filled($validated['guidance'] ?? null) ? $validated['guidance'] : null,
        ];

        if ($itemId === null) {
            $template->items()->create([...$values, 'sort_order' => ((int) $template->items()->max('sort_order')) + 1]);
        } else {
            $template->items()->whereKey($itemId)->firstOrFail()->update($values);
        }

        return $template;
    }
}
