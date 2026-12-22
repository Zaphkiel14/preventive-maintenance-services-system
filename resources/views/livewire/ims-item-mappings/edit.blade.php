<div>
    <flux:modal name="ims-item-mapping-edit" class="w-[520px] max-w-[95vw]">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg" level="2">{{ __('Classify item') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Choose the equipment type for this inventory item.') }}</flux:text>
            </div>

            <flux:input :value="$form->ims_item_code" :label="__('Item code')" readonly />
            <flux:input :value="$form->ims_item_name" :label="__('Item name')" readonly />

            <flux:select wire:model="form.equipment_type_id" :label="__('Equipment type')">
                {{-- An unset value is null, which Alpine matches as "null"; the placeholder prop's "" never matches --}}
                <flux:select.option value="null" disabled selected class="placeholder">{{ __('Choose an equipment type') }}</flux:select.option>
                @foreach ($types as $type)
                    <flux:select.option :value="data_get($type, 'id')">{{ data_get($type, 'name') }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:modal.close>
                    <flux:button type="button">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
