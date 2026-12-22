<div>
    <flux:heading level="3">{{ __('Actions taken') }}</flux:heading>

    <div class="mt-2 divide-y divide-zinc-200 dark:divide-zinc-700">
        @forelse ($log->actions as $action)
            <div class="space-y-1 py-3 last:pb-0">
                <flux:badge size="sm" :color="$action->action_type->color()">{{ $action->action_type->label() }}</flux:badge>
                @if ($action->description)
                    <p class="text-zinc-800 dark:text-white">{{ $action->description }}</p>
                @endif
                @if ($action->parts_used)
                    <flux:text size="sm">{{ __('Parts used: :parts', ['parts' => $action->parts_used]) }}</flux:text>
                @endif
            </div>
        @empty
            <flux:text class="pt-2">{{ $isClosed ? __('No actions were recorded.') : __('No actions recorded yet.') }}</flux:text>
        @endforelse
    </div>
</div>

@if ($log->remarks)
    <div class="border-t border-zinc-200 pt-6 dark:border-zinc-700">
        <flux:heading level="3">{{ __('Remarks') }}</flux:heading>
        <p class="mt-1 break-words whitespace-pre-line text-zinc-800 dark:text-white">{{ $log->remarks }}</p>
    </div>
@endif
