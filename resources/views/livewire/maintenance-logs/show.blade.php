<div class="mx-auto max-w-3xl space-y-6">
    @php($log = $this->log)

    <div>
        <flux:link :href="route('devices.show', $log->device)" wire:navigate class="text-sm">&larr; {{ __('Back to device') }}</flux:link>
        <flux:heading size="xl" level="1" class="mt-1">{{ $log->device->description ?: ($log->device->brand.' '.$log->device->model) }}</flux:heading>
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <flux:badge size="sm" :color="$log->status->color()">{{ $log->status->label() }}</flux:badge>
            @if ($log->condition_after)
                <flux:badge size="sm" :color="$log->condition_after->color()">{{ $log->condition_after->label() }}</flux:badge>
            @endif
        </div>
    </div>

    <flux:card>
        <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
            @foreach ([
                __('Performed on') => $log->performed_at?->format('M j, Y g:i A'),
                __('Performed by') => $log->performer?->name,
                __('Checklist') => $log->checklistTemplate ? $log->checklistTemplate->name.' (v'.$log->checklistTemplate->version.')' : null,
                __('Next due') => $log->next_due_on?->format('M j, Y'),
            ] as $label => $value)
                <div>
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                    <dd class="mt-0.5 text-zinc-800 dark:text-white">{{ $value ?: '—' }}</dd>
                </div>
            @endforeach

            @if ($log->remarks)
                <div class="sm:col-span-2">
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Remarks') }}</dt>
                    <dd class="mt-0.5 whitespace-pre-line text-zinc-800 dark:text-white">{{ $log->remarks }}</dd>
                </div>
            @endif
        </dl>
    </flux:card>

    <div class="space-y-3">
        <flux:heading level="2" size="lg">{{ __('Checklist answers') }}</flux:heading>

        <flux:card class="p-0">
            <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($log->items as $item)
                    @php($answer = \App\Enums\ChecklistAnswer::tryFrom((string) $item->response))
                    <li class="flex flex-wrap items-start justify-between gap-2 p-4">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium text-zinc-800 dark:text-white">{{ $item->label }}</p>
                            @if ($item->remarks)
                                <flux:text size="sm" class="mt-0.5">{{ $item->remarks }}</flux:text>
                            @endif
                        </div>
                        <div class="shrink-0">
                            @if ($answer)
                                <flux:badge size="sm" :color="$answer->color()">{{ $answer->label() }}</flux:badge>
                            @elseif (filled($item->response))
                                <span class="text-zinc-800 dark:text-white">{{ $item->response }}</span>
                            @else
                                <span class="text-zinc-500">{{ __('No answer') }}</span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </flux:card>
    </div>

    <div class="space-y-3">
        <flux:heading level="2" size="lg">{{ __('Actions taken') }}</flux:heading>

        @forelse ($log->actions as $action)
            <flux:card class="space-y-1">
                <flux:badge size="sm" :color="$action->action_type->color()">{{ $action->action_type->label() }}</flux:badge>
                @if ($action->description)
                    <p class="text-zinc-800 dark:text-white">{{ $action->description }}</p>
                @endif
                @if ($action->parts_used)
                    <flux:text size="sm">{{ __('Parts used: :parts', ['parts' => $action->parts_used]) }}</flux:text>
                @endif
            </flux:card>
        @empty
            <flux:text>{{ __('No actions were recorded.') }}</flux:text>
        @endforelse
    </div>
</div>
