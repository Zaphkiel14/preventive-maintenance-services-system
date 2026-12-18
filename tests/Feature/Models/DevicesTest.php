<?php

use App\Models\Devices;
use App\Models\EquipmentTypes;

it('uses the device override before the IMS item mapping', function () {
    $override = EquipmentTypes::factory()->create();
    $mapped = EquipmentTypes::factory()->create();

    $device = Devices::factory()->ofType($override)->mapped($mapped)->create();

    expect($device->resolvedEquipmentType()?->is($override))->toBeTrue();
});

it('takes the type from the IMS item mapping when there is no override', function () {
    $mapped = EquipmentTypes::factory()->create();

    $device = Devices::factory()->mapped($mapped)->create();

    expect($device->resolvedEquipmentType()?->is($mapped))->toBeTrue()
        ->and($device->needsClassification())->toBeFalse();
});

it('needs classification when neither an override nor a mapping exists', function () {
    $device = Devices::factory()->create();

    expect($device->needsClassification())->toBeTrue()
        ->and(Devices::unclassified()->pluck('id')->all())->toBe([$device->id]);
});

it('agrees with the loggable scope on who can be logged', function (Closure $makeDevice, bool $loggable) {
    $device = $makeDevice();

    expect($device->fresh()->isLoggable())->toBe($loggable)
        ->and(Devices::loggable()->whereKey($device->id)->exists())->toBe($loggable);
})->with([
    'active IMS unit with a mapped type' => [fn () => Devices::factory()->mapped()->create(), true],
    'paper-only unit with a type' => [fn () => Devices::factory()->unregistered()->ofType()->create(), true],
    'active IMS unit with no type' => [fn () => Devices::factory()->create(), false],
    'disposed IMS unit with a type' => [fn () => Devices::factory()->disposed()->mapped()->create(), false],
    'returned IMS unit with a type' => [fn () => Devices::factory()->returned()->ofType()->create(), false],
    'paper-only unit with no type' => [fn () => Devices::factory()->unregistered()->create(), false],
    'active IMS unit mapped to an inactive type' => [fn () => Devices::factory()->mapped(EquipmentTypes::factory()->inactive()->create())->create(), false],
    'paper-only unit with an inactive type' => [fn () => Devices::factory()->unregistered()->ofType(EquipmentTypes::factory()->inactive()->create())->create(), false],
]);

it('finds duplicate serials regardless of case and spacing', function () {
    $device = Devices::factory()->create(['serial_number' => 'ABC-123']);

    expect(Devices::withSerial('  abc-123 ')->pluck('id')->all())->toBe([$device->id]);
});

it('never treats a blank serial as a duplicate', function () {
    Devices::factory()->create(['serial_number' => null]);

    expect(Devices::withSerial('   ')->exists())->toBeFalse();
});
