<?php

use App\Enums\ChecklistAnswer;
use App\Enums\ChecklistResponseType;
use App\Livewire\MaintenanceLogs\Edit;
use App\Models\ChecklistTemplateItems;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-03-10 08:00:00');
});

it('copies the header fields onto a new log and prefills model and serial number from the device', function () {
    $device = desktopWithComputerChecklist(['brand' => 'Dell', 'model' => 'OptiPlex 7090', 'serial_number' => 'SN-AAA-1']);

    $log = startDraft(User::factory()->create(), $device);

    expect($log->fields()->count())->toBe(6)
        ->and(logField($log, 'COMPUTER MODEL')->value)->toBe('Dell OptiPlex 7090')
        ->and(logField($log, 'SERIAL NUMBER (CPU)')->value)->toBe('SN-AAA-1')
        ->and(logField($log, 'COMPUTER NAME')->value)->toBeNull()
        ->and($log->started_at->format('Y-m-d H:i'))->toBe('2026-03-10 08:00')
        ->and($log->performed_at)->toBeNull()
        ->and($log->items()->count())->toBe(66);
});

it('prefills computer name and specification from the last completed log of the same device', function () {
    $user = User::factory()->create();
    $device = desktopWithComputerChecklist();
    $finish = function (string $name, string $specification) use ($user, $device) {
        $log = startDraft($user, $device);
        completeDraft($log, [
            'form.fields.'.logField($log, 'COMPUTER NAME')->id => $name,
            'form.fields.'.logField($log, 'SPECIFICATION')->id => $specification,
        ]);
    };
    $finish('PC-OLD', 'i3 / 4GB');
    $this->travelTo('2026-04-10 08:00:00');
    $finish('PC-NEW', 'i5 / 8GB');

    // Someone else's unfinished draft and another device must not be the source.
    $this->travelTo('2026-05-10 08:00:00');
    $draft = startDraft(User::factory()->create(), $device);
    $draft->fields()->where('label', 'COMPUTER NAME')->update(['value' => 'PC-DRAFT']);

    $log = startDraft($user, $device);
    $other = startDraft($user, Devices::factory()->mapped($device->itemTypeMapping->equipmentType)->create());

    expect(logField($log, 'COMPUTER NAME')->value)->toBe('PC-NEW')
        ->and(logField($log, 'SPECIFICATION')->value)->toBe('i5 / 8GB')
        ->and(logField($other, 'COMPUTER NAME')->value)->toBeNull();
});

it('prefills the computer model from brand and model without repeating or missing either', function (?string $brand, ?string $model, ?string $expected) {
    $device = desktopWithComputerChecklist(['brand' => $brand, 'model' => $model]);

    $log = startDraft(User::factory()->create(), $device);

    expect(logField($log, 'COMPUTER MODEL')->value)->toBe($expected);
})->with([
    'model already starts with the brand' => ['Dell', 'Dell OptiPlex 7090', 'Dell OptiPlex 7090'],
    'no brand' => [null, 'OptiPlex 7090', 'OptiPlex 7090'],
    'no model' => ['Dell', null, 'Dell'],
    'neither' => [null, null, null],
]);

it('keeps a corrected model and serial number on the log only', function () {
    $device = desktopWithComputerChecklist(['model' => 'OptiPlex 7090', 'serial_number' => 'SN-AAA-1']);
    $log = startDraft(User::factory()->create(), $device);
    $before = $device->fresh()->only(['model', 'serial_number', 'property_number', 'brand', 'description']);

    completeDraft($log, [
        'form.fields.'.logField($log, 'COMPUTER MODEL')->id => 'Corrected model',
        'form.fields.'.logField($log, 'SERIAL NUMBER (CPU)')->id => 'Corrected serial',
    ]);

    expect(logField($log, 'COMPUTER MODEL')->value)->toBe('Corrected model')
        ->and(logField($log, 'SERIAL NUMBER (CPU)')->value)->toBe('Corrected serial')
        ->and($device->fresh()->only(['model', 'serial_number', 'property_number', 'brand', 'description']))->toBe($before);
});

it('refuses a finish time before the start', function () {
    $log = startDraft(User::factory()->create(), desktopWithComputerChecklist());

    Livewire::test(Edit::class, ['log' => $log])
        ->set('form.started_at', '2026-03-10T07:30')
        ->set('form.performed_at', '2026-03-10T07:29')
        ->call('save')
        ->assertHasErrors(['form.performed_at']);

    expect($log->fresh()->performed_at)->toBeNull();
});

it('leaves the finish time empty on a draft, also after saving', function () {
    $log = startDraft(User::factory()->create(), desktopWithComputerChecklist());

    Livewire::test(Edit::class, ['log' => $log])
        ->assertSet('form.performed_at', '')
        ->call('save')
        ->assertHasNoErrors();

    expect($log->fresh()->performed_at)->toBeNull();
});

it('records the moment of completion when no finish time was typed, even in the minute it started', function () {
    $this->travelTo('2026-03-10 08:00:40');
    $log = startDraft(User::factory()->create(), desktopWithComputerChecklist());
    $this->travelTo('2026-03-10 08:00:55');

    completeDraft($log);

    expect($log->performed_at->format('Y-m-d H:i:s'))->toBe('2026-03-10 08:00:00')
        ->and($log->started_at->format('Y-m-d H:i'))->toBe('2026-03-10 08:00')
        ->and($log->next_due_on->toDateString())->toBe('2026-06-10');
});

it('records the time of completion, not of opening the page, when no finish time was typed', function () {
    $log = startDraft(User::factory()->create(), desktopWithComputerChecklist());
    $page = Livewire::test(Edit::class, ['log' => $log])
        ->set('form.answers', passingAnswers($log))
        ->set('form.condition_after', 'serviceable');
    $this->travelTo('2026-03-10 09:45:30');

    $page->call('complete')->assertHasNoErrors();

    expect($log->fresh()->performed_at->format('Y-m-d H:i'))->toBe('2026-03-10 09:45');
});

it('keeps a finish time that was typed', function () {
    $this->travelTo('2026-03-10 12:00:00');
    $log = startDraft(User::factory()->create(), desktopWithComputerChecklist());

    completeDraft($log, ['form.started_at' => '2026-03-10T09:00', 'form.performed_at' => '2026-03-10T09:30']);

    expect($log->performed_at->format('Y-m-d H:i'))->toBe('2026-03-10 09:30');
});

it('refuses to complete with an empty finish time when the start is later than now', function () {
    $log = startDraft(User::factory()->create(), desktopWithComputerChecklist());

    Livewire::test(Edit::class, ['log' => $log])
        ->set('form.answers', passingAnswers($log))
        ->set('form.condition_after', 'serviceable')
        ->set('form.started_at', '2026-03-10T08:30')
        ->call('complete')
        ->assertHasErrors(['form.started_at']);

    expect($log->fresh()->performed_at)->toBeNull();
});

it('refuses a start time in the future', function () {
    $log = startDraft(User::factory()->create(), desktopWithComputerChecklist());

    Livewire::test(Edit::class, ['log' => $log])
        ->set('form.started_at', '2026-03-11T08:00')
        ->call('save')
        ->assertHasErrors(['form.started_at']);
});

it('copies the technician and verifier so later profile changes do not rewrite the log', function () {
    $user = User::factory()->create(['name' => 'Tess Technician', 'position' => 'IT Officer I']);
    $log = startDraft($user, desktopWithComputerChecklist());

    completeDraft($log, ['form.verified_by_name' => 'Vera Verifier', 'form.verified_by_position' => 'Supply Officer']);
    $user->update(['name' => 'Renamed', 'position' => 'Promoted']);

    expect($log->fresh()->only(['conducted_by_name', 'conducted_by_position', 'verified_by_name', 'verified_by_position']))->toBe([
        'conducted_by_name' => 'Tess Technician',
        'conducted_by_position' => 'IT Officer I',
        'verified_by_name' => 'Vera Verifier',
        'verified_by_position' => 'Supply Officer',
    ]);
});

it('completes with the verifier left blank and the technician name only set on completion', function () {
    $log = startDraft(User::factory()->create(['name' => 'Tess Technician']), desktopWithComputerChecklist());

    Livewire::test(Edit::class, ['log' => $log])->call('save')->assertHasNoErrors();
    expect($log->fresh()->conducted_by_name)->toBeNull();

    completeDraft($log);

    expect($log->conducted_by_name)->toBe('Tess Technician')->and($log->verified_by_name)->toBeNull();
});

it('accepts the choices of each answer type and records whether they passed', function (string $type, string $answer, ?bool $passed) {
    [$log, $item] = logWithOneItem(ChecklistResponseType::from($type));

    Livewire::test(Edit::class, ['log' => $log])
        ->set("form.answers.{$item}.response", $answer)
        ->call('save')
        ->assertHasNoErrors();

    $saved = $log->items()->sole();
    expect($saved->response)->toBe($answer)->and($saved->is_passed === null ? null : (bool) $saved->is_passed)->toBe($passed);
})->with([
    'functional' => ['component_status', 'functional', true],
    'non-functional' => ['component_status', 'non_functional', false],
    'needs replacement' => ['component_status', 'needs_replacement', false],
    'component N/A' => ['component_status', 'not_applicable', null],
    'done' => ['task_done', 'done', true],
    'not done' => ['task_done', 'not_done', false],
    'task N/A' => ['task_done', 'not_applicable', null],
    'old pass' => ['pass_fail', 'pass', true],
    'old no' => ['yes_no', 'no', false],
]);

it('rejects an answer that belongs to another answer type', function (string $type, string $answer) {
    [$log, $item] = logWithOneItem(ChecklistResponseType::from($type));

    Livewire::test(Edit::class, ['log' => $log])
        ->set("form.answers.{$item}.response", $answer)
        ->call('save')
        ->assertHasErrors(["form.answers.{$item}.response"]);

    expect($log->items()->sole()->response)->toBeNull();
})->with([
    'done on a component' => ['component_status', ChecklistAnswer::Done->value],
    'pass on a component' => ['component_status', ChecklistAnswer::Pass->value],
    'functional on a task' => ['task_done', ChecklistAnswer::Functional->value],
    'needs replacement on a task' => ['task_done', ChecklistAnswer::NeedsReplacement->value],
    'N/A on pass/fail' => ['pass_fail', ChecklistAnswer::NotApplicable->value],
    'N/A on yes/no' => ['yes_no', ChecklistAnswer::NotApplicable->value],
]);

it('saves the remarks of every item and sub-item on its own row and shows them', function () {
    $user = User::factory()->create();
    $log = startDraft($user, desktopWithComputerChecklist());
    $answers = passingAnswers($log);

    foreach ($answers as $id => $answer) {
        $answers[$id]['remarks'] = "Remark for row {$id}.";
    }

    Livewire::test(Edit::class, ['log' => $log])->set('form.answers', $answers)->call('save')->assertHasNoErrors();

    expect($log->items()->pluck('remarks', 'id')->all())->toBe(collect($answers)->map->remarks->all());

    // Reloading the draft puts each remark back in its own field, and completing keeps them.
    Livewire::test(Edit::class, ['log' => $log->fresh()])->assertSet('form.answers', $answers);
    completeDraft($log, ['form.answers' => $answers]);

    $page = $this->get(route('maintenance-logs.show', $log))->assertOk();
    $page->assertSeeInOrder($log->itemGroups()->flatMap(fn (array $group) => $group['items'])->pluck('remarks')->all());
});

it('refuses remarks over 1000 characters', function () {
    [$log, $item] = logWithOneItem(ChecklistResponseType::TaskDone);

    Livewire::test(Edit::class, ['log' => $log])
        ->set("form.answers.{$item}.remarks", str_repeat('a', 1001))
        ->call('save')
        ->assertHasErrors(["form.answers.{$item}.remarks"]);
});

it('still completes and shows an old pass/fail log without sections or header fields', function () {
    $user = User::factory()->create();
    $template = ChecklistTemplates::factory()->create();
    $item = ChecklistTemplateItems::factory()->for($template, 'checklistTemplate')->create(['label' => 'Fans clean']);
    // As a draft made before this change: no started_at, no header fields, performed_at already set.
    $log = MaintenanceLogs::factory()->for($template, 'checklistTemplate')->for(Devices::factory()->mapped($template->equipmentType), 'device')
        ->create(['performed_by' => $user->id, 'performed_at' => '2026-03-10 07:00:00']);
    $log->items()->create(['checklist_template_item_id' => $item->id, 'label' => 'Fans clean', 'response_type' => ChecklistResponseType::PassFail]);
    $this->actingAs($user);

    $this->get(route('maintenance-logs.edit', $log))->assertOk()->assertSee('Fans clean');
    completeDraft($log, ['form.started_at' => '2026-03-10T06:00']);

    $this->get(route('maintenance-logs.show', $log))->assertOk()->assertSee('Fans clean')->assertDontSee(route('maintenance-logs.document', $log));
});

it('opens a completed log that has none of the new columns', function () {
    $log = MaintenanceLogs::factory()->completed()->create(['remarks' => 'Legacy remarks']);
    $log->items()->create(['label' => 'Old item', 'response_type' => ChecklistResponseType::YesNo, 'response' => 'yes', 'is_passed' => true]);

    $this->actingAs(User::factory()->create())->get(route('maintenance-logs.show', $log))->assertOk()->assertSee(['Old item', 'Legacy remarks']);
});

it('offers "Open PDF" on a completed computer checklist log', function () {
    $log = startDraft(User::factory()->create(), desktopWithComputerChecklist());
    completeDraft($log);

    $this->get(route('maintenance-logs.show', $log))->assertOk()->assertSee(route('maintenance-logs.document', $log));
});

/**
 * A draft of the signed-in user with a single item of the given type.
 *
 * @return array{0: MaintenanceLogs, 1: int}
 */
function logWithOneItem(ChecklistResponseType $type): array
{
    $user = User::factory()->create();
    test()->actingAs($user);
    $template = ChecklistTemplates::factory()->create();
    $item = ChecklistTemplateItems::factory()->for($template, 'checklistTemplate')->responseType($type)->create();
    $log = MaintenanceLogs::factory()->for($template, 'checklistTemplate')->create(['performed_by' => $user->id]);
    $logItem = $log->items()->create(['checklist_template_item_id' => $item->id, 'label' => $item->label, 'response_type' => $type]);

    return [$log, $logItem->id];
}
