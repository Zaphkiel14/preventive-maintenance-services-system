<?php

use App\Enums\DeviceCondition;
use App\Enums\MaintenanceFrequency;
use App\Enums\MaintenanceKind;
use App\Enums\MaintenanceLogStatus;
use App\Livewire\Devices\Show as DeviceShow;
use App\Livewire\MaintenanceLogs\Create;
use App\Livewire\MaintenanceLogs\Edit;
use App\Livewire\MaintenanceLogs\Show;
use App\Models\ChecklistTemplateItems;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Livewire\Livewire;

/** A device never serviced, whose type has an active yearly checklist with one required item. */
function yearlyDevice(array $attributes = []): Devices
{
    $type = EquipmentTypes::factory()->create();
    $template = ChecklistTemplates::factory()->create(['equipment_type_id' => $type->id, 'is_active' => true, 'frequency' => MaintenanceFrequency::Annual]);
    ChecklistTemplateItems::factory()->for($template, 'checklistTemplate')->create(['is_required' => true]);

    return Devices::factory()->mapped($type)->create($attributes);
}

/** Start a maintenance today and complete it. */
function service(User $user, Devices $device): MaintenanceLogs
{
    return completeDraft(startDraft($user, $device));
}

/** Part-way through a yearly cycle: last serviced on 2026-05-20, next due 2027-06-15. */
function cycledDevice(): Devices
{
    $device = yearlyDevice(['maintenance_cycle_started_on' => '2025-06-15', 'next_maintenance_due_on' => '2027-06-15']);
    MaintenanceLogs::factory()->for($device, 'device')->completed()->create(['performed_at' => '2026-05-20 10:00:00']);

    return $device;
}

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
    $this->user = User::factory()->create(['name' => 'Tess Technician']);
});

describe('completing', function () {
    it('starts the cycle with the first maintenance', function () {
        $device = yearlyDevice();

        $log = service($this->user, $device);

        expect($log->kind)->toBe(MaintenanceKind::Scheduled)
            ->and($log->next_due_on->toDateString())->toBe('2027-06-15')
            ->and($device->fresh()->next_maintenance_due_on->toDateString())->toBe('2027-06-15')
            ->and($device->fresh()->maintenance_cycle_started_on->toDateString())->toBe('2026-06-15');
    });

    it('keeps to the cycle after an early maintenance, and a second one is only a follow-up', function () {
        $device = cycledDevice();
        $this->travelTo('2027-01-10 09:00:00');
        $early = service($this->user, $device);
        $this->travelTo('2027-02-01 09:00:00');

        $extra = service($this->user, $device);

        expect($early->kind)->toBe(MaintenanceKind::Scheduled)
            ->and($early->scheduled_on->toDateString())->toBe('2027-06-15')
            ->and($early->next_due_on->toDateString())->toBe('2028-06-15')
            ->and($extra->kind)->toBe(MaintenanceKind::FollowUp)
            ->and($extra->follow_up_of_id)->toBe($early->id)
            ->and($extra->scheduled_on)->toBeNull()
            ->and($device->fresh()->next_maintenance_due_on->toDateString())->toBe('2028-06-15')
            ->and($device->fresh()->maintenance_cycle_started_on->toDateString())->toBe('2025-06-15');
    });

    it('defaults a second maintenance in the period of a late one to a follow-up', function () {
        $device = cycledDevice();
        $this->travelTo('2027-08-20 09:00:00');
        service($this->user, $device);
        $this->travelTo('2027-09-01 09:00:00');

        $extra = service($this->user, $device);

        expect($extra->kind)->toBe(MaintenanceKind::FollowUp)
            ->and($device->fresh()->next_maintenance_due_on->toDateString())->toBe('2028-06-15');
    });

    it('refuses equipment that still needs repair', function () {
        $log = startDraft($this->user, yearlyDevice());

        Livewire::test(Edit::class, ['log' => $log])
            ->set('form.answers', passingAnswers($log))
            ->set('form.condition_after', DeviceCondition::NeedsRepair->value)
            ->call('complete')
            ->assertHasErrors(['form.condition_after']);

        expect($log->fresh()->status)->toBe(MaintenanceLogStatus::Draft)
            ->and($log->device->fresh()->maintenance_cycle_started_on)->toBeNull();
    });
});

describe('kind of maintenance', function () {
    it('refuses a kind the schedule does not allow', function (string $kind, Closure $arrange) {
        $device = yearlyDevice();
        $arrange($this->user, $device);
        $count = MaintenanceLogs::count();
        $this->actingAs($this->user);

        Livewire::test(Create::class, ['device' => $device])
            ->set('kind', $kind)
            ->call('start')
            ->assertHasErrors(['form.kind']);

        expect(MaintenanceLogs::count())->toBe($count);
    })->with([
        'follow-up with nothing completed' => ['follow_up', fn () => null],
        'scheduled when the period is covered' => ['scheduled', function (User $user, Devices $device) {
            service($user, $device);
            test()->travelTo('2026-06-16 09:00:00');
            $device->update(['next_maintenance_due_on' => '2028-06-15']);
        }],
        'unknown kind' => ['repair', fn () => null],
    ]);

    it('links a follow-up to the completed log it was opened from, without moving the schedule', function () {
        $device = cycledDevice();
        $older = $device->maintenanceLogs()->sole();
        $this->travelTo('2027-01-10 09:00:00');
        service($this->user, $device);
        $this->actingAs($this->user);

        Livewire::withQueryParams(['followUp' => $older->id])->test(Create::class, ['device' => $device])
            ->assertSet('kind', 'follow_up')
            ->assertSet('followUpOfId', $older->id)
            ->call('start')
            ->assertHasNoErrors();

        $followUp = MaintenanceLogs::query()->draft()->sole();
        expect($followUp->follow_up_of_id)->toBe($older->id);

        completeDraft($followUp);
        expect($device->fresh()->next_maintenance_due_on->toDateString())->toBe('2028-06-15');
    });
});

describe('one unfinished maintenance per device', function () {
    it('refuses a second user and names who holds it', function (MaintenanceLogStatus $state) {
        $device = yearlyDevice();
        $log = MaintenanceLogs::factory()->for($device, 'device')->create(['performed_by' => $this->user->id, 'status' => $state]);
        $this->actingAs(User::factory()->create());

        $page = Livewire::test(Create::class, ['device' => $device])
            ->call('start')
            ->assertHasErrors(['form.blocked']);

        expect($page->errors()->first('form.blocked'))->toContain('Tess Technician', $log->number)
            ->and(MaintenanceLogs::count())->toBe(1);
    })->with(['in progress' => MaintenanceLogStatus::Draft, 'pending' => MaintenanceLogStatus::Pending]);

    it('sends the holder back to their own open maintenance', function () {
        $device = yearlyDevice();
        $log = MaintenanceLogs::factory()->for($device, 'device')->pending()->create(['performed_by' => $this->user->id]);
        $this->actingAs($this->user);

        Livewire::test(Create::class, ['device' => $device])->assertRedirect(route('maintenance-logs.edit', $log));
    });
});

describe('pending', function () {
    it('needs a reason', function (string $reason) {
        $log = startDraft($this->user, yearlyDevice());

        Livewire::test(Edit::class, ['log' => $log])
            ->set('form.pending_reason', $reason)
            ->call('markPending')
            ->assertHasErrors(['form.pending_reason']);

        expect($log->fresh()->status)->toBe(MaintenanceLogStatus::Draft);
    })->with(['empty' => '', 'blank' => '   ', 'too long' => str_repeat('a', 1001)]);

    it('keeps the answers, leaves the schedule alone and can be completed later', function () {
        $device = yearlyDevice(['next_maintenance_due_on' => '2026-07-01']);
        $log = startDraft($this->user, $device);
        $item = $log->items()->first();

        Livewire::test(Edit::class, ['log' => $log])
            ->set("form.answers.{$item->id}.response", passingAnswers($log)[$item->id]['response'])
            ->set('form.condition_after', DeviceCondition::NeedsRepair->value)
            ->set('form.pending_reason', 'Waiting for replacement parts.')
            ->call('markPending')
            ->assertHasNoErrors()
            ->assertRedirect(route('devices.show', $device));

        $log->refresh();
        expect($log->status)->toBe(MaintenanceLogStatus::Pending)
            ->and($log->pending_reason)->toBe('Waiting for replacement parts.')
            ->and($log->pending_at->toDateTimeString())->toBe('2026-06-15 09:00:00')
            ->and($item->fresh()->response)->not->toBeNull()
            ->and($device->fresh()->next_maintenance_due_on->toDateString())->toBe('2026-07-01')
            ->and($device->fresh()->maintenance_cycle_started_on)->toBeNull();

        $this->travelTo('2026-06-20 09:00:00');

        expect(completeDraft($log)->status)->toBe(MaintenanceLogStatus::Completed)
            ->and($device->fresh()->next_maintenance_due_on->toDateString())->toBe('2027-06-20');
    });

    it('cannot be discarded', function () {
        $log = MaintenanceLogs::factory()->pending()->create(['performed_by' => $this->user->id]);
        $this->actingAs($this->user);

        Livewire::test(Edit::class, ['log' => $log])->call('discard')->assertNotFound();

        expect($log->fresh())->not->toBeNull();
    });

    it('cannot lose its reason on a later save', function () {
        $log = MaintenanceLogs::factory()->pending()->create(['performed_by' => $this->user->id]);
        $this->actingAs($this->user);

        Livewire::test(Edit::class, ['log' => $log])
            ->set('form.pending_reason', '')
            ->call('save')
            ->assertHasErrors(['form.pending_reason']);

        expect($log->fresh()->pending_reason)->toBe('The office is closed.');
    });
});

it('keeps a reason typed on an in-progress maintenance through Save progress', function () {
    $log = startDraft($this->user, yearlyDevice());

    Livewire::test(Edit::class, ['log' => $log])
        ->set('form.pending_reason', 'The office is closed.')
        ->call('save')
        ->assertHasNoErrors();

    expect($log->fresh()->only(['status', 'pending_reason']))
        ->toBe(['status' => MaintenanceLogStatus::Draft, 'pending_reason' => 'The office is closed.']);
    Livewire::test(Edit::class, ['log' => $log->fresh()])->assertSet('form.pending_reason', 'The office is closed.');
});

describe('take over', function () {
    it('lets the right people take over an unfinished maintenance', function (MaintenanceLogStatus $state, bool $admin, bool $allowed) {
        $log = MaintenanceLogs::factory()->create(['performed_by' => $this->user->id, 'status' => $state]);
        $other = $admin ? User::factory()->admin()->create() : User::factory()->create();
        $this->actingAs($other);

        $page = Livewire::test(Show::class, ['log' => $log]);
        expect($page->get('canTakeOver'))->toBe($allowed);

        $response = $page->call('takeOver');
        $allowed ? $response->assertRedirect(route('maintenance-logs.edit', $log)) : $response->assertForbidden();

        expect($log->fresh()->performed_by)->toBe($allowed ? $other->id : $this->user->id);
    })->with([
        'pending, by anyone' => [MaintenanceLogStatus::Pending, false, true],
        'in progress, by a technician' => [MaintenanceLogStatus::Draft, false, false],
        'in progress, by an admin' => [MaintenanceLogStatus::Draft, true, true],
        'completed, by an admin' => [MaintenanceLogStatus::Completed, true, false],
    ]);

    it('shuts the former performer out', function () {
        $log = startDraft($this->user, yearlyDevice());
        $formerPage = Livewire::test(Edit::class, ['log' => $log]);
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(Show::class, ['log' => $log])->call('takeOver');
        $this->actingAs($this->user);

        $formerPage->set('form.remarks', 'Still mine')->call('save')->assertForbidden();
        $this->get(route('maintenance-logs.edit', $log))->assertForbidden();

        expect($log->fresh()->remarks)->toBeNull();
    });
});

it('numbers each maintenance by year and in order', function () {
    $first = MaintenanceLogs::factory()->create();
    $second = MaintenanceLogs::factory()->create();

    expect($first->fresh()->number)->toBe(sprintf('PM-2026-%05d', $first->id))
        ->and($second->fresh()->number)->toBe(sprintf('PM-2026-%05d', $first->id + 1));
});

it('shows the open maintenance on the device page to everyone', function () {
    $device = yearlyDevice();
    $log = MaintenanceLogs::factory()->for($device, 'device')->pending()->create();
    $this->actingAs($this->user);

    expect(Livewire::test(DeviceShow::class, ['device' => $device])->get('openLog')->id)->toBe($log->id);
});
