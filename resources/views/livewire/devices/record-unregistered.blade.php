<div>
    <flux:modal name="record-unregistered-device" class="w-[640px] max-w-[95vw]">
        <form wire:submit="save" x-data="unsavedGuard('record-unregistered-device')" class="space-y-6">
            <div>
                <flux:heading size="lg" level="2">{{ __('Record unregistered equipment') }}</flux:heading>
                <flux:text class="mt-1">{{ __('For equipment that is not in the inventory system yet. It can be linked to an IMS record later.') }}</flux:text>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model="form.equipment_type_id" :label="__('Equipment type')" :placeholder="__('Choose an equipment type')" required class="sm:col-span-2">
                    @foreach ($types as $type)
                        <flux:select.option :value="$type->id">{{ $type->name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input wire:model="form.description" :label="__('Description')" required class="sm:col-span-2" />

                <flux:input wire:model.live.debounce.500ms="form.serial_number" :label="__('Serial number')" />
                <flux:input wire:model.live.debounce.500ms="form.property_number" :label="__('Property number')" description:trailing="{{ __('As written on the paper record.') }}" />

                <flux:input wire:model="form.brand" :label="__('Brand')" />
                <flux:input wire:model="form.model" :label="__('Model')" />

                <flux:input wire:model="form.legacy_document_no" :label="__('Paper document no.')" />
                <x-date-picker wire:model="form.date_acquired" :label="__('Date acquired')" clearable />

                <flux:input wire:model="form.custodian_name" :label="__('Custodian')" />
                <flux:input wire:model="form.custodian_position" :label="__('Custodian position')" />

                <flux:input wire:model="form.location" :label="__('Location')" />
                <flux:input wire:model="form.location_detail" :label="__('Location detail')" />
            </div>

            @foreach ($duplicates as $duplicate)
                @php
                    $name = $duplicate['description'] ?: trim(($duplicate['brand'] ?? '').' '.($duplicate['model'] ?? ''));
                    $reference = $duplicate['match'] === 'serial' ? ($duplicate['serial_number'] ?? '') : ($duplicate['property_number'] ?? '');
                @endphp
                <flux:callout :variant="$duplicate['overridable'] ? 'warning' : 'danger'" icon="exclamation-triangle"
                    :heading="$duplicate['match'] === 'serial' ? __('This serial number is already recorded') : __('This property number is already recorded')">
                    <flux:callout.text>
                        {{ __('This looks like :device (:reference).', ['device' => $name ?: __('an existing device'), 'reference' => $reference]) }}
                        @if ($duplicate['deleted'])
                            {{ __('It was deleted, so there is nothing to open.') }}
                        @else
                            <flux:link :href="route('devices.show', $duplicate['id'])" wire:navigate>{{ __('Open it instead') }}</flux:link>
                        @endif
                        @unless ($duplicate['overridable'])
                            {{ __('A property number can only belong to one device.') }}
                        @endunless
                    </flux:callout.text>
                </flux:callout>
            @endforeach

            @if (collect($duplicates)->contains(fn ($duplicate) => $duplicate['overridable']) && ! collect($duplicates)->contains(fn ($duplicate) => ! $duplicate['overridable']))
                <flux:checkbox wire:model="form.confirmDuplicate" :label="__('This is a different unit with the same serial number')" />
            @endif

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:button type="button" x-on:click="tryClose()">{{ __('Cancel') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
