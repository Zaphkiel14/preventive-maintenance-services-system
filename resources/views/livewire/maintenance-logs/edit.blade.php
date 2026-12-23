<div class="mx-auto flex w-full max-w-[100rem] flex-col gap-4 max-lg:pb-44" x-data="pageGuard">
    @php
        $log = $this->log;
        $device = $log->device;
        $type = $device->resolvedEquipmentType();
        $isPending = $log->status === \App\Enums\MaintenanceLogStatus::Pending;
        $typedFields = $log->fields->filter(fn ($field) => $field->source->isStored());
        $hasDocument = $log->checklistTemplate?->document_template_id !== null;
        $history = $this->history;
        $historyCount = $this->historyCount;
        $fieldsView = 'livewire.maintenance-logs.partials.edit-fields';
    @endphp

    {{-- Enter in a field must not complete the maintenance from a page where the button is not shown. --}}
    <form x-on:submit.prevent
        class="flex flex-col gap-4 max-lg:[&_:is(a,button,input,select,textarea)]:scroll-mb-36 lg:grid lg:h-[calc(100dvh-7.5rem)] lg:min-h-[32rem] lg:grid-cols-[minmax(17rem,1fr)_minmax(0,2fr)] lg:grid-rows-[minmax(0,1fr)]">
        <div class="flex flex-col gap-4 lg:min-h-0 lg:overflow-y-auto lg:p-px">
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

            <flux:card role="region" aria-labelledby="schedule-heading" class="space-y-4">
                <flux:heading id="schedule-heading" level="2" size="lg">{{ __('Schedule') }}</flux:heading>

                <dl class="grid grid-cols-2 gap-3">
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

                <div class="space-y-4">
                    <div @if ($errors->has('form.started_at')) data-invalid @endif>
                        <x-datetime-picker wire:model="form.started_at" :label="__('Date & time started')" :max="now()->format('Y-m-d\TH:i')" />
                    </div>
                    <div @if ($errors->has('form.performed_at')) data-invalid @endif>
                        <x-datetime-picker wire:model="form.performed_at" :label="__('Date & time finished')" :badge="__('Optional')" clearable description:trailing="{{ __('Leave blank to use the time you complete this.') }}" :max="now()->format('Y-m-d\TH:i')" />
                    </div>
                </div>
            </flux:card>

            @include('livewire.maintenance-logs.partials.device-disclosure')
        </div>

        @include('livewire.maintenance-logs.partials.checklist-panel', [
            'groups' => $this->groups,
            'finishName' => __('Finish'),
            'finishKeys' => ['form.actions.*', 'form.condition_after', 'form.remarks', 'form.conducted_by_position', 'form.verified_by_name', 'form.verified_by_position', 'form.pending_reason'],
            'itemView' => 'livewire.maintenance-logs.partials.edit-item',
            'finishView' => 'livewire.maintenance-logs.partials.edit-finish',
            'actionsView' => 'livewire.maintenance-logs.partials.edit-actions',
            'fillable' => true,
        ])
    </form>
</div>
