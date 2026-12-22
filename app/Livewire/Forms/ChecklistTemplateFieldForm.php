<?php

namespace App\Livewire\Forms;

use App\Enums\ChecklistFieldSource;
use App\Enums\PrintColumn;
use App\Models\ChecklistTemplateFields;
use App\Models\ChecklistTemplates;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class ChecklistTemplateFieldForm extends Form
{
    #[Locked]
    public ?int $id = null;

    public string $label = '';

    /** A PrintColumn value. */
    public string $print_column = '';

    /** A ChecklistFieldSource value. */
    public string $source = '';

    public function initialize(): void
    {
        $this->reset();
        $this->resetValidation();
        $this->print_column = PrintColumn::Left->value;
        $this->source = ChecklistFieldSource::Text->value;
    }

    public function load(ChecklistTemplateFields $field): void
    {
        $this->resetValidation();
        $this->id = $field->id;
        $this->label = $field->label;
        $this->print_column = $field->print_column->value;
        $this->source = $field->source->value;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:100'],
            'print_column' => ['required', Rule::enum(PrintColumn::class)],
            'source' => ['required', Rule::enum(ChecklistFieldSource::class)],
        ];
    }

    /**
     * Save the header field on the template, or on a new version of it when it has maintenance logs. Returns the
     * template the field now belongs to.
     */
    public function store(ChecklistTemplates $template): ChecklistTemplates
    {
        $validated = $this->validate();
        $fieldId = $this->id;

        if ($fieldId !== null) {
            $template->fields()->whereKey($fieldId)->firstOrFail();
        }

        if ($template->isLocked()) {
            [$template, , , $fieldMap] = $template->createNewVersion();
            $fieldId = $fieldId === null ? null : $fieldMap[$fieldId];
        }

        if ($fieldId === null) {
            $template->fields()->create([...$validated, 'sort_order' => ((int) $template->fields()->max('sort_order')) + 1]);
        } else {
            $template->fields()->whereKey($fieldId)->firstOrFail()->update($validated);
        }

        return $template;
    }
}
