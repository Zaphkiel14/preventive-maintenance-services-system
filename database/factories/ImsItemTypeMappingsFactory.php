<?php

namespace Database\Factories;

use App\Models\EquipmentTypes;
use App\Models\ImsItemTypeMappings;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImsItemTypeMappings>
 */
class ImsItemTypeMappingsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ims_inventory_item_id' => fake()->unique()->numberBetween(1, 1_000_000),
            'ims_item_code' => strtoupper(fake()->bothify('ITM-####')),
            'ims_item_name' => fake()->words(2, true),
            'equipment_type_id' => EquipmentTypes::factory(),
        ];
    }
}
