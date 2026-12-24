<flux:card>
    <div class="mb-4">
        <flux:heading size="xl" level="1">{{ __('Document settings') }}</flux:heading>
        <flux:text class="mt-1">{{ __('The templates checklists print with: the heading, logo and layout. Changing a template changes every checklist and past log that uses it.') }}</flux:text>
    </div>

    <div class="mb-4 flex justify-end">
        <flux:button size="sm" variant="primary" icon="plus" class="w-full md:w-auto" x-on:click="$dispatch('edit-document-template', {})">
            {{ __('Add template') }}
        </flux:button>
    </div>

    <flux:table :paginate="$this->templates" class="stack-table">
        <flux:table.columns>
            <flux:table.column>{{ __('Template') }}</flux:table.column>
            <flux:table.column>{{ __('Entity name') }}</flux:table.column>
            <flux:table.column>{{ __('Layout') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Checklists') }}</flux:table.column>
            <flux:table.column />
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->templates as $template)
                <flux:table.row :key="$template->id">
                    <flux:table.cell data-label="{{ __('Template') }}" variant="strong">
                        <div class="flex items-center gap-3">
                            @if ($logo = $template->logoDataUri())
                                {{-- White behind it in dark mode too: the logo is drawn for paper. --}}
                                <img src="{{ $logo }}" alt="" class="size-9 shrink-0 rounded-md border border-zinc-200 bg-white object-contain p-0.5 dark:border-zinc-700">
                            @endif
                            <span class="min-w-0 break-words whitespace-normal">{{ $template->name }}</span>
                        </div>
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Entity name') }}" class="break-words whitespace-normal sm:max-w-72">{{ $template->entity_name }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Layout') }}" class="whitespace-normal sm:max-w-56">{{ __($template->body->label()) }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Checklists') }}" align="end">{{ $template->checklist_templates_count }}</flux:table.cell>
                    <flux:table.cell>
                        <div class="flex justify-end">
                            <flux:dropdown align="end">
                                <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" inset="top bottom" :aria-label="__('Actions for :name', ['name' => $template->name])" />

                                <flux:menu>
                                    <flux:menu.item icon="pencil-square" x-on:click="$dispatch('edit-document-template', { id: {{ $template->id }} })">{{ __('Edit') }}</flux:menu.item>
                                    <flux:menu.item icon="document-duplicate" wire:click="duplicate({{ $template->id }})">{{ __('Duplicate') }}</flux:menu.item>
                                    <flux:menu.separator />
                                    @if ($template->checklist_templates_count > 0)
                                        <flux:menu.item icon="trash" disabled>{{ __('Delete') }}</flux:menu.item>
                                        <p class="max-w-52 px-2 pb-1 text-start text-xs text-zinc-500 dark:text-zinc-400">{{ __('Checklists use this template, including earlier versions, so it can’t be deleted.') }}</p>
                                    @else
                                        <flux:menu.item variant="danger" icon="trash"
                                            x-on:click="$dispatch('confirm-action', {
                                                title: {{ \Illuminate\Support\Js::from(__('Delete this document template?')) }},
                                                message: {{ \Illuminate\Support\Js::from(__('“:name” and its logo will be removed. This cannot be undone.', ['name' => $template->name])) }},
                                                confirmLabel: {{ \Illuminate\Support\Js::from(__('Delete template')) }},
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
                    <flux:table.cell colspan="5">
                        <div class="flex flex-col items-center justify-center gap-2 py-8 text-center">
                            <flux:icon name="inbox" variant="outline" class="size-8 text-zinc-400" />
                            <flux:heading size="sm">{{ __('No document templates yet') }}</flux:heading>
                            <flux:text size="sm" class="text-zinc-500">{{ __('Add one so a checklist can print.') }}</flux:text>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <livewire:document-settings.edit />
</flux:card>
