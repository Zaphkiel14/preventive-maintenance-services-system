<flux:card>
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Devices') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Equipment that can be maintained, from the inventory system and recorded by hand.') }}</flux:text>
        </div>

        <livewire:devices.refresh-from-ims />
    </div>

    {{-- Toolbar --}}
    <div class="mb-4 flex flex-col gap-2">
        <div class="flex flex-col gap-2 md:flex-row md:items-center">
            <div class="md:flex-1">
                <flux:input wire:model.live.debounce.300ms="search" type="search" size="sm" icon="magnifying-glass" :aria-label="__('Search')" :placeholder="__('Property no., serial, brand, custodian…')" />
            </div>

            <flux:button size="sm" variant="primary" icon="plus" x-on:click="$dispatch('record-unregistered-device')">
                {{ __('Record unregistered equipment') }}
            </flux:button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:select size="sm" class="w-full sm:w-44" wire:model.live="equipmentTypeId" :aria-label="__('Equipment type')">
                <flux:select.option value="">{{ __('All types') }}</flux:select.option>
                @foreach ($this->equipmentTypes as $type)
                    <flux:select.option :value="$type->id">{{ $type->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select size="sm" class="w-full sm:w-44" wire:model.live="location" :aria-label="__('Location')">
                <flux:select.option value="">{{ __('All locations') }}</flux:select.option>
                @foreach ($this->locations as $place)
                    <flux:select.option :value="$place">{{ $place }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select size="sm" class="w-full sm:w-44" wire:model.live="source" :aria-label="__('Source')">
                <flux:select.option value="">{{ __('All sources') }}</flux:select.option>
                @foreach ($sources as $option)
                    <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select size="sm" class="w-full sm:w-44" wire:model.live="status" :aria-label="__('Status')">
                <flux:select.option value="">{{ __('All statuses') }}</flux:select.option>
                @foreach ($statuses as $option)
                    <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            @if ($search !== '' || $equipmentTypeId !== null || $location !== '' || $source !== '' || $status !== '')
                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters" :tooltip="__('Clear filters')" :aria-label="__('Clear filters')" />
            @endif
        </div>
    </div>

    <x-table-sort :options="$this->sortOptions()" :sort-by="$sortBy" :direction="$sortDirection" default-order />
    <x-result-count :total="$this->devices->total()" />

    <flux:table :paginate="$this->devices" class="stack-table transition-opacity"
        wire:loading.delay.class="opacity-60" wire:target="search,equipmentTypeId,location,source,status,clearFilters,sort,gotoPage,nextPage,previousPage,setPage">
        <flux:table.columns>
            <flux:table.column sortable :sorted="$sortBy === 'device'" :aria-sort="$sortBy === 'device' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('device')">
                {{ __('Device') }}
            </flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'equipment_type'" :aria-sort="$sortBy === 'equipment_type' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('equipment_type')">
                {{ __('Equipment type') }}
            </flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'location'" :aria-sort="$sortBy === 'location' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('location')">
                {{ __('Location') }}
            </flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'source'" :aria-sort="$sortBy === 'source' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('source')">
                {{ __('Source') }}
            </flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'next_due'" :aria-sort="$sortBy === 'next_due' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('next_due')">
                {{ __('Next due') }}
            </flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'last_maintenance'" :aria-sort="$sortBy === 'last_maintenance' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('last_maintenance')">
                {{ __('Last maintenance') }}
            </flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->devices as $device)
                @php
                    $type = $device->resolvedEquipmentType();
                    $overdue = $device->next_maintenance_due_on?->isBefore(today());
                    $lastLog = $device->latestCompletedLog;
                @endphp
                <flux:table.row :key="$device->id">
                    <flux:table.cell variant="strong" data-label="{{ __('Device') }}">
                        <flux:link :href="route('devices.show', $device)" wire:navigate class="font-medium">
                            {{ $device->description ?: ($device->brand.' '.$device->model) }}
                        </flux:link>
                        <flux:text size="sm" class="block font-normal">
                            {{ $device->property_number ?: __('No property number') }}@if ($device->serial_number) · {{ $device->serial_number }}@endif
                        </flux:text>
                        @if ($device->custodian_name)
                            <flux:text size="sm" class="block font-normal">{{ $device->custodian_name }}</flux:text>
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
                            @if ($device->isReadOnly())
                                <flux:badge size="sm" :color="$device->ims_document_status?->color() ?? 'zinc'" icon="lock-closed">{{ $device->ims_document_status?->label() ?? __('No longer listed') }}</flux:badge>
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
                    <flux:table.cell colspan="6">
                        <div class="flex flex-col items-center justify-center gap-2 py-8 text-center">
                            <flux:icon name="inbox" variant="outline" class="size-8 text-zinc-400" />
                            <flux:heading size="sm">{{ __('No devices found') }}</flux:heading>
                            <flux:text size="sm" class="text-zinc-500">{{ __('No devices match these filters.') }}</flux:text>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <livewire:devices.record-unregistered />
</flux:card>
