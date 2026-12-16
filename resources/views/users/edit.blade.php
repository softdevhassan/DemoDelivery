<x-layouts.dashboard title="Edit User — {{ $user->name }}">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mb-1">
                <a href="{{ route('users.index') }}" class="hover:text-accent-500 transition-colors">Users</a>
                <i class="ri-arrow-right-s-line"></i>
                <span class="text-slate-900 dark:text-slate-100 font-medium">Edit User</span>
            </div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                Edit User: {{ $user->name }}
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Update account information, credentials, and access permissions.
            </p>
        </div>
        <div>
            <a
                href="{{ route('users.index') }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 font-semibold text-xs hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
            >
                <i class="ri-arrow-left-line"></i>
                <span>Back to Users</span>
            </a>
        </div>
    </x-slot:header>

    <div class="max-w-2xl space-y-4">
        @if ($isSystemAdmin)
            <div class="p-4 rounded-2xl border border-purple-500/30 bg-purple-500/10 text-purple-700 dark:text-purple-300 flex items-start gap-3">
                <i class="ri-shield-star-line text-lg shrink-0 mt-0.5"></i>
                <div class="text-xs">
                    <span class="font-bold block">Protected System Administrator</span>
                    <span>This is the primary system administrator account. Role and Active status are locked and cannot be changed or deactivated.</span>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('users.update', $user) }}" class="p-6 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 space-y-5">
            @csrf
            @method('PUT')

            <!-- Name -->
            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">
                    Full Name <span class="text-rose-500">*</span>
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    dir="auto"
                    value="{{ old('name', $user->name) }}"
                    required
                    class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                >
                @error('name')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <!-- Username & Email (2-col grid) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="username" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">
                        Username <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm font-mono">@</span>
                        <input
                            id="username"
                            name="username"
                            type="text"
                            value="{{ old('username', $user->username ?? '') }}"
                            required
                            class="w-full pl-8 pr-3.5 py-2 text-sm font-mono rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        >
                    </div>
                    @error('username')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">
                        Phone Number <span class="text-slate-400 font-normal lowercase">(optional)</span>
                    </label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"><i class="ri-phone-line"></i></span>
                        <input
                            id="phone"
                            name="phone"
                            type="text"
                            value="{{ old('phone', $user->phone ?? '') }}"
                            placeholder="0300-1234567"
                            class="w-full pl-9 pr-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        >
                    </div>
                    @error('phone')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Account Status -->
            <div>
                <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">
                    Account Status <span class="text-rose-500">*</span>
                </label>
                @if ($isSystemAdmin)
                    <input type="hidden" name="status" value="Active">
                    <div class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 cursor-not-allowed font-semibold">
                        Active (System Locked)
                    </div>
                @else
                    <select
                        id="status"
                        name="status"
                        required
                        class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                    >
                        @foreach ($statuses as $s)
                            <option value="{{ $s }}" {{ old('status', $user->status ?? 'Active') === $s ? 'selected' : '' }}>
                                {{ $s }}
                            </option>
                        @endforeach
                    </select>
                @endif
                @error('status')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <input type="hidden" name="role" value="{{ $user->isAdmin() ? 'Admin' : ($user->role ?? 'Staff') }}">

            <!-- Allowed Pages / Module Permissions -->
            <div x-data="{
                selectAll() {
                    this.$el.querySelectorAll('input[type=checkbox]').forEach(cb => cb.checked = true);
                },
                deselectAll() {
                    this.$el.querySelectorAll('input[type=checkbox]').forEach(cb => cb.checked = false);
                }
            }" class="pt-2 border-t border-slate-100 dark:border-slate-800">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                            Module Access Permissions
                        </label>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            @if ($user->isAdmin())
                                <span class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-medium">
                                    <i class="ri-shield-check-line"></i> Administrator has unrestricted full access to all system modules.
                                </span>
                            @else
                                Select which functional modules this user is authorized to access.
                            @endif
                        </p>
                    </div>
                    @if (! $user->isAdmin())
                        <div class="flex items-center gap-2">
                            <button type="button" @click="selectAll()" class="text-[11px] font-semibold text-accent-600 dark:text-accent-400 hover:underline cursor-pointer">
                                Select All
                            </button>
                            <span class="text-slate-300 dark:text-slate-700">|</span>
                            <button type="button" @click="deselectAll()" class="text-[11px] font-semibold text-slate-500 hover:underline cursor-pointer">
                                Deselect All
                            </button>
                        </div>
                    @endif
                </div>

                @php
                    $moduleMeta = [
                        'challans' => ['icon' => 'ri-inbox-archive-line', 'desc' => 'Manage truck vouchers and inward cargo'],
                        'bilties' => ['icon' => 'ri-file-text-line', 'desc' => 'View consignments register and update delivery status'],
                        'vendors' => ['icon' => 'ri-truck-line', 'desc' => 'Manage cargo transporters and freight payouts'],
                        'parties' => ['icon' => 'ri-contacts-book-line', 'desc' => 'Manage customer accounts and ledger statements'],
                        'delivery_staff' => ['icon' => 'ri-e-bike-2-line', 'desc' => 'Manage delivery boys roster and assignments'],
                        'accounts' => ['icon' => 'ri-node-tree', 'desc' => 'Chart of Accounts, cash and bank balances'],
                        'expenses' => ['icon' => 'ri-hand-coin-line', 'desc' => 'Record daily business operating expenses'],
                        'salaries' => ['icon' => 'ri-user-star-line', 'desc' => 'Manage permanent staff roster and monthly payroll'],
                        'transfers' => ['icon' => 'ri-swap-line', 'desc' => 'Transfer funds between cash counter and bank'],
                        'financial_reports' => ['icon' => 'ri-scales-3-line', 'desc' => 'Ledgers, Trial Balance, and Profit & Loss reports'],
                        'settings_backups' => ['icon' => 'ri-settings-3-line', 'desc' => 'System configuration and database backups'],
                    ];
                    $currentPerms = (array) old('permissions', (array) ($user->permissions ?? []));
                @endphp

                @if (! $isSystemAdmin)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($permissionModules as $permKey => $permLabel)
                            <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/50 hover:border-accent-500 cursor-pointer transition-colors">
                                <input
                                    type="checkbox"
                                    name="permissions[]"
                                    value="{{ $permKey }}"
                                    {{ in_array($permKey, $currentPerms, true) ? 'checked' : '' }}
                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-accent-600 focus:ring-accent-500"
                                >
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <i class="{{ $moduleMeta[$permKey]['icon'] ?? 'ri-checkbox-circle-line' }} text-slate-400 text-sm"></i>
                                        <span class="text-xs font-semibold text-slate-900 dark:text-slate-100">{{ $permLabel }}</span>
                                    </div>
                                    <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                        {{ $moduleMeta[$permKey]['desc'] ?? '' }}
                                    </span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @error('permissions')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                @else
                    <div class="p-3.5 rounded-xl border border-emerald-500/20 bg-emerald-500/5 text-emerald-700 dark:text-emerald-300 flex items-center gap-2.5">
                        <i class="ri-checkbox-circle-fill text-emerald-500 text-base"></i>
                        <span class="text-xs font-medium">All 7 operational modules are permanently enabled for the root system administrator account.</span>
                    </div>
                @endif
            </div>

            <!-- Password & Confirm Password (optional on edit) -->
            <div class="pt-3 border-t border-slate-100 dark:border-slate-800">
                <div class="mb-3">
                    <span class="text-xs font-bold text-slate-700 dark:text-slate-300 block">Change Password (Optional)</span>
                    <span class="text-[11px] text-slate-400">Leave blank to retain current password.</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">
                            New Password
                        </label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            placeholder="Leave blank to keep unchanged"
                            class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        >
                        @error('password')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">
                            Confirm New Password
                        </label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            placeholder="Re-enter new password"
                            class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        >
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                <a
                    href="{{ route('users.index') }}"
                    class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 transition-colors"
                >
                    Cancel
                </a>
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-semibold text-xs transition-colors"
                >
                    <i class="ri-save-line text-base"></i>
                    <span>Save Changes</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
