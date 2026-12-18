<?php

namespace Database\Factories;

use App\Enums\MaintenanceFrequency;
use App\Models\ChecklistTemplateItems;
use App\Models\ChecklistTemplates;
use App\Models\EquipmentTypes;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChecklistTemplates>
 */
class ChecklistTemplatesFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'equipment_type_id' => EquipmentTypes::factory(),
            'name' => fake()->word().' checklist',
            'version' => 1,
            'is_active' => true,
            'frequency' => MaintenanceFrequency::Quarterly,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function version(int $version): static
    {
        return $this->state(['version' => $version]);
    }

    /** Add $count items, in order. */
    public function withItems(int $count = 3): static
    {
        return $this->afterCreating(function (ChecklistTemplates $template) use ($count): void {
            ChecklistTemplateItems::factory()
                ->count($count)
                ->sequence(fn ($sequence): array => ['sort_order' => $sequence->index + 1])
                ->create(['checklist_template_id' => $template->getKey()]);
        });
    }
}
