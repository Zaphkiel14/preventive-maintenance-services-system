<?php

namespace App\Livewire\ImsItemMappings;

use App\Livewire\Forms\ImsItemMappingForm;
use App\Models\EquipmentTypes;
use App\Models\ImsItemTypeMappings;
use App\Services\ImsClient;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;
use RuntimeException;

/**
 * Modal (name: ims-item-mapping-edit) that maps one IMS catalogue item to an equipment type. Open it with the
 * Livewire event `edit-ims-item-mapping` and the IMS item id. The code and name are read from IMS (or the saved
 * mapping), never taken from the browser.
 */
class Edit extends Component
{
    public ImsItemMappingForm $form;

    public function mount(): void
    {
        $this->form->initialize();
    }

    #[On('edit-ims-item-mapping')]
    public function open(int $imsInventoryItemId): void
    {
        Gate::authorize('manage-maintenance-setup');
        $code = null;
        $name = null;
        $known = false;

        try {
            foreach (app(ImsClient::class)->ictItems() as $item) {
                if ($item['id'] === $imsInventoryItemId) {
                    [$code, $name, $known] = [$item['item_code'] ?? null, $item['name'] ?? null, true];
                }
            }
        } catch (ConnectionException|RequestException|RuntimeException) {
            // Fall back to the saved snapshot below.
        }

        if (! $known) {
            $mapping = ImsItemTypeMappings::query()->where('ims_inventory_item_id', $imsInventoryItemId)->first();

            if ($mapping === null) {
                Flux::toast(variant: 'danger', text: __('That IMS item could not be found.'));

                return;
            }

            [$code, $name] = [$mapping->ims_item_code, $mapping->ims_item_name];
        }

        $this->form->load($imsInventoryItemId, $code, $name);

        Flux::modal('ims-item-mapping-edit')->show();
    }

    public function save(): void
    {
        Gate::authorize('manage-maintenance-setup');
        $this->form->store();

        Flux::modal('ims-item-mapping-edit')->close();
        Flux::toast(variant: 'success', text: __('Mapping saved.'));
        $this->dispatch('ims-item-mapping-saved');
    }

    public function render(): View
    {
        /** @var Collection<int, EquipmentTypes> $types */
        $types = EquipmentTypes::query()->active()->orderBy('name')->get();

        return view('livewire.ims-item-mappings.edit', ['types' => $types]);
    }
}
