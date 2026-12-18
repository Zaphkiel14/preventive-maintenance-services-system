<div class="mx-auto max-w-2xl space-y-6 pb-24"
    x-data="pageGuard">
    <div>
        <flux:link :href="route('devices.show', $this->log->device)" wire:navigate class="text-sm">&larr; {{ __('Back to device') }}</flux:link>
        <flux:heading size="xl" level="1" class="mt-1">{{ $this->log->checklistTemplate->name }}</flux:heading>
        <flux:text class="mt-1">
            {{ $this->log->device->description ?: ($this->log->device->brand.' '.$this->log->device->model) }}
            · {{ $this->log->device->property_number ?: __('No property number') }}
            · {{ __('Draft') }}
        </flux:text>
    </div>

    @error('form.blocked')
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
    @enderror

    <form x-on:submit.prevent="guarded(() => $wire.complete(), true)" class="space-y-8">
        <section class="space-y-4" aria-labelledby="checklist-heading">
            <flux:heading id="checklist-heading" level="2" size="lg">{{ __('Checklist') }}</flux:heading>

            @foreach ($this->log->items as $item)
                @php
                    $templateItem = $item->checklistTemplateItem;
                    $required = (bool) $templateItem?->is_required;
                    $label = $item->label.($required ? ' *' : '');
                    $choices = in_array($item->response_type, [\App\Enums\ChecklistResponseType::PassFail, \App\Enums\ChecklistResponseType::YesNo], true)
                        ? \App\Enums\ChecklistAnswer::forType($item->response_type)
                        : null;
                @endphp

                <flux:card wire:key="item-{{ $item->id }}" class="space-y-3">
                    @if ($choices)
                        {{-- Native radios (so the group is announced as one), drawn as big filled buttons: the chosen answer takes its colour and a check mark. --}}
                        <fieldset class="space-y-2">
                            <legend class="text-sm font-medium text-zinc-800 dark:text-white">{{ $label }}</legend>
                            @if ($templateItem?->guidance)
                                <flux:text size="sm">{{ $templateItem->guidance }}</flux:text>
                            @endif

                            <div class="grid grid-cols-2 gap-2">
                                @foreach ($choices as $choice)
                                    @php
                                        $selectedStyle = $choice->color() === 'red'
                                            ? 'has-[:checked]:border-red-700 has-[:checked]:bg-red-700'
                                            : 'has-[:checked]:border-green-700 has-[:checked]:bg-green-700';
                                    @endphp
                                    <label class="group flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-lg border-2 border-zinc-300 bg-white px-3 py-2 text-base font-medium text-zinc-800 transition has-[:checked]:text-white has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-offset-2 has-[:focus-visible]:ring-zinc-900 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100 dark:has-[:focus-visible]:ring-white {{ $selectedStyle }}">
                                        <input type="radio" class="sr-only" wire:model="form.answers.{{ $item->id }}.response" name="answer-{{ $item->id }}" value="{{ $choice->value }}">
                                        <flux:icon.check variant="mini" class="hidden size-5 group-has-[:checked]:block" />
                                        <span>{{ $choice->label() }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <flux:error name="form.answers.{{ $item->id }}.response" />
                        </fieldset>
                    @elseif ($item->response_type === \App\Enums\ChecklistResponseType::Number)
                        <flux:input wire:model="form.answers.{{ $item->id }}.response" type="number" step="any" inputmode="decimal" :label="$label" :description="$templateItem?->guidance" />
                    @else
                        <flux:textarea wire:model="form.answers.{{ $item->id }}.response" rows="2" maxlength="1000" :label="$label" :description="$templateItem?->guidance" />
                    @endif

                    <flux:input wire:model="form.answers.{{ $item->id }}.remarks" size="sm" :placeholder="__('Note (optional)')" :aria-label="__('Note for :item', ['item' => $item->label])" />
                </flux:card>
            @endforeach
        </section>

        <section class="space-y-4" aria-labelledby="actions-heading">
            <div class="flex items-center justify-between gap-3">
                <flux:heading id="actions-heading" level="2" size="lg">{{ __('Actions taken') }}</flux:heading>
                <flux:button type="button" size="sm" icon="plus" data-edits wire:click="addAction">{{ __('Add action') }}</flux:button>
            </div>

            @forelse ($form->actions as $i => $action)
                <flux:card wire:key="action-{{ $i }}" class="space-y-3">
                    <div class="flex items-end gap-2">
                        <flux:select wire:model.live="form.actions.{{ $i }}.action_type" :label="__('Action')" class="flex-1">
                            @foreach ($actionTypes as $type)
                                <flux:select.option :value="$type->value">{{ $type->label() }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:button type="button" variant="ghost" icon="trash" data-edits wire:click="removeAction({{ $i }})" :aria-label="__('Remove action :number', ['number' => $i + 1])" />
                    </div>

                    <flux:input wire:model="form.actions.{{ $i }}.description" :label="__('Description')" :badge="($action['action_type'] ?? '') === 'other' ? __('Required') : __('Optional')" />
                    <flux:input wire:model="form.actions.{{ $i }}.parts_used" :label="__('Parts used')" :badge="__('Optional')" />
                </flux:card>
            @empty
                <flux:text>{{ __('No actions recorded. Add one if anything was cleaned, replaced or repaired.') }}</flux:text>
            @endforelse
        </section>

        <section class="space-y-4" aria-labelledby="result-heading">
            <flux:heading id="result-heading" level="2" size="lg">{{ __('Result') }}</flux:heading>

            <x-datetime-picker wire:model="form.performed_at" :label="__('Performed on')" :max="now()->format('Y-m-d\TH:i')" />

            <flux:select wire:model="form.condition_after" :label="__('Condition after maintenance')" :placeholder="__('Choose a condition')">
                @foreach ($conditions as $condition)
                    <flux:select.option :value="$condition->value">{{ $condition->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:textarea wire:model="form.remarks" rows="3" :label="__('Remarks')" :badge="__('Optional')" />
        </section>

        {{-- Pinned to the bottom on phones so the buttons are always in thumb reach. --}}
        <div class="fixed inset-x-0 bottom-0 z-20 flex flex-col gap-2 border-t border-zinc-200 bg-white p-3 sm:static sm:flex-row sm:justify-between sm:border-0 sm:p-0 dark:border-zinc-700 dark:bg-zinc-800 sm:dark:bg-transparent sm:bg-transparent">
            <flux:button type="button" variant="ghost" icon="trash" class="sm:order-first"
                x-on:click="$dispatch('confirm-action', {
                    title: {{ \Illuminate\Support\Js::from(__('Discard this draft?')) }},
                    message: {{ \Illuminate\Support\Js::from(__('Everything entered for this maintenance will be deleted.')) }},
                    confirmLabel: {{ \Illuminate\Support\Js::from(__('Discard draft')) }},
                    destructive: true,
                    run: () => guarded(() => $wire.discard(), true),
                })">{{ __('Discard') }}</flux:button>

            <div class="flex flex-col gap-2 sm:flex-row">
                <flux:button type="button" x-on:click="guarded(() => $wire.save(), true)" wire:loading.attr="disabled" wire:target="save">{{ __('Save draft') }}</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="complete">{{ __('Complete maintenance') }}</flux:button>
            </div>
        </div>
    </form>
</div>
