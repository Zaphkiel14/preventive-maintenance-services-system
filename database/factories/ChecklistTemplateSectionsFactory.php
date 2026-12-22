<?php

namespace Database\Factories;

use App\Enums\PrintColumn;
use App\Models\ChecklistTemplates;
use App\Models\ChecklistTemplateSections;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChecklistTemplateSections>
 */
class ChecklistTemplateSectionsFactory extends Factory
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
            'title' => fake()->words(3, true),
            'subtitle' => null,
            'item_heading' => 'PARAMETERS',
            'status_heading' => 'STATUS',
            'remarks_heading' => 'REMARKS',
        ];
    }
}
