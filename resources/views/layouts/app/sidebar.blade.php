<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-white dark:bg-zinc-800">
    {{-- First focusable element. A plain in-page anchor, so it also works after wire:navigate swaps the body. --}}
    <a href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:start-3 focus:top-3 focus:z-[100] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-zinc-900 focus:shadow-lg focus:ring-2 focus:ring-accent dark:focus:bg-zinc-800 dark:focus:text-white">
        {{ __("Skip to main content") }}
    </a>

    <flux:sidebar sticky collapsible class="border-r border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-900">
        {{-- Persist the sidebar's contents rather than the <flux:sidebar> shell: Flux places the shell in the
             page grid with direct-child selectors, and a fresh shell also closes the mobile drawer on navigate.
             Active items stay in sync through Livewire's data-current tracking on wire:navigate.hover links, so no
             item may set :current (that opts it out of the tracking). --}}
        @persist('sidebar')
        <flux:sidebar.header>
            <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate.hover />

            <flux:sidebar.collapse
                class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
        </flux:sidebar.header>

        <flux:sidebar.nav>
            <flux:sidebar.item icon="home" :href="route('dashboard')" wire:navigate.hover>
                {{ __('Dashboard') }}
            </flux:sidebar.item>

            <flux:sidebar.item icon="computer-desktop" :href="route('devices.index')" wire:navigate.hover>
                {{ __('Devices') }}
            </flux:sidebar.item>

            <flux:sidebar.item icon="wrench-screwdriver" :href="route('maintenance.index')" wire:navigate.hover>
                {{ __('Maintenance') }}
            </flux:sidebar.item>

            <flux:sidebar.item icon="calendar-days" :href="route('schedule.index')" wire:navigate.hover>
                {{ __('Schedule') }}
            </flux:sidebar.item>

            <flux:sidebar.item icon="clipboard-document-list" :href="route('maintenance-logs.index')" wire:navigate.hover>
                {{ __('Records') }}
            </flux:sidebar.item>

            <flux:sidebar.item icon="exclamation-triangle" :href="route('problems.index')" wire:navigate.hover>
                {{ __('Problems') }}
            </flux:sidebar.item>

            <flux:sidebar.item icon="chart-bar" :href="route('reports.index')" wire:navigate.hover>
                {{ __('Reports') }}
            </flux:sidebar.item>

            @can('manage-maintenance-setup')
            <flux:sidebar.group expandable icon="adjustments-horizontal" :heading="__('Maintenance setup')" class="grid">
                <flux:sidebar.item :href="route('equipment-types.index')" wire:navigate.hover>
                    {{ __('Equipment types') }}
                </flux:sidebar.item>

                <flux:sidebar.item :href="route('ims-item-mappings.index')" wire:navigate.hover>
                    {{ __('IMS item mapping') }}
                </flux:sidebar.item>

                <flux:sidebar.item :href="route('checklist-templates.index')" wire:navigate.hover>
                    {{ __('Checklists') }}
                </flux:sidebar.item>

                <flux:sidebar.item :href="route('document-settings.index')" wire:navigate.hover>
                    {{ __('Document settings') }}
                </flux:sidebar.item>
            </flux:sidebar.group>
            @endcan

            @can('manage-users')
            <flux:sidebar.item icon="users" :href="route('users.index')" wire:navigate.hover>
                {{ __('Users') }}
            </flux:sidebar.item>
            @endcan
        </flux:sidebar.nav>

        <flux:spacer />

        <flux:sidebar.nav>
            <flux:sidebar.group expandable icon="cog-6-tooth" :heading="__('Configurations')" class="grid">
                <flux:sidebar.item :href="route('profile.edit')" wire:navigate.hover>
                    {{ __('Profile') }}
                </flux:sidebar.item>

                <flux:sidebar.item :href="route('security.edit')" wire:navigate.hover>
                    {{ __('Security') }}
                </flux:sidebar.item>

                <flux:sidebar.item :href="route('appearance.edit')" wire:navigate.hover>
                    {{ __('Appearance') }}
                </flux:sidebar.item>
            </flux:sidebar.group>
        </flux:sidebar.nav>
        @endpersist
    </flux:sidebar>

    {{-- Secondary header: breadcrumbs, theme toggle and profile menu --}}
    <flux:header sticky class="border-b border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

        <x-app-breadcrumbs class="min-w-0 max-sm:hidden" />

        {{-- Breadcrumbs are hidden on phones, so name the page here instead. --}}
        <span class="min-w-0 truncate text-sm font-medium text-zinc-800 sm:hidden dark:text-white" data-current-page-name>
            {{ \Illuminate\Support\Arr::last(\App\Support\Breadcrumbs::current())['label'] }}
        </span>

        <flux:spacer />

        <div class="flex items-center gap-2">
            <livewire:notification-bell />
            <x-theme-toggle />
            <x-header-user-menu />
        </div>
    </flux:header>

    {{ $slot }}

    <x-confirm-dialog />

    {{-- Offline notice. Alpine, not wire:offline: Livewire directives only run inside a component, and the layout isn't one. --}}
    <div x-data="{ offline: ! navigator.onLine }" x-on:online.window="offline = false" x-on:offline.window="offline = true"
        x-show="offline" x-cloak x-transition.opacity role="status" aria-live="polite"
        class="fixed inset-x-4 bottom-4 z-50 mx-auto max-w-md">
        <flux:callout icon="signal-slash" color="amber"
            heading="{{ __('You are offline. Changes will not be saved until your connection returns.') }}" />
    </div>

    @persist('toast')
    <flux:toast.group>
        <flux:toast />
    </flux:toast.group>
    @endpersist

    @fluxScripts
</body>

</html>
