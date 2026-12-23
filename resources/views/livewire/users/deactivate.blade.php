<div>
    <flux:modal name="user-deactivate" class="w-[560px] max-w-[95vw]">
        @if ($this->user)
            <form wire:submit="deactivate" class="space-y-6">
                <div class="pe-8">
                    <flux:heading size="lg" level="2" class="break-words">{{ __('Deactivate :name?', ['name' => $this->user->name]) }}</flux:heading>
                    <flux:text class="mt-1">{{ __('They will no longer be able to sign in. Their past records stay, and you can reactivate the account later.') }}</flux:text>
                </div>

                @if ($this->visits->isNotEmpty())
                    <div class="space-y-3">
                        <flux:select wire:model="form.hand_over_to" :label="__('Hand their open visits to')" required>
                            <flux:select.option value="">{{ __('Choose a person') }}</flux:select.option>
                            @foreach ($this->candidates as $id => $name)
                                <flux:select.option :value="$id">{{ $name }}</flux:select.option>
                            @endforeach
                        </flux:select>

                        <ul class="max-h-48 divide-y divide-zinc-200 overflow-y-auto rounded-lg border border-zinc-200 px-3 dark:divide-zinc-700 dark:border-zinc-700"
                            tabindex="0" aria-label="{{ __('Open visits') }}">
                            @foreach ($this->visits as $visit)
                                @php $visitStatus = $visit->status(); @endphp
                                <li class="py-2" wire:key="visit-{{ $visit->id }}">
                                    <div class="flex items-start justify-between gap-2">
                                        <flux:text class="min-w-0 break-words font-medium text-zinc-800 dark:text-white">{{ $visit->location ?? __('No office recorded') }}</flux:text>
                                        <flux:badge size="sm" class="shrink-0" :color="$visitStatus->color()">{{ $visitStatus->label() }}</flux:badge>
                                    </div>
                                    <flux:text size="sm">{{ $visit->visit_on->format('M j, Y') }} · {{ __(':done of :total done', ['done' => $visit->doneCount(), 'total' => $visit->deviceCount()]) }}</flux:text>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    {{-- With no visits there is no field to carry a refusal, so show it here --}}
                    <flux:error name="form.hand_over_to" />
                @endif

                @if ($this->logs->isNotEmpty())
                    <div class="space-y-2">
                        <flux:heading level="3">{{ __('Unfinished maintenance') }}</flux:heading>
                        <flux:text size="sm">{{ __('This stays with them. An administrator can open it and use “Take over”.') }}</flux:text>

                        <ul class="max-h-48 divide-y divide-zinc-200 overflow-y-auto rounded-lg border border-zinc-200 px-3 dark:divide-zinc-700 dark:border-zinc-700">
                            @foreach ($this->logs as $log)
                                @php $deviceName = $log->device->description ?: trim($log->device->brand.' '.$log->device->model); @endphp
                                <li class="flex items-start justify-between gap-2 py-2" wire:key="log-{{ $log->id }}">
                                    <div class="min-w-0">
                                        <flux:link :href="route('maintenance-logs.show', $log)" wire:navigate>{{ $log->number }}</flux:link>
                                        <flux:text size="sm" class="break-words">{{ $deviceName }}</flux:text>
                                    </div>
                                    <flux:badge size="sm" class="shrink-0" :color="$log->status->color()">{{ $log->status->label() }}</flux:badge>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <flux:modal.close>
                        <flux:button type="button">{{ __('Cancel') }}</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="danger">{{ __('Deactivate') }}</flux:button>
                </div>
            </form>
        @endif
    </flux:modal>
</div>
