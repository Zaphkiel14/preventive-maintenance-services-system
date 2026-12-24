<div class="flex flex-col gap-6">

    {{-- Header + quick actions (renders immediately, no queries) --}}
    <flux:card>
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <flux:heading size="xl" level="1">{{ __('Dashboard') }}</flux:heading>
                <flux:text class="mt-1">
                    {{ __('Welcome back, :name', ['name' => auth()->user()->name]) }} · {{ today()->format('l, M j, Y') }}
                </flux:text>
            </div>

            <div class="flex flex-col gap-2 sm:flex-row">
                <flux:button size="sm" class="max-sm:!h-11" icon="calendar-days" :href="route('schedule.index', ['plan' => 1])" wire:navigate>{{ __('Plan a visit') }}</flux:button>
                <flux:button size="sm" class="max-sm:!h-11" variant="primary" icon="wrench-screwdriver" :href="route('maintenance.index')" wire:navigate>{{ __('Open maintenance') }}</flux:button>
            </div>
        </div>

        {{-- Filters --}}
        <div class="mt-3 flex flex-col gap-2 md:flex-row md:flex-wrap md:items-center">
            <flux:select size="sm" class="w-full max-md:!h-11 md:w-52" wire:model.live="location" :aria-label="__('Office')">
                <flux:select.option value="">{{ __('All offices') }}</flux:select.option>
                @foreach ($this->locations as $place)
                    <flux:select.option :value="$place">{{ $place }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select size="sm" class="w-full max-md:!h-11 md:w-44" wire:model.live="equipmentTypeId" :aria-label="__('Equipment type')">
                <flux:select.option value="">{{ __('All types') }}</flux:select.option>
                @foreach ($this->equipmentTypes as $type)
                    <flux:select.option :value="$type->id">{{ $type->name }}</flux:select.option>
                @endforeach
            </flux:select>

            @if ($this->hasFilters)
                <flux:button size="sm" variant="ghost" icon="x-mark" class="max-md:!size-11" wire:click="clearFilters" :tooltip="__('Clear filters')" :aria-label="__('Clear filters')" />
            @endif
        </div>
    </flux:card>

    <div class="flex flex-col gap-6" wire:loading.delay.class="opacity-60" wire:target="location,equipmentTypeId,clearFilters">

    {{-- Where the schedule stands: the share on schedule, then the four work counts --}}
    @island(name: 'tiles', defer: true, always: true)
        @placeholder
            <div class="grid grid-cols-1 gap-4 xl:grid-cols-5">
                <x-skeleton.chart height="h-28" heading="{{ __('On schedule') }}" :action="false" class="xl:col-span-2" />
                <x-skeleton.stat-tiles :count="4" class="grid-cols-2 xl:col-span-3 xl:!grid-cols-2" />
            </div>
        @endplaceholder

        @php
            $status = $this->scheduleStatus;
            $scheduled = array_sum(array_column($status, 'value'));
            $onSchedule = $status[2]['value'];
            // Rounded down, so it never reads 100% while something is overdue or due soon.
            $share = $scheduled > 0 ? (int) floor($onSchedule / $scheduled * 100) : null;
            // Literal class strings so Tailwind compiles them.
            $toneFill = [
                'red' => 'bg-red-500 dark:bg-red-400',
                'amber' => 'bg-amber-500 dark:bg-amber-400',
                'green' => 'bg-emerald-500 dark:bg-emerald-400',
            ];
        @endphp

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-5">
            <flux:card class="flex flex-col justify-center gap-3 xl:col-span-2">
                <flux:heading level="2">{{ __('On schedule') }}</flux:heading>

                @if ($share === null)
                    <flux:text size="sm">{{ $this->hasFilters ? __('No equipment with a due date matches these filters.') : __('No equipment has a due date yet.') }}</flux:text>
                @else
                    <div class="flex flex-wrap items-baseline gap-x-3">
                        <span class="text-4xl font-semibold tabular-nums text-zinc-800 dark:text-white">{{ $share }}%</span>
                        <flux:text size="sm">{{ trans_choice(':done of :count device|:done of :count devices', $scheduled, ['done' => number_format($onSchedule), 'count' => number_format($scheduled)]) }}</flux:text>
                    </div>

                    <div class="flex h-3 w-full gap-0.5 overflow-hidden rounded-full" role="img"
                        aria-label="{{ collect($status)->map(fn (array $row): string => $row['label'].': '.number_format($row['value']))->implode(', ') }}">
                        @foreach ($status as $row)
                            @if ($row['value'] > 0)
                                <div wire:key="share-{{ $row['tone'] }}" class="min-w-1.5 {{ $toneFill[$row['tone']] }}" style="flex: {{ $row['value'] }} 1 0%"></div>
                            @endif
                        @endforeach
                    </div>

                    <ul class="flex flex-wrap gap-x-4 gap-y-1">
                        @foreach ($status as $row)
                            <li class="flex items-center gap-1.5" wire:key="key-{{ $row['tone'] }}">
                                <span class="size-2 shrink-0 rounded-xs {{ $toneFill[$row['tone']] }}" aria-hidden="true"></span>
                                <flux:text size="sm">{{ $row['label'] }}</flux:text>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </flux:card>

            <div class="grid grid-cols-2 gap-4 xl:col-span-3">
                @foreach ($this->tiles as $tile)
                    @php $alert = $loop->first && $tile['value'] > 0; @endphp
                    <a href="{{ $tile['href'] }}" wire:navigate wire:key="tile-{{ $loop->index }}"
                        class="rounded-xl transition focus:outline-none focus-visible:ring-2 focus-visible:ring-accent">
                        <flux:card size="sm" @class(['flex h-full flex-col gap-1', 'hover:bg-zinc-50 dark:hover:bg-white/5' => ! $alert, '!border-red-300 !bg-red-50 hover:!bg-red-100 dark:!border-red-400/40 dark:!bg-red-400/10 dark:hover:!bg-red-400/15' => $alert])>
                            <div class="flex items-center justify-between gap-2">
                                <flux:text size="sm" @class(['font-medium', '!text-red-800 dark:!text-red-200' => $alert])>{{ $tile['label'] }}</flux:text>
                                <flux:icon :name="$tile['icon']" variant="micro" @class(['shrink-0', 'text-red-700 dark:text-red-300' => $alert, 'text-zinc-400' => ! $alert]) />
                            </div>
                            <span @class(['text-3xl font-semibold tabular-nums', 'text-red-700 dark:text-red-300' => $alert, 'text-zinc-800 dark:text-white' => ! $alert])>{{ number_format($tile['value']) }}</span>
                            <flux:text size="sm" @class(['!text-red-800 dark:!text-red-200' => $alert])>{{ $tile['note'] }}</flux:text>
                        </flux:card>
                    </a>
                @endforeach
            </div>
        </div>
    @endisland

    {{-- Needs attention, beside my own work and the week ahead --}}
    @island(name: 'work', defer: true, always: true)
        @placeholder
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <x-skeleton.table :rows="6" :columns="4" heading="{{ __('Needs attention') }}" class="xl:col-span-2" />
                <div class="flex flex-col gap-6">
                    <x-skeleton.list-card :rows="2" heading="{{ __('My open work') }}" :action="false" />
                    <x-skeleton.list-card :rows="7" heading="{{ __('Next 7 days') }}" :action="false" />
                </div>
            </div>
        @endplaceholder

        @php
            $myLogs = $this->myLogs;
            $myVisits = $this->myVisits;
            $attention = $this->needsAttention;
        @endphp

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <flux:card class="min-w-0 xl:col-span-2">
                <div class="mb-4 flex items-start justify-between gap-4">
                    <div>
                        <flux:heading level="2">{{ __('Needs attention') }}</flux:heading>
                        <flux:text size="sm">{{ __('The most overdue equipment') }}</flux:text>
                    </div>
                    <flux:link :href="$this->maintenanceUrl(\App\Enums\MaintenanceWorkFilter::Overdue)" wire:navigate class="shrink-0 text-sm">{{ __('View all') }}</flux:link>
                </div>

                @if ($attention->isEmpty())
                    <div class="flex flex-col items-center gap-2 py-8 text-center">
                        <flux:icon name="check-circle" variant="outline" class="size-8 text-zinc-400" />
                        <flux:text size="sm">{{ $this->hasFilters ? __('Nothing is overdue for these filters.') : __('Nothing is overdue.') }}</flux:text>
                    </div>
                @else
                    <flux:table class="stack-table">
                        <flux:table.columns>
                            <flux:table.column>{{ __('Device') }}</flux:table.column>
                            <flux:table.column>{{ __('Office') }}</flux:table.column>
                            <flux:table.column>{{ __('Overdue by') }}</flux:table.column>
                            <flux:table.column />
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($attention as $device)
                                @php
                                    $name = $device->description ?: trim($device->brand.' '.$device->model);
                                    $late = (int) $device->next_maintenance_due_on->diffInDays(today());
                                    $openLog = $device->openLog;
                                @endphp
                                <flux:table.row :key="'attention-'.$device->id">
                                    <flux:table.cell variant="strong" class="whitespace-normal">
                                        <flux:link :href="route('devices.show', $device)" wire:navigate class="font-medium">{{ $name }}</flux:link>
                                        <flux:text size="sm" class="block font-normal">{{ $device->property_number ?: __('No property number') }}</flux:text>
                                    </flux:table.cell>
                                    <flux:table.cell class="whitespace-normal">{{ $device->location ?: '—' }}</flux:table.cell>
                                    <flux:table.cell>
                                        <flux:badge size="sm" color="red">{{ trans_choice(':count day|:count days', $late, ['count' => number_format($late)]) }}</flux:badge>
                                    </flux:table.cell>
                                    <flux:table.cell align="end" data-label="">
                                        @include('livewire.schedule.partials.device-action', ['device' => $device, 'completed' => null, 'name' => $name, 'actionVariant' => 'outline'])
                                        @if ($openLog && $openLog->performed_by !== auth()->id())
                                            <flux:text size="sm" class="mt-1">{{ __('Opened by :name', ['name' => $openLog->performer?->name]) }}</flux:text>
                                        @endif
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </flux:card>
            <div class="flex min-w-0 flex-col gap-6">
                <flux:card>
                    <div class="mb-4">
                        <flux:heading level="2">{{ __('My open work') }}</flux:heading>
                        <flux:text size="sm">{{ __('Your unfinished maintenance and your visits for today or missed') }}@if ($this->hasFilters) · {{ __('All offices and types') }}@endif</flux:text>
                    </div>

                    @if ($myLogs->isEmpty() && $myVisits->isEmpty())
                        <div class="flex flex-col items-center gap-2 py-4 text-center">
                            <flux:icon name="check-circle" variant="outline" class="size-8 text-zinc-400" />
                            <flux:text size="sm">{{ __('Nothing waiting for you.') }}</flux:text>
                        </div>
                    @else
                        <ul class="divide-y divide-zinc-200 dark:divide-white/10">
                            @foreach ($myLogs as $log)
                                @php $name = $log->device->description ?: trim($log->device->brand.' '.$log->device->model); @endphp
                                <li class="flex items-center justify-between gap-3 py-3" wire:key="log-{{ $log->id }}">
                                    <div class="min-w-0">
                                        <flux:text class="font-medium break-words text-zinc-800 dark:text-white">{{ $name }}</flux:text>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <flux:text size="sm">{{ $log->number }}</flux:text>
                                            <flux:badge size="sm" :color="$log->status->color()">{{ $log->status->label() }}</flux:badge>
                                        </div>
                                    </div>
                                    <flux:button size="sm" class="shrink-0 max-md:!h-11" :href="route('maintenance-logs.edit', $log)" wire:navigate :aria-label="__('Continue :number', ['number' => $log->number])">{{ __('Continue') }}</flux:button>
                                </li>
                            @endforeach

                            @foreach ($myVisits as $visit)
                                @php
                                    $office = $visit->location ?? __('No office recorded');
                                    $day = $visit->visit_on->toDateString();
                                @endphp
                                <li class="flex items-center justify-between gap-3 py-3" wire:key="visit-{{ $visit->id }}">
                                    <div class="min-w-0">
                                        <flux:text class="font-medium break-words text-zinc-800 dark:text-white">{{ __('Visit: :office', ['office' => $office]) }}</flux:text>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <flux:text size="sm">{{ $visit->visit_on->isToday() ? __('Today') : $visit->visit_on->format('M j') }}</flux:text>
                                            <flux:badge size="sm" :color="$visit->status()->color()">{{ $visit->status()->label() }}</flux:badge>
                                            <flux:text size="sm">{{ __(':done of :total done', ['done' => $visit->doneCount(), 'total' => $visit->deviceCount()]) }}</flux:text>
                                        </div>
                                    </div>
                                    <flux:button size="sm" class="shrink-0 max-md:!h-11" :href="route('schedule.index', ['day' => $day])" wire:navigate :aria-label="__('Open the visit to :office on :date', ['office' => $office, 'date' => $visit->visit_on->format('F j')])">{{ __('Open') }}</flux:button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </flux:card>
                <flux:card>
                    <div class="mb-2">
                        <flux:heading level="2">{{ __('Next 7 days') }}</flux:heading>
                        <flux:text size="sm">{{ __('Due and planned per day. Open a day in the schedule.') }}</flux:text>
                    </div>

                    <ul class="divide-y divide-zinc-200 dark:divide-white/10">
                        @foreach ($this->nextSevenDays as $day)
                            @php
                                $date = \Carbon\CarbonImmutable::parse($day['date']);
                                $spoken = $date->format('l, F j').', '.__(':count due', ['count' => $day['due']]).', '.__(':count planned', ['count' => $day['planned']]);
                            @endphp
                            <li wire:key="next-{{ $day['date'] }}">
                                <a href="{{ $day['href'] }}" wire:navigate aria-label="{{ $spoken }}"
                                    class="flex min-h-11 items-center justify-between gap-3 rounded-md px-1 py-1.5 hover:bg-zinc-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent dark:hover:bg-white/5">
                                    <span class="text-sm font-medium text-zinc-800 dark:text-white">{{ $date->isToday() ? __('Today') : $date->format('D j') }}</span>
                                    <span class="grid grid-cols-2 gap-3 text-end text-sm tabular-nums">
                                        <span @class(['font-medium text-amber-700 dark:text-amber-400' => $day['due'] > 0, 'text-zinc-500 dark:text-zinc-400' => $day['due'] === 0])>{{ __(':count due', ['count' => number_format($day['due'])]) }}</span>
                                        <span @class(['font-medium text-blue-700 dark:text-blue-300' => $day['planned'] > 0, 'text-zinc-500 dark:text-zinc-400' => $day['planned'] === 0])>{{ __(':count planned', ['count' => number_format($day['planned'])]) }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </flux:card>
            </div>
        </div>
    @endisland

    {{-- Completed per month, beside overdue by office --}}
    @island(name: 'trend', lazy: true, always: true)
        @placeholder
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <x-skeleton.chart height="h-64" heading="{{ __('Completed per month') }}" :action="false" class="xl:col-span-2" />
                <x-skeleton.list-card :rows="4" heading="{{ __('Overdue by office') }}" :action="false" />
            </div>
        @endplaceholder

        @php
            $months = array_map(fn (array $row): array => [
                ...$row,
                'name' => \Carbon\CarbonImmutable::parse($row['month'])->format('F Y'),
            ], $this->completedPerMonth);
            $current = $months[count($months) - 1];
            $previous = $months[count($months) - 2];
            $offices = $this->overdueByOffice;
            $most = max([1, ...array_column($offices, 'count')]);
        @endphp

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <flux:card class="min-w-0 xl:col-span-2">
                <div class="mb-4">
                    <flux:heading level="2">{{ __('Completed per month') }}</flux:heading>
                    <flux:text size="sm">{{ __(':current so far in :month, :previous in :last. Last 12 months shown.', [
                        'current' => number_format($current['completed']),
                        'month' => \Carbon\CarbonImmutable::parse($current['month'])->format('F'),
                        'previous' => number_format($previous['completed']),
                        'last' => \Carbon\CarbonImmutable::parse($previous['month'])->format('F'),
                    ]) }}</flux:text>
                </div>

                @if (array_sum(array_column($months, 'completed')) > 0)
                    <div wire:key="completed-chart">
                        <x-chart :value="$months" class="h-64" :label="__('Maintenance completed in each of the last 12 months')" :columns="['name' => __('Month'), 'completed' => __('Completed')]">
                            <x-chart.bar field="completed" :label="__('Completed')" class="text-emerald-500 dark:text-emerald-400" />
                            <x-chart.axis axis="x" field="month" :format="['month' => 'short']" />
                            <x-chart.axis axis="y" />
                            <x-chart.cursor />
                            <x-chart.tooltip :format="['month' => 'long', 'year' => 'numeric']" />
                        </x-chart>
                    </div>
                @else
                    <div wire:key="completed-empty" class="flex h-64 flex-col items-center justify-center gap-2 text-center">
                        <flux:icon name="chart-bar" variant="outline" class="size-8 text-zinc-400" />
                        <flux:text size="sm">{{ $this->hasFilters ? __('No maintenance completed for these filters in the last 12 months.') : __('No maintenance completed in the last 12 months.') }}</flux:text>
                    </div>
                @endif
            </flux:card>

            <flux:card>
                <div class="mb-2">
                    <flux:heading level="2">{{ __('Overdue by office') }}</flux:heading>
                    <flux:text size="sm">{{ __('Offices with the most overdue equipment') }}</flux:text>
                </div>

                @if ($offices === [])
                    <div class="flex flex-col items-center gap-2 py-8 text-center">
                        <flux:icon name="check-circle" variant="outline" class="size-8 text-zinc-400" />
                        <flux:text size="sm">{{ $this->hasFilters ? __('No office has overdue equipment for these filters.') : __('No office has overdue equipment.') }}</flux:text>
                    </div>
                @else
                    <ul>
                        @foreach ($offices as $row)
                            <li wire:key="office-{{ $loop->index }}">
                                <a href="{{ $row['href'] }}" wire:navigate class="block min-h-11 rounded-md px-1 py-2 hover:bg-zinc-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent dark:hover:bg-white/5">
                                    <span class="flex items-baseline justify-between gap-3">
                                        <span class="min-w-0 text-sm break-words text-zinc-800 dark:text-white">{{ $row['office'] }}</span>
                                        <span class="shrink-0 text-sm font-medium tabular-nums text-red-700 dark:text-red-300">{{ __(':count overdue', ['count' => number_format($row['count'])]) }}</span>
                                    </span>
                                    <span class="mt-1.5 block h-1.5 rounded-full bg-zinc-100 dark:bg-white/10" aria-hidden="true">
                                        <span class="block h-full rounded-full bg-red-500 dark:bg-red-400" style="width: {{ round($row['count'] / $most * 100, 2) }}%"></span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </flux:card>
        </div>
    @endisland

    {{-- Setup issues: administrators only, nothing at all when there are none --}}
    @island(name: 'setup', defer: true, always: true)
        @placeholder
            <div class="hidden"></div>
        @endplaceholder

        @if ($this->setupIssues !== [])
            <flux:card>
                <div class="mb-4">
                    <flux:heading level="2">{{ __('Setup issues') }}</flux:heading>
                    <flux:text size="sm">{{ __('Gaps that keep equipment from being serviced') }}@if ($this->hasFilters) · {{ __('All offices and types') }}@endif</flux:text>
                </div>

                <ul class="divide-y divide-zinc-200 dark:divide-white/10">
                    @foreach ($this->setupIssues as $issue)
                        <li wire:key="issue-{{ $loop->index }}">
                            <a href="{{ $issue['href'] }}" wire:navigate class="flex min-h-11 items-center justify-between gap-3 rounded-md px-1 py-2 hover:bg-zinc-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent dark:hover:bg-white/5">
                                <span class="min-w-0 text-sm text-zinc-800 dark:text-white">{{ $issue['label'] }}</span>
                                <flux:badge size="sm" color="amber" class="shrink-0 tabular-nums">{{ number_format($issue['count']) }}</flux:badge>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </flux:card>
        @endif
    @endisland
    </div>
</div>
