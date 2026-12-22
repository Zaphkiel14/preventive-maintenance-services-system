<?php

namespace App\Livewire\Forms;

use App\Enums\MaintenanceFrequency;
use App\Models\EquipmentTypes;
use App\Services\MaintenanceSchedule;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class EquipmentTypeForm extends Form
{
    #[Locked]
    public ?int $id = null;

    public string $name = '';

    public string $code = '';

    public string $default_frequency = '';

    public bool $is_active = true;

    public function initialize(): void
    {
        $this->reset();
        $this->resetValidation();
        $this->default_frequency = MaintenanceFrequency::Quarterly->value;
    }

    public function load(EquipmentTypes $type): void
    {
        $this->resetValidation();
        $this->id = $type->id;
        $this->name = $type->name;
        $this->code = $type->code;
        $this->default_frequency = $type->default_frequency->value;
        $this->is_active = $type->is_active;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_]+$/', Rule::unique(EquipmentTypes::class, 'code')->ignore($this->id)],
            'default_frequency' => ['required', Rule::enum(MaintenanceFrequency::class)],
            'is_active' => ['boolean'],
        ];
    }

    public function store(): EquipmentTypes
    {
        $this->code = str($this->code)->lower()->trim()->replace([' ', '-'], '_')->toString();

        $validated = $this->validate();

        $type = EquipmentTypes::query()->updateOrCreate(['id' => $this->id], $validated);

        if ($type->wasChanged('default_frequency')) {
            app(MaintenanceSchedule::class)->refreshType($type->id);
        }

        return $type;
    }
}
