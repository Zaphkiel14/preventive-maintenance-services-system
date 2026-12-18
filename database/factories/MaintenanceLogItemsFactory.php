<?php

namespace Database\Factories;

use App\Enums\ChecklistResponseType;
use App\Models\MaintenanceLogItems;
use App\Models\MaintenanceLogs;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceLogItems>
 */
class MaintenanceLogItemsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'maintenance_log_id' => MaintenanceLogs::factory(),
            'checklist_template_item_id' => null,
            'label' => rtrim(fake()->sentence(4), '.').'?',
            'response_type' => ChecklistResponseType::PassFail,
            'response' => 'pass',
            'is_passed' => true,
            'remarks' => null,
        ];
    }

    public function failed(): static
    {
        return $this->state(['response' => 'fail', 'is_passed' => false, 'remarks' => fake()->sentence()]);
    }
}
