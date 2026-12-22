<flux:card>
    <div class="mb-4">
        <flux:heading size="xl" level="1">{{ __('Maintenance') }}</flux:heading>
        <flux:text class="mt-1">{{ __('What needs servicing, and what is already being worked on.') }}</flux:text>
    </div>

    {{-- Status filters: real buttons that wrap, so all six stay visible on a phone. --}}
    <div class="mb-3 flex flex-wrap gap-2" role="group" aria-label="{{ __('Filter by status') }}">
        @foreach ($filters as $filter)
            <flux:button size="sm" class="max-sm:!h-11" wire:key="filter-{{ $filter->value }}"
                :variant="$status === $filter->value ? 'primary' : 'outline'"
                :aria-pressed="$status === $filter->value ? 'true' : 'false'"
                wire:click="$set('status', '{{ $filter->value }}')">
                {{ __($filter->label()) }}
                <span class="ms-1 tabular-nums opacity-70">{{ number_format($this->counts[$filter->value] ?? 0) }}</span>
            </flux:button>
        @endforeach
    </div>

    <div class="mb-4 flex flex-col gap-2 md:flex-row md:items-center">
        <div class="md:flex-1">
            <flux:input wire:model.live.debounce.300ms="search" type="search" size="sm" icon="magnifying-glass" :aria-label="__('Search')" :placeholder="__('Property no., serial, brand, custodian…')" />
        </div>

        <flux:select size="sm" class="w-full md:w-52" wire:model.live="location" :aria-label="__('Office')">
            <flux:select.option value="">{{ __('All offices') }}</flux:select.option>
            @foreach ($this->locations as $place)
                <flux:select.option :value="$place">{{ $place }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select size="sm" class="w-full md:w-44" wire:model.live="equipmentTypeId" :aria-label="__('Equipment type')">
            <flux:select.option value="">{{ __('All types') }}</flux:select.option>
            @foreach ($this->equipmentTypes as $type)
                <flux:select.option :value="$type->id">{{ $type->name }}</flux:select.option>
            @endforeach
        </flux:select>

        @if ($search !== '' || $equipmentTypeId !== '' || $location !== '')
            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters" :tooltip="__('Clear filters')" :aria-label="__('Clear filters')" />
        @endif
    </div>

    @if ($this->needsClassificationCount > 0)
        <flux:text size="sm" class="mb-3">
            {{ trans_choice(':count device has no schedule until it gets an equipment type.|:count devices have no schedule until they get an equipment type.', $this->needsClassificationCount, ['count' => number_format($this->needsClassificationCount)]) }}
            @can('manage-maintenance-setup')
                <flux:link :href="route('ims-item-mappings.index')" wire:navigate>{{ __('Open IMS item mapping') }}</flux:link>
            @endcan
        </flux:text>
    @endif

    <x-table-sort :options="$this->sortOptions()" :sort-by="$sortBy" :direction="$sortDirection" default-order />
    <x-result-count :total="$this->devices->total()" />

    <flux:table :paginate="$this->devices" class="stack-table transition-opacity"
        wire:loading.delay.class="opacity-60" wire:target="status,search,equipmentTypeId,location,clearFilters,sort,gotoPage,nextPage,previousPage,setPage">
        <flux:table.columns>
            @foreach (['device' => __('Device'), 'equipment_type' => __('Equipment type'), 'location' => __('Office'), 'next_due' => __('Due date'), 'last_maintenance' => __('Last maintenance')] as $key => $heading)
                <flux:table.column sortable :sorted="$sortBy === $key" :aria-sort="$sortBy === $key ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                    wire:click="sort('{{ $key }}')">
                    {{ $heading }}
                </flux:table.column>
            @endforeach
            <flux:table.column>{{ __('Open maintenance') }}</flux:table.column>
            <flux:table.column />
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->devices as $device)
                @php
                    $type = $device->resolvedEquipmentType();
                    $overdue = $device->next_maintenance_due_on?->isBefore(today()) ?? false;
                    $neverServiced = $device->isNeverServiced();
                    $lastLog = $device->latestCompletedLog;
                    $openLog = $device->openLog;
                    $name = $device->description ?: trim($device->brand.' '.$device->model);
                @endphp
                <flux:table.row :key="$device->id">
                    <flux:table.cell variant="strong" data-label="{{ __('Device') }}">
                        <flux:link :href="route('devices.show', $device)" wire:navigate class="font-medium">{{ $name }}</flux:link>
                        <flux:text size="sm" class="block font-normal">
                            {{ $device->property_number ?: __('No property number') }}@if ($device->serial_number) · {{ $device->serial_number }}@endif
                        </flux:text>
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Equipment type') }}">
                        @if ($type)
                            {{ $type->name }}
                        @else
                            <flux:badge size="sm" color="amber" icon="exclamation-circle">{{ __('Needs classification') }}</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Office') }}">{{ $device->location ?: '—' }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Due date') }}">
                        <div class="flex flex-wrap items-center gap-1.5">
                            @if ($device->next_maintenance_due_on)
                                <span @class(['font-medium text-red-700 dark:text-red-400' => $overdue])>{{ $device->next_maintenance_due_on->format('M j, Y') }}</span>
                                @if ($overdue)
                                    <flux:badge size="sm" color="red">{{ __('Overdue') }}</flux:badge>
                                @endif
                            @elseif (! $neverServiced)
                                <span class="text-zinc-500">—</span>
                            @endif
                            @if ($neverServiced)
                                <flux:badge size="sm" color="amber">{{ __('Never serviced') }}</flux:badge>
                            @endif
                        </div>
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
                    <flux:table.cell data-label="{{ __('Open maintenance') }}">
                        @if ($openLog)
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-medium whitespace-nowrap">{{ $openLog->number }}</span>
                                <flux:badge size="sm" :color="$openLog->status->color()">{{ $openLog->status->label() }}</flux:badge>
                            </div>
                            <flux:text size="sm" class="block">{{ $openLog->performer?->name }}</flux:text>
                        @else
                            <span class="text-zinc-500">—</span>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell align="end" data-label="">
                        @if (! $openLog)
                            <flux:button size="sm" variant="primary" icon="play" class="max-md:!h-11 max-md:w-full" :href="route('maintenance-logs.create', $device)" wire:navigate :aria-label="__('Start maintenance on :device', ['device' => $name])">{{ __('Start') }}</flux:button>
                        @elseif ($openLog->performed_by === auth()->id())
                            <flux:button size="sm" variant="primary" icon="pencil-square" class="max-md:!h-11 max-md:w-full" :href="route('maintenance-logs.edit', $openLog)" wire:navigate :aria-label="__('Continue :number', ['number' => $openLog->number])">{{ __('Continue') }}</flux:button>
                        @else
                            <flux:button size="sm" icon="eye" class="max-md:!h-11 max-md:w-full" :href="route('maintenance-logs.show', $openLog)" wire:navigate :aria-label="__('View :number', ['number' => $openLog->number])">{{ __('View') }}</flux:button>
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @empty
                @php
                    $filtered = $search !== '' || $equipmentTypeId !== '' || $location !== '';
                    [$emptyTitle, $emptyText] = match (true) {
                        $filtered => [__('No devices found'), __('No devices match these filters.')],
                        $status === \App\Enums\MaintenanceWorkFilter::Overdue->value => [__('Nothing is overdue'), __('Every scheduled device is on time.')],
                        $status === \App\Enums\MaintenanceWorkFilter::DueSoon->value => [__('Nothing due soon'), __('No maintenance is coming up shortly.')],
                        $status === \App\Enums\MaintenanceWorkFilter::NeverServiced->value => [__('All devices have been serviced'), __('There is no device still waiting for its first maintenance.')],
                        $status === \App\Enums\MaintenanceWorkFilter::InProgress->value => [__('Nothing in progress'), __('Maintenance that has been started and not finished appears here.')],
                        $status === \App\Enums\MaintenanceWorkFilter::Pending->value => [__('Nothing pending'), __('Maintenance set aside with a reason appears here.')],
                        default => [__('No devices to service'), __('Devices that can be maintained appear here.')],
                    };
                @endphp
                <flux:table.row>
                    <flux:table.cell colspan="7">
                        <div class="flex flex-col items-center justify-center gap-2 py-8 text-center">
                            <flux:icon name="inbox" variant="outline" class="size-8 text-zinc-400" />
                            <flux:heading size="sm">{{ $emptyTitle }}</flux:heading>
                            <flux:text size="sm" class="text-zinc-500">{{ $emptyText }}</flux:text>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</flux:card>
