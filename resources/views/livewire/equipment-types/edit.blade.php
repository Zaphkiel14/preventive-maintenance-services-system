<div>
    <flux:modal name="equipment-type-edit" class="w-[520px] max-w-[95vw]">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg" level="2">{{ $form->id ? __('Edit equipment type') : __('Add equipment type') }}</flux:heading>
                <flux:text class="mt-1">{{ __('The code is used to match equipment and stays the same once devices use it.') }}</flux:text>
            </div>

            <flux:input wire:model="form.name" :label="__('Name')" required autofocus />

            <flux:input wire:model="form.code" :label="__('Code')" description:trailing="{{ __('Lower case with underscores, for example air_conditioner.') }}" required />

            <flux:select wire:model="form.default_frequency" :label="__('Default frequency')" description:trailing="{{ __('Used only while this type has no active checklist with items. Otherwise the checklist frequency applies.') }}">
                @foreach ($frequencies as $frequency)
                    <flux:select.option :value="$frequency->value">{{ $frequency->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:switch wire:model="form.is_active" :label="__('Active')" :description="__('Inactive types cannot be picked for new devices or checklists.')" />

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:modal.close>
                    <flux:button type="button">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
