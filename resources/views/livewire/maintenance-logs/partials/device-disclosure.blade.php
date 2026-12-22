{{-- Device details and history: always open from lg up, behind a button below it.
     Expects $device, $type, $history, $historyCount and $fieldsView (the checklist's header fields). --}}
<div class="flex flex-col gap-4" x-data="{ expanded: false }" x-on:reveal="expanded = true">
    <flux:button type="button" class="!h-11 w-full lg:!hidden" icon:trailing="chevron-down" x-on:click="expanded = ! expanded" x-bind:aria-expanded="expanded" aria-controls="device-details">
        {{ __('Device details and history') }}
    </flux:button>

    <div id="device-details" class="flex flex-col gap-4 max-lg:hidden" x-bind:class="{ 'max-lg:!flex': expanded }">
        <flux:card role="region" aria-labelledby="device-heading" class="space-y-4">
            <flux:heading id="device-heading" level="2" size="lg">{{ __('Device') }}</flux:heading>

            <dl class="grid grid-cols-2 gap-3">
                <div class="col-span-2">
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Name') }}</dt>
                    <dd class="mt-0.5 break-words"><flux:link :href="route('devices.show', $device)" wire:navigate>{{ $device->description ?: trim($device->brand.' '.$device->model) }}</flux:link></dd>
                </div>
                @foreach ([
                    __('Property number') => $device->property_number,
                    __('Serial number') => $device->serial_number,
                    __('Equipment type') => $type?->name,
                    __('Office') => $device->location,
                    __('Custodian') => $device->custodian_name,
                ] as $label => $value)
                    <div class="min-w-0">
                        <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                        <dd class="mt-0.5 break-words text-zinc-800 dark:text-white">{{ $value ?: '—' }}</dd>
                    </div>
                @endforeach
            </dl>

            @include($fieldsView)
        </flux:card>

        @include('livewire.maintenance-logs.partials.history')
    </div>
</div>
