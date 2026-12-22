<?php

use App\Enums\MaintenanceKind;
use App\Enums\MaintenanceLogStatus;
use App\Livewire\MaintenanceLogs\Create;
use App\Livewire\MaintenanceLogs\Edit;
use App\Livewire\MaintenanceLogs\Show;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Livewire\Livewire;

/** A device that can be serviced now. */
function targetDevice(): Devices
{
    $type = EquipmentTypes::factory()->create();
    ChecklistTemplates::factory()->withItems()->create(['equipment_type_id' => $type->id, 'is_active' => true]);

    return Devices::factory()->mapped($type)->create();
}

beforeEach(fn () => $this->actingAs(User::factory()->create()));

it('does not let the browser change the locked ids', function (string $component, string $property) {
    $device = targetDevice();
    $parameters = $component === Create::class ? ['device' => $device] : ['log' => MaintenanceLogs::factory()->completed()->create()];

    Livewire::test($component, $parameters)->set($property, 999);
})->with([
    [Create::class, 'deviceId'], [Create::class, 'followUpOfId'], [Create::class, 'form.deviceId'],
    [Show::class, 'logId'], [Show::class, 'form.logId'],
])->throws(Exception::class, 'Cannot update locked property');

it('will not edit, save, complete or set aside another user\'s log', function (string $action) {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $device = targetDevice();
    $log = startDraft($owner, $device);
    $page = Livewire::test(Edit::class, ['log' => $log])
        ->set('form.pending_reason', 'Hijacked')
        ->set('form.answers', passingAnswers($log))
        ->set('form.condition_after', 'serviceable');
    $this->actingAs(User::factory()->create());

    $this->get(route('maintenance-logs.edit', $log))->assertForbidden();
    $page->call($action)->assertForbidden();

    expect($log->fresh()->only(['status', 'performed_by', 'pending_reason']))
        ->toBe(['status' => MaintenanceLogStatus::Draft, 'performed_by' => $owner->id, 'pending_reason' => null])
        ->and($log->items()->whereNotNull('response')->count())->toBe(0);
})->with(['save', 'complete', 'markPending']);

it('ignores a status, kind or performer sent by the browser', function (string $property, mixed $value) {
    $user = User::factory()->create();
    $log = startDraft($user, targetDevice());
    $page = Livewire::test(Edit::class, ['log' => $log]);

    try {
        $page->set($property, $value)->call('save');
    } catch (Throwable) {
        // Refusing the unknown property outright is just as good.
    }

    expect($log->fresh()->only(['status', 'kind', 'performed_by', 'follow_up_of_id']))->toBe([
        'status' => MaintenanceLogStatus::Draft, 'kind' => MaintenanceKind::Scheduled,
        'performed_by' => $user->id, 'follow_up_of_id' => null,
    ]);
})->with([
    ['form.status', 'completed'], ['form.kind', 'follow_up'], ['form.follow_up_of_id', 999], ['form.performed_by', 999],
]);

it('will not link a follow-up to another device\'s log, or to an unfinished one', function (string $which) {
    $device = targetDevice();
    MaintenanceLogs::factory()->for($device, 'device')->completed()->create(['performed_at' => now()->subYear()]);
    $foreign = $which === 'another device'
        ? MaintenanceLogs::factory()->completed()->create()
        : MaintenanceLogs::factory()->create();

    // Asked for in the address: ignored.
    Livewire::withQueryParams(['followUp' => $foreign->id])->test(Create::class, ['device' => $device])
        ->assertSet('followUpOfId', null);

    // Forged past the page: refused.
    try {
        Livewire::test(Create::class, ['device' => $device])
            ->set('form.follow_up_of_id', $foreign->id)
            ->set('kind', 'follow_up')
            ->call('start');
    } catch (Throwable) {
        // A 404 from the server is a refusal too.
    }

    expect(MaintenanceLogs::query()->where('follow_up_of_id', $foreign->id)->exists())->toBeFalse();
})->with(['another device', 'unfinished']);

it('has no document for an unfinished log', function (MaintenanceLogStatus $status) {
    $log = startDraft(User::factory()->create(), desktopWithComputerChecklist());
    $log->update(['status' => $status]);

    $this->get(route('maintenance-logs.document', $log))->assertNotFound();
})->with([MaintenanceLogStatus::Draft, MaintenanceLogStatus::Pending]);

it('prints a script typed as the pending reason as text', function () {
    $user = User::factory()->create();
    $log = startDraft($user, targetDevice());
    Livewire::test(Edit::class, ['log' => $log])
        ->set('form.pending_reason', '<script>alert("pending")</script>')
        ->call('markPending')
        ->assertHasNoErrors();

    $pages = [
        route('maintenance-logs.show', $log),
        route('maintenance-logs.edit', $log),
        route('devices.show', $log->device_id),
        route('maintenance.index'),
    ];

    foreach ($pages as $url) {
        expect((string) $this->get($url)->assertOk()->getContent())->not->toContain('<script>alert("pending")');
    }
});
