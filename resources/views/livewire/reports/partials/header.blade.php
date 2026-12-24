<flux:card>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Reports') }}</flux:heading>
            <flux:text class="mt-1">{{ __('How much equipment is serviced and what is coming up. Office and type are each unit’s current ones.') }}</flux:text>
        </div>

        <x-export-menu />
    </div>

    @php $activePreset = $this->activePreset(); @endphp

    <div class="mt-4 flex flex-col gap-3">
        {{-- One toolbar: the presets are shortcuts for the two dates beside them. --}}
        <div class="grid w-full grid-cols-2 gap-1 rounded-lg border border-zinc-200 p-1 sm:flex sm:w-fit dark:border-white/10" role="group" aria-label="{{ __('Date range presets') }}">
            @foreach ($this->presets() as $key => $label)
                <flux:button size="sm" class="max-md:!h-11" :variant="$activePreset === $key ? 'filled' : 'ghost'"
                    wire:key="preset-{{ $key }}" wire:click="applyPreset('{{ $key }}')" aria-pressed="{{ $activePreset === $key ? 'true' : 'false' }}">
                    {{ $label }}
                </flux:button>
            @endforeach
        </div>

        <div class="flex flex-col gap-2 md:flex-row md:flex-wrap md:items-center">
            @foreach (['from' => __('From'), 'to' => __('To')] as $field => $label)
                <div class="flex items-center gap-2" wire:key="date-{{ $field }}">
                    <flux:text size="sm" class="w-10 shrink-0 md:w-auto" aria-hidden="true">{{ $label }}</flux:text>
                    <div class="min-w-0 flex-1 md:w-40">
                        <x-date-picker size="sm" wire:model.live="{{ $field }}" :aria-label="$label" />
                    </div>
                </div>
            @endforeach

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

            @if ($activePreset !== 'this_quarter' || $location !== '' || $equipmentTypeId !== '' || $upcomingDays !== '30' || $officeSearch !== '' || $sortBy !== '')
                <flux:button size="sm" variant="ghost" icon="x-mark" class="max-md:!size-11" wire:click="clearFilters" :tooltip="__('Clear filters')" :aria-label="__('Clear filters')" />
            @endif
        </div>
    </div>
    <div class="mt-4 flex flex-wrap gap-2 border-t border-zinc-200 pt-4 dark:border-white/10" role="group" aria-label="{{ __('Report view') }}">
        @foreach ($this->tabs() as $key => $label)
            <flux:button size="sm" class="max-sm:!h-11" wire:key="tab-button-{{ $key }}"
                :variant="$tab === $key ? 'primary' : 'outline'"
                :aria-pressed="$tab === $key ? 'true' : 'false'"
                wire:click="$set('tab', '{{ $key }}')">
                {{ $label }}
            </flux:button>
        @endforeach
    </div>
</flux:card>
