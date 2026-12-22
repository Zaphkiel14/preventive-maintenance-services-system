<?php

use App\Enums\ChecklistResponseType;
use App\Enums\PrintColumn;
use App\Livewire\ChecklistTemplates\Edit;
use App\Livewire\ChecklistTemplates\FieldEdit;
use App\Livewire\ChecklistTemplates\ItemEdit;
use App\Livewire\ChecklistTemplates\SectionEdit;
use App\Livewire\ChecklistTemplates\Show;
use App\Models\ChecklistTemplates;
use App\Models\DocumentTemplates;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

/** @return list<string> */
function labelsOfSection(ChecklistTemplates $template, string $title): array
{
    return $template->sections()->where('title', $title)->sole()->items()->pluck('label')->all();
}

it('copies the document details, fields, sections and items into the new version, leaving the old one as it was', function () {
    $template = seededComputerChecklist();
    MaintenanceLogs::factory()->for($template, 'checklistTemplate')->create();
    $section = $template->sections()->where('title', 'HARDWARE')->sole();
    $snapshot = fn (ChecklistTemplates $checklist): array => [
        $checklist->only(['document_template_id', 'document_title', 'document_revision']),
        $checklist->fields()->get()->map->only(['label', 'source', 'print_column', 'sort_order'])->all(),
        $checklist->sections()->get()->map->only(['title', 'subtitle', 'print_column', 'item_heading', 'status_heading', 'remarks_heading'])->all(),
        $checklist->items()->with('section')->get()->map(fn ($item) => [$item->label, $item->is_sub_item, $item->is_required, $item->section->title])->all(),
    ];
    $before = $snapshot($template);

    Livewire::test(SectionEdit::class, ['templateId' => $template->id])
        ->call('open', $section->id)
        ->set('form.title', 'HARDWARE CARE')
        ->call('save')
        ->assertHasNoErrors();

    $copy = ChecklistTemplates::query()->where('equipment_type_id', $template->equipment_type_id)->where('version', 2)->sole();
    $expected = $before;
    $expected[2][4]['title'] = 'HARDWARE CARE';
    foreach ($expected[3] as &$row) {
        $row[3] = $row[3] === 'HARDWARE' ? 'HARDWARE CARE' : $row[3];
    }

    expect($snapshot($template->fresh()))->toBe($before)
        ->and($snapshot($copy))->toBe($expected)
        ->and($copy->is_active)->toBeTrue()
        ->and($template->fresh()->is_active)->toBeFalse();
});

it('keeps an old log under its own headings after the checklist changes', function () {
    $user = User::factory()->create();
    $device = desktopWithComputerChecklist();
    $log = startDraft($user, $device);
    completeDraft($log);
    $template = $log->checklistTemplate;
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(SectionEdit::class, ['templateId' => $template->id])
        ->call('open', $template->sections()->first()->id)->set('form.title', 'A. RENAMED SECTION')->call('save')->assertHasNoErrors();
    $copy = ChecklistTemplates::query()->where('equipment_type_id', $template->equipment_type_id)->latest('version')->first();
    Livewire::test(FieldEdit::class, ['templateId' => $copy->id])
        ->call('open', $copy->fields()->first()->id)->set('form.label', 'RENAMED FIELD')->call('save')->assertHasNoErrors();

    $this->get(route('maintenance-logs.show', $log))->assertOk()
        ->assertSee(['A. EXTERIOR PHYSICAL COMPONENT', 'COMPUTER MODEL'])
        ->assertDontSee(['A. RENAMED SECTION', 'RENAMED FIELD']);
});

it('saves the document details', function () {
    $template = ChecklistTemplates::factory()->create();
    $document = DocumentTemplates::factory()->create();

    Livewire::test(Edit::class)
        ->call('open', $template->id)
        ->set('form.document_template_id', $document->id)
        ->set('form.document_title', 'MY TITLE')
        ->set('form.document_revision', "Line 1\nLine 2")
        ->call('save')
        ->assertHasNoErrors();

    expect($template->fresh()->only(['document_template_id', 'document_title', 'document_revision']))
        ->toBe(['document_template_id' => $document->id, 'document_title' => 'MY TITLE', 'document_revision' => "Line 1\nLine 2"]);
});

it('refuses an unknown document template or a revision box over six lines', function (string $property, int|string $value) {
    $template = ChecklistTemplates::factory()->create();

    Livewire::test(Edit::class)->call('open', $template->id)->set($property, $value)->call('save')->assertHasErrors([$property]);

    expect($template->fresh()->document_template_id)->toBeNull();
})->with([
    'unknown template' => ['form.document_template_id', 999999],
    'seven lines' => ['form.document_revision', "1\n2\n3\n4\n5\n6\n7"],
]);

it('creates a new version when a used checklist changes its document template', function (bool $none) {
    $template = seededComputerChecklist();
    MaintenanceLogs::factory()->for($template, 'checklistTemplate')->create();
    $old = $template->document_template_id;
    $new = $none ? null : DocumentTemplates::query()->where('name', 'New')->sole()->id;

    Livewire::test(Edit::class)->call('open', $template->id)
        // The "No printed document" option sends the empty string.
        ->set('form.document_template_id', $new ?? '')
        ->call('save')
        ->assertHasNoErrors();

    $copy = ChecklistTemplates::query()->where('equipment_type_id', $template->equipment_type_id)->where('version', 2)->sole();
    expect($template->fresh()->document_template_id)->toBe($old)
        ->and($copy->document_template_id)->toBe($new)
        ->and($copy->is_active)->toBeTrue();
})->with(['to the New template' => false, 'to no printed document' => true]);

it('shows which document template a checklist prints with', function () {
    $template = seededComputerChecklist();
    $template->documentTemplate->update(['name' => 'Very Own Letterhead']);

    $this->get(route('checklist-templates.show', $template))->assertOk()->assertSee('Very Own Letterhead');
});

it('adds a section, a header field and a sub-item in that section', function () {
    $template = ChecklistTemplates::factory()->create();

    Livewire::test(SectionEdit::class, ['templateId' => $template->id])
        ->call('open')->set('form.title', 'E. NETWORK')->set('form.print_column', 'right')->call('save')->assertHasNoErrors();
    Livewire::test(FieldEdit::class, ['templateId' => $template->id])
        ->call('open')->set('form.label', 'IP ADDRESS')->set('form.print_column', 'right')->call('save')->assertHasNoErrors();
    $section = $template->sections()->sole();
    Livewire::test(ItemEdit::class, ['templateId' => $template->id])
        ->call('open', null, $section->id)
        ->set('form.label', 'Cable')->set('form.is_sub_item', true)->set('form.response_type', ChecklistResponseType::ComponentStatus->value)
        ->call('save')->assertHasNoErrors();

    expect($section->print_column)->toBe(PrintColumn::Right)
        ->and($template->fields()->sole()->label)->toBe('IP ADDRESS')
        ->and($section->items()->sole()->only(['label', 'is_sub_item']))->toBe(['label' => 'Cable', 'is_sub_item' => true]);
});

it('requires the headings and labels', function (string $component, string $property) {
    $template = ChecklistTemplates::factory()->create();

    Livewire::test($component, ['templateId' => $template->id])
        ->call('open')->set($property, '')->call('save')->assertHasErrors([$property]);
})->with([
    'section title' => [SectionEdit::class, 'form.title'],
    'status heading' => [SectionEdit::class, 'form.status_heading'],
    'remarks heading' => [SectionEdit::class, 'form.remarks_heading'],
    'field label' => [FieldEdit::class, 'form.label'],
]);

it('deletes a section together with its items only', function () {
    $template = seededComputerChecklist();

    Livewire::test(Show::class, ['template' => $template])->call('deleteSection', $template->sections()->where('title', 'HARDWARE')->sole()->id);

    expect($template->sections()->count())->toBe(4)->and($template->items()->count())->toBe(63);
});

it('moves a section only within its printed column', function () {
    $template = seededComputerChecklist();
    $section = fn (string $title): int => $template->sections()->where('title', $title)->sole()->id;
    $titles = fn (): array => $template->sections()->pluck('title')->all();
    $original = $titles();
    $page = Livewire::test(Show::class, ['template' => $template]);

    // First of the right column: nothing above it on that side.
    $page->call('moveSectionUp', $section('C. SOFTWARE COMPONENTS'));
    expect($titles())->toBe($original);

    $page->call('moveSectionDown', $section('A. EXTERIOR PHYSICAL COMPONENT'));
    expect($titles())->toBe([
        'B. INTERIOR CPU COMPONENTS', 'A. EXTERIOR PHYSICAL COMPONENT', 'C. SOFTWARE COMPONENTS', 'D. UTILITY TOOLS', 'HARDWARE',
    ]);
});

it('moves a main item together with its sub-items, within its section', function () {
    $template = seededComputerChecklist();
    $title = 'A. EXTERIOR PHYSICAL COMPONENT';
    $item = fn (string $label): int => $template->items()->where('label', $label)->sole()->id;

    Livewire::test(Show::class, ['template' => $template])->call('moveDown', $item('Wires:'));

    expect(array_slice(labelsOfSection($template, $title), 7, 5))
        ->toBe(['AVR', 'USB Ports (1,2,3,4,5,6,7,8)', 'Wires:', 'Power Cord/Adapter Charger', 'UTP Cables'])
        ->and(labelsOfSection($template, $title))->toHaveCount(18);
});

it('does not move an item out of its section', function () {
    $template = seededComputerChecklist();
    $first = $template->items()->where('label', 'CMOS Battery')->sole();

    Livewire::test(Show::class, ['template' => $template])->call('moveUp', $first->id);

    expect(labelsOfSection($template, 'B. INTERIOR CPU COMPONENTS')[0])->toBe('CMOS Battery')
        ->and(labelsOfSection($template, 'A. EXTERIOR PHYSICAL COMPONENT'))->toHaveCount(18);
});

it('takes a main item\'s sub-items along when it moves to another section', function () {
    $template = seededComputerChecklist();
    $wires = $template->items()->where('label', 'Wires:')->sole();
    $target = $template->sections()->where('title', 'HARDWARE')->sole();

    Livewire::test(ItemEdit::class, ['templateId' => $template->id])
        ->call('open', $wires->id)->set('form.section_id', $target->id)->call('save')->assertHasNoErrors();

    expect(array_slice(labelsOfSection($template, 'HARDWARE'), 3))->toBe(['Wires:', 'Power Cord/Adapter Charger', 'UTP Cables', 'Printer Cables']);
});

it('takes an item out of its section when "No section" is chosen', function () {
    $template = seededComputerChecklist();
    $item = $template->items()->where('label', 'BIOS')->sole();

    $modal = Livewire::test(ItemEdit::class, ['templateId' => $template->id])->call('open', $item->id);

    // The option's value is the empty string; "null" would reach ?int section_id as text.
    expect($modal->html())->toMatch('/<option[^>]*\svalue=""[^>]*>\s*No section\s*</')
        ->not->toContain('value="null"');

    $modal->set('form.section_id', '')->call('save')->assertHasNoErrors();

    expect($item->fresh()->section_id)->toBeNull();
});
