<flux:card>
    <div class="mb-4">
        <flux:heading size="xl" level="1">{{ __('Users') }}</flux:heading>
        <flux:text class="mt-1">{{ __('The accounts people sign in with. Deactivate an account instead of deleting it, so past records keep their names.') }}</flux:text>
    </div>

    {{-- Toolbar --}}
    <div class="mb-4 flex flex-col gap-2 md:flex-row md:flex-wrap md:items-center">
        <div class="md:min-w-48 md:flex-1">
            <flux:input wire:model.live.debounce.300ms="search" type="search" size="sm" icon="magnifying-glass" :aria-label="__('Search users')" :placeholder="__('Name, email or position')" />
        </div>

        <flux:select size="sm" class="w-full md:w-40" wire:model.live="role" :aria-label="__('Role')">
            <flux:select.option value="">{{ __('All roles') }}</flux:select.option>
            @foreach ($roles as $option)
                <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select size="sm" class="w-full md:w-40" wire:model.live="status" :aria-label="__('Status')">
            <flux:select.option value="">{{ __('All statuses') }}</flux:select.option>
            @foreach ($statuses as $option)
                <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>

        @if ($search !== '' || $role !== '' || $status !== '')
            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters" :tooltip="__('Clear filters')" :aria-label="__('Clear filters')" />
        @endif

        <flux:button size="sm" variant="primary" icon="plus" x-on:click="$dispatch('edit-user')">
            {{ __('Add user') }}
        </flux:button>
    </div>

    <x-table-sort :options="$this->sortOptions()" :sort-by="$sortBy" :direction="$sortDirection" default-order />
    <x-result-count :total="$this->users->total()" />

    <flux:table :paginate="$this->users" class="stack-table transition-opacity"
        wire:loading.delay.class="opacity-60" wire:target="search,role,status,clearFilters,sort,gotoPage,nextPage,previousPage,setPage">
        <flux:table.columns>
            @foreach ($this->sortOptions() as $key => $label)
                <flux:table.column sortable :align="in_array($key, ['open_visits', 'unfinished'], true) ? 'end' : null"
                    :sorted="$sortBy === $key" :aria-sort="$sortBy === $key ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : null" :direction="$sortDirection"
                    wire:click="sort('{{ $key }}')">
                    {{ $label }}
                </flux:table.column>
            @endforeach
            <flux:table.column />
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->users as $user)
                @php
                    $active = $user->isActive();
                    $role = $user->is_admin ? \App\Enums\UserRole::Admin : \App\Enums\UserRole::Staff;
                    $userStatus = $active ? \App\Enums\UserStatus::Active : \App\Enums\UserStatus::Deactivated;
                @endphp
                <flux:table.row :key="$user->id">
                    <flux:table.cell variant="strong" data-label="{{ __('Name') }}">
                        {{ $user->name }}
                        @if ($user->id === auth()->id())
                            <span class="ms-1.5 text-xs font-normal text-zinc-500 dark:text-zinc-400">{{ __('You') }}</span>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Email') }}" class="break-all">{{ $user->email }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Position') }}">{{ $user->position ?? '—' }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Role') }}">
                        <flux:badge size="sm" :color="$role->color()">{{ $role->label() }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Status') }}">
                        <flux:badge size="sm" :color="$userStatus->color()">{{ $userStatus->label() }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell data-label="{{ __('Open visits') }}" align="end">{{ $user->open_visits_count }}</flux:table.cell>
                    <flux:table.cell data-label="{{ __('Unfinished maintenance') }}" align="end">{{ $user->unfinished_logs_count }}</flux:table.cell>
                    <flux:table.cell>
                        <div class="flex justify-end">
                            <flux:dropdown align="end">
                                <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" inset="top bottom" :aria-label="__('Actions for :name', ['name' => $user->name])" />

                                <flux:menu>
                                    <flux:menu.item icon="pencil-square" x-on:click="$dispatch('edit-user', { id: {{ $user->id }} })">{{ __('Edit') }}</flux:menu.item>
                                    @if (! $active)
                                        <flux:menu.item icon="play-circle"
                                            x-on:click="$dispatch('confirm-action', {
                                                title: {{ \Illuminate\Support\Js::from(__('Reactivate this account?')) }},
                                                message: {{ \Illuminate\Support\Js::from(__(':name will be able to sign in again. Visits handed over to others stay with them.', ['name' => $user->name])) }},
                                                confirmLabel: {{ \Illuminate\Support\Js::from(__('Reactivate')) }},
                                                run: () => $wire.reactivate({{ $user->id }}),
                                            })">{{ __('Reactivate') }}</flux:menu.item>
                                    @elseif ($user->id !== auth()->id())
                                        <flux:menu.separator />
                                        <flux:menu.item variant="danger" icon="no-symbol" x-on:click="$dispatch('deactivate-user', { id: {{ $user->id }} })">{{ __('Deactivate') }}</flux:menu.item>
                                    @endif
                                </flux:menu>
                            </flux:dropdown>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="8">
                        <div class="flex flex-col items-center justify-center gap-2 py-8 text-center">
                            <flux:icon name="users" variant="outline" class="size-8 text-zinc-400" />
                            <flux:heading size="sm">{{ __('No users found') }}</flux:heading>
                            <flux:text size="sm" class="text-zinc-500">{{ __('No accounts match your search or filters.') }}</flux:text>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <livewire:users.user-edit />
    <livewire:users.deactivate />
</flux:card>
