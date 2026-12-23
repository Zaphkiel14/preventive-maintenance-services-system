<div class="flex flex-col gap-6">
    @php
        $report = $this->report;
        $totals = $report['totals'];
        $rate = fn (?float $value): string => $value === null ? '—' : number_format($value, 1).'%';

        // Month choices: a year ahead (work still to come) back to four years, plus whatever the address asked for.
        $thisMonth = \Carbon\CarbonImmutable::today()->startOfMonth();
        $monthOptions = collect(range(12, -48))->map(fn (int $offset): string => $thisMonth->addMonths($offset)->format('Y-m'))
            ->push($from, $to)->unique()->sortDesc()->values()
            ->mapWithKeys(fn (string $month): array => [$month => \Carbon\CarbonImmutable::parse($month.'-01')->translatedFormat('F Y')]);

        $breakdowns = array_filter([
            'month' => $report['months'] === [] ? null : ['heading' => __('By month'), 'label' => __('Month'), 'rows' => $report['months']],
            'office' => ['heading' => __('By office'), 'label' => __('Office'), 'rows' => $report['offices']],
            'type' => ['heading' => __('By equipment type'), 'label' => __('Equipment type'), 'rows' => $report['types']],
        ]);

        $tiles = [
            ['label' => __('Due'), 'value' => number_format($totals['due']), 'note' => __(':count still to come', ['count' => number_format($totals['to_come'])])],
            ['label' => __('Done on time'), 'value' => number_format($totals['on_time']), 'note' => __('Finished by the due date')],
            ['label' => __('Done late'), 'value' => number_format($totals['late']), 'note' => __('Finished after the due date')],
            ['label' => __('Not done'), 'value' => number_format($totals['not_done']), 'note' => __('The due date has passed')],
            ['label' => __('Completion rate'), 'value' => $rate($totals['completion_rate']), 'note' => __('Done, out of done and not done')],
            ['label' => __('On-time rate'), 'value' => $rate($totals['on_time_rate']), 'note' => __('On time, out of all done')],
            ['label' => __('Follow-ups'), 'value' => number_format($report['follow_ups']), 'note' => __('Finished in these months'), 'href' => $report['follow_ups'] > 0 ? $this->followUpsUrl() : null],
            ['label' => __('Completed without a due date'), 'value' => number_format($report['unscheduled']), 'note' => __('Not counted in the rates')],
        ];
    @endphp

    <flux:card>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <flux:heading size="xl" level="1">{{ __('Reports') }}</flux:heading>
                <flux:text class="mt-1">{{ __('How much of the scheduled maintenance that fell due was done. Choose up to 12 months. Office and equipment type are each device’s current ones, and work not done is counted from current due dates.') }}</flux:text>
            </div>

            <x-export-menu />
        </div>

        {{-- Filters --}}
        <div class="mt-4 flex flex-col gap-2 md:flex-row md:flex-wrap md:items-center">
            @foreach (['from' => __('From'), 'to' => __('To')] as $field => $label)
                <div class="flex items-center gap-2" wire:key="month-{{ $field }}">
                    <flux:text size="sm" class="w-10 shrink-0 md:w-auto" aria-hidden="true">{{ $label }}</flux:text>
                    <flux:select size="sm" class="min-w-0 flex-1 md:w-44" wire:model.live="{{ $field }}" :aria-label="$field === 'from' ? __('From month') : __('To month')">
                        @foreach ($monthOptions as $value => $name)
                            <flux:select.option :value="$value">{{ $name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
            @endforeach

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

            @if ($location !== '' || $equipmentTypeId !== '' || $from !== $thisMonth->format('Y-m') || $to !== $thisMonth->format('Y-m'))
                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters" :tooltip="__('Clear filters')" :aria-label="__('Clear filters')" />
            @endif
        </div>
    </flux:card>

    <div class="flex flex-col gap-6" wire:loading.delay.class="opacity-60" wire:target="from,to,location,equipmentTypeId,clearFilters">
        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            @foreach ($tiles as $tile)
                <flux:card size="sm" class="flex flex-col gap-1" wire:key="tile-{{ $loop->index }}">
                    <flux:text size="sm">{{ $tile['label'] }}</flux:text>
                    <flux:heading size="xl" class="tabular-nums">{{ $tile['value'] }}</flux:heading>
                    <flux:text size="sm" class="text-zinc-500 dark:text-zinc-400">{{ $tile['note'] }}</flux:text>
                    @if ($tile['href'] ?? null)
                        <flux:link :href="$tile['href']" wire:navigate class="text-sm">{{ __('See records') }}</flux:link>
                    @endif
                </flux:card>
            @endforeach
        </div>

        @foreach ($breakdowns as $kind => $breakdown)
            <flux:card wire:key="breakdown-{{ $kind }}">
                <flux:heading level="2" class="mb-4">{{ $breakdown['heading'] }}</flux:heading>

                <flux:table class="stack-table">
                    <flux:table.columns>
                        <flux:table.column>{{ $breakdown['label'] }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Due') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('On time') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Late') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Not done') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Still to come') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Completion rate') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('On-time rate') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($breakdown['rows'] as $row)
                            @php
                                $rowName = match ($kind) {
                                    'month' => \Carbon\CarbonImmutable::parse($row['month'].'-01')->translatedFormat('F Y'),
                                    'office' => $row['office'],
                                    default => $row['type'],
                                };
                            @endphp
                            <flux:table.row :key="$kind.'-'.$loop->index">
                                <flux:table.cell variant="strong" data-label="{{ $breakdown['label'] }}" class="whitespace-normal">{{ $rowName }}</flux:table.cell>
                                <flux:table.cell data-label="{{ __('Due') }}" align="end">{{ $row['due'] }}</flux:table.cell>
                                <flux:table.cell data-label="{{ __('On time') }}" align="end">{{ $row['on_time'] }}</flux:table.cell>
                                <flux:table.cell data-label="{{ __('Late') }}" align="end">{{ $row['late'] }}</flux:table.cell>
                                <flux:table.cell data-label="{{ __('Not done') }}" align="end">{{ $row['not_done'] }}</flux:table.cell>
                                <flux:table.cell data-label="{{ __('Still to come') }}" align="end">{{ $row['to_come'] }}</flux:table.cell>
                                <flux:table.cell data-label="{{ __('Completion rate') }}" align="end">{{ $rate($row['completion_rate']) }}</flux:table.cell>
                                <flux:table.cell data-label="{{ __('On-time rate') }}" align="end">{{ $rate($row['on_time_rate']) }}</flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="8">
                                    <flux:text class="py-4 text-center">{{ __('Nothing fell due in these months for these filters.') }}</flux:text>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </flux:card>
        @endforeach

        <flux:card>
            <flux:heading level="2" class="mb-4">{{ __('By technician') }}</flux:heading>

            <flux:table class="stack-table">
                <flux:table.columns>
                    <flux:table.column>{{ __('Technician') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Done on time') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Done late') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Follow-ups') }}</flux:table.column>
                    <flux:table.column />
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($report['technicians'] as $row)
                        <flux:table.row :key="'technician-'.$row['id']">
                            <flux:table.cell variant="strong" data-label="{{ __('Technician') }}">{{ $row['name'] }}</flux:table.cell>
                            <flux:table.cell data-label="{{ __('Done on time') }}" align="end">{{ $row['on_time'] }}</flux:table.cell>
                            <flux:table.cell data-label="{{ __('Done late') }}" align="end">{{ $row['late'] }}</flux:table.cell>
                            <flux:table.cell data-label="{{ __('Follow-ups') }}" align="end">{{ $row['follow_ups'] }}</flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:link :href="$this->technicianUrl($row['id'])" wire:navigate :aria-label="__('See records of :name', ['name' => $row['name']])">{{ __('See records') }}</flux:link>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5">
                                <flux:text class="py-4 text-center">{{ __('No maintenance was completed for these months and filters.') }}</flux:text>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>
    </div>
</div>
