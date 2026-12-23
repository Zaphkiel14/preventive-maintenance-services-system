<div>
    <flux:modal name="user-edit" class="w-[520px] max-w-[95vw]">
        <form wire:submit="save" x-data="unsavedGuard('user-edit')" class="space-y-6">
            @php $editing = $form->userId !== null; @endphp

            <div class="pe-8">
                <flux:heading size="lg" level="2">{{ $editing ? __('Edit user') : __('Add user') }}</flux:heading>
                <flux:text class="mt-1">{{ $editing ? __('Change this person’s details and access.') : __('Give the temporary password to the person yourself; no email is sent.') }}</flux:text>
            </div>

            <flux:input wire:model="form.name" :label="__('Name')" autocomplete="off" required autofocus />

            <flux:input wire:model="form.email" type="email" :label="__('Email')" autocomplete="off" required />

            <flux:input wire:model="form.position" :label="__('Position')" :description="__('Printed under their name on checklist documents.')" maxlength="255" autocomplete="off" />

            <flux:switch wire:model="form.is_admin" :label="__('Administrator')" :description="__('Can manage maintenance setup and user accounts.')" />

            <flux:input wire:model="form.password" type="password" viewable autocomplete="new-password" :required="! $editing"
                :label="$editing ? __('New temporary password') : __('Temporary password')"
                :description="$editing ? __('Leave blank to keep the current password.') : null" />

            <flux:input wire:model="form.password_confirmation" type="password" viewable autocomplete="new-password" :required="! $editing"
                :label="__('Confirm password')" />

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:modal.close>
                    <flux:button type="button">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
