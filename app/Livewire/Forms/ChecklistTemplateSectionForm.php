<?php

namespace App\Livewire\Forms;

use App\Enums\PrintColumn;
use App\Models\ChecklistTemplates;
use App\Models\ChecklistTemplateSections;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class ChecklistTemplateSectionForm extends Form
{
    #[Locked]
    public ?int $id = null;

    /** A PrintColumn value. */
    public string $print_column = '';

    public string $title = '';

    public string $subtitle = '';

    public string $item_heading = '';

    public string $status_heading = '';

    public string $remarks_heading = '';

    public function initialize(): void
    {
        $this->reset();
        $this->resetValidation();
        $this->print_column = PrintColumn::Left->value;
        $this->item_heading = 'PARAMETERS';
        $this->status_heading = 'STATUS';
        $this->remarks_heading = 'REMARKS';
    }

    public function load(ChecklistTemplateSections $section): void
    {
        $this->resetValidation();
        $this->id = $section->id;
        $this->print_column = $section->print_column->value;
        $this->title = $section->title;
        $this->subtitle = $section->subtitle ?? '';
        $this->item_heading = $section->item_heading ?? '';
        $this->status_heading = $section->status_heading;
        $this->remarks_heading = $section->remarks_heading;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'print_column' => ['required', Rule::enum(PrintColumn::class)],
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:100'],
            'item_heading' => ['nullable', 'string', 'max:100'],
            'status_heading' => ['required', 'string', 'max:50'],
            'remarks_heading' => ['required', 'string', 'max:50'],
        ];
    }

    /**
     * Save the section on the template, or on a new version of it when it has maintenance logs. Returns the template the
     * section now belongs to.
     */
    public function store(ChecklistTemplates $template): ChecklistTemplates
    {
        $validated = $this->validate();
        $sectionId = $this->id;

        if ($sectionId !== null) {
            $template->sections()->whereKey($sectionId)->firstOrFail();
        }

        if ($template->isLocked()) {
            [$template, , $sectionMap] = $template->createNewVersion();
            $sectionId = $sectionId === null ? null : $sectionMap[$sectionId];
        }

        $values = [
            ...$validated,
            'subtitle' => filled($validated['subtitle']) ? $validated['subtitle'] : null,
            'item_heading' => filled($validated['item_heading']) ? $validated['item_heading'] : null,
        ];

        if ($sectionId === null) {
            $template->sections()->create([...$values, 'sort_order' => ((int) $template->sections()->max('sort_order')) + 1]);
        } else {
            $template->sections()->whereKey($sectionId)->firstOrFail()->update($values);
        }

        return $template;
    }
}
