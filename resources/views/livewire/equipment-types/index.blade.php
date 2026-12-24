<flux:card>
    <div class="mb-4">
        <flux:heading size="xl" level="1">{{ __('Equipment types') }}</flux:heading>
        <flux:text class="mt-1">{{ __('The kinds of equipment that get maintained. Each type has its own checklist and default frequency.') }}</flux:text>
    </div>

    {{-- Toolbar --}}
    <div class="mb-4 flex flex-col gap-2 md:flex-row md:items-center">
        <div class="md:flex-1">
            <flux:input wire:model.live.debounce.300ms="search" type="search" size="sm" icon="magnifying-glass" :placeholder="__('Search by name or code')" :aria-label="__('Search equipment types')" />
        </div>

        <flux:button size="sm" variant="primary" icon="plus" x-on:click="$dispatch('edit-equipment-type', {})">
            {{ __('Add equipment type') }}
        </flux:button>
    </div>

    <x-table-sort :options="$this->sortOptions()" :sort-by="$sortBy" :direction="$sortDirection" />
    <x-result-count :total="$this->types->total()" />

    <flux:table :paginate="$this->types" class="stack-table transition-opacity"
        wire:loading.delay.class="opacity-60" wire:target="search,sort,gotoPage,nextPage,previousPage,setPage">
        <flux:table.columns>
            <flux:table.column sortable :sorted="$sortBy === 'name'" :aria-sort="$sortBy === 'name' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('name')">
                {{ __('Name') }}
            </flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'code'" :aria-sort="$sortBy === 'code' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('code')">
                {{ __('Code') }}
            </flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'default_frequency'" :aria-sort="$sortBy === 'default_frequency' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('default_frequency')">
                {{ __('Frequency') }}
            </flux:table.column>
            <flux:table.column align="end" sortable :sorted="$sortBy === 'devices_count'" :aria-sort="$sortBy === 'devices_count' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('devices_count')">
                {{ __('Devices') }}
            </flux:table.column>
            <flux:table.column align="end" sortable :sorted="$sortBy === 'item_mappings_count'" :aria-sort="$sortBy === 'item_mappings_count' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('item_mappings_count')">
                {{ __('Mapped items') }}
            </flux:table.column>
            <flux:table.column align="end" sortable :sorted="$sortBy === 'checklist_templates_count'" :aria-sort="$sortBy === 'checklist_templates_count' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('checklist_templates_count')">
                {{ __('Checklists') }}
            </flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'is_active'" :aria-sort="$sortBy === 'is_active' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('is_active')">
                {{ __('Status') }}
            </flux:table.column>
            <flux:table.column />
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->types as $type)
                @php
                    $inUse = $type->devices_count > 0 || $type->item_mappings_count > 0 || $type->checklist_templates_count > 0;
                    ['frequency' => $frequency, 'fromChecklist' => $fromChecklist] = $this->frequenciesInUse[$type->id];
                @endphp
                <flux:table.row :key="$type->id">
                    <flux:table.cell data-label="{{ __('Name') }}" variant="strong">{{ $type->name }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Code') }}"><code class="text-xs">{{ $type->code }}</code></flux:table.cell>
                    <flux:table.cell data-label="{{ __('Frequency') }}">
                        <flux:badge size="sm" :color="$frequency->color()">{{ $frequency->label() }}</flux:badge>
                        @unless ($fromChecklist)
                            <span class="ms-1.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Type default') }}</span>
                        @endunless
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Devices') }}" align="end">{{ $type->devices_count }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Mapped items') }}" align="end">{{ $type->item_mappings_count }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Checklists') }}" align="end">{{ $type->checklist_templates_count }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Status') }}">
                        <flux:badge size="sm" :color="$type->is_active ? 'green' : 'zinc'">{{ $type->is_active ? __('Active') : __('Inactive') }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell>
                        <div class="flex justify-end">
                            <flux:dropdown align="end">
                                <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" inset="top bottom" :aria-label="__('Actions for :name', ['name' => $type->name])" />

                                <flux:menu>
                                    <flux:menu.item icon="pencil-square" x-on:click="$dispatch('edit-equipment-type', { id: {{ $type->id }} })">{{ __('Edit') }}</flux:menu.item>
                                    <flux:menu.item :icon="$type->is_active ? 'pause-circle' : 'play-circle'" wire:click="toggleActive({{ $type->id }})">
                                        {{ $type->is_active ? __('Deactivate') : __('Activate') }}
                                    </flux:menu.item>
                                    @unless ($inUse)
                                        <flux:menu.separator />
                                        <flux:menu.item variant="danger" icon="trash"
                                            x-on:click="$dispatch('confirm-action', {
                                                title: {{ \Illuminate\Support\Js::from(__('Delete this equipment type?')) }},
                                                message: {{ \Illuminate\Support\Js::from(__(':name will be removed. This cannot be undone.', ['name' => $type->name])) }},
                                                confirmLabel: {{ \Illuminate\Support\Js::from(__('Delete equipment type')) }},
                                                destructive: true,
                                                run: () => $wire.delete({{ $type->id }}),
                                            })">{{ __('Delete') }}</flux:menu.item>
                                    @endunless
                                </flux:menu>
                            </flux:dropdown>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="8">
                        <div class="flex flex-col items-center justify-center gap-2 py-8 text-center">
                            <flux:icon name="inbox" variant="outline" class="size-8 text-zinc-400" />
                            <flux:heading size="sm">{{ __('No equipment types found') }}</flux:heading>
                            <flux:text size="sm" class="text-zinc-500">{{ $search !== '' ? __('No equipment types match your search.') : __('No equipment types yet. Add the first one.') }}</flux:text>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <livewire:equipment-types.edit />
</flux:card>
