<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Sign In' }} — Demo Delivery Logistics</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#3b82f6">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">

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
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    x-data="{
        themeMode: localStorage.getItem('demodelivery_theme_mode') || localStorage.getItem('demodelivery_theme_mode') || 'system',
        changeTheme(mode) {
            this.themeMode = mode;
            localStorage.setItem('demodelivery_theme_mode', mode);
            window.setThemeMode(mode);
        }
    }"
    class="min-h-screen w-full overflow-x-hidden bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 font-sans antialiased flex flex-col lg:grid lg:grid-cols-12"
>
    <!-- Global Toast Component -->
    <x-toast />

    <!-- Left Brand Showcase Panel (Desktop) -->
    <div class="hidden lg:flex lg:col-span-5 flex-col justify-between p-10 xl:p-14 bg-slate-50 dark:bg-slate-900/50 border-r border-slate-200 dark:border-slate-800">
        <!-- Top Brand -->
        <div class="flex items-center gap-3">
            @php
                $authLogo = \App\Services\SettingService::get('company_logo');
            @endphp
            @if(!empty($authLogo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($authLogo))
                <div class="w-11 h-11 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex items-center justify-center overflow-hidden shrink-0">
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($authLogo) }}" alt="Company Logo" class="max-w-full max-h-full object-contain p-1">
                </div>
            @else
                <div class="w-11 h-11 rounded-xl border border-accent-500/30 bg-accent-500/10 text-accent-600 dark:text-accent-400 flex items-center justify-center text-xl shrink-0">
                    <i class="ri-truck-line"></i>
                </div>
            @endif
            <div>
                <h1 class="text-base font-bold tracking-tight text-slate-900 dark:text-white leading-tight">
                    Demo Delivery
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Logistics Software Demo
                </p>
            </div>
        </div>

        <!-- Middle Value Proposition -->
        <div class="space-y-6 my-auto py-8">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-accent-500/25 bg-accent-500/10 text-accent-600 dark:text-accent-400 text-xs font-semibold mb-4">
                    <i class="ri-shield-check-line"></i>
                    <span>Operations & Accounting Portal</span>
                </span>
                <h2 class="text-2xl xl:text-3xl font-bold tracking-tight text-slate-900 dark:text-white leading-snug">
                    Manage cargo manifests, bilties, and ledgers in one place.
                </h2>
                <p class="mt-2.5 text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                    Built for fast inward voucher entry, consignment tracking, delivery dispatch, and real-time double-entry cash reconciliation.
                </p>
            </div>

            <div class="space-y-2.5">
                <div class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                    <div class="w-8 h-8 rounded-lg bg-accent-500/10 text-accent-600 dark:text-accent-400 flex items-center justify-center shrink-0">
                        <i class="ri-inbox-archive-line text-base"></i>
                    </div>
                    <div class="text-xs">
                        <p class="font-semibold text-slate-900 dark:text-slate-100">Inward Truck Vouchers</p>
                        <p class="text-slate-500 dark:text-slate-400">Auto-saved drafts, commission & spot payout tracking</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                    <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <i class="ri-file-text-line text-base"></i>
                    </div>
                    <div class="text-xs">
                        <p class="font-semibold text-slate-900 dark:text-slate-100">Consignment Bilties & Dispatch</p>
                        <p class="text-slate-500 dark:text-slate-400">Instant A4 & thermal slips with rider assignment</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                    <div class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <i class="ri-scales-3-line text-base"></i>
                    </div>
                    <div class="text-xs">
                        <p class="font-semibold text-slate-900 dark:text-slate-100">Double-Entry Accounting</p>
                        <p class="text-slate-500 dark:text-slate-400">Party ledgers, vendor payouts & live cash balance</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Credit -->
        <div class="text-xs text-slate-500 dark:text-slate-400 space-y-0.5">
            <p>© {{ date('Y') }} Demo Delivery Logistics</p>
            <p>
                Built with <i class="ri-heart-fill text-rose-500"></i> by
                <a href="https://upsoltech.com" rel="noopener" target="_blank" class="font-semibold text-accent-500 hover:underline">Upsol Technologies</a>
            </p>
        </div>
    </div>

    <!-- Right Auth Form Panel -->
    <div class="flex-1 lg:col-span-7 flex flex-col justify-between p-5 sm:p-8 lg:p-12 relative">
        <!-- Top Bar: Mobile Brand + Theme Switcher -->
        <div class="flex items-center justify-between lg:justify-end">
            <div class="flex items-center gap-2.5 lg:hidden">
                @if(!empty($authLogo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($authLogo))
                    <div class="w-9 h-9 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex items-center justify-center overflow-hidden">
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($authLogo) }}" alt="Company Logo" class="max-w-full max-h-full object-contain p-1">
                    </div>
                @else
                    <div class="w-9 h-9 rounded-xl border border-accent-500/30 bg-accent-500/10 text-accent-600 dark:text-accent-400 flex items-center justify-center text-lg">
                        <i class="ri-truck-line"></i>
                    </div>
                @endif
                <div>
                    <p class="text-sm font-bold text-slate-900 dark:text-white leading-tight">Demo Delivery</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Demo Logistics</p>
                </div>
            </div>

            <!-- Theme Switcher -->
            <div x-data="{ open: false }" class="relative">
                <button
                    type="button"
                    @click="open = !open"
                    @click.outside="open = false"
                    class="flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-medium text-slate-600 dark:text-slate-300 transition-colors cursor-pointer"
                    aria-label="Theme switcher"
                >
                    <i class="ri-sun-line text-amber-500" x-show="themeMode === 'light'" x-cloak></i>
                    <i class="ri-moon-line text-accent-400" x-show="themeMode === 'dark'" x-cloak></i>
                    <i class="ri-computer-line text-slate-400" x-show="themeMode === 'system'" x-cloak></i>
                    <span class="capitalize" x-text="themeMode === 'system' ? 'Device' : themeMode"></span>
                </button>
                <div
                    x-show="open"
                    x-transition
                    x-cloak
                    class="absolute right-0 mt-1.5 w-36 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 py-1 text-xs z-50"
                >
                    <button type="button" @click="changeTheme('system'); open = false" class="w-full flex items-center gap-2 px-3 py-2 hover:bg-slate-50 dark:hover:bg-slate-800 text-left cursor-pointer" :class="themeMode === 'system' ? 'text-accent-500 font-semibold' : 'text-slate-700 dark:text-slate-300'">
                        <i class="ri-computer-line"></i><span>Device</span>
                    </button>
                    <button type="button" @click="changeTheme('light'); open = false" class="w-full flex items-center gap-2 px-3 py-2 hover:bg-slate-50 dark:hover:bg-slate-800 text-left cursor-pointer" :class="themeMode === 'light' ? 'text-accent-500 font-semibold' : 'text-slate-700 dark:text-slate-300'">
                        <i class="ri-sun-line"></i><span>Light</span>
                    </button>
                    <button type="button" @click="changeTheme('dark'); open = false" class="w-full flex items-center gap-2 px-3 py-2 hover:bg-slate-50 dark:hover:bg-slate-800 text-left cursor-pointer" :class="themeMode === 'dark' ? 'text-accent-500 font-semibold' : 'text-slate-700 dark:text-slate-300'">
                        <i class="ri-moon-line"></i><span>Dark</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Centered Form Container -->
        <div class="w-full max-w-[380px] mx-auto my-auto py-8">
            {!! $slot !!}
        </div>

        <!-- Mobile Footer Credit -->
        <div class="lg:hidden text-center text-[11px] text-slate-400 dark:text-slate-500 space-y-0.5 pt-4">
            <p>© {{ date('Y') }} Demo Delivery Logistics</p>
            <p>
                Built with <i class="ri-heart-fill text-rose-500"></i> by
                <a href="https://upsoltech.com" rel="noopener" target="_blank" class="font-semibold text-accent-500 hover:underline">Upsol Technologies</a>
            </p>
        </div>
        <div class="hidden lg:block"></div>
    </div>
</body>
</html>
