<div>
    <flux:modal name="checklist-section-edit" class="w-[520px] max-w-[95vw]">
        <form wire:submit="save" class="space-y-6">
            <flux:heading size="lg" level="2">{{ $form->id ? __('Edit section') : __('Add section') }}</flux:heading>

            @if ($willCreateVersion)
                <flux:callout variant="warning" icon="information-circle">
                    <flux:callout.text>{{ __('This checklist has maintenance logs, so saving creates a new version. Past logs keep the version they used.') }}</flux:callout.text>
                </flux:callout>
            @endif

            <flux:input wire:model="form.title" :label="__('Section title')" :placeholder="__('A. EXTERIOR PHYSICAL COMPONENT')" required autofocus />
            <flux:input wire:model="form.subtitle" :label="__('Subtitle (optional)')" :placeholder="__('SOFTWARE UTILITY')" />

            <flux:select wire:model="form.print_column" :label="__('Printed in')">
                @foreach ($columns as $column)
                    <flux:select.option :value="$column->value">{{ __($column->label()) }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="form.item_heading" :label="__('Items column heading (optional)')" :placeholder="__('PARAMETERS')" />

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="form.status_heading" :label="__('Answer column heading')" required />
                <flux:input wire:model="form.remarks_heading" :label="__('Remarks column heading')" required />
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:modal.close>
                    <flux:button type="button">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">{{ $willCreateVersion ? __('Save as new version') : __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
