@php
    $shownMonth = \Carbon\CarbonImmutable::parse($month.'-01');
    $today = today()->toDateString();

    // Literal class strings so Tailwind compiles them.
    $chipClasses = [
        'overdue' => 'bg-red-100 font-medium text-red-800 dark:bg-red-500/20 dark:text-red-200',
        'due' => 'bg-amber-100 font-medium text-amber-900 dark:bg-amber-500/20 dark:text-amber-200',
        'planned' => 'bg-blue-100 font-medium text-blue-800 dark:bg-blue-500/20 dark:text-blue-200',
        'done' => 'bg-emerald-100 font-medium text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-200',
        'expected' => 'border border-dashed border-zinc-300 text-zinc-600 dark:border-white/20 dark:text-zinc-400',
    ];
    $words = [
        'overdue' => __(':count overdue'),
        'due' => __(':count due'),
        'planned' => __(':count planned'),
        'done' => __(':count done'),
        'expected' => __(':count expected'),
    ];

    // Only the counts a day actually has, as [key => text].
    $chips = fn (array $day): array => collect($words)
        ->filter(fn (string $word, string $key): bool => $day[$key] > 0)
        ->map(fn (string $word, string $key): string => str_replace(':count', number_format($day[$key]), $word))
        ->all();

    $spoken = fn (array $day, \Carbon\CarbonImmutable $date): string => implode(', ', [
        $date->format('l, F j'),
        ...($day['isToday'] ? [__('today')] : []),
        ...($chips($day) ?: [__('nothing scheduled')]),
    ]);

    // Padding days past either end of the browsable range can't be opened.
    $reachable = fn (array $day): bool => $day['inMonth']
        || ($day['date'] < $month.'-01' ? $this->canGoBack : $this->canGoForward);
@endphp

<div>
    <flux:card>
        <div class="mb-4">
            <flux:heading size="xl" level="1">{{ __('Schedule') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Due dates, planned visits and finished work, month by month.') }}</flux:text>
        </div>

        {{-- Toolbar --}}
        <div class="flex flex-col gap-2 lg:flex-row lg:flex-wrap lg:items-center">
            <div class="flex items-center gap-2">
                <flux:button size="sm" class="max-md:!size-11" icon="chevron-left" wire:click="previousMonth" :disabled="! $this->canGoBack" :aria-label="__('Previous month')" />
                <flux:button size="sm" class="max-md:!h-11" wire:click="goToToday">{{ __('Today') }}</flux:button>
                <flux:button size="sm" class="max-md:!size-11" icon="chevron-right" wire:click="nextMonth" :disabled="! $this->canGoForward" :aria-label="__('Next month')" />
                <flux:heading size="lg" level="2" class="ms-1" aria-live="polite">{{ $shownMonth->format('F Y') }}</flux:heading>
            </div>

            <div class="flex flex-col gap-2 md:flex-row md:flex-wrap md:items-center lg:ms-auto">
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

                <div class="flex min-h-11 shrink-0 items-center md:min-h-0">
                    <flux:field variant="inline">
                        <flux:switch wire:model.live="mine" />
                        <flux:label>{{ __('My visits only') }}</flux:label>
                    </flux:field>
                </div>

                <flux:button size="sm" class="shrink-0 max-md:!h-11" variant="primary" icon="plus" wire:click="$dispatch('edit-visit')">{{ __('Plan a visit') }}</flux:button>
            </div>
        </div>

        @if ($mine)
            <flux:text size="sm" class="mt-3 font-medium">{{ __('“My visits only” narrows planned counts and visits; due and done counts still cover everyone.') }}</flux:text>
        @endif
    </flux:card>

    <div class="mt-6 grid grid-cols-1 items-start gap-6 xl:grid-cols-4" wire:loading.delay.class="opacity-60" wire:target="previousMonth,nextMonth,goToToday,location,equipmentTypeId,mine">
        {{-- A phone month with no days to list leaves the panel's message to say so. --}}
        @php
            $listed = collect($this->weeks)->flatten(1)
                ->filter(fn (array $cell): bool => $cell['inMonth'] && ($cell['isToday'] || $chips($cell) !== []));
        @endphp
        <flux:card @class(['min-w-0 xl:col-span-3', 'max-md:hidden' => $listed->isEmpty()])>
            {{-- Month grid (md and up) --}}
            <div class="max-md:hidden">
                <div class="grid grid-cols-7 gap-1 pb-1" aria-hidden="true">
                    @foreach ($this->weeks[0] as $cell)
                        <div class="text-center text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ \Carbon\CarbonImmutable::parse($cell['date'])->format('D') }}</div>
                    @endforeach
                </div>

                <div class="grid grid-cols-7 gap-1">
                    @foreach ($this->weeks as $week)
                        @foreach ($week as $cell)
                            @php $date = \Carbon\CarbonImmutable::parse($cell['date']); @endphp
                            <button type="button" wire:key="cell-{{ $cell['date'] }}" wire:click="openDay('{{ $cell['date'] }}')"
                                @disabled(! $reachable($cell))
                                aria-label="{{ $spoken($cell, $date) }}" @if ($cell['isToday']) aria-current="date" @endif
                                @class([
                                    'flex min-h-24 min-w-0 flex-col items-stretch justify-start gap-1 rounded-lg border p-1 text-start 2xl:p-1.5',
                                    'enabled:cursor-pointer enabled:hover:bg-zinc-50 dark:enabled:hover:bg-white/5',
                                    'focus:outline-none focus-visible:ring-2 focus-visible:ring-accent',
                                    'border-zinc-200 dark:border-white/10' => ! $cell['isToday'],
                                    'border-accent ring-1 ring-accent' => $cell['isToday'],
                                    'bg-zinc-50 dark:bg-white/[0.02]' => ! $cell['inMonth'],
                                ])>
                                <span @class([
                                    'text-sm tabular-nums',
                                    'font-semibold text-zinc-800 dark:text-white' => $cell['inMonth'],
                                    'text-zinc-500 dark:text-zinc-400' => ! $cell['inMonth'],
                                ])>{{ $date->day }}@if ($cell['isToday']) <span class="text-xs font-medium">{{ __('Today') }}</span>@endif</span>

                                @foreach ($chips($cell) as $key => $text)
                                    <span class="rounded px-1 text-xs leading-5 tabular-nums {{ $chipClasses[$key] }}">{{ $text }}</span>
                                @endforeach
                            </button>
                        @endforeach
                    @endforeach
                </div>
            </div>

            {{-- Phones: only the days that have something, plus today --}}
            <div class="md:hidden">
                <ul class="space-y-2">
                    @foreach ($listed as $cell)
                        @php $date = \Carbon\CarbonImmutable::parse($cell['date']); @endphp
                        <li wire:key="row-{{ $cell['date'] }}">
                            <button type="button" wire:click="openDay('{{ $cell['date'] }}')" aria-label="{{ $spoken($cell, $date) }}"
                                @class([
                                    'flex min-h-11 w-full items-center justify-between gap-3 rounded-lg border px-3 py-2 text-start focus:outline-none focus-visible:ring-2 focus-visible:ring-accent',
                                    'border-zinc-200 dark:border-white/10' => ! $cell['isToday'],
                                    'border-accent ring-1 ring-accent' => $cell['isToday'],
                                ])>
                                <span class="shrink-0 text-sm font-medium text-zinc-800 dark:text-white">
                                    {{ $date->format('D, M j') }}
                                    @if ($cell['isToday'])
                                        <span class="block text-xs">{{ __('Today') }}</span>
                                    @endif
                                </span>
                                <span class="flex flex-wrap justify-end gap-1">
                                    @forelse ($chips($cell) as $key => $text)
                                        <span class="rounded px-1.5 text-xs leading-5 tabular-nums {{ $chipClasses[$key] }}">{{ $text }}</span>
                                    @empty
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Nothing scheduled') }}</span>
                                    @endforelse
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
        </flux:card>

        @include('livewire.schedule.partials.month-panel')
    </div>

    {{-- One day --}}
    <flux:modal name="schedule-day" class="w-[720px] max-w-[95vw]" x-on:close="$wire.day !== '' && $wire.closeDay()">
        @if ($day !== '')
            @php
                $chosen = \Carbon\CarbonImmutable::parse($day);
                $counts = $this->dayCounts;
                $visits = $this->visits;
                $devices = $this->dayDevices;
            @endphp

            <div class="space-y-6" wire:key="day-{{ $day }}">
                <div class="flex flex-col gap-3 pe-8 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <flux:heading size="lg" level="2">{{ $chosen->format('l, F j, Y') }}</flux:heading>
                        <div class="mt-2 flex flex-wrap gap-1">
                            @forelse ($chips($counts) as $key => $text)
                                <span class="rounded px-1.5 text-xs leading-5 tabular-nums {{ $chipClasses[$key] }}">{{ $text }}</span>
                            @empty
                                <flux:text size="sm">{{ __('Nothing scheduled') }}</flux:text>
                            @endforelse
                        </div>
                    </div>
                    @if ($day >= $today)
                        <flux:button size="sm" class="shrink-0 max-md:!h-11" icon="plus" wire:click="$dispatch('edit-visit', { date: '{{ $day }}' })">{{ __('Plan a visit') }}</flux:button>
                    @endif
                </div>

                @if ($visits->isNotEmpty())
                    <section class="space-y-3">
                        <flux:heading level="3">{{ $mine ? __('My visits') : __('Planned visits') }}</flux:heading>

                        @foreach ($visits as $visit)
                            @php
                                $status = $visit->status();
                                $office = $visit->location ?? __('No office recorded');
                                $done = $visit->doneCount();
                                $total = $visit->deviceCount();
                                $changeable = $visit->canBeChangedBy(auth()->user());
                                $canEdit = $changeable && in_array($status, [\App\Enums\MaintenanceVisitStatus::Planned, \App\Enums\MaintenanceVisitStatus::Missed], true);
                                $canRemove = $changeable && $done < $total;
                            @endphp
                            <div class="space-y-2 rounded-lg border border-zinc-200 p-3 dark:border-white/10" wire:key="day-visit-{{ $visit->id }}">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <flux:text class="font-medium break-words text-zinc-800 dark:text-white">{{ $office }}</flux:text>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <flux:text size="sm">{{ $visit->assignee->name }}</flux:text>
                                            <flux:badge size="sm" :color="$status->color()">{{ $status->label() }}</flux:badge>
                                            <flux:text size="sm">{{ __(':done of :total done', ['done' => $done, 'total' => $total]) }}</flux:text>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1">
                                        @if ($changeable)
                                            <flux:button size="sm" variant="ghost" icon="printer" class="max-md:!h-11" :href="route('schedule.visit-sheet', $visit)"
                                                target="_blank" rel="noopener" :aria-label="__('Print sheet for the visit to :office (opens in a new tab)', ['office' => $office])">{{ __('Print sheet') }}</flux:button>
                                        @endif
                                        @if ($canEdit)
                                            <flux:button size="sm" variant="ghost" icon="pencil-square" class="max-md:!size-11" wire:click="$dispatch('edit-visit', { id: {{ $visit->id }} })" :aria-label="__('Edit the visit to :office', ['office' => $office])" />
                                        @endif
                                        @if ($canRemove)
                                            <flux:button size="sm" variant="ghost" icon="trash" class="max-md:!size-11" :aria-label="__('Remove the visit to :office', ['office' => $office])"
                                                x-on:click="$dispatch('confirm-action', {
                                                    title: {{ \Illuminate\Support\Js::from(__('Remove this visit?')) }},
                                                    message: {{ \Illuminate\Support\Js::from(($done > 0 ? __('The equipment still waiting will be taken off the visit to :office.', ['office' => $office]) : __('The visit to :office will be removed.', ['office' => $office])).' '.__('Devices already serviced stay on record.')) }},
                                                    confirmLabel: {{ \Illuminate\Support\Js::from(__('Remove visit')) }},
                                                    destructive: true,
                                                    run: () => $wire.removeVisit({{ (int) $visit->id }}),
                                                })" />
                                        @endif
                                    </div>
                                </div>

                                @if (filled($visit->note))
                                    <flux:text size="sm" class="break-words whitespace-pre-line">{{ $visit->note }}</flux:text>
                                @endif

                                <details wire:ignore.self @if ($total <= 6) open @endif>
                                    <summary class="flex min-h-11 cursor-pointer items-center rounded-md text-sm font-medium text-zinc-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent md:min-h-8 dark:text-zinc-200">
                                        {{ trans_choice(':count device on this visit|:count devices on this visit', $total, ['count' => number_format($total)]) }}
                                    </summary>
                                    <ul class="max-h-64 divide-y divide-zinc-200 overflow-y-auto dark:divide-white/10">
                                        @foreach ($visit->visitDevices as $row)
                                            @php
                                                $device = $row->device;
                                                $name = $device->description ?: trim($device->brand.' '.$device->model);
                                            @endphp
                                            <li class="flex items-center justify-between gap-3 px-1 py-2" wire:key="visit-device-{{ $row->id }}">
                                                <div class="min-w-0">
                                                    <flux:text size="sm" class="break-words text-zinc-800 dark:text-white">{{ $name }}</flux:text>
                                                    <flux:text size="sm">
                                                        {{ $device->property_number ?: __('No property number') }}@if ($row->maintenance_log_id) · {{ __('Done') }}@endif
                                                    </flux:text>
                                                </div>
                                                @if ($row->maintenance_log_id === null && ($device->trashed() || $device->isReadOnly()))
                                                    <flux:badge size="sm" color="zinc">{{ __('No longer serviceable') }}</flux:badge>
                                                @elseif ($row->maintenance_log_id === null || $row->maintenanceLog)
                                                    @include('livewire.schedule.partials.device-action', ['device' => $device, 'completed' => $row->maintenanceLog, 'name' => $name])
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            </div>
                        @endforeach
                    </section>
                @endif

                @if ($devices->total() > 0)
                    <section class="space-y-3">
                        <flux:heading level="3">{{ __('Due or serviced this day') }}</flux:heading>

                        @foreach ($devices->getCollection()->groupBy(fn ($device) => (string) $device->location) as $office => $group)
                            <div wire:key="day-office-{{ $devices->currentPage() }}-{{ $loop->index }}">
                                <flux:heading size="sm" level="4" class="break-words">{{ $office !== '' ? $office : __('No office recorded') }}</flux:heading>
                                <ul class="divide-y divide-zinc-200 dark:divide-white/10">
                                    @foreach ($group as $device)
                                        @php
                                            $name = $device->description ?: trim($device->brand.' '.$device->model);
                                            $completed = $device->maintenanceLogs->first();
                                        @endphp
                                        <li class="flex items-center justify-between gap-3 py-2" wire:key="day-device-{{ $device->id }}">
                                            <div class="min-w-0">
                                                <flux:link :href="route('devices.show', $device)" wire:navigate class="text-sm font-medium break-words">{{ $name }}</flux:link>
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <flux:text size="sm">{{ $device->property_number ?: __('No property number') }}</flux:text>
                                                    @if ($completed)
                                                        <flux:badge size="sm" color="green">{{ __('Done') }}</flux:badge>
                                                    @elseif ($day < $today)
                                                        <flux:badge size="sm" color="red">{{ __('Overdue') }}</flux:badge>
                                                    @endif
                                                    @if ($device->openLog && ! $completed)
                                                        <flux:badge size="sm" :color="$device->openLog->status->color()">{{ $device->openLog->status->label() }}</flux:badge>
                                                        <flux:text size="sm">{{ $device->openLog->performer?->name }}</flux:text>
                                                    @endif
                                                </div>
                                            </div>
                                            @include('livewire.schedule.partials.device-action', ['device' => $device, 'completed' => $completed, 'name' => $name])
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach

                        @if ($devices->hasPages())
                            <flux:pagination :paginator="$devices" />
                        @endif
                    </section>
                @endif

                @if ($visits->isEmpty() && $devices->total() === 0)
                    <div class="flex flex-col items-center gap-2 py-8 text-center">
                        <flux:icon name="calendar-days" variant="outline" class="size-8 text-zinc-400" />
                        <flux:text size="sm">
                            {{ $counts['expected'] > 0
                                ? __('Only expected later cycles fall on this day. They are estimates and are not listed.')
                                : __('No visits or equipment on this day.') }}
                        </flux:text>
                    </div>
                @endif
            </div>
        @endif
    </flux:modal>

    <livewire:schedule.visit-edit />
</div>
