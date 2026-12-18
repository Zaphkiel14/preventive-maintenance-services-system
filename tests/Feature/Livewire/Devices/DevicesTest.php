<?php

use App\Enums\DeviceSource;
use App\Enums\DeviceStatusFilter;
use App\Enums\RegistrationStatus;
use App\Livewire\Devices\Index;
use App\Livewire\Devices\RecordUnregistered;
use App\Livewire\Devices\Show;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/** @return list<int> */
function listedDeviceIds(Testable $component): array
{
    return collect($component->get('devices')->items())->pluck('id')->all();
}

describe('device list', function () {
    it('finds a device by its serial regardless of case and spacing', function () {
        $match = Devices::factory()->create(['serial_number' => 'ABC-123']);
        Devices::factory()->create(['serial_number' => 'XYZ-999']);

        $component = Livewire::test(Index::class)->set('search', '  abc-123 ');

        expect(listedDeviceIds($component))->toBe([$match->id]);
    });

    it('filters by the mapped equipment type as well as the override', function () {
        $printer = EquipmentTypes::factory()->create();
        $mapped = Devices::factory()->mapped($printer)->create();
        $overridden = Devices::factory()->ofType($printer)->create();
        Devices::factory()->mapped()->create();

        $component = Livewire::test(Index::class)->set('equipmentTypeId', $printer->id);

        expect(listedDeviceIds($component))->toEqualCanonicalizing([$mapped->id, $overridden->id]);
    });

    it('filters to paper-only devices', function () {
        $paperOnly = Devices::factory()->unregistered()->create();
        Devices::factory()->create();

        $component = Livewire::test(Index::class)->set('source', DeviceSource::Unregistered->value);

        expect(listedDeviceIds($component))->toBe([$paperOnly->id]);
    });

    it('filters by status', function (DeviceStatusFilter $filter, Closure $makeMatch) {
        $match = $makeMatch();
        Devices::factory()->mapped()->create(['next_maintenance_due_on' => now()->addMonth()]);

        $component = Livewire::test(Index::class)->set('status', $filter->value);

        expect(listedDeviceIds($component))->toBe([$match->id]);
    })->with([
        'needs classification' => [DeviceStatusFilter::NeedsClassification, fn () => Devices::factory()->create()],
        'due' => [DeviceStatusFilter::Due, fn () => Devices::factory()->mapped()->due()->create()],
        'read-only' => [DeviceStatusFilter::ReadOnly, fn () => Devices::factory()->disposed()->mapped()->create()],
    ]);

    it('renders the devices page for a signed-in user', function () {
        Devices::factory()->mapped()->create();

        $this->actingAs(User::factory()->create())->get(route('devices.index'))->assertOk();
    });
});

describe('device page', function () {
    it('overrides the type with an active type and clears it again', function () {
        $device = Devices::factory()->create();
        $type = EquipmentTypes::factory()->create();

        Livewire::test(Show::class, ['device' => $device])->set('overrideTypeId', $type->id)->call('saveTypeOverride');
        expect($device->fresh()->equipment_type_id)->toBe($type->id);

        Livewire::test(Show::class, ['device' => $device])->call('clearTypeOverride');
        expect($device->fresh()->equipment_type_id)->toBeNull();
    });

    it('refuses an inactive type as the override', function () {
        $device = Devices::factory()->create();
        $type = EquipmentTypes::factory()->inactive()->create();

        Livewire::test(Show::class, ['device' => $device])->set('overrideTypeId', $type->id)->call('saveTypeOverride');

        expect($device->fresh()->equipment_type_id)->toBeNull();
    });

    it('returns 404 for a deleted device', function () {
        $device = Devices::factory()->create();
        $device->delete();

        $this->actingAs(User::factory()->create())->get(route('devices.show', $device->id))->assertNotFound();
    });
});

describe('recording paper-only equipment', function () {
    it('records the device as not in IMS and waiting for registration', function () {
        $type = EquipmentTypes::factory()->create();

        $component = Livewire::test(RecordUnregistered::class)
            ->call('open')
            ->set('form.equipment_type_id', $type->id)
            ->set('form.description', 'Old desktop in records room')
            ->set('form.serial_number', 'NEW-001')
            ->set('form.legacy_document_no', 'PAR-1999-12')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('device-recorded');

        $device = Devices::sole();
        $component->assertRedirect(route('devices.show', $device));
        expect($device->source)->toBe(DeviceSource::Unregistered)
            ->and($device->registration_status)->toBe(RegistrationStatus::Pending)
            ->and($device->equipment_type_id)->toBe($type->id)
            ->and($device->property_number)->toBeNull()
            ->and($device->registrationRequests()->exists())->toBeFalse();
    });

    it('stops and shows the existing device when the serial already exists', function () {
        $existing = Devices::factory()->create(['serial_number' => 'DUP-1']);
        $type = EquipmentTypes::factory()->create();

        $component = Livewire::test(RecordUnregistered::class)
            ->call('open')
            ->set('form.equipment_type_id', $type->id)
            ->set('form.description', 'Desktop')
            ->set('form.serial_number', ' dup-1 ')
            ->call('save');

        expect(Devices::count())->toBe(1)
            ->and(collect($component->get('duplicates'))->pluck('id')->all())->toBe([$existing->id]);
    });

    it('records a different unit with the same serial once confirmed', function () {
        Devices::factory()->create(['serial_number' => 'DUP-1']);
        $type = EquipmentTypes::factory()->create();

        Livewire::test(RecordUnregistered::class)
            ->call('open')
            ->set('form.equipment_type_id', $type->id)
            ->set('form.description', 'Desktop')
            ->set('form.serial_number', 'DUP-1')
            ->call('save')
            ->set('form.confirmDuplicate', true)
            ->call('save');

        expect(Devices::count())->toBe(2);
    });

    it('never records a second device with a property number already in use, even when confirmed', function () {
        Devices::factory()->create(['property_number' => 'PAR-2020-0007']);
        $type = EquipmentTypes::factory()->create();

        Livewire::test(RecordUnregistered::class)
            ->call('open')
            ->set('form.equipment_type_id', $type->id)
            ->set('form.description', 'Desktop')
            ->set('form.property_number', 'PAR-2020-0007')
            ->set('form.confirmDuplicate', true)
            ->call('save');

        expect(Devices::count())->toBe(1);
    });

    it('requires an active equipment type and a description', function () {
        $type = EquipmentTypes::factory()->inactive()->create();

        Livewire::test(RecordUnregistered::class)
            ->call('open')
            ->set('form.equipment_type_id', $type->id)
            ->call('save')
            ->assertHasErrors(['form.equipment_type_id', 'form.description']);

        expect(Devices::count())->toBe(0);
    });
});
