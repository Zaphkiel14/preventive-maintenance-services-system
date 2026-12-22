<?php

use App\Enums\MaintenanceLogStatus;
use App\Livewire\MaintenanceLogs\Edit;
use App\Livewire\MaintenanceLogs\Show;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Livewire\Livewire;

/** Cancel a pending log as an administrator. */
function cancelAsAdmin(MaintenanceLogs $log, string $reason = 'Called off.'): void
{
    test()->actingAs(User::factory()->admin()->create());
    Livewire::test(Show::class, ['log' => $log])->set('form.cancelled_reason', $reason)->call('cancel')->assertHasNoErrors();
}

/** A pending log on a checklist with a document, set aside by the technician. */
function pendingLogOf(User $technician): MaintenanceLogs
{
    $log = startDraft($technician, desktopWithComputerChecklist());
    Livewire::test(Edit::class, ['log' => $log])->set('form.pending_reason', 'The office is closed.')->call('markPending');

    return $log->refresh();
}

it('will not let an edit page opened before the cancel change the log', function (string $action) {
    $technician = User::factory()->create();
    $log = pendingLogOf($technician);
    $page = Livewire::test(Edit::class, ['log' => $log])
        ->set('form.answers', passingAnswers($log))
        ->set('form.condition_after', 'serviceable');
    cancelAsAdmin($log);
    $this->actingAs($technician);

    $page->call($action)->assertHasErrors(['form.blocked']);

    expect($log->fresh()->status)->toBe(MaintenanceLogStatus::Cancelled)
        ->and($log->items()->whereNotNull('response')->count())->toBe(0);
})->with(['save', 'complete', 'markPending']);

it('will not let a page opened before the cancel discard the log', function () {
    $technician = User::factory()->create();
    $log = pendingLogOf($technician);
    $page = Livewire::test(Edit::class, ['log' => $log]);
    cancelAsAdmin($log);
    $this->actingAs($technician);

    $page->call('discard')->assertNotFound();

    expect($log->fresh()->status)->toBe(MaintenanceLogStatus::Cancelled);
});

it('will not let a page opened before the cancel take the log over', function () {
    $technician = User::factory()->create();
    $log = pendingLogOf($technician);
    $other = User::factory()->create();
    $this->actingAs($other);
    $page = Livewire::test(Show::class, ['log' => $log]);
    cancelAsAdmin($log);
    $this->actingAs($other);

    $page->call('takeOver')->assertForbidden();

    expect($log->fresh()->performed_by)->toBe($technician->id);
});

it('has no document for a cancelled log', function () {
    $log = pendingLogOf(User::factory()->create());
    cancelAsAdmin($log);

    $this->get(route('maintenance-logs.document', $log))->assertNotFound();
});

it('prints a script typed as the cancel reason as text', function () {
    $log = pendingLogOf(User::factory()->create());
    cancelAsAdmin($log, '<script>alert("cancel")</script>');

    foreach ([route('maintenance-logs.show', $log), route('devices.show', $log->device_id)] as $url) {
        expect((string) $this->get($url)->assertOk()->getContent())->not->toContain('<script>alert("cancel")');
    }

    expect((string) $this->get(route('maintenance-logs.show', $log))->getContent())->toContain(e('<script>alert("cancel")</script>'));
});
