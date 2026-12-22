{{-- The phone stand-in for sortable column headers, which the stacked cards hide (app.css, table.stack-table).
     `default-order` adds the "Default order" choice, for pages whose sortBy starts as ''. --}}
@props([
    'options',
    'sortBy',
    'direction',
    'action' => 'sort',
    'property' => 'sortBy',
    'defaultOrder' => false,
])

@php
    $unsorted = $sortBy === '';
    $directionLabel = match (true) {
        $unsorted => __('Default order. Choose a column to change the direction'),
        $direction === 'desc' => __('Descending order. Switch to ascending'),
        default => __('Ascending order. Switch to descending'),
    };
@endphp

<div {{ $attributes->class('mb-3 flex items-center gap-2 md:hidden') }}>
    <flux:text size="sm" class="shrink-0" aria-hidden="true">{{ __('Sort by') }}</flux:text>

    <div class="min-w-0 flex-1">
        {{-- x-effect keeps the choice in step after a header sort or Clear filters --}}
        <flux:select :aria-label="__('Sort by')" x-effect="$el.value = $wire.{{ $property }}"
            x-on:change="$wire.{{ $action }}($event.target.value)">
            @if ($defaultOrder || $unsorted)
                <flux:select.option value="" :selected="$unsorted">{{ __('Default order') }}</flux:select.option>
            @endif
            @foreach ($options as $key => $label)
                <flux:select.option value="{{ $key }}" :selected="$sortBy === $key">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <flux:button square class="shrink-0" :icon="$direction === 'desc' ? 'bars-arrow-down' : 'bars-arrow-up'"
        :disabled="$unsorted" :tooltip="$directionLabel" :aria-label="$directionLabel"
        wire:click="{{ $action }}('{{ $sortBy }}')" />
</div>
