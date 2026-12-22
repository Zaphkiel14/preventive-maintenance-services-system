{{-- The items of one section (or those without a section), with their own numbering. --}}
@php
    $blocks = $items->reject(fn ($item) => $item->is_sub_item)->values();
    $number = 0;
@endphp
<flux:table class="stack-table">
    <flux:table.columns>
        <flux:table.column>{{ __('What to check') }}</flux:table.column>
        <flux:table.column>{{ __('Answer type') }}</flux:table.column>
        <flux:table.column>{{ __('Required') }}</flux:table.column>
        <flux:table.column />
    </flux:table.columns>

    <flux:table.rows>
        @forelse ($items as $item)
            @php
                $index = $loop->index;
                // A main item moves past other main items; a sub-item moves one row, never to the top.
                if ($item->is_sub_item) {
                    $cannotMoveUp = $index <= 1;
                    $cannotMoveDown = $loop->last;
                } else {
                    $position = $blocks->search(fn ($other) => $other->id === $item->id);
                    $cannotMoveUp = $position === 0 && $index === 0;
                    $cannotMoveDown = $position === $blocks->count() - 1;
                }
            @endphp
            <flux:table.row :key="'item-'.$item->id">
                <flux:table.cell variant="strong" data-label="{{ __('What to check') }}">
                    <div @class(['flex gap-2', 'pl-6' => $item->is_sub_item])>
                        <span class="w-6 shrink-0 text-right font-normal tabular-nums text-zinc-500 dark:text-zinc-400">{{ $item->is_sub_item ? '>>' : ++$number.'.' }}</span>
                        <div class="min-w-0">
                            <span>{{ $item->label }}</span>
                            @if ($item->guidance)
                                <flux:text size="sm" class="mt-0.5 font-normal">{{ $item->guidance }}</flux:text>
                            @endif
                        </div>
                    </div>
                </flux:table.cell>
                <flux:table.cell data-label="{{ __('Answer type') }}">
                    <flux:badge size="sm" :color="$item->response_type->color()">{{ __($item->response_type->label()) }}</flux:badge>
                </flux:table.cell>
                <flux:table.cell data-label="{{ __('Required') }}">{{ $item->is_required ? __('Yes') : __('No') }}</flux:table.cell>
                <flux:table.cell>
                    <div class="flex items-center justify-end gap-1">
                        <flux:button size="sm" variant="ghost" icon="chevron-up" :disabled="$cannotMoveUp" wire:click="moveUp({{ $item->id }})" :aria-label="__('Move :name up', ['name' => $item->label])" />
                        <flux:button size="sm" variant="ghost" icon="chevron-down" :disabled="$cannotMoveDown" wire:click="moveDown({{ $item->id }})" :aria-label="__('Move :name down', ['name' => $item->label])" />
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
                        <flux:heading size="sm">{{ $emptyHeading }}</flux:heading>
                        <flux:text size="sm" class="text-zinc-500">{{ __('No items yet. Add what technicians should check.') }}</flux:text>
                    </div>
                </flux:table.cell>
            </flux:table.row>
        @endforelse
    </flux:table.rows>
</flux:table>
