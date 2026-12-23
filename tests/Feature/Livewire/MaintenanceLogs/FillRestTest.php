<?php

use App\Enums\ChecklistResponseType;
use App\Livewire\MaintenanceLogs\Edit;
use App\Models\MaintenanceLogItems;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs($this->user = User::factory()->create());
    $this->log = MaintenanceLogs::factory()->create(['performed_by' => $this->user->id]);
});

function blankItem(MaintenanceLogs $log, ChecklistResponseType $type, array $attributes = []): MaintenanceLogItems
{
    return MaintenanceLogItems::factory()->create([
        'maintenance_log_id' => $log->id, 'response_type' => $type, 'response' => null, 'is_passed' => null, ...$attributes,
    ]);
}

it('gives each blank choice item its good answer and saves nothing', function (ChecklistResponseType $type, ?string $expected) {
    $item = blankItem($this->log, $type);

    Livewire::test(Edit::class, ['log' => $this->log])
        ->call('fillRest', [$item->id])
        ->assertSet("form.answers.{$item->id}.response", $expected);

    expect($item->fresh()->response)->toBeNull();
})->with([
    [ChecklistResponseType::PassFail, 'pass'],
    [ChecklistResponseType::YesNo, 'yes'],
    [ChecklistResponseType::ComponentStatus, 'functional'],
    [ChecklistResponseType::TaskDone, 'done'],
    [ChecklistResponseType::Number, null],
    [ChecklistResponseType::Text, null],
]);

it('keeps answers and remarks already there, and fills only the ids given', function () {
    $answered = blankItem($this->log, ChecklistResponseType::PassFail, ['response' => 'fail', 'is_passed' => false]);
    $typed = blankItem($this->log, ChecklistResponseType::PassFail);
    $remarked = blankItem($this->log, ChecklistResponseType::PassFail, ['remarks' => 'Loose cable']);
    $otherPage = blankItem($this->log, ChecklistResponseType::PassFail);

    Livewire::test(Edit::class, ['log' => $this->log])
        ->set("form.answers.{$typed->id}.response", 'fail')
        ->call('fillRest', [$answered->id, $typed->id, $remarked->id])
        ->assertSet("form.answers.{$answered->id}.response", 'fail')
        ->assertSet("form.answers.{$typed->id}.response", 'fail')
        ->assertSet("form.answers.{$remarked->id}.response", 'pass')
        ->assertSet("form.answers.{$remarked->id}.remarks", 'Loose cable')
        ->assertSet("form.answers.{$otherPage->id}.response", null);
});

it('keeps the filled answers once the log is saved', function () {
    $item = blankItem($this->log, ChecklistResponseType::YesNo);

    Livewire::test(Edit::class, ['log' => $this->log])->call('fillRest', [$item->id])->call('save')->assertHasNoErrors();

    expect($item->fresh()->response)->toBe('yes');
});

it('ignores ids that are not items of this log', function () {
    $foreign = blankItem(MaintenanceLogs::factory()->create(), ChecklistResponseType::PassFail);
    $own = blankItem($this->log, ChecklistResponseType::PassFail);

    $page = Livewire::test(Edit::class, ['log' => $this->log])
        ->call('fillRest', [$foreign->id, 'abc', ['x'], 999999, (string) $own->id])
        ->assertSet("form.answers.{$own->id}.response", 'pass');

    expect($page->get('form.answers'))->not->toHaveKey($foreign->id)
        ->and($foreign->fresh()->response)->toBeNull();
});

it('refuses once someone else has taken the log over', function () {
    $item = blankItem($this->log, ChecklistResponseType::PassFail);
    $page = Livewire::test(Edit::class, ['log' => $this->log]);
    $this->log->update(['performed_by' => User::factory()->create()->id]);

    $page->call('fillRest', [$item->id])->assertForbidden();
});

it('refuses once the log is completed', function () {
    $item = blankItem($this->log, ChecklistResponseType::PassFail);
    $page = Livewire::test(Edit::class, ['log' => $this->log]);
    $this->log->update(['status' => 'completed']);

    $page->call('fillRest', [$item->id])->assertHasErrors(['form.blocked']);
});

it('offers to mark the rest on the edit page only when a page has choice items', function (ChecklistResponseType $type, bool $offered) {
    blankItem($this->log, $type);

    $page = Livewire::test(Edit::class, ['log' => $this->log]);

    $offered ? $page->assertSee('Mark the rest as') : $page->assertDontSee('Mark the rest as');
})->with([
    'choice item' => [ChecklistResponseType::PassFail, true],
    'typed item' => [ChecklistResponseType::Text, false],
]);

it('does not offer it on the read-only page', function () {
    blankItem($this->log, ChecklistResponseType::PassFail);

    $this->get(route('maintenance-logs.show', $this->log))->assertOk()->assertDontSee('Mark the rest as');
});
