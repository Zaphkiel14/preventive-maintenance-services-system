<?php

use App\Enums\MaintenanceFrequency;
use App\Livewire\ChecklistTemplates\Index as ChecklistsPage;
use App\Livewire\Devices\Index as DevicesPage;
use App\Livewire\EquipmentTypes\Index as EquipmentTypesPage;
use App\Livewire\ImsItemMappings\Index as MappingsPage;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\ImsItemTypeMappings;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
 * Column sorting on the four list pages (App\Livewire\Concerns\SortsTable). Each page
 * is seeded with three records, "a", "b" and "c", whose columns order differently, so
 * an order proves which column was used.
 */

beforeEach(function () {
    $this->travelTo('2026-06-15 12:00:00');
    config(['services.ims.url' => 'https://ims.test', 'services.ims.token' => 'pmss-token']);
    Http::preventStrayRequests();
    $this->actingAs(User::factory()->admin()->create());
});

/**
 * The seeded page: its component, how to reach its rows, its records' ids by letter,
 * the expected ascending order of each column and the default order. An order is
 * letters; "(ac)" is a tie that may come in either order.
 *
 * @return array{component: class-string, rows: string, key: string, ids: array<string, int>, orders: array<string, string>, default: string}
 */
function sortPage(string $page): array
{
    $type = fn (string $name, array $attributes = []) => EquipmentTypes::factory()->create(['name' => $name, ...$attributes]);

    switch ($page) {
        case 'devices':
            $make = function (string $name, array $attributes, int $loggedDaysAgo) {
                $device = Devices::factory()->create(['description' => $name, 'property_number' => "PN-{$name}", ...$attributes]);
                MaintenanceLogs::factory()->completed()->create(['device_id' => $device->id, 'performed_at' => now()->subDays($loggedDaysAgo)]);

                return $device;
            };
            $mapping = fn (Devices $device, string $name) => ImsItemTypeMappings::factory()->create([
                'ims_inventory_item_id' => $device->ims_inventory_item_id,
                'equipment_type_id' => $type($name)->id,
            ]);

            // "a" overrides the mapped type: sorting must use "Monitor", not "Access point".
            $a = $make('Alpha', ['equipment_type_id' => $type('Monitor')->id, 'location' => 'Cebu', 'next_maintenance_due_on' => now()->addDays(30)], 3);
            $b = $make('Bravo', ['location' => 'Annex', 'next_maintenance_due_on' => now()->addDays(10)], 1);
            $c = Devices::factory()->unregistered()->create([
                'description' => 'Charlie', 'equipment_type_id' => $type('Camera')->id,
                'location' => 'Basement', 'next_maintenance_due_on' => now()->addDays(20),
            ]);
            MaintenanceLogs::factory()->completed()->create(['device_id' => $c->id, 'performed_at' => now()->subDays(2)]);
            $mapping($a, 'Access point');
            $mapping($b, 'Scanner');
            // A draft is not maintenance yet, however recent.
            MaintenanceLogs::factory()->create(['device_id' => $a->id, 'performed_at' => now()]);

            return [
                'component' => DevicesPage::class, 'rows' => 'devices', 'key' => 'id',
                'ids' => ['a' => $a->id, 'b' => $b->id, 'c' => $c->id],
                'orders' => ['device' => 'abc', 'equipment_type' => 'cab', 'location' => 'bca', 'source' => '(ab)c', 'next_due' => 'bca', 'last_maintenance' => 'acb'],
                'default' => 'bca',
            ];

        case 'equipment types':
            $a = $type('Alpha', ['code' => 'code_2', 'default_frequency' => MaintenanceFrequency::Annual]);
            $b = $type('Bravo', ['code' => 'code_3', 'default_frequency' => MaintenanceFrequency::Monthly, 'is_active' => false]);
            $c = $type('Charlie', ['code' => 'code_1', 'default_frequency' => MaintenanceFrequency::SemiAnnual]);

            foreach ([[$a, 2, 1, 1], [$b, 0, 2, 0], [$c, 1, 0, 2]] as [$owner, $devices, $mappings, $templates]) {
                Devices::factory()->count($devices)->create(['equipment_type_id' => $owner->id]);
                ImsItemTypeMappings::factory()->count($mappings)->create(['equipment_type_id' => $owner->id]);
                ChecklistTemplates::factory()->count($templates)->sequence(['version' => 1], ['version' => 2])->create(['equipment_type_id' => $owner->id]);
            }

            return [
                'component' => EquipmentTypesPage::class, 'rows' => 'types', 'key' => 'id',
                'ids' => ['a' => $a->id, 'b' => $b->id, 'c' => $c->id],
                'orders' => [
                    'name' => 'abc', 'code' => 'cab', 'default_frequency' => 'bca', 'devices_count' => 'bca',
                    'item_mappings_count' => 'cab', 'checklist_templates_count' => 'bac', 'is_active' => 'b(ac)',
                ],
                'default' => 'abc',
            ];

        case 'item mappings':
            Http::fake(['https://ims.test/api/v1/ict-items*' => Http::response(['data' => [
                ['id' => 1, 'item_code' => 'ICT-2', 'name' => 'Router'],
                ['id' => 2, 'item_code' => 'ICT-3', 'name' => 'Desktop'],
                ['id' => 3, 'item_code' => 'ICT-1', 'name' => 'Printer'],
            ], 'next_page_url' => null])]);

            // Types are created b, a, c: the default order is by type id.
            foreach ([2 => 'Scanner', 1 => 'Monitor', 3 => 'Access point'] as $itemId => $name) {
                ImsItemTypeMappings::factory()->create(['ims_inventory_item_id' => $itemId, 'equipment_type_id' => $type($name)->id]);
            }

            foreach ([1 => 2, 3 => 1] as $itemId => $count) {
                Devices::factory()->count($count)->create(['ims_inventory_item_id' => $itemId]);
            }

            return [
                'component' => MappingsPage::class, 'rows' => 'rows', 'key' => 'ims_inventory_item_id',
                'ids' => ['a' => 1, 'b' => 2, 'c' => 3],
                'orders' => ['code' => 'cab', 'name' => 'bca', 'equipment_type' => 'cab', 'device_count' => 'bca'],
                'default' => 'bac',
            ];

        case 'checklists':
            // Types are created c, a, b: the default order is by type id.
            $types = ['c' => $type('Monitor'), 'a' => $type('Access point'), 'b' => $type('Router')];
            $make = fn (string $letter, string $name, MaintenanceFrequency $frequency, int $version, int $items, bool $active) => ChecklistTemplates::factory()
                ->withItems($items)
                ->create(['equipment_type_id' => $types[$letter]->id, 'name' => $name, 'frequency' => $frequency, 'version' => $version, 'is_active' => $active])->id;

            return [
                'component' => ChecklistsPage::class, 'rows' => 'templates', 'key' => 'id',
                'ids' => [
                    'a' => $make('a', 'Beta', MaintenanceFrequency::Annual, 3, 1, true),
                    'b' => $make('b', 'Alpha', MaintenanceFrequency::Monthly, 1, 3, false),
                    'c' => $make('c', 'Gamma', MaintenanceFrequency::SemiAnnual, 2, 2, true),
                ],
                'orders' => ['name' => 'bac', 'equipment_type' => 'acb', 'frequency' => 'bca', 'version' => 'bca', 'items_count' => 'acb', 'status' => 'b(ac)'],
                'default' => 'cab',
            ];
    }

    throw new InvalidArgumentException("Unknown page: {$page}");
}

/** The listed records as letters, in order. */
function sortedLetters(Testable $component, array $fixture): string
{
    $rows = $component->instance()->{$fixture['rows']};
    $rows = $rows instanceof LengthAwarePaginator ? collect($rows->items()) : collect($rows);
    $letters = array_flip($fixture['ids']);

    return $rows->map(fn ($row) => $letters[data_get($row, $fixture['key'])] ?? '?')->implode('');
}

/** Asserts an order such as "b(ac)", with its groups reversed for descending. */
function expectOrder(string $actual, string $expected, string $direction, string $context): void
{
    preg_match_all('/\(([a-z]+)\)|([a-z])/', $expected, $matches, PREG_SET_ORDER);
    $groups = array_map(fn (array $match): string => $match[1] !== '' ? $match[1] : $match[2], $matches);

    if ($direction === 'desc') {
        $groups = array_reverse($groups);
    }

    $pattern = collect($groups)->map(fn (string $group): string => "[{$group}]{".strlen($group).'}')->implode('');

    expect($actual)->toMatch("/^{$pattern}$/", "{$context} {$direction}: got {$actual}")
        ->and(count_chars($actual, 3))->toBe('abc', "{$context} {$direction}: duplicated or missing rows in {$actual}");
}

dataset('sortable pages', ['devices', 'equipment types', 'item mappings', 'checklists']);

it('sorts every offered column both ways, flipping when the same column is chosen again', function (string $page) {
    $fixture = sortPage($page);
    $component = Livewire::test($fixture['component']);

    expect(array_keys($component->instance()->sortOptions()))->toEqualCanonicalizing(array_keys($fixture['orders']));

    foreach ($fixture['orders'] as $column => $expected) {
        $component->call('sort', $column)->assertOk()->assertSet('sortBy', $column);

        // Equipment types open on "name" already, so choosing it starts flipped.
        $first = $component->get('sortDirection');
        expectOrder(sortedLetters($component, $fixture), $expected, $first, $column);

        $component->call('sort', $column)->assertSet('sortDirection', $first === 'asc' ? 'desc' : 'asc');
        expectOrder(sortedLetters($component, $fixture), $expected, $component->get('sortDirection'), $column);
    }
})->with('sortable pages');

it('keeps the default order, and returns to it when sorting by nothing', function (string $page) {
    $fixture = sortPage($page);
    $component = Livewire::test($fixture['component']);

    expect(sortedLetters($component, $fixture))->toBe($fixture['default']);

    $column = array_key_last($fixture['orders']);
    $component->call('sort', $column)->call('sort', $column)->call('sort', '');

    expect(sortedLetters($component, $fixture))->toBe($fixture['default']);
})->with('sortable pages');

it('ignores a column the page does not offer', function (string $page) {
    $fixture = sortPage($page);
    $component = Livewire::test($fixture['component']);
    $before = [$component->get('sortBy'), $component->get('sortDirection')];

    $component->call('sort', 'password')->assertOk();

    expect([$component->get('sortBy'), $component->get('sortDirection')])->toBe($before)
        ->and(sortedLetters($component, $fixture))->toBe($fixture['default']);
})->with('sortable pages');

it('never lets a tampered sort column or direction reach the query', function (string $page, string $property) {
    $fixture = sortPage($page);

    $component = Livewire::test($fixture['component'])->set($property, 'name; drop table users')->assertOk();

    // A bad direction may leave the default column sorted either way.
    expect(sortedLetters($component, $fixture))->toBeIn([$fixture['default'], strrev($fixture['default'])])
        ->and(User::count())->toBeGreaterThan(0);
})->with('sortable pages')->with(['sortBy', 'sortDirection']);

it('lists empty values last in both directions on the devices page', function (string $column) {
    $fixture = sortPage('devices');
    $empty = Devices::factory()->create(['description' => null, 'brand' => null, 'model' => null, 'location' => '', 'next_maintenance_due_on' => null]);
    $component = Livewire::test(DevicesPage::class);
    $last = fn () => collect($component->instance()->devices->items())->last()->id;

    $component->call('sort', $column);
    expect($last())->toBe($empty->id);

    $component->call('sort', $column);
    expect($last())->toBe($empty->id)
        ->and($component->instance()->devices->total())->toBe(count($fixture['ids']) + 1);
})->with(['device', 'next_due', 'equipment_type', 'location', 'last_maintenance']);

it('sorts a device with no description by its brand and model, ignoring case', function () {
    $zebra = Devices::factory()->create(['description' => 'zebra printer']);
    $acer = Devices::factory()->create(['description' => null, 'brand' => 'acer', 'model' => 'X1']);
    $monitor = Devices::factory()->create(['description' => 'Monitor']);

    $component = Livewire::test(DevicesPage::class)->call('sort', 'device');

    expect(collect($component->instance()->devices->items())->pluck('id')->all())->toBe([$acer->id, $monitor->id, $zebra->id]);
});

it('lists IMS items with no type last in both directions', function () {
    $fixture = sortPage('item mappings');
    ImsItemTypeMappings::query()->where('ims_inventory_item_id', 2)->delete();
    $component = Livewire::test(MappingsPage::class)->call('sort', 'equipment_type');

    expect(sortedLetters($component, $fixture))->toBe('cab');

    $component->call('sort', 'equipment_type');
    expect(sortedLetters($component, $fixture))->toBe('acb');
});

it('goes back to the first page of devices when the sort changes', function () {
    Livewire::test(DevicesPage::class)
        ->call('setPage', 2)
        ->call('sort', 'location')
        ->assertSet('paginators.page', 1);
});

it('keeps the sort when the device filters are cleared', function () {
    Livewire::test(DevicesPage::class)
        ->call('sort', 'location')
        ->call('sort', 'location')
        ->set('search', 'anything')
        ->call('clearFilters')
        ->assertSet('search', '')
        ->assertSet('sortBy', 'location')
        ->assertSet('sortDirection', 'desc');
});

it('sorts frequencies by how long they are', function (string $component, string $rows, string $column, Closure $make) {
    $ids = collect([MaintenanceFrequency::SemiAnnual, MaintenanceFrequency::Monthly, MaintenanceFrequency::Annual, MaintenanceFrequency::Quarterly])
        ->mapWithKeys(fn (MaintenanceFrequency $frequency) => [$frequency->months() => $make($frequency)->id])
        ->sortKeys()->values()->all();

    $page = Livewire::test($component)->call('sort', $column);
    expect($page->instance()->{$rows}->pluck('id')->all())->toBe($ids);

    $page->call('sort', $column);
    expect($page->instance()->{$rows}->pluck('id')->all())->toBe(array_reverse($ids));
})->with([
    'equipment types' => [EquipmentTypesPage::class, 'types', 'default_frequency', fn (MaintenanceFrequency $frequency) => EquipmentTypes::factory()->frequency($frequency)->create()],
    'checklists' => [ChecklistsPage::class, 'templates', 'frequency', fn (MaintenanceFrequency $frequency) => ChecklistTemplates::factory()->create(['frequency' => $frequency])],
]);

it('offers every column in the headers and in the phone sort menu', function (string $page) {
    $fixture = sortPage($page);
    $component = Livewire::test($fixture['component']);

    $component->assertSee('Sort by');

    foreach ($component->instance()->sortOptions() as $key => $label) {
        $component->assertSeeHtml('value="'.$key.'"')
            ->assertSeeHtml("sort('{$key}')")
            ->assertSee($label);
    }
})->with('sortable pages');
