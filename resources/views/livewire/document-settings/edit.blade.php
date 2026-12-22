<div>
    <flux:modal name="document-template-edit" class="w-[560px] max-w-[95vw]">
        <form wire:submit="save" x-data="unsavedGuard('document-template-edit')" class="space-y-6">
            <flux:heading size="lg" level="2">{{ $form->id ? __('Edit document template') : __('Add document template') }}</flux:heading>

            @if ($form->id && $this->checklistCount > 0)
                <flux:callout variant="warning" icon="exclamation-triangle">
                    <flux:callout.text>{{ trans_choice('{1} :count checklist version uses this template. Saving changes how it and its past logs print.|[2,*] :count checklist versions use this template. Saving changes how they and their past logs print.', $this->checklistCount) }}</flux:callout.text>
                </flux:callout>
            @endif

            <flux:input wire:model="form.name" :label="__('Template name')" :description="__('Shown in the app only, not printed.')" maxlength="100" required />

            <flux:select wire:model="form.body" :label="__('Layout')">
                @foreach ($bodies as $body)
                    <flux:select.option :value="$body->value">{{ __($body->label()) }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="form.entity_name" :label="__('Entity name')" maxlength="150" required />
            <flux:input wire:model="form.entity_address" :label="__('Address')" maxlength="150" />
            <flux:input wire:model="form.service_line" :label="__('Service line')" maxlength="150" />

            <div class="flex flex-wrap items-center gap-4">
                @if ($this->logoPreview)
                    {{-- White behind it in dark mode too: the logo is drawn for paper. --}}
                    <img src="{{ $this->logoPreview }}" alt="{{ __('Logo preview') }}" class="size-28 rounded-lg border border-zinc-200 bg-white object-contain p-2 dark:border-zinc-700">
                @else
                    <flux:text>{{ __('No logo.') }}</flux:text>
                @endif

                <div class="min-w-0 basis-full space-y-3 sm:basis-0 sm:grow">
                    <flux:input type="file" wire:model="form.logo" wire:key="logo-{{ $form->id ?? 'new' }}" accept="image/png,image/jpeg" :label="__('Replace logo')" :description="__('PNG or JPG, up to 2 MB and 2000 × 2000 pixels. Saved when you select “Save”.')" />
                    <flux:text size="sm" wire:loading wire:target="form.logo" role="status">{{ __('Uploading…') }}</flux:text>

                    {{-- Nothing is deleted until Save, so Cancel undoes it and no confirmation is needed. --}}
                    @if ($this->hasCustomLogo)
                        <flux:button type="button" size="sm" icon="arrow-uturn-left" data-edits wire:click="useDefaultLogo">{{ __('Use default logo') }}</flux:button>
                    @endif
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:button type="button" x-on:click="tryClose()">{{ __('Cancel') }}</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save,form.logo">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
