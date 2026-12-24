<div class="flex flex-col gap-6">
    @php
        use App\Enums\CoverageStatus;
        use Carbon\CarbonImmutable;

        $pct = fn (?float $value): string => $value === null ? '—' : number_format($value, $value === floor($value) ? 0 : 1).'%';
        $day = fn (string $date): string => CarbonImmutable::parse($date)->translatedFormat('M j, Y');

        // One colour per coverage status, in the colour its badge has (CoverageStatus::color()).
        $statuses = [
            'serviced' => ['label' => CoverageStatus::Serviced->label(), 'fill' => 'bg-emerald-500 dark:bg-emerald-400', 'text' => 'text-emerald-500 dark:text-emerald-400'],
            'other_time' => ['label' => CoverageStatus::ServicedOtherTime->label(), 'fill' => 'bg-zinc-400 dark:bg-zinc-500', 'text' => 'text-zinc-400 dark:text-zinc-500'],
            'never_serviced' => ['label' => CoverageStatus::NeverServiced->label(), 'fill' => 'bg-blue-300 dark:bg-blue-500/50', 'text' => 'text-blue-300 dark:text-blue-500/50'],
        ];
    @endphp

    @include('livewire.reports.partials.header')

    <div class="flex flex-col gap-6" wire:loading.delay.class="opacity-60"
        wire:target="tab,from,to,location,equipmentTypeId,upcomingDays,upcomingUntil,officeSearch,applyPreset,clearFilters,sort,gotoPage,nextPage,previousPage,setPage">
        {{-- Only the chosen tab is rendered. --}}
        <div class="flex min-w-0 flex-col gap-6" wire:key="tab-{{ $tab }}">
            @switch($tab)
                @case('offices')
                    @include('livewire.reports.partials.offices')

                    @if ($location !== '')
                        @include('livewire.reports.partials.units')
                    @endif
                    @break

                @case('types')
                    @include('livewire.reports.partials.types')
                    @break

                @case('upcoming')
                    @include('livewire.reports.partials.upcoming')
                    @include('livewire.reports.partials.attention')
                    @break

                @case('technicians')
                    @include('livewire.reports.partials.technicians')
                    @break

                @default
                    @include('livewire.reports.partials.summary')

                    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                        @include('livewire.reports.partials.progress')
                        @include('livewire.reports.partials.status')
                    </div>

                    @include('livewire.reports.partials.months')
            @endswitch
        </div>
    </div>
</div>
