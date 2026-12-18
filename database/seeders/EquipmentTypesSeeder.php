<?php

namespace Database\Seeders;

use App\Enums\MaintenanceFrequency;
use App\Models\EquipmentTypes;
use Illuminate\Database\Seeder;

class EquipmentTypesSeeder extends Seeder
{
    /**
     * Seed the standard ICT equipment types. Safe to run again.
     */
    public function run(): void
    {
        /** @var array<string, array{0: string, 1: MaintenanceFrequency}> $types */
        $types = [
            'desktop' => ['Desktop computer', MaintenanceFrequency::Quarterly],
            'laptop' => ['Laptop', MaintenanceFrequency::Quarterly],
            'printer' => ['Printer', MaintenanceFrequency::Quarterly],
            'server' => ['Server', MaintenanceFrequency::Monthly],
            'network_switch' => ['Network switch', MaintenanceFrequency::SemiAnnual],
            'router' => ['Router', MaintenanceFrequency::SemiAnnual],
            'ups' => ['UPS', MaintenanceFrequency::SemiAnnual],
            'scanner' => ['Scanner', MaintenanceFrequency::SemiAnnual],
            'projector' => ['Projector', MaintenanceFrequency::SemiAnnual],
        ];

        foreach ($types as $code => [$name, $frequency]) {
            EquipmentTypes::query()->updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'default_frequency' => $frequency],
            );
        }
    }
}
