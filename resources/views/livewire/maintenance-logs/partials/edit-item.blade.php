@php
    $templateItem = $item->checklistTemplateItem;
    $label = $item->label.($templateItem?->is_required ? ' *' : '');
    $choices = $item->response_type->hasChoices() ? \App\Enums\ChecklistAnswer::forType($item->response_type) : null;
    $responseKey = 'form.answers.'.$item->id.'.response';
    $remarksKey = 'form.answers.'.$item->id.'.remarks';
    $hasRemarks = filled($form->answers[$item->id]['remarks'] ?? null) || $errors->has($remarksKey);
@endphp

<div wire:key="item-{{ $item->id }}" @class(['py-3', 'pl-4 sm:pl-6' => $templateItem?->is_sub_item])
    @if ($errors->has($responseKey) || $errors->has($remarksKey)) data-invalid @endif
    x-data="{ remarks: @js($hasRemarks) }" x-on:reveal="remarks = remarks || @js($errors->has($remarksKey))">
    <div class="grid gap-2 @xl:grid-cols-[minmax(0,1fr)_minmax(0,24rem)] @xl:gap-4 @3xl:grid-cols-[minmax(0,1fr)_minmax(0,30rem)]">
        <div class="min-w-0">
            <p id="item-label-{{ $item->id }}" class="text-sm font-medium break-words text-zinc-800 dark:text-white">{{ $label }}</p>
            @if ($templateItem?->guidance)
                <flux:text size="sm">{{ $templateItem->guidance }}</flux:text>
            @endif
            <flux:button type="button" variant="ghost" size="xs" icon="plus" class="-ms-2 max-lg:!h-11" x-show="! remarks"
                :aria-label="__('Add remark for :item', ['item' => $item->label])"
                x-on:click="remarks = true; $nextTick(() => $refs.remarks.querySelector('input').focus())">{{ __('Add remark') }}</flux:button>
        </div>

        <div class="min-w-0">
            @if ($choices)
                {{-- Native radios, drawn as filled buttons: the chosen answer takes its colour and a check mark. --}}
                <div role="radiogroup" aria-labelledby="item-label-{{ $item->id }}" @class(['grid gap-2', 'grid-cols-2' => count($choices) !== 3, 'grid-cols-3' => count($choices) === 3, 'sm:grid-cols-4' => count($choices) === 4])>
                    @foreach ($choices as $choice)
                        @php
                            $selectedStyle = match ($choice->color()) {
                                'red' => 'has-[:checked]:border-red-700 has-[:checked]:bg-red-700',
                                'amber' => 'has-[:checked]:border-amber-700 has-[:checked]:bg-amber-700',
                                'zinc' => 'has-[:checked]:border-zinc-600 has-[:checked]:bg-zinc-600 dark:has-[:checked]:border-zinc-500 dark:has-[:checked]:bg-zinc-600',
                                default => 'has-[:checked]:border-green-700 has-[:checked]:bg-green-700',
                            };
                        @endphp
                        <label class="group flex min-h-11 cursor-pointer items-center justify-center gap-1 rounded-lg border-2 border-zinc-300 bg-white px-1.5 py-1 text-center text-sm leading-tight font-medium text-zinc-800 transition has-[:checked]:text-white has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-offset-2 has-[:focus-visible]:ring-zinc-900 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100 dark:has-[:focus-visible]:ring-white {{ $selectedStyle }}">
                            <input type="radio" class="sr-only" wire:model="{{ $responseKey }}" name="answer-{{ $item->id }}" value="{{ $choice->value }}">
                            <flux:icon.check variant="micro" class="hidden size-4 shrink-0 group-has-[:checked]:block" />
                            <span>{{ __($choice->label()) }}</span>
                        </label>
                    @endforeach
                </div>
                <flux:error name="{{ $responseKey }}" />
            @elseif ($item->response_type === \App\Enums\ChecklistResponseType::Number)
                <flux:input wire:model="{{ $responseKey }}" type="number" step="any" inputmode="decimal" :aria-label="$item->label" />
                <flux:error name="{{ $responseKey }}" />
            @else
                <flux:textarea wire:model="{{ $responseKey }}" rows="2" maxlength="1000" :aria-label="$item->label" />
                <flux:error name="{{ $responseKey }}" />
            @endif
        </div>
    </div>

    <div x-ref="remarks" x-show="remarks" x-cloak class="mt-2">
        <flux:input wire:model="{{ $remarksKey }}" size="sm" maxlength="1000" :placeholder="__('Remarks')" :aria-label="__('Remarks for :item', ['item' => $item->label])" />
        <flux:error name="{{ $remarksKey }}" />
    </div>
</div>
