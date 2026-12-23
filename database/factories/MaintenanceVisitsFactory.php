<?php

namespace Database\Factories;

use App\Models\Devices;
use App\Models\MaintenanceVisits;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A visit planned for tomorrow with no devices; use withDevices() to add some.
 *
 * @extends Factory<MaintenanceVisits>
 */
class MaintenanceVisitsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'visit_on' => today()->addDay()->toDateString(),
            'location' => fake()->words(2, true),
            'assigned_to' => User::factory(),
            'created_by' => fn (array $attributes) => $attributes['assigned_to'],
            'note' => null,
        ];
    }

    /** Yesterday, so that any unfinished device makes it missed. */
    public function past(): static
    {
        return $this->state(fn (): array => ['visit_on' => today()->subDay()->toDateString()]);
    }

    public function withDevices(Devices ...$devices): static
    {
        return $this->afterCreating(function (MaintenanceVisits $visit) use ($devices): void {
            foreach ($devices as $device) {
                $visit->visitDevices()->create(['device_id' => $device->id]);
            }
        });
    }
}
