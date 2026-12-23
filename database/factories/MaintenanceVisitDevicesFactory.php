<?php

namespace Database\Factories;

use App\Models\Devices;
use App\Models\MaintenanceLogs;
use App\Models\MaintenanceVisitDevices;
use App\Models\MaintenanceVisits;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A device waiting on a visit; done() marks it serviced.
 *
 * @extends Factory<MaintenanceVisitDevices>
 */
class MaintenanceVisitDevicesFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'maintenance_visit_id' => MaintenanceVisits::factory(),
            'device_id' => Devices::factory(),
            'maintenance_log_id' => null,
        ];
    }

    public function done(?MaintenanceLogs $log = null): static
    {
        return $this->state(fn (): array => [
            'maintenance_log_id' => $log->id ?? fn (array $attributes) => MaintenanceLogs::factory()->completed()
                ->create(['device_id' => $attributes['device_id']])->id,
        ]);
    }
}
