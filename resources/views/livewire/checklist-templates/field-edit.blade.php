<div>
    <flux:modal name="checklist-field-edit" class="w-[520px] max-w-[95vw]">
        <form wire:submit="save" class="space-y-6">
            <flux:heading size="lg" level="2">{{ $form->id ? __('Edit header field') : __('Add header field') }}</flux:heading>

            @if ($willCreateVersion)
                <flux:callout variant="warning" icon="information-circle">
                    <flux:callout.text>{{ __('This checklist has maintenance logs, so saving creates a new version. Past logs keep the version they used.') }}</flux:callout.text>
                </flux:callout>
            @endif

            <flux:input wire:model="form.label" :label="__('Label')" :description="__('The colon is added when printed.')" required autofocus />

            <flux:select wire:model="form.source" :label="__('Filled from')">
                @foreach ($sources as $source)
                    <flux:select.option :value="$source->value">{{ __($source->label()) }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="form.print_column" :label="__('Printed in')">
                @foreach ($columns as $column)
                    <flux:select.option :value="$column->value">{{ __($column->label()) }}</flux:select.option>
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
