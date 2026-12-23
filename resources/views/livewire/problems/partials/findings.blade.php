{{-- The failed or worn out items of a device's latest completed maintenance. Three show; the rest open on request.
     Expects $items. --}}
@if ($items->isNotEmpty())
    <ul class="space-y-1.5">
        @foreach ($items->take(3) as $item)
            @include('livewire.problems.partials.finding', ['item' => $item])
        @endforeach
    </ul>

    @if ($items->count() > 3)
        <details class="mt-1.5">
            <summary class="cursor-pointer py-1 text-sm text-zinc-600 underline max-md:py-3 dark:text-zinc-300">{{ __('Show :count more', ['count' => $items->count() - 3]) }}</summary>
            <ul class="mt-1.5 space-y-1.5">
                @foreach ($items->skip(3) as $item)
                    @include('livewire.problems.partials.finding', ['item' => $item])
                @endforeach
            </ul>
        </details>
    @endif
@endif
