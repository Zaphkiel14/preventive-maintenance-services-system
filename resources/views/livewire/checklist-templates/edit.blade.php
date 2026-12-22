<div>
    <flux:modal name="checklist-template-edit" class="w-[520px] max-w-[95vw]">
        <form wire:submit="save" class="space-y-6">
            <flux:heading size="lg" level="2">{{ $form->id ? __('Edit checklist') : __('Add checklist') }}</flux:heading>

            @if ($willCreateVersion)
                <flux:callout variant="warning" icon="information-circle">
                    <flux:callout.text>{{ __('This checklist has maintenance logs, so saving creates a new version. Past logs keep the version they used.') }}</flux:callout.text>
                </flux:callout>
            @endif

            <flux:select wire:model="form.equipment_type_id" :label="__('Equipment type')" :disabled="(bool) $form->id">
                {{-- An unset value is null, which Alpine matches as "null"; the placeholder prop's "" never matches --}}
                <flux:select.option value="null" disabled selected class="placeholder">{{ __('Choose an equipment type') }}</flux:select.option>
                @foreach ($types as $type)
                    <flux:select.option :value="$type->id">{{ $type->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="form.name" :label="__('Name')" required />

            <flux:select wire:model="form.frequency" :label="__('Frequency')">
                @foreach ($frequencies as $frequency)
                    <flux:select.option :value="$frequency->value">{{ $frequency->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:modal.close>
                    <flux:button type="button">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">{{ $willCreateVersion ? __('Save as new version') : __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
