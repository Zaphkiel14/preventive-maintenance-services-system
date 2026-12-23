<div>
    @php
        $unread = $this->unreadCount;
        $notices = $this->notices;
    @endphp

    <flux:dropdown position="bottom" align="end">
        <flux:button variant="subtle" square class="relative max-md:!size-11" data-test="notification-bell"
            :aria-label="$unread > 0 ? trans_choice('{1} Notifications, 1 unread|[2,*] Notifications, :count unread', $unread) : __('Notifications')">
            <flux:icon.bell variant="mini" />
            @if ($unread > 0)
                <span aria-hidden="true" class="absolute top-0.5 end-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] leading-none font-semibold text-white tabular-nums">{{ $unread > 9 ? '9+' : $unread }}</span>
            @endif
        </flux:button>

        <flux:menu class="max-h-[min(32rem,70vh)] w-80 max-w-[calc(100vw-1rem)] overflow-y-auto">
            <div class="flex items-center justify-between gap-2 px-2 py-1.5">
                <flux:heading>{{ __('Notifications') }}</flux:heading>
                @if ($unread > 0)
                    <flux:text size="sm">{{ __(':count unread', ['count' => number_format($unread)]) }}</flux:text>
                @endif
            </div>

            <flux:menu.separator />

            @forelse ($notices as $notice)
                <flux:menu.item as="button" type="button" wire:key="notice-{{ $notice['id'] }}" wire:click="open('{{ $notice['id'] }}')"
                    class="!h-auto w-full items-start gap-2 py-2 text-start !whitespace-normal">
                    <span aria-hidden="true" @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-accent' => ! $notice['read']])></span>
                    <span class="min-w-0 flex-1 break-words">
                        @unless ($notice['read'])
                            <span class="sr-only">{{ __('Unread') }}:</span>
                        @endunless
                        <span @class(['block text-sm', 'font-semibold text-zinc-900 dark:text-white' => ! $notice['read'], 'font-normal text-zinc-600 dark:text-zinc-300' => $notice['read']])>{{ $notice['title'] }}</span>
                        @if ($notice['body'] !== '')
                            <span class="mt-0.5 block text-xs font-normal whitespace-pre-line text-zinc-600 dark:text-zinc-400">{{ $notice['body'] }}</span>
                        @endif
                        @if ($notice['time'])
                            <span class="mt-0.5 block text-xs font-normal text-zinc-500 dark:text-zinc-400">{{ $notice['time']->diffForHumans() }}</span>
                        @endif
                    </span>
                </flux:menu.item>
            @empty
                <flux:text size="sm" class="px-2 py-6 text-center">{{ __('No notifications yet.') }}</flux:text>
            @endforelse

            @if ($unread > 0)
                <flux:menu.separator />
                {{-- No icon: one here would indent every notice above to line up with it --}}
                <flux:menu.item class="justify-center" wire:click="markAllRead">{{ __('Mark all as read') }}</flux:menu.item>
            @endif
        </flux:menu>
    </flux:dropdown>
</div>
