@php
    $upcoming = $this->upcoming;
    $weeks = array_map(fn (array $week): array => ['week' => $week['week'], 'total' => $week['total']], $upcoming['weeks']);
@endphp

<flux:card id="coming-up" class="scroll-mt-4">
    <div class="mb-4 flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
        <div>
            <flux:heading level="2">{{ __('Coming up') }}</flux:heading>
            <flux:text size="sm">{{ trans_choice(':count maintenance job due from today to :until|:count maintenance jobs due from today to :until', $upcoming['total'], ['count' => number_format($upcoming['total']), 'until' => $day($upcoming['until'])]) }}</flux:text>
            <flux:text size="sm">{{ __('Counted from today, whatever dates are chosen.') }}</flux:text>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <flux:radio.group variant="segmented" size="sm" wire:model.live="upcomingDays" :aria-label="__('Look ahead')">
                <flux:radio value="30" :label="__('30 days')" />
                <flux:radio value="60" :label="__('60 days')" />
                <flux:radio value="90" :label="__('90 days')" />
                <flux:radio value="custom" :label="__('Until…')" />
            </flux:radio.group>

            @if ($upcomingDays === 'custom')
                <div class="sm:w-44" wire:key="upcoming-until">
                    <x-date-picker size="sm" align="end" wire:model.live="upcomingUntil" :min="today()->toDateString()" :aria-label="__('Coming up until')" />
                </div>
            @endif
        </div>
    </div>

    @if ($upcoming['total'] === 0)
        <div class="flex flex-col items-center gap-2 py-8 text-center">
            <flux:icon name="calendar" variant="outline" class="size-8 text-zinc-400" />
            <flux:text size="sm">{{ __('Nothing is due in this period.') }}</flux:text>
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <div class="min-w-0 xl:col-span-2">
                <flux:text size="sm" class="mb-2">{{ __('Maintenance due per week (weeks start on Sunday)') }}</flux:text>
                <div wire:key="upcoming-chart-{{ md5(json_encode($weeks)) }}">
                    <x-chart :value="$weeks" class="h-56" :label="__('Maintenance due in each week')" :columns="['week' => __('Week of'), 'total' => __('Maintenance due')]">
                        <x-chart.bar field="total" :label="__('Maintenance due')" class="text-amber-500 dark:text-amber-400" />
                        <x-chart.axis axis="x" field="week" :format="['month' => 'short', 'day' => 'numeric']" />
                        <x-chart.axis axis="y" :count="6" />
                        <x-chart.cursor />
                        <x-chart.tooltip />
                    </x-chart>
                </div>
            </div>

            <div>
                <flux:text size="sm" class="mb-2">{{ __('By equipment type') }}</flux:text>
                <ul class="divide-y divide-zinc-200 dark:divide-white/10">
                    @foreach ($upcoming['types'] as $type)
                        <li class="flex items-center justify-between gap-3 py-2" wire:key="upcoming-type-{{ $type['id'] }}">
                            <flux:text size="sm" class="min-w-0 break-words">{{ $type['type'] }}</flux:text>
                            <flux:text size="sm" class="shrink-0 font-medium tabular-nums text-zinc-800 dark:text-white">{{ number_format($type['total']) }}</flux:text>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
</flux:card>
