<?php

namespace Database\Factories;

use App\Enums\ChecklistFieldSource;
use App\Enums\PrintColumn;
use App\Models\MaintenanceLogFields;
use App\Models\MaintenanceLogs;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceLogFields>
 */
class MaintenanceLogFieldsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'maintenance_log_id' => MaintenanceLogs::factory(),
            'checklist_template_field_id' => null,
            'print_column' => PrintColumn::Left,
            'label' => fake()->words(2, true),
            'source' => ChecklistFieldSource::Text,
            'value' => null,
        ];
    }
}
