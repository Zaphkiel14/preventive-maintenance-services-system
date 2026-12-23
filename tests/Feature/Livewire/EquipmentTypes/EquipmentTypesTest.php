<?php

use App\Enums\MaintenanceFrequency;
use App\Livewire\EquipmentTypes\Edit;
use App\Livewire\EquipmentTypes\Index;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\User;
use Illuminate\Support\Facades\DB;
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

it('counts devices by the type they resolve to: their own override, else their mapped item', function () {
    $mapped = EquipmentTypes::factory()->create(['name' => 'Desktop']);
    $override = EquipmentTypes::factory()->create(['name' => 'Laptop']);
    Devices::factory()->mapped($mapped)->create();
    Devices::factory()->ofType($override)->mapped($mapped)->create();
    Devices::factory()->ofType($override)->create();
    Devices::factory()->mapped($mapped)->create()->delete();
    Devices::factory()->ofType($override)->create()->delete();
    Devices::factory()->create(); // needs classification

    $counts = Livewire::test(Index::class)->instance()->types->pluck('devices_count', 'id')->all();

    expect($counts)->toEqual([$mapped->id => 1, $override->id => 2]);
});

it('sorts types by the number of devices they resolve to, both ways', function () {
    $none = EquipmentTypes::factory()->create();
    $two = EquipmentTypes::factory()->create();
    $one = EquipmentTypes::factory()->create();
    Devices::factory()->count(2)->mapped($two)->create();
    Devices::factory()->ofType($one)->create();

    $component = Livewire::test(Index::class)->call('sort', 'devices_count');
    expect($component->instance()->types->pluck('id')->all())->toBe([$none->id, $one->id, $two->id]);

    $component->call('sort', 'devices_count');
    expect($component->instance()->types->pluck('id')->all())->toBe([$two->id, $one->id, $none->id]);
});

it('uses the frequency of the active checklist when it has items', function () {
    $type = EquipmentTypes::factory()->frequency(MaintenanceFrequency::Annual)->create();
    ChecklistTemplates::factory()->withItems()->create(['equipment_type_id' => $type->id, 'frequency' => MaintenanceFrequency::Quarterly]);

    $inUse = Livewire::test(Index::class)->instance()->frequenciesInUse;

    expect($inUse[$type->id])->toBe(['frequency' => MaintenanceFrequency::Quarterly, 'fromChecklist' => true]);
});

it('takes the highest active version that has items', function () {
    $type = EquipmentTypes::factory()->create();
    $checklist = fn (int $version, MaintenanceFrequency $frequency) => ChecklistTemplates::factory()->version($version)
        ->state(['equipment_type_id' => $type->id, 'frequency' => $frequency]);
    $checklist(1, MaintenanceFrequency::Monthly)->withItems()->create();
    $checklist(2, MaintenanceFrequency::SemiAnnual)->withItems()->create();
    $checklist(3, MaintenanceFrequency::Annual)->create(); // no items yet
    $checklist(4, MaintenanceFrequency::Quarterly)->inactive()->withItems()->create();

    $inUse = Livewire::test(Index::class)->instance()->frequenciesInUse;

    expect($inUse[$type->id])->toBe(['frequency' => MaintenanceFrequency::SemiAnnual, 'fromChecklist' => true]);
});

it('falls back to the type default without a usable checklist', function (?Closure $checklist) {
    $type = EquipmentTypes::factory()->frequency(MaintenanceFrequency::Annual)->create();

    if ($checklist !== null) {
        $checklist(ChecklistTemplates::factory()->state(['equipment_type_id' => $type->id, 'frequency' => MaintenanceFrequency::Monthly]))->create();
    }

    $inUse = Livewire::test(Index::class)->instance()->frequenciesInUse;

    expect($inUse[$type->id])->toBe(['frequency' => MaintenanceFrequency::Annual, 'fromChecklist' => false]);
})->with([
    'no checklist' => [null],
    'an inactive checklist' => [fn ($factory) => $factory->inactive()->withItems()],
    'a checklist without items' => [fn ($factory) => $factory],
]);

it('sorts by the frequency in use, not by the type default', function () {
    // Defaults are in the opposite order to what the checklists give.
    $yearlyByDefault = EquipmentTypes::factory()->frequency(MaintenanceFrequency::Annual)->create();
    $semiannual = EquipmentTypes::factory()->frequency(MaintenanceFrequency::SemiAnnual)->create();
    $quarterlyByDefault = EquipmentTypes::factory()->frequency(MaintenanceFrequency::Quarterly)->create();
    ChecklistTemplates::factory()->withItems()->create(['equipment_type_id' => $yearlyByDefault->id, 'frequency' => MaintenanceFrequency::Monthly]);
    ChecklistTemplates::factory()->withItems()->create(['equipment_type_id' => $quarterlyByDefault->id, 'frequency' => MaintenanceFrequency::Annual]);

    $component = Livewire::test(Index::class)->call('sort', 'default_frequency');
    expect($component->instance()->types->pluck('id')->all())->toBe([$yearlyByDefault->id, $semiannual->id, $quarterlyByDefault->id]);

    $component->call('sort', 'default_frequency');
    expect($component->instance()->types->pluck('id')->all())->toBe([$quarterlyByDefault->id, $semiannual->id, $yearlyByDefault->id]);
});

it('runs the same number of queries however many types there are', function () {
    $addType = function (): void {
        $type = EquipmentTypes::factory()->create();
        ChecklistTemplates::factory()->withItems()->create(['equipment_type_id' => $type->id]);
        Devices::factory()->mapped($type)->create();
    };
    $queries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::test(Index::class)->call('sort', 'default_frequency');
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $addType();
    $withOne = $queries();
    collect(range(1, 5))->each($addType);

    expect($queries())->toBe($withOne);
});
