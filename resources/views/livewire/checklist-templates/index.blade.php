<flux:card>
    <div class="mb-4">
        <flux:heading size="xl" level="1">{{ __('Checklists') }}</flux:heading>
        <flux:text class="mt-1">{{ __('What gets checked during maintenance. Each equipment type has one active checklist; changing one that has been used creates a new version.') }}</flux:text>
    </div>

    {{-- Toolbar --}}
    <div class="mb-4 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
        <flux:select size="sm" class="w-full md:w-64" wire:model.live="equipmentTypeId" :aria-label="__('Equipment type')">
            <flux:select.option value="">{{ __('All equipment types') }}</flux:select.option>
            @foreach ($this->equipmentTypes as $type)
                <flux:select.option :value="$type->id">{{ $type->name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:button size="sm" variant="primary" icon="plus" x-on:click="$dispatch('edit-checklist-template', { typeId: {{ $equipmentTypeId ?? 'null' }} })">
            {{ __('Add checklist') }}
        </flux:button>
    </div>

    <x-table-sort :options="$this->sortOptions()" :sort-by="$sortBy" :direction="$sortDirection" default-order />
    <x-result-count :total="$this->templates->total()" />

    <flux:table :paginate="$this->templates" class="stack-table transition-opacity"
        wire:loading.delay.class="opacity-60" wire:target="equipmentTypeId,sort,gotoPage,nextPage,previousPage,setPage">
        <flux:table.columns>
            <flux:table.column sortable :sorted="$sortBy === 'name'" :aria-sort="$sortBy === 'name' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('name')">
                {{ __('Checklist') }}
            </flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'equipment_type'" :aria-sort="$sortBy === 'equipment_type' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('equipment_type')">
                {{ __('Equipment type') }}
            </flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'frequency'" :aria-sort="$sortBy === 'frequency' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('frequency')">
                {{ __('Frequency') }}
            </flux:table.column>
            <flux:table.column align="end" sortable :sorted="$sortBy === 'version'" :aria-sort="$sortBy === 'version' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('version')">
                {{ __('Version') }}
            </flux:table.column>
            <flux:table.column align="end" sortable :sorted="$sortBy === 'items_count'" :aria-sort="$sortBy === 'items_count' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('items_count')">
                {{ __('Items') }}
            </flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'status'" :aria-sort="$sortBy === 'status' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('status')">
                {{ __('Status') }}
            </flux:table.column>
            <flux:table.column />
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->templates as $template)
                <flux:table.row :key="$template->id">
                    <flux:table.cell variant="strong" data-label="{{ __('Checklist') }}">
                        <flux:link :href="route('checklist-templates.show', $template)" wire:navigate>{{ $template->name }}</flux:link>
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Equipment type') }}">{{ $template->equipmentType->name }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Frequency') }}">
                        <flux:badge size="sm" :color="$template->frequency->color()">{{ $template->frequency->label() }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Version') }}" align="end">v{{ $template->version }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Items') }}" align="end">{{ $template->items_count }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Status') }}">
                        <flux:badge size="sm" :color="$template->is_active ? 'green' : 'zinc'">{{ $template->is_active ? __('Active') : __('Inactive') }}</flux:badge>
                        @if ($template->maintenance_logs_count > 0)
                            <flux:badge size="sm" color="zinc" class="ms-1">{{ __('In use') }}</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell>
                        <div class="flex justify-end">
                            <flux:dropdown align="end">
                                <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" inset="top bottom" :aria-label="__('Actions for :name', ['name' => $template->name])" />

                                <flux:menu>
                                    <flux:menu.item icon="list-bullet" :href="route('checklist-templates.show', $template)" wire:navigate>{{ __('Open items') }}</flux:menu.item>
                                    <flux:menu.item icon="pencil-square" x-on:click="$dispatch('edit-checklist-template', { id: {{ $template->id }} })">{{ __('Edit details') }}</flux:menu.item>
                                    @if ($template->is_active)
                                        <flux:menu.item icon="pause-circle" wire:click="deactivate({{ $template->id }})">{{ __('Deactivate') }}</flux:menu.item>
                                    @else
                                        <flux:menu.item icon="play-circle" wire:click="activate({{ $template->id }})">{{ __('Activate') }}</flux:menu.item>
                                    @endif
                                    @if ($template->maintenance_logs_count === 0)
                                        <flux:menu.separator />
                                        <flux:menu.item variant="danger" icon="trash"
                                            x-on:click="$dispatch('confirm-action', {
                                                title: {{ \Illuminate\Support\Js::from(__('Delete this checklist?')) }},
                                                message: {{ \Illuminate\Support\Js::from(__(':name (v:version) and its items will be removed. This cannot be undone.', ['name' => $template->name, 'version' => $template->version])) }},
                                                confirmLabel: {{ \Illuminate\Support\Js::from(__('Delete checklist')) }},
                                                destructive: true,
                                                run: () => $wire.delete({{ $template->id }}),
                                            })">{{ __('Delete') }}</flux:menu.item>
                                    @endif
                                </flux:menu>
                            </flux:dropdown>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="7">
                        <div class="flex flex-col items-center justify-center gap-2 py-8 text-center">
                            <flux:icon name="inbox" variant="outline" class="size-8 text-zinc-400" />
                            <flux:heading size="sm">{{ __('No checklists found') }}</flux:heading>
                            <flux:text size="sm" class="text-zinc-500">{{ __('No checklists yet. Add the first one.') }}</flux:text>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <livewire:checklist-templates.edit />
</flux:card>
