@php
    $coverage = $this->coverage;
    $totals = $coverage['totals'];
    $donut = collect($statuses)->map(fn (array $status, string $field): array => ['label' => $status['label'], 'value' => $totals[$field]])->values()->all();
    $neverUrl = $totals['never_serviced'] > 0 ? $this->unitsUrl('never_serviced') : null;
@endphp

<flux:card class="min-w-0">
    <div class="mb-4">
        <flux:heading level="2">{{ __('Equipment status') }}</flux:heading>
        <flux:text size="sm">{{ __('Each unit once, by when it was last serviced') }}</flux:text>
    </div>

    @if ($totals['total'] === 0)
        <div class="flex flex-col items-center gap-2 py-8 text-center">
            <flux:icon name="computer-desktop" variant="outline" class="size-8 text-zinc-400" />
            <flux:text size="sm">{{ __('No equipment matches these filters.') }}</flux:text>
        </div>
    @else
        <div wire:key="donut-{{ md5(json_encode($donut)) }}">
            <x-chart :value="$donut" class="h-48" :label="__(':percent of equipment serviced', ['percent' => $pct($totals['percent'])])" :columns="['label' => __('Status'), 'value' => __('Equipment')]">
                <x-chart.donut :inner="0.74" :colors="array_column($statuses, 'text')">
                    <span class="text-2xl font-semibold tabular-nums text-zinc-800 dark:text-white">{{ number_format($totals['total']) }}</span>
                    <flux:text size="sm">{{ __('units') }}</flux:text>
                </x-chart.donut>
                <x-chart.tooltip />
            </x-chart>
        </div>

        <ul class="mt-4 divide-y divide-zinc-200 dark:divide-white/10">
            @foreach ($statuses as $field => $status)
                <li class="flex min-h-11 items-center gap-2 py-1" wire:key="status-{{ $field }}">
                    <span class="size-2.5 shrink-0 rounded-xs {{ $status['fill'] }}" aria-hidden="true"></span>
                    <flux:text size="sm" class="min-w-0 flex-1">{{ $status['label'] }}</flux:text>
                    @if ($field === 'never_serviced' && $neverUrl)
                        <flux:link :href="$neverUrl" wire:navigate class="inline-flex min-h-11 min-w-11 items-center justify-end text-sm tabular-nums"
                            :aria-label="__(':label: :count, see the list', ['label' => $status['label'], 'count' => number_format($totals[$field])])">{{ number_format($totals[$field]) }}</flux:link>
                    @else
                        <flux:text size="sm" class="font-medium tabular-nums text-zinc-800 dark:text-white">{{ number_format($totals[$field]) }}</flux:text>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</flux:card>
