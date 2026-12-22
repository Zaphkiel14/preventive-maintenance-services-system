<?php

namespace Database\Factories;

use App\Enums\ChecklistFieldSource;
use App\Enums\PrintColumn;
use App\Models\ChecklistTemplateFields;
use App\Models\ChecklistTemplates;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChecklistTemplateFields>
 */
class ChecklistTemplateFieldsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'checklist_template_id' => ChecklistTemplates::factory(),
            'sort_order' => 1,
            'print_column' => PrintColumn::Left,
            'label' => fake()->words(2, true),
            'source' => ChecklistFieldSource::Text,
        ];
    }
}
