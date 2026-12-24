<?php

use App\Enums\MaintenanceFrequency;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\ImsItemTypeMappings;
use App\Models\MaintenanceLogs;
use App\Services\EquipmentCoverage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    // A Monday, so the week of today started on June 14.
    $this->travelTo('2026-06-15 09:00:00');
});

/** A completed scheduled service of the unit on the day. */
function coverageService(Devices $device, string $on): MaintenanceLogs
{
    return MaintenanceLogs::factory()->completed()->create(['device_id' => $device->id, 'performed_at' => $on]);
}

/** @return array<string, mixed> */
function coverageFor(string $from = '2026-06-01', string $to = '2026-06-30', string $location = '', string $type = ''): array
{
    return app(EquipmentCoverage::class)->build(CarbonImmutable::parse($from), CarbonImmutable::parse($to), $location, $type);
}

/** @return list<int> total, serviced, serviced at another time, never serviced, overdue */
function tally(array $figures): array
{
    return [$figures['total'], $figures['serviced'], $figures['other_time'], $figures['never_serviced'], $figures['overdue']];
}

/** @return array<string, mixed> */
function upcomingTo(string $until, string $location = '', string $type = ''): array
{
    return app(EquipmentCoverage::class)->upcoming(CarbonImmutable::parse($until), $location, $type);
}

it('has no percentage when there is no equipment', function () {
    $coverage = coverageFor();

    expect(tally($coverage['totals']))->toBe([0, 0, 0, 0, 0])
        ->and($coverage['totals']['percent'])->toBeNull()
        ->and($coverage['offices'])->toBe([])
        ->and($coverage['types'])->toBe([])
        ->and($coverage['read_only'])->toBe(0)
        ->and($coverage['not_ready'])->toBe(0);
});

it('counts read-only and not-ready units apart, never in a percentage', function () {
    $type = EquipmentTypes::factory()->create();
    coverageService(serviceableDevice([], $type), '2026-06-02');
    Devices::factory()->unregistered()->ofType($type)->create();
    Devices::factory()->returned()->mapped($type)->create(['maintenance_cycle_started_on' => '2026-01-01', 'next_maintenance_due_on' => '2026-01-01']);
    Devices::factory()->disposed()->mapped($type)->create();
    Devices::factory()->create(['next_maintenance_due_on' => '2026-01-01']);
    Devices::factory()->ofType(EquipmentTypes::factory()->inactive()->create())->create();

    $coverage = coverageFor();

    expect(tally($coverage['totals']))->toBe([2, 1, 0, 1, 0])
        ->and($coverage['totals']['percent'])->toBe(50.0)
        ->and($coverage['read_only'])->toBe(2)
        ->and($coverage['not_ready'])->toBe(2);
});

it('gives each unit one status, counting both end days of the dates', function () {
    $type = EquipmentTypes::factory()->create();
    foreach (['2026-06-01 00:00:00', '2026-06-30 23:59:59'] as $inside) {
        coverageService(serviceableDevice(['maintenance_cycle_started_on' => '2026-01-01'], $type), $inside);
    }
    foreach (['2026-05-31 23:59:59', '2026-07-01 00:00:00'] as $outside) {
        coverageService(serviceableDevice(['maintenance_cycle_started_on' => '2026-01-01'], $type), $outside);
    }
    serviceableDevice([], $type);

    $totals = coverageFor()['totals'];

    expect(tally($totals))->toBe([5, 2, 2, 1, 0])
        ->and($totals['percent'])->toBe(40.0)
        ->and($totals['serviced'] + $totals['other_time'] + $totals['never_serviced'])->toBe($totals['total']);
});

it('counts only completed scheduled services', function (Closure $log) {
    $log(serviceableDevice());

    expect(tally(coverageFor()['totals']))->toBe([1, 0, 0, 1, 0]);
})->with([
    'a follow-up' => [fn (Devices $device) => MaintenanceLogs::factory()->completed()->followUp()->create(['device_id' => $device->id])],
    'a draft' => [fn (Devices $device) => MaintenanceLogs::factory()->create(['device_id' => $device->id, 'performed_at' => now()])],
    'pending work' => [fn (Devices $device) => MaintenanceLogs::factory()->pending()->create(['device_id' => $device->id, 'performed_at' => now()])],
    'cancelled work' => [fn (Devices $device) => MaintenanceLogs::factory()->cancelled()->create(['device_id' => $device->id, 'performed_at' => now()])],
]);

it('counts a unit once however often it was serviced in the dates', function () {
    $device = serviceableDevice();
    coverageService($device, '2026-06-02');
    coverageService($device, '2026-06-09');

    expect(tally(coverageFor()['totals']))->toBe([1, 1, 0, 0, 0]);
});

it('calls a unit overdue when due before today, not when due today', function () {
    serviceableDevice(['next_maintenance_due_on' => '2026-06-14']);
    serviceableDevice(['next_maintenance_due_on' => '2026-06-15']);

    expect(coverageFor()['totals']['overdue'])->toBe(1);
});

it('puts a unit under its own type over the mapped one, and units without an office in a row of their own', function () {
    $desktop = EquipmentTypes::factory()->create(['name' => 'Desktop']);
    $laptop = EquipmentTypes::factory()->create(['name' => 'Laptop']);
    coverageService(serviceableDevice(['equipment_type_id' => $laptop->id, 'location' => 'Room 2'], $desktop), '2026-06-02');
    serviceableDevice(['location' => null], $desktop);
    serviceableDevice(['location' => 'Room 10'], $desktop);

    $coverage = coverageFor();

    expect(array_column($coverage['types'], 'total', 'type'))->toBe(['Desktop' => 2, 'Laptop' => 1])
        ->and(array_column($coverage['types'], 'percent', 'type'))->toBe(['Desktop' => 0.0, 'Laptop' => 100.0])
        ->and(array_column($coverage['offices'], 'office'))->toBe(['No office recorded', 'Room 2', 'Room 10'])
        ->and(array_column($coverage['offices'], 'value'))->toBe(['', 'Room 2', 'Room 10']);
});

it('narrows every figure to an office and a resolved type', function () {
    $desktop = EquipmentTypes::factory()->create();
    $laptop = EquipmentTypes::factory()->create();
    coverageService(serviceableDevice(['location' => 'Room 1'], $desktop), '2026-06-02');
    serviceableDevice(['location' => 'Room 1'], $laptop);
    serviceableDevice(['location' => 'Room 2'], $desktop);
    Devices::factory()->returned()->mapped($desktop)->create(['location' => 'Room 1']);
    Devices::factory()->returned()->mapped($desktop)->create(['location' => 'Room 2']);
    Devices::factory()->create(['location' => 'Room 2']);

    $coverage = coverageFor(location: 'Room 1', type: (string) $desktop->id);

    expect(tally($coverage['totals']))->toBe([1, 1, 0, 0, 0])
        ->and($coverage['read_only'])->toBe(1)
        ->and($coverage['not_ready'])->toBe(0);
});

it('runs as many queries for many offices and types as for one', function () {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        coverageFor();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };
    coverageService(serviceableDevice(), '2026-06-02');
    $few = $count();

    foreach (range(1, 6) as $i) {
        coverageService(serviceableDevice(['location' => "Room {$i}"]), '2026-06-02');
    }

    expect($count())->toBe($few);
});

it('counts visits due from today to the last day, both included', function () {
    $type = EquipmentTypes::factory()->frequency(MaintenanceFrequency::Annual)->create();
    foreach (['2026-06-14', '2026-06-15', '2026-07-15', '2026-07-16'] as $due) {
        serviceableDevice(['next_maintenance_due_on' => $due], $type);
    }

    $upcoming = upcomingTo('2026-07-15');

    expect($upcoming['total'])->toBe(2)
        ->and($upcoming['until'])->toBe('2026-07-15')
        ->and($upcoming['types'])->toBe([['id' => $type->id, 'type' => $type->name, 'total' => 2]])
        ->and(array_column($upcoming['weeks'], 'total', 'week'))->toBe([
            '2026-06-14' => 1, '2026-06-21' => 0, '2026-06-28' => 0, '2026-07-05' => 0, '2026-07-12' => 1,
        ]);
});

it('adds the later cycles that fall in the period', function (string $until, int $visits) {
    $monthly = EquipmentTypes::factory()->frequency(MaintenanceFrequency::Monthly)->create();
    serviceableDevice(['maintenance_cycle_started_on' => '2026-05-15', 'next_maintenance_due_on' => '2026-06-15'], $monthly);

    expect(upcomingTo($until)['total'])->toBe($visits);
})->with([
    'today only' => ['2026-06-15', 1],
    '30 days' => ['2026-07-15', 2],
    '90 days' => ['2026-09-13', 3],
]);

it('leaves read-only and not-ready units out of what is coming, and narrows it to the filters', function () {
    $type = EquipmentTypes::factory()->frequency(MaintenanceFrequency::Annual)->create();
    serviceableDevice(['location' => 'Room 1', 'next_maintenance_due_on' => '2026-06-20'], $type);
    serviceableDevice(['location' => 'Room 2', 'next_maintenance_due_on' => '2026-06-20'], $type);
    Devices::factory()->returned()->mapped($type)->create(['location' => 'Room 1', 'next_maintenance_due_on' => '2026-06-20']);
    Devices::factory()->create(['location' => 'Room 1', 'next_maintenance_due_on' => '2026-06-20']);

    expect(upcomingTo('2026-07-15')['total'])->toBe(2)
        ->and(upcomingTo('2026-07-15', 'Room 1')['total'])->toBe(1)
        ->and(upcomingTo('2026-07-15', type: (string) EquipmentTypes::factory()->create()->id)['total'])->toBe(0);
});

it('groups what is coming by the resolved type', function () {
    $desktop = EquipmentTypes::factory()->frequency(MaintenanceFrequency::Annual)->create(['name' => 'Desktop']);
    $laptop = EquipmentTypes::factory()->frequency(MaintenanceFrequency::Annual)->create(['name' => 'Laptop']);
    $device = serviceableDevice(['equipment_type_id' => $laptop->id, 'next_maintenance_due_on' => '2026-06-20'], $desktop);

    expect(ImsItemTypeMappings::query()->where('ims_inventory_item_id', $device->ims_inventory_item_id)->value('equipment_type_id'))->toBe($desktop->id)
        ->and(array_column(upcomingTo('2026-07-15')['types'], 'total', 'type'))->toBe(['Laptop' => 1]);
});

it('lists the longest overdue units first, five at most', function () {
    $type = EquipmentTypes::factory()->create();
    foreach (['2026-06-10', '2026-03-01', '2026-06-14', '2026-01-05', '2026-05-01', '2026-02-01', '2026-06-15'] as $due) {
        serviceableDevice(['next_maintenance_due_on' => $due], $type);
    }

    $due = app(EquipmentCoverage::class)->longestOverdue()->map(fn (Devices $device) => $device->next_maintenance_due_on->toDateString());

    expect($due->all())->toBe(['2026-01-05', '2026-02-01', '2026-03-01', '2026-05-01', '2026-06-10']);
});
