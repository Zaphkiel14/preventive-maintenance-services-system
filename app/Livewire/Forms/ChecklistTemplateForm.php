<?php

namespace App\Livewire\Forms;

use App\Enums\MaintenanceFrequency;
use App\Models\ChecklistTemplates;
use App\Models\DocumentTemplates;
use App\Models\EquipmentTypes;
use App\Services\MaintenanceSchedule;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class ChecklistTemplateForm extends Form
{
    #[Locked]
    public ?int $id = null;

    public ?int $equipment_type_id = null;

    public string $name = '';

    public string $frequency = '';

    /** The document template it prints with, or null for no printed document. */
    public ?int $document_template_id = null;

    /** The title printed on the document; the checklist name is used when empty. */
    public string $document_title = '';

    /** The revision box, one line per line. */
    public string $document_revision = '';

    public function initialize(?EquipmentTypes $type = null): void
    {
        $this->reset();
        $this->resetValidation();
        $this->equipment_type_id = $type?->id;
        $this->frequency = ($type === null ? MaintenanceFrequency::Quarterly : $type->default_frequency)->value;
    }

    public function load(ChecklistTemplates $template): void
    {
        $this->resetValidation();
        $this->id = $template->id;
        $this->equipment_type_id = $template->equipment_type_id;
        $this->name = $template->name;
        $this->frequency = $template->frequency->value;
        $this->document_template_id = $template->document_template_id;
        $this->document_title = $template->document_title ?? '';
        $this->document_revision = $template->document_revision ?? '';
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'equipment_type_id' => ['required', 'integer', Rule::exists(EquipmentTypes::class, 'id')],
            'name' => ['required', 'string', 'max:255'],
            'frequency' => ['required', Rule::enum(MaintenanceFrequency::class)],
            'document_template_id' => ['nullable', 'integer', Rule::exists(DocumentTemplates::class, 'id')],
            'document_title' => ['nullable', 'string', 'max:255'],
            'document_revision' => ['nullable', 'string', 'max:255', function (string $attribute, mixed $value, Closure $fail): void {
                if (count(preg_split('/\R/', trim((string) $value)) ?: []) > 6) {
                    $fail(__('The revision box takes up to 6 lines.'));
                }
            }],
        ];
    }

    /**
     * Create a template (version 1, or the next version for the type; active only when the type has none yet), or
     * update one. A template with maintenance logs is never changed in place: a new version is created instead.
     */
    public function store(): ChecklistTemplates
    {
        $validated = $this->validate();

        foreach (['document_title', 'document_revision'] as $key) {
            $validated[$key] = filled($validated[$key] ?? null) ? trim($validated[$key]) : null;
        }

        if ($this->id === null) {
            $hasActive = ChecklistTemplates::query()->where('equipment_type_id', $this->equipment_type_id)->where('is_active', true)->exists();
            $version = (int) ChecklistTemplates::query()->where('equipment_type_id', $this->equipment_type_id)->max('version') + 1;

            return ChecklistTemplates::query()->create([...$validated, 'version' => $version, 'is_active' => ! $hasActive]);
        }

        $template = ChecklistTemplates::query()->findOrFail($this->id);

        if ($template->isLocked()) {
            [$template] = $template->createNewVersion();
        }

        $template->update(Arr::except($validated, 'equipment_type_id'));

        app(MaintenanceSchedule::class)->refreshType($template->equipment_type_id);

        return $template;
    }
}
