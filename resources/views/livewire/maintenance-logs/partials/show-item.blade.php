@php
    $answer = $item->response_type->hasChoices() ? \App\Enums\ChecklistAnswer::tryFrom((string) $item->response) : null;
@endphp
<div wire:key="item-{{ $item->id }}" @class(['flex flex-wrap items-start justify-between gap-2 py-3', 'pl-4 sm:pl-6' => $item->checklistTemplateItem?->is_sub_item])>
    <div class="min-w-0 flex-1">
        <p class="font-medium break-words text-zinc-800 dark:text-white">{{ $item->label }}</p>
        @if ($item->remarks)
            <flux:text size="sm" class="mt-0.5 break-words whitespace-pre-line">{{ __('Remarks: :remarks', ['remarks' => $item->remarks]) }}</flux:text>
        @endif
    </div>
    <div class="max-w-full shrink-0 break-words">
        @if ($answer)
            <flux:badge size="sm" :color="$answer->color()">{{ __($answer->label()) }}</flux:badge>
        @elseif (filled($item->response))
            <span class="text-zinc-800 dark:text-white">{{ $item->response }}</span>
        @else
            <span class="text-zinc-500">{{ $isClosed ? __('No answer') : __('Not answered yet') }}</span>
        @endif
    </div>
</div>
