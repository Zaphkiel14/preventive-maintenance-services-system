<?php

use App\Livewire\Schedule\Index;
use App\Livewire\Schedule\VisitEdit;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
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

/** @param  array<string, mixed>  $set */
function monthPage(array $set = [])
{
    $page = Livewire::test(Index::class);

    foreach ($set as $property => $value) {
        $page->set($property, $value);
    }

    return $page;
}

function visitOn(string $day, Devices ...$devices): MaintenanceVisits
{
    return MaintenanceVisits::factory()->withDevices(...$devices)->create(['visit_on' => $day, 'location' => $devices[0]->location]);
}

function summaryType(): EquipmentTypes
{
    $type = EquipmentTypes::factory()->create();
    ChecklistTemplates::factory()->withItems()->create(['equipment_type_id' => $type->id, 'is_active' => true]);

    return $type;
}

it('totals the days of the month only, not the padding days of the grid', function () {
    // The grid of June 2026 runs from May 31 to July 4.
    foreach (['2026-05-31', '2026-06-01', '2026-06-30', '2026-07-01'] as $day) {
        serviceableDevice(['next_maintenance_due_on' => $day]);
    }
    foreach (['2026-05-31', '2026-06-10', '2026-07-01'] as $day) {
        MaintenanceLogs::factory()->completed()->create(['performed_at' => "{$day} 10:00:00"]);
    }
    visitOn('2026-07-02', serviceableDevice());
    visitOn('2026-06-20', serviceableDevice());

    $page = monthPage();

    expect($page->get('monthSummary'))->toBe(['overdue' => 1, 'due' => 1, 'planned' => 1, 'done' => 1, 'expected' => 0])
        ->and($page->get('monthVisitsTotal'))->toBe(1)
        ->and($page->get('monthOffices'))->toBe([['office' => 'Records Office', 'value' => 'Records Office', 'overdue' => 1, 'due' => 1]]);
});

it('counts what is due today as due', function () {
    serviceableDevice(['next_maintenance_due_on' => '2026-06-14']);
    serviceableDevice(['next_maintenance_due_on' => '2026-06-15']);

    $page = monthPage();

    expect($page->get('monthSummary'))->toMatchArray(['overdue' => 1, 'due' => 1])
        ->and($page->get('monthOffices')[0])->toMatchArray(['overdue' => 1, 'due' => 1]);
});

it('totals the expected later dates of a future month', function () {
    serviceableDevice(['next_maintenance_due_on' => '2026-07-10']);

    expect(monthPage(['month' => '2026-10'])->get('monthSummary'))->toMatchArray(['due' => 0, 'expected' => 1]);
});

it('narrows everything by office and by equipment type', function (string $filter) {
    $wanted = summaryType();
    $other = summaryType();

    foreach ([['Records Office', $wanted], ['Accounting', $other]] as [$office, $type]) {
        $device = serviceableDevice(['location' => $office, 'next_maintenance_due_on' => '2026-06-20'], $type);
        visitOn('2026-06-18', $device);
        MaintenanceLogs::factory()->for($device, 'device')->completed()->create(['performed_at' => '2026-06-10 10:00:00']);
    }

    expect(monthPage()->get('monthVisitsTotal'))->toBe(2);

    $page = monthPage([$filter => $filter === 'location' ? 'Records Office' : (string) $wanted->id]);

    expect($page->get('monthSummary'))->toMatchArray(['due' => 1, 'planned' => 1, 'done' => 1])
        ->and($page->get('monthVisits')->pluck('location')->all())->toBe(['Records Office'])
        ->and($page->get('monthVisitsTotal'))->toBe(1)
        ->and(array_column($page->get('monthOffices'), 'office'))->toBe(['Records Office']);
})->with(['location', 'equipmentTypeId']);

it('narrows only the planned count and the visits to mine', function () {
    $due = ['next_maintenance_due_on' => '2026-06-20'];
    $mine = visitOn('2026-06-18', serviceableDevice($due));
    $mine->update(['assigned_to' => $this->user->id]);
    visitOn('2026-06-18', serviceableDevice($due));

    $page = monthPage(['mine' => true]);

    expect($page->get('monthSummary'))->toMatchArray(['due' => 2, 'planned' => 1])
        ->and($page->get('monthVisits')->modelKeys())->toBe([$mine->id])
        ->and($page->get('monthVisitsTotal'))->toBe(1)
        ->and($page->get('monthOffices')[0]['due'])->toBe(2);
});

it('lists the planned and missed visits of the month, leaving out done and closed ones', function () {
    $later = visitOn('2026-06-20', serviceableDevice());
    $missed = visitOn('2026-06-02', serviceableDevice());
    $done = visitOn('2026-06-03', $device = serviceableDevice());
    $done->visitDevices()->update([
        'maintenance_log_id' => MaintenanceLogs::factory()->completed()->create(['device_id' => $device->id])->id,
    ]);
    visitOn('2026-06-04', serviceableDevice(['ims_document_status' => 'disposed']));
    visitOn('2026-05-31', serviceableDevice());
    visitOn('2026-07-01', serviceableDevice());
    $sameDay = visitOn('2026-06-20', serviceableDevice());

    $page = monthPage();

    expect($page->get('monthVisits')->modelKeys())->toBe([$missed->id, $later->id, $sameDay->id])
        ->and($page->get('monthVisitsTotal'))->toBe(3);
});

it('lists ten visits at most and totals them all', function () {
    $visits = collect(range(27, 16))->map(fn (int $day) => visitOn("2026-06-{$day}", serviceableDevice()));

    $page = monthPage();

    expect($page->get('monthVisits')->modelKeys())->toBe($visits->reverse()->take(10)->pluck('id')->all())
        ->and($page->get('monthVisitsTotal'))->toBe(12);
});

it('ranks the offices by what is outstanding, then by name', function () {
    $add = function (?string $office, string $day, int $times = 1) {
        foreach (range(1, $times) as $i) {
            serviceableDevice(['location' => $office, 'next_maintenance_due_on' => $day]);
        }
    };
    $add('Cashier', '2026-06-20');
    $add('Billing', '2026-06-01');
    $add('Records Office', '2026-06-01', 2);
    $add('Records Office', '2026-06-20');
    $add(null, '2026-06-20');
    $add('', '2026-06-01');
    // Neither a read-only unit nor one due another month puts an office on the list.
    serviceableDevice(['location' => 'Archive', 'next_maintenance_due_on' => '2026-06-01', 'ims_document_status' => 'disposed']);
    $add('Legal', '2026-07-01');

    expect(monthPage()->get('monthOffices'))->toBe([
        ['office' => 'Records Office', 'value' => 'Records Office', 'overdue' => 2, 'due' => 1],
        ['office' => 'No office recorded', 'value' => '', 'overdue' => 1, 'due' => 1],
        ['office' => 'Billing', 'value' => 'Billing', 'overdue' => 1, 'due' => 0],
        ['office' => 'Cashier', 'value' => 'Cashier', 'overdue' => 0, 'due' => 1],
    ]);
});

it('lists eight offices at most', function () {
    foreach (range('A', 'I') as $office) {
        serviceableDevice(['location' => $office, 'next_maintenance_due_on' => '2026-06-20']);
    }

    expect(array_column(monthPage()->get('monthOffices'), 'office'))->toBe(range('A', 'H'));
});

it('follows the month in view', function () {
    serviceableDevice(['location' => 'Records Office', 'next_maintenance_due_on' => '2026-06-20']);
    visitOn('2026-07-08', serviceableDevice(['location' => 'Accounting', 'next_maintenance_due_on' => '2026-07-09']));

    $page = monthPage();
    expect($page->get('monthSummary'))->toMatchArray(['due' => 1, 'planned' => 0])
        ->and($page->get('monthVisitsTotal'))->toBe(0);

    $page->call('nextMonth');
    expect($page->get('monthSummary'))->toMatchArray(['due' => 1, 'planned' => 1])
        ->and($page->get('monthVisitsTotal'))->toBe(1)
        ->and($page->get('monthVisits'))->toHaveCount(1)
        ->and(array_column($page->get('monthOffices'), 'office'))->toBe(['Accounting']);
});

it('is brought up to date when a visit is saved or removed', function () {
    $device = serviceableDevice();
    $page = monthPage();
    expect($page->get('monthSummary')['planned'])->toBe(0)
        ->and($page->get('monthVisitsTotal'))->toBe(0);

    Livewire::test(VisitEdit::class)->call('open')->set('form.location', 'Records Office')
        ->set('form.device_ids', [$device->id])->call('save')->assertHasNoErrors();
    $visit = MaintenanceVisits::query()->sole();

    $page->dispatch('visit-saved', id: $visit->id);
    expect($page->get('monthSummary')['planned'])->toBe(1)
        ->and($page->get('monthVisits')->modelKeys())->toBe([$visit->id])
        ->and($page->get('monthVisitsTotal'))->toBe(1);

    $page->call('removeVisit', $visit->id);
    expect($page->get('monthSummary')['planned'])->toBe(0)
        ->and($page->get('monthVisits'))->toBeEmpty()
        ->and($page->get('monthVisitsTotal'))->toBe(0);
});

it('runs as many queries for a busy month as for a quiet one', function () {
    $add = function () {
        $device = serviceableDevice(['location' => fake()->unique()->word(), 'next_maintenance_due_on' => '2026-06-20']);
        visitOn('2026-06-18', $device);
    };

    $queries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $page = Livewire::test(Index::class)->instance();
        $page->monthSummary;
        $page->monthVisitsTotal;
        $page->monthOffices;
        $page->monthVisits->each(fn ($visit) => [
            $visit->assignee->name,
            $visit->status(),
            $visit->visitDevices->each(fn ($row) => $row->device->description),
        ]);

        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $add();
    $few = $queries();

    foreach (range(1, 14) as $i) {
        $add();
    }

    expect($queries())->toBe($few);
});
