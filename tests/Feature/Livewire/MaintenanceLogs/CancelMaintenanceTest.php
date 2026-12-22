<?php

use App\Enums\MaintenanceKind;
use App\Enums\MaintenanceLogStatus;
use App\Livewire\Maintenance\Index;
use App\Livewire\MaintenanceLogs\Create;
use App\Livewire\MaintenanceLogs\Edit;
use App\Livewire\MaintenanceLogs\Show;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\User;
use App\Services\MaintenanceSchedule;
use Livewire\Livewire;

/** A serviceable device with an active checklist, part-way through a cycle. */
function cancellableDevice(array $attributes = []): Devices
{
    $type = EquipmentTypes::factory()->create();
    ChecklistTemplates::factory()->withItems()->create(['equipment_type_id' => $type->id, 'is_active' => true]);

    return Devices::factory()->mapped($type)->create($attributes);
}

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
    $this->admin = User::factory()->admin()->create();
});

it('lets an administrator cancel pending work, keeping what was recorded and the schedule', function () {
    $technician = User::factory()->create();
    $device = cancellableDevice(['maintenance_cycle_started_on' => '2025-07-01', 'next_maintenance_due_on' => '2026-07-01']);
    $log = startDraft($technician, $device);
    $item = $log->items()->first();
    Livewire::test(Edit::class, ['log' => $log])
        ->set("form.answers.{$item->id}.response", passingAnswers($log)[$item->id]['response'])
        ->set('form.pending_reason', 'Waiting for replacement parts.')
        ->call('markPending')
        ->assertHasNoErrors();
    $this->travelTo('2026-06-20 14:30:00');
    $this->actingAs($this->admin);

    $page = Livewire::test(Show::class, ['log' => $log]);
    expect($page->get('canCancel'))->toBeTrue();
    $page->set('form.cancelled_reason', '  The unit was returned.  ')->call('cancel')->assertHasNoErrors();

    $log->refresh();
    expect($log->status)->toBe(MaintenanceLogStatus::Cancelled)
        ->and($log->cancelled_reason)->toBe('The unit was returned.')
        ->and($log->cancelled_at->toDateTimeString())->toBe('2026-06-20 14:30:00')
        ->and($log->cancelled_by)->toBe($this->admin->id)
        ->and($log->performed_by)->toBe($technician->id)
        ->and($log->pending_reason)->toBe('Waiting for replacement parts.')
        ->and($item->fresh()->response)->not->toBeNull()
        ->and($device->fresh()->next_maintenance_due_on->toDateString())->toBe('2026-07-01')
        ->and($device->fresh()->maintenance_cycle_started_on->toDateString())->toBe('2025-07-01')
        ->and($device->fresh()->latestCompletedLog)->toBeNull();
});

it('needs a reason of at most 1000 characters', function (string $reason) {
    $log = MaintenanceLogs::factory()->pending()->create();
    $this->actingAs($this->admin);

    Livewire::test(Show::class, ['log' => $log])
        ->set('form.cancelled_reason', $reason)
        ->call('cancel')
        ->assertHasErrors(['form.cancelled_reason']);

    expect($log->fresh()->status)->toBe(MaintenanceLogStatus::Pending);
})->with(['empty' => '', 'blank' => '   ', 'too long' => str_repeat('a', 1001)]);

it('refuses anyone who is not an administrator, the performer included', function (bool $isPerformer) {
    $user = User::factory()->create();
    $log = MaintenanceLogs::factory()->pending()->create($isPerformer ? ['performed_by' => $user->id] : []);
    $this->actingAs($user);

    $page = Livewire::test(Show::class, ['log' => $log]);
    expect($page->get('canCancel'))->toBeFalse();
    $page->set('form.cancelled_reason', 'No longer needed.')->call('cancel')->assertForbidden();

    expect($log->fresh()->status)->toBe(MaintenanceLogStatus::Pending);
})->with(['performer' => true, 'someone else' => false]);

it('cancels only pending work', function (string $state) {
    $factory = MaintenanceLogs::factory();
    $log = match ($state) {
        'in progress' => $factory->create(),
        'completed' => $factory->completed()->create(),
        'cancelled' => $factory->cancelled('First reason.')->create(),
    };
    $before = $log->only(['status', 'cancelled_reason', 'cancelled_by']);
    $this->actingAs($this->admin);

    $page = Livewire::test(Show::class, ['log' => $log]);
    expect($page->get('canCancel'))->toBeFalse();
    $page->set('form.cancelled_reason', 'Second reason.')->call('cancel')->assertForbidden();

    expect($log->fresh()->only(['status', 'cancelled_reason', 'cancelled_by']))->toBe($before);
})->with(['in progress', 'completed', 'cancelled']);

it('cancels work on a unit IMS marks read-only, which then leaves the work list', function () {
    $device = cancellableDevice(['description' => 'returned unit']);
    $log = MaintenanceLogs::factory()->for($device, 'device')->pending()->create();
    $device->update(['ims_document_status' => 'returned']);
    $this->actingAs($this->admin);
    expect(Livewire::test(Index::class)->get('devices')->total())->toBe(1);

    Livewire::test(Show::class, ['log' => $log])
        ->set('form.cancelled_reason', 'The unit was returned.')
        ->call('cancel')
        ->assertHasNoErrors();

    expect($log->fresh()->status)->toBe(MaintenanceLogStatus::Cancelled)
        ->and(Livewire::test(Index::class)->get('devices')->total())->toBe(0);
});

it('lets maintenance start again, without counting the cancelled log as serviced or as a follow-up target', function () {
    $device = cancellableDevice();
    $cancelled = MaintenanceLogs::factory()->for($device, 'device')->cancelled()->create();
    $technician = User::factory()->create();
    $this->actingAs($technician);

    expect(app(MaintenanceSchedule::class)->allowedKinds($device->fresh()))->toBe([MaintenanceKind::Scheduled]);

    Livewire::withQueryParams(['followUp' => $cancelled->id])->test(Create::class, ['device' => $device])
        ->assertSet('followUpOfId', null)
        ->assertSet('kind', 'scheduled')
        ->call('start')
        ->assertHasNoErrors();

    expect(MaintenanceLogs::query()->draft()->sole()->follow_up_of_id)->toBeNull();
});

it('sends the performer of a cancelled log to the read-only page', function () {
    $technician = User::factory()->create();
    $log = MaintenanceLogs::factory()->cancelled()->create(['performed_by' => $technician->id]);
    $this->actingAs($technician);

    Livewire::test(Edit::class, ['log' => $log])->assertRedirect(route('maintenance-logs.show', $log));
});
