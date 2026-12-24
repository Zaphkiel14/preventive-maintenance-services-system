@php $units = $this->units; @endphp

<flux:card id="office-equipment" class="scroll-mt-4">
    <div class="mb-4">
        <flux:heading level="2">{{ __('Equipment in this office') }}</flux:heading>
        <flux:text size="sm" class="break-words">{{ $location }}</flux:text>
    </div>

    <flux:table :paginate="$units" class="stack-table">
        <flux:table.columns>
            <flux:table.column>{{ __('Equipment type') }}</flux:table.column>
            <flux:table.column>{{ __('Property number') }}</flux:table.column>
            <flux:table.column>{{ __('Custodian') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column>{{ __('Last serviced') }}</flux:table.column>
            <flux:table.column>{{ __('Next due') }}</flux:table.column>
            <flux:table.column />
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($units as $device)
                @php
                    $status = $this->coverageStatus($device);
                    $name = $device->description ?: $device->brandAndModel();
                @endphp
                <flux:table.row :key="'unit-'.$device->id">
                    <flux:table.cell variant="strong" class="whitespace-normal">
                        {{ $device->resolvedEquipmentType()?->name ?? __('No equipment type') }}
                        <flux:text size="sm" class="block font-normal">{{ $name }}</flux:text>
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Property number') }}">{{ $device->property_number ?: '—' }}</flux:table.cell>
                    <flux:table.cell class="whitespace-normal" data-label="{{ __('Custodian') }}">{{ $device->custodian_name ?: '—' }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Status') }}">
                        <flux:badge size="sm" :color="$status->color()">{{ $status->label() }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Last serviced') }}">{{ $device->latestScheduledLog?->performed_at?->format('M j, Y') ?? '—' }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Next due') }}">{{ $device->next_maintenance_due_on?->format('M j, Y') ?? '—' }}</flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:link :href="route('devices.show', $device)" wire:navigate :aria-label="__('Open :name', ['name' => $name.' '.$device->property_number])">{{ __('Open') }}</flux:link>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="7">
                        <flux:text class="py-4 text-center">{{ __('This office has no equipment ready for maintenance.') }}</flux:text>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</flux:card>
