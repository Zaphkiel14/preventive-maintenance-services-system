<flux:card>
    <div class="mb-4">
        <flux:heading level="2">{{ __('By technician') }}</flux:heading>
        <flux:text size="sm">{{ __('Maintenance completed from :from to :to', ['from' => $day($from), 'to' => $day($to)]) }}</flux:text>
    </div>

    <flux:table :paginate="$this->technicianRows" class="stack-table">
        <flux:table.columns>
            <flux:table.column>{{ __('Technician') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Done on time') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Done late') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Follow-ups') }}</flux:table.column>
            <flux:table.column />
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->technicianRows as $row)
                <flux:table.row :key="'technician-'.$row['id']">
                    <flux:table.cell variant="strong" data-label="{{ __('Technician') }}">{{ $row['name'] }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Done on time') }}" align="end">{{ $row['on_time'] }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Done late') }}" align="end">{{ $row['late'] }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Follow-ups') }}" align="end">{{ $row['follow_ups'] }}</flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:link :href="$this->technicianUrl($row['id'])" wire:navigate :aria-label="__('See records of :name', ['name' => $row['name']])">{{ __('See records') }}</flux:link>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="5">
                        <flux:text class="py-4 text-center">{{ __('No maintenance was completed for these dates and filters.') }}</flux:text>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</flux:card>
