@php
    $report = $this->report;
    $totals = $report['totals'];
    $months = array_map(fn (array $row): array => [
        ...$row,
        'date' => $row['month'].'-01',
        'name' => \Carbon\CarbonImmutable::parse($row['month'].'-01')->translatedFormat('F Y'),
    ], $report['months']);

    $outcomes = [
        'on_time' => ['label' => __('Done on time'), 'text' => 'text-emerald-500 dark:text-emerald-400'],
        'late' => ['label' => __('Done late'), 'text' => 'text-amber-500 dark:text-amber-400'],
        'not_done' => ['label' => __('Not done'), 'text' => 'text-red-500 dark:text-red-400'],
    ];

    $figures = [
        __('Due') => number_format($totals['due']),
        __('Done on time') => number_format($totals['on_time']),
        __('Done late') => number_format($totals['late']),
        __('Not done') => number_format($totals['not_done']),
        __('Still to come') => number_format($totals['to_come']),
        __('Completion rate') => $pct($totals['completion_rate']),
    ];
@endphp

<flux:card class="min-w-0 xl:col-span-2">
    <div class="mb-4">
        <flux:heading level="2">{{ __('Progress over time') }}</flux:heading>
        <flux:text size="sm">{{ __('Scheduled maintenance that fell due in these dates. Completion rate is done out of done and not done.') }}</flux:text>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-4">
        @foreach ($figures as $label => $value)
            <div wire:key="progress-figure-{{ $loop->index }}">
                <dt><flux:text size="sm">{{ $label }}</flux:text></dt>
                <dd class="text-lg font-semibold tabular-nums text-zinc-800 dark:text-white">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    @if ($totals['due'] === 0)
        <flux:text class="py-4 text-center">{{ __('Nothing fell due in these dates for these filters.') }}</flux:text>
    @elseif ($months !== [])
        <div wire:key="month-chart-{{ md5(json_encode($months)) }}">
            <x-chart :value="$months" stacked class="h-64" :label="__('Maintenance done on time, late and not done in each month')"
                :columns="['name' => __('Month'), 'on_time' => __('Done on time'), 'late' => __('Done late'), 'not_done' => __('Not done')]">
                @foreach ($outcomes as $field => $outcome)
                    <x-chart.bar :field="$field" :label="$outcome['label']" class="{{ $outcome['text'] }}" />
                @endforeach
                <x-chart.axis axis="x" field="date" :format="['month' => 'short']" />
                <x-chart.axis axis="y" :count="6" />
                <x-chart.cursor />
                <x-chart.tooltip :format="['month' => 'long', 'year' => 'numeric']" />
                <x-chart.legend />
            </x-chart>
        </div>
    @endif
</flux:card>
