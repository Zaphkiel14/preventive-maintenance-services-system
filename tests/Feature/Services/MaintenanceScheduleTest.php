<?php

use App\Enums\MaintenanceFrequency;
use App\Enums\MaintenanceKind;
use App\Livewire\Devices\RecordUnregistered;
use App\Livewire\Devices\Show;
use App\Livewire\ImsItemMappings\Edit as MappingEdit;
use App\Models\ChecklistTemplateItems;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\User;
use App\Services\ImsDeviceSync;
use App\Services\MaintenanceSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function typeEvery(MaintenanceFrequency $frequency): EquipmentTypes
{
    return EquipmentTypes::factory()->frequency($frequency)->create();
}

/** A serviceable device part-way through a cycle. */
function deviceInCycle(MaintenanceFrequency $frequency, string $startedOn, string $due): Devices
{
    return Devices::factory()->ofType(typeEvery($frequency))->create([
        'maintenance_cycle_started_on' => $startedOn,
        'next_maintenance_due_on' => $due,
    ]);
}

/** Apply a completion and return the device's stored due date and cycle start. */
function serviceOn(Devices $device, string $date, MaintenanceKind $kind = MaintenanceKind::Scheduled): array
{
    app(MaintenanceSchedule::class)->recordCompletion($device, $kind, CarbonImmutable::parse($date));
    $device->refresh();

    return [$device->next_maintenance_due_on?->toDateString(), $device->maintenance_cycle_started_on?->toDateString()];
}

function dueDate(Devices $device): ?string
{
    return $device->refresh()->next_maintenance_due_on?->toDateString();
}

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-03-10 09:00:00'));
});

describe('never serviced equipment', function () {
    it('is due one interval after it was recorded', function (MaintenanceFrequency $frequency, string $due) {
        $device = Devices::factory()->ofType(typeEvery($frequency))->create();
        $this->travelTo(CarbonImmutable::parse('2026-09-01'));

        $this->artisan('pmss:refresh-due-dates')->assertSuccessful();

        expect(dueDate($device))->toBe($due)
            ->and($device->maintenance_cycle_started_on)->toBeNull();
    })->with([
        'monthly' => [MaintenanceFrequency::Monthly, '2026-04-10'],
        'quarterly' => [MaintenanceFrequency::Quarterly, '2026-06-10'],
        'semi-annual' => [MaintenanceFrequency::SemiAnnual, '2026-09-10'],
        'yearly' => [MaintenanceFrequency::Annual, '2027-03-10'],
    ]);

    it('takes the interval from the active checklist before the type default', function () {
        $type = typeEvery(MaintenanceFrequency::Annual);
        $template = ChecklistTemplates::factory()->create([
            'equipment_type_id' => $type->id, 'is_active' => false, 'frequency' => MaintenanceFrequency::Monthly,
        ]);
        ChecklistTemplateItems::factory()->for($template, 'checklistTemplate')->create();
        $device = Devices::factory()->ofType($type)->create();

        $template->activate();

        expect(dueDate($device))->toBe('2026-04-10');
    });

    it('has no due date without an equipment type', function () {
        $device = Devices::factory()->create(['next_maintenance_due_on' => '2026-05-01']);

        $this->artisan('pmss:refresh-due-dates')->assertSuccessful();

        expect(dueDate($device))->toBeNull();
    });

    it('gets a due date when it is recorded', function () {
        $this->actingAs(User::factory()->create());

        Livewire::test(RecordUnregistered::class)
            ->call('open')
            ->set('form.equipment_type_id', typeEvery(MaintenanceFrequency::SemiAnnual)->id)
            ->set('form.description', 'Old desktop in records room')
            ->call('save')
            ->assertHasNoErrors();

        expect(dueDate(Devices::sole()))->toBe('2026-09-10');
    });

    it('gets a due date after the IMS sync', function () {
        $api = fakeImsApi();
        $type = typeEvery(MaintenanceFrequency::Quarterly);
        $device = Devices::factory()->ofType($type)->create(['ims_property_line_id' => 501]);

        app(ImsDeviceSync::class)->run(full: true);

        expect(dueDate($device))->toBe('2026-06-10');
    });

    it('recalculates the due date when the device type is overridden or cleared', function () {
        $this->actingAs(User::factory()->admin()->create());
        $device = Devices::factory()->mapped(typeEvery(MaintenanceFrequency::Annual))->create();
        $override = typeEvery(MaintenanceFrequency::Monthly);
        $this->artisan('pmss:refresh-due-dates');

        Livewire::test(Show::class, ['device' => $device])->set('overrideTypeId', $override->id)->call('saveTypeOverride');
        expect(dueDate($device))->toBe('2026-04-10');

        Livewire::test(Show::class, ['device' => $device])->call('clearTypeOverride');
        expect(dueDate($device))->toBe('2027-03-10');
    });

    it('gets a due date when its IMS item is mapped to a type', function () {
        config(['services.ims.url' => 'https://ims.test', 'services.ims.token' => 'pmss-token']);
        Http::fake(['https://ims.test/api/v1/ict-items*' => Http::response(['data' => [
            ['id' => 13, 'item_code' => 'ICT-013', 'name' => 'Laser Printer'],
        ], 'next_page_url' => null])]);
        $this->actingAs(User::factory()->admin()->create());
        $device = Devices::factory()->create(['ims_inventory_item_id' => 13]);

        Livewire::test(MappingEdit::class)
            ->call('open', 13)
            ->set('form.equipment_type_id', typeEvery(MaintenanceFrequency::Quarterly)->id)
            ->call('save')
            ->assertHasNoErrors();

        expect(dueDate($device))->toBe('2026-06-10');
    });

    it('leaves the dates of serviced equipment alone', function () {
        $device = deviceInCycle(MaintenanceFrequency::Annual, '2025-06-15', '2026-06-15');

        $this->artisan('pmss:refresh-due-dates')->assertSuccessful();

        expect(dueDate($device))->toBe('2026-06-15');
    });

    it('refreshes due dates every night', function () {
        expect(scheduledEvent('pmss:refresh-due-dates')->expression)->toBe('0 2 * * *');
    });
});

describe('fixed cycle', function () {
    it('starts with the first completed scheduled maintenance', function () {
        $device = Devices::factory()->ofType(typeEvery(MaintenanceFrequency::Quarterly))
            ->create(['next_maintenance_due_on' => '2026-06-10']);

        expect(serviceOn($device, '2027-04-10'))->toBe(['2027-07-10', '2027-04-10']);
    });

    it('keeps later due dates on the original dates', function (MaintenanceFrequency $frequency, string $start, string $due, string $servicedOn, string $next) {
        $device = deviceInCycle($frequency, $start, $due);

        expect(serviceOn($device, $servicedOn))->toBe([$next, $start]);
    })->with([
        'early' => [MaintenanceFrequency::Annual, '2026-06-15', '2027-06-15', '2027-01-10', '2028-06-15'],
        'on the due date' => [MaintenanceFrequency::Annual, '2026-06-15', '2027-06-15', '2027-06-15', '2028-06-15'],
        'late' => [MaintenanceFrequency::Annual, '2026-06-15', '2027-06-15', '2027-08-20', '2028-06-15'],
        'several missed quarters' => [MaintenanceFrequency::Quarterly, '2026-12-01', '2027-03-01', '2027-07-05', '2027-09-01'],
    ]);

    it('does not drift when the cycle starts at a month end', function () {
        $device = Devices::factory()->ofType(typeEvery(MaintenanceFrequency::Monthly))->create();

        expect(serviceOn($device, '2027-01-31'))->toBe(['2027-02-28', '2027-01-31'])
            ->and(serviceOn($device, '2027-02-28'))->toBe(['2027-03-31', '2027-01-31']);
    });

    it('does not move for a follow-up', function () {
        $device = deviceInCycle(MaintenanceFrequency::Annual, '2026-06-15', '2027-06-15');

        expect(serviceOn($device, '2027-08-20', MaintenanceKind::FollowUp))->toBe(['2027-06-15', '2026-06-15']);
    });

    it('does not move for a record dated before the current period', function () {
        $device = deviceInCycle(MaintenanceFrequency::Annual, '2025-06-15', '2028-06-15');

        expect(serviceOn($device, '2026-08-01'))->toBe(['2028-06-15', '2025-06-15']);
    });
});

describe('which kind may be started', function () {
    it('offers only scheduled for equipment never serviced', function () {
        $device = Devices::factory()->ofType(typeEvery(MaintenanceFrequency::Annual))->create();

        expect(app(MaintenanceSchedule::class)->allowedKinds($device))->toBe([MaintenanceKind::Scheduled]);
    });

    it('offers only a follow-up once the period is covered, and both when the next one begins', function (string $today, array $kinds, MaintenanceKind $default) {
        // Serviced early on 2027-01-10, so the due date moved on to 2028-06-15.
        $device = deviceInCycle(MaintenanceFrequency::Annual, '2026-06-15', '2028-06-15');
        MaintenanceLogs::factory()->for($device, 'device')->completed()->create(['performed_at' => '2027-01-10 10:00:00']);
        $this->travelTo(CarbonImmutable::parse($today));
        $schedule = app(MaintenanceSchedule::class);

        expect($schedule->allowedKinds($device))->toBe($kinds)
            ->and($schedule->defaultKind($device))->toBe($default);
    })->with([
        'day before the period' => ['2027-06-14', [MaintenanceKind::FollowUp], MaintenanceKind::FollowUp],
        'first day of the period' => ['2027-06-15', [MaintenanceKind::Scheduled, MaintenanceKind::FollowUp], MaintenanceKind::Scheduled],
    ]);
});

describe('default kind when both are allowed', function () {
    it('is a follow-up only just after a scheduled maintenance, while nothing is overdue', function (MaintenanceFrequency $frequency, string $servicedOn, string $due, string $today, MaintenanceKind $default) {
        $device = deviceInCycle($frequency, '2026-06-15', $due);
        MaintenanceLogs::factory()->for($device, 'device')->completed()->create(['performed_at' => "{$servicedOn} 10:00:00"]);
        $this->travelTo(CarbonImmutable::parse($today));
        $schedule = app(MaintenanceSchedule::class);

        expect($schedule->allowedKinds($device))->toBe([MaintenanceKind::Scheduled, MaintenanceKind::FollowUp])
            ->and($schedule->defaultKind($device))->toBe($default);
    })->with([
        'yearly, months later' => [MaintenanceFrequency::Annual, '2026-06-15', '2027-06-15', '2027-01-10', MaintenanceKind::Scheduled],
        'yearly, shortly before due' => [MaintenanceFrequency::Annual, '2026-06-15', '2027-06-15', '2027-06-01', MaintenanceKind::Scheduled],
        'yearly, overdue' => [MaintenanceFrequency::Annual, '2026-06-15', '2027-06-15', '2027-06-20', MaintenanceKind::Scheduled],
        'quarterly, two days after a late one' => [MaintenanceFrequency::Quarterly, '2027-04-10', '2027-06-01', '2027-04-12', MaintenanceKind::FollowUp],
        'quarterly, 45 days after' => [MaintenanceFrequency::Quarterly, '2027-04-10', '2027-06-01', '2027-05-25', MaintenanceKind::Scheduled],
        'monthly, four days after' => [MaintenanceFrequency::Monthly, '2027-06-01', '2027-07-01', '2027-06-05', MaintenanceKind::FollowUp],
        'monthly, past half the interval' => [MaintenanceFrequency::Monthly, '2027-06-01', '2027-07-01', '2027-06-28', MaintenanceKind::Scheduled],
    ]);
});

describe('due scope', function () {
    it('leaves out read-only equipment', function () {
        $due = Devices::factory()->due()->create();
        $paper = Devices::factory()->unregistered()->due()->create();
        Devices::factory()->disposed()->due()->create();
        Devices::factory()->returned()->due()->create();

        expect(Devices::query()->due()->pluck('id')->sort()->values()->all())->toBe([$due->id, $paper->id]);
    });
});

describe('expected later dates', function () {
    function expectedBetween(string $from, string $to): array
    {
        $dates = app(MaintenanceSchedule::class)->expectedDates(Devices::query(), CarbonImmutable::parse($from), CarbonImmutable::parse($to));
        ksort($dates);

        return $dates;
    }

    it('counts the cycles after the current due date, from the anchor', function () {
        deviceInCycle(MaintenanceFrequency::Quarterly, '2026-01-31', '2026-04-30');
        deviceInCycle(MaintenanceFrequency::Quarterly, '2026-01-31', '2026-04-30');

        expect(expectedBetween('2026-03-01', '2027-01-31'))->toBe(['2026-07-31' => 2, '2026-10-31' => 2, '2027-01-31' => 2]);
    });

    it('starts after today for equipment that is overdue', function () {
        deviceInCycle(MaintenanceFrequency::Monthly, '2025-11-05', '2025-12-05');

        expect(expectedBetween('2026-01-01', '2026-05-31'))->toBe(['2026-04-05' => 1, '2026-05-05' => 1]);
    });

    it('has nothing for a range that ends today or earlier', function () {
        deviceInCycle(MaintenanceFrequency::Monthly, '2025-01-05', '2026-02-05');

        expect(expectedBetween('2026-01-01', '2026-03-10'))->toBe([]);
    });

    it('takes each device\'s own interval, and that of a mapped type', function () {
        deviceInCycle(MaintenanceFrequency::SemiAnnual, '2026-01-15', '2026-07-15');
        Devices::factory()->mapped(typeEvery(MaintenanceFrequency::Monthly))->create(['next_maintenance_due_on' => '2026-12-01']);

        expect(expectedBetween('2027-01-01', '2027-02-28'))->toBe(['2027-01-01' => 1, '2027-01-15' => 1, '2027-02-01' => 1]);
    });
});
