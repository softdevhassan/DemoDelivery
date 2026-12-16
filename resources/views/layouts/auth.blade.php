<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full overflow-hidden">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Sign In' }} — Demo Delivery Logistics</title>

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
    class="h-screen w-screen overflow-hidden flex flex-col justify-center items-center p-4 bg-slate-100/80 dark:bg-[#070b14] text-slate-900 dark:text-slate-100 font-sans antialiased relative select-none"
>
    <!-- Ambient Radial Glow in Center -->
    <div class="absolute inset-0 pointer-events-none overflow-hidden flex items-center justify-center z-0">
        <div class="w-[650px] h-[650px] rounded-full bg-accent-500/10 dark:bg-accent-500/8 blur-3xl transform -translate-y-6"></div>
    </div>

    <!-- Top YouTube-style Accent Loading Bar -->
    <div id="top-loading-bar" class="fixed top-0 left-0 h-[3px] bg-accent-500 z-[99999] pointer-events-none transition-all duration-200 ease-out opacity-0" style="width: 0%; background-color: var(--accent);"></div>

    <!-- Theme Switcher Top-Right -->
    <div class="absolute top-4 right-4 sm:top-5 sm:right-6 z-20">
        <div x-data="{ open: false }" class="relative">
            <button
                @click="open = !open"
                type="button"
                class="w-10 h-10 rounded-xl border border-slate-200 dark:border-slate-800/80 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 flex items-center justify-center focus:outline-none cursor-pointer shadow-sm transition-all"
                aria-label="Toggle theme"
            >
                <i :class="{
                    'ri-computer-line': themeMode === 'system',
                    'ri-sun-line': themeMode === 'light',
                    'ri-moon-line': themeMode === 'dark'
                }" class="text-lg"></i>
            </button>

            <div
                x-show="open"
                @click.outside="open = false"
                class="absolute right-0 mt-2 w-40 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl py-1 z-50 text-xs shadow-xl backdrop-blur-md"
                style="display: none;"
            >
                <button
                    type="button"
                    @click="changeTheme('system'); open = false"
                    class="w-full flex items-center gap-2.5 px-3.5 py-2 hover:bg-slate-50 dark:hover:bg-slate-800 text-left transition-colors"
                    :class="themeMode === 'system' ? 'text-accent-500 font-semibold' : 'text-slate-700 dark:text-slate-300'"
                >
                    <i class="ri-computer-line text-sm"></i>
                    <span>Device default</span>
                </button>
                <button
                    type="button"
                    @click="changeTheme('light'); open = false"
                    class="w-full flex items-center gap-2.5 px-3.5 py-2 hover:bg-slate-50 dark:hover:bg-slate-800 text-left transition-colors"
                    :class="themeMode === 'light' ? 'text-accent-500 font-semibold' : 'text-slate-700 dark:text-slate-300'"
                >
                    <i class="ri-sun-line text-sm"></i>
                    <span>Light mode</span>
                </button>
                <button
                    type="button"
                    @click="changeTheme('dark'); open = false"
                    class="w-full flex items-center gap-2.5 px-3.5 py-2 hover:bg-slate-50 dark:hover:bg-slate-800 text-left transition-colors"
                    :class="themeMode === 'dark' ? 'text-accent-500 font-semibold' : 'text-slate-700 dark:text-slate-300'"
                >
                    <i class="ri-moon-line text-sm"></i>
                    <span>Dark mode</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Global Toast Component -->
    <x-toast />

    <!-- Central Hero & Auth Card Container -->
    <div class="w-full max-w-[460px] mx-auto flex flex-col justify-center items-center z-10 -translate-y-2 sm:-translate-y-3">
        <!-- Logo & Branding -->
        <div class="text-center mb-3 sm:mb-4">
            @php
                $authLogo = \App\Services\SettingService::get('company_logo');
            @endphp
            @if(!empty($authLogo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($authLogo))
                <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden mb-2 shadow-lg shadow-black/5 dark:shadow-black/40">
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($authLogo) }}" alt="Company Logo" class="max-w-full max-h-full object-contain p-1.5">
                </div>
            @else
                <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-accent-500 text-white text-2xl font-bold mb-2 shadow-lg shadow-accent-500/25">
                    <i class="ri-truck-line"></i>
                </div>
            @endif
            <h1 class="text-xl sm:text-2xl font-black tracking-tight text-slate-900 dark:text-white uppercase">
                DEMO DELIVERY
            </h1>
            <p class="mt-0.5 text-[10px] sm:text-[11px] uppercase tracking-[0.18em] font-bold text-slate-500 dark:text-slate-400">
                Logistics Software Demo
            </p>
        </div>

        <!-- Auth Card -->
        <div class="w-full bg-white dark:bg-slate-900/95 border border-slate-200 dark:border-slate-800/90 rounded-3xl p-6 sm:p-7 shadow-2xl shadow-slate-900/5 dark:shadow-black/60 backdrop-blur-md">
            @isset($slot)
                {!! $slot !!}
            @else
                @yield('content')
            @endisset
        </div>
    </div>

    <!-- Fixed Footer Credit Line (Absolute at bottom, no scroll impact) -->
    <div class="absolute bottom-3 sm:bottom-4 inset-x-0 text-center text-[11px] text-slate-400 dark:text-slate-500 pointer-events-auto z-10">
        <p>© {{ date('Y') }} Demo Delivery Logistics</p>
        <p class="mt-0.5">
            Built with <i class="ri-heart-fill text-rose-500"></i> by
            <a href="https://upsoltech.com" rel="noopener" target="_blank" class="font-semibold text-accent-500 hover:underline">Upsol Technologies</a>
        </p>
    </div>
</body>
</html>
