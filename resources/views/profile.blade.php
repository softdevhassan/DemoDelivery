<x-layouts.dashboard title="Profile & Appearance Settings">
    <x-slot:header>
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                User Profile &amp; Appearance
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Manage personal profile, theme mode, and accent color per device.
            </p>
        </div>
    </x-slot:header>

    <div class="max-w-3xl space-y-6" x-data="{
        currentAccent: localStorage.getItem('demodelivery_accent') || '#3b82f6',
        currentMode: localStorage.getItem('demodelivery_theme_mode') || 'system',
        presets: [
            { name: 'Blue', hex: '#3b82f6' },
            { name: 'Indigo', hex: '#6366f1' },
            { name: 'Emerald', hex: '#10b981' },
            { name: 'Rose', hex: '#f43f5e' },
            { name: 'Amber', hex: '#f59e0b' },
            { name: 'Violet', hex: '#8b5cf6' },
            { name: 'Teal', hex: '#14b8a6' },
            { name: 'Slate', hex: '#64748b' }
        ],
        applyAccent(hex) {
            this.currentAccent = hex;
            window.setAccent(hex);
            window.notify('success', 'Theme accent color applied.');
        },
        applyTheme(mode) {
            this.currentMode = mode;
            window.setThemeMode(mode);
            window.notify('info', `Theme switched to ${mode}.`);
        }
    }">
        <!-- Profile Information Card -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-xs">
            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100 mb-4">
                User Account
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="text-slate-500 dark:text-slate-400 block font-medium">Full Name</label>
                    <p class="font-semibold text-slate-900 dark:text-slate-100 mt-1">{{ Auth::user()->name ?? 'Administrator' }}</p>
                </div>
                <div>
                    <label class="text-slate-500 dark:text-slate-400 block font-medium">Email Address</label>
                    <p class="font-semibold text-slate-900 dark:text-slate-100 mt-1">{{ Auth::user()->email ?? 'admin@demodelivery.test' }}</p>
                </div>
                <div>
                    <label class="text-slate-500 dark:text-slate-400 block font-medium">Handle</label>
                    <p class="font-mono text-slate-700 dark:text-slate-300 mt-1">{{ '@' . (Auth::user()->username ?? 'admin') }}</p>
                </div>
                <div>
                    <label class="text-slate-500 dark:text-slate-400 block font-medium">Branch / Station</label>
                    <p class="font-semibold text-slate-900 dark:text-slate-100 mt-1">Lahore Inward Hub</p>
                </div>
            </div>
        </div>

        <!-- Appearance & Accent Color Section -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-xs space-y-6">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                    Appearance & Theme Mode
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Theme mode and accent settings belong to this device and browser.
                </p>
            </div>

            <!-- Mode Selector -->
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                    Interface Theme Mode
                </label>
                <div class="grid grid-cols-3 gap-3">
                    <button
                        type="button"
                        @click="applyTheme('system')"
                        class="p-3 rounded-xl border text-center transition-colors cursor-pointer"
                        :class="currentMode === 'system' ? 'border-accent-500 bg-accent-500/10 text-accent-600 dark:text-accent-400 font-semibold' : 'border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800'"
                    >
                        <i class="ri-computer-line text-lg block mb-1"></i>
                        <span class="text-xs">Device Default</span>
                    </button>

                    <button
                        type="button"
                        @click="applyTheme('light')"
                        class="p-3 rounded-xl border text-center transition-colors cursor-pointer"
                        :class="currentMode === 'light' ? 'border-accent-500 bg-accent-500/10 text-accent-600 dark:text-accent-400 font-semibold' : 'border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800'"
                    >
                        <i class="ri-sun-line text-lg block mb-1"></i>
                        <span class="text-xs">Light Mode</span>
                    </button>

                    <button
                        type="button"
                        @click="applyTheme('dark')"
                        class="p-3 rounded-xl border text-center transition-colors cursor-pointer"
                        :class="currentMode === 'dark' ? 'border-accent-500 bg-accent-500/10 text-accent-600 dark:text-accent-400 font-semibold' : 'border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800'"
                    >
                        <i class="ri-moon-line text-lg block mb-1"></i>
                        <span class="text-xs">Dark Mode</span>
                    </button>
                </div>
            </div>

            <!-- Accent Color Swatches -->
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-2">
                    Primary Accent Token Color
                </label>
                <div class="grid grid-cols-4 sm:grid-cols-8 gap-3">
                    <template x-for="p in presets" :key="p.hex">
                        <button
                            type="button"
                            @click="applyAccent(p.hex)"
                            class="flex flex-col items-center gap-1.5 p-2 rounded-xl border transition-all cursor-pointer"
                            :class="currentAccent.toLowerCase() === p.hex.toLowerCase() ? 'border-slate-900 dark:border-slate-100 ring-2 ring-accent-500/40' : 'border-slate-200 dark:border-slate-800 hover:border-slate-400'"
                        >
                            <span class="w-6 h-6 rounded-full shadow-xs" :style="'background-color: ' + p.hex"></span>
                            <span class="text-[10px] text-slate-600 dark:text-slate-400 font-medium" x-text="p.name"></span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        @if(!empty($isDesktopMode))
        <!-- Section: Local Wi-Fi Network & Mobile Device Access -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-xs space-y-4">
            <div class="flex items-center gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
                <div class="w-8 h-8 rounded-lg bg-accent-500/10 text-accent-500 flex items-center justify-center font-bold text-sm">
                    <i class="ri-qr-code-line"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Local Wi-Fi Network & Mobile Access</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Scan or copy URL to access this system from another mobile or device on the same Wi-Fi</p>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6 pt-2">
                <!-- QR Code Container -->
                <div class="w-48 h-48 p-2.5 bg-white rounded-2xl border border-slate-200 dark:border-slate-800 flex items-center justify-center shrink-0 shadow-sm">
                    @if(!empty($qrSvg))
                        <div class="w-full h-full flex items-center justify-center">
                            {!! $qrSvg !!}
                        </div>
                    @else
                        <div class="w-full h-full flex items-center justify-center text-slate-400 text-xs font-mono">
                            QR Offline
                        </div>
                    @endif
                </div>

                <!-- URL and instructions -->
                <div class="flex-1 space-y-3 w-full">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                            Terminal Network Address
                        </label>
                        <div class="flex items-center gap-2" x-data="{ copied: false }">
                            <input
                                type="text"
                                readonly
                                value="{{ $localNetworkUrl ?? '' }}"
                                class="w-full px-3.5 py-2 text-xs font-mono rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none"
                            />
                            <button
                                type="button"
                                @click="navigator.clipboard.writeText('{{ $localNetworkUrl ?? '' }}'); copied = true; setTimeout(() => copied = false, 2000); window.notify('success', 'Network URL copied to clipboard.')"
                                class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition shrink-0 cursor-pointer"
                            >
                                <i :class="copied ? 'ri-check-line text-emerald-500' : 'ri-file-copy-line text-accent-500'"></i>
                                <span x-text="copied ? 'Copied' : 'Copy'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-950/60 border border-slate-200/80 dark:border-slate-800/80 text-xs text-slate-600 dark:text-slate-400 space-y-1.5">
                        <div class="flex items-center gap-1.5 font-semibold text-slate-800 dark:text-slate-200">
                            <i class="ri-wifi-line text-accent-500"></i>
                            <span>Connect from Phone or Other Office PCs</span>
                        </div>
                        <p class="text-[11px] leading-relaxed">
                            1. Ensure your phone or tablet is connected to the same office Wi-Fi network.<br>
                            2. Scan this QR code with your mobile camera or browser, or type the URL directly into Google Chrome.<br>
                            3. Sign in with your username and password to create or view bilties and challans on the go.
                        </p>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</x-layouts.dashboard>
