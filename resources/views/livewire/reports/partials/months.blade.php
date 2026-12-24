@php
    $report = $this->report;
    $coverage = $this->coverage;
    $months = array_map(fn (array $row): array => [
        ...$row,
        'name' => \Carbon\CarbonImmutable::parse($row['month'].'-01')->translatedFormat('F Y'),
    ], $report['months']);
@endphp

<flux:card>
    <div class="mb-4">
        <flux:heading level="2">{{ __('Month by month') }}</flux:heading>
        <flux:text size="sm">{{ __('Scheduled maintenance by the month it fell due') }}</flux:text>
    </div>

    @if ($report['totals']['due'] > 0 && $months !== [])
        <flux:table class="stack-table">
            <flux:table.columns>
                <flux:table.column>{{ __('Month') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Due') }}</flux:table.column>
                <flux:table.column align="end">{{ __('On time') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Late') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Not done') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Still to come') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Completion rate') }}</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($months as $row)
                    <flux:table.row :key="'month-'.$row['month']">
                        <flux:table.cell variant="strong" data-label="{{ __('Month') }}">{{ $row['name'] }}</flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('Due') }}">{{ number_format($row['due']) }}</flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('On time') }}">{{ number_format($row['on_time']) }}</flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('Late') }}">{{ number_format($row['late']) }}</flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('Not done') }}">{{ number_format($row['not_done']) }}</flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('Still to come') }}">{{ number_format($row['to_come']) }}</flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('Completion rate') }}">{{ $pct($row['completion_rate']) }}</flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @elseif ($report['totals']['due'] > 0)
        <flux:text size="sm">{{ __('Choose dates in more than one month to compare months.') }}</flux:text>
    @else
        <flux:text size="sm">{{ __('There are no months to show.') }}</flux:text>
    @endif

    <flux:separator class="my-4" />

    <div class="flex flex-col gap-1 sm:flex-row sm:gap-6">
        <flux:text size="sm">
            {{ __('Follow-ups finished: :count', ['count' => number_format($report['follow_ups'])]) }}
            @if ($report['follow_ups'] > 0)
                · <flux:link :href="$this->followUpsUrl()" wire:navigate>{{ __('See records') }}</flux:link>
            @endif
        </flux:text>
        <flux:text size="sm">{{ __('Completed without a due date (not in the rates): :count', ['count' => number_format($report['unscheduled'])]) }}</flux:text>
    </div>

    @if ($coverage['read_only'] > 0 || $coverage['not_ready'] > 0)
        <flux:text size="sm" class="mt-1">
            {{ __('Not in the percentages: :readonly read-only and :notready not ready for maintenance.', ['readonly' => number_format($coverage['read_only']), 'notready' => number_format($coverage['not_ready'])]) }}
        </flux:text>
    @endif
</flux:card>
