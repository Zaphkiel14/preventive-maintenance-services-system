{{-- The four headline figures, each with what it is measured against. --}}
@php
    $totals = $this->coverage['totals'];
    $comparison = $this->comparison;
    // "So far" only while the chosen dates are still running.
    $running = $to >= today()->toDateString();
    $previous = $comparison === null ? [] : ['from' => $day($comparison['from']), 'to' => $day($comparison['to'])];
    $overdueUrl = $totals['overdue'] > 0 ? $this->unitsUrl('overdue') : null;

    // Better or worse is said with an arrow and words, not colour alone.
    $trend = fn (float $change): array => match (true) {
        $change > 0 => ['icon' => 'arrow-trending-up', 'class' => 'text-emerald-700 dark:text-emerald-400'],
        $change < 0 => ['icon' => 'arrow-trending-down', 'class' => 'text-red-700 dark:text-red-300'],
        default => ['icon' => 'minus', 'class' => 'text-zinc-500 dark:text-zinc-400'],
    };
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <flux:card class="flex flex-col gap-2">
        <flux:heading level="2">{{ __('Equipment serviced') }}</flux:heading>
        <span class="text-3xl font-semibold tabular-nums text-zinc-800 dark:text-white">{{ $totals['total'] === 0 ? '—' : $pct($totals['percent']) }}</span>
        @if ($totals['total'] === 0)
            <flux:text size="sm">{{ __('No equipment matches these filters.') }}</flux:text>
        @else
            <flux:text size="sm">{{ __(':serviced of :total, from :from to :to', ['serviced' => number_format($totals['serviced']), 'total' => number_format($totals['total']), 'from' => $day($from), 'to' => $day($to)]) }}</flux:text>
        @endif
    </flux:card>

    <flux:card class="flex flex-col gap-2">
        <flux:heading level="2">{{ __('Jobs finished') }}</flux:heading>
        @if ($comparison === null)
            <span class="text-3xl font-semibold text-zinc-800 dark:text-white">—</span>
            <flux:text size="sm">{{ __('No comparison: these dates have not started yet.') }}</flux:text>
        @else
            @php $change = $comparison['done_change']; $look = $trend($change); @endphp
            <span class="text-3xl font-semibold tabular-nums text-zinc-800 dark:text-white">{{ number_format($comparison['done']) }}</span>
            <p class="flex items-start gap-1.5 text-sm {{ $look['class'] }}">
                <flux:icon :name="$look['icon']" variant="micro" class="mt-0.5 shrink-0" />
                <span>
                    @if ($change === 0)
                        {{ __('The same as :from – :to', $previous) }}
                    @elseif ($change > 0)
                        {{ __(':count more than :from – :to', ['count' => number_format($change), ...$previous]) }}
                    @else
                        {{ __(':count fewer than :from – :to', ['count' => number_format(abs($change)), ...$previous]) }}
                    @endif
                </span>
            </p>
            <flux:text size="sm">{{ $running ? __('All scheduled work finished in these dates, so far') : __('All scheduled work finished in these dates') }}</flux:text>
        @endif
    </flux:card>

    <flux:card class="flex flex-col gap-2">
        <flux:heading level="2">{{ __('Finished on time') }}</flux:heading>
        @if ($comparison === null)
            <span class="text-3xl font-semibold text-zinc-800 dark:text-white">—</span>
            <flux:text size="sm">{{ __('No comparison: these dates have not started yet.') }}</flux:text>
        @else
            @php $rateChange = $comparison['on_time_rate_change']; @endphp
            <span class="text-3xl font-semibold tabular-nums text-zinc-800 dark:text-white">{{ $pct($comparison['on_time_rate']) }}</span>
            @if ($comparison['on_time_rate'] === null)
                <flux:text size="sm">{{ __('No scheduled work finished yet.') }}</flux:text>
            @elseif ($rateChange === null)
                <flux:text size="sm">{{ __('No earlier rate to compare with.') }}</flux:text>
            @else
                @php $look = $trend((float) $rateChange); @endphp
                <p class="flex items-start gap-1.5 text-sm {{ $look['class'] }}">
                    <flux:icon :name="$look['icon']" variant="micro" class="mt-0.5 shrink-0" />
                    <span>
                        @if ((float) $rateChange === 0.0)
                            {{ __('Unchanged from :from – :to', $previous) }}
                        @elseif ($rateChange > 0)
                            {{ __(':points points higher than :from – :to', ['points' => number_format($rateChange, 1), ...$previous]) }}
                        @else
                            {{ __(':points points lower than :from – :to', ['points' => number_format(abs($rateChange), 1), ...$previous]) }}
                        @endif
                    </span>
                </p>
            @endif
            @if ($comparison['on_time_rate'] !== null)
                <flux:text size="sm">{{ trans_choice('Of the :count job finished|Of the :count jobs finished', $comparison['done'], ['count' => number_format($comparison['done'])]) }}</flux:text>
            @endif
        @endif
    </flux:card>

    <flux:card class="flex flex-col gap-2">
        <flux:heading level="2">{{ __('Overdue') }}</flux:heading>
        <span @class(['text-3xl font-semibold tabular-nums', 'text-red-700 dark:text-red-300' => $totals['overdue'] > 0, 'text-zinc-800 dark:text-white' => $totals['overdue'] === 0])>{{ number_format($totals['overdue']) }}</span>
        <flux:text size="sm">{{ __('As of today') }}</flux:text>
        @if ($overdueUrl)
            <flux:link :href="$overdueUrl" wire:navigate class="inline-flex min-h-11 items-center self-start text-sm sm:min-h-6"
                :aria-label="__(':label: :count, see the list', ['label' => __('Overdue'), 'count' => number_format($totals['overdue'])])">{{ __('See the list') }}</flux:link>
        @endif
    </flux:card>
</div>
