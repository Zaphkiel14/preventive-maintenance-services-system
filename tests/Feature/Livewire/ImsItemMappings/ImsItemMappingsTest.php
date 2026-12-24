<?php

use App\Livewire\ImsItemMappings\Edit;
use App\Livewire\ImsItemMappings\Index;
use App\Models\EquipmentTypes;
use App\Models\ImsItemTypeMappings;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    config(['services.ims.url' => 'https://ims.test', 'services.ims.token' => 'pmss-token']);
    Http::preventStrayRequests();
    $this->actingAs(User::factory()->admin()->create());
});

function fakeImsItems(): void
{
    Http::fake([
        'https://ims.test/api/v1/ict-items*' => Http::response(['data' => [
            ['id' => 12, 'item_code' => 'ICT-012', 'name' => 'Desktop Computer Set'],
            ['id' => 13, 'item_code' => 'ICT-013', 'name' => 'Laser Printer'],
        ], 'next_page_url' => null]),
    ]);
}

it('flags IMS items with no mapping as needing classification', function () {
    fakeImsItems();
    ImsItemTypeMappings::factory()->create(['ims_inventory_item_id' => 12]);

    $component = Livewire::test(Index::class);

    expect($component->get('unmappedCount'))->toBe(1);
    $unmapped = collect($component->get('rows')->items())->firstWhere('ims_inventory_item_id', 13);
    expect($unmapped['equipment_type_id'])->toBeNull()
        ->and($unmapped['in_ims'])->toBeTrue();
});

it('shows saved mappings and an error instead of failing when IMS is not configured', function () {
    config(['services.ims.token' => null]);
    ImsItemTypeMappings::factory()->create(['ims_inventory_item_id' => 12]);

    $component = Livewire::test(Index::class)->assertOk();

    expect($component->get('imsError'))->not->toBeNull()
        ->and(collect($component->get('rows')->items())->pluck('ims_inventory_item_id')->all())->toBe([12]);
});

it('maps an IMS item to a type using the name IMS reports', function () {
    fakeImsItems();
    $type = EquipmentTypes::factory()->create();

    Livewire::test(Edit::class)
        ->call('open', 13)
        ->set('form.equipment_type_id', $type->id)
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('ims-item-mapping-saved');

    $mapping = ImsItemTypeMappings::sole();
    expect($mapping->ims_inventory_item_id)->toBe(13)
        ->and($mapping->ims_item_name)->toBe('Laser Printer')
        ->and($mapping->equipment_type_id)->toBe($type->id);
});

it('refuses to map an item to an inactive type', function () {
    fakeImsItems();
    $type = EquipmentTypes::factory()->inactive()->create();

    Livewire::test(Edit::class)
        ->call('open', 13)
        ->set('form.equipment_type_id', $type->id)
        ->call('save')
        ->assertHasErrors(['form.equipment_type_id']);

    expect(ImsItemTypeMappings::count())->toBe(0);
});

it('refuses an IMS item id, code or name changed in the browser', function (string $field, mixed $value) {
    fakeImsItems();

    Livewire::test(Edit::class)
        ->call('open', 13)
        ->set("form.{$field}", $value);
})->with([
    'item id' => ['ims_inventory_item_id', 999],
    'item code' => ['ims_item_code', 'FAKE-1'],
    'item name' => ['ims_item_name', 'Tampered'],
])->throws(Exception::class, 'Cannot update locked property');

it('removes a mapping', function () {
    fakeImsItems();
    ImsItemTypeMappings::factory()->create(['ims_inventory_item_id' => 12]);

    Livewire::test(Index::class)->call('unmap', 12);

    expect(ImsItemTypeMappings::count())->toBe(0);
});
