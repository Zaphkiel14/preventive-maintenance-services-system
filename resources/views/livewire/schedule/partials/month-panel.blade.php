{{--
The month in view, summed up beside the calendar. Takes $shownMonth, $chipClasses, $location and $mine from the page.
The counts double as the calendar's legend.
From xl the card is as tall as the calendar card (which sets the row height) and scrolls inside itself.
--}}
@php
    $summary = $this->monthSummary;
    $monthVisits = $this->monthVisits;
    $visitsTotal = $this->monthVisitsTotal;
    $offices = $this->monthOffices;
    $isEmpty = array_sum($summary) === 0 && $visitsTotal === 0 && $offices === [];

    $legend = [
        'overdue' => __('Overdue'),
        'due' => __('Due'),
        'planned' => __('Planned'),
        'done' => __('Done'),
        'expected' => __('Expected'),
    ];
@endphp

<div class="min-w-0 xl:relative xl:self-stretch">
    <flux:card class="min-w-0 xl:absolute xl:inset-0 xl:flex xl:flex-col">
        <flux:heading level="2" class="mb-3 shrink-0">{{ __(':month at a glance', ['month' => $shownMonth->format('F Y')]) }}</flux:heading>

        @if ($isEmpty)
            <div class="flex flex-col items-center gap-2 py-6 text-center">
                <flux:icon name="calendar-days" variant="outline" class="size-8 text-zinc-400" />
                <flux:text size="sm">{{ __('Nothing scheduled this month.') }}</flux:text>
            </div>
        @else
            {{-- The negative margin and padding keep focus rings from being clipped by the scroll area. --}}
            <div tabindex="0" role="region" aria-label="{{ __('Month details') }}"
                class="-mx-1 rounded-md px-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent xl:min-h-0 xl:flex-1 xl:overflow-y-auto">
                <div class="grid grid-cols-1 items-start gap-4 md:grid-cols-2 md:grid-rows-[auto_1fr] md:gap-x-6 xl:grid-cols-1 xl:grid-rows-none">
                    <dl class="min-w-0 space-y-1.5">
                        @foreach ($legend as $key => $label)
                            <div class="flex items-start justify-between gap-3" wire:key="summary-{{ $key }}">
                                <dt class="min-w-0">
                                    <span class="inline-block rounded px-1.5 text-xs leading-5 {{ $chipClasses[$key] }}">{{ $label }}</span>
                                    @if ($key === 'expected')
                                        <flux:text size="sm" class="block">{{ __('Later cycles worked out from the schedule') }}</flux:text>
                                    @endif
                                </dt>
                                <dd class="text-sm font-semibold tabular-nums text-zinc-800 dark:text-white">{{ number_format($summary[$key]) }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <section class="min-w-0 border-t border-zinc-200 pt-4 md:row-span-2 md:border-t-0 md:pt-0 xl:row-span-1 xl:border-t xl:pt-4 dark:border-white/10">
                        <flux:heading level="3">{{ __('Visits to do') }}</flux:heading>
                        <flux:text size="sm" class="mb-1">{{ $mine ? __('Your planned and missed visits') : __('Planned and missed visits') }}</flux:text>

                        @if ($monthVisits->isEmpty())
                            <flux:text size="sm">{{ __('No visits to do this month.') }}</flux:text>
                        @else
                            <ul class="divide-y divide-zinc-200 dark:divide-white/10">
                                @foreach ($monthVisits as $visit)
                                    @php
                                        $status = $visit->status();
                                        $office = $visit->location ?? __('No office recorded');
                                        $progress = __(':done of :total done', ['done' => $visit->doneCount(), 'total' => $visit->deviceCount()]);
                                    @endphp
                                    <li wire:key="month-visit-{{ $visit->id }}">
                                        <button type="button" wire:click="openDay('{{ $visit->visit_on->toDateString() }}')"
                                            aria-label="{{ implode(', ', [$visit->visit_on->format('l, F j'), $office, $visit->assignee->name, $status->label(), $progress]) }}"
                                            class="flex min-h-11 w-full min-w-0 cursor-pointer flex-col items-start gap-0.5 rounded-md px-1 py-2 text-start hover:bg-zinc-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent dark:hover:bg-white/5">
                                            <span class="flex w-full flex-wrap items-center justify-between gap-1">
                                                <span class="text-sm font-semibold text-zinc-800 dark:text-white">{{ $visit->visit_on->format('D, M j') }}</span>
                                                <flux:badge size="sm" :color="$status->color()">{{ $status->label() }}</flux:badge>
                                            </span>
                                            <span class="max-w-full text-sm break-words text-zinc-800 dark:text-zinc-200">{{ $office }}</span>
                                            <span class="max-w-full text-xs break-words text-zinc-500 dark:text-zinc-400">{{ $visit->assignee->name }} · {{ $progress }}</span>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>

                            @if ($visitsTotal > $monthVisits->count())
                                <flux:text size="sm" class="mt-2">{{ __('+ :count more. Open a day in the calendar to see them.', ['count' => number_format($visitsTotal - $monthVisits->count())]) }}</flux:text>
                            @endif
                        @endif
                    </section>

                    {{-- With one office chosen the list would only repeat the figures above. --}}
                    @if ($location === '')
                        <section class="min-w-0 border-t border-zinc-200 pt-4 dark:border-white/10">
                            <flux:heading level="3">{{ __('By office') }}</flux:heading>
                            <flux:text size="sm" class="mb-1">{{ __('Overdue and due this month. Choose an office to filter.') }}</flux:text>

                            @if ($offices === [])
                                <flux:text size="sm">{{ __('Nothing overdue or due this month.') }}</flux:text>
                            @else
                                <ul class="divide-y divide-zinc-200 dark:divide-white/10">
                                    @foreach ($offices as $row)
                                        @php
                                            $counts = array_filter([
                                                'overdue' => $row['overdue'] > 0 ? __(':count overdue', ['count' => number_format($row['overdue'])]) : null,
                                                'due' => $row['due'] > 0 ? __(':count due', ['count' => number_format($row['due'])]) : null,
                                            ]);
                                            $officeName = $row['value'] === '' ? __('No office recorded') : $row['office'];
                                        @endphp
                                        <li wire:key="month-office-{{ $loop->index }}">
                                            @if ($row['value'] !== '')
                                                <button type="button" x-on:click="$wire.set('location', {{ \Illuminate\Support\Js::from($row['value']) }})"
                                                    aria-label="{{ __('Show only :office', ['office' => $officeName]) }}, {{ implode(', ', $counts) }}"
                                                    class="flex min-h-11 w-full cursor-pointer flex-wrap items-center justify-between gap-2 rounded-md px-1 py-2 text-start hover:bg-zinc-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent dark:hover:bg-white/5">
                                            @else
                                                <div class="flex min-h-11 flex-wrap items-center justify-between gap-2 px-1 py-2">
                                            @endif
                                                    <span class="min-w-0 text-sm break-words text-zinc-800 dark:text-white">{{ $officeName }}</span>
                                                    <span class="flex flex-wrap gap-1">
                                                        @foreach ($counts as $key => $text)
                                                            <span class="rounded px-1.5 text-xs leading-5 tabular-nums {{ $chipClasses[$key] }}">{{ $text }}</span>
                                                        @endforeach
                                                    </span>
                                            @if ($row['value'] !== '')
                                                </button>
                                            @else
                                                </div>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </section>
                    @endif
                </div>
            </div>
        @endif
    </flux:card>
</div>
