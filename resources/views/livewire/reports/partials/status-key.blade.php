<ul class="flex flex-wrap gap-x-4 gap-y-1">
    @foreach ($statuses as $status)
        <li class="flex items-center gap-1.5">
            <span class="size-2 shrink-0 rounded-xs {{ $status['fill'] }}" aria-hidden="true"></span>
            <flux:text size="sm">{{ $status['label'] }}</flux:text>
        </li>
    @endforeach
</ul>
