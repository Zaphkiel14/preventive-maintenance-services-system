{{-- Earlier closed maintenance of the same device. Expects $history, $historyCount and $device. --}}
<flux:card>
    <flux:heading level="2" size="lg">{{ __('History') }}</flux:heading>

    <ul class="mt-2 divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($history as $past)
            <li wire:key="history-{{ $past->id }}" class="space-y-1 py-3 last:pb-0">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <flux:link :href="route('maintenance-logs.show', $past)" wire:navigate class="font-medium">{{ $past->number }}</flux:link>
                    <flux:text size="sm">{{ $past->closedAt()?->format('M j, Y') ?? '—' }}</flux:text>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <flux:badge size="sm" :color="$past->kind->color()">{{ $past->kind->label() }}</flux:badge>
                    @if ($past->status === \App\Enums\MaintenanceLogStatus::Cancelled)
                        <flux:badge size="sm" :color="$past->status->color()">{{ $past->status->label() }}</flux:badge>
                    @elseif ($past->condition_after)
                        <flux:badge size="sm" :color="$past->condition_after->color()">{{ $past->condition_after->label() }}</flux:badge>
                    @endif
                    <flux:text size="sm">{{ $past->performer?->name }}</flux:text>
                </div>
            </li>
        @empty
            <li class="py-2"><flux:text>{{ __('No earlier maintenance for this device.') }}</flux:text></li>
        @endforelse
    </ul>

    @if ($historyCount > $history->count())
        <flux:link :href="route('devices.show', $device)" wire:navigate class="mt-3 inline-block text-sm">{{ __('See all :count on the device page', ['count' => number_format($historyCount)]) }}</flux:link>
    @endif
</flux:card>
