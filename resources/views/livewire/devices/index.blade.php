<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl" level="1">{{ __('Devices') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Equipment that can be maintained, from the inventory system and recorded by hand.') }}</flux:text>
        </div>

        <flux:button variant="primary" icon="plus" x-on:click="$dispatch('record-unregistered-device')">
            {{ __('Record unregistered equipment') }}
        </flux:button>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <flux:input wire:model.live.debounce.300ms="search" type="search" icon="magnifying-glass" :label="__('Search')" :placeholder="__('Property no., serial, brand, custodian…')" class="sm:col-span-2 lg:col-span-4" />

        <flux:select wire:model.live="equipmentTypeId" :label="__('Equipment type')">
            <flux:select.option value="">{{ __('All types') }}</flux:select.option>
            @foreach ($this->equipmentTypes as $type)
                <flux:select.option :value="$type->id">{{ $type->name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="location" :label="__('Location')">
            <flux:select.option value="">{{ __('All locations') }}</flux:select.option>
            @foreach ($this->locations as $place)
                <flux:select.option :value="$place">{{ $place }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="source" :label="__('Source')">
            <flux:select.option value="">{{ __('All sources') }}</flux:select.option>
            @foreach ($sources as $option)
                <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="status" :label="__('Status')">
            <flux:select.option value="">{{ __('All statuses') }}</flux:select.option>
            @foreach ($statuses as $option)
                <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <div class="flex items-center justify-between gap-3">
        <flux:text>{{ trans_choice(':count device|:count devices', $this->devices->total()) }}</flux:text>
        <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters">{{ __('Clear filters') }}</flux:button>
    </div>

    <x-result-count :total="$this->devices->total()" />

    <flux:card class="p-0">
        <flux:table class="stack-table">
            <flux:table.columns>
                <flux:table.column>{{ __('Device') }}</flux:table.column>
                <flux:table.column>{{ __('Equipment type') }}</flux:table.column>
                <flux:table.column>{{ __('Location') }}</flux:table.column>
                <flux:table.column>{{ __('Source') }}</flux:table.column>
                <flux:table.column>{{ __('Next due') }}</flux:table.column>
                <flux:table.column>{{ __('Last maintenance') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->devices as $device)
                    @php
                        $type = $device->resolvedEquipmentType();
                        $overdue = $device->next_maintenance_due_on?->isBefore(today());
                        $lastLog = $device->latestCompletedLog;
                    @endphp
                    <flux:table.row :key="$device->id">
                        <flux:table.cell data-label="{{ __('Device') }}">
                            <flux:link :href="route('devices.show', $device)" wire:navigate class="font-medium">
                                {{ $device->description ?: ($device->brand.' '.$device->model) }}
                            </flux:link>
                            <flux:text size="sm" class="block">
                                {{ $device->property_number ?: __('No property number') }}@if ($device->serial_number) · {{ $device->serial_number }}@endif
                            </flux:text>
                            @if ($device->custodian_name)
                                <flux:text size="sm" class="block">{{ $device->custodian_name }}</flux:text>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell data-label="{{ __('Equipment type') }}">
                            @if ($type)
                                {{ $type->name }}
                            @elseif ($device->source->value === 'ims')
                                @can('manage-maintenance-setup')
                                    <flux:badge as="a" size="sm" color="amber" icon="exclamation-circle" :href="route('ims-item-mappings.index')" wire:navigate>{{ __('Needs classification') }}</flux:badge>
                                @else
                                    <flux:badge size="sm" color="amber" icon="exclamation-circle">{{ __('Needs classification') }}</flux:badge>
                                @endcan
                            @else
                                <flux:badge size="sm" color="amber" icon="exclamation-circle">{{ __('Needs classification') }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell data-label="{{ __('Location') }}">{{ $device->location ?: '—' }}</flux:table.cell>
                        <flux:table.cell data-label="{{ __('Source') }}">
                            <div class="flex flex-wrap gap-1">
                                <flux:badge size="sm" :color="$device->source->color()">{{ $device->source->label() }}</flux:badge>
                                @if ($device->registration_status !== \App\Enums\RegistrationStatus::NotRequired)
                                    <flux:badge size="sm" :color="$device->registration_status->color()">{{ $device->registration_status->label() }}</flux:badge>
                                @endif
                                @if ($device->isReadOnly() && $device->ims_document_status)
                                    <flux:badge size="sm" :color="$device->ims_document_status->color()" icon="lock-closed">{{ $device->ims_document_status->label() }}</flux:badge>
                                @endif
                            </div>
                        </flux:table.cell>
                        <flux:table.cell data-label="{{ __('Next due') }}">
                            @if ($device->next_maintenance_due_on)
                                <span @class(['font-medium text-red-700 dark:text-red-400' => $overdue])>
                                    {{ $device->next_maintenance_due_on->format('M j, Y') }}@if ($overdue) ({{ __('overdue') }})@endif
                                </span>
                            @else
                                <span class="text-zinc-500">—</span>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell data-label="{{ __('Last maintenance') }}">
                            @if ($lastLog)
                                {{ $lastLog->performed_at?->format('M j, Y') }}
                                @if ($lastLog->condition_after)
                                    <flux:badge size="sm" :color="$lastLog->condition_after->color()" class="ms-1">{{ $lastLog->condition_after->label() }}</flux:badge>
                                @endif
                            @else
                                <span class="text-zinc-500">{{ __('Never') }}</span>
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="py-10 text-center">
                            <flux:text>{{ __('No devices match these filters.') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    {{ $this->devices->links() }}

    <livewire:devices.record-unregistered />
</div>
