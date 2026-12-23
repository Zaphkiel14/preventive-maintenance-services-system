<div class="mx-auto flex w-full max-w-[100rem] flex-col gap-4 max-lg:pb-28">
    @php
        $log = $this->log;
        $isCompleted = $log->status === \App\Enums\MaintenanceLogStatus::Completed;
        $isPending = $log->status === \App\Enums\MaintenanceLogStatus::Pending;
        $isCancelled = $log->status === \App\Enums\MaintenanceLogStatus::Cancelled;
        $isClosed = $isCompleted || $isCancelled;
        $device = $log->device;
        $type = $device->resolvedEquipmentType();
        $history = $this->history;
        $historyCount = $this->historyCount;
        $typedFields = $log->fields->filter(fn ($field) => $field->source->isStored());
        $fieldsView = 'livewire.maintenance-logs.partials.show-fields';
    @endphp

    <div class="flex flex-col gap-4 lg:grid lg:h-[calc(100dvh-7.5rem)] lg:min-h-[32rem] lg:grid-cols-[minmax(17rem,1fr)_minmax(0,2fr)] lg:grid-rows-[minmax(0,1fr)]">
        <div class="flex flex-col gap-4 lg:min-h-0 lg:overflow-y-auto lg:p-px">
            <flux:card>
                <flux:link :href="route('devices.show', $log->device)" wire:navigate class="text-sm">&larr; {{ __('Back to device') }}</flux:link>
                <flux:heading size="xl" level="1" class="mt-1">{{ $log->number }}</flux:heading>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <flux:badge size="sm" :color="$log->status->color()">{{ $log->status->label() }}</flux:badge>
                    <flux:badge size="sm" :color="$log->kind->color()">{{ $log->kind->label() }}</flux:badge>
                    @if ($log->condition_after)
                        <flux:badge size="sm" :color="$log->condition_after->color()">{{ $log->condition_after->label() }}</flux:badge>
                    @endif
                </div>
                <flux:text class="mt-2">{{ $log->device->description ?: trim($log->device->brand.' '.$log->device->model) }} · {{ $log->device->property_number ?: __('No property number') }}</flux:text>

                @if ($this->canEdit || $this->canTakeOver || $this->canFollowUp || $this->canCancel || $log->hasDocument())
                    <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                        @if ($this->canEdit)
                            <flux:button variant="primary" icon="pencil-square" :href="route('maintenance-logs.edit', $log)" wire:navigate>{{ __('Continue') }}</flux:button>
                        @endif
                        @if ($this->canTakeOver)
                            <flux:button icon="hand-raised"
                                x-on:click="$dispatch('confirm-action', {
                                    title: {{ \Illuminate\Support\Js::from(__('Take over this maintenance?')) }},
                                    message: {{ \Illuminate\Support\Js::from(__(':name will no longer be able to edit it, and you will be responsible for finishing it.', ['name' => $log->performer?->name ?? __('The current technician')])) }},
                                    confirmLabel: {{ \Illuminate\Support\Js::from(__('Take over')) }},
                                    focusCancel: true,
                                    run: () => $wire.takeOver(),
                                })">{{ __('Take over') }}</flux:button>
                        @endif
                        @if ($this->canFollowUp)
                            <flux:button icon="arrow-uturn-right" :href="route('maintenance-logs.create', ['device' => $log->device, 'followUp' => $log->id])" wire:navigate>{{ __('Follow up') }}</flux:button>
                        @endif
                        @if ($log->hasDocument())
                            <flux:button icon="document-text" :href="route('maintenance-logs.document', $log)" target="_blank">{{ __('Open PDF') }}</flux:button>
                        @endif
                        @if ($this->canCancel)
                            <flux:modal.trigger name="cancel-maintenance">
                                <flux:button variant="ghost" icon="x-circle" class="sm:ms-auto">{{ __('Cancel maintenance') }}</flux:button>
                            </flux:modal.trigger>
                        @endif
                    </div>
                @endif
            </flux:card>

            @if ($isPending)
                <flux:callout variant="warning" icon="pause-circle" :heading="__('Pending since :date', ['date' => $log->pending_at?->format('M j, Y g:i A') ?? '—'])">
                    <flux:callout.text><span class="break-words whitespace-pre-line">{{ $log->pending_reason }}</span></flux:callout.text>
                </flux:callout>
            @endif

            @if ($isCancelled)
                <flux:callout variant="secondary" icon="x-circle" :heading="__('Cancelled :date by :name', ['date' => $log->cancelled_at?->format('M j, Y g:i A') ?? '—', 'name' => $log->canceller?->name ?? __('an administrator')])">
                    <flux:callout.text><span class="break-words whitespace-pre-line">{{ $log->cancelled_reason }}</span></flux:callout.text>
                </flux:callout>
            @endif

            <flux:card>
                <dl class="grid grid-cols-2 gap-3">
                    @php
                        $details = [
                            [__('Due date'), $log->scheduled_on?->format('M j, Y')],
                            [__('Date & time started'), $log->started_at?->format('M j, Y g:i A')],
                            ...($isCancelled ? [] : [[__('Date & time finished'), $isCompleted ? $log->performed_at?->format('M j, Y g:i A') : __('Not finished yet')]]),
                            [$isClosed ? __('Performed by') : __('Assigned to'), $log->performer?->name],
                            [__('Checklist'), $log->checklistTemplate ? $log->checklistTemplate->name.' (v'.$log->checklistTemplate->version.')' : null],
                        ];

                        if ($isCompleted) {
                            $details[] = [__('Next due'), $log->next_due_on?->format('M j, Y')];

                            if ($log->checklistTemplate?->document_template_id !== null) {
                                $details[] = [__('Conducted by'), collect([$log->conducted_by_name, $log->conducted_by_position])->filter()->join(', ')];
                                $details[] = [__('Verified by'), collect([$log->verified_by_name, $log->verified_by_position])->filter()->join(', ')];
                            }
                        }
                    @endphp
                    @foreach ($details as [$label, $value])
                        <div>
                            <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                            <dd class="mt-0.5 break-words text-zinc-800 dark:text-white">{{ filled($value) ? $value : '—' }}</dd>
                        </div>
                    @endforeach

                    @if ($log->followUpOf)
                        <div>
                            <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Follow-up to') }}</dt>
                            <dd class="mt-0.5"><flux:link :href="route('maintenance-logs.show', $log->followUpOf)" wire:navigate>{{ $log->followUpOf->number }}</flux:link></dd>
                        </div>
                    @endif

                    @if ($isClosed && $log->pending_at)
                        <div class="col-span-2">
                            <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Was pending since :date', ['date' => $log->pending_at->format('M j, Y g:i A')]) }}</dt>
                            <dd class="mt-0.5 break-words whitespace-pre-line text-zinc-800 dark:text-white">{{ $log->pending_reason ?: '—' }}</dd>
                        </div>
                    @endif
                </dl>
            </flux:card>

            @include('livewire.maintenance-logs.partials.device-disclosure')
        </div>

        @include('livewire.maintenance-logs.partials.checklist-panel', [
            'groups' => $this->groups,
            'finishName' => __('Actions and remarks'),
            'countAnswers' => true,
            'itemView' => 'livewire.maintenance-logs.partials.show-item',
            'finishView' => 'livewire.maintenance-logs.partials.show-finish',
        ])
    </div>

    @if ($this->canCancel)
        <flux:modal name="cancel-maintenance" class="w-[480px] max-w-[95vw]">
            <form wire:submit="cancel" class="space-y-6">
                <div>
                    <flux:heading size="lg" level="2">{{ __('Cancel maintenance :number?', ['number' => $log->number]) }}</flux:heading>
                    <flux:text class="mt-2">{{ __("This can't be undone. The record is kept and the schedule doesn't change.") }}</flux:text>
                </div>

                <flux:textarea wire:model="form.cancelled_reason" rows="3" maxlength="1000" required :label="__('Reason for cancelling')" />

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <flux:modal.close>
                        <flux:button type="button">{{ __('Keep it') }}</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="danger" wire:loading.attr="disabled" wire:target="cancel">{{ __('Cancel maintenance') }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
