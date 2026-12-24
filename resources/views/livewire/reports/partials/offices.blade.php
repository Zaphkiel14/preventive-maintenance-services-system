@php
    $officeRows = $this->officeRows;
@endphp

<flux:card>
    <div class="mb-4">
        <flux:heading level="2">{{ __('By office') }}</flux:heading>
        <flux:text size="sm">
            {{ __('Each unit’s current office. Overdue is as of today.') }}
            @if ($sortBy === '')
                {{ __('Least serviced offices come first.') }}
            @endif
            {{ $location === '' ? __('Choose an office to list its equipment.') : __('The chosen office’s equipment is listed below.') }}
        </flux:text>
    </div>

    @if ($this->coverage['offices'] === [])
        <flux:text class="py-4 text-center">{{ __('No equipment matches these filters.') }}</flux:text>
    @else
        <div class="mb-3">@include('livewire.reports.partials.status-key')</div>

        <flux:input size="sm" type="search" icon="magnifying-glass" class="mb-3 max-sm:[&_input]:!h-11 sm:max-w-xs" wire:model.live.debounce.300ms="officeSearch"
            :aria-label="__('Search offices')" :placeholder="__('Search offices')" />
        <x-result-count :total="$officeRows->total()" />

        <x-table-sort :options="$this->sortOptions()" :sort-by="$sortBy" :direction="$sortDirection" default-order />

        <flux:table :paginate="$officeRows" class="stack-table">
            <flux:table.columns>
                @foreach ($this->sortOptions() as $key => $heading)
                    <flux:table.column sortable :sorted="$sortBy === $key" :direction="$sortDirection" :align="$key === 'office' ? 'start' : 'end'"
                        :aria-sort="$sortBy === $key ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" wire:click="sort('{{ $key }}')">
                        {{ $heading }}
                    </flux:table.column>
                @endforeach
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($officeRows as $row)
                    <flux:table.row :key="'office-'.md5($row['value'])">
                        <flux:table.cell variant="strong" class="max-w-md whitespace-normal break-words" data-label="{{ __('Office') }}">
                            @if ($row['value'] === '')
                                {{ $row['office'] }}
                            @else
                                <button type="button" class="rounded-sm text-start max-md:min-h-11 underline decoration-zinc-300 underline-offset-4 hover:decoration-current focus:outline-none focus-visible:ring-2 focus-visible:ring-accent dark:decoration-white/20"
                                    x-on:click="$wire.$set('location', @js($row['value'])).then(() => document.getElementById('office-equipment')?.scrollIntoView({ block: 'start' }))"
                                    aria-label="{{ __('Show equipment in :office', ['office' => $row['office']]) }}">{{ $row['office'] }}</button>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('Equipment') }}">{{ number_format($row['total']) }}</flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('Serviced') }}">{{ number_format($row['serviced']) }}</flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('Never serviced') }}">
                            @if ($row['never_serviced'] > 0 && ($url = $this->unitsUrl('never_serviced', $row['value'])))
                                <flux:link :href="$url" wire:navigate :aria-label="__(':count never serviced in :office, see the list', ['count' => number_format($row['never_serviced']), 'office' => $row['office']])">{{ number_format($row['never_serviced']) }}</flux:link>
                            @else
                                {{ number_format($row['never_serviced']) }}
                            @endif
                        </flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('Overdue') }}">
                            @if ($row['overdue'] > 0 && ($url = $this->unitsUrl('overdue', $row['value'])))
                                <flux:link :href="$url" wire:navigate :aria-label="__(':count overdue in :office, see the list', ['count' => number_format($row['overdue']), 'office' => $row['office']])">{{ number_format($row['overdue']) }}</flux:link>
                            @else
                                {{ number_format($row['overdue']) }}
                            @endif
                        </flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('% serviced') }}">
                            <div class="ms-auto w-full max-w-32 space-y-1">
                                <span class="tabular-nums">{{ $pct($row['percent']) }}</span>
                                @include('livewire.reports.partials.status-bar', ['row' => $row])
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6">
                            <flux:text class="py-4 text-center">{{ __('No office matches your search.') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    @endif
</flux:card>
