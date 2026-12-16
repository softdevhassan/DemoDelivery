<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Dashboard' }} — Demo Delivery Logistics</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#3b82f6">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">

    <!-- Theme initialization script (prevents flash of unstyled theme) -->
    <script>
        (function() {
            const saved = localStorage.getItem('demodelivery_theme_mode') || localStorage.getItem('demodelivery_theme_mode') || 'system';
            const isDark = saved === 'dark' || (saved === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            if (isDark) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
            document.documentElement.setAttribute('data-theme-mode', saved);

            // Immediately apply saved accent color
            const savedAccent = localStorage.getItem('demodelivery_accent') || localStorage.getItem('demodelivery_accent');
            if (savedAccent) {
                document.documentElement.style.setProperty('--accent', savedAccent);
            }
        })();
    </script>
    <script>
        window.__BASE_URL__ = "{{ url('/') }}";
        window.appUrl = function(path) {
            return window.__BASE_URL__.replace(/\/+$/, '') + '/' + String(path || '').replace(/^\/+/, '');
        };
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    x-data="{
        sidebarOpen: false,
        themeMode: localStorage.getItem('demodelivery_theme_mode') || localStorage.getItem('demodelivery_theme_mode') || 'system',
        clock: '',
        dateStr: '',
        updateClock() {
            const now = new Date();
            this.clock = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
            this.dateStr = now.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
        },
        changeTheme(mode) {
            this.themeMode = mode;
            window.setThemeMode(mode);
        }
    }"
    x-init="updateClock(); setInterval(() => updateClock(), 1000)"
    class="h-full bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 font-sans antialiased overflow-hidden flex"
>
    <!-- Top YouTube-style Accent Loading Bar -->
    <div id="top-loading-bar" class="fixed top-0 left-0 h-[3px] bg-accent-500 z-[99999] pointer-events-none transition-all duration-200 ease-out opacity-0" style="width: 0%; background-color: var(--accent);"></div>

    <!-- Mobile Sidebar Backdrop -->
    <div
        x-show="sidebarOpen"
        @click="sidebarOpen = false"
        x-transition:enter="transition-opacity ease-linear duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-slate-900/60 dark:bg-slate-950/80 z-40 lg:hidden backdrop-blur-xs"
    ></div>

    <!-- Sidebar (100vh, fixed 3 zones) -->
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed lg:static inset-y-0 left-0 z-50 w-64 bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 flex flex-col shrink-0 transition-transform duration-200 ease-in-out"
    >
        <!-- Top Zone: Branding (Fixed) -->
        <div class="h-16 px-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between shrink-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                @php
                    $sidebarLogo = \App\Services\SettingService::get('company_logo');
                @endphp
                @if(!empty($sidebarLogo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($sidebarLogo))
                    <div class="w-9 h-9 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex items-center justify-center overflow-hidden shrink-0">
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($sidebarLogo) }}" alt="Logo" class="max-w-full max-h-full object-contain p-0.5">
                    </div>
                @else
                    <div class="w-9 h-9 rounded-xl bg-accent-500 flex items-center justify-center text-white font-bold text-lg shrink-0">
                        <i class="ri-truck-line"></i>
                    </div>
                @endif
                <div>
                    <span class="font-bold text-base tracking-tight text-slate-900 dark:text-slate-100 block leading-tight">DEMO DELIVERY</span>
                    <span class="text-[11px] font-medium text-slate-400 dark:text-slate-500 uppercase tracking-wider block">Demo Logistics</span>
                </div>
            </a>
            <button
                @click="sidebarOpen = false"
                class="lg:hidden text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
                aria-label="Close sidebar"
            >
                <i class="ri-close-line text-xl"></i>
            </button>
        </div>

        <!-- Middle Zone: Menu (Scrollable) -->
        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
            @php
                $dashboardItem = ['name' => 'Dashboard', 'route' => 'dashboard', 'url' => route('dashboard'), 'icon' => 'ri-dashboard-3-line'];

                $coreOpsNav = [
                    ['name' => 'Vouchers', 'route' => 'truck-arrivals.*', 'url' => route('truck-arrivals.index'), 'icon' => 'ri-inbox-archive-line', 'permission' => 'challans'],
                    ['name' => 'Bilties', 'route' => 'bilties.*', 'url' => route('bilties.index'), 'icon' => 'ri-file-text-line', 'permission' => 'bilties'],
                    ['name' => 'Vendors', 'route' => 'vendors.*', 'url' => route('vendors.index'), 'icon' => 'ri-truck-line', 'permission' => 'vendors'],
                    ['name' => 'Parties', 'route' => 'parties.*', 'url' => route('parties.index'), 'icon' => 'ri-contacts-book-line', 'permission' => 'parties'],
                    ['name' => 'Delivery Boys', 'route' => 'delivery-staff.*', 'url' => route('delivery-staff.index'), 'icon' => 'ri-e-bike-2-line', 'permission' => 'delivery_staff'],
                ];

                $accountsNav = [
                    ['name' => 'Chart of Accounts', 'route' => 'accounts.*', 'url' => route('accounts.index'), 'icon' => 'ri-node-tree', 'permission' => 'accounts'],
                    ['name' => 'Vendor Payouts', 'route' => 'vendors.payments.*', 'url' => route('vendors.payments.index'), 'icon' => 'ri-refund-2-line', 'permission' => 'vendors'],
                    ['name' => 'Expenses', 'route' => 'expenses.*', 'url' => route('expenses.index'), 'icon' => 'ri-hand-coin-line', 'permission' => 'expenses'],
                    ['name' => 'Staff Salaries', 'route' => 'salaries.*', 'url' => route('salaries.index'), 'icon' => 'ri-user-star-line', 'permission' => 'salaries'],
                    ['name' => 'Fund Transfers', 'route' => 'transfers.*', 'url' => route('transfers.index'), 'icon' => 'ri-swap-line', 'permission' => 'transfers'],
                    ['name' => 'Payment Methods', 'route' => 'payment-methods.*', 'url' => route('payment-methods.index'), 'icon' => 'ri-wallet-3-line', 'permission' => 'accounts'],
                ];

                $reportsNav = [
                    ['name' => 'Account Ledger', 'route' => 'reports.ledger', 'url' => route('reports.ledger'), 'icon' => 'ri-file-list-3-line', 'permission' => 'financial_reports'],
                    ['name' => 'Trial Balance', 'route' => 'reports.trial-balance', 'url' => route('reports.trial-balance'), 'icon' => 'ri-scales-3-line', 'permission' => 'financial_reports'],
                    ['name' => 'Profit & Loss', 'route' => 'reports.profit-loss', 'url' => route('reports.profit-loss'), 'icon' => 'ri-funds-line', 'permission' => 'financial_reports'],
                ];

                $systemNav = [
                    ['name' => 'Users', 'route' => 'users.*', 'url' => route('users.index'), 'icon' => 'ri-shield-user-line', 'admin_only' => true],
                    ['name' => 'Smart Alerts', 'route' => 'smart-alerts.*', 'url' => route('smart-alerts.index'), 'icon' => 'ri-notification-3-line', 'permission' => 'settings_backups'],
                    ['name' => 'WhatsApp Templates', 'route' => 'settings.whatsapp-templates', 'url' => route('settings.whatsapp-templates'), 'icon' => 'ri-whatsapp-line', 'permission' => 'settings_backups'],
                    ['name' => 'Backups', 'route' => 'backups.*', 'url' => route('backups.index'), 'icon' => 'ri-database-2-line', 'permission' => 'settings_backups'],
                    ['name' => 'Settings', 'route' => 'settings.index', 'url' => route('settings.index'), 'icon' => 'ri-settings-3-line', 'permission' => 'settings_backups'],
                ];

                $filterVisible = function ($items) {
                    return array_values(array_filter($items, function ($item) {
                        if (! empty($item['admin_only']) && ! (Auth::user() && Auth::user()->isAdmin())) {
                            return false;
                        }
                        if (isset($item['permission']) && ! (Auth::user() && Auth::user()->hasPermission($item['permission']))) {
                            return false;
                        }
                        return true;
                    }));
                };

                $visibleCoreOps = $filterVisible($coreOpsNav);
                $visibleAccounts = $filterVisible($accountsNav);
                $visibleReports = $filterVisible($reportsNav);
                $visibleSystem = $filterVisible($systemNav);

                $isDashboardActive = request()->routeIs($dashboardItem['route']);
            @endphp

            <a
                href="{{ $dashboardItem['url'] }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors border {{ $isDashboardActive ? 'bg-accent-500/10 border-accent-500/30 text-accent-600 dark:text-accent-400 font-semibold' : 'border-transparent text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100/60 dark:hover:bg-slate-800/60' }}"
            >
                <i class="{{ $dashboardItem['icon'] }} text-lg shrink-0 {{ $isDashboardActive ? 'text-accent-500' : 'text-slate-400 dark:text-slate-500' }}"></i>
                <span class="truncate">{{ $dashboardItem['name'] }}</span>
            </a>

            @if (count($visibleCoreOps) > 0)
                <div class="pt-4 pb-1.5 px-3 flex items-center justify-between">
                    <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Operations</span>
                    <i class="ri-truck-line text-xs text-slate-400"></i>
                </div>

                @foreach ($visibleCoreOps as $item)
                    @php
                        $isActive = request()->routeIs($item['route']);
                    @endphp
                    <a
                        href="{{ $item['url'] }}"
                        class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium transition-colors border {{ $isActive ? 'bg-accent-500/10 border-accent-500/30 text-accent-600 dark:text-accent-400 font-semibold' : 'border-transparent text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100/60 dark:hover:bg-slate-800/60' }}"
                    >
                        <i class="{{ $item['icon'] }} text-base shrink-0 {{ $isActive ? 'text-accent-500' : 'text-slate-400 dark:text-slate-500' }}"></i>
                        <span class="truncate">{{ $item['name'] }}</span>
                    </a>
                @endforeach
            @endif

            @if (count($visibleAccounts) > 0)
                <div class="pt-4 pb-1.5 px-3 flex items-center justify-between">
                    <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Accounting</span>
                    <i class="ri-bank-card-line text-xs text-slate-400"></i>
                </div>

                @foreach ($visibleAccounts as $item)
                    @php
                        $isActive = request()->routeIs($item['route']);
                    @endphp
                    <a
                        href="{{ $item['url'] }}"
                        class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium transition-colors border {{ $isActive ? 'bg-accent-500/10 border-accent-500/30 text-accent-600 dark:text-accent-400 font-semibold' : 'border-transparent text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100/60 dark:hover:bg-slate-800/60' }}"
                    >
                        <i class="{{ $item['icon'] }} text-base shrink-0 {{ $isActive ? 'text-accent-500' : 'text-slate-400 dark:text-slate-500' }}"></i>
                        <span class="truncate">{{ $item['name'] }}</span>
                    </a>
                @endforeach
            @endif

            @if (count($visibleReports) > 0)
                <div class="pt-4 pb-1.5 px-3 flex items-center justify-between">
                    <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Reports</span>
                    <i class="ri-pie-chart-line text-xs text-slate-400"></i>
                </div>

                @foreach ($visibleReports as $item)
                    @php
                        $isActive = request()->routeIs($item['route']);
                    @endphp
                    <a
                        href="{{ $item['url'] }}"
                        class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium transition-colors border {{ $isActive ? 'bg-accent-500/10 border-accent-500/30 text-accent-600 dark:text-accent-400 font-semibold' : 'border-transparent text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100/60 dark:hover:bg-slate-800/60' }}"
                    >
                        <i class="{{ $item['icon'] }} text-base shrink-0 {{ $isActive ? 'text-accent-500' : 'text-slate-400 dark:text-slate-500' }}"></i>
                        <span class="truncate">{{ $item['name'] }}</span>
                    </a>
                @endforeach
            @endif

            @if (count($visibleSystem) > 0)
                <div class="pt-4 pb-1.5 px-3 flex items-center justify-between">
                    <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">System</span>
                    <i class="ri-tools-line text-xs text-slate-400"></i>
                </div>

                @foreach ($visibleSystem as $item)
                    @php
                        $isActive = request()->routeIs($item['route']);
                    @endphp
                    <a
                        href="{{ $item['url'] }}"
                        class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-medium transition-colors border {{ $isActive ? 'bg-accent-500/10 border-accent-500/30 text-accent-600 dark:text-accent-400 font-semibold' : 'border-transparent text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100/60 dark:hover:bg-slate-800/60' }}"
                    >
                        <i class="{{ $item['icon'] }} text-base shrink-0 {{ $isActive ? 'text-accent-500' : 'text-slate-400 dark:text-slate-500' }}"></i>
                        <span class="truncate">{{ $item['name'] }}</span>
                    </a>
                @endforeach
            @endif
        </nav>

        <!-- Bottom Zone: User Profile & Quick Logout (Fixed) -->
        <div class="p-3 border-t border-slate-200 dark:border-slate-800 shrink-0">
            <div class="flex items-center justify-between p-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50">
                <a href="{{ route('profile') }}" class="flex items-center gap-2.5 min-w-0 flex-1 hover:opacity-85 transition-opacity" title="View Profile">
                    <div class="w-8 h-8 rounded-lg bg-accent-500/20 text-accent-500 border border-accent-500/30 flex items-center justify-center font-bold text-xs shrink-0">
                        {{ strtoupper(substr(Auth::user()->name ?? 'Admin', 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-slate-900 dark:text-slate-100 truncate">
                            {{ Auth::user()->name ?? 'Administrator' }}
                        </div>
                        <div class="text-[11px] text-slate-400 dark:text-slate-500 truncate">
                            {{ '@' . (Auth::user()->username ?? 'admin') }}
                        </div>
                    </div>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="shrink-0 ml-2">
                    @csrf
                    <button
                        type="submit"
                        class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-rose-500 hover:bg-rose-500/10 transition-colors"
                        title="Sign out"
                        aria-label="Sign out"
                    >
                        <i class="ri-logout-box-r-line text-sm"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Application Shell -->
    <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden relative">
        <!-- Topbar (Fixed Header) -->
        <header class="h-16 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 px-4 sm:px-6 flex items-center justify-between shrink-0 z-30">
            <!-- Left: Sidebar Toggle + Universal Search Trigger -->
            <div class="flex items-center gap-3">
                <button
                    @click="sidebarOpen = !sidebarOpen"
                    class="lg:hidden p-2 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 focus:outline-none"
                    aria-label="Toggle navigation"
                >
                    <i class="ri-menu-line text-lg"></i>
                </button>

                <!-- Universal Search (Ctrl+K trigger) -->
                <button
                    @click="$dispatch('open-search-modal')"
                    onclick="if (window.openSearchModal) window.openSearchModal();"
                    type="button"
                    class="flex items-center gap-2.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 hover:border-accent-500/50 hover:text-slate-700 dark:hover:text-slate-200 transition-colors text-xs cursor-pointer"
                >
                    <i class="ri-search-line text-sm text-slate-400"></i>
                    <span class="hidden sm:inline">Search anything...</span>
                    <kbd class="px-1.5 py-0.5 text-[10px] font-semibold bg-white dark:bg-slate-700 border border-slate-200 dark:border-slate-600 rounded text-slate-400 dark:text-slate-300">Ctrl K</kbd>
                </button>
            </div>

            <!-- Right: Action CTA, Live Clock, Theme Toggle & User Info -->
            <div class="flex items-center gap-2.5 sm:gap-4">
                <!-- Live Clock with AM/PM & Date -->
                <div class="hidden md:flex flex-col text-right pr-2 border-r border-slate-200 dark:border-slate-800">
                    <span class="text-xs font-semibold font-mono tracking-wider text-slate-900 dark:text-slate-100" x-text="clock"></span>
                    <span class="text-[10px] text-slate-400 dark:text-slate-500" x-text="dateStr"></span>
                </div>

                <!-- Quick "+ New Voucher" CTA -->
                @if (Auth::user()?->hasPermission('challans'))
                    <a
                        href="{{ route('truck-arrivals.create') }}"
                        class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-medium text-xs transition-colors border border-transparent"
                    >
                        <i class="ri-add-line text-sm"></i>
                        <span>New Voucher</span>
                    </a>
                @endif

                <!-- Theme Switcher Dropdown (Balanced rounded square) -->
                @php
                    $smartAlerts = Auth::user() ? \App\Services\SmartAlertService::unreadFor(Auth::user()) : collect();
                    $smartAlertUnreadCount = Auth::user() ? \App\Models\SmartAlert::where('user_id', Auth::id())->whereNull('read_at')->count() : 0;
                @endphp
                <div x-data="{ alertsOpen: false }" class="relative">
                    <button @click="alertsOpen = !alertsOpen" type="button" class="relative w-9 h-9 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center" aria-label="Smart Alerts"><i class="ri-notification-3-line text-base"></i>@if($smartAlertUnreadCount > 0)<span class="absolute -top-1 -right-1 min-w-4 h-4 px-1 rounded-full bg-rose-500 text-white text-[9px] font-bold flex items-center justify-center">{{ $smartAlertUnreadCount > 99 ? '99+' : $smartAlertUnreadCount }}</span>@endif</button>
                    <div x-show="alertsOpen" @click.outside="alertsOpen = false" class="absolute right-0 mt-2 w-80 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xl z-50 overflow-hidden" style="display:none">
                        <div class="px-4 py-3 flex justify-between items-center border-b border-slate-200 dark:border-slate-800"><span class="font-semibold text-sm">Smart Alerts</span><a href="{{ route('smart-alerts.index') }}" class="text-[11px] text-accent-500">View all</a></div>
                        @forelse($smartAlerts as $alert)
                            <a href="{{ route('smart-alerts.read', $alert) }}" class="block px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-800 border-b border-slate-100 dark:border-slate-800"><div class="flex gap-2"><i class="ri-alert-line text-amber-500"></i><div><p class="text-xs font-semibold">{{ $alert->title }}</p><p class="text-[11px] text-slate-500 mt-0.5">{{ $alert->message }}</p></div></div></a>
                        @empty
                            <div class="px-4 py-6 text-center text-xs text-slate-500">No unread alerts</div>
                        @endforelse
                        @if ($smartAlertUnreadCount > 0)
                            <form method="POST" action="{{ route('smart-alerts.read-all') }}" class="px-4 py-2">@csrf<button class="text-[11px] text-slate-500 hover:text-accent-500">Mark all as read</button></form>
                        @endif
                    </div>
                </div>

                <!-- Theme Switcher Dropdown (Balanced rounded square) -->
                <div x-data="{ open: false }" class="relative">
                    <button
                        @click="open = !open"
                        type="button"
                        class="w-9 h-9 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center transition-colors focus:outline-none"
                        aria-label="Toggle theme"
                    >
                        <i :class="{
                            'ri-computer-line': themeMode === 'system',
                            'ri-sun-line': themeMode === 'light',
                            'ri-moon-line': themeMode === 'dark'
                        }" class="text-base"></i>
                    </button>

                    <div
                        x-show="open"
                        @click.outside="open = false"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        class="absolute right-0 mt-2 w-36 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl py-1 z-50 text-xs"
                        style="display: none;"
                    >
                        <button
                            type="button"
                            @click="changeTheme('system'); open = false"
                            class="w-full flex items-center gap-2 px-3 py-2 hover:bg-slate-50 dark:hover:bg-slate-800 text-left"
                            :class="themeMode === 'system' ? 'text-accent-500 font-medium' : 'text-slate-700 dark:text-slate-300'"
                        >
                            <i class="ri-computer-line text-sm"></i>
                            <span>Device default</span>
                        </button>
                        <button
                            type="button"
                            @click="changeTheme('light'); open = false"
                            class="w-full flex items-center gap-2 px-3 py-2 hover:bg-slate-50 dark:hover:bg-slate-800 text-left"
                            :class="themeMode === 'light' ? 'text-accent-500 font-medium' : 'text-slate-700 dark:text-slate-300'"
                        >
                            <i class="ri-sun-line text-sm"></i>
                            <span>Light mode</span>
                        </button>
                        <button
                            type="button"
                            @click="changeTheme('dark'); open = false"
                            class="w-full flex items-center gap-2 px-3 py-2 hover:bg-slate-50 dark:hover:bg-slate-800 text-left"
                            :class="themeMode === 'dark' ? 'text-accent-500 font-medium' : 'text-slate-700 dark:text-slate-300'"
                        >
                            <i class="ri-moon-line text-sm"></i>
                            <span>Dark mode</span>
                        </button>
                    </div>
                </div>

                <!-- User Dropdown Menu (Circular Avatar Button) -->
                <div x-data="{ userMenuOpen: false }" class="relative">
                    <button
                        @click="userMenuOpen = !userMenuOpen"
                        type="button"
                        class="w-9 h-9 rounded-full bg-accent-500/20 hover:bg-accent-500/30 text-accent-500 border border-accent-500/40 flex items-center justify-center font-bold text-xs transition-colors focus:outline-none cursor-pointer"
                        aria-label="User menu"
                    >
                        {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}
                    </button>

                    <div
                        x-show="userMenuOpen"
                        @click.outside="userMenuOpen = false"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        class="absolute right-0 mt-2 w-48 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl py-1.5 z-50 text-xs"
                        style="display: none;"
                    >
                        <!-- Name & Username in Dropdown Header -->
                        <div class="px-3.5 py-2.5 border-b border-slate-100 dark:border-slate-800">
                            <p class="font-semibold text-slate-900 dark:text-slate-100 leading-tight">{{ Auth::user()->name ?? 'Administrator' }}</p>
                            <p class="text-slate-400 dark:text-slate-400 text-[11px] leading-normal font-mono mt-0.5">{{ '@' . (Auth::user()->username ?? 'admin') }}</p>
                        </div>

                        <!-- Options: Profile, Settings (if permitted), Logout -->
                        <div class="py-1">
                            <a href="{{ route('profile') }}" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs transition-colors">
                                <i class="ri-user-line text-sm text-slate-400"></i>
                                <span>Profile</span>
                            </a>
                            @if (Auth::user()?->hasPermission('settings_backups'))
                                <a href="{{ Route::has('settings') ? route('settings') : route('settings.index') }}" class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs transition-colors">
                                    <i class="ri-settings-3-line text-sm text-slate-400"></i>
                                    <span>Settings</span>
                                </a>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 dark:border-slate-800 pt-1">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-rose-600 dark:text-rose-400 hover:bg-rose-500/10 text-left text-xs transition-colors cursor-pointer">
                                <i class="ri-logout-box-r-line text-sm"></i>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- Toast Notifications Stack (top-right of content area) -->
        <x-toast />

        <!-- Main Scrollable Content Area -->
        <main class="flex-1 overflow-y-auto px-4 sm:px-6 lg:px-8 py-6 relative">
            <div class="w-full space-y-6">
                <!-- Page Header (Optional Slot) -->
                @if (isset($header))
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/60 dark:border-slate-800/60">
                        {!! $header !!}
                    </div>
                @endif

                <!-- Content Slot -->
                {!! $slot !!}

                <!-- Fixed Footer Credit Line (Section 11 of design-system) -->
                <footer class="pt-8 pb-4 border-t border-slate-200 dark:border-slate-800 text-center text-xs text-slate-400 dark:text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2">
                    <div>
                        © {{ date('Y') }} <strong class="text-slate-600 dark:text-slate-400 font-semibold">DEMO DELIVERY LOGISTICS</strong> — Stadium Road near NADRA Office, 40 Feet Road
                    </div>
                    <div>
                        Built with <i class="ri-heart-fill text-rose-500"></i> by
                        <a href="https://upsoltech.com" rel="noopener" class="font-medium text-accent-500 hover:underline">Upsol Technologies</a>
                    </div>
                </footer>
            </div>
        </main>
    </div>

    <!-- Universal Search Modal Dialog -->
    <x-search-modal />

    <!-- Universal In-Page Iframe Print Modal Dialog -->
    <x-print-modal />

</body>
</html>
