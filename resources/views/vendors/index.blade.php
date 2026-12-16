<x-layouts.dashboard title="Transporters & Vendors">
    <div class="space-y-6" x-data="{ createModalOpen: false, editModalOpen: false, activeVendor: null }">

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Transporters & Vendors
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Manage cargo suppliers, truck owners, and goods transporters from across Pakistan.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    onclick="window.openPrint('{{ route('print.reports.vendors', request()->only('q')) }}', 'Vendors Directory')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold cursor-pointer shadow-xs transition-colors"
                    title="Print Vendors Directory"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
                <a
                    href="{{ route('vendors.payments.index') }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 font-semibold text-xs hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                >
                    <i class="ri-refund-2-line text-base text-accent-500"></i>
                    <span>Payouts History</span>
                </a>
                <button
                    @click="createModalOpen = true"
                    type="button"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-accent-500 text-white font-semibold text-xs hover:bg-accent-600 transition-colors shadow-xs cursor-pointer"
                >
                    <i class="ri-add-line text-base"></i>
                    <span>New Transporter / Vendor</span>
                </button>
            </div>
        </div>

        <!-- Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Transporters</span>
                <p class="text-2xl font-bold text-slate-900 dark:text-slate-100 mt-1">{{ $stats['total'] }}</p>
            </div>
            <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                <span class="text-xs font-semibold text-emerald-600 uppercase tracking-wider">Active Vendors</span>
                <p class="text-2xl font-bold text-slate-900 dark:text-slate-100 mt-1">{{ $stats['active'] }}</p>
            </div>
            <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                <span class="text-xs font-semibold text-rose-600 uppercase tracking-wider">Total Payable Balance</span>
                <p class="text-2xl font-mono font-bold text-rose-600 dark:text-rose-400 mt-1">
                    Rs. {{ number_format($stats['total_payable'], 2) }}
                </p>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <form method="GET" action="{{ route('vendors.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end text-xs">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Search</label>
                    <div class="relative">
                        <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input
                            type="text"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Vendor name, phone, code..."
                            class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Origin City</label>
                    <select name="city" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                        <option value="">All Cities</option>
                        @foreach($cities ?? [] as $c)
                            <option value="{{ $c }}" @selected(request('city') === $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Status &amp; Balance</label>
                    <div class="grid grid-cols-2 gap-2">
                        <select name="status" class="w-full px-2.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                            <option value="">All Status</option>
                            <option value="active" @selected(request('status') === 'active')>Active</option>
                            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                        </select>
                        <select name="balance_filter" class="w-full px-2.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                            <option value="">All Balances</option>
                            <option value="payable" @selected(request('balance_filter') === 'payable')>Payable &gt; 0</option>
                            <option value="settled" @selected(request('balance_filter') === 'settled')>Settled</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-semibold text-xs transition cursor-pointer">
                        <i class="ri-filter-3-line mr-1"></i>Filter
                    </button>
                    @if(request()->anyFilled(['q', 'city', 'status', 'balance_filter']))
                        <a href="{{ route('vendors.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 text-xs" title="Reset filters">
                            <i class="ri-refresh-line"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Vendors Table -->
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs min-h-[480px] flex flex-col">
            <div class="overflow-x-auto flex-1 pb-36">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50/75 dark:bg-slate-950/75 border-b border-slate-200 dark:border-slate-800 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="py-3 px-4">Code</th>
                            <th class="py-3 px-4">Vendor / Transporter Name</th>
                            <th class="py-3 px-4">Origin City</th>
                            <th class="py-3 px-4">Phone</th>
                            <th class="py-3 px-4 text-right">Payable Balance</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 font-medium text-slate-700 dark:text-slate-300">
                        @forelse($vendors as $vendor)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-slate-900 dark:text-slate-100">
                                    {{ $vendor->code }}
                                </td>
                                <td class="py-3 px-4 font-semibold text-slate-900 dark:text-slate-100">
                                    <div class="text-slate-900 dark:text-slate-100 font-semibold">{{ $vendor->name }}</div>
                                    <div class="text-[11px] text-slate-400 flex items-center gap-1.5 flex-wrap font-normal">
                                        @if($vendor->ntn)
                                            <span>NTN: <strong class="font-mono text-slate-600 dark:text-slate-300">{{ $vendor->ntn }}</strong></span>
                                        @endif
                                        @if($vendor->email)
                                            <span>• {{ $vendor->email }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    {{ $vendor->city ?: '-' }}
                                </td>
                                <td class="py-3 px-4 font-mono text-xs">
                                    {{ $vendor->phone ?: '-' }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono">
                                    @if ((float)$vendor->balance > 0)
                                        <span class="font-bold text-rose-600 dark:text-rose-400">
                                            Rs. {{ number_format((float) $vendor->balance, 2) }}
                                        </span>
                                        <span class="ml-1 px-1.5 py-0.2 rounded text-[10px] font-bold bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">Cr</span>
                                    @elseif ((float)$vendor->balance < 0)
                                        <span class="font-bold text-emerald-600 dark:text-emerald-400">
                                            Rs. {{ number_format(abs((float) $vendor->balance), 2) }}
                                        </span>
                                        <span class="ml-1 px-1.5 py-0.2 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">Dr</span>
                                    @else
                                        <span class="text-slate-400">Rs. 0.00</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($vendor->is_active)
                                        <span class="inline-flex items-center gap-1 text-xs text-emerald-600 dark:text-emerald-400 font-semibold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-xs text-slate-400 font-semibold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Inactive
                                        </span>
                                    @endif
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
                                            class="absolute right-0 w-44 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xl py-1 z-30 divide-y divide-slate-100 dark:divide-slate-800"
                                            style="display: none;"
                                        >
                                            <div class="py-1">
                                                <a
                                                    href="{{ route('vendors.payments.index', ['vendor_id' => $vendor->id]) }}"
                                                    class="flex items-center gap-2 px-3 py-1.5 text-xs text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 font-semibold"
                                                >
                                                    <i class="ri-refund-2-line text-sm"></i>
                                                    <span>Pay Transporter</span>
                                                </a>
                                                <a
                                                    href="{{ route('vendors.show', $vendor) }}"
                                                    class="flex items-center gap-2 px-3 py-1.5 text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"
                                                >
                                                    <i class="ri-file-list-3-line text-sm text-slate-400"></i>
                                                    <span>View Statement</span>
                                                </a>
                                                <button
                                                    type="button"
                                                    onclick="window.openPrintModal('{{ route('print.vendor-ledger.a4', $vendor->code) }}', 'Vendor Statement — {{ addslashes($vendor->name) }}'); open = false;"
                                                    class="w-full flex items-center gap-2 px-3 py-1.5 text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 text-left cursor-pointer"
                                                >
                                                    <i class="ri-printer-line text-sm text-slate-400"></i>
                                                    <span>Print Ledger</span>
                                                </button>
                                                @if($vendor->account_id)
                                                    <a
                                                        href="{{ route('reports.ledger', ['account_id' => $vendor->account_id]) }}"
                                                        class="flex items-center gap-2 px-3 py-1.5 text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"
                                                    >
                                                        <i class="ri-booklet-line text-sm text-slate-400"></i>
                                                        <span>Account Ledger</span>
                                                    </a>
                                                @endif
                                            </div>

                                            <div class="py-1">
                                                <form method="POST" action="{{ route('vendors.toggle-status', $vendor) }}">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="w-full flex items-center gap-2 px-3 py-1.5 text-xs {{ $vendor->is_active ? 'text-amber-600 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/40' : 'text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' }} text-left cursor-pointer"
                                                    >
                                                        <i class="{{ $vendor->is_active ? 'ri-pause-circle-line' : 'ri-play-circle-line' }} text-sm"></i>
                                                        <span>{{ $vendor->is_active ? 'Deactivate' : 'Activate' }}</span>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <i class="ri-truck-line text-4xl block mb-2"></i>
                                    No vendors or transporters added yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($vendors->hasPages())
                <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                    {{ $vendors->links() }}
                </div>
            @endif
        </div>

        <!-- Create Vendor Modal -->
        <div
            x-show="createModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
        >
            <div
                @click.away="createModalOpen = false"
                class="w-full max-w-lg bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6 shadow-2xl"
            >
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100">Add New Transporter / Vendor</h3>
                    <button @click="createModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('vendors.store') }}" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Company / Transporter Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" required placeholder="e.g. Al-Madina Goods Karachi" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">NTN / Tax Number</label>
                            <input type="text" name="ntn" placeholder="e.g. 1234567-8" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Email (Optional)</label>
                            <input type="email" name="email" placeholder="vendor@transport.com" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">City / Station</label>
                            <input type="text" name="city" placeholder="e.g. Karachi, Multan, Faisalabad" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Phone Number</label>
                            <input type="text" name="phone" placeholder="0300-1234567" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Office Address</label>
                        <input type="text" name="address" placeholder="Truck Stand, Goods Transport Area..." class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Opening Date</label>
                            <input type="date" name="opening_date" value="{{ date('Y-m-d') }}" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                        </div>
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Opening Balance</label>
                            <input type="number" step="0.01" min="0" name="opening_balance" value="0.00" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                        </div>
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Type</label>
                            <select name="opening_balance_type" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                                <option value="credit" class="text-rose-600 font-bold" selected>Credit (Cr - Payable)</option>
                                <option value="debit" class="text-emerald-600 font-bold">Debit (Dr - Advance)</option>
                            </select>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-400">Creates a linked 2010-xxx Accounts Payable in Chart of Accounts with universal Dr (Green) / Cr (Red) tracking.</p>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="createModalOpen = false" class="px-4 py-2 text-sm font-semibold text-slate-600 hover:text-slate-800 dark:text-slate-400">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-accent-500 text-white font-semibold text-sm hover:bg-accent-600 shadow-sm cursor-pointer">Save Transporter</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-layouts.dashboard>

