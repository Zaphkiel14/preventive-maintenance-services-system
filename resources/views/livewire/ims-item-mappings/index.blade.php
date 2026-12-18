<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl" level="1">{{ __('IMS item mapping') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Match each item in the inventory system to an equipment type so its devices can be maintained.') }}</flux:text>
        </div>

        <flux:button icon="arrow-path" wire:click="syncNow" wire:loading.attr="disabled" wire:target="syncNow">
            <span wire:loading.remove wire:target="syncNow">{{ __('Sync from IMS') }}</span>
            <span wire:loading wire:target="syncNow">{{ __('Syncing…') }}</span>
        </flux:button>
    </div>

    @if ($this->imsError)
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="__('The inventory system could not be reached')">
            <flux:callout.text>{{ $this->imsError }} {{ __('Showing saved mappings only.') }}</flux:callout.text>
        </flux:callout>
    @endif

    @if ($this->unmappedCount > 0)
        <flux:callout variant="warning" icon="exclamation-circle">
            <flux:callout.text>{{ trans_choice(':count item needs classification.|:count items need classification.', $this->unmappedCount) }}</flux:callout.text>
        </flux:callout>
    @endif

    <div class="flex flex-wrap items-end gap-3">
        <flux:input wire:model.live.debounce.300ms="search" type="search" icon="magnifying-glass" :label="__('Search items')" :placeholder="__('Search by code or name')" class="w-full sm:w-72" />

        <flux:radio.group wire:model.live="filter" variant="segmented" :label="__('Show')">
            <flux:radio value="all" :label="__('All items')" />
            <flux:radio value="unmapped" :label="__('Needs classification')" />
        </flux:radio.group>
    </div>

    <x-result-count :total="$this->rows->count()" />

    <flux:card class="p-0">
        <flux:table class="stack-table">
            <flux:table.columns>
                <flux:table.column>{{ __('Item code') }}</flux:table.column>
                <flux:table.column>{{ __('Item name') }}</flux:table.column>
                <flux:table.column>{{ __('Equipment type') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Devices') }}</flux:table.column>
                <flux:table.column><span class="sr-only">{{ __('Actions') }}</span></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->rows as $row)
                    <flux:table.row :key="$row['ims_inventory_item_id']">
                        <flux:table.cell data-label="{{ __('Item code') }}"><code class="text-xs">{{ $row['code'] }}</code></flux:table.cell>
                        <flux:table.cell data-label="{{ __('Item name') }}" class="font-medium text-zinc-800 dark:text-white">
                            {{ $row['name'] }}
                            @unless ($row['in_ims'])
                                <flux:text size="sm" class="block">{{ __('No longer in IMS') }}</flux:text>
                            @endunless
                        </flux:table.cell>
                        <flux:table.cell data-label="{{ __('Equipment type') }}">
                            @if ($row['equipment_type_name'])
                                {{ $row['equipment_type_name'] }}
                            @else
                                <flux:badge size="sm" color="amber" icon="exclamation-circle">{{ __('Needs classification') }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell data-label="{{ __('Devices') }}" align="end">{{ $row['device_count'] }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="sm" variant="{{ $row['equipment_type_id'] ? 'ghost' : 'primary' }}"
                                    x-on:click="$dispatch('edit-ims-item-mapping', { imsInventoryItemId: {{ $row['ims_inventory_item_id'] }} })">
                                    {{ $row['equipment_type_id'] ? __('Change') : __('Classify') }}
                                </flux:button>

                                @if ($row['equipment_type_id'])
                                    <flux:button size="sm" variant="ghost" icon="x-mark" :aria-label="__('Remove mapping for :name', ['name' => $row['name']])"
                                        x-on:click="$dispatch('confirm-action', {
                                            title: {{ \Illuminate\Support\Js::from(__('Remove this mapping?')) }},
                                            message: {{ \Illuminate\Support\Js::from(__(':name will go back to needing classification.', ['name' => $row['name']])) }},
                                            confirmLabel: {{ \Illuminate\Support\Js::from(__('Remove mapping')) }},
                                            destructive: true,
                                            run: () => $wire.unmap({{ $row['ims_inventory_item_id'] }}),
                                        })" />
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="py-10 text-center">
                            <flux:text>{{ $search !== '' || $filter === 'unmapped' ? __('No items match.') : __('No items yet. Use Sync from IMS to load them.') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <livewire:ims-item-mappings.edit />
</div>
