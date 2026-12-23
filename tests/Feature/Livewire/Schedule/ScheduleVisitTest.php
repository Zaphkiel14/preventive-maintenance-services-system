<?php

use App\Enums\MaintenanceVisitStatus;
use App\Livewire\Dashboard;
use App\Livewire\Schedule\Index;
use App\Livewire\Schedule\VisitEdit;
use App\Models\Devices;
use App\Models\MaintenanceLogs;
use App\Models\MaintenanceVisits;
use App\Models\User;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-06-15 09:00:00');
    $this->actingAs($this->user = User::factory()->create());
});

/** @param  array<string, mixed>  $set */
function planVisit(array $set = [], ?string $date = null): Testable
{
    $page = Livewire::test(VisitEdit::class)->call('open', null, $date);

    foreach ($set as $property => $value) {
        $page->set("form.{$property}", $value);
    }

    return $page;
}

/** A saved visit with the devices waiting, assigned to the user. */
function myVisit(User $user, Devices ...$devices): MaintenanceVisits
{
    return MaintenanceVisits::factory()->withDevices(...$devices)
        ->create(['assigned_to' => $user->id, 'location' => 'Records Office', 'visit_on' => '2026-06-20']);
}

/** Mark a device of the visit as serviced. */
function finishOnVisit(MaintenanceVisits $visit, Devices $device): void
{
    $visit->visitDevices()->where('device_id', $device->id)->update([
        'maintenance_log_id' => MaintenanceLogs::factory()->completed()->create(['device_id' => $device->id])->id,
    ]);
}

/** @return list<int> */
function visitDeviceIds(MaintenanceVisits $visit): array
{
    return $visit->visitDevices()->pluck('device_id')->sort()->values()->all();
}

describe('planning', function () {
    it('saves a visit for the signed-in user', function () {
        $device = serviceableDevice();

        planVisit(['location' => 'Records Office', 'visit_on' => '2026-06-20', 'note' => ' Bring spare toner ', 'device_ids' => [$device->id]])
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('visit-saved')
            ->assertDispatched('modal-close', name: 'visit-edit');

        $visit = MaintenanceVisits::query()->sole();
        expect($visit)->assigned_to->toBe($this->user->id)->created_by->toBe($this->user->id)
            ->location->toBe('Records Office')->note->toBe('Bring spare toner')
            ->and($visit->visit_on->toDateString())->toBe('2026-06-20')
            ->and(visitDeviceIds($visit))->toBe([$device->id]);
    });

    it('opens on the chosen day, or today for a past or invalid one', function (?string $date, string $expected) {
        expect(planVisit(date: $date)->get('form.visit_on'))->toBe($expected);
    })->with([
        'later' => ['2026-07-01', '2026-07-01'],
        'past' => ['2026-06-01', '2026-06-15'],
        'invalid' => ['2026-02-30', '2026-06-15'],
        'none' => [null, '2026-06-15'],
    ]);

    it('ignores a technician chosen by someone who is not an administrator', function () {
        $other = User::factory()->create();
        $device = serviceableDevice();

        $page = planVisit(['location' => 'Records Office', 'assigned_to' => (string) $other->id, 'device_ids' => [$device->id]])->call('save');

        expect($page->get('technicians'))->toBe([])
            ->and(MaintenanceVisits::query()->sole()->assigned_to)->toBe($this->user->id);
    });

    it('lets an administrator plan for someone else', function () {
        $other = User::factory()->create(['name' => 'Other Technician']);
        $this->actingAs($admin = User::factory()->admin()->create());
        $device = serviceableDevice();

        $page = planVisit(['location' => 'Records Office', 'assigned_to' => (string) $other->id, 'device_ids' => [$device->id]]);
        expect($page->get('technicians'))->toHaveKey($other->id);

        $page->call('save')->assertHasNoErrors();
        expect(MaintenanceVisits::query()->sole())->assigned_to->toBe($other->id)->created_by->toBe($admin->id);
    });

    it('refuses a service account as technician', function () {
        $service = User::factory()->create(['email' => 'ims@service.invalid']);
        $this->actingAs(User::factory()->admin()->create());
        $device = serviceableDevice();

        $page = planVisit(['location' => 'Records Office', 'assigned_to' => (string) $service->id, 'device_ids' => [$device->id]]);

        expect($page->get('technicians'))->not->toHaveKey($service->id);
        $page->call('save')->assertHasErrors('form.assigned_to');
    });

    it('validates the form', function (string $property, mixed $value) {
        $device = serviceableDevice();
        $page = planVisit(['location' => 'Records Office', 'device_ids' => [$device->id]]);

        $page->set("form.{$property}", $value)->call('save')->assertHasErrors("form.{$property}");

        expect(MaintenanceVisits::query()->count())->toBe(0);
    })->with([
        'past day' => ['visit_on', '2026-06-14'],
        'no day' => ['visit_on', ''],
        'beyond the calendar' => ['visit_on', '2027-07-01'],
        'no office' => ['location', ''],
        'long note' => ['note', str_repeat('a', 1001)],
        'no equipment' => ['device_ids', []],
    ]);

    it('refuses equipment that may not be on the visit', function (Closure $make) {
        $refused = $make();
        $allowed = serviceableDevice();

        $page = planVisit(['location' => 'Records Office', 'visit_on' => '2026-06-20']);
        expect($page->get('availableDevices')->modelKeys())->toContain($allowed->id)->not->toContain($refused->id);

        // A tampered request.
        $page->set('form.device_ids', [$allowed->id, $refused->id])->call('save')->assertHasErrors('form.device_ids');
        expect(MaintenanceVisits::query()->whereDate('visit_on', '2026-06-20')->count())->toBe(0);
    })->with([
        'another office' => [fn () => serviceableDevice(['location' => 'Accounting'])],
        'read-only' => [fn () => serviceableDevice(['ims_document_status' => 'disposed'])],
        'no equipment type' => [fn () => Devices::factory()->create(['location' => 'Records Office'])],
        'unfinished maintenance' => [fn () => tap(serviceableDevice(), fn ($device) => MaintenanceLogs::factory()->for($device, 'device')->pending()->create())],
        'waiting on another visit' => [fn () => tap(serviceableDevice(), fn ($device) => MaintenanceVisits::factory()->past()->withDevices($device)->create())],
        'service period not begun' => [fn () => serviceableDevice(['maintenance_cycle_started_on' => '2026-03-21', 'next_maintenance_due_on' => '2026-09-21'])],
    ]);

    it('offers a device from the day its service period begins', function () {
        $device = serviceableDevice(['maintenance_cycle_started_on' => '2026-03-20', 'next_maintenance_due_on' => '2026-09-20']);

        expect(planVisit(['location' => 'Records Office', 'visit_on' => '2026-06-19'])->get('availableDevices')->modelKeys())->toBe([])
            ->and(planVisit(['location' => 'Records Office', 'visit_on' => '2026-06-20'])->get('availableDevices')->modelKeys())->toBe([$device->id]);
    });

    it('offers a device again once its earlier visit finished it', function () {
        $device = serviceableDevice();
        $old = MaintenanceVisits::factory()->past()->withDevices($device)->create();
        finishOnVisit($old, $device);

        expect(planVisit(['location' => 'Records Office'])->get('availableDevices')->modelKeys())->toBe([$device->id]);
    });

    it('ticks what is overdue or due by the end of the month, and counts the late ones', function () {
        $overdue = serviceableDevice(['next_maintenance_due_on' => '2026-06-01']);
        $thisMonth = serviceableDevice(['next_maintenance_due_on' => '2026-06-30']);
        $later = serviceableDevice(['next_maintenance_due_on' => '2026-07-01']);

        $page = planVisit(['visit_on' => '2026-06-20'])->set('form.location', 'Records Office');

        expect($page->get('form.device_ids'))->toBe([$overdue->id, $thisMonth->id])
            ->and($page->get('lateCount'))->toBe(1);

        // Due on the visit day isn't late.
        $page->set('form.visit_on', '2026-07-01');
        expect($page->get('form.device_ids'))->toBe([$overdue->id, $thisMonth->id, $later->id])
            ->and($page->get('lateCount'))->toBe(2);
    });

    it('keeps hand-picked equipment when the day changes, dropping what is no longer offered', function () {
        $overdue = serviceableDevice(['next_maintenance_due_on' => '2026-06-01']);
        $later = serviceableDevice(['next_maintenance_due_on' => '2026-08-01']);
        // Its period begins on 20 June.
        $bound = serviceableDevice(['maintenance_cycle_started_on' => '2026-03-20', 'next_maintenance_due_on' => '2026-09-20']);

        $page = planVisit(['visit_on' => '2026-06-20', 'location' => 'Records Office'])
            ->set('form.device_ids', [$later->id, $bound->id]);

        $page->set('form.visit_on', '2026-06-19');
        expect($page->get('form.device_ids'))->toBe([$later->id]);

        $page->set('form.visit_on', '2026-06-25');
        expect($page->get('form.device_ids'))->toBe([$later->id])
            ->and($page->get('availableDevices')->modelKeys())->toContain($overdue->id);
    });

    it('ticks afresh when the office changes', function () {
        serviceableDevice(['next_maintenance_due_on' => '2026-06-01']);
        $first = serviceableDevice(['location' => 'Accounting', 'next_maintenance_due_on' => '2026-06-01']);
        $second = serviceableDevice(['location' => 'Accounting', 'next_maintenance_due_on' => '2026-07-10']);

        $page = planVisit(['location' => 'Records Office'])->set('form.device_ids', [])->set('form.location', 'Accounting');
        expect($page->get('form.device_ids'))->toBe([$first->id]);

        // Untouched again, so another day ticks for that day.
        $page->set('form.visit_on', '2026-07-01');
        expect($page->get('form.device_ids'))->toBe([$first->id, $second->id]);
    });

    it('keeps an office named with a number as its own key beside the no-office choice', function () {
        serviceableDevice(['location' => '101']);
        serviceableDevice(['location' => null]);

        expect(planVisit()->get('locations'))->toBe([101 => '101', MaintenanceVisits::NO_OFFICE => 'No office recorded']);
    });

    it('offers equipment with no office as its own choice', function () {
        $none = serviceableDevice(['location' => null]);
        $blank = serviceableDevice(['location' => '']);

        $page = planVisit();
        expect($page->get('locations'))->toHaveKey(MaintenanceVisits::NO_OFFICE);

        $page->set('form.location', MaintenanceVisits::NO_OFFICE)->set('form.device_ids', [$none->id, $blank->id])
            ->call('save')->assertHasNoErrors();

        expect(MaintenanceVisits::query()->sole()->location)->toBeNull();
    });

    it('never changes a due date when planning, moving or removing', function () {
        $device = serviceableDevice(['next_maintenance_due_on' => '2026-06-01']);
        $due = fn () => [$device->refresh()->next_maintenance_due_on->toDateString(), $device->maintenance_cycle_started_on];

        planVisit(['location' => 'Records Office', 'visit_on' => '2026-06-20', 'device_ids' => [$device->id]])->call('save');
        $visit = MaintenanceVisits::query()->sole();
        expect($due())->toBe(['2026-06-01', null]);

        Livewire::test(VisitEdit::class)->call('open', $visit->id)->set('form.visit_on', '2026-07-20')->call('save')->assertHasNoErrors();
        expect($due())->toBe(['2026-06-01', null]);

        Livewire::test(Index::class)->call('removeVisit', $visit->id);
        expect($due())->toBe(['2026-06-01', null]);
    });

    it('saves a visit once, not the second time the same device is picked', function () {
        $device = serviceableDevice();
        $first = planVisit(['location' => 'Records Office', 'device_ids' => [$device->id]]);
        $second = planVisit(['location' => 'Records Office', 'device_ids' => [$device->id]]);

        $first->call('save')->assertHasNoErrors();
        $second->call('save')->assertHasErrors('form.device_ids');

        expect(MaintenanceVisits::query()->count())->toBe(1)
            ->and($second->get('form.device_ids'))->toBe([]);
    });
});

describe('who may change a visit', function () {
    it('refuses someone else to open or remove it', function () {
        $visit = MaintenanceVisits::factory()->withDevices($device = serviceableDevice())->create(['location' => 'Records Office']);

        Livewire::test(VisitEdit::class)->call('open', $visit->id)->assertForbidden();
        Livewire::test(Index::class)->call('removeVisit', $visit->id)->assertForbidden();

        expect(visitDeviceIds($visit->refresh()))->toBe([$device->id]);
    });

    it('refuses a save after the visit was given to someone else', function () {
        $device = serviceableDevice();
        $visit = myVisit($this->user, $device);
        $page = Livewire::test(VisitEdit::class)->call('open', $visit->id)->set('form.note', 'mine now');

        $visit->update(['assigned_to' => User::factory()->create()->id]);

        $page->call('save')->assertForbidden();
        expect($visit->refresh()->note)->toBeNull();
    });

    it('does not let the visit being changed be swapped from the browser', function () {
        Livewire::test(VisitEdit::class)->set('form.visitId', 1);
    })->throws(CannotUpdateLockedPropertyException::class);

    it('lets an administrator change and remove anyone\'s visit', function () {
        $visit = myVisit(User::factory()->create(), serviceableDevice());
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(VisitEdit::class)->call('open', $visit->id)->set('form.note', 'changed')->call('save')->assertHasNoErrors();
        expect($visit->refresh())->note->toBe('changed')->assigned_to->not->toBe(auth()->id());

        Livewire::test(Index::class)->call('removeVisit', $visit->id)->assertOk();
        expect(MaintenanceVisits::query()->count())->toBe(0);
    });

    it('keeps the technician of my own visit whatever the request says', function () {
        $visit = myVisit($this->user, serviceableDevice());

        Livewire::test(VisitEdit::class)->call('open', $visit->id)
            ->set('form.assigned_to', (string) User::factory()->create()->id)->call('save')->assertHasNoErrors();

        expect($visit->refresh()->assigned_to)->toBe($this->user->id);
    });
});

describe('changing a visit', function () {
    it('loads it and swaps its devices', function () {
        $keep = serviceableDevice();
        $drop = serviceableDevice();
        $add = serviceableDevice();
        $visit = myVisit($this->user, $keep, $drop);

        $page = Livewire::test(VisitEdit::class)->call('open', $visit->id);
        expect($page->get('form.device_ids'))->toBe([$keep->id, $drop->id])
            ->and($page->get('form.visit_on'))->toBe('2026-06-20');

        $page->set('form.device_ids', [$keep->id, $add->id])->call('save')->assertHasNoErrors();

        expect(visitDeviceIds($visit))->toBe([$keep->id, $add->id]);
    });

    it('moves a missed visit to a new day', function () {
        $device = serviceableDevice();
        $visit = MaintenanceVisits::factory()->past()->withDevices($device)
            ->create(['assigned_to' => $this->user->id, 'location' => 'Records Office']);
        expect($visit->status())->toBe(MaintenanceVisitStatus::Missed);

        $page = Livewire::test(VisitEdit::class)->call('open', $visit->id)->call('save')->assertHasErrors('form.visit_on');
        $page->set('form.visit_on', '2026-06-22')->call('save')->assertHasNoErrors();

        expect($visit->refresh()->visit_on->toDateString())->toBe('2026-06-22')
            ->and($visit->unsetRelations()->status())->toBe(MaintenanceVisitStatus::Planned)
            ->and(visitDeviceIds($visit))->toBe([$device->id]);
    });

    it('keeps a device that has had maintenance opened on it since it was planned', function () {
        $device = serviceableDevice();
        $visit = myVisit($this->user, $device);
        MaintenanceLogs::factory()->for($device, 'device')->create();

        Livewire::test(VisitEdit::class)->call('open', $visit->id)->set('form.note', 'still on')->call('save')->assertHasNoErrors();

        expect(visitDeviceIds($visit))->toBe([$device->id]);
    });

    it('keeps the office and the finished devices of a part-done visit', function () {
        [$done, $waiting] = [serviceableDevice(), serviceableDevice()];
        $elsewhere = serviceableDevice(['location' => 'Accounting']);
        $visit = myVisit($this->user, $done, $waiting);
        finishOnVisit($visit, $done);

        $page = Livewire::test(VisitEdit::class)->call('open', $visit->id);
        expect($page->get('form.device_ids'))->toBe([$waiting->id]);

        $page->set('form.location', 'Accounting')->set('form.device_ids', [])->call('save')->assertHasNoErrors();

        expect($visit->refresh()->location)->toBe('Records Office')
            ->and(visitDeviceIds($visit))->toBe([$done->id])
            ->and($elsewhere->visitDevices()->count())->toBe(0);
    });

    it('cannot change a visit with nothing left to do', function () {
        $device = serviceableDevice();
        $visit = myVisit($this->user, $device);
        finishOnVisit($visit, $device);

        Livewire::test(VisitEdit::class)->call('open', $visit->id)->assertForbidden();
        Livewire::test(Index::class)->call('removeVisit', $visit->id)->assertForbidden();

        expect(visitDeviceIds($visit))->toBe([$device->id]);
    });

    it('keeps a unit that became read-only until the visit is removed', function () {
        $gone = serviceableDevice();
        $waiting = serviceableDevice();
        $visit = myVisit($this->user, $gone, $waiting);
        $gone->update(['ims_document_status' => 'returned']);

        $page = Livewire::test(VisitEdit::class)->call('open', $visit->id);
        expect($page->get('form.device_ids'))->toBe([$waiting->id]);

        $page->call('save')->assertHasNoErrors();
        expect(visitDeviceIds($visit))->toBe([$gone->id, $waiting->id]);
    });
});

describe('equipment moved to another office', function () {
    it('stays on its visit when the visit is changed or moved', function () {
        $moved = serviceableDevice();
        $stays = serviceableDevice();
        $visit = myVisit($this->user, $moved, $stays);
        $moved->update(['location' => 'Accounting']);

        Livewire::test(VisitEdit::class)->call('open', $visit->id)->set('form.visit_on', '2026-06-25')
            ->call('save')->assertHasNoErrors();

        expect(visitDeviceIds($visit))->toBe([$moved->id, $stays->id])
            ->and($visit->refresh()->location)->toBe('Records Office');
    });
});

describe('a visit with nothing left that can be serviced', function () {
    it('is closed, not done, and leaves the open lists', function (Closure $close) {
        $device = serviceableDevice();
        $visit = MaintenanceVisits::factory()->past()->withDevices($device)
            ->create(['assigned_to' => $this->user->id, 'location' => 'Records Office']);
        $close($device, $visit);

        expect($visit->refresh()->status())->toBe(MaintenanceVisitStatus::Closed)
            ->and(MaintenanceVisits::query()->open()->count())->toBe(0)
            ->and(MaintenanceVisits::query()->missed()->count())->toBe(0)
            ->and(Livewire::test(Dashboard::class)->get('myVisits'))->toBeEmpty();
        Livewire::test(VisitEdit::class)->call('open', $visit->id)->assertForbidden();
        Livewire::test(Index::class)->call('removeVisit', $visit->id)->assertOk();
        expect(MaintenanceVisits::query()->count())->toBe(0);
    })->with([
        'read-only equipment' => [fn (Devices $device) => $device->update(['ims_document_status' => 'disposed'])],
        'no equipment' => [fn (Devices $device, MaintenanceVisits $visit) => $visit->visitDevices()->delete()],
    ]);
});

describe('removing a visit', function () {
    it('deletes a visit nothing was done on', function () {
        $visit = myVisit($this->user, serviceableDevice());

        Livewire::test(Index::class)->call('removeVisit', $visit->id)->assertOk();

        $this->assertDatabaseCount('maintenance_visits', 0);
        $this->assertDatabaseCount('maintenance_visit_devices', 0);
    });

    it('keeps the finished devices of a part-done visit', function () {
        [$done, $waiting] = [serviceableDevice(), serviceableDevice()];
        $visit = myVisit($this->user, $done, $waiting);
        finishOnVisit($visit, $done);

        Livewire::test(Index::class)->call('removeVisit', $visit->id)->assertOk();

        expect(visitDeviceIds($visit->refresh()))->toBe([$done->id])
            ->and($visit->status())->toBe(MaintenanceVisitStatus::Done);
    });

    it('updates the calendar', function () {
        $visit = myVisit($this->user, serviceableDevice());
        $page = Livewire::test(Index::class)->call('openDay', '2026-06-20');
        expect($page->get('dayCounts')['planned'])->toBe(1);

        $page->call('removeVisit', $visit->id);

        expect($page->get('dayCounts')['planned'])->toBe(0)
            ->and($page->get('visits'))->toBeEmpty();
    });
});
