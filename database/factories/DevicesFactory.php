<?php

namespace Database\Factories;

use App\Enums\DeviceSource;
use App\Enums\ImsDocumentStatus;
use App\Enums\RegistrationStatus;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\ImsItemTypeMappings;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An active IMS unit with no type yet (it "needs classification"). Use ofType() or mapped() to classify it.
 *
 * @extends Factory<Devices>
 */
class DevicesFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source' => DeviceSource::Ims,
            'ims_property_line_id' => fake()->unique()->numberBetween(1, 1_000_000),
            'ims_inventory_item_id' => fake()->numberBetween(1, 1_000_000),
            'ims_document_id' => fake()->numberBetween(1, 100_000),
            'ims_document_number' => 'PAR-'.fake()->unique()->numerify('####-####'),
            'ims_document_type' => 'par',
            'ims_document_status' => ImsDocumentStatus::Active,
            'property_number' => fake()->unique()->numerify('PN-####-####'),
            'serial_number' => strtoupper(fake()->unique()->bothify('SN##??####')),
            'brand' => fake()->randomElement(['Dell', 'HP', 'Lenovo', 'Acer', 'Epson', 'Cisco']),
            'model' => fake()->bothify('??-####'),
            'description' => fake()->words(3, true),
            'custodian_name' => fake()->name(),
            'custodian_position' => fake()->jobTitle(),
            'location' => fake()->words(2, true),
            'location_detail' => fake()->optional()->words(3, true),
            'date_acquired' => fake()->dateTimeBetween('-5 years', '-1 month'),
            'registration_status' => RegistrationStatus::NotRequired,
            'last_synced_at' => now(),
        ];
    }

    /** A device recorded locally that is not in IMS yet. */
    public function unregistered(): static
    {
        return $this->state(fn (): array => [
            'source' => DeviceSource::Unregistered,
            'ims_property_line_id' => null,
            'ims_inventory_item_id' => null,
            'ims_document_id' => null,
            'ims_document_number' => null,
            'ims_document_type' => null,
            'ims_document_status' => null,
            'property_number' => null,
            'legacy_document_no' => fake()->numerify('PAR-####'),
            'registration_status' => RegistrationStatus::Pending,
            'last_synced_at' => null,
        ]);
    }

    /** Override the device's type directly. */
    public function ofType(?EquipmentTypes $type = null): static
    {
        return $this->state(fn (): array => [
            'equipment_type_id' => $type?->getKey() ?? EquipmentTypes::factory(),
        ]);
    }

    /** Give the device's IMS catalogue item a type mapping (created after the device if needed). */
    public function mapped(?EquipmentTypes $type = null): static
    {
        return $this->afterCreating(function (Devices $device) use ($type): void {
            ImsItemTypeMappings::query()->updateOrCreate(
                ['ims_inventory_item_id' => $device->ims_inventory_item_id],
                ['equipment_type_id' => $type?->getKey() ?? EquipmentTypes::factory()->create()->getKey()],
            );
        });
    }

    public function withDocumentStatus(ImsDocumentStatus $status): static
    {
        return $this->state(['ims_document_status' => $status]);
    }

    public function returned(): static
    {
        return $this->withDocumentStatus(ImsDocumentStatus::Returned);
    }

    public function disposed(): static
    {
        return $this->withDocumentStatus(ImsDocumentStatus::Disposed);
    }

    public function due(): static
    {
        return $this->state(['next_maintenance_due_on' => now()->subDay()->toDateString()]);
    }
}
