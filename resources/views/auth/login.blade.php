<x-layouts.auth title="Sign In">
    <div class="mb-5 sm:mb-6">
        <h2 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white flex items-center gap-2">
            <i class="ri-truck-line text-accent-500"></i>
            <span>Sign In to Terminal</span>
        </h2>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
            Enter your username (or phone number) and password to continue.
        </p>
    </div>

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <!-- Username (Primary) or Phone (Optional) -->
        <div>
            <label for="username" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                Username or Phone
            </label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 dark:text-slate-500">
                    <i class="ri-user-line text-lg"></i>
                </div>
                <input
                    id="username"
                    name="username"
                    type="text"
                    value=""
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="e.g. admin or 03000000000"
                    class="w-full pl-11 pr-3.5 py-2.5 sm:py-3 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/80 text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-950 focus:outline-none focus:ring-2 focus:ring-accent-500 focus:border-transparent transition-all"
                />
                <input type="hidden" name="login" value="" />
            </div>
        </div>

        <!-- Password with Eye Toggle -->
        <div x-data="{ showPassword: false }">
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Password
                </label>
            </div>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 dark:text-slate-500">
                    <i class="ri-lock-2-line text-lg"></i>
                </div>
                <input
                    id="password"
                    name="password"
                    :type="showPassword ? 'text' : 'password'"
                    required
                    placeholder="••••••••••••"
                    value=""
                    class="w-full pl-11 pr-11 py-2.5 sm:py-3 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/80 text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-950 focus:outline-none focus:ring-2 focus:ring-accent-500 focus:border-transparent transition-all"
                />
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 focus:outline-none cursor-pointer transition-colors"
                    aria-label="Toggle password visibility"
                >
                    <i :class="showPassword ? 'ri-eye-off-line' : 'ri-eye-line'" class="text-lg"></i>
                </button>
            </div>
        </div>

        <!-- Remember Me -->
        <div class="flex items-center justify-between text-xs pt-0.5">
            <label class="flex items-center gap-2 cursor-pointer select-none">
                <input
                    type="checkbox"
                    name="remember"
                    class="w-4 h-4 rounded border-slate-300 dark:border-slate-700 text-accent-500 focus:ring-accent-500 cursor-pointer"
                />
                <span class="text-slate-600 dark:text-slate-400 font-medium">Keep me signed in</span>
            </label>
        </div>

        <!-- Submit Button -->
        <div class="pt-2">
            <button
                type="submit"
                class="w-full relative flex items-center justify-center gap-2 py-2.5 sm:py-3 px-4 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-semibold text-sm transition-colors focus:outline-none focus:ring-2 focus:ring-accent-500 focus:ring-offset-2 cursor-pointer"
            >
                <i class="ri-login-box-line text-lg"></i>
                <span>Sign In</span>
                <span class="btn-spinner hidden absolute right-4">
                    <i class="ri-loader-4-line animate-spin text-base"></i>
                </span>
            </button>
        </div>
    </form>
</x-layouts.auth>
