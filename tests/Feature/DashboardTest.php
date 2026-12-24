<?php

use App\Enums\RegistrationStatus;
use App\Livewire\Dashboard;
use App\Livewire\Maintenance\Index as MaintenanceIndex;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\MaintenanceVisits;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/** One device per tile, plus read-only units that must not count. */
function dashboardDevices(): void
{
    $serviced = ['maintenance_cycle_started_on' => '2025-01-01'];

    serviceableDevice(['next_maintenance_due_on' => '2026-06-14', ...$serviced]);
    serviceableDevice(['next_maintenance_due_on' => '2026-06-15', ...$serviced]);
    serviceableDevice(['next_maintenance_due_on' => '2026-07-15', ...$serviced]);
    serviceableDevice(['next_maintenance_due_on' => '2026-07-16', ...$serviced]);
    $draft = serviceableDevice(['next_maintenance_due_on' => '2026-10-01', ...$serviced]);
    MaintenanceLogs::factory()->for($draft, 'device')->create();
    $pending = serviceableDevice(['next_maintenance_due_on' => '2026-11-01', ...$serviced]);
    MaintenanceLogs::factory()->for($pending, 'device')->pending()->create();

    serviceableDevice(['next_maintenance_due_on' => '2026-01-01', 'ims_document_status' => 'disposed', ...$serviced]);
    $held = serviceableDevice(['next_maintenance_due_on' => '2026-01-01', 'ims_document_status' => 'returned', ...$serviced]);
    MaintenanceLogs::factory()->for($held, 'device')->pending()->create();
}

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

describe('signed in', function () {
    beforeEach(function () {
        $this->travelTo('2026-06-15 09:00:00');
        $this->actingAs($this->user = User::factory()->create());
    });

    it('counts each tile as the matching maintenance tab does, without read-only units', function () {
        dashboardDevices();

        $tiles = collect(Livewire::test(Dashboard::class)->get('tiles'));
        $counts = Livewire::test(MaintenanceIndex::class)->get('counts');

        expect($tiles->pluck('value')->all())->toBe([1, 2, 1, 2])
            ->and($tiles->pluck('value')->all())->toBe([$counts['overdue'], $counts['due_soon'], $counts['in_progress'], $counts['pending']])
            ->and($tiles->pluck('href')->all())->toBe(array_map(
                fn (string $status) => route('maintenance.index', ['status' => $status]),
                ['overdue', 'due_soon', 'in_progress', 'pending'],
            ));
    });

    it('opens without any equipment, inventing no rate', function () {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(Dashboard::class)->assertOk()->assertDontSee('NaN');
    });

    it('splits the serviceable equipment with a due date by how close it is', function () {
        dashboardDevices();

        expect(collect(Livewire::test(Dashboard::class)->get('scheduleStatus'))->pluck('value')->all())->toBe([1, 2, 3]);
    });

    it('lists the most overdue first and no more than six', function () {
        foreach (range(1, 8) as $day) {
            serviceableDevice(['description' => "late {$day}", 'next_maintenance_due_on' => "2026-05-0{$day}"]);
        }
        serviceableDevice(['description' => 'gone', 'next_maintenance_due_on' => '2026-01-01', 'ims_document_status' => 'disposed']);

        expect(Livewire::test(Dashboard::class)->get('needsAttention')->pluck('description')->all())
            ->toBe(['late 1', 'late 2', 'late 3', 'late 4', 'late 5', 'late 6']);
    });

    it('shows only my own unfinished maintenance', function () {
        $mine = MaintenanceLogs::factory()->create(['performed_by' => $this->user->id]);
        $waiting = MaintenanceLogs::factory()->pending()->create(['performed_by' => $this->user->id]);
        MaintenanceLogs::factory()->completed()->create(['performed_by' => $this->user->id]);
        MaintenanceLogs::factory()->create();

        expect(Livewire::test(Dashboard::class)->get('myLogs')->modelKeys())->toBe([$waiting->id, $mine->id]);
    });

    it('shows only my visits that are for today or missed', function () {
        $device = fn () => serviceableDevice();
        $mine = fn () => MaintenanceVisits::factory()->state(['assigned_to' => $this->user->id, 'location' => 'Records Office']);

        $today = $mine()->withDevices($device())->create(['visit_on' => '2026-06-15']);
        $missed = $mine()->past()->withDevices($device())->create();
        $mine()->withDevices($device())->create(['visit_on' => '2026-06-16']);
        $finished = $mine()->past()->create();
        $finished->visitDevices()->create([
            'device_id' => ($done = $device())->id,
            'maintenance_log_id' => MaintenanceLogs::factory()->completed()->create(['device_id' => $done->id])->id,
        ]);
        MaintenanceVisits::factory()->withDevices($device())->create(['visit_on' => '2026-06-15', 'location' => 'Records Office']);

        expect(Livewire::test(Dashboard::class)->get('myVisits')->modelKeys())->toBe([$missed->id, $today->id]);
    });

    it('counts what is due and planned on each of the next seven days', function () {
        serviceableDevice(['next_maintenance_due_on' => '2026-06-15']);
        serviceableDevice(['next_maintenance_due_on' => '2026-06-21']);
        serviceableDevice(['next_maintenance_due_on' => '2026-06-22']);
        MaintenanceVisits::factory()->withDevices(serviceableDevice())->create(['visit_on' => '2026-06-16', 'location' => 'Records Office']);

        $days = Livewire::test(Dashboard::class)->get('nextSevenDays');

        expect($days)->toHaveCount(7)
            ->and(array_column($days, 'date'))->sequence(...array_map(fn (int $day) => fn ($date) => $date->toBe("2026-06-{$day}"), range(15, 21)))
            ->and(array_column($days, 'due'))->toBe([1, 0, 0, 0, 0, 0, 1])
            ->and(array_column($days, 'planned'))->toBe([0, 1, 0, 0, 0, 0, 0])
            ->and($days[1]['href'])->toBe(route('schedule.index', ['day' => '2026-06-16']));
    });

    it('totals completed maintenance for twelve months, with zeros for the empty ones', function () {
        $log = fn (string $at, array $attributes = []) => MaintenanceLogs::factory()->completed()->create(['performed_at' => $at, ...$attributes]);
        $log('2025-06-30 23:00:00'); // one month too old
        $log('2025-07-01 00:00:00');
        $log('2026-06-01 08:00:00');
        // Finished work stays history after the unit is returned.
        $log('2026-06-01 09:00:00', ['device_id' => Devices::factory()->returned()]);
        MaintenanceLogs::factory()->pending()->create();

        $months = Livewire::test(Dashboard::class)->get('completedPerMonth');

        expect($months)->toHaveCount(12)
            ->and($months[0])->toBe(['month' => '2025-07-01', 'completed' => 1])
            ->and($months[11])->toBe(['month' => '2026-06-01', 'completed' => 2])
            ->and(array_sum(array_column($months, 'completed')))->toBe(3);
    });

    it('ranks the offices by overdue equipment, keeping devices without an office', function () {
        $overdue = ['next_maintenance_due_on' => '2026-06-01'];
        serviceableDevice(['location' => 'Accounting', ...$overdue]);
        serviceableDevice(['location' => 'Records Office', ...$overdue]);
        serviceableDevice(['location' => 'Records Office', ...$overdue]);
        serviceableDevice(['location' => null, ...$overdue]);
        serviceableDevice(['location' => '', ...$overdue]);
        serviceableDevice(['location' => '', ...$overdue]);

        $offices = Livewire::test(Dashboard::class)->get('overdueByOffice');

        expect(array_column($offices, 'count', 'office'))->toBe(['No office recorded' => 3, 'Records Office' => 2, 'Accounting' => 1])
            ->and($offices[1]['href'])->toBe(route('maintenance.index', ['status' => 'overdue', 'location' => 'Records Office']));
    });

    it('lists setup gaps to administrators only', function () {
        Devices::factory()->create();
        Devices::factory()->disposed()->create();
        EquipmentTypes::factory()->create();
        EquipmentTypes::factory()->inactive()->create();
        Devices::factory()->unregistered()->create(['registration_status' => RegistrationStatus::Rejected]);

        expect(Livewire::test(Dashboard::class)->get('setupIssues'))->toBe([]);

        $this->actingAs(User::factory()->admin()->create());

        // The rejected unit has no type either.
        expect(array_column(Livewire::test(Dashboard::class)->get('setupIssues'), 'count'))->toBe([2, 1, 1]);
    });

    it('hides a setup gap that is closed', function () {
        $this->actingAs(User::factory()->admin()->create());
        serviceableDevice();

        expect(Livewire::test(Dashboard::class)->get('setupIssues'))->toBe([]);
    });

    it('runs as many queries for a lot of equipment as for a little', function () {
        $this->actingAs($this->user = User::factory()->admin()->create());

        $add = function () {
            $due = ['maintenance_cycle_started_on' => '2025-01-01', 'next_maintenance_due_on' => '2026-06-01'];
            $overdue = serviceableDevice($due);
            MaintenanceLogs::factory()->for($overdue, 'device')->create(['performed_by' => $this->user->id]);
            serviceableDevice(['next_maintenance_due_on' => '2026-06-17', 'location' => fake()->unique()->word()]);
            MaintenanceVisits::factory()->withDevices(serviceableDevice(), serviceableDevice())
                ->create(['assigned_to' => $this->user->id, 'visit_on' => '2026-06-15', 'location' => 'Records Office']);
        };

        $queries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();

            $page = Livewire::test(Dashboard::class)->instance();
            foreach (['tiles', 'nextSevenDays', 'scheduleStatus', 'completedPerMonth', 'overdueByOffice', 'setupIssues'] as $property) {
                $page->{$property};
            }
            $page->myLogs->each(fn ($log) => $log->device->description);
            $page->myVisits->each(fn ($visit) => $visit->visitDevices->each(fn ($row) => $row->device->description));
            $page->needsAttention->each(fn ($device) => [$device->resolvedEquipmentType(), $device->openLog?->performer->name]);

            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $add();
        $few = $queries();

        foreach (range(1, 6) as $i) {
            $add();
        }

        expect($queries())->toBe($few);
    });
});
