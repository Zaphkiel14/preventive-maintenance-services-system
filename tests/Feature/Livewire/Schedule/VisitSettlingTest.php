<?php

use App\Enums\MaintenanceFrequency;
use App\Enums\MaintenanceKind;
use App\Enums\MaintenanceVisitStatus;
use App\Livewire\MaintenanceLogs\Edit;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\MaintenanceVisits;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
    $this->actingAs($this->user = User::factory()->create());
});

/** A device part-way through a quarterly cycle and due on the 20th. */
function dueSoonDevice(): Devices
{
    return serviceableDevice(['maintenance_cycle_started_on' => '2026-03-20', 'next_maintenance_due_on' => '2026-06-20']);
}

function plannedVisitFor(Devices $device): MaintenanceVisits
{
    return MaintenanceVisits::factory()->withDevices($device)->create(['location' => 'Records Office', 'visit_on' => '2026-06-18']);
}

function settledBy(MaintenanceVisits $visit): ?int
{
    return $visit->visitDevices()->sole()->maintenance_log_id;
}

it('settles the visit when a scheduled maintenance is completed, whoever does the work', function () {
    $device = dueSoonDevice();
    $visit = plannedVisitFor($device);

    $log = completeDraft(startDraft($this->user, $device));

    expect($visit->assigned_to)->not->toBe($this->user->id)
        ->and($log->kind)->toBe(MaintenanceKind::Scheduled)
        ->and(settledBy($visit))->toBe($log->id)
        ->and($visit->status())->toBe(MaintenanceVisitStatus::Done);
});

it('settles only the completed device', function () {
    [$done, $waiting] = [dueSoonDevice(), dueSoonDevice()];
    $visit = MaintenanceVisits::factory()->withDevices($done, $waiting)->create(['location' => 'Records Office']);

    $log = completeDraft(startDraft($this->user, $done));

    expect($visit->visitDevices()->pluck('maintenance_log_id', 'device_id')->all())->toBe([$done->id => $log->id, $waiting->id => null]);
});

it('settles the visit for equipment serviced for the first time', function () {
    $device = serviceableDevice(['next_maintenance_due_on' => '2026-07-01']);
    $visit = plannedVisitFor($device);

    $log = completeDraft(startDraft($this->user, $device));

    expect(settledBy($visit))->toBe($log->id);
});

// Its first due date is one interval after it was recorded, which is also what servicing it that day gives.
it('settles the visit for equipment serviced the day it was recorded', function () {
    $device = serviceableDevice(['next_maintenance_due_on' => '2026-09-15']);
    $visit = plannedVisitFor($device);

    $log = completeDraft(startDraft($this->user, $device));

    expect(settledBy($visit))->toBe($log->id);
});

it('leaves the visit waiting after a follow-up', function () {
    $device = dueSoonDevice();
    $visit = plannedVisitFor($device);
    MaintenanceLogs::factory()->for($device, 'device')->completed()->create(['performed_at' => '2026-03-20 10:00:00']);
    $log = startDraft($this->user, $device);
    $log->update(['kind' => MaintenanceKind::FollowUp]);

    completeDraft($log);

    expect(settledBy($visit))->toBeNull()
        ->and($device->refresh()->next_maintenance_due_on->toDateString())->toBe('2026-06-20');
});

it('leaves the visit waiting while the work is pending', function () {
    $device = dueSoonDevice();
    $visit = plannedVisitFor($device);
    $log = startDraft($this->user, $device);

    Livewire::test(Edit::class, ['log' => $log])->set('form.pending_reason', 'Waiting for parts.')->call('markPending')->assertHasNoErrors();

    expect(settledBy($visit))->toBeNull();
});

it('leaves the visit waiting after an old paper record entered late', function () {
    $device = dueSoonDevice();
    $visit = plannedVisitFor($device);

    completeDraft(startDraft($this->user, $device), [
        'form.started_at' => '2026-01-10T09:00',
        'form.performed_at' => '2026-01-10T10:00',
    ]);

    expect(settledBy($visit))->toBeNull()
        ->and($device->refresh()->next_maintenance_due_on->toDateString())->toBe('2026-06-20');
});

/** Never serviced, on a yearly checklist. */
function annualUnservicedDevice(): Devices
{
    $type = EquipmentTypes::factory()->create();
    ChecklistTemplates::factory()->withItems()->create(['equipment_type_id' => $type->id, 'is_active' => true, 'frequency' => MaintenanceFrequency::Annual]);

    return serviceableDevice(['next_maintenance_due_on' => '2027-06-15'], $type);
}

/** Complete the device's maintenance as of an earlier day, as when a paper record is typed in. */
function completeBackdated(User $user, Devices $device, string $day): MaintenanceLogs
{
    return completeDraft(startDraft($user, $device), [
        'form.started_at' => "{$day}T09:00",
        'form.performed_at' => "{$day}T10:00",
    ]);
}

it('leaves the visit waiting when a first record is so old that the next date has passed', function () {
    $device = annualUnservicedDevice();
    $visit = plannedVisitFor($device);

    completeBackdated($this->user, $device, '2024-06-10');

    expect($device->refresh()->next_maintenance_due_on->toDateString())->toBe('2025-06-10')
        ->and(settledBy($visit))->toBeNull();
});

it('settles the visit when a backdated first record still leaves the next date ahead', function () {
    $device = annualUnservicedDevice();
    $visit = plannedVisitFor($device);

    $log = completeBackdated($this->user, $device, '2026-04-15');

    expect($device->refresh()->next_maintenance_due_on->toDateString())->toBe('2027-04-15')
        ->and(settledBy($visit))->toBe($log->id);
});

it('leaves the visit waiting when a backdated completion only catches up part of a long overdue cycle', function () {
    $device = serviceableDevice(['maintenance_cycle_started_on' => '2024-01-20', 'next_maintenance_due_on' => '2025-01-20']);
    $visit = plannedVisitFor($device);

    completeBackdated($this->user, $device, '2025-03-01');

    expect($device->refresh()->next_maintenance_due_on->toDateString())->toBe('2025-04-20')
        ->and(settledBy($visit))->toBeNull();
});
