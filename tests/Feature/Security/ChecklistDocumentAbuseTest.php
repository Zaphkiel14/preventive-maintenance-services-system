<?php

use App\Enums\MaintenanceLogStatus;
use App\Livewire\ChecklistTemplates\Edit as ChecklistEdit;
use App\Livewire\ChecklistTemplates\FieldEdit;
use App\Livewire\ChecklistTemplates\ItemEdit;
use App\Livewire\ChecklistTemplates\SectionEdit;
use App\Livewire\ChecklistTemplates\Show;
use App\Livewire\MaintenanceLogs\Edit;
use App\Models\ChecklistTemplates;
use App\Models\Devices;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;

/** Everything about a checklist that the setup screens can change. */
function checklistState(ChecklistTemplates $template): array
{
    return [
        ChecklistTemplates::count(),
        $template->sections()->get()->map->only(['id', 'title', 'sort_order'])->all(),
        $template->fields()->get()->map->only(['id', 'label', 'sort_order'])->all(),
        $template->items()->get()->map->only(['id', 'label', 'sort_order', 'section_id'])->all(),
    ];
}

/** @return array{0: ChecklistTemplates, 1: ChecklistTemplates} A checklist in use and someone else's. */
function ownAndForeignChecklist(): array
{
    $own = seededComputerChecklist();
    MaintenanceLogs::factory()->for($own, 'checklistTemplate')->create();

    return [$own, seededComputerChecklist('laptop')];
}

it('ignores section, field and item ids from another checklist, creating no version', function (string $action, string $relation) {
    [$own, $foreign] = ownAndForeignChecklist();
    $this->actingAs(User::factory()->admin()->create());
    $states = [checklistState($own), checklistState($foreign)];
    // A row in the middle, so that a move would change something if it were accepted.
    $id = $foreign->{$relation}()->get()[1]->id;

    Livewire::test(Show::class, ['template' => $own])->call($action, $id)->assertNoRedirect();

    expect([checklistState($own), checklistState($foreign)])->toBe($states);
})->with([
    ['deleteSection', 'sections'], ['moveSectionUp', 'sections'], ['moveSectionDown', 'sections'],
    ['deleteField', 'fields'], ['moveFieldUp', 'fields'], ['moveFieldDown', 'fields'],
    ['deleteItem', 'items'], ['moveUp', 'items'], ['moveDown', 'items'],
]);

it('will not open a section, field or item of another checklist for editing', function (string $component, string $relation, array $arguments) {
    [$own, $foreign] = ownAndForeignChecklist();
    $this->actingAs(User::factory()->admin()->create());
    $states = [checklistState($own), checklistState($foreign)];
    $id = $foreign->{$relation}()->first()->id;
    $arguments = $arguments === [] ? [$id] : [null, $id];

    Livewire::test($component, ['templateId' => $own->id])->call('open', ...$arguments)->assertNotFound();

    expect([checklistState($own), checklistState($foreign)])->toBe($states);
})->with([
    'section' => [SectionEdit::class, 'sections', []],
    'field' => [FieldEdit::class, 'fields', []],
    'item' => [ItemEdit::class, 'items', []],
    'new item in a foreign section' => [ItemEdit::class, 'sections', ['section']],
]);

it('will not save an item into a section of another checklist', function () {
    [$own, $foreign] = ownAndForeignChecklist();
    $this->actingAs(User::factory()->admin()->create());
    $states = [checklistState($own), checklistState($foreign)];

    Livewire::test(ItemEdit::class, ['templateId' => $own->id])
        ->call('open', $own->items()->first()->id)
        ->set('form.section_id', $foreign->sections()->first()->id)
        ->call('save')
        ->assertHasErrors(['form.section_id']);

    expect([checklistState($own), checklistState($foreign)])->toBe($states);
});

it('keeps the locked ids of the setup forms from being changed', function (string $component, string $property) {
    $template = seededComputerChecklist();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test($component, ['templateId' => $template->id])->set($property, 999);
})->with([
    [SectionEdit::class, 'form.id'], [SectionEdit::class, 'templateId'],
    [FieldEdit::class, 'form.id'], [ItemEdit::class, 'form.id'],
])->throws(Exception::class, 'Cannot update locked property');

it('refuses every setup action to someone who is not an administrator', function (Closure $attempt) {
    $template = seededComputerChecklist();
    $this->actingAs(User::factory()->admin()->create());
    $pages = [
        'show' => Livewire::test(Show::class, ['template' => $template]),
        'section' => Livewire::test(SectionEdit::class, ['templateId' => $template->id]),
        'field' => Livewire::test(FieldEdit::class, ['templateId' => $template->id]),
        'item' => Livewire::test(ItemEdit::class, ['templateId' => $template->id]),
    ];
    $state = checklistState($template);
    $this->actingAs(User::factory()->create());

    $attempt($pages, $template)->assertForbidden();

    expect(checklistState($template))->toBe($state);
})->with([
    'deleteSection' => [fn ($pages, $t) => $pages['show']->call('deleteSection', $t->sections()->first()->id)],
    'moveSectionDown' => [fn ($pages, $t) => $pages['show']->call('moveSectionDown', $t->sections()->first()->id)],
    'moveSectionUp' => [fn ($pages, $t) => $pages['show']->call('moveSectionUp', $t->sections()->get()[1]->id)],
    'deleteField' => [fn ($pages, $t) => $pages['show']->call('deleteField', $t->fields()->first()->id)],
    'moveFieldDown' => [fn ($pages, $t) => $pages['show']->call('moveFieldDown', $t->fields()->first()->id)],
    'moveFieldUp' => [fn ($pages, $t) => $pages['show']->call('moveFieldUp', $t->fields()->get()[1]->id)],
    'deleteItem' => [fn ($pages, $t) => $pages['show']->call('deleteItem', $t->items()->first()->id)],
    'moveDown' => [fn ($pages, $t) => $pages['show']->call('moveDown', $t->items()->first()->id)],
    'reorder' => [fn ($pages, $t) => $pages['show']->call('reorder', $t->items()->pluck('id')->reverse()->values()->all())],
    'open section' => [fn ($pages) => $pages['section']->call('open')],
    'save section' => [fn ($pages) => $pages['section']->set('form.title', 'Hijacked')->call('save')],
    'open field' => [fn ($pages) => $pages['field']->call('open')],
    'save field' => [fn ($pages) => $pages['field']->set('form.label', 'Hijacked')->call('save')],
    'save item' => [fn ($pages) => $pages['item']->set('form.label', 'Hijacked')->call('save')],
]);

it('lets only administrators preview a checklist document', function () {
    $template = seededComputerChecklist();
    $url = route('checklist-templates.document', $template);

    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

    $response = $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
    expect($response->headers->get('content-type'))->toStartWith('application/pdf');
});

it('has no preview for a checklist without a document template', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('checklist-templates.document', ChecklistTemplates::factory()->withItems()->create()))->assertNotFound();
});

it('gives a completed log\'s document to any signed-in user, not to guests', function () {
    $log = startDraft(User::factory()->create(), desktopWithComputerChecklist());
    completeDraft($log);
    $url = route('maintenance-logs.document', $log);

    $this->actingAs(User::factory()->create())->get($url)->assertOk();
    auth()->logout();
    $this->get($url)->assertRedirect(route('login'));
});

it('has no document for a draft, even for its own technician', function () {
    $user = User::factory()->create();
    $log = startDraft($user, desktopWithComputerChecklist());

    $this->get(route('maintenance-logs.document', $log))->assertNotFound();
    $this->actingAs(User::factory()->admin()->create())->get(route('maintenance-logs.document', $log))->assertNotFound();
});

it('has no document for a checklist without a document template', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('maintenance-logs.document', MaintenanceLogs::factory()->completed()->create()))->assertNotFound();
});

it('limits how often the document can be requested', function () {
    $this->actingAs(User::factory()->create());
    $url = route('maintenance-logs.document', MaintenanceLogs::factory()->completed()->create());

    foreach (range(1, 30) as $attempt) {
        $this->get($url)->assertNotFound();
    }

    $this->get($url)->assertTooManyRequests();
});

it('will not let another user edit, save, complete or discard someone else\'s draft', function () {
    $log = startDraft(User::factory()->create(), desktopWithComputerChecklist());
    $page = Livewire::test(Edit::class, ['log' => $log])->set('form.answers', passingAnswers($log))->set('form.condition_after', 'serviceable');
    $this->actingAs(User::factory()->create());

    $this->get(route('maintenance-logs.edit', $log))->assertForbidden();
    $this->get(route('maintenance-logs.show', $log))->assertOk();
    $page->call('save')->assertForbidden();

    expect($log->fresh()->status)->toBe(MaintenanceLogStatus::Draft)
        ->and($log->items()->whereNotNull('response')->count())->toBe(0);
});

it('changes nothing on another log through answer, remark or header ids it does not own', function () {
    $device = desktopWithComputerChecklist();
    $victim = startDraft(User::factory()->create(), $device);
    $attacker = User::factory()->create();
    $mine = startDraft($attacker, Devices::factory()->mapped($device->itemTypeMapping->equipmentType)->create());
    $item = $victim->items()->first();
    $field = logField($victim, 'COMPUTER NAME');
    $dateField = logField($mine, 'DATE & TIME STARTED');

    Livewire::test(Edit::class, ['log' => $mine])
        ->set("form.answers.{$item->id}", ['response' => 'non_functional', 'remarks' => 'tampered'])
        ->set("form.fields.{$field->id}", 'tampered')
        ->set("form.fields.{$dateField->id}", 'tampered')
        ->call('save')
        ->assertHasNoErrors();

    expect($item->fresh()->only(['response', 'remarks']))->toBe(['response' => null, 'remarks' => null])
        ->and($field->fresh()->value)->toBeNull()
        ->and($dateField->fresh()->value)->toBeNull()
        ->and($dateField->fresh()->source->value)->toBe('started_at');
});

it('decides pass or fail on the server, whatever the browser sends', function () {
    $log = startDraft(User::factory()->create(), desktopWithComputerChecklist());
    $item = $log->items()->first();

    Livewire::test(Edit::class, ['log' => $log])
        ->set("form.answers.{$item->id}", ['response' => 'non_functional', 'remarks' => '', 'is_passed' => true])
        ->call('save')
        ->assertHasNoErrors();

    expect((bool) $item->fresh()->is_passed)->toBeFalse();
});

it('does not let the browser choose the log being edited', function (string $property) {
    $device = desktopWithComputerChecklist();
    $victim = startDraft(User::factory()->create(), $device);
    $other = Devices::factory()->mapped($device->itemTypeMapping->equipmentType)->create();
    $page = Livewire::test(Edit::class, ['log' => startDraft(User::factory()->create(), $other)]);

    $page->set($property, $victim->id);
})->with(['form.logId', 'form.deviceId', 'logId'])->throws(Exception::class, 'Cannot update locked property');

it('does not take the technician\'s name from the browser', function () {
    $log = startDraft(User::factory()->create(['name' => 'Tess Technician']), desktopWithComputerChecklist());
    $page = Livewire::test(Edit::class, ['log' => $log]);

    try {
        $page->set('form.conducted_by_name', 'Forged Name');
    } catch (Throwable) {
        // Refusing the unknown property outright is just as good.
    }

    completeDraft($log);

    expect($log->conducted_by_name)->toBe('Tess Technician');
});

it('prints HTML typed by users as text, on screen and on paper', function () {
    $payload = fn (string $where): string => "<img src=x onerror=alert('{$where}')>";
    $template = seededComputerChecklist();
    $template->documentTemplate->update(['entity_name' => $payload('entity'), 'service_line' => $payload('service')]);
    $template->update(['document_title' => $payload('title')]);
    $template->sections()->first()->update(['title' => $payload('heading')]);
    $user = User::factory()->create(['name' => $payload('name'), 'position' => $payload('position')]);
    $log = startDraft($user, Devices::factory()->mapped($template->equipmentType)->create());
    $answers = passingAnswers($log);
    $answers[array_key_first($answers)]['remarks'] = $payload('remark');
    completeDraft($log, ['form.answers' => $answers, 'form.verified_by_name' => $payload('verifier')]);

    $data = null;
    View::composer('pdf.computer-maintenance-checklist', function ($view) use (&$data) {
        $data = $view->getData();
    });
    $pdf = (string) $this->get(route('maintenance-logs.document', $log))->assertOk()->getContent();
    $html = view('pdf.computer-maintenance-checklist', $data)->render();
    $page = (string) $this->get(route('maintenance-logs.show', $log))->assertOk()->getContent();

    expect($html)->not->toContain('<img src=x')
        ->and($page)->not->toContain('<img src=x')
        ->and($page)->toContain(e($payload('remark')), e($payload('heading')));

    foreach (['entity', 'service', 'title', 'heading', 'name', 'position', 'remark', 'verifier'] as $where) {
        expect($html)->toContain(e($payload($where)));
    }

    // The text is wrapped to the column, so compare without the spaces the line breaks add or remove.
    $printed = preg_replace('/\s+/', '', pdfText($pdf));
    expect($printed)->toContain("onerror=alert('remark')>", "onerror=alert('title')>");
});

it('prints HTML in names as text on the setup page', function () {
    $template = seededComputerChecklist();
    $template->sections()->first()->update(['title' => '<script>alert(1)</script>']);
    $template->fields()->first()->update(['label' => '<script>alert(2)</script>']);

    $page = (string) $this->actingAs(User::factory()->admin()->create())->get(route('checklist-templates.show', $template))->assertOk()->getContent();

    expect($page)->not->toContain('<script>alert(1)')->not->toContain('<script>alert(2)')
        ->toContain('&lt;script&gt;alert(1)', '&lt;script&gt;alert(2)');
});

it('ignores a new order that is not exactly the checklist\'s own items, creating no version', function (Closure $tamper) {
    [$own, $foreign] = ownAndForeignChecklist();
    $this->actingAs(User::factory()->admin()->create());
    $states = [checklistState($own), checklistState($foreign)];
    // Reversed, so that accepting any of it would visibly change the order.
    $ids = $own->items()->pluck('id')->reverse()->values()->all();

    Livewire::test(Show::class, ['template' => $own])
        ->call('reorder', $tamper($ids, $foreign->items()->pluck('id')->all()))
        ->assertNoRedirect();

    expect([checklistState($own), checklistState($foreign)])->toBe($states);
})->with([
    'another checklist\'s items' => [fn (array $ids, array $foreign) => $foreign],
    'one foreign id swapped in' => [fn (array $ids, array $foreign) => [$foreign[0], ...array_slice($ids, 1)]],
    'one extra id' => [fn (array $ids, array $foreign) => [...$ids, $foreign[0]]],
    'one missing' => [fn (array $ids) => array_slice($ids, 1)],
    'a duplicate in place of one' => [fn (array $ids) => [$ids[0], ...array_slice($ids, 0, -1)]],
    'a duplicate added' => [fn (array $ids) => [...$ids, $ids[0]]],
    'nothing' => [fn () => []],
]);

it('still saves a complete new order on a checklist in use, as a new version', function () {
    [$own] = ownAndForeignChecklist();
    $this->actingAs(User::factory()->admin()->create());
    $before = $own->items()->pluck('label')->all();

    Livewire::test(Show::class, ['template' => $own])
        ->call('reorder', $own->items()->pluck('id')->reverse()->values()->all())
        ->assertRedirect();

    $copy = ChecklistTemplates::query()->where('equipment_type_id', $own->equipment_type_id)->where('version', 2)->sole();
    expect($copy->items()->pluck('label')->all())->toBe(array_reverse($before))
        ->and($own->items()->pluck('label')->all())->toBe($before);
});

it('refuses to change a checklist\'s document template for someone who is not an administrator', function (string $action) {
    $template = seededComputerChecklist();
    $original = $template->document_template_id;
    $this->actingAs(User::factory()->admin()->create());
    $modal = Livewire::test(ChecklistEdit::class)->call('open', $template->id)->set('form.document_template_id', '');
    $this->actingAs(User::factory()->create());

    $modal->call($action, ...($action === 'open' ? [$template->id] : []))->assertForbidden();

    expect($template->fresh()->document_template_id)->toBe($original)->and(ChecklistTemplates::count())->toBe(2);
})->with(['open', 'save']);
