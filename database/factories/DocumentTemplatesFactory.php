<?php

namespace Database\Factories;

use App\Enums\DocumentBody;
use App\Models\DocumentTemplates;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentTemplates>
 */
class DocumentTemplatesFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'body' => DocumentBody::ComputerMaintenanceLegacy,
            'entity_name' => fake()->company(),
            'entity_address' => fake()->city(),
            'service_line' => null,
            'logo' => null,
        ];
    }
}
