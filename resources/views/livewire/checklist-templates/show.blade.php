<div class="flex flex-col gap-6">
    <flux:card>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <flux:link :href="route('checklist-templates.index')" wire:navigate class="text-sm">&larr; {{ __('All checklists') }}</flux:link>
                <flux:heading size="xl" level="1" class="mt-1">{{ $this->template->name }}</flux:heading>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <flux:badge size="sm" color="zinc">{{ $this->template->equipmentType->name }}</flux:badge>
                    <flux:badge size="sm" :color="$this->template->frequency->color()">{{ $this->template->frequency->label() }}</flux:badge>
                    <flux:badge size="sm" color="zinc">v{{ $this->template->version }}</flux:badge>
                    <flux:badge size="sm" :color="$this->template->is_active ? 'green' : 'zinc'">{{ $this->template->is_active ? __('Active') : __('Inactive') }}</flux:badge>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($this->template->is_active)
                    <flux:button icon="pause-circle" wire:click="deactivate">{{ __('Deactivate') }}</flux:button>
                @else
                    <flux:button icon="play-circle" wire:click="activate">{{ __('Activate') }}</flux:button>
                @endif
                <flux:button variant="primary" icon="plus" x-on:click="$dispatch('edit-checklist-item', {})">{{ __('Add item') }}</flux:button>
            </div>
        </div>
    </flux:card>

    @if ($this->isLocked)
        <flux:callout variant="secondary" icon="lock-closed" :heading="__('This version has been used in maintenance logs')">
            <flux:callout.text>{{ __('Any change creates a new version. Past logs keep the version they used.') }}</flux:callout.text>
        </flux:callout>
    @endif

    <flux:card>
        <flux:table class="stack-table">
            <flux:table.columns>
                <flux:table.column>{{ __('What to check') }}</flux:table.column>
                <flux:table.column>{{ __('Answer type') }}</flux:table.column>
                <flux:table.column>{{ __('Required') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->items as $item)
                    <flux:table.row :key="$item->id">
                        <flux:table.cell variant="strong" data-label="{{ __('What to check') }}">
                            <div class="flex gap-2">
                                <span class="shrink-0 font-normal tabular-nums text-zinc-500 dark:text-zinc-400">{{ $loop->iteration }}.</span>
                                <div class="min-w-0">
                                    <span>{{ $item->label }}</span>
                                    @if ($item->guidance)
                                        <flux:text size="sm" class="mt-0.5 font-normal">{{ $item->guidance }}</flux:text>
                                    @endif
                                </div>
                            </div>
                        </flux:table.cell>
                        <flux:table.cell data-label="{{ __('Answer type') }}">
                            <flux:badge size="sm" :color="$item->response_type->color()">{{ $item->response_type->label() }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell data-label="{{ __('Required') }}">{{ $item->is_required ? __('Yes') : __('No') }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="sm" variant="ghost" icon="chevron-up" :disabled="$loop->first" wire:click="moveUp({{ $item->id }})" :aria-label="__('Move :name up', ['name' => $item->label])" />
                                <flux:button size="sm" variant="ghost" icon="chevron-down" :disabled="$loop->last" wire:click="moveDown({{ $item->id }})" :aria-label="__('Move :name down', ['name' => $item->label])" />
                                <flux:button size="sm" variant="ghost" icon="pencil-square" x-on:click="$dispatch('edit-checklist-item', { id: {{ $item->id }} })" :aria-label="__('Edit :name', ['name' => $item->label])" />
                                <flux:button size="sm" variant="ghost" icon="trash" :aria-label="__('Delete :name', ['name' => $item->label])"
                                    x-on:click="$dispatch('confirm-action', {
                                        title: {{ \Illuminate\Support\Js::from(__('Delete this item?')) }},
                                        message: {{ \Illuminate\Support\Js::from($this->isLocked ? __('“:name” will be removed in a new version of this checklist.', ['name' => $item->label]) : __('“:name” will be removed. This cannot be undone.', ['name' => $item->label])) }},
                                        confirmLabel: {{ \Illuminate\Support\Js::from(__('Delete item')) }},
                                        destructive: true,
                                        run: () => $wire.deleteItem({{ $item->id }}),
                                    })" />
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="4">
                            <div class="flex flex-col items-center justify-center gap-2 py-8 text-center">
                                <flux:icon name="inbox" variant="outline" class="size-8 text-zinc-400" />
                                <flux:heading size="sm">{{ __('Empty checklist') }}</flux:heading>
                                <flux:text size="sm" class="text-zinc-500">{{ __('No items yet. Add what technicians should check.') }}</flux:text>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <livewire:checklist-templates.item-edit :template-id="$this->template->id" />
</div>
