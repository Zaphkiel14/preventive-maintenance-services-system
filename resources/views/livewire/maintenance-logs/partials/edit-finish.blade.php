<div role="group" aria-labelledby="actions-heading" class="space-y-4">
    <div class="flex items-center justify-between gap-3">
        <flux:heading id="actions-heading" level="3">{{ __('Actions taken') }}</flux:heading>
        <flux:button type="button" size="sm" icon="plus" class="max-lg:!h-11" data-edits wire:click="addAction">{{ __('Add action') }}</flux:button>
    </div>

    @forelse ($form->actions as $i => $action)
        <div wire:key="action-{{ $i }}" @if ($errors->has('form.actions.'.$i.'.*')) data-invalid @endif class="space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
            <div class="flex items-end gap-2">
                <div class="min-w-0 flex-1">
                    <flux:select wire:model.live="form.actions.{{ $i }}.action_type" :label="__('Action')">
                        @foreach ($actionTypes as $type)
                            <flux:select.option :value="$type->value">{{ $type->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <flux:button type="button" variant="ghost" icon="trash" class="max-lg:!size-11" data-edits wire:click="removeAction({{ $i }})" :aria-label="__('Remove action :number', ['number' => $i + 1])" />
            </div>

            <flux:input wire:model="form.actions.{{ $i }}.description" :label="__('Description')" :badge="($action['action_type'] ?? '') === 'other' ? __('Required') : __('Optional')" />
            <flux:input wire:model="form.actions.{{ $i }}.parts_used" :label="__('Parts used')" :badge="__('Optional')" />
        </div>
    @empty
        <flux:text>{{ __('No actions recorded. Add one if anything was cleaned, replaced or repaired.') }}</flux:text>
    @endforelse
</div>

<div role="group" aria-labelledby="result-heading" class="border-t border-zinc-200 pt-6 dark:border-zinc-700 space-y-4">
    <flux:heading id="result-heading" level="3">{{ __('Result') }}</flux:heading>

    <div @if ($errors->has('form.condition_after')) data-invalid @endif>
        <flux:select wire:model="form.condition_after" :label="__('Condition after maintenance')" :placeholder="__('Choose a condition')">
            @foreach ($conditions as $condition)
                <flux:select.option :value="$condition->value">{{ $condition->label() }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <div x-show="$wire.form.condition_after === @js(\App\Enums\DeviceCondition::NeedsRepair->value)" x-cloak>
        <flux:callout variant="warning" icon="exclamation-circle" :heading="__('Needs repair cannot be completed')">
            <flux:callout.text>
                {{ __('Save it as pending until the repair is done.') }}
                <flux:link as="button" type="button" x-on:click="document.getElementById('pending-reason').focus()">{{ __('Go to Save as pending') }}</flux:link>
            </flux:callout.text>
        </flux:callout>
    </div>

    <flux:textarea wire:model="form.remarks" rows="3" :label="__('Remarks')" :badge="__('Optional')" />
</div>

@if ($hasDocument)
    <div role="group" aria-labelledby="signoff-heading" class="border-t border-zinc-200 pt-6 dark:border-zinc-700 space-y-4">
        <flux:heading id="signoff-heading" level="3">{{ __('Sign-off') }}</flux:heading>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-4">
                <div>
                    <flux:text size="sm">{{ __('Conducted by') }}</flux:text>
                    <p class="font-medium text-zinc-800 dark:text-white">{{ auth()->user()->name }}</p>
                </div>
                <flux:input wire:model="form.conducted_by_position" :label="__('Your position')" maxlength="255" />
            </div>
            <div class="space-y-4">
                <flux:input wire:model="form.verified_by_name" :label="__('Verified by (name)')" :badge="__('Optional')" maxlength="255" />
                <flux:input wire:model="form.verified_by_position" :label="__('Verified by (position)')" :badge="__('Optional')" maxlength="255" />
            </div>
        </div>
    </div>
@endif

<div role="group" aria-labelledby="pending-heading" class="border-t border-zinc-200 pt-6 dark:border-zinc-700 space-y-4"
    x-data="{
        add(sentence) {
            const current = ($wire.form.pending_reason ?? '').trimEnd()

            if (! current.includes(sentence)) {
                $wire.form.pending_reason = current === '' ? sentence : current + ' ' + sentence
            }
        },
    }">
    <div>
        <flux:heading id="pending-heading" level="3">{{ __("Can't finish now?") }}</flux:heading>
        <flux:text class="mt-1">{{ __('Say why, then save it as pending. It stays open so it can be finished later.') }}</flux:text>
    </div>

    <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Common reasons') }}">
        @foreach ($pendingReasons as $reason)
            <flux:button type="button" size="sm" data-edits wire:key="reason-{{ $reason->value }}"
                class="!h-auto min-h-8 py-1.5 text-left !whitespace-normal max-lg:min-h-11"
                x-on:click="add({{ \Illuminate\Support\Js::from($reason->label()) }})">{{ $reason->label() }}</flux:button>
        @endforeach
    </div>

    <div @if ($errors->has('form.pending_reason')) data-invalid @endif>
        <flux:textarea id="pending-reason" wire:model="form.pending_reason" rows="3" maxlength="1000" :label="__('Reason')" />
    </div>

    <flux:button type="button" icon="pause" class="w-full max-lg:!h-11 sm:w-auto" x-on:click="guarded(() => $wire.markPending(), true).then(() => showFirstError())" wire:loading.attr="disabled" wire:target="markPending">{{ __('Save as pending') }}</flux:button>
</div>

@if ($log->status === \App\Enums\MaintenanceLogStatus::Draft)
    <flux:button type="button" variant="ghost" icon="trash" class="max-lg:!h-11"
        x-on:click="$dispatch('confirm-action', {
            title: {{ \Illuminate\Support\Js::from(__('Discard this maintenance?')) }},
            message: {{ \Illuminate\Support\Js::from(__('Everything entered for this maintenance will be deleted.')) }},
            confirmLabel: {{ \Illuminate\Support\Js::from(__('Discard maintenance')) }},
            destructive: true,
            run: () => guarded(() => $wire.discard(), true),
        })">{{ __('Discard') }}</flux:button>
@endif
