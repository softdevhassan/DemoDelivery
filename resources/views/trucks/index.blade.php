<x-layouts.dashboard title="Trucks Fleet">
    <x-slot:header>
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                Trucks Fleet Master
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Pre-registered transport vehicles, assigned drivers, and fleet carriers.
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if (auth()->user()?->isAdmin())
                <button
                    type="button"
                    onclick="window.openPrint('{{ route('print.reports.trucks', request()->all()) }}', 'Transport Fleet Master Register')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold cursor-pointer transition-colors shadow-xs"
                    title="Print Fleet Master"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
            @endif
            <a
                href="{{ route('trucks.create') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-medium text-xs transition-colors shadow-xs"
            >
                <i class="ri-add-line text-base"></i>
                <span>Register Truck</span>
            </a>
        </div>
    </x-slot:header>

    <!-- Stat Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Fleet</span>
                <div class="w-8 h-8 rounded-lg bg-accent-500/10 text-accent-500 flex items-center justify-center">
                    <i class="ri-truck-line text-lg"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                {{ number_format($stats['total']) }}
            </p>
        </div>

        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Active Trucks</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-500 flex items-center justify-center">
                    <i class="ri-checkbox-circle-line text-lg"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-600 dark:text-emerald-400">
                {{ number_format($stats['active']) }}
            </p>
        </div>

        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Inactive</span>
                <div class="w-8 h-8 rounded-lg bg-slate-500/10 text-slate-400 flex items-center justify-center">
                    <i class="ri-pause-circle-line text-lg"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-600 dark:text-slate-400">
                {{ number_format($stats['inactive']) }}
            </p>
        </div>
    </div>

    <!-- Deep Filter Form -->
    <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
        <form method="GET" action="{{ route('trucks.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <!-- Search -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Search Fleet</label>
                <div class="relative">
                    <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Truck #, driver, phone, code..."
                        class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-accent-500"
                    />
                </div>
            </div>

            <!-- Status -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Status</label>
                <select
                    name="status"
                    class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-accent-500"
                >
                    <option value="">All Statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active Only</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive Only</option>
                </select>
            </div>

            <!-- From Date -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Registered From</label>
                <input
                    type="date"
                    name="from_date"
                    value="{{ request('from_date', request('date_from')) }}"
                    class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-accent-500"
                />
            </div>

            <!-- To Date & Action Buttons -->
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Registered To</label>
                <div class="flex items-center gap-1.5">
                    <input
                        type="date"
                        name="to_date"
                        value="{{ request('to_date', request('date_to')) }}"
                        class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-accent-500"
                    />
                    <button
                        type="submit"
                        class="px-3 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-semibold transition-colors shrink-0 cursor-pointer"
                        title="Apply Filters"
                    >
                        <i class="ri-filter-line"></i>
                    </button>
                    @if (request()->anyFilled(['search', 'status', 'from_date', 'to_date', 'date_from', 'date_to']))
                        <a
                            href="{{ route('trucks.index') }}"
                            class="px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 transition-colors shrink-0"
                            title="Reset filters"
                        >
                            <i class="ri-refresh-line"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- Trucks Table -->
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase tracking-wider font-semibold">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">#</th>
                        <th class="py-3 px-4">Registration #</th>
                        <th class="py-3 px-4">Driver Name</th>
                        <th class="py-3 px-4">Driver Phone</th>
                        <th class="py-3 px-4">Transporter</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                    @forelse ($trucks as $truck)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="py-3 px-4 text-center font-medium text-slate-500">
                                #{{ $loop->iteration }}
                            </td>
                            <td class="py-3 px-4 font-semibold text-slate-900 dark:text-slate-100">
                                {{ $truck->truck_no }}
                            </td>
                            <td class="py-3 px-4 text-slate-700 dark:text-slate-300">
                                {{ $truck->driver_name ?? '—' }}
                            </td>
                            <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-400">
                                {{ $truck->driver_phone ?? '—' }}
                            </td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-400">
                                {{ $truck->transporter_name ?? '—' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <form method="POST" action="{{ route('trucks.toggle-status', $truck) }}" class="inline">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium border cursor-pointer {{ $truck->is_active ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-500' }}"
                                        title="Click to toggle status"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full {{ $truck->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        <span>{{ $truck->is_active ? 'Active' : 'Inactive' }}</span>
                                    </button>
                                </form>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a
                                        href="{{ route('trucks.edit', $truck) }}"
                                        class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500/50 hover:text-accent-500"
                                        title="Edit Truck"
                                    >
                                        <i class="ri-edit-line text-sm"></i>
                                    </a>

                                    <form
                                        method="POST"
                                        action="{{ route('trucks.destroy', $truck) }}"
                                        onsubmit="return confirm('Delete truck {{ $truck->truck_no }}? This cannot be undone.');"
                                        class="inline"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-400 hover:text-rose-600 hover:border-rose-500/50"
                                            title="Delete Truck"
                                        >
                                            <i class="ri-delete-bin-line text-sm"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400 dark:text-slate-500">
                                <i class="ri-truck-line text-4xl block mb-2 text-slate-300 dark:text-slate-600"></i>
                                <p class="text-sm font-medium">No trucks found.</p>
                                <p class="text-xs mt-1">Register a new truck to begin recording incoming manifests.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($trucks->hasPages())
            <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                {{ $trucks->links() }}
            </div>
        @endif
    </div>
</x-layouts.dashboard>
