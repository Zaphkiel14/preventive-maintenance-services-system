<div class="mx-auto flex max-w-2xl flex-col gap-6">
    <flux:card>
        <flux:link :href="route('devices.show', $this->device)" wire:navigate class="text-sm">&larr; {{ __('Back to device') }}</flux:link>
        <flux:heading size="xl" level="1" class="mt-1">{{ __('Log maintenance') }}</flux:heading>
        <flux:text class="mt-1">{{ $this->device->description ?: ($this->device->brand.' '.$this->device->model) }} · {{ $this->device->property_number ?: __('No property number') }}</flux:text>
    </flux:card>

    @error('form.blocked')
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
    @enderror

    @if ($this->blocker)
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
        <flux:card class="space-y-4">
            <div>
                <flux:heading level="2" size="lg">{{ $this->checklist->name }}</flux:heading>
                <flux:text size="sm" class="mt-1">{{ __('Version :version · :frequency · :count items', ['version' => $this->checklist->version, 'frequency' => $this->checklist->frequency->label(), 'count' => $this->checklist->items_count]) }}</flux:text>
            </div>

            <flux:text>{{ __('Starting saves a draft you can come back to. Nothing is final until you complete it.') }}</flux:text>

            <flux:button variant="primary" class="w-full sm:w-auto" icon="play" wire:click="start" wire:loading.attr="disabled" wire:target="start">{{ __('Start maintenance') }}</flux:button>
        </flux:card>
    @endif
</div>
