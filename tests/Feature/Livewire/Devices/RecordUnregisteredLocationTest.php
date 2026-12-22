<?php

use App\Livewire\Devices\RecordUnregistered;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/** The open modal with everything required filled in, but no area. */
function filledUnregisteredModal(): Testable
{
    return Livewire::test(RecordUnregistered::class)
        ->call('open')
        ->set('form.equipment_type_id', EquipmentTypes::factory()->create()->id)
        ->set('form.description', 'Old desktop');
}

it('offers the areas grouped under their top-level office', function () {
    fakeAreaHierarchy();

    $component = Livewire::test(RecordUnregistered::class)
        ->call('open')
        ->assertSee('Accounting Section (AS)');

    expect(collect($component->instance()->locationOptions)->pluck('label')->all())
        ->toBe(['Allied Office (ALLIED)', 'Finance Office (FO)', 'Other']);
});

it('saves the picked area as its short label', function () {
    fakeAreaHierarchy();

    filledUnregisteredModal()
        ->set('form.location_area_id', 48)
        ->set('form.location_detail', 'Room 2')
        ->call('save')
        ->assertHasNoErrors();

    expect(Devices::sole())
        ->location->toBe('Accounting Section (AS)')
        ->location_detail->toBe('Room 2');
});

it('refuses an area the list does not contain', function () {
    fakeAreaHierarchy();

    filledUnregisteredModal()
        ->set('form.location_area_id', 4040)
        ->call('save')
        ->assertHasErrors('form.location_area_id');

    expect(Devices::count())->toBe(0);
});

it('records equipment with no area', function () {
    fakeAreaHierarchy();

    filledUnregisteredModal()->call('save')->assertHasNoErrors();

    expect(Devices::sole()->location)->toBeNull();
});

it('still renders and saves without an area while the areas API is down', function (string $outage) {
    fakeSwitchableAreasApi()->down = $outage;

    $component = filledUnregisteredModal()->assertOk();

    expect(collect($component->instance()->locationOptions))->toBeEmpty();

    $component->call('save')->assertHasNoErrors();

    expect(Devices::sole()->location)->toBeNull();
    Http::assertSentCount(1);
})->with('area outages');

it('refuses a picked area it cannot check while the areas API is down', function () {
    fakeSwitchableAreasApi()->down = 'unreachable';

    filledUnregisteredModal()
        ->set('form.location_area_id', 1)
        ->call('save')
        ->assertHasErrors('form.location_area_id');

    expect(Devices::count())->toBe(0);
});

it('says why there are no offices to pick while the areas API is down', function () {
    fakeSwitchableAreasApi()->down = 'server error';

    Livewire::test(RecordUnregistered::class)
        ->call('open')
        ->assertSee('Offices could not be loaded. Type the place in Location detail instead.')
        ->assertSee('No offices available');
});

it('does not warn about offices while the list loads', function () {
    fakeAreaHierarchy();

    Livewire::test(RecordUnregistered::class)
        ->call('open')
        ->assertDontSee('Offices could not be loaded');
});
