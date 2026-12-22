<?php

use App\Enums\ChecklistAnswer;
use App\Enums\ChecklistResponseType;
use App\Enums\DeviceCondition;
use App\Enums\MaintenanceActionType;
use App\Enums\MaintenanceFrequency;
use App\Enums\MaintenanceLogStatus;
use App\Livewire\MaintenanceLogs\Create;
use App\Livewire\MaintenanceLogs\Edit;
use App\Models\ChecklistTemplateItems;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Livewire\Livewire;

/**
 * A loggable device whose type has an active quarterly checklist: a required pass/fail item and an optional number item.
 */
function loggableDevice(MaintenanceFrequency $frequency = MaintenanceFrequency::Quarterly): Devices
{
    $type = EquipmentTypes::factory()->create();
    $template = ChecklistTemplates::factory()->create(['equipment_type_id' => $type->id, 'is_active' => true, 'frequency' => $frequency]);
    ChecklistTemplateItems::factory()->for($template, 'checklistTemplate')->create([
        'label' => 'Fans clean', 'response_type' => ChecklistResponseType::PassFail, 'is_required' => true, 'sort_order' => 1,
    ]);
    ChecklistTemplateItems::factory()->for($template, 'checklistTemplate')->create([
        'label' => 'CPU temperature', 'response_type' => ChecklistResponseType::Number, 'is_required' => false, 'sort_order' => 2,
    ]);

    return Devices::factory()->mapped($type)->create();
}

function startLog(User $user, Devices $device): MaintenanceLogs
{
    test()->actingAs($user);
    Livewire::test(Create::class, ['device' => $device])->call('start');

    return MaintenanceLogs::query()->draft()->where('device_id', $device->id)->where('performed_by', $user->id)->sole();
}

/** @return array<string, int> item ids keyed by label */
function itemIds(MaintenanceLogs $log): array
{
    return $log->items()->pluck('id', 'label')->all();
}

it('starts a draft with a snapshot of the checklist', function () {
    $user = User::factory()->create();
    $device = loggableDevice();

    $log = startLog($user, $device);

    expect($log->status)->toBe(MaintenanceLogStatus::Draft)
        ->and($log->performed_by)->toBe($user->id)
        ->and($log->items()->pluck('label')->all())->toBe(['Fans clean', 'CPU temperature']);
});

it('does not create anything just by opening the start page', function () {
    $this->actingAs(User::factory()->create())->get(route('maintenance-logs.create', loggableDevice()))->assertOk();

    expect(MaintenanceLogs::count())->toBe(0);
});

it('resumes the technician\'s existing draft instead of starting a second one', function () {
    $user = User::factory()->create();
    $device = loggableDevice();
    $first = startLog($user, $device);

    $this->get(route('maintenance-logs.create', $device))->assertRedirect(route('maintenance-logs.edit', $first));

    expect(MaintenanceLogs::query()->where('device_id', $device->id)->pluck('id')->all())->toBe([$first->id]);
});

it('refuses to start a log on a device that cannot be logged', function (Closure $makeDevice) {
    $this->actingAs(User::factory()->create());

    Livewire::test(Create::class, ['device' => $makeDevice()])
        ->call('start')
        ->assertHasErrors(['form.blocked']);

    expect(MaintenanceLogs::count())->toBe(0);
})->with([
    'needs classification' => [fn () => Devices::factory()->create()],
    'disposed' => [fn () => Devices::factory()->disposed()->mapped()->create()],
    'type has no checklist' => [fn () => Devices::factory()->mapped()->create()],
]);

it('completes the log and sets the next due date from the checklist frequency', function () {
    $user = User::factory()->create();
    $device = loggableDevice(MaintenanceFrequency::SemiAnnual);
    $log = startLog($user, $device);
    $ids = itemIds($log);

    Livewire::test(Edit::class, ['log' => $log])
        ->set("form.answers.{$ids['Fans clean']}.response", ChecklistAnswer::Fail->value)
        ->set("form.answers.{$ids['CPU temperature']}.response", '62')
        ->set('form.condition_after', DeviceCondition::Serviceable->value)
        ->set('form.started_at', '2026-12-10T09:00')
        ->set('form.performed_at', '2026-12-10T09:30')
        ->call('addAction')
        ->set('form.actions.0.action_type', MaintenanceActionType::Cleaned->value)
        ->call('complete')
        ->assertHasNoErrors()
        ->assertRedirect(route('maintenance-logs.show', $log));

    $log->refresh();
    expect($log->status)->toBe(MaintenanceLogStatus::Completed)
        ->and($log->condition_after)->toBe(DeviceCondition::Serviceable)
        ->and($log->next_due_on->toDateString())->toBe('2027-06-10')
        ->and($device->fresh()->next_maintenance_due_on->toDateString())->toBe('2027-06-10')
        ->and($log->items()->where('label', 'Fans clean')->value('is_passed'))->toBeFalsy()
        ->and($log->items()->where('label', 'CPU temperature')->value('is_passed'))->toBeNull()
        ->and($log->actions()->count())->toBe(1);
});

it('refuses to complete without the required answers and the condition', function () {
    $user = User::factory()->create();
    $log = startLog($user, loggableDevice());
    $ids = itemIds($log);

    Livewire::test(Edit::class, ['log' => $log])
        ->call('complete')
        ->assertHasErrors(["form.answers.{$ids['Fans clean']}.response", 'form.condition_after']);

    expect($log->fresh()->status)->toBe(MaintenanceLogStatus::Draft);
});

it('rejects an answer that does not fit the item type', function (string $label, string $answer) {
    $user = User::factory()->create();
    $log = startLog($user, loggableDevice());
    $ids = itemIds($log);

    Livewire::test(Edit::class, ['log' => $log])
        ->set("form.answers.{$ids[$label]}.response", $answer)
        ->call('save')
        ->assertHasErrors(["form.answers.{$ids[$label]}.response"]);
})->with([
    'yes on a pass/fail item' => ['Fans clean', 'yes'],
    'text on a number item' => ['CPU temperature', 'hot'],
]);

it('refuses a performed time in the future', function () {
    $user = User::factory()->create();
    $log = startLog($user, loggableDevice());
    $ids = itemIds($log);

    Livewire::test(Edit::class, ['log' => $log])
        ->set("form.answers.{$ids['Fans clean']}.response", ChecklistAnswer::Pass->value)
        ->set('form.condition_after', DeviceCondition::Serviceable->value)
        ->set('form.performed_at', now()->addDay()->format('Y-m-d\TH:i'))
        ->call('complete')
        ->assertHasErrors(['form.performed_at']);
});

it('does not move the due date back when an older visit is entered late', function () {
    $user = User::factory()->create();
    $device = loggableDevice();
    MaintenanceLogs::factory()->for($device, 'device')->completed()->create(['performed_at' => '2026-12-15 10:00:00']);
    $device->update(['next_maintenance_due_on' => '2027-03-15']);
    $log = startLog($user, $device);
    $ids = itemIds($log);

    Livewire::test(Edit::class, ['log' => $log])
        ->set("form.answers.{$ids['Fans clean']}.response", ChecklistAnswer::Pass->value)
        ->set('form.condition_after', DeviceCondition::Serviceable->value)
        ->set('form.started_at', '2026-11-01T07:30')
        ->set('form.performed_at', '2026-11-01T08:00')
        ->call('complete');

    expect($device->fresh()->next_maintenance_due_on->toDateString())->toBe('2027-03-15');
});

it('forbids another user from opening someone else\'s draft', function () {
    $log = startLog(User::factory()->create(), loggableDevice());

    $this->actingAs(User::factory()->create())->get(route('maintenance-logs.edit', $log))->assertForbidden();
});

it('keeps a completed log read-only', function () {
    $user = User::factory()->create();
    $log = MaintenanceLogs::factory()->completed()->create(['performed_by' => $user->id, 'remarks' => 'Original']);

    $this->actingAs($user)->get(route('maintenance-logs.edit', $log))->assertRedirect(route('maintenance-logs.show', $log));
    $this->actingAs(User::factory()->create())->get(route('maintenance-logs.show', $log))->assertOk();
});

it('discards the technician\'s own draft', function () {
    $user = User::factory()->create();
    $log = startLog($user, loggableDevice());

    Livewire::test(Edit::class, ['log' => $log])->call('discard');

    expect($log->fresh())->toBeNull();
});
