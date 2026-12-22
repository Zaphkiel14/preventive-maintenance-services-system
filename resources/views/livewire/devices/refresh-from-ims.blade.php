{{-- Only the button: hidden outright for everyone else, so the page header keeps no empty gap on phones --}}
<div @class([Gate::allows('manage-maintenance-setup') ? 'flex flex-col items-start sm:items-end' : 'hidden'])>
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
</div>
