<div class="mx-auto flex w-full max-w-2xl flex-col gap-6 pb-40"
    x-data="pageGuard">
    @php
        $log = $this->log;
        $device = $log->device;
        $type = $device->resolvedEquipmentType();
        $isPending = $log->status === \App\Enums\MaintenanceLogStatus::Pending;
    @endphp

    <flux:card>
        <flux:link :href="route('devices.show', $device)" wire:navigate class="text-sm">&larr; {{ __('Back to device') }}</flux:link>
        <flux:heading size="xl" level="1" class="mt-1">{{ $log->number }}</flux:heading>
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <flux:badge size="sm" :color="$log->status->color()">{{ $log->status->label() }}</flux:badge>
            <flux:badge size="sm" :color="$log->kind->color()">{{ $log->kind->label() }}</flux:badge>
        </div>
        <flux:text class="mt-2">{{ $log->checklistTemplate?->name }}</flux:text>
    </flux:card>

    @if ($isPending)
        <flux:callout variant="warning" icon="pause-circle" :heading="__('Pending since :date', ['date' => $log->pending_at?->format('M j, Y g:i A') ?? '—'])">
            <flux:callout.text><span class="break-words whitespace-pre-line">{{ $log->pending_reason }}</span></flux:callout.text>
        </flux:callout>
    @endif

    @error('form.blocked')
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
    @enderror

    <form x-on:submit.prevent="guarded(() => $wire.complete(), true)" class="space-y-6">
        @php
            $typedFields = $log->fields->filter(fn ($field) => $field->source->isStored());
            $hasDocument = $log->checklistTemplate?->document_template_id !== null;
        @endphp

        <flux:card role="region" aria-labelledby="schedule-heading" class="space-y-4">
            <flux:heading id="schedule-heading" level="2" size="lg">{{ __('Schedule') }}</flux:heading>

            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Due date') }}</dt>
                    <dd class="mt-0.5 text-zinc-800 dark:text-white">{{ $log->scheduled_on?->format('M j, Y') ?? '—' }}</dd>
                </div>
                @if ($log->followUpOf)
                    <div>
                        <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Follow-up to') }}</dt>
                        <dd class="mt-0.5"><flux:link :href="route('maintenance-logs.show', $log->followUpOf)" wire:navigate>{{ $log->followUpOf->number }}</flux:link></dd>
                    </div>
                @endif
            </dl>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-datetime-picker wire:model="form.started_at" :label="__('Date & time started')" :max="now()->format('Y-m-d\TH:i')" />
                <x-datetime-picker wire:model="form.performed_at" :label="__('Date & time finished')" :badge="__('Optional')" clearable description:trailing="{{ __('Leave blank to use the time you complete this.') }}" :max="now()->format('Y-m-d\TH:i')" />
            </div>
        </flux:card>

        <flux:card role="region" aria-labelledby="device-heading" class="space-y-4">
            <flux:heading id="device-heading" level="2" size="lg">{{ __('Device') }}</flux:heading>

            <dl class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Name') }}</dt>
                    <dd class="mt-0.5 break-words"><flux:link :href="route('devices.show', $device)" wire:navigate>{{ $device->description ?: trim($device->brand.' '.$device->model) }}</flux:link></dd>
                </div>
                @foreach ([
                    __('Property number') => $device->property_number,
                    __('Serial number') => $device->serial_number,
                    __('Equipment type') => $type?->name,
                    __('Office') => $device->location,
                    __('Custodian') => $device->custodian_name,
                ] as $label => $value)
                    <div>
                        <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                        <dd class="mt-0.5 break-words text-zinc-800 dark:text-white">{{ $value ?: '—' }}</dd>
                    </div>
                @endforeach
            </dl>

            @if ($typedFields->isNotEmpty())
                <div class="grid gap-4 border-t border-zinc-200 pt-4 sm:grid-cols-2 dark:border-zinc-700">
                    @foreach ($typedFields as $field)
                        <flux:input wire:key="field-{{ $field->id }}" wire:model="form.fields.{{ $field->id }}" :label="$field->label" maxlength="500" />
                    @endforeach
                </div>
            @endif
        </flux:card>

        @foreach ($this->groups as $group)
            @php
                $section = $group['section'];
                $headingId = 'section-heading-'.($section->id ?? 0);
            @endphp

            <flux:card role="region" aria-labelledby="{{ $headingId }}" wire:key="group-{{ $section->id ?? 0 }}">
                <flux:heading id="{{ $headingId }}" level="2" size="lg">{{ $section?->title ?: __('Checklist') }}</flux:heading>
                @if ($section?->subtitle)
                    <flux:text class="font-medium">{{ $section->subtitle }}</flux:text>
                @endif

                <div class="mt-4 divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($group['items'] as $item)
                        @php
                            $templateItem = $item->checklistTemplateItem;
                            $required = (bool) $templateItem?->is_required;
                            $label = $item->label.($required ? ' *' : '');
                            $choices = $item->response_type->hasChoices() ? \App\Enums\ChecklistAnswer::forType($item->response_type) : null;
                        @endphp

                        <div wire:key="item-{{ $item->id }}" @class(['space-y-3 py-5 first:pt-0 last:pb-0', 'pl-4 sm:pl-8' => $templateItem?->is_sub_item])>
                            @if ($choices)
                                {{-- Native radios (so the group is announced as one), drawn as big filled buttons: the chosen answer takes its colour and a check mark. --}}
                                <fieldset class="space-y-2">
                                    <legend class="text-sm font-medium text-zinc-800 dark:text-white">{{ $label }}</legend>
                                    @if ($templateItem?->guidance)
                                        <flux:text size="sm">{{ $templateItem->guidance }}</flux:text>
                                    @endif

                                    <div @class(['grid gap-2', 'grid-cols-2' => count($choices) !== 3, 'grid-cols-3' => count($choices) === 3, 'sm:grid-cols-4' => count($choices) === 4])>
                                        @foreach ($choices as $choice)
                                            @php
                                                $selectedStyle = match ($choice->color()) {
                                                    'red' => 'has-[:checked]:border-red-700 has-[:checked]:bg-red-700',
                                                    'amber' => 'has-[:checked]:border-amber-700 has-[:checked]:bg-amber-700',
                                                    'zinc' => 'has-[:checked]:border-zinc-600 has-[:checked]:bg-zinc-600 dark:has-[:checked]:border-zinc-500 dark:has-[:checked]:bg-zinc-600',
                                                    default => 'has-[:checked]:border-green-700 has-[:checked]:bg-green-700',
                                                };
                                            @endphp
                                            <label class="group flex min-h-12 cursor-pointer items-center justify-center gap-1.5 rounded-lg border-2 border-zinc-300 bg-white px-2 py-2 text-center text-sm font-medium text-zinc-800 transition has-[:checked]:text-white has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-offset-2 has-[:focus-visible]:ring-zinc-900 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100 dark:has-[:focus-visible]:ring-white {{ $selectedStyle }}">
                                                <input type="radio" class="sr-only" wire:model="form.answers.{{ $item->id }}.response" name="answer-{{ $item->id }}" value="{{ $choice->value }}">
                                                <flux:icon.check variant="mini" class="hidden size-5 shrink-0 group-has-[:checked]:block" />
                                                <span>{{ __($choice->label()) }}</span>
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

                            <flux:input wire:model="form.answers.{{ $item->id }}.remarks" size="sm" maxlength="1000" :label="__('Remarks')" :aria-label="__('Remarks for :item', ['item' => $item->label])" />
                        </div>
                    @endforeach
                </div>
            </flux:card>
        @endforeach

        <flux:card role="region" aria-labelledby="actions-heading" class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <flux:heading id="actions-heading" level="2" size="lg">{{ __('Actions taken') }}</flux:heading>
                <flux:button type="button" size="sm" icon="plus" data-edits wire:click="addAction">{{ __('Add action') }}</flux:button>
            </div>

            @forelse ($form->actions as $i => $action)
                <div wire:key="action-{{ $i }}" class="space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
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
                </div>
            @empty
                <flux:text>{{ __('No actions recorded. Add one if anything was cleaned, replaced or repaired.') }}</flux:text>
            @endforelse
        </flux:card>

        <flux:card role="region" aria-labelledby="result-heading" class="space-y-4">
            <flux:heading id="result-heading" level="2" size="lg">{{ __('Result') }}</flux:heading>

            <flux:select wire:model="form.condition_after" :label="__('Condition after maintenance')" :placeholder="__('Choose a condition')">
                @foreach ($conditions as $condition)
                    <flux:select.option :value="$condition->value">{{ $condition->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <div x-show="$wire.form.condition_after === @js(\App\Enums\DeviceCondition::NeedsRepair->value)" x-cloak>
                <flux:callout variant="warning" icon="exclamation-circle" :heading="__('Needs repair cannot be completed')">
                    <flux:callout.text>
                        {{ __('Save it as pending until the repair is done.') }}
                        <flux:link as="button" type="button" x-on:click="document.getElementById('pending-reason').focus()">{{ __('Go to Save as pending') }}</flux:link>
                    </flux:callout.text>
                </flux:callout>
            </div>

            <flux:textarea wire:model="form.remarks" rows="3" :label="__('Remarks')" :badge="__('Optional')" />
        </flux:card>

        @if ($hasDocument)
            <flux:card role="region" aria-labelledby="signoff-heading" class="space-y-4">
                <flux:heading id="signoff-heading" level="2" size="lg">{{ __('Sign-off') }}</flux:heading>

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
            </flux:card>
        @endif

        <flux:card role="region" aria-labelledby="pending-heading" class="space-y-4"
            x-data="{
                add(sentence) {
                    const current = ($wire.form.pending_reason ?? '').trimEnd()

                    if (! current.includes(sentence)) {
                        $wire.form.pending_reason = current === '' ? sentence : current + ' ' + sentence
                    }
                },
            }">
            <div>
                <flux:heading id="pending-heading" level="2" size="lg">{{ __("Can't finish now?") }}</flux:heading>
                <flux:text class="mt-1">{{ __('Say why, then save it as pending. It stays open so it can be finished later.') }}</flux:text>
            </div>

            <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Common reasons') }}">
                @foreach ($pendingReasons as $reason)
                    <flux:button type="button" size="sm" data-edits wire:key="reason-{{ $reason->value }}"
                        class="!h-auto min-h-8 py-1.5 text-left !whitespace-normal max-sm:min-h-11"
                        x-on:click="add({{ \Illuminate\Support\Js::from($reason->label()) }})">{{ $reason->label() }}</flux:button>
                @endforeach
            </div>

            <flux:textarea id="pending-reason" wire:model="form.pending_reason" rows="3" maxlength="1000" :label="__('Reason')" />

            <flux:button type="button" icon="pause" class="w-full sm:w-auto" x-on:click="guarded(() => $wire.markPending(), true)" wire:loading.attr="disabled" wire:target="markPending">{{ __('Save as pending') }}</flux:button>
        </flux:card>

        {{-- Pinned to the bottom on phones so the buttons are always in thumb reach. --}}
        <div class="fixed inset-x-0 bottom-0 z-20 flex flex-col gap-2 border-t border-zinc-200 bg-white p-3 sm:static sm:flex-row sm:justify-between sm:border-0 sm:p-0 dark:border-zinc-700 dark:bg-zinc-800 sm:dark:bg-transparent sm:bg-transparent">
            @if ($log->status === \App\Enums\MaintenanceLogStatus::Draft)
                <flux:button type="button" variant="ghost" icon="trash" class="sm:order-first"
                    x-on:click="$dispatch('confirm-action', {
                        title: {{ \Illuminate\Support\Js::from(__('Discard this maintenance?')) }},
                        message: {{ \Illuminate\Support\Js::from(__('Everything entered for this maintenance will be deleted.')) }},
                        confirmLabel: {{ \Illuminate\Support\Js::from(__('Discard maintenance')) }},
                        destructive: true,
                        run: () => guarded(() => $wire.discard(), true),
                    })">{{ __('Discard') }}</flux:button>
            @endif

            <div class="flex flex-col gap-2 sm:ms-auto sm:flex-row">
                <flux:button type="button" x-on:click="guarded(() => $wire.save(), true)" wire:loading.attr="disabled" wire:target="save">{{ __('Save progress') }}</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="complete">{{ __('Complete maintenance') }}</flux:button>
            </div>
        </div>
    </form>
</div>
