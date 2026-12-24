<?php

use App\Enums\MaintenanceKind;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\User;
use App\Services\MaintenanceReport;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
});

/** A device whose next maintenance is due on the day (null for none). */
function reportDevice(?string $due = null, array $attributes = [], ?EquipmentTypes $type = null): Devices
{
    return serviceableDevice(['next_maintenance_due_on' => $due, ...$attributes], $type);
}

/** A completed record: scheduled for $due (null for none), finished on $done. */
function reportLog(Devices $device, ?string $due, string $done, array $attributes = []): MaintenanceLogs
{
    return MaintenanceLogs::factory()->completed()->create([
        'device_id' => $device->id, 'scheduled_on' => $due, 'performed_at' => $done, ...$attributes,
    ]);
}

/** @return array<string, mixed> */
function reportFor(string $from, ?string $to = null, string $location = '', string $type = ''): array
{
    return app(MaintenanceReport::class)->build(CarbonImmutable::parse("{$from}-01"), CarbonImmutable::parse(($to ?? $from).'-01')->endOfMonth(), $location, $type);
}

/** @return list<int> due, on time, late, not done, to come */
function counts(array $figures): array
{
    return [$figures['due'], $figures['on_time'], $figures['late'], $figures['not_done'], $figures['to_come']];
}

it('is empty, with no rates, when nothing was due', function () {
    $report = reportFor('2026-06');

    expect(counts($report['totals']))->toBe([0, 0, 0, 0, 0])
        ->and($report['totals']['completion_rate'])->toBeNull()
        ->and($report['totals']['on_time_rate'])->toBeNull()
        ->and($report['offices'])->toBe([])
        ->and($report['types'])->toBe([])
        ->and($report['technicians'])->toBe([])
        ->and($report['months'])->toBe([]);
});

it('counts finishing on the due date as on time and the day after as late', function () {
    reportLog(reportDevice(), '2026-06-05', '2026-06-05 23:59:00');
    reportLog(reportDevice(), '2026-06-05', '2026-06-06 00:00:00');
    reportLog(reportDevice(), '2026-06-05', '2026-06-01 10:00:00');

    $totals = reportFor('2026-06')['totals'];

    expect(counts($totals))->toBe([3, 2, 1, 0, 0])
        ->and($totals['completion_rate'])->toBe(100.0)
        ->and($totals['on_time_rate'])->toBe(66.7);
});

it('counts waiting work due before today as not done, and due today or later as still to come', function () {
    reportDevice('2026-06-14');
    reportDevice('2026-06-15');
    reportDevice('2026-06-16');

    $totals = reportFor('2026-06')['totals'];

    expect(counts($totals))->toBe([3, 0, 0, 1, 2])
        ->and($totals['completion_rate'])->toBe(0.0)
        ->and($totals['on_time_rate'])->toBeNull();
});

it('includes the first and last day of the month and nothing outside it', function () {
    foreach (['2026-04-30', '2026-05-01', '2026-05-31', '2026-06-01'] as $due) {
        reportDevice($due);
        reportLog(reportDevice(), $due, '2026-06-10 08:00:00');
    }

    expect(counts(reportFor('2026-05')['totals']))->toBe([4, 0, 2, 2, 0]);
});

it('uses exact days, leaving out work due just outside a part of a month', function () {
    foreach (['2026-05-09', '2026-05-10', '2026-05-20', '2026-05-21'] as $due) {
        reportDevice($due);
        reportLog(reportDevice(), $due, '2026-05-25 08:00:00');
        reportLog(reportDevice(), null, "{$due} 12:00:00", ['kind' => MaintenanceKind::FollowUp]);
    }

    $report = app(MaintenanceReport::class)->build(CarbonImmutable::parse('2026-05-10'), CarbonImmutable::parse('2026-05-20'));

    expect(counts($report['totals']))->toBe([4, 0, 2, 2, 0])
        ->and($report['follow_ups'])->toBe(2)
        ->and($report['months'])->toBe([]);
});

/** @return array<string, mixed>|null */
function comparisonFor(string $from, string $to, string $location = ''): ?array
{
    return app(MaintenanceReport::class)->comparison(CarbonImmutable::parse($from), CarbonImmutable::parse($to), $location);
}

it('compares with the period of the same length just before', function (string $from, string $to, string $previousFrom, string $previousTo) {
    expect(comparisonFor($from, $to))->toMatchArray(['from' => $previousFrom, 'to' => $previousTo]);
})->with([
    'a finished month' => ['2026-05-01', '2026-05-31', '2026-03-31', '2026-04-30'],
    'a quarter still running, by the days elapsed' => ['2026-04-01', '2026-06-30', '2026-01-15', '2026-03-31'],
    'a range starting today' => ['2026-06-15', '2026-06-30', '2026-06-14', '2026-06-14'],
]);

it('does not compare a range that has not started', function () {
    expect(comparisonFor('2026-06-16', '2026-06-30'))->toBeNull();
});

it('gives this period and its change from the one before', function () {
    $room = ['location' => 'Room 1'];
    // This period, May 11 to 20: two on time, one late, one without a due date.
    reportLog(reportDevice(null, $room), '2026-05-20', '2026-05-11 00:00:00');
    reportLog(reportDevice(null, $room), '2026-05-12', '2026-05-12 08:00:00');
    reportLog(reportDevice(null, $room), '2026-05-12', '2026-05-20 23:59:59');
    reportLog(reportDevice(null, $room), null, '2026-05-15 08:00:00');
    // The ten days before: one late.
    reportLog(reportDevice(null, $room), '2026-05-01', '2026-05-10 23:59:59');
    // Outside both, a follow-up and another office: none of these count.
    reportLog(reportDevice(null, $room), '2026-05-01', '2026-04-30 23:59:59');
    reportLog(reportDevice(null, $room), '2026-05-30', '2026-05-21 00:00:00');
    reportLog(reportDevice(null, $room), null, '2026-05-15 08:00:00', ['kind' => MaintenanceKind::FollowUp]);
    reportLog(reportDevice(null, ['location' => 'Room 2']), '2026-05-20', '2026-05-15 08:00:00');

    expect(comparisonFor('2026-05-11', '2026-05-20', 'Room 1'))->toBe([
        'from' => '2026-05-01', 'to' => '2026-05-10', 'done' => 4, 'on_time_rate' => 66.7, 'done_change' => 3, 'on_time_rate_change' => 66.7,
    ]);
});

it('has no change in the on-time rate when the period before had no dated work', function () {
    reportLog(reportDevice(), '2026-05-20', '2026-05-15 08:00:00');

    expect(comparisonFor('2026-05-11', '2026-05-20'))->toMatchArray(['done' => 1, 'on_time_rate' => 100.0, 'on_time_rate_change' => null]);
});

it('counts a device once for each due date, taking the first completion', function () {
    $device = reportDevice('2026-06-05');
    reportLog($device, '2026-06-05', '2026-06-09 08:00:00');
    reportLog($device, '2026-06-05', '2026-06-04 08:00:00');
    reportLog($device, '2026-06-20', '2026-06-10 08:00:00');

    expect(counts(reportFor('2026-06')['totals']))->toBe([2, 2, 0, 0, 0]);
});

it('counts follow-ups and work without a due date apart, by the day they were finished', function () {
    $device = reportDevice();
    reportLog($device, null, '2026-06-30 23:00:00', ['kind' => MaintenanceKind::FollowUp]);
    reportLog($device, '2026-06-01', '2026-05-31 23:00:00', ['kind' => MaintenanceKind::FollowUp]);
    reportLog($device, null, '2026-06-01 00:00:00');
    reportLog($device, null, '2026-07-01 00:00:00');

    $report = reportFor('2026-06');

    expect($report['follow_ups'])->toBe(1)
        ->and($report['unscheduled'])->toBe(1)
        ->and(counts($report['totals']))->toBe([0, 0, 0, 0, 0]);
});

it('ignores unfinished and cancelled records', function () {
    MaintenanceLogs::factory()->create(['device_id' => reportDevice()->id, 'scheduled_on' => '2026-06-05']);
    MaintenanceLogs::factory()->pending()->create(['device_id' => reportDevice()->id, 'scheduled_on' => '2026-06-05']);
    MaintenanceLogs::factory()->cancelled()->create(['device_id' => reportDevice()->id, 'scheduled_on' => '2026-06-05', 'performed_at' => '2026-06-05 08:00:00']);

    expect(counts(reportFor('2026-06')['totals']))->toBe([0, 0, 0, 0, 0]);
});

it('drops waiting work on units that can no longer be serviced but keeps what was done', function () {
    Devices::factory()->returned()->mapped()->create(['next_maintenance_due_on' => '2026-06-05']);
    reportDevice('2026-06-05')->delete();
    $retired = reportDevice();
    reportLog($retired, '2026-06-05', '2026-06-05 08:00:00');
    $retired->delete();

    expect(counts(reportFor('2026-06')['totals']))->toBe([1, 1, 0, 0, 0]);
});

it('splits a range into months, empty ones included', function () {
    reportLog(reportDevice(), '2026-03-10', '2026-03-10 08:00:00');
    reportDevice('2026-05-31');

    $report = reportFor('2026-03', '2026-05');

    expect(array_column($report['months'], 'month'))->toBe(['2026-03', '2026-04', '2026-05'])
        ->and(array_map(counts(...), $report['months']))->toBe([[1, 1, 0, 0, 0], [0, 0, 0, 0, 0], [1, 0, 0, 1, 0]])
        ->and(counts($report['totals']))->toBe([2, 1, 0, 1, 0]);
});

it('breaks the figures down by the device\'s current office and resolved type, and by technician', function () {
    $desktop = EquipmentTypes::factory()->create(['name' => 'Desktop']);
    $laptop = EquipmentTypes::factory()->create(['name' => 'Laptop']);
    $ben = User::factory()->create(['name' => 'Ben']);
    $ada = User::factory()->create(['name' => 'Ada']);
    reportLog(reportDevice(null, ['location' => 'Room 10'], $desktop), '2026-06-01', '2026-06-01 08:00:00', ['performed_by' => $ben->id]);
    reportLog(reportDevice(null, ['location' => 'Room 2', 'equipment_type_id' => $laptop->id], $desktop), '2026-06-01', '2026-06-02 08:00:00', ['performed_by' => $ada->id]);
    reportLog(reportDevice(null, ['location' => null], $desktop), null, '2026-06-02 08:00:00', ['performed_by' => $ada->id, 'kind' => MaintenanceKind::FollowUp]);
    reportDevice('2026-06-01', ['location' => null], $desktop);

    $report = reportFor('2026-06');

    expect(array_column($report['offices'], 'office'))->toBe(['No office recorded', 'Room 2', 'Room 10'])
        ->and(array_column($report['offices'], 'value'))->toBe(['', 'Room 2', 'Room 10'])
        ->and(array_column($report['types'], 'type'))->toBe(['Desktop', 'Laptop'])
        ->and(array_column($report['types'], 'due'))->toBe([2, 1])
        ->and($report['technicians'])->toBe([
            ['id' => $ada->id, 'name' => 'Ada', 'on_time' => 0, 'late' => 1, 'follow_ups' => 1],
            ['id' => $ben->id, 'name' => 'Ben', 'on_time' => 1, 'late' => 0, 'follow_ups' => 0],
        ]);
});

it('narrows everything to an office and a type', function (string $filter) {
    $desktop = EquipmentTypes::factory()->create();
    $other = EquipmentTypes::factory()->create();
    reportLog(reportDevice(null, ['location' => 'Room 1'], $desktop), '2026-06-01', '2026-06-01 08:00:00');
    reportDevice('2026-06-01', ['location' => 'Room 1'], $desktop);
    reportLog(reportDevice(null, ['location' => 'Room 2'], $other), '2026-06-01', '2026-06-01 08:00:00');
    reportLog(reportDevice(null, ['location' => 'Room 2'], $other), null, '2026-06-01 08:00:00', ['kind' => MaintenanceKind::FollowUp]);
    reportLog(reportDevice(null, ['location' => 'Room 2'], $other), null, '2026-06-01 08:00:00');
    reportDevice('2026-06-01', ['location' => 'Room 2'], $other);

    $report = $filter === 'office' ? reportFor('2026-06', null, 'Room 1') : reportFor('2026-06', null, '', (string) $desktop->id);

    expect(counts($report['totals']))->toBe([2, 1, 0, 1, 0])
        ->and($report['follow_ups'])->toBe(0)
        ->and($report['unscheduled'])->toBe(0)
        ->and($report['offices'])->toHaveCount(1)
        ->and($report['technicians'])->toHaveCount(1);
})->with(['office', 'type']);
