<?php

use App\Livewire\Maintenance\Index;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Livewire\Livewire;

/** A device of a type with an active checklist, so that it can be serviced. */
function listedDevice(array $attributes = [], ?EquipmentTypes $type = null): Devices
{
    if ($type === null) {
        $type = EquipmentTypes::factory()->create();
        ChecklistTemplates::factory()->withItems()->create(['equipment_type_id' => $type->id, 'is_active' => true]);
    }

    return Devices::factory()->mapped($type)->create($attributes);
}

/** @return list<string> the descriptions on the page, in order */
function listedNames(array $set = []): array
{
    $page = Livewire::test(Index::class);

    foreach ($set as $property => $value) {
        $page->set($property, $value);
    }

    return collect($page->get('devices')->items())->pluck('description')->all();
}

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
    $this->actingAs(User::factory()->create());
});

/** One device for every tab, plus some that must not be listed. */
function workListFixture(): void
{
    $serviced = ['maintenance_cycle_started_on' => '2025-01-01'];

    listedDevice(['description' => 'overdue', 'next_maintenance_due_on' => '2026-06-14', ...$serviced]);
    listedDevice(['description' => 'today', 'next_maintenance_due_on' => '2026-06-15', ...$serviced]);
    listedDevice(['description' => 'day30', 'next_maintenance_due_on' => '2026-07-15', ...$serviced]);
    listedDevice(['description' => 'day31', 'next_maintenance_due_on' => '2026-07-16', ...$serviced]);
    listedDevice(['description' => 'new', 'next_maintenance_due_on' => '2026-09-01']);
    $draft = listedDevice(['description' => 'draft', 'next_maintenance_due_on' => '2026-10-01', ...$serviced]);
    MaintenanceLogs::factory()->for($draft, 'device')->create();
    $pending = listedDevice(['description' => 'pending', 'next_maintenance_due_on' => '2026-11-01', ...$serviced]);
    MaintenanceLogs::factory()->for($pending, 'device')->pending()->create();

    // Read-only: hidden, unless something is still unfinished on it.
    listedDevice(['description' => 'disposed', 'ims_document_status' => 'disposed', 'next_maintenance_due_on' => '2026-01-01', ...$serviced]);
    $held = listedDevice(['description' => 'returned-open', 'ims_document_status' => 'returned', 'next_maintenance_due_on' => '2026-01-01', ...$serviced]);
    MaintenanceLogs::factory()->for($held, 'device')->pending()->create();
    Devices::factory()->create(['description' => 'unclassified']);
}

it('requires sign-in', function () {
    auth()->logout();

    $this->get(route('maintenance.index'))->assertRedirect(route('login'));
});

it('renders for a signed-in user', function () {
    workListFixture();

    $this->get(route('maintenance.index'))->assertOk();
});

it('filters and counts each tab', function (string $status, array $expected) {
    workListFixture();

    $page = Livewire::test(Index::class)->set('status', $status);

    expect(collect($page->get('devices')->items())->pluck('description')->sort()->values()->all())->toBe(collect($expected)->sort()->values()->all())
        ->and($page->get('counts')[$status])->toBe(count($expected));
})->with([
    'all' => ['all', ['overdue', 'today', 'day30', 'day31', 'new', 'draft', 'pending', 'returned-open']],
    // A read-only unit is not overdue: it is listed only for its unfinished work.
    'overdue' => ['overdue', ['overdue']],
    'due soon' => ['due_soon', ['today', 'day30']],
    'never serviced' => ['never_serviced', ['new']],
    'in progress' => ['in_progress', ['draft']],
    'pending' => ['pending', ['pending', 'returned-open']],
]);

it('counts the equipment waiting for a type', function () {
    workListFixture();
    Devices::factory()->disposed()->create();

    expect(Livewire::test(Index::class)->get('needsClassificationCount'))->toBe(1);
});

it('lists the soonest due first and sorts by the chosen column', function () {
    listedDevice(['description' => 'bravo', 'next_maintenance_due_on' => '2026-08-01']);
    listedDevice(['description' => 'alpha', 'next_maintenance_due_on' => '2026-09-01']);
    listedDevice(['description' => 'charlie', 'next_maintenance_due_on' => '2026-07-01']);

    expect(listedNames())->toBe(['charlie', 'bravo', 'alpha']);

    $page = Livewire::test(Index::class)->call('sort', 'next_due')->call('sort', 'next_due');
    expect(collect($page->get('devices')->items())->pluck('description')->all())->toBe(['alpha', 'bravo', 'charlie']);
});

it('narrows by search, location and equipment type, and clears them again', function () {
    $type = EquipmentTypes::factory()->create();
    ChecklistTemplates::factory()->withItems()->create(['equipment_type_id' => $type->id, 'is_active' => true]);
    listedDevice(['description' => 'wanted', 'serial_number' => 'FIND-ME', 'location' => 'Records Office'], $type);
    listedDevice(['description' => 'other', 'location' => 'Accounting']);

    expect(listedNames(['search' => 'FIND-ME']))->toBe(['wanted'])
        ->and(listedNames(['location' => 'Records Office']))->toBe(['wanted'])
        ->and(listedNames(['equipmentTypeId' => (string) $type->id]))->toBe(['wanted']);

    $page = Livewire::test(Index::class)->set('status', 'never_serviced')->set('search', 'FIND-ME')->call('clearFilters');
    expect($page->get('search'))->toBe('')
        ->and($page->get('status'))->toBe('never_serviced')
        ->and($page->get('devices')->total())->toBe(2);
});

it('counts the tabs under the other filters', function () {
    listedDevice(['location' => 'Records Office']);
    listedDevice(['location' => 'Accounting']);

    expect(Livewire::test(Index::class)->set('location', 'Accounting')->get('counts')['all'])->toBe(1);
});
