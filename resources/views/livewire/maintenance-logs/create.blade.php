<div class="mx-auto flex max-w-2xl flex-col gap-6">
    <flux:card>
        <flux:link :href="route('devices.show', $this->device)" wire:navigate class="text-sm">&larr; {{ __('Back to device') }}</flux:link>
        <flux:heading size="xl" level="1" class="mt-1">{{ __('Log maintenance') }}</flux:heading>
        <flux:text class="mt-1">{{ $this->device->description ?: ($this->device->brand.' '.$this->device->model) }} · {{ $this->device->property_number ?: __('No property number') }}</flux:text>
    </flux:card>

    @error('form.blocked')
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
    @enderror

    @if ($this->openLog)
        <flux:card class="space-y-4">
            <div>
                <flux:heading level="2" size="lg">{{ __('Maintenance is already open') }}</flux:heading>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <span class="font-medium text-zinc-800 dark:text-white">{{ $this->openLog->number }}</span>
                    <flux:badge size="sm" :color="$this->openLog->status->color()">{{ $this->openLog->status->label() }}</flux:badge>
                </div>
                <flux:text class="mt-1">{{ __(':name has it. Finish or take over that one before starting another.', ['name' => $this->openLog->performer?->name ?? __('Someone else')]) }}</flux:text>
            </div>

            <flux:button variant="primary" class="w-full sm:w-auto" icon="eye" :href="route('maintenance-logs.show', $this->openLog)" wire:navigate>{{ __('View maintenance') }}</flux:button>
        </flux:card>
    @elseif ($this->blocker)
        <flux:callout variant="warning" icon="exclamation-circle" :heading="__('Maintenance cannot be recorded yet')">
            <flux:callout.text>
                {{ $this->blocker->label() }}
                @if ($this->blocker === \App\Enums\MaintenanceBlocker::NoChecklist)
                    @can('manage-maintenance-setup')
                        <flux:link :href="route('checklist-templates.index')" wire:navigate>{{ __('Open checklists') }}</flux:link>
                    @else
                        {{ __('Ask an administrator to set this up.') }}
                    @endcan
                @elseif ($this->blocker === \App\Enums\MaintenanceBlocker::NeedsClassification && $this->device->ims_inventory_item_id)
                    @can('manage-maintenance-setup')
                        <flux:link :href="route('ims-item-mappings.index')" wire:navigate>{{ __('Open IMS item mapping') }}</flux:link>
                    @else
                        {{ __('Ask an administrator to set this up.') }}
                    @endcan
                @endif
            </flux:callout.text>
        </flux:callout>
    @elseif ($this->checklist)
        @php
            $due = $this->device->next_maintenance_due_on?->format('M j, Y');
            $source = $this->followUpSource;
            $kinds = $this->allowedKinds;
            $scheduledNote = $due
                ? __('Counts for the maintenance due :date. The next schedule stays on its original dates.', ['date' => $due])
                : __('The first maintenance of this device. It sets the schedule.');
            $followUpNote = $source
                ? __('Follows up :number. Does not change the schedule.', ['number' => $source->number])
                : __('Does not change the schedule.');
        @endphp

        <flux:card class="space-y-4">
            <div>
                <flux:heading level="2" size="lg">{{ $this->checklist->name }}</flux:heading>
                <flux:text size="sm" class="mt-1">{{ __('Version :version · :frequency · :count items', ['version' => $this->checklist->version, 'frequency' => $this->checklist->frequency->label(), 'count' => $this->checklist->items_count]) }}</flux:text>
            </div>

            @if (count($kinds) > 1)
                <flux:radio.group wire:model.live="kind" :label="__('Type of maintenance')">
                    @foreach ($kinds as $option)
                        <flux:radio wire:key="kind-{{ $option->value }}" :value="$option->value"
                            :label="$option === \App\Enums\MaintenanceKind::Scheduled ? __('Scheduled maintenance') : __('Follow-up')"
                            :description="$option === \App\Enums\MaintenanceKind::Scheduled ? $scheduledNote : $followUpNote" />
                    @endforeach
                </flux:radio.group>
            @elseif (count($kinds) === 1)
                <div>
                    <flux:badge size="sm" :color="$kinds[0]->color()">{{ $kinds[0]->label() }}</flux:badge>
                    <flux:text class="mt-1">{{ $kinds[0] === \App\Enums\MaintenanceKind::Scheduled ? $scheduledNote : $followUpNote }}</flux:text>
                    <flux:text size="sm" class="mt-1">{{ $kinds[0] === \App\Enums\MaintenanceKind::Scheduled
                        ? __('A follow-up needs a completed maintenance first, and this device has none yet.')
                        : __('This period is already covered. The next scheduled maintenance has not opened yet.') }}</flux:text>
                </div>
            @endif

            <flux:error name="form.kind" />

            <flux:text>{{ __('Starting saves it, so you can come back to it. Nothing is final until you complete it.') }}</flux:text>

            <flux:button variant="primary" class="w-full sm:w-auto" icon="play" wire:click="start" wire:loading.attr="disabled" wire:target="start">{{ __('Start maintenance') }}</flux:button>
        </flux:card>
    @endif
</div>
