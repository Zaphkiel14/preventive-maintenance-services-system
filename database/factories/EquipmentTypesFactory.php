<?php

namespace Database\Factories;

use App\Enums\MaintenanceFrequency;
use App\Models\EquipmentTypes;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquipmentTypes>
 */
class EquipmentTypesFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'name' => ucfirst($name),
            'code' => str($name)->slug('_')->toString().'_'.fake()->unique()->numberBetween(1, 99999),
            'is_active' => true,
            'default_frequency' => MaintenanceFrequency::Quarterly,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function frequency(MaintenanceFrequency $frequency): static
    {
        return $this->state(['default_frequency' => $frequency]);
    }
}
