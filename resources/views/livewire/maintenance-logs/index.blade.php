<flux:card>
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Records') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Every maintenance on record, newest first.') }}</flux:text>
        </div>

        <x-export-menu :disabled="$this->records->total() === 0" />
    </div>

    {{-- Toolbar --}}
    <div class="mb-4 flex flex-col gap-2">
        <flux:input wire:model.live.debounce.300ms="search" type="search" size="sm" icon="magnifying-glass" :aria-label="__('Search records')" :placeholder="__('Number, property no., serial, brand, custodian…')" />

        <div class="flex flex-wrap items-center gap-2">
            <div class="w-full sm:w-44">
                <x-date-picker wire:model.live="from" size="sm" clearable :aria-label="__('From date')" :placeholder="__('From date')" />
            </div>
            <div class="w-full sm:w-44">
                <x-date-picker wire:model.live="to" size="sm" clearable :aria-label="__('To date')" :placeholder="__('To date')" />
            </div>

            <flux:select size="sm" class="w-full sm:w-40" wire:model.live="status" :aria-label="__('Status')">
                <flux:select.option value="">{{ __('All statuses') }}</flux:select.option>
                @foreach ($statuses as $option)
                    <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select size="sm" class="w-full sm:w-40" wire:model.live="kind" :aria-label="__('Kind')">
                <flux:select.option value="">{{ __('All kinds') }}</flux:select.option>
                @foreach ($kinds as $option)
                    <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select size="sm" class="w-full sm:w-44" wire:model.live="technician" :aria-label="__('Technician')">
                <flux:select.option value="">{{ __('All technicians') }}</flux:select.option>
                @foreach ($this->technicians as $id => $name)
                    <flux:select.option :value="$id">{{ $name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select size="sm" class="w-full sm:w-52" wire:model.live="location" :aria-label="__('Office')">
                <flux:select.option value="">{{ __('All offices') }}</flux:select.option>
                @foreach ($this->locations as $place)
                    <flux:select.option :value="$place">{{ $place }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select size="sm" class="w-full sm:w-44" wire:model.live="equipmentTypeId" :aria-label="__('Equipment type')">
                <flux:select.option value="">{{ __('All types') }}</flux:select.option>
                @foreach ($this->equipmentTypes as $type)
                    <flux:select.option :value="$type->id">{{ $type->name }}</flux:select.option>
                @endforeach
            </flux:select>

            @if ($this->hasFilters)
                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters" :tooltip="__('Clear filters')" :aria-label="__('Clear filters')" />
            @endif
        </div>
    </div>

    <x-table-sort :options="$this->sortOptions()" :sort-by="$sortBy" :direction="$sortDirection" default-order />
    <x-result-count :total="$this->records->total()" />

    <flux:table :paginate="$this->records" class="stack-table transition-opacity"
        wire:loading.delay.class="opacity-60" wire:target="search,from,to,status,kind,technician,location,equipmentTypeId,clearFilters,sort,gotoPage,nextPage,previousPage,setPage">
        <flux:table.columns>
            <flux:table.column sortable :sorted="$sortBy === 'number'" :aria-sort="$sortBy === 'number' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('number')">
                {{ __('Number') }}
            </flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'date'" :aria-sort="$sortBy === 'date' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('date')">
                {{ __('Date') }}
            </flux:table.column>
            <flux:table.column>{{ __('Device') }}</flux:table.column>
            <flux:table.column>{{ __('Office') }}</flux:table.column>
            <flux:table.column>{{ __('Kind') }}</flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'status'" :aria-sort="$sortBy === 'status' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('status')">
                {{ __('Status') }}
            </flux:table.column>
            <flux:table.column>{{ __('Condition') }}</flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'technician'" :aria-sort="$sortBy === 'technician' ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                wire:click="sort('technician')">
                {{ __('Technician') }}
            </flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->records as $log)
                @php
                    $device = $log->device;
                    $deviceName = $device->description ?: $device->brandAndModel();
                    $typeName = $device->resolvedEquipmentType()?->name;
                @endphp
                <flux:table.row :key="$log->id">
                    <flux:table.cell variant="strong" data-label="{{ __('Number') }}" class="whitespace-nowrap">
                        <flux:link :href="route('maintenance-logs.show', $log)" wire:navigate>{{ $log->number }}</flux:link>
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Date') }}" class="whitespace-nowrap">{{ $log->recordedAt()?->format('M j, Y') ?? '—' }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Device') }}" class="whitespace-normal md:min-w-56">
                        <div class="break-words">{{ $deviceName ?: '—' }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $device->property_number ?: __('No property number') }}@if ($typeName) · {{ $typeName }}@endif</div>
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Office') }}" class="whitespace-normal md:min-w-44">{{ $device->location ?: '—' }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Kind') }}">
                        <flux:badge size="sm" :color="$log->kind->color()">{{ $log->kind->label() }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Status') }}">
                        <flux:badge size="sm" :color="$log->status->color()">{{ $log->status->label() }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Condition') }}">
                        @if ($log->condition_after)
                            <flux:badge size="sm" :color="$log->condition_after->color()">{{ $log->condition_after->label() }}</flux:badge>
                        @else
                            —
                        @endif
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Technician') }}">{{ $log->performer->name }}</flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="8">
                        <div class="flex flex-col items-center justify-center gap-2 py-8 text-center">
                            <flux:icon name="inbox" variant="outline" class="size-8 text-zinc-400" />
                            <flux:heading size="sm">{{ __('No records found') }}</flux:heading>
                            <flux:text size="sm" class="text-zinc-500">{{ $this->hasFilters ? __('No records match your search or filters.') : __('No maintenance has been recorded yet.') }}</flux:text>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</flux:card>
