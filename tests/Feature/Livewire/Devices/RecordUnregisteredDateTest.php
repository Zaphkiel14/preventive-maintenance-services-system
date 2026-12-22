<?php

use App\Livewire\Devices\RecordUnregistered;
use App\Models\Devices;
use App\Models\EquipmentTypes;
use App\Models\User;
use Livewire\Livewire;

it('keeps working after the browser sends null for a cleared acquisition date', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(RecordUnregistered::class)
        ->call('open')
        ->set('form.date_acquired', null)
        ->set('form.equipment_type_id', EquipmentTypes::factory()->create()->id)
        ->set('form.description', 'Old desktop in records room')
        ->call('save')
        ->assertHasNoErrors();

    expect(Devices::sole()->date_acquired)->toBeNull();
});
