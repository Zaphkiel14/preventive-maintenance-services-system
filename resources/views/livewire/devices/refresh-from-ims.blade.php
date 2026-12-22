@php
    $last = $this->lastSyncedAt;
    // Clock times, not "5 minutes ago": the text stays true on a page left open, without polling.
    $when = fn ($time) => $time->isToday() ? $time->format('g:i A') : $time->format('M j, g:i A');
@endphp

<div class="flex flex-col items-start gap-1 sm:items-end sm:text-end">
    @can('manage-maintenance-setup')
        {{-- Disabling a focused button drops focus to the page: take it back once the button is usable again --}}
        <flux:button size="sm" icon="arrow-path" wire:click="refresh" wire:loading.attr="disabled" wire:target="refresh"
            x-on:click="const button = $el; const watch = new MutationObserver(() => {
                if (! button.disabled) {
                    watch.disconnect()
                    if (document.activeElement === document.body) button.focus()
                }
            }); watch.observe(button, { attributes: true, attributeFilter: ['disabled'] })">
            {{ __('Refresh from IMS') }}
        </flux:button>

        <span role="status" class="sr-only">
            <span wire:loading wire:target="refresh">{{ __('Refreshing...') }}</span>
        </span>
    @endcan

    <flux:text size="sm">
        {{ $last ? __('Updated :time.', ['time' => $when($last)]) : __('Not updated from IMS yet.') }}
    </flux:text>
</div>
