<?php

namespace Database\Factories;

use App\Enums\DeviceCondition;
use App\Enums\MaintenanceLogStatus;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A draft log by default; completed() finishes it.
 *
 * @extends Factory<MaintenanceLogs>
 */
class MaintenanceLogsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'device_id' => Devices::factory(),
            'checklist_template_id' => ChecklistTemplates::factory(),
            'performed_by' => User::factory(),
            'performed_at' => null,
            'status' => MaintenanceLogStatus::Draft,
            'condition_after' => null,
            'remarks' => null,
            'next_due_on' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => MaintenanceLogStatus::Completed,
            'performed_at' => now(),
            'condition_after' => DeviceCondition::Serviceable,
            'next_due_on' => now()->addMonths(3)->toDateString(),
        ]);
    }

    public function condition(DeviceCondition $condition): static
    {
        return $this->state(['condition_after' => $condition]);
    }
}
