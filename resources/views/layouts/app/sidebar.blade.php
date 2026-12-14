<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-white dark:bg-zinc-800">

    <flux:sidebar sticky collapsible="mobile"
        class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">

        {{-- Sidebar Header --}}
        <flux:sidebar.header>
            <x-app-logo
                :sidebar="true"
                :href="auth()->check() ? route('dashboard') : route('catalog')"
            />

            <flux:sidebar.collapse class="lg:hidden" />
        </flux:sidebar.header>

        {{-- Sidebar Navigation --}}
        <flux:sidebar.nav>

            <livewire:language-switcher />

            <flux:sidebar.group :heading="__('navigation.platform')" class="grid">

                @auth

                    {{-- Admin dan Petugas --}}
                    @if (in_array(auth()->user()->role, ['admin', 'petugas']))

                        <flux:sidebar.item
                            icon="home"
                            :href="route('dashboard')"
                            :current="request()->routeIs('dashboard')"
                            wire:navigate
                        >
                            {{ __('navigation.dashboard') }}
                        </flux:sidebar.item>

                        <flux:sidebar.item
                            icon="tag"
                            :href="route('categories')"
                            :current="request()->routeIs('categories')"
                            wire:navigate
                        >
                            {{ __('navigation.categories') }}
                        </flux:sidebar.item>

                        <flux:sidebar.item
                            icon="book-open"
                            :href="route('books')"
                            :current="request()->routeIs('books')"
                            wire:navigate
                        >
                            {{ __('navigation.books') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item
                            icon="archive-box"
                            :href="route('inventory')"
                            :current="request()->routeIs('inventory')"
                            wire:navigate
                        >
                            Manajemen Inventaris
                        </flux:sidebar.item>

                    @endif

                    {{-- Khusus Admin --}}
                    @if (auth()->user()->role === 'admin')

                        <flux:sidebar.item
                            icon="users"
                            :href="route('users')"
                            :current="request()->routeIs('users')"
                            wire:navigate
                        >
                            {{ __('navigation.users') }}
                        </flux:sidebar.item>

                        <flux:sidebar.item
                            icon="document-chart-bar"
                            :href="route('reports')"
                            :current="request()->routeIs('reports')"
                            wire:navigate
                        >
                            {{ __('navigation.reports') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item
                            icon="chart-bar"
                            :href="route('analytics')"
                            :current="request()->routeIs('analytics')"
                            wire:navigate
                        >
                            Analitik
                        </flux:sidebar.item>

                        <flux:sidebar.item
                            icon="clock"
                            :href="route('activity-logs')"
                            :current="request()->routeIs('activity-logs')"
                            wire:navigate
                        >
                            {{ __('navigation.activity logs') }}
                        </flux:sidebar.item>

                    @endif

                    {{-- Member --}}
                    @if (auth()->user()->role === 'member')

                        <flux:sidebar.item
                            icon="book-open"
                            :href="route('catalog')"
                            :current="request()->routeIs('catalog')"
                            wire:navigate
                        >
                            {{ __('navigation.catalog') }}
                        </flux:sidebar.item>

                    @endif

                    {{-- Semua pengguna yang sudah login --}}
                    <flux:sidebar.item
                        icon="clipboard-document-list"
                        :href="route('loans')"
                        :current="request()->routeIs('loans')"
                        wire:navigate
                    >
                        {{ __('navigation.loans') }}
                    </flux:sidebar.item>

                @else

                    {{-- Guest hanya dapat melihat katalog --}}
                    <flux:sidebar.item
                        icon="book-open"
                        :href="route('catalog')"
                        :current="request()->routeIs('catalog')"
                        wire:navigate
                    >
                        {{ __('navigation.catalog') }}
                    </flux:sidebar.item>

                    {{-- Login --}}
                    <flux:sidebar.item
                        icon="arrow-right-end-on-rectangle"
                        :href="route('login')"
                        :current="request()->routeIs('login')"
                        wire:navigate
                    >
                        Login
                    </flux:sidebar.item>

                @endauth

            </flux:sidebar.group>
        </flux:sidebar.nav>

        <flux:spacer />

        {{-- Desktop User Menu --}}
        @auth
            <x-desktop-user-menu
                class="hidden lg:block"
                :name="auth()->user()->name"
            />
        @endauth

    </flux:sidebar>

    {{-- Mobile User Menu --}}
    @auth
        <flux:header class="lg:hidden">

            <flux:sidebar.toggle
                class="lg:hidden"
                icon="bars-2"
                inset="left"
            />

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

                                    <flux:heading class="truncate">
                                        {{ auth()->user()->name }}
                                    </flux:heading>

                                    <flux:text class="truncate">
                                        {{ auth()->user()->email }}
                                    </flux:text>

                                </div>

                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>

                        <flux:menu.item
                            :href="route('profile.edit')"
                            icon="cog"
                            wire:navigate
                        >
                            {{ __('navigation.settings') }}
                        </flux:menu.item>

                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    {{-- Logout --}}
                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf

                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('navigation.logout') }}
                        </flux:menu.item>
                    </form>

                </flux:menu>
            </flux:dropdown>
        </flux:header>
    @endauth

    {{ $slot }}

    @persist('toast')
        <flux:toast.group>
            <flux:toast />
        </flux:toast.group>
    @endpersist

    @fluxScripts

</body>
</html>
