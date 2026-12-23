@php $answer = $item->answer(); @endphp
<li class="break-words">
    <flux:badge size="sm" :color="$answer?->color() ?? 'zinc'">{{ $answer ? __($answer->label()) : $item->response }}</flux:badge>
    <span class="ms-1">{{ $item->label }}</span>
    @if (filled($item->remarks))
        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $item->remarks }}</div>
    @endif
</li>
