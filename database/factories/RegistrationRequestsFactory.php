<?php

namespace Database\Factories;

use App\Enums\RegistrationStatus;
use App\Models\Devices;
use App\Models\RegistrationRequests;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A pending request by default.
 *
 * @extends Factory<RegistrationRequests>
 */
class RegistrationRequestsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'device_id' => Devices::factory()->unregistered(),
            'external_ref' => 'pmss-device-'.fake()->unique()->numberBetween(1, 999999).'-1',
            'payload' => ['equipment_type_code' => 'desktop', 'serial_number' => fake()->bothify('SN####')],
            'status' => RegistrationStatus::Pending,
            'ims_request_id' => null,
            'submitted_at' => null,
            'attempts' => 0,
            'last_error' => null,
            'reason' => null,
            'resolved_at' => null,
        ];
    }

    public function submitted(): static
    {
        return $this->state(fn (): array => [
            'status' => RegistrationStatus::Submitted,
            'ims_request_id' => fake()->numberBetween(1, 100_000),
            'submitted_at' => now(),
            'attempts' => 1,
        ]);
    }

    public function linked(): static
    {
        return $this->submitted()->state(['status' => RegistrationStatus::Linked, 'resolved_at' => now()]);
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            'status' => RegistrationStatus::Failed,
            'attempts' => 1,
            'last_error' => 'IMS refused the request (HTTP 422).',
            'resolved_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->submitted()->state(['status' => RegistrationStatus::Rejected, 'resolved_at' => now()]);
    }
}
