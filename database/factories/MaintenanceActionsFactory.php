<?php

namespace Database\Factories;

use App\Enums\MaintenanceActionType;
use App\Models\MaintenanceActions;
use App\Models\MaintenanceLogs;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceActions>
 */
class MaintenanceActionsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'maintenance_log_id' => MaintenanceLogs::factory(),
            'action_type' => MaintenanceActionType::Cleaned,
            'description' => fake()->sentence(),
            'parts_used' => null,
        ];
    }

    public function partReplaced(): static
    {
        return $this->state(['action_type' => MaintenanceActionType::PartReplaced, 'parts_used' => fake()->words(2, true)]);
    }
}
