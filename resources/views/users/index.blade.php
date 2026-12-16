<x-layouts.dashboard title="System Users">
    <x-slot:header>
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                Users Management
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Manage system users, login credentials, operational roles, and account statuses.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a
                href="{{ route('users.create') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-semibold text-xs transition-colors"
            >
                <i class="ri-user-add-line text-base"></i>
                <span>Add User</span>
            </a>
        </div>
    </x-slot:header>

    <!-- Stat Summary Cards (Zero box-shadow, crisp 1px borders) -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Users</span>
                <div class="w-8 h-8 rounded-lg bg-accent-500/10 text-accent-500 flex items-center justify-center">
                    <i class="ri-group-line text-lg"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                {{ number_format($stats['total']) }}
            </p>
        </div>

        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Active</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-500 flex items-center justify-center">
                    <i class="ri-checkbox-circle-line text-lg"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-600 dark:text-emerald-400">
                {{ number_format($stats['active']) }}
            </p>
        </div>

        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Cashiers</span>
                <div class="w-8 h-8 rounded-lg bg-sky-500/10 text-sky-500 flex items-center justify-center">
                    <i class="ri-money-dollar-circle-line text-lg"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-sky-600 dark:text-sky-400">
                {{ number_format($stats['cashiers']) }}
            </p>
        </div>

        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Admins & Managers</span>
                <div class="w-8 h-8 rounded-lg bg-purple-500/10 text-purple-500 flex items-center justify-center">
                    <i class="ri-shield-star-line text-lg"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-purple-600 dark:text-purple-400">
                {{ number_format($stats['admins'] + $stats['managers']) }}
            </p>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
        <form method="GET" action="{{ route('users.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            <div class="flex-1 relative">
                <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base"></i>
                <input
                    type="text"
                    name="search"
                    dir="auto"
                    value="{{ request('search') }}"
                    placeholder="Search by name, phone, or username..."
                    class="w-full pl-10 pr-4 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 focus:outline-none focus:border-accent-500 transition-colors"
                >
            </div>

            @if ($hasRole)
                <select
                    name="role"
                    class="px-3 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                >
                    <option value="">All Roles</option>
                    <option value="Admin" {{ request('role') === 'Admin' ? 'selected' : '' }}>Admin</option>
                    <option value="Manager" {{ request('role') === 'Manager' ? 'selected' : '' }}>Manager</option>
                    <option value="Cashier" {{ request('role') === 'Cashier' ? 'selected' : '' }}>Cashier</option>
                </select>
            @endif

            @if ($hasStatus)
                <select
                    name="status"
                    class="px-3 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                >
                    <option value="">All Statuses</option>
                    <option value="Active" {{ request('status') === 'Active' ? 'selected' : '' }}>Active</option>
                    <option value="Inactive" {{ request('status') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            @endif

            <button
                type="submit"
                class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-semibold text-xs transition-colors"
            >
                Filter
            </button>

            @if (request()->hasAny(['search', 'role', 'status']))
                <a
                    href="{{ route('users.index') }}"
                    class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 flex items-center justify-center transition-colors"
                >
                    Clear
                </a>
            @endif
        </form>
    </div>

    <!-- Users Table -->
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs min-h-[480px] flex flex-col">
        <div class="overflow-x-auto flex-1 pb-36">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/50">
                        <th class="py-3 px-4 font-semibold text-slate-600 dark:text-slate-400">User</th>
                        <th class="py-3 px-4 font-semibold text-slate-600 dark:text-slate-400">Phone</th>
                        <th class="py-3 px-4 font-semibold text-slate-600 dark:text-slate-400">Access Permissions</th>
                        <th class="py-3 px-4 font-semibold text-slate-600 dark:text-slate-400">Status</th>
                        <th class="py-3 px-4 font-semibold text-slate-600 dark:text-slate-400">Joined Date</th>
                        <th class="py-3 px-4 font-semibold text-slate-600 dark:text-slate-400 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                    @forelse ($users as $user)
                        @php
                            $isSysAdmin = ($user->id === 1 || strtolower($user->email ?? '') === 'admin@demodelivery.test' || (isset($user->username) && strtolower($user->username) === 'admin') || strtolower($user->name) === 'system admin');
                            $roleName = $user->role ?? ($isSysAdmin ? 'Admin' : 'Staff');
                            $statusName = $user->status ?? 'Active';
                        @endphp
                        <tr class="hover:bg-slate-50/75 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-accent-500/10 text-accent-500 font-bold text-xs flex items-center justify-center shrink-0 border border-accent-500/20">
                                        {{ strtoupper(substr($user->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-semibold text-slate-900 dark:text-slate-100" dir="auto">
                                                {{ $user->name }}
                                            </span>
                                            @if ($isSysAdmin)
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20">
                                                    System
                                                </span>
                                            @endif
                                        </div>
                                        @if (isset($user->username))
                                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">
                                                {{ '@' . $user->username }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td class="py-3.5 px-4 font-mono text-slate-700 dark:text-slate-200">
                                {{ $user->phone ?? ($user->email ?? '—') }}
                            </td>

                            <td class="py-3.5 px-4">
                                @if ($roleName === 'Admin' || $user->isAdmin())
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-purple-500/10 text-purple-700 dark:text-purple-300 border border-purple-500/20">
                                        <i class="ri-shield-star-line"></i>
                                        <span>Admin (Full Access)</span>
                                    </span>
                                @else
                                    <div class="flex flex-wrap items-center gap-1 max-w-xs">
                                        @php
                                            $userPerms = (array) ($user->permissions ?? []);
                                            $shortLabels = [
                                                'challans' => 'Vouchers',
                                                'bilties' => 'Bilties',
                                                'parties' => 'Parties',
                                                'vendors' => 'Vendors',
                                                'delivery_staff' => 'Staff',
                                                'payments' => 'Payments',
                                                'settings_backups' => 'Settings',
                                            ];
                                        @endphp
                                        @forelse ($userPerms as $p)
                                            @if (isset($shortLabels[$p]))
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                                    {{ $shortLabels[$p] }}
                                                </span>
                                            @endif
                                        @empty
                                            <span class="text-[11px] text-slate-400 italic">No modules</span>
                                        @endforelse
                                    </div>
                                @endif
                            </td>

                            <td class="py-3.5 px-4">
                                @if ($statusName === 'Active')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Active</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-500/10 text-slate-500 dark:text-slate-400 border border-slate-500/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        <span>Inactive</span>
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-slate-500 dark:text-slate-400 font-mono text-[11px]">
                                {{ $user->created_at ? $user->created_at->format('M d, Y') : '—' }}
                            </td>

                            <td class="py-3.5 px-4 text-right">
                                <div
                                    x-data="{ open: false, openUp: false }"
                                    x-init="$watch('open', value => {
                                        if (value) {
                                            const rect = $el.getBoundingClientRect();
                                            const container = $el.closest('.overflow-x-auto');
                                            const containerBottom = container ? container.getBoundingClientRect().bottom : window.innerHeight;
                                            const spaceBelow = Math.min(window.innerHeight, containerBottom) - rect.bottom;
                                            openUp = spaceBelow < 220 && (rect.top - (container ? container.getBoundingClientRect().top : 0)) > 220;
                                        }
                                    })"
                                    class="relative inline-block text-left"
                                >
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        @click.outside="open = false"
                                        class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 transition-colors cursor-pointer"
                                        title="Actions"
                                    >
                                        <i class="ri-more-2-fill text-sm"></i>
                                    </button>

                                    <div
                                        x-show="open"
                                        x-cloak
                                        x-transition:enter="transition ease-out duration-100"
                                        x-transition:enter-start="transform opacity-0 scale-95"
                                        x-transition:enter-end="transform opacity-100 scale-100"
                                        x-transition:leave="transition ease-in duration-75"
                                        x-transition:leave-start="transform opacity-100 scale-100"
                                        x-transition:leave-end="transform opacity-0 scale-95"
                                        :class="openUp ? 'bottom-full mb-1 origin-bottom-right' : 'top-full mt-1 origin-top-right'"
                                        class="absolute right-0 w-40 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xl py-1 z-30 divide-y divide-slate-100 dark:divide-slate-800"
                                        style="display: none;"
                                    >
                                        <div class="py-1">
                                            <a
                                                href="{{ route('users.edit', $user) }}"
                                                class="flex items-center gap-2 px-3 py-1.5 text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"
                                            >
                                                <i class="ri-edit-line text-sm text-slate-400"></i>
                                                <span>Edit</span>
                                            </a>
                                        </div>

                                        @if (! $isSysAdmin && $hasStatus)
                                            <div class="py-1">
                                                <form method="POST" action="{{ route('users.toggle-status', $user) }}">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="w-full flex items-center gap-2 px-3 py-1.5 text-xs {{ $statusName === 'Active' ? 'text-amber-600 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/40' : 'text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' }} text-left"
                                                    >
                                                        <i class="{{ $statusName === 'Active' ? 'ri-pause-circle-line' : 'ri-play-circle-line' }} text-sm"></i>
                                                        <span>{{ $statusName === 'Active' ? 'Deactivate' : 'Activate' }}</span>
                                                    </button>
                                                </form>
                                            </div>
                                        @endif

                                        @if (! $isSysAdmin)
                                            <div class="py-1">
                                                <form
                                                    method="POST"
                                                    action="{{ route('users.destroy', $user) }}"
                                                    onsubmit="return confirm('Are you sure you want to delete user \'{{ $user->name }}\'? This action cannot be undone.');"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="w-full flex items-center gap-2 px-3 py-1.5 text-xs text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-left"
                                                    >
                                                        <i class="ri-delete-bin-line text-sm"></i>
                                                        <span>Delete</span>
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400 dark:text-slate-500">
                                <i class="ri-user-unfollow-line text-3xl mb-2 block text-slate-300 dark:text-slate-700"></i>
                                <span>No users found matching your criteria.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="p-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/50">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</x-layouts.dashboard>
