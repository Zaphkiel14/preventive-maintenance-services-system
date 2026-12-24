@php
    $typeRows = $this->typeRows;
@endphp

<flux:card>
    <div class="mb-4">
        <flux:heading level="2">{{ __('By equipment type') }}</flux:heading>
        <flux:text size="sm">{{ __('Equipment of each type by service status. Each unit’s current type; overdue is as of today.') }}</flux:text>
    </div>

    @if ($typeRows === [])
        <flux:text class="py-4 text-center">{{ __('No equipment matches these filters.') }}</flux:text>
    @else
        <div class="mb-3">@include('livewire.reports.partials.status-key')</div>

        <flux:table class="stack-table">
            <flux:table.columns>
                <flux:table.column>{{ __('Equipment type') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Total') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Serviced') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Not yet') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Overdue') }}</flux:table.column>
                <flux:table.column align="end">{{ __('% serviced') }}</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($typeRows as $row)
                    <flux:table.row :key="'type-'.($row['id'] ?? 'none')">
                        <flux:table.cell variant="strong" class="whitespace-normal" data-label="{{ __('Equipment type') }}">{{ $row['type'] }}</flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('Total') }}">{{ number_format($row['total']) }}</flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('Serviced') }}">{{ number_format($row['serviced']) }}</flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('Not yet') }}">{{ number_format($row['total'] - $row['serviced']) }}</flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('Overdue') }}">
                            @if ($row['overdue'] > 0 && $row['id'] !== null && ($url = $this->unitsUrl('overdue', null, $row['id'])))
                                <flux:link :href="$url" wire:navigate :aria-label="__(':count overdue :type, see the list', ['count' => number_format($row['overdue']), 'type' => $row['type']])">{{ number_format($row['overdue']) }}</flux:link>
                            @else
                                {{ number_format($row['overdue']) }}
                            @endif
                        </flux:table.cell>
                        <flux:table.cell align="end" data-label="{{ __('% serviced') }}">
                            <div class="ms-auto w-full max-w-32 space-y-1">
                                <span class="tabular-nums">{{ $pct($row['percent']) }}</span>
                                @include('livewire.reports.partials.status-bar', ['row' => $row])
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif
</flux:card>
