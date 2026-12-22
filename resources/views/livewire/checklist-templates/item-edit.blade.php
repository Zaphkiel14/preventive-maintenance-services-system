<div>
    <flux:modal name="checklist-item-edit" class="w-[520px] max-w-[95vw]">
        <form wire:submit="save" class="space-y-6">
            <flux:heading size="lg" level="2">{{ $form->id ? __('Edit checklist item') : __('Add checklist item') }}</flux:heading>

            @if ($willCreateVersion)
                <flux:callout variant="warning" icon="information-circle">
                    <flux:callout.text>{{ __('This checklist has maintenance logs, so saving creates a new version. Past logs keep the version they used.') }}</flux:callout.text>
                </flux:callout>
            @endif

            <flux:input wire:model="form.label" :label="__('What to check')" required autofocus />

            <flux:select wire:model="form.section_id" :label="__('Section')">
                <flux:select.option value="">{{ __('No section') }}</flux:select.option>
                @foreach ($sections as $section)
                    <flux:select.option :value="$section->id">{{ $section->title }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:checkbox wire:model="form.is_sub_item" :label="__('Sub-item')" :description="__('Printed indented under the item above it, marked with >>.')" />

            <flux:select wire:model="form.response_type" :label="__('Answer type')">
                @foreach ($responseTypes as $responseType)
                    <flux:select.option :value="$responseType->value">{{ $responseType->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:textarea wire:model="form.guidance" :label="__('Guidance for the technician')" rows="3" />

            <flux:switch wire:model="form.is_required" :label="__('Required')" :description="__('The technician must answer this item to finish the log.')" />

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:modal.close>
                    <flux:button type="button">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">{{ $willCreateVersion ? __('Save as new version') : __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
