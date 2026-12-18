<?php

use App\Enums\MaintenanceFrequency;
use App\Livewire\EquipmentTypes\Edit;
use App\Livewire\EquipmentTypes\Index;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

it('creates an equipment type with its code normalised to snake case', function () {
    Livewire::test(Edit::class)
        ->call('open')
        ->set('form.name', 'Network Switch')
        ->set('form.code', 'Network-Switch ')
        ->set('form.default_frequency', MaintenanceFrequency::Quarterly->value)
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('equipment-type-saved');

    $type = EquipmentTypes::sole();
    expect($type->code)->toBe('network_switch')
        ->and($type->default_frequency)->toBe(MaintenanceFrequency::Quarterly);
});

it('rejects a code another equipment type already uses', function () {
    EquipmentTypes::factory()->create(['code' => 'printer']);

    Livewire::test(Edit::class)
        ->call('open')
        ->set('form.name', 'Printer 2')
        ->set('form.code', 'printer')
        ->set('form.default_frequency', MaintenanceFrequency::Monthly->value)
        ->call('save')
        ->assertHasErrors(['form.code' => 'unique']);

    expect(EquipmentTypes::count())->toBe(1);
});

it('refuses to delete a type that devices use', function () {
    $type = EquipmentTypes::factory()->create();
    Devices::factory()->ofType($type)->create();

    Livewire::test(Index::class)->call('delete', $type->id);

    expect($type->fresh())->not->toBeNull();
});

it('deletes a type nothing uses', function () {
    $type = EquipmentTypes::factory()->create();

    Livewire::test(Index::class)->call('delete', $type->id);

    expect($type->fresh())->toBeNull();
});

it('deactivates and reactivates a type', function () {
    $type = EquipmentTypes::factory()->create(['is_active' => true]);

    Livewire::test(Index::class)->call('toggleActive', $type->id);
    expect($type->fresh()->is_active)->toBeFalse();

    Livewire::test(Index::class)->call('toggleActive', $type->id);
    expect($type->fresh()->is_active)->toBeTrue();
});

it('redirects guests away from the admin pages', function (string $route) {
    auth()->logout();

    $this->get(route($route))->assertRedirect(route('login'));
})->with(['equipment-types.index', 'ims-item-mappings.index', 'checklist-templates.index']);

it('renders the admin pages for an admin', function (string $route) {
    $this->get(route($route))->assertOk();
})->with(['equipment-types.index', 'ims-item-mappings.index', 'checklist-templates.index']);

it('forbids technicians from the admin pages', function (string $route) {
    $this->actingAs(User::factory()->create())->get(route($route))->assertForbidden();
})->with(['equipment-types.index', 'ims-item-mappings.index', 'checklist-templates.index']);

it('forbids a technician from calling a setup action directly', function () {
    $type = EquipmentTypes::factory()->create();
    $this->actingAs(User::factory()->create());

    Livewire::test(Index::class)->call('delete', $type->id)->assertForbidden();

    expect($type->fresh())->not->toBeNull();
});
