{{--
The one action for a device. $completed: the maintenance that serviced it (View), else null. $name: its spoken name.
Needs openLog loaded on $device. $actionVariant (optional): the look of Start and Continue,
for lists where a column of solid buttons would compete; 'primary' by default.
--}}
@php $openLog = $device->openLog; @endphp

@if ($completed)
    <flux:button size="sm" icon="eye" class="shrink-0 max-md:!h-11" :href="route('maintenance-logs.show', $completed)" wire:navigate :aria-label="__('View :number', ['number' => $completed->number])">{{ __('View') }}</flux:button>
@elseif ($openLog && $openLog->performed_by === auth()->id())
    <flux:button size="sm" :variant="$actionVariant ?? 'primary'" icon="pencil-square" class="shrink-0 max-md:!h-11" :href="route('maintenance-logs.edit', $openLog)" wire:navigate :aria-label="__('Continue :number', ['number' => $openLog->number])">{{ __('Continue') }}</flux:button>
@elseif ($openLog)
    <flux:button size="sm" icon="eye" class="shrink-0 max-md:!h-11" :href="route('maintenance-logs.show', $openLog)" wire:navigate :aria-label="__('View :number', ['number' => $openLog->number])">{{ __('View') }}</flux:button>
@elseif ($device->isReadOnly())
    <flux:badge size="sm" color="zinc">{{ __('No longer serviceable') }}</flux:badge>
@else
    <flux:button size="sm" :variant="$actionVariant ?? 'primary'" icon="play" class="shrink-0 max-md:!h-11" :href="route('maintenance-logs.create', $device)" wire:navigate :aria-label="__('Start maintenance on :device', ['device' => $name])">{{ __('Start') }}</flux:button>
@endif
