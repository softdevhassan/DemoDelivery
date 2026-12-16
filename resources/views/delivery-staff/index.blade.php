<x-layouts.dashboard title="Delivery Staff">
    <x-slot:header>
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                Delivery Staff Roster
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Delivery personnel and couriers dispatched for warehouse consignments.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick="window.openPrint('{{ route('print.reports.delivery-staff', request()->all()) }}', 'Delivery Staff Directory')"
                class="inline-flex items-center gap-1.5 bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold rounded-xl px-3.5 py-2 cursor-pointer shadow-xs transition-colors"
                title="Print Delivery Staff Directory"
            >
                <i class="ri-printer-line text-sm"></i>
                <span>Print</span>
            </button>
            <a
                href="{{ route('delivery-staff.create') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-medium text-xs transition-colors shadow-xs"
            >
                <i class="ri-user-add-line text-base"></i>
                <span>Add Delivery Staff</span>
            </a>
        </div>
    </x-slot:header>

    <!-- Stat Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Personnel</span>
                <div class="w-8 h-8 rounded-lg bg-accent-500/10 text-accent-500 flex items-center justify-center">
                    <i class="ri-team-line text-lg"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                {{ number_format($stats['total']) }}
            </p>
        </div>

        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Active on Duty</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-500 flex items-center justify-center">
                    <i class="ri-user-star-line text-lg"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-600 dark:text-emerald-400">
                {{ number_format($stats['active']) }}
            </p>
        </div>

        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Inactive</span>
                <div class="w-8 h-8 rounded-lg bg-slate-500/10 text-slate-400 flex items-center justify-center">
                    <i class="ri-user-unfollow-line text-lg"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-600 dark:text-slate-400">
                {{ number_format($stats['inactive']) }}
            </p>
        </div>
    </div>

    <!-- Deep Filter Form -->
    <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
        <form method="GET" action="{{ route('delivery-staff.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <!-- Search -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">Search Staff</label>
                <div class="relative">
                    <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Name, phone, CNIC, or code..."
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
                            href="{{ route('delivery-staff.index') }}"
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

    <!-- Staff Table -->
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs min-h-[480px] flex flex-col">
        <div class="overflow-x-auto flex-1 pb-36">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase tracking-wider font-semibold">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">#</th>
                        <th class="py-3 px-4">Full Name</th>
                        <th class="py-3 px-4">Phone Number</th>
                        <th class="py-3 px-4">CNIC</th>
                        <th class="py-3 px-4">Vehicle Details</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                    @forelse ($staff as $person)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="py-3 px-4 text-center font-medium text-slate-500">
                                #{{ $loop->iteration }}
                            </td>
                            <td class="py-3 px-4 font-semibold text-slate-900 dark:text-slate-100 font-urdu" dir="auto">
                                <a
                                    href="{{ route('delivery-staff.edit', $person) }}"
                                    class="hover:text-accent-500 hover:underline transition-colors"
                                    title="Edit Staff Member"
                                >
                                    {{ $person->name }}
                                </a>
                                <div class="text-[10px] text-slate-400 flex items-center gap-1.5 flex-wrap font-normal">
                                    <span class="font-mono text-slate-500 dark:text-slate-400">{{ $person->code }}</span>
                                    @if ($person->ntn)
                                        <span>• NTN: <strong class="font-mono text-slate-600 dark:text-slate-300">{{ $person->ntn }}</strong></span>
                                    @endif
                                    @if ($person->email)
                                        <span>• {{ $person->email }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-400">
                                {{ $person->phone ?? '—' }}
                            </td>
                            <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-400">
                                {{ $person->cnic ?? '—' }}
                            </td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-400">
                                @if ($person->vehicle_type || $person->vehicle_reg_no)
                                    <span>{{ $person->vehicle_type ?? 'Vehicle' }}</span>
                                    @if ($person->vehicle_reg_no)
                                        <span class="font-mono text-slate-500">({{ $person->vehicle_reg_no }})</span>
                                    @endif
                                @else
                                    <span>—</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <form method="POST" action="{{ route('delivery-staff.toggle-status', $person) }}" class="inline">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium border cursor-pointer {{ $person->is_active ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-500' }}"
                                        title="Click to toggle status"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full {{ $person->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        <span>{{ $person->is_active ? 'Active' : 'Inactive' }}</span>
                                    </button>
                                </form>
                            </td>
                            <td class="py-3 px-4 text-right">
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
                                                href="{{ route('delivery-staff.edit', $person) }}"
                                                class="flex items-center gap-2 px-3 py-1.5 text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"
                                            >
                                                <i class="ri-edit-line text-sm text-slate-400"></i>
                                                <span>Edit Staff</span>
                                            </a>
                                            <button
                                                type="button"
                                                onclick="window.openPrintModal('{{ route('print.delivery-run-sheet', $person->code) }}', 'Delivery Run Sheet — {{ addslashes($person->name) }}'); open = false;"
                                                class="w-full flex items-center gap-2 px-3 py-1.5 text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 text-left cursor-pointer"
                                            >
                                                <i class="ri-printer-line text-sm text-slate-400"></i>
                                                <span>Print Run Sheet</span>
                                            </button>
                                            @if($person->account_id)
                                                <a
                                                    href="{{ route('reports.ledger', ['account_id' => $person->account_id]) }}"
                                                    class="flex items-center gap-2 px-3 py-1.5 text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"
                                                >
                                                    <i class="ri-booklet-line text-sm text-slate-400"></i>
                                                    <span>Account Ledger</span>
                                                </a>
                                            @endif
                                        </div>
                                        <div class="py-1">
                                            <form
                                                method="POST"
                                                action="{{ route('delivery-staff.destroy', $person) }}"
                                                onsubmit="return confirm('Delete staff member {{ $person->name }}? This cannot be undone.');"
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
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400 dark:text-slate-500">
                                <i class="ri-team-line text-4xl block mb-2 text-slate-300 dark:text-slate-600"></i>
                                <p class="text-sm font-medium">No delivery staff members found.</p>
                                <p class="text-xs mt-1">Register delivery staff to enable assigning consignments for local dispatch.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($staff->hasPages())
            <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                {{ $staff->links() }}
            </div>
        @endif
    </div>
</x-layouts.dashboard>
