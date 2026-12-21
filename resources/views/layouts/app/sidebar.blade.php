<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-white dark:bg-zinc-800">

    @php
    if (in_array(request('layout'), ['sidebar', 'navbar'])) {
    session(['layout' => request('layout')]);
    }

    $isNavbar = session('layout', 'sidebar') === 'navbar';
    $role = auth()->user()?->role;
    $staff = in_array($role, ['admin', 'petugas']);
    $admin = $role === 'admin';

    // [route, icon, label, tampil?]
    $menus = array_filter([
        ['dashboard', 'home', __('navigation.dashboard'), $staff],
        ['categories', 'tag', __('navigation.categories'), $staff],
        ['books', 'book-open', __('navigation.books'), $staff],

        ['users', 'users', __('navigation.users'), $admin],
        ['members', 'user-plus', 'Anggota', $role === 'petugas'],

        ['reports', 'document-chart-bar', __('navigation.reports'), $admin],
        ['analytics', 'chart-bar', 'Analitik', $admin],
        ['activity-logs', 'clock', __('navigation.activity logs'), $admin],
        ['catalog', 'book-open', __('navigation.catalog'), ! $role || $role === 'member'],
        ['loans', 'clipboard-document-list', __('navigation.loans'), (bool) $role],
        ['login', 'arrow-right-end-on-rectangle', 'Login', ! $role],
    ], fn ($menu) => $menu[3]);

    $homeUrl = auth()->check() ? route('dashboard') : route('catalog');
    $switchUrl = request()->fullUrlWithQuery(['layout' => $isNavbar ? 'sidebar' : 'navbar']);
    $switchIcon = $isNavbar ? 'view-columns' : 'bars-3';
    $switchTitle = $isNavbar ? 'Mode Sidebar' : 'Mode Navbar';
    @endphp
    <style>
        @media (min-width: 1024px) {
            @if ($isNavbar)
                [data-flux-sidebar] { display: none !important; }
            @else
                [data-flux-header] { display: none !important; }
            @endif
        }
    </style>

    {{-- Sidebar: di mode navbar hanya muncul di HP --}}
    <flux:sidebar sticky collapsible="mobile"
        class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 {{ $isNavbar ? 'lg:!hidden' : '' }}">

        <flux:sidebar.header>
            <x-app-logo :sidebar="true" :href="$homeUrl" />

            {{-- Tombol switch di samping logo --}}
            <flux:button :href="$switchUrl" :icon="$switchIcon" variant="ghost" size="sm" class="max-lg:hidden"
                :title="$switchTitle" :aria-label="$switchTitle" />

            <flux:sidebar.collapse class="lg:hidden" />
        </flux:sidebar.header>

        <flux:sidebar.nav>
            <livewire:language-switcher />

            <flux:sidebar.group :heading="__('navigation.platform')" class="grid">
                @foreach ($menus as [$route, $icon, $label])
                <flux:sidebar.item :icon="$icon" :href="route($route)" :current="request()->routeIs($route)"
                    wire:navigate>
                    {{ $label }}
                </flux:sidebar.item>
                @endforeach
            </flux:sidebar.group>
        </flux:sidebar.nav>

        <flux:spacer />

        @auth
        <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        @endauth
    </flux:sidebar>

    {{-- Header: navbar di desktop, tombol menu di HP --}}
    <flux:header class="border-b border-zinc-200 dark:border-zinc-700 {{ $isNavbar ? '' : 'lg:!hidden' }}">

        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

        @if ($isNavbar)
        <div class="flex items-center gap-2 max-lg:hidden">
            <x-app-logo :href="$homeUrl" />

            <flux:button :href="$switchUrl" :icon="$switchIcon" variant="ghost" size="sm" :title="$switchTitle"
                :aria-label="$switchTitle" />
        </div>

        <flux:navbar class="max-lg:hidden">
            @foreach ($menus as [$route, $icon, $label])
            <flux:navbar.item :href="route($route)" :current="request()->routeIs($route)" wire:navigate>
                {{ $label }}
            </flux:navbar.item>
            @endforeach
        </flux:navbar>
        @endif

        <flux:spacer />

        @if ($isNavbar)
        <div class="max-lg:hidden">
            <livewire:language-switcher key="language-navbar" />
        </div>
        @endif

        @auth
        <flux:dropdown position="bottom" align="end">
            <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />

            <flux:menu>
                <div class="px-2 py-1.5">
                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                </div>

                <flux:menu.separator />

                <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                    {{ __('navigation.settings') }}
                </flux:menu.item>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf

                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle"
                        class="w-full cursor-pointer" data-test="logout-button">
                        {{ __('navigation.logout') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
        @endauth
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
