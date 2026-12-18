<?php

namespace App\Livewire\Forms;

use App\Enums\MaintenanceFrequency;
use App\Models\ChecklistTemplates;
use App\Models\EquipmentTypes;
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
        ];
    }

    /**
     * Create a template (version 1, or the next version for the type; active only when the type has none yet), or
     * update one. A template with maintenance logs is never changed in place: a new version is created instead.
     */
    public function store(): ChecklistTemplates
    {
        $validated = $this->validate();

        if ($this->id === null) {
            $hasActive = ChecklistTemplates::query()->where('equipment_type_id', $this->equipment_type_id)->where('is_active', true)->exists();
            $version = (int) ChecklistTemplates::query()->where('equipment_type_id', $this->equipment_type_id)->max('version') + 1;

            return ChecklistTemplates::query()->create([...$validated, 'version' => $version, 'is_active' => ! $hasActive]);
        }

        $template = ChecklistTemplates::query()->findOrFail($this->id);

        if ($template->isLocked()) {
            [$template] = $template->createNewVersion();
        }

        $template->update(['name' => $validated['name'], 'frequency' => $validated['frequency']]);

        return $template;
    }
}
