@php $attention = $this->attention; @endphp

<flux:card>
    <div class="mb-4">
        <flux:heading level="2">{{ __('Needs attention') }}</flux:heading>
        <flux:text size="sm">{{ __('The longest overdue equipment. As of today, whatever dates are chosen.') }}</flux:text>
    </div>

    @if ($attention->isEmpty())
        <div class="flex flex-col items-center gap-2 py-8 text-center">
            <flux:icon name="check-circle" variant="outline" class="size-8 text-zinc-400" />
            <flux:text size="sm">{{ __('Nothing is overdue.') }}</flux:text>
        </div>
    @else
        <flux:table class="stack-table">
            <flux:table.columns>
                <flux:table.column>{{ __('Equipment') }}</flux:table.column>
                <flux:table.column>{{ __('Office') }}</flux:table.column>
                <flux:table.column>{{ __('Overdue by') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($attention as $device)
                    @php
                        $name = $device->description ?: $device->brandAndModel();
                        $late = (int) $device->next_maintenance_due_on->diffInDays(today());
                    @endphp
                    <flux:table.row :key="'attention-'.$device->id">
                        <flux:table.cell variant="strong" class="whitespace-normal">
                            {{ $name }}
                            <flux:text size="sm" class="block font-normal">{{ $device->property_number ?: __('No property number') }}</flux:text>
                        </flux:table.cell>
                        <flux:table.cell class="max-w-xs whitespace-normal break-words" data-label="{{ __('Office') }}">{{ $device->location ?: '—' }}</flux:table.cell>
                        <flux:table.cell data-label="{{ __('Overdue by') }}">
                            <flux:badge size="sm" color="red">{{ trans_choice(':count day|:count days', $late, ['count' => number_format($late)]) }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:link :href="route('devices.show', $device)" wire:navigate :aria-label="__('Open :name', ['name' => $name.' '.$device->property_number])">{{ __('Open') }}</flux:link>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif
</flux:card>
