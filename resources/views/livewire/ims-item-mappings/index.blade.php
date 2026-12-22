<flux:card>
    <div class="mb-4">
        <flux:heading size="xl" level="1">{{ __('IMS item mapping') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Match each item in the inventory system to an equipment type so its devices can be maintained.') }}</flux:text>
    </div>

    @if ($this->imsError)
        <flux:callout class="mb-4" variant="danger" icon="exclamation-triangle" :heading="__('The inventory system could not be reached')">
            <flux:callout.text>{{ $this->imsError }} {{ __('Showing saved mappings only.') }}</flux:callout.text>
        </flux:callout>
    @endif

    @if ($this->unmappedCount > 0)
        <flux:callout class="mb-4" variant="warning" icon="exclamation-circle">
            <flux:callout.text>{{ trans_choice(':count item needs classification.|:count items need classification.', $this->unmappedCount) }}</flux:callout.text>
        </flux:callout>
    @endif

    {{-- Toolbar --}}
    <div class="mb-4 flex flex-col gap-2 md:flex-row md:items-center">
        <div class="md:flex-1">
            <flux:input wire:model.live.debounce.300ms="search" type="search" size="sm" icon="magnifying-glass" :aria-label="__('Search items')" :placeholder="__('Search by code or name')" />
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:radio.group wire:model.live="filter" variant="segmented" size="sm" :aria-label="__('Show')">
                <flux:radio value="all" :label="__('All items')" />
                <flux:radio value="unmapped" :label="__('Needs classification')" />
            </flux:radio.group>

            <flux:button size="sm" icon="arrow-path" wire:click="syncNow" wire:loading.attr="disabled" wire:target="syncNow">
                <span wire:loading.remove wire:target="syncNow">{{ __('Sync from IMS') }}</span>
                <span wire:loading wire:target="syncNow">{{ __('Syncing…') }}</span>
            </flux:button>
        </div>
    </div>

    <x-table-sort :options="$this->sortOptions()" :sort-by="$sortBy" :direction="$sortDirection" default-order />
    <x-result-count :total="$this->rows->count()" />

    <flux:table class="stack-table transition-opacity"
        wire:loading.delay.class="opacity-60" wire:target="search,filter,sort">
        <flux:table.columns>
            <flux:table.column sortable :sorted="$sortBy === 'code'" :aria-sort="$sortBy === 'code' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('code')">
                {{ __('Item code') }}
            </flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'name'" :aria-sort="$sortBy === 'name' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('name')">
                {{ __('Item name') }}
            </flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'equipment_type'" :aria-sort="$sortBy === 'equipment_type' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('equipment_type')">
                {{ __('Equipment type') }}
            </flux:table.column>
            <flux:table.column align="end" sortable :sorted="$sortBy === 'device_count'" :aria-sort="$sortBy === 'device_count' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('device_count')">
                {{ __('Devices') }}
            </flux:table.column>
            <flux:table.column />
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->rows as $row)
                <flux:table.row :key="$row['ims_inventory_item_id']">
                    <flux:table.cell variant="strong" data-label="{{ __('Item code') }}"><code class="text-xs">{{ $row['code'] }}</code></flux:table.cell>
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
                    <flux:table.cell colspan="5">
                        <div class="flex flex-col items-center justify-center gap-2 py-8 text-center">
                            <flux:icon name="inbox" variant="outline" class="size-8 text-zinc-400" />
                            <flux:heading size="sm">{{ __('No items found') }}</flux:heading>
                            <flux:text size="sm" class="text-zinc-500">{{ $search !== '' || $filter === 'unmapped' ? __('No items match.') : __('No items yet. Use Sync from IMS to load them.') }}</flux:text>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <livewire:ims-item-mappings.edit />
</flux:card>
