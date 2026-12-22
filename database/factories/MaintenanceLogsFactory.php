<?php

namespace Database\Factories;

use App\Enums\DeviceCondition;
use App\Enums\MaintenanceKind;
use App\Enums\MaintenanceLogStatus;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An in-progress scheduled log by default; completed(), pending(), cancelled() and followUp() change that.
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
            'kind' => MaintenanceKind::Scheduled,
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

    public function pending(string $reason = 'The office is closed.'): static
    {
        return $this->state(fn (): array => [
            'status' => MaintenanceLogStatus::Pending,
            'pending_reason' => $reason,
            'pending_at' => now(),
        ]);
    }

    /** Pending work an administrator called off. */
    public function cancelled(string $reason = 'The item was returned in IMS.'): static
    {
        return $this->pending()->state(fn (): array => [
            'status' => MaintenanceLogStatus::Cancelled,
            'cancelled_reason' => $reason,
            'cancelled_at' => now(),
            'cancelled_by' => User::factory()->admin(),
        ]);
    }

    /** A follow-up, optionally linked to the completed log it came from. */
    public function followUp(?MaintenanceLogs $of = null): static
    {
        return $this->state(fn (): array => [
            'kind' => MaintenanceKind::FollowUp,
            'follow_up_of_id' => $of?->id,
            ...($of === null ? [] : ['device_id' => $of->device_id]),
        ]);
    }

    public function condition(DeviceCondition $condition): static
    {
        return $this->state(['condition_after' => $condition]);
    }
}
