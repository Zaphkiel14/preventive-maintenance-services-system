<?php

use App\Livewire\ChecklistTemplates\Show;
use App\Models\ChecklistTemplateItems;
use App\Models\ChecklistTemplates;
use App\Models\EquipmentTypes;
use App\Models\MaintenanceLogs;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

/**
 * A template with three items labelled A, B, C in that order.
 */
function templateWithItems(array $attributes = []): ChecklistTemplates
{
    $template = ChecklistTemplates::factory()->create($attributes);

    foreach (['A', 'B', 'C'] as $position => $label) {
        ChecklistTemplateItems::factory()->for($template, 'checklistTemplate')->create(['label' => $label, 'sort_order' => $position + 1]);
    }

    return $template;
}

/** @return list<string> */
function itemLabels(ChecklistTemplates $template): array
{
    return $template->items()->pluck('label')->all();
}

it('edits a template without logs in place', function () {
    $template = templateWithItems();
    $itemB = $template->items()->where('label', 'B')->sole();

    Livewire::test(Show::class, ['template' => $template])->call('deleteItem', $itemB->id);

    expect(itemLabels($template))->toBe(['A', 'C'])
        ->and(ChecklistTemplates::count())->toBe(1);
});

it('creates a new active version instead of changing a template that has logs', function () {
    $template = templateWithItems(['version' => 1, 'is_active' => true]);
    MaintenanceLogs::factory()->for($template, 'checklistTemplate')->create();
    $itemB = $template->items()->where('label', 'B')->sole();

    $component = Livewire::test(Show::class, ['template' => $template])->call('deleteItem', $itemB->id);

    $newVersion = ChecklistTemplates::where('version', 2)->sole();
    $component->assertRedirect(route('checklist-templates.show', $newVersion));
    expect(itemLabels($template))->toBe(['A', 'B', 'C'])
        ->and(itemLabels($newVersion))->toBe(['A', 'C'])
        ->and($template->fresh()->is_active)->toBeFalse()
        ->and($newVersion->is_active)->toBeTrue();
});

it('does not replace the active checklist when an old version is edited', function () {
    $type = EquipmentTypes::factory()->create();
    $old = templateWithItems(['equipment_type_id' => $type->id, 'version' => 1, 'is_active' => false]);
    MaintenanceLogs::factory()->for($old, 'checklistTemplate')->create();
    $current = templateWithItems(['equipment_type_id' => $type->id, 'version' => 2, 'is_active' => true]);

    Livewire::test(Show::class, ['template' => $old])->call('moveDown', $old->items()->where('label', 'A')->sole()->id);

    expect($current->fresh()->is_active)->toBeTrue()
        ->and(ChecklistTemplates::where('equipment_type_id', $type->id)->where('is_active', true)->count())->toBe(1);
});

it('moves an item down one place', function () {
    $template = templateWithItems();

    Livewire::test(Show::class, ['template' => $template])->call('moveDown', $template->items()->where('label', 'A')->sole()->id);

    expect(itemLabels($template))->toBe(['B', 'A', 'C']);
});

it('saves a drag-and-drop order', function () {
    $template = templateWithItems();
    $ids = $template->items()->pluck('id', 'label');

    Livewire::test(Show::class, ['template' => $template])->call('reorder', [$ids['C'], $ids['A'], $ids['B']]);

    expect(itemLabels($template))->toBe(['C', 'A', 'B']);
});

it('cannot delete an item that belongs to another template', function () {
    $template = templateWithItems();
    $other = templateWithItems();
    $foreignItem = $other->items()->first();

    Livewire::test(Show::class, ['template' => $template])->call('deleteItem', $foreignItem->id);

    expect($foreignItem->fresh())->not->toBeNull();
});

it('keeps only one active checklist per equipment type', function () {
    $type = EquipmentTypes::factory()->create();
    $first = ChecklistTemplates::factory()->create(['equipment_type_id' => $type->id, 'is_active' => true]);
    $second = ChecklistTemplates::factory()->create(['equipment_type_id' => $type->id, 'is_active' => false]);

    Livewire::test(Show::class, ['template' => $second])->call('activate');

    expect($second->fresh()->is_active)->toBeTrue()
        ->and($first->fresh()->is_active)->toBeFalse();
});

it('forbids a technician from changing a checklist', function () {
    $template = templateWithItems();
    $this->actingAs(User::factory()->create());

    Livewire::test(Show::class, ['template' => $template])->assertForbidden();
});
