<?php

namespace Database\Factories;

use App\Enums\ChecklistResponseType;
use App\Models\ChecklistTemplateItems;
use App\Models\ChecklistTemplates;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChecklistTemplateItems>
 */
class ChecklistTemplateItemsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'checklist_template_id' => ChecklistTemplates::factory(),
            'sort_order' => 1,
            'label' => rtrim(fake()->sentence(4), '.').'?',
            'response_type' => ChecklistResponseType::PassFail,
            'is_required' => true,
            'guidance' => null,
        ];
    }

    public function optional(): static
    {
        return $this->state(['is_required' => false]);
    }

    public function responseType(ChecklistResponseType $type): static
    {
        return $this->state(['response_type' => $type]);
    }
}
