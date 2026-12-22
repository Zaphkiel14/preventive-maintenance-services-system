<?php

namespace App\Livewire\Forms;

use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\ImsItemTypeMappings;
use App\Services\MaintenanceSchedule;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class ImsItemMappingForm extends Form
{
    #[Locked]
    public ?int $ims_inventory_item_id = null;

    #[Locked]
    public ?string $ims_item_code = null;

    #[Locked]
    public ?string $ims_item_name = null;

    public ?int $equipment_type_id = null;

    public function initialize(): void
    {
        $this->reset();
        $this->resetValidation();
    }

    /**
     * Load one IMS catalogue item, with its current mapping if there is one.
     */
    public function load(int $imsInventoryItemId, ?string $code, ?string $name): void
    {
        $this->resetValidation();
        $this->ims_inventory_item_id = $imsInventoryItemId;
        $this->ims_item_code = $code;
        $this->ims_item_name = $name;
        $this->equipment_type_id = ImsItemTypeMappings::query()
            ->where('ims_inventory_item_id', $imsInventoryItemId)
            ->value('equipment_type_id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'equipment_type_id' => ['required', 'integer', Rule::exists(EquipmentTypes::class, 'id')->where('is_active', true)],
        ];
    }

    public function store(): ImsItemTypeMappings
    {
        $this->validate();

        $mapping = ImsItemTypeMappings::query()->updateOrCreate(
            ['ims_inventory_item_id' => $this->ims_inventory_item_id],
            [
                'ims_item_code' => $this->ims_item_code,
                'ims_item_name' => $this->ims_item_name,
                'equipment_type_id' => $this->equipment_type_id,
            ],
        );

        app(MaintenanceSchedule::class)->refreshUnserviced(Devices::query()->where('ims_inventory_item_id', $mapping->ims_inventory_item_id));

        return $mapping;
    }
}
