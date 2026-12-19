<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="{
    darkMode: $persist(false).as('admin_dark_mode'),
    sidebarOpen: false,
    sidebarCollapsed: $persist(false).as('admin_sidebar_collapsed'),
}" :class="{ 'dark': darkMode }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Admin Panel') — {{ config('app.name') }}</title>
    <script>
        if (localStorage.getItem('admin_dark_mode') === 'true') {
            document.documentElement.classList.add('dark');
        }
    </script>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="min-h-screen bg-zinc-50 font-sans text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
    @php
        $admin = auth('admin')->user();
    @endphp

    <div class="flex min-h-screen">
        {{-- Mobile Sidebar Backdrop --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-zinc-950/50 backdrop-blur-xs lg:hidden"
        ></div>

        {{-- Sidebar --}}
        <aside
            :class="[
                sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                sidebarCollapsed ? 'lg:w-[72px]' : 'lg:w-64'
            ]"
            class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-zinc-200/80 bg-white transition-all duration-200 dark:border-zinc-800 dark:bg-zinc-900 lg:static"
        >
            {{-- Brand Header --}}
            <div class="flex h-16 items-center justify-between border-b border-zinc-200/80 px-4 dark:border-zinc-800">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 overflow-hidden">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-zinc-950 text-xs font-bold tracking-tight text-white dark:bg-white dark:text-zinc-950">
                        EC
                    </span>
                    <div x-show="!sidebarCollapsed" x-transition.opacity class="truncate">
                        <div class="truncate text-sm font-semibold tracking-tight text-zinc-950 dark:text-white">{{ config('app.name') }}</div>
                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Admin Console</div>
                    </div>
                </a>

                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="rounded-md p-1.5 text-zinc-500 hover:bg-zinc-100 dark:hover:bg-zinc-800 lg:hidden"
                    aria-label="Close sidebar"
                >
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>

            {{-- Navigation --}}
            <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4" aria-label="Admin navigation">
                <div class="space-y-1">
                    <p x-show="!sidebarCollapsed" class="px-3 text-[11px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">
                        Overview
                    </p>
                    @if ($admin?->can('dashboard.view'))
                        <x-admin.nav-item
                            :href="route('admin.dashboard')"
                            icon="layout-dashboard"
                            :active="request()->routeIs('admin.dashboard')"
                        >
                            Dashboard
                        </x-admin.nav-item>
                    @endif
                </div>

                @if ($admin?->canAny(['products.view', 'categories.view', 'brands.view', 'attributes.view']))
                    <div class="space-y-1">
                        <p x-show="!sidebarCollapsed" class="px-3 text-[11px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">
                            Catalog
                        </p>

                        @if ($admin?->can('products.view'))
                            <x-admin.nav-item
                                :href="route('admin.products.index')"
                                icon="package"
                                :active="request()->routeIs('admin.products.*')"
                            >
                                Products
                            </x-admin.nav-item>
                        @endif

                        @if ($admin?->can('categories.view'))
                            <x-admin.nav-item
                                :href="route('admin.categories.index')"
                                icon="folder-tree"
                                :active="request()->routeIs('admin.categories.*')"
                            >
                                Categories
                            </x-admin.nav-item>
                        @endif

                        @if ($admin?->can('brands.view'))
                            <x-admin.nav-item
                                :href="route('admin.brands.index')"
                                icon="tags"
                                :active="request()->routeIs('admin.brands.*')"
                            >
                                Brands
                            </x-admin.nav-item>
                        @endif

                        @if ($admin?->can('attributes.view'))
                            <x-admin.nav-item
                                :href="route('admin.attributes.index')"
                                icon="sliders-horizontal"
                                :active="request()->routeIs('admin.attributes.*')"
                            >
                                Attributes
                            </x-admin.nav-item>
                        @endif
                    </div>
                @endif

                @if ($admin?->can('inventory.view'))
                    <div class="space-y-1">
                        <p x-show="!sidebarCollapsed" class="px-3 text-[11px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">
                            Inventory
                        </p>

                        <x-admin.nav-item
                            :href="route('admin.inventory.index')"
                            icon="boxes"
                            :active="request()->routeIs('admin.inventory.index')"
                        >
                            Stock Overview
                        </x-admin.nav-item>

                        <x-admin.nav-item
                            :href="route('admin.inventory.movements')"
                            icon="arrow-down-up"
                            :active="request()->routeIs('admin.inventory.movements')"
                        >
                            Stock Ledger
                        </x-admin.nav-item>
                    </div>
                @endif

                @if ($admin?->can('customers.view'))
                    <div class="space-y-1">
                        <p x-show="!sidebarCollapsed" class="px-3 text-[11px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">
                            Customers
                        </p>

                        <x-admin.nav-item
                            :href="route('admin.customers.index')"
                            icon="users"
                            :active="request()->routeIs('admin.customers.*')"
                        >
                            All Customers
                        </x-admin.nav-item>
                    </div>
                @endif

                @if ($admin?->canAny(['banners.manage', 'pages.manage']))
                    @php
                        $cmsActive = request()->routeIs('admin.banners.*', 'admin.cms.*');
                    @endphp
                    <div class="space-y-1" x-data="{ cmsOpen: {{ $cmsActive ? 'true' : 'false' }} }">
                        <p x-show="!sidebarCollapsed" class="px-3 text-[11px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">
                            Content
                        </p>

                        <button
                            type="button"
                            @click="cmsOpen = !cmsOpen; if (sidebarCollapsed) sidebarCollapsed = false"
                            :aria-expanded="cmsOpen"
                            @class([
                                'group flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                'bg-zinc-900 text-white dark:bg-white dark:text-zinc-950' => $cmsActive,
                                'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-zinc-800/80 dark:hover:text-white' => ! $cmsActive,
                            ])
                        >
                            <span class="flex items-center gap-3 overflow-hidden">
                                <i data-lucide="layout-template" class="h-4 w-4 shrink-0"></i>
                                <span x-show="!sidebarCollapsed" class="truncate">Website CMS</span>
                            </span>
                            <i
                                x-show="!sidebarCollapsed"
                                data-lucide="chevron-down"
                                class="h-3.5 w-3.5 shrink-0 transition-transform duration-200"
                                :class="cmsOpen && 'rotate-180'"
                            ></i>
                        </button>

                        <div
                            x-show="cmsOpen && !sidebarCollapsed"
                            x-collapse
                            class="ml-3.5 space-y-0.5 border-l border-zinc-200 pl-3 dark:border-zinc-800"
                        >
                            @if ($admin?->can('banners.manage'))
                                <a
                                    href="{{ route('admin.banners.index') }}"
                                    @class([
                                        'flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-[13px] font-medium transition-colors',
                                        'bg-zinc-100 text-zinc-950 dark:bg-zinc-800 dark:text-white' => request()->routeIs('admin.banners.*'),
                                        'text-zinc-600 hover:bg-zinc-100/80 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-zinc-800/60 dark:hover:text-white' => ! request()->routeIs('admin.banners.*'),
                                    ])
                                >
                                    <i data-lucide="image" class="h-3.5 w-3.5 shrink-0"></i>
                                    <span>Banners &amp; Sliders</span>
                                </a>
                            @endif

                            @if ($admin?->can('pages.manage'))
                                <a
                                    href="{{ route('admin.cms.header') }}"
                                    @class([
                                        'flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-[13px] font-medium transition-colors',
                                        'bg-zinc-100 text-zinc-950 dark:bg-zinc-800 dark:text-white' => request()->routeIs('admin.cms.header*'),
                                        'text-zinc-600 hover:bg-zinc-100/80 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-zinc-800/60 dark:hover:text-white' => ! request()->routeIs('admin.cms.header*'),
                                    ])
                                >
                                    <i data-lucide="panel-top" class="h-3.5 w-3.5 shrink-0"></i>
                                    <span>Header &amp; Nav</span>
                                </a>

                                <a
                                    href="{{ route('admin.cms.footer') }}"
                                    @class([
                                        'flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-[13px] font-medium transition-colors',
                                        'bg-zinc-100 text-zinc-950 dark:bg-zinc-800 dark:text-white' => request()->routeIs('admin.cms.footer*'),
                                        'text-zinc-600 hover:bg-zinc-100/80 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-zinc-800/60 dark:hover:text-white' => ! request()->routeIs('admin.cms.footer*'),
                                    ])
                                >
                                    <i data-lucide="panel-bottom" class="h-3.5 w-3.5 shrink-0"></i>
                                    <span>Footer &amp; Social</span>
                                </a>

                                <a
                                    href="{{ route('admin.cms.homepage') }}"
                                    @class([
                                        'flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-[13px] font-medium transition-colors',
                                        'bg-zinc-100 text-zinc-950 dark:bg-zinc-800 dark:text-white' => request()->routeIs('admin.cms.homepage*'),
                                        'text-zinc-600 hover:bg-zinc-100/80 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-zinc-800/60 dark:hover:text-white' => ! request()->routeIs('admin.cms.homepage*'),
                                    ])
                                >
                                    <i data-lucide="layout-grid" class="h-3.5 w-3.5 shrink-0"></i>
                                    <span>Homepage &amp; About</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                @if ($admin?->canAny(['orders.view', 'payments.view', 'couriers.view', 'coupons.manage', 'reports.view', 'reviews.moderate']))
                    <div class="space-y-1">
                        <p x-show="!sidebarCollapsed" class="px-3 text-[11px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">
                            Sales &amp; Fulfillment
                        </p>

                        @if ($admin?->can('orders.view'))
                            <x-admin.nav-item
                                :href="route('admin.orders.index')"
                                icon="shopping-cart"
                                :active="request()->routeIs('admin.orders.*')"
                            >
                                Orders
                            </x-admin.nav-item>
                        @endif

                        @if ($admin?->can('payments.view'))
                            <x-admin.nav-item
                                :href="route('admin.payments.index')"
                                icon="credit-card"
                                :active="request()->routeIs('admin.payments.*')"
                            >
                                Payments
                            </x-admin.nav-item>
                        @endif

                        @if ($admin?->can('reports.view'))
                            <x-admin.nav-item
                                :href="route('admin.reports.index')"
                                icon="bar-chart-3"
                                :active="request()->routeIs('admin.reports.*')"
                            >
                                Sales Report
                            </x-admin.nav-item>
                        @endif

                        @if ($admin?->can('reviews.moderate'))
                            <x-admin.nav-item
                                :href="route('admin.reviews.index')"
                                icon="star"
                                :active="request()->routeIs('admin.reviews.*')"
                            >
                                Reviews
                            </x-admin.nav-item>
                        @endif

                        @if ($admin?->can('coupons.manage'))
                            <x-admin.nav-item
                                :href="route('admin.coupons.index')"
                                icon="ticket"
                                :active="request()->routeIs('admin.coupons.*')"
                            >
                                Coupons
                            </x-admin.nav-item>
                        @endif

                        @if ($admin?->can('couriers.view'))
                            <x-admin.nav-item
                                :href="route('admin.couriers.index')"
                                icon="truck"
                                :active="request()->routeIs('admin.couriers.*')"
                            >
                                Couriers
                            </x-admin.nav-item>
                        @endif
                    </div>
                @endif

                <div class="space-y-1">
                    <p x-show="!sidebarCollapsed" class="px-3 text-[11px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">
                        System &amp; Access
                    </p>

                    @if ($admin?->can('roles.view'))
                        <x-admin.nav-item
                            :href="route('admin.roles.index')"
                            icon="shield-check"
                            :active="request()->routeIs('admin.roles.*')"
                        >
                            Roles &amp; Permissions
                        </x-admin.nav-item>
                    @endif

                    @if ($admin?->can('activity_logs.view'))
                        <x-admin.nav-item
                            :href="route('admin.activity-logs.index')"
                            icon="activity"
                            :active="request()->routeIs('admin.activity-logs.*')"
                        >
                            Activity Logs
                        </x-admin.nav-item>
                    @endif

                    @if ($admin?->can('settings.view'))
                        <x-admin.nav-item
                            :href="route('admin.settings.index')"
                            icon="settings"
                            :active="request()->routeIs('admin.settings.*')"
                        >
                            Settings
                        </x-admin.nav-item>
                    @endif
                </div>
            </nav>

            {{-- Collapse Toggle (Desktop) --}}
            <div class="hidden border-t border-zinc-200/80 p-3 dark:border-zinc-800 lg:block">
                <button
                    type="button"
                    @click="sidebarCollapsed = !sidebarCollapsed"
                    class="flex w-full items-center justify-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-zinc-500 transition-colors hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100"
                >
                    <i x-show="!sidebarCollapsed" data-lucide="chevron-left" class="h-4 w-4"></i>
                    <i x-show="sidebarCollapsed" x-cloak data-lucide="chevron-right" class="h-4 w-4"></i>
                    <span x-show="!sidebarCollapsed">Collapse sidebar</span>
                </button>
            </div>
        </aside>

        {{-- Main Content Column --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Topbar --}}
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-zinc-200/80 bg-white/90 px-4 backdrop-blur-sm dark:border-zinc-800 dark:bg-zinc-900/90 sm:px-6">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="rounded-lg p-2 text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800 lg:hidden"
                        aria-label="Open sidebar"
                    >
                        <i data-lucide="menu" class="h-5 w-5"></i>
                    </button>
                    <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                        @yield('breadcrumb', 'Dashboard')
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    {{-- Pending Order Notifications --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                        <button
                            type="button"
                            @click="open = !open"
                            class="relative flex h-9 w-9 items-center justify-center rounded-lg border border-zinc-200/80 text-zinc-600 transition-colors hover:bg-zinc-100 dark:border-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-800"
                            aria-label="Pending order notifications"
                        >
                            <i data-lucide="bell" class="h-4 w-4"></i>
                            @if (($pendingOrdersCount ?? 0) > 0)
                                <span class="absolute -right-1 -top-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold leading-none text-white">
                                    {{ $pendingOrdersCount > 99 ? '99+' : $pendingOrdersCount }}
                                </span>
                            @endif
                        </button>

                        <div
                            x-show="open"
                            x-cloak
                            x-transition
                            class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-lg dark:border-zinc-800 dark:bg-zinc-900"
                        >
                            <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-3 dark:border-zinc-800">
                                <span class="text-xs font-semibold text-zinc-950 dark:text-white">Pending Orders</span>
                                <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">
                                    {{ $pendingOrdersCount ?? 0 }} new
                                </span>
                            </div>

                            <div class="max-h-72 divide-y divide-zinc-100 overflow-y-auto dark:divide-zinc-800">
                                @forelse ($pendingOrdersList ?? [] as $pendingOrder)
                                    <a
                                        href="{{ route('admin.orders.show', $pendingOrder) }}"
                                        class="flex items-start justify-between gap-3 px-4 py-3 transition-colors hover:bg-zinc-50 dark:hover:bg-zinc-800/60"
                                    >
                                        <div class="min-w-0">
                                            <p class="font-mono text-xs font-semibold text-zinc-950 dark:text-white">
                                                {{ $pendingOrder->order_number }}
                                            </p>
                                            <p class="mt-0.5 truncate text-xs text-zinc-500 dark:text-zinc-400">
                                                {{ $pendingOrder->customer_name }}
                                            </p>
                                        </div>
                                        <div class="shrink-0 text-right">
                                            <p class="text-xs font-semibold tabular-nums text-zinc-950 dark:text-white">
                                                ৳{{ number_format((float) $pendingOrder->grand_total, 0) }}
                                            </p>
                                            <p class="mt-0.5 text-[10px] text-zinc-400">
                                                {{ $pendingOrder->placed_at?->diffForHumans() }}
                                            </p>
                                        </div>
                                    </a>
                                @empty
                                    <div class="px-4 py-6 text-center text-xs text-zinc-500 dark:text-zinc-400">
                                        No pending orders right now.
                                    </div>
                                @endforelse
                            </div>

                            <a
                                href="{{ route('admin.orders.index', ['status' => 'pending']) }}"
                                class="block border-t border-zinc-100 bg-zinc-50/70 px-4 py-2.5 text-center text-xs font-semibold text-zinc-700 transition-colors hover:bg-zinc-100 dark:border-zinc-800 dark:bg-zinc-950/40 dark:text-zinc-300 dark:hover:bg-zinc-800"
                            >
                                View all pending orders →
                            </a>
                        </div>
                    </div>

                    {{-- Light/Dark Toggle --}}
                    <button
                        type="button"
                        @click="darkMode = !darkMode"
                        class="flex h-9 w-9 items-center justify-center rounded-lg border border-zinc-200/80 text-zinc-600 transition-colors hover:bg-zinc-100 dark:border-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-800"
                        aria-label="Toggle color theme"
                    >
                        <i x-show="!darkMode" data-lucide="moon" class="h-4 w-4"></i>
                        <i x-show="darkMode" x-cloak data-lucide="sun" class="h-4 w-4"></i>
                    </button>

                    {{-- Admin User Menu --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button
                            type="button"
                            @click="open = !open"
                            class="flex items-center gap-2.5 rounded-lg border border-zinc-200/80 px-2.5 py-1.5 text-sm transition-colors hover:bg-zinc-100 dark:border-zinc-800 dark:hover:bg-zinc-800"
                        >
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-zinc-900 text-xs font-semibold text-white dark:bg-zinc-100 dark:text-zinc-900">
                                {{ strtoupper(substr((string) $admin?->name, 0, 1)) }}
                            </span>
                            <span class="hidden max-w-[140px] truncate font-medium text-zinc-800 dark:text-zinc-200 sm:inline">
                                {{ $admin?->name }}
                            </span>
                            <i data-lucide="chevron-down" class="h-3.5 w-3.5 text-zinc-400"></i>
                        </button>

                        <div
                            x-show="open"
                            x-cloak
                            x-transition
                            class="absolute right-0 mt-2 w-56 rounded-xl border border-zinc-200 bg-white p-1.5 shadow-lg dark:border-zinc-800 dark:bg-zinc-900"
                        >
                            <div class="border-b border-zinc-100 px-3 py-2 dark:border-zinc-800">
                                <p class="truncate text-xs font-semibold text-zinc-900 dark:text-white">{{ $admin?->name }}</p>
                                <p class="truncate text-[11px] text-zinc-500 dark:text-zinc-400">{{ $admin?->email }}</p>
                            </div>
                            <form method="POST" action="{{ route('admin.logout') }}" class="mt-1">
                                @csrf
                                <button
                                    type="submit"
                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-medium text-rose-600 transition-colors hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40"
                                >
                                    <i data-lucide="log-out" class="h-3.5 w-3.5"></i>
                                    Sign out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Page Body --}}
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <div class="mx-auto max-w-7xl">
                    @if (session('status'))
                        <x-admin.alert type="success" class="mb-6">{{ session('status') }}</x-admin.alert>
                    @endif

                    @if ($errors->any())
                        <x-admin.alert type="error" class="mb-6">
                            <ul class="list-disc pl-4 space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-admin.alert>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>
</body>
</html>

