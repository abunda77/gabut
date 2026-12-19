<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-[var(--d-paper)]">
        <flux:sidebar sticky collapsible="mobile" class="app-sidebar">
            <flux:sidebar.header>
                <a href="{{ route('dashboard') }}" wire:navigate class="sb-brand">
                    <span class="sb-brand-logo">
                        <x-app-logo-icon class="size-5" />
                    </span>
                    <span class="sb-brand-name">{{ config('app.name', 'Laravel') }}</span>
                </a>
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <p class="sb-heading">{{ __('Platform') }}</p>

                <flux:sidebar.group class="grid">
                    <flux:sidebar.item :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        <x-slot name="icon">
                            <span class="sb-chip sb-chip--jade">
                                <flux:icon.home class="size-4" />
                            </span>
                        </x-slot>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                @can('rekening.manage')
                    <p class="sb-heading">{{ __('Nasabah') }}</p>

                    <flux:sidebar.group class="grid">
                        <flux:sidebar.item :href="route('rekening.index')" :current="request()->routeIs('rekening.index')" wire:navigate>
                            <x-slot name="icon">
                                <span class="sb-chip sb-chip--jade">
                                    <flux:icon.credit-card class="size-4" />
                                </span>
                            </x-slot>
                            {{ __('Rekening') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan

                @can('admin.access')
                    <p class="sb-heading">{{ __('Admin') }}</p>

                    <flux:sidebar.group class="grid">
                        <flux:sidebar.item :href="route('admin.users')" :current="request()->routeIs('admin.users')" wire:navigate>
                            <x-slot name="icon">
                                <span class="sb-chip sb-chip--iris">
                                    <flux:icon.users class="size-4" />
                                </span>
                            </x-slot>
                            {{ __('Pengguna') }}
                        </flux:sidebar.item>

                        <flux:sidebar.item :href="route('admin.roles')" :current="request()->routeIs('admin.roles')" wire:navigate>
                            <x-slot name="icon">
                                <span class="sb-chip sb-chip--amber">
                                    <flux:icon.shield-check class="size-4" />
                                </span>
                            </x-slot>
                            {{ __('Peran') }}
                        </flux:sidebar.item>

                        <flux:sidebar.item :href="route('admin.permissions')" :current="request()->routeIs('admin.permissions')" wire:navigate>
                            <x-slot name="icon">
                                <span class="sb-chip sb-chip--sky">
                                    <flux:icon.key class="size-4" />
                                </span>
                            </x-slot>
                            {{ __('Izin') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan

                @canany(['activities.manage', 'ip-blocking.manage'])
                    <p class="sb-heading">{{ __('Keamanan') }}</p>

                    <flux:sidebar.group class="grid">
                        @can('activities.manage')
                            <flux:sidebar.item :href="route('admin.activities')" :current="request()->routeIs('admin.activities')" wire:navigate>
                                <x-slot name="icon">
                                    <span class="sb-chip sb-chip--sky">
                                        <flux:icon.list-bullet class="size-4" />
                                    </span>
                                </x-slot>
                                {{ __('Activity') }}
                            </flux:sidebar.item>
                        @endcan

                        @can('ip-blocking.manage')
                            <flux:sidebar.item :href="route('admin.blocked-ips')" :current="request()->routeIs('admin.blocked-ips')" wire:navigate>
                                <x-slot name="icon">
                                    <span class="sb-chip sb-chip--rose">
                                        <flux:icon.no-symbol class="size-4" />
                                    </span>
                                </x-slot>
                                {{ __('Blocked IPs') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcanany

                @can('backup.manage')
                    <p class="sb-heading">{{ __('Sistem') }}</p>

                    <flux:sidebar.group class="grid">
                        <flux:sidebar.item :href="route('admin.backups')" :current="request()->routeIs('admin.backups')" wire:navigate>
                            <x-slot name="icon">
                                <span class="sb-chip sb-chip--amber">
                                    <flux:icon.archive-box-arrow-down class="size-4" />
                                </span>
                            </x-slot>
                            {{ __('Backup Database') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <p class="sb-heading">{{ __('Resources') }}</p>

                <flux:sidebar.item href="https://github.com/laravel/livewire-starter-kit" target="_blank">
                    <x-slot name="icon">
                        <span class="sb-chip sb-chip--iris">
                            <flux:icon.folder-git-2 class="size-4" />
                        </span>
                    </x-slot>
                    {{ __('Repository') }}
                </flux:sidebar.item>

                <flux:sidebar.item href="https://laravel.com/docs/starter-kits#livewire" target="_blank">
                    <x-slot name="icon">
                        <span class="sb-chip sb-chip--sky">
                            <flux:icon.book-open-text class="size-4" />
                        </span>
                    </x-slot>
                    {{ __('Documentation') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden app-mobile-header">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate class="sb-menu-item--amber">
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer sb-menu-item--rose"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
