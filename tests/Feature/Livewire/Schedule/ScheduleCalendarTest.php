<?php

use App\Livewire\Schedule\Index;
use App\Models\ChecklistTemplates;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\MaintenanceVisits;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
    $this->actingAs($this->user = User::factory()->create());
});

/** @return array<string, array<string, mixed>> the grid's days keyed by date */
function gridDays(array $set = []): array
{
    $page = Livewire::test(Index::class);

    foreach ($set as $property => $value) {
        $page->set($property, $value);
    }

    return collect($page->get('weeks'))->flatten(1)->keyBy('date')->all();
}

function scheduleType(): EquipmentTypes
{
    $type = EquipmentTypes::factory()->create();
    ChecklistTemplates::factory()->withItems()->create(['equipment_type_id' => $type->id, 'is_active' => true]);

    return $type;
}

it('requires sign-in', function () {
    auth()->logout();

    $this->get(route('schedule.index'))->assertRedirect(route('login'));
});

it('pads the month to whole weeks that start on Sunday', function () {
    $weeks = Livewire::test(Index::class)->get('weeks');

    expect($weeks)->toHaveCount(5)
        ->and(array_map(count(...), $weeks))->toBe([7, 7, 7, 7, 7])
        ->and($weeks[0][0]['date'])->toBe('2026-05-31')
        ->and($weeks[0][0]['inMonth'])->toBeFalse()
        ->and($weeks[4][6]['date'])->toBe('2026-07-04')
        ->and(gridDays()['2026-06-15']['isToday'])->toBeTrue();
});

it('counts what is due today as due, and only earlier days as overdue', function () {
    serviceableDevice(['next_maintenance_due_on' => '2026-06-14']);
    serviceableDevice(['next_maintenance_due_on' => '2026-06-15']);

    $days = gridDays();

    expect($days['2026-06-14'])->toMatchArray(['overdue' => 1, 'due' => 0])
        ->and($days['2026-06-15'])->toMatchArray(['overdue' => 0, 'due' => 1]);
});

it('counts the first and the last day of the month', function () {
    serviceableDevice(['next_maintenance_due_on' => '2026-06-01']);
    serviceableDevice(['next_maintenance_due_on' => '2026-06-30']);
    MaintenanceLogs::factory()->completed()->create(['performed_at' => '2026-06-01 00:00:00']);
    MaintenanceLogs::factory()->completed()->create(['performed_at' => '2026-06-30 23:59:00']);
    MaintenanceVisits::factory()->withDevices(serviceableDevice())->create(['visit_on' => '2026-06-30', 'location' => 'Records Office']);

    $days = gridDays();

    expect($days['2026-06-01'])->toMatchArray(['overdue' => 1, 'done' => 1])
        ->and($days['2026-06-30'])->toMatchArray(['due' => 1, 'done' => 1, 'planned' => 1]);
});

it('leaves read-only units out of everything but finished work', function () {
    $gone = serviceableDevice(['next_maintenance_due_on' => '2026-06-20', 'ims_document_status' => 'disposed']);
    MaintenanceLogs::factory()->for($gone, 'device')->completed()->create(['performed_at' => '2026-06-10 10:00:00']);
    MaintenanceVisits::factory()->withDevices($gone)->create(['visit_on' => '2026-06-20', 'location' => 'Records Office']);

    $days = gridDays();

    expect($days['2026-06-20'])->toMatchArray(['due' => 0, 'planned' => 0])
        ->and($days['2026-06-10']['done'])->toBe(1)
        ->and(array_sum(array_column($days, 'expected')))->toBe(0);
});

it('counts a device serviced twice in a day once', function () {
    $device = serviceableDevice();
    MaintenanceLogs::factory()->for($device, 'device')->completed()->count(2)->create(['performed_at' => '2026-06-10 10:00:00']);

    expect(gridDays()['2026-06-10']['done'])->toBe(1);
});

it('narrows every count by office and by equipment type', function (string $filter) {
    $wantedType = scheduleType();
    $otherType = scheduleType();

    foreach ([['Records Office', $wantedType], ['Accounting', $otherType]] as [$office, $type]) {
        $device = serviceableDevice(['location' => $office, 'next_maintenance_due_on' => '2026-06-20'], $type);
        MaintenanceVisits::factory()->withDevices($device)->create(['visit_on' => '2026-06-18', 'location' => $office]);
        MaintenanceLogs::factory()->for($device, 'device')->completed()->create(['performed_at' => '2026-06-10 10:00:00']);
    }

    $value = $filter === 'location' ? 'Records Office' : (string) $wantedType->id;
    $days = gridDays([$filter => $value]);

    expect($days['2026-06-20']['due'])->toBe(1)
        ->and($days['2026-06-18']['planned'])->toBe(1)
        ->and($days['2026-06-10']['done'])->toBe(1)
        ->and(gridDays()['2026-06-20']['due'])->toBe(2);

    $page = Livewire::test(Index::class)->set($filter, $value)->call('openDay', '2026-06-18');
    expect($page->get('visits')->pluck('location')->all())->toBe(['Records Office']);
})->with(['location', 'equipmentTypeId']);

it('narrows only the planned visits to mine', function () {
    $due = ['next_maintenance_due_on' => '2026-06-18'];
    MaintenanceVisits::factory()->withDevices(serviceableDevice($due))
        ->create(['visit_on' => '2026-06-18', 'location' => 'Records Office', 'assigned_to' => $this->user->id]);
    MaintenanceVisits::factory()->withDevices(serviceableDevice($due))->create(['visit_on' => '2026-06-18', 'location' => 'Records Office']);

    $page = Livewire::test(Index::class)->set('mine', true)->call('openDay', '2026-06-18');

    expect($page->get('dayCounts'))->toMatchArray(['planned' => 1, 'due' => 2])
        ->and($page->get('visits')->pluck('assigned_to')->all())->toBe([$this->user->id])
        ->and($page->get('dayDevices')->total())->toBe(4 - 2);
});

it('lists the devices due or serviced on the day by office, those without an office last', function () {
    $due = ['next_maintenance_due_on' => '2026-06-15'];
    serviceableDevice(['description' => 'nowhere', 'location' => null, ...$due]);
    serviceableDevice(['description' => 'records', 'location' => 'Records Office', ...$due]);
    serviceableDevice(['description' => 'accounting', 'location' => 'Accounting', ...$due]);
    $serviced = serviceableDevice(['description' => 'serviced', 'location' => 'Accounting', 'next_maintenance_due_on' => '2026-09-01']);
    MaintenanceLogs::factory()->for($serviced, 'device')->completed()->create(['performed_at' => '2026-06-15 08:00:00']);
    serviceableDevice(['description' => 'another day', 'next_maintenance_due_on' => '2026-06-16']);

    $page = Livewire::test(Index::class)->call('openDay', '2026-06-15');

    expect(collect($page->get('dayDevices')->items())->pluck('description')->all())
        ->toBe(['accounting', 'serviced', 'records', 'nowhere'])
        ->and($page->get('dayCounts'))->toMatchArray(['due' => 3, 'done' => 1]);
});

it('pages a long day and starts again from the first page on another', function () {
    $type = scheduleType();
    foreach (range(1, 21) as $i) {
        serviceableDevice(['next_maintenance_due_on' => '2026-06-20'], $type);
    }

    $page = Livewire::test(Index::class)->call('openDay', '2026-06-20')->call('setPage', 2, 'dayPage');
    expect($page->get('dayDevices')->currentPage())->toBe(2)
        ->and($page->get('dayDevices')->count())->toBe(1);

    $page->call('openDay', '2026-06-21')->call('openDay', '2026-06-20');
    expect($page->get('dayDevices')->currentPage())->toBe(1);
});

it('keeps expected dates on the month end for a cycle that starts on the 31st', function () {
    serviceableDevice(['maintenance_cycle_started_on' => '2026-01-31', 'next_maintenance_due_on' => '2026-07-31']);

    expect(gridDays(['month' => '2026-07'])['2026-07-31'])->toMatchArray(['due' => 1, 'expected' => 0])
        ->and(gridDays(['month' => '2026-10'])['2026-10-31']['expected'])->toBe(1)
        ->and(gridDays(['month' => '2027-04'])['2027-04-30']['expected'])->toBe(1)
        ->and(gridDays(['month' => '2027-04'])['2027-04-28']['expected'])->toBe(0);
});

it('projects a never-serviced device from its first due date', function () {
    serviceableDevice(['next_maintenance_due_on' => '2026-07-10']);

    expect(gridDays(['month' => '2026-07'])['2026-07-10'])->toMatchArray(['due' => 1, 'expected' => 0])
        ->and(gridDays(['month' => '2026-10'])['2026-10-10']['expected'])->toBe(1);
});

it('keeps the month and day from the address', function () {
    $page = Livewire::withQueryParams(['day' => '2026-09-03'])->test(Index::class);

    expect($page->get('month'))->toBe('2026-09')
        ->and($page->get('day'))->toBe('2026-09-03');
    $page->assertDispatched('modal-show', name: 'schedule-day');
});

it('falls back to this month for a month that is invalid or out of range', function (string $month, string $expected) {
    expect(Livewire::withQueryParams(['month' => $month])->test(Index::class)->get('month'))->toBe($expected)
        ->and(Livewire::test(Index::class)->set('month', $month)->get('month'))->toBe($expected);
})->with([
    'text' => ['soon', '2026-06'],
    'month 13' => ['2026-13', '2026-06'],
    'full date' => ['2026-07-01', '2026-06'],
    'one month too old' => ['2024-05', '2026-06'],
    'oldest allowed' => ['2024-06', '2024-06'],
    'furthest allowed' => ['2027-06', '2027-06'],
    'one month too far' => ['2027-07', '2026-06'],
]);

it('turns an invalid or out-of-range day into today', function (string $day, string $expected) {
    expect(Livewire::withQueryParams(['day' => $day])->test(Index::class)->get('day'))->toBe($expected)
        ->and(Livewire::test(Index::class)->call('openDay', $day)->get('day'))->toBe($expected);
})->with([
    'text' => ['tomorrow', '2026-06-15'],
    'no such date' => ['2026-02-30', '2026-06-15'],
    'too old' => ['2024-05-31', '2026-06-15'],
    'oldest allowed' => ['2024-06-01', '2024-06-01'],
    'furthest allowed' => ['2027-06-30', '2027-06-30'],
    'too far' => ['2027-07-01', '2026-06-15'],
]);

it('stops browsing at the ends of the range', function () {
    $page = Livewire::test(Index::class)->set('month', '2024-06');
    expect($page->get('canGoBack'))->toBeFalse()
        ->and($page->get('canGoForward'))->toBeTrue()
        ->and($page->call('previousMonth')->get('month'))->toBe('2024-06');

    $page->set('month', '2027-06');
    expect($page->get('canGoForward'))->toBeFalse()
        ->and($page->get('canGoBack'))->toBeTrue()
        ->and($page->call('nextMonth')->get('month'))->toBe('2027-06');
});

it('moves between months and closes the chosen day', function () {
    $page = Livewire::test(Index::class)->call('openDay', '2026-06-20')->call('nextMonth');
    expect($page->get('month'))->toBe('2026-07')->and($page->get('day'))->toBe('');

    $page->call('previousMonth')->call('previousMonth');
    expect($page->get('month'))->toBe('2026-05');

    $page->call('goToToday');
    expect($page->get('month'))->toBe('2026-06');

    $page->call('openDay', '2026-06-20')->call('closeDay');
    expect($page->get('day'))->toBe('')
        ->and($page->get('visits'))->toBeEmpty()
        ->and($page->get('dayDevices')->total())->toBe(0);
});

it('asks for the plan form when opened from the dashboard button', function () {
    Livewire::withQueryParams(['plan' => 1])->test(Index::class)->assertDispatched('edit-visit', date: null);
});

it('runs as many queries for a busy month and day as for a quiet one', function () {
    $add = function () {
        $type = scheduleType();
        $device = serviceableDevice(['next_maintenance_due_on' => '2026-06-18', 'maintenance_cycle_started_on' => '2026-03-18'], $type);
        MaintenanceLogs::factory()->for($device, 'device')->create();
        $done = serviceableDevice(['next_maintenance_due_on' => '2026-09-18'], $type);
        MaintenanceLogs::factory()->for($done, 'device')->completed()->create(['performed_at' => '2026-06-15 08:00:00']);
        $due = serviceableDevice(['next_maintenance_due_on' => '2026-06-15'], $type);
        MaintenanceVisits::factory()->withDevices($due, $device)->create(['visit_on' => '2026-06-15', 'location' => 'Records Office']);
    };

    $queries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $page = Livewire::test(Index::class)->call('openDay', '2026-06-15')->instance();
        $page->weeks;
        $page->dayCounts;
        $page->visits->each(fn ($visit) => [
            $visit->assignee->name,
            $visit->status(),
            $visit->visitDevices->each(fn ($row) => [$row->maintenanceLog, $row->device->resolvedEquipmentType(), $row->device->openLog?->performer->name]),
        ]);
        collect($page->dayDevices->items())->each(fn ($device) => [$device->resolvedEquipmentType(), $device->openLog?->performer->name, $device->maintenanceLogs->count()]);

        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $add();
    $few = $queries();

    foreach (range(1, 4) as $i) {
        $add();
    }

    expect($queries())->toBe($few);
});
