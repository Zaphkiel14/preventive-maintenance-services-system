<flux:card>
    @php
        $tab = $currentTab->value;
        $deviceTab = in_array($tab, ['parts', 'unserviceable'], true);
        $filtered = $search !== '' || $location !== '' || $equipmentTypeId !== '' || ($tab === 'parts_used' && ($from !== '' || $to !== ''));
        [$emptyHeading, $emptyText] = match ($tab) {
            'parts' => [__('Nothing failed'), __('No equipment has a failed item or one to replace after its latest maintenance.')],
            'pending' => [__('Nothing is waiting'), __('No maintenance is set aside as pending.')],
            'unserviceable' => [__('No unserviceable equipment'), __('No equipment was left unserviceable by its latest maintenance.')],
            default => [__('No parts used'), __('No completed maintenance has recorded parts.')],
        };
        if ($filtered) {
            [$emptyHeading, $emptyText] = [__('No matches'), __('Nothing on this tab matches your search or filters.')];
        }
        $rows = match (true) { $deviceTab => $this->devices, $tab === 'pending' => $this->pendingLogs, default => $this->actions };
    @endphp

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Problems') }}</flux:heading>
            <flux:text class="mt-1">{{ __('What still needs attention, and the parts that have been used.') }}</flux:text>
        </div>

        <x-export-menu :disabled="$rows->total() === 0" />
    </div>

    {{-- Tabs: real buttons that wrap, so all four stay visible on a phone. --}}
    <div class="mb-3 flex flex-wrap gap-2" role="group" aria-label="{{ __('Choose a list') }}">
        @foreach ($tabs as $option)
            <flux:button size="sm" class="max-sm:!h-11" wire:key="tab-{{ $option->value }}"
                :variant="$tab === $option->value ? 'primary' : 'outline'"
                :aria-pressed="$tab === $option->value ? 'true' : 'false'"
                wire:click="$set('tab', '{{ $option->value }}')">
                {{ __($option->label()) }}
                <span class="ms-1 tabular-nums opacity-70">{{ number_format($this->counts[$option->value] ?? 0) }}</span>
            </flux:button>
        @endforeach
    </div>

    <div class="mb-4 flex flex-col gap-2 md:flex-row md:flex-wrap md:items-center">
        <div class="md:min-w-48 md:flex-1">
            <flux:input wire:model.live.debounce.300ms="search" type="search" size="sm" icon="magnifying-glass" :aria-label="__('Search')" :placeholder="__('Property no., serial, brand, custodian…')" />
        </div>

        @if ($tab === 'parts_used')
            <div class="md:w-40" wire:key="from-date">
                <x-date-picker wire:model.live="from" size="sm" clearable :aria-label="__('From date')" :placeholder="__('From date')" />
            </div>
            <div class="md:w-40" wire:key="to-date">
                <x-date-picker wire:model.live="to" size="sm" clearable :aria-label="__('To date')" :placeholder="__('To date')" />
            </div>
        @endif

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

        @if ($filtered)
            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters" :tooltip="__('Clear filters')" :aria-label="__('Clear filters')" />
        @endif
    </div>

    <x-result-count :total="$rows->total()" />

    <div wire:key="list-{{ $tab }}" wire:loading.delay.class="opacity-60" wire:target="tab,search,from,to,location,equipmentTypeId,clearFilters,gotoPage,nextPage,previousPage,setPage">
        @if ($rows->total() === 0)
            <div class="flex flex-col items-center justify-center gap-2 py-10 text-center">
                <flux:icon :name="$filtered ? 'magnifying-glass' : 'check-circle'" variant="outline" class="size-8 {{ $filtered ? 'text-zinc-400' : 'text-green-600 dark:text-green-400' }}" />
                <flux:heading size="sm">{{ $emptyHeading }}</flux:heading>
                <flux:text size="sm">{{ $emptyText }}</flux:text>
            </div>
        @elseif ($deviceTab)
            <flux:table :paginate="$rows" class="stack-table">
                <flux:table.columns>
                <flux:table.column>{{ __('Device') }}</flux:table.column>
                <flux:table.column>{{ __('Office') }}</flux:table.column>
                <flux:table.column>{{ __('Findings') }}</flux:table.column>
                <flux:table.column>{{ __('Serviced') }}</flux:table.column>
                <flux:table.column />
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($rows as $device)
                        @php $last = $device->latestCompletedLog; @endphp
                        <flux:table.row :key="$tab.'-'.$device->id">
                            <flux:table.cell variant="strong" data-label="{{ __('Device') }}" class="whitespace-normal align-top md:min-w-48">
                                @include('livewire.problems.partials.device-cell', ['device' => $device, 'withType' => true])
                            </flux:table.cell>
                            <flux:table.cell data-label="{{ __('Office') }}" class="whitespace-normal align-top">{{ $device->location ?: '—' }}</flux:table.cell>
                            <flux:table.cell data-label="{{ __('Findings') }}" class="whitespace-normal align-top md:min-w-72">
                                @if ($tab === 'unserviceable' && filled($last?->remarks))
                                    <div class="mb-1.5 break-words">{{ $last->remarks }}</div>
                                @endif
                                @include('livewire.problems.partials.findings', ['items' => $last?->items ?? collect()])
                                @if (($last?->items->isEmpty() ?? true) && blank($last?->remarks))
                                    —
                                @endif
                            </flux:table.cell>
                            <flux:table.cell data-label="{{ __('Serviced') }}" class="align-top">
                                <div class="whitespace-nowrap">{{ $last?->performed_at?->format('M j, Y') ?? '—' }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $last?->performer->name }}</div>
                            </flux:table.cell>
                            <flux:table.cell class="align-top">
                                <div class="flex flex-wrap justify-end gap-2">
                                    @if ($device->openLog && $device->openLog->performed_by === auth()->id())
                                        <flux:button size="sm" variant="primary" class="max-md:!h-11" :href="route('maintenance-logs.edit', $device->openLog)" wire:navigate>{{ __('Continue') }}</flux:button>
                                    @elseif ($this->canFollowUp($device))
                                        <flux:button size="sm" class="max-md:!h-11" :href="route('maintenance-logs.create', ['device' => $device, 'followUp' => $last->id])" wire:navigate>{{ __('Follow up') }}</flux:button>
                                    @endif
                                    @if ($last)
                                        <flux:button size="sm" variant="ghost" class="max-md:!h-11" :href="route('maintenance-logs.show', $last)" wire:navigate :aria-label="__('View :number', ['number' => $last->number])">{{ __('View') }}</flux:button>
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @elseif ($tab === 'pending')
            <flux:table :paginate="$rows" class="stack-table">
                <flux:table.columns>
                <flux:table.column>{{ __('Number') }}</flux:table.column>
                <flux:table.column>{{ __('Device') }}</flux:table.column>
                <flux:table.column>{{ __('Office') }}</flux:table.column>
                <flux:table.column>{{ __('Kind') }}</flux:table.column>
                <flux:table.column>{{ __('Reason') }}</flux:table.column>
                <flux:table.column>{{ __('Pending since') }}</flux:table.column>
                <flux:table.column>{{ __('Technician') }}</flux:table.column>
                <flux:table.column />
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($rows as $log)
                        @php $mine = $log->performed_by === auth()->id(); @endphp
                        <flux:table.row :key="'pending-'.$log->id">
                            <flux:table.cell variant="strong" data-label="{{ __('Number') }}" class="whitespace-nowrap">{{ $log->number }}</flux:table.cell>
                            <flux:table.cell data-label="{{ __('Device') }}" class="whitespace-normal md:min-w-48">
                                @include('livewire.problems.partials.device-cell', ['device' => $log->device])
                            </flux:table.cell>
                            <flux:table.cell data-label="{{ __('Office') }}" class="whitespace-normal">{{ $log->device->location ?: '—' }}</flux:table.cell>
                            <flux:table.cell data-label="{{ __('Kind') }}">
                                <flux:badge size="sm" :color="$log->kind->color()">{{ __($log->kind->label()) }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell data-label="{{ __('Reason') }}" class="whitespace-normal break-words md:min-w-56">{{ $log->pending_reason ?: '—' }}</flux:table.cell>
                            <flux:table.cell data-label="{{ __('Pending since') }}" class="whitespace-nowrap">{{ $log->pending_at?->format('M j, Y') ?? '—' }}</flux:table.cell>
                            <flux:table.cell data-label="{{ __('Technician') }}">{{ $log->performer->name }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="flex justify-end">
                                    @if ($mine)
                                        <flux:button size="sm" variant="primary" class="max-md:!h-11" :href="route('maintenance-logs.edit', $log)" wire:navigate :aria-label="__('Continue :number', ['number' => $log->number])">{{ __('Continue') }}</flux:button>
                                    @else
                                        <flux:button size="sm" variant="ghost" class="max-md:!h-11" :href="route('maintenance-logs.show', $log)" wire:navigate :aria-label="__('View :number', ['number' => $log->number])">{{ __('View') }}</flux:button>
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @else
            <flux:table :paginate="$rows" class="stack-table">
                <flux:table.columns>
                <flux:table.column>{{ __('Number') }}</flux:table.column>
                <flux:table.column>{{ __('Date') }}</flux:table.column>
                <flux:table.column>{{ __('Device') }}</flux:table.column>
                <flux:table.column>{{ __('Office') }}</flux:table.column>
                <flux:table.column>{{ __('Action') }}</flux:table.column>
                <flux:table.column>{{ __('Parts used') }}</flux:table.column>
                <flux:table.column>{{ __('Technician') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($rows as $action)
                        @php $log = $action->maintenanceLog; @endphp
                        <flux:table.row :key="'part-'.$action->id">
                            <flux:table.cell variant="strong" data-label="{{ __('Number') }}" class="whitespace-nowrap">
                                <flux:link :href="route('maintenance-logs.show', $log)" wire:navigate>{{ $log->number }}</flux:link>
                            </flux:table.cell>
                            <flux:table.cell data-label="{{ __('Date') }}" class="whitespace-nowrap">{{ $log->performed_at?->format('M j, Y') ?? '—' }}</flux:table.cell>
                            <flux:table.cell data-label="{{ __('Device') }}" class="whitespace-normal md:min-w-48">
                                @include('livewire.problems.partials.device-cell', ['device' => $log->device])
                            </flux:table.cell>
                            <flux:table.cell data-label="{{ __('Office') }}" class="whitespace-normal">{{ $log->device->location ?: '—' }}</flux:table.cell>
                            <flux:table.cell data-label="{{ __('Action') }}" class="whitespace-normal break-words">
                                <div>{{ __($action->action_type->label()) }}</div>
                                @if (filled($action->description))
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $action->description }}</div>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell data-label="{{ __('Parts used') }}" class="whitespace-normal break-words md:min-w-48">{{ $action->parts_used }}</flux:table.cell>
                            <flux:table.cell data-label="{{ __('Technician') }}">{{ $log->performer->name }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </div>
</flux:card>
