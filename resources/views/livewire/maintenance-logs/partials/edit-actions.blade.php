<div class="flex gap-2 lg:ms-auto">
    <flux:button type="button" class="min-w-0 flex-1 leading-tight !whitespace-normal max-lg:!h-11 lg:flex-none" x-on:click="guarded(() => $wire.save(), true).then(() => showFirstError())" wire:loading.attr="disabled" wire:target="save">{{ __('Save progress') }}</flux:button>
    <flux:button type="button" variant="primary" class="min-w-0 flex-1 leading-tight !whitespace-normal max-lg:!h-11 lg:flex-none" x-show="isLast" x-cloak
        x-on:click="guarded(() => $wire.complete(), true).then(() => showFirstError())"
        wire:loading.attr="disabled" wire:target="complete">{{ __('Complete maintenance') }}</flux:button>
</div>
