<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl" level="1">{{ __('Checklists') }}</flux:heading>
            <flux:text class="mt-1">{{ __('What gets checked during maintenance. Each equipment type has one active checklist; changing one that has been used creates a new version.') }}</flux:text>
        </div>

        <flux:button variant="primary" icon="plus" x-on:click="$dispatch('edit-checklist-template', { typeId: {{ $equipmentTypeId ?? 'null' }} })">
            {{ __('Add checklist') }}
        </flux:button>
    </div>

    <flux:select wire:model.live="equipmentTypeId" :label="__('Equipment type')" class="max-w-xs">
        <flux:select.option value="">{{ __('All equipment types') }}</flux:select.option>
        @foreach ($this->equipmentTypes as $type)
            <flux:select.option :value="$type->id">{{ $type->name }}</flux:select.option>
        @endforeach
    </flux:select>

    <x-result-count :total="$this->templates->count()" />

    <flux:card class="p-0">
        <flux:table class="stack-table">
            <flux:table.columns>
                <flux:table.column>{{ __('Checklist') }}</flux:table.column>
                <flux:table.column>{{ __('Equipment type') }}</flux:table.column>
                <flux:table.column>{{ __('Frequency') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Version') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Items') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column><span class="sr-only">{{ __('Actions') }}</span></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->templates as $template)
                    <flux:table.row :key="$template->id">
                        <flux:table.cell data-label="{{ __('Checklist') }}" class="font-medium">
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
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7" class="py-10 text-center">
                            <flux:text>{{ __('No checklists yet. Add the first one.') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <livewire:checklist-templates.edit />
</div>
