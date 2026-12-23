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
        <div class="mt-4 flex flex-col gap-2 md:flex-row md:flex-wrap md:items-center">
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

    {{-- Tiles --}}
    @island(name: 'tiles', defer: true, always: true)
        @placeholder
            <div>
                <x-skeleton.stat-tiles :count="4" />
            </div>
        @endplaceholder

        @php
            // Literal class strings so Tailwind compiles them.
            $toneText = [
                'red' => 'text-red-600 dark:text-red-400',
                'amber' => 'text-amber-700 dark:text-amber-400',
                'cyan' => 'text-cyan-700 dark:text-cyan-400',
                'orange' => 'text-orange-700 dark:text-orange-400',
            ];
        @endphp

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($this->tiles as $tile)
                @php $hot = $tile['value'] > 0; $text = $toneText[$tile['tone']] ?? $toneText['amber']; @endphp
                <a href="{{ $tile['href'] }}" wire:navigate wire:key="tile-{{ $loop->index }}"
                    class="rounded-xl transition focus:outline-none focus-visible:ring-2 focus-visible:ring-accent">
                    <flux:card size="sm" class="flex h-full flex-col gap-2 hover:bg-zinc-50 dark:hover:bg-white/5">
                        <div class="flex items-center justify-between gap-2">
                            <flux:text size="sm">{{ $tile['label'] }}</flux:text>
                            <flux:icon :name="$tile['icon']" variant="micro" @class([$text => $hot, 'text-zinc-400' => ! $hot]) />
                        </div>
                        <flux:heading size="xl" @class(['tabular-nums', "$text!" => $hot])>{{ number_format($tile['value']) }}</flux:heading>
                        <flux:text size="sm" class="text-zinc-500 dark:text-zinc-400">{{ $tile['note'] }}</flux:text>
                    </flux:card>
                </a>
            @endforeach
        </div>
    @endisland

    {{-- My open work + needs attention --}}
    @island(name: 'work', defer: true, always: true)
        @placeholder
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <x-skeleton.list-card :rows="4" heading="{{ __('My open work') }}" :action="false" />
                <x-skeleton.table :rows="6" :columns="4" heading="{{ __('Needs attention') }}" class="xl:col-span-2" />
            </div>
        @endplaceholder

        @php
            $myLogs = $this->myLogs;
            $myVisits = $this->myVisits;
            $attention = $this->needsAttention;
        @endphp

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <flux:card>
                <div class="mb-4">
                    <flux:heading level="2">{{ __('My open work') }}</flux:heading>
                    <flux:text size="sm">{{ __('Your unfinished maintenance and your visits for today or missed') }}@if ($this->hasFilters) · {{ __('All offices and types') }}@endif</flux:text>
                </div>

                @if ($myLogs->isEmpty() && $myVisits->isEmpty())
                    <div class="flex flex-col items-center gap-2 py-8 text-center">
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
                                <flux:button size="sm" variant="primary" class="shrink-0 max-md:!h-11" :href="route('maintenance-logs.edit', $log)" wire:navigate :aria-label="__('Continue :number', ['number' => $log->number])">{{ __('Continue') }}</flux:button>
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

            <flux:card class="xl:col-span-2">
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
                                        @include('livewire.schedule.partials.device-action', ['device' => $device, 'completed' => null, 'name' => $name])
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
        </div>
    @endisland

    {{-- Next 7 days --}}
    @island(name: 'ahead', lazy: true, always: true)
        @placeholder
            <div>
                <x-skeleton.chart height="h-24" heading="{{ __('Next 7 days') }}" :action="false" />
            </div>
        @endplaceholder

        <flux:card>
            <div class="mb-4">
                <flux:heading level="2">{{ __('Next 7 days') }}</flux:heading>
                <flux:text size="sm">{{ __('Due and planned per day. Open a day in the schedule.') }}</flux:text>
            </div>

            <ul class="grid grid-cols-1 gap-2 sm:grid-cols-4 lg:grid-cols-7">
                @foreach ($this->nextSevenDays as $day)
                    @php
                        $date = \Carbon\CarbonImmutable::parse($day['date']);
                        $spoken = $date->format('l, F j').', '.__(':count due', ['count' => $day['due']]).', '.__(':count planned', ['count' => $day['planned']]);
                    @endphp
                    <li wire:key="next-{{ $day['date'] }}">
                        <a href="{{ $day['href'] }}" wire:navigate aria-label="{{ $spoken }}"
                            class="flex h-full min-h-11 items-center justify-between gap-2 rounded-lg border border-zinc-200 p-2 hover:bg-zinc-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent sm:flex-col sm:items-start sm:justify-start dark:border-white/10 dark:hover:bg-white/5">
                            <span class="text-sm font-medium text-zinc-800 dark:text-white">{{ $date->isToday() ? __('Today') : $date->format('D j') }}</span>
                            <span class="flex gap-2 text-xs tabular-nums sm:flex-col sm:gap-0.5">
                                <span @class(['font-medium text-amber-700 dark:text-amber-400' => $day['due'] > 0, 'text-zinc-500 dark:text-zinc-400' => $day['due'] === 0])>{{ __(':count due', ['count' => number_format($day['due'])]) }}</span>
                                <span @class(['font-medium text-blue-700 dark:text-blue-300' => $day['planned'] > 0, 'text-zinc-500 dark:text-zinc-400' => $day['planned'] === 0])>{{ __(':count planned', ['count' => number_format($day['planned'])]) }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </flux:card>
    @endisland

    {{-- Completed per month + schedule status, then overdue by office --}}
    @island(name: 'trend', lazy: true, always: true)
        @placeholder
            <div class="flex flex-col gap-6">
                <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                    <x-skeleton.chart height="h-64" heading="{{ __('Completed per month') }}" :action="false" class="xl:col-span-2" />
                    <x-skeleton.chart donut height="h-64" heading="{{ __('Schedule status') }}" :action="false" />
                </div>
                <x-skeleton.list-card :rows="3" heading="{{ __('Overdue by office') }}" :action="false" />
            </div>
        @endplaceholder

        @php
            $months = array_map(fn (array $row): array => [
                ...$row,
                'name' => \Carbon\CarbonImmutable::parse($row['month'])->format('F Y'),
            ], $this->completedPerMonth);
            $offices = $this->overdueByOffice;

            $toneClass = [
                'red' => 'text-red-500 dark:text-red-400',
                'amber' => 'text-amber-500 dark:text-amber-400',
                'green' => 'text-emerald-500 dark:text-emerald-400',
            ];
            $status = $this->scheduleStatus;
            $scheduled = array_sum(array_column($status, 'value'));
        @endphp

        <div class="flex flex-col gap-6">
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <flux:card class="xl:col-span-2">
                    <div class="mb-4">
                        <flux:heading level="2">{{ __('Completed per month') }}</flux:heading>
                        <flux:text size="sm">{{ __('Maintenance completed in the last 12 months') }}</flux:text>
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
                    <div class="mb-4">
                        <flux:heading level="2">{{ __('Schedule status') }}</flux:heading>
                        <flux:text size="sm">{{ __('Equipment with a due date') }}</flux:text>
                    </div>

                    @if ($scheduled > 0)
                        <div wire:key="status-chart">
                            <x-chart :value="$status" class="h-64" :label="__('Schedule status of :count devices', ['count' => number_format($scheduled)])" :columns="['label' => __('Status'), 'value' => __('Devices')]">
                                <x-chart.donut :colors="array_map(fn (array $row): string => $toneClass[$row['tone']], $status)">
                                    <flux:heading size="xl" class="tabular-nums">{{ number_format($scheduled) }}</flux:heading>
                                    <flux:text size="sm">{{ __('devices') }}</flux:text>
                                </x-chart.donut>
                                <x-chart.tooltip />
                                <x-chart.legend values />
                            </x-chart>
                        </div>
                    @else
                        <div wire:key="status-empty" class="flex h-64 flex-col items-center justify-center gap-2 text-center">
                            <flux:icon name="chart-pie" variant="outline" class="size-8 text-zinc-400" />
                            <flux:text size="sm">{{ $this->hasFilters ? __('No equipment with a due date matches these filters.') : __('No equipment has a due date yet.') }}</flux:text>
                        </div>
                    @endif
                </flux:card>
            </div>

            <flux:card>
                <div class="mb-4">
                    <flux:heading level="2">{{ __('Overdue by office') }}</flux:heading>
                    <flux:text size="sm">{{ __('Offices with the most overdue equipment') }}</flux:text>
                </div>

                @if ($offices === [])
                    <div class="flex flex-col items-center gap-2 py-8 text-center">
                        <flux:icon name="check-circle" variant="outline" class="size-8 text-zinc-400" />
                        <flux:text size="sm">{{ $this->hasFilters ? __('No office has overdue equipment for these filters.') : __('No office has overdue equipment.') }}</flux:text>
                    </div>
                @else
                    <ul class="grid grid-cols-1 gap-x-8 xl:grid-cols-2">
                        @foreach ($offices as $row)
                            <li class="border-b border-zinc-200 dark:border-white/10" wire:key="office-{{ $loop->index }}">
                                <a href="{{ $row['href'] }}" wire:navigate class="flex min-h-11 items-center justify-between gap-3 rounded-md px-1 py-2 hover:bg-zinc-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent dark:hover:bg-white/5">
                                    <span class="min-w-0 text-sm break-words text-zinc-800 dark:text-white">{{ $row['office'] }}</span>
                                    <flux:badge size="sm" color="red" class="shrink-0 tabular-nums">{{ __(':count overdue', ['count' => number_format($row['count'])]) }}</flux:badge>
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
