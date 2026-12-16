<x-layouts.dashboard title="Truck Vouchers">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 dark:text-slate-500 mb-1">
                <span>Operations</span>
                <i class="ri-arrow-right-s-line"></i>
                <span class="text-slate-600 dark:text-slate-300">Truck Vouchers</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2.5">
                <i class="ri-inbox-archive-line text-accent-500"></i>
                <span>Truck Vouchers</span>
            </h1>
        </div>
        <div class="flex items-center gap-2.5">
            @if ($isTrash ?? false)
                <a
                    href="{{ route('truck-arrivals.index') }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors"
                >
                    <i class="ri-arrow-left-line text-sm"></i>
                    <span>Back to Active</span>
                </a>
            @else
                <a
                    href="{{ route('truck-arrivals.index', ['trash' => 1]) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-rose-200 dark:border-rose-900/50 bg-rose-50/70 dark:bg-rose-950/20 hover:bg-rose-100 dark:hover:bg-rose-950/40 text-rose-600 dark:text-rose-400 text-xs font-semibold transition-colors"
                >
                    <i class="ri-delete-bin-line text-sm"></i>
                    <span>Trash ({{ $trashCount ?? 0 }})</span>
                </a>
            @endif
            @if (auth()->user()?->isAdmin())
                <button
                    type="button"
                    onclick="window.openPrint('{{ route('print.reports.truck-arrivals', request()->all()) }}', 'Truck Vouchers Register')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold cursor-pointer transition-colors shadow-xs"
                    title="Print Truck Vouchers Register"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
            @endif
            <a
                href="{{ route('truck-arrivals.create') }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold shadow-xs transition-colors"
            >
                <i class="ri-add-line text-sm"></i>
                <span>New Voucher</span>
            </a>
        </div>
    </x-slot:header>

    <div class="space-y-6">
        <p class="text-xs text-slate-500 dark:text-slate-400">Totals exclude drafts. Drafts stay in the list until finalized or deleted.</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">Transport Freight</span>
                    <span class="text-xl font-bold font-mono text-blue-600 dark:text-blue-400 mt-0.5 block">Rs. {{ number_format($totalTransportFreightSum ?? 0, 0) }}</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-blue-500/10 text-blue-600 flex items-center justify-center text-lg">
                    <i class="ri-truck-line"></i>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">Service</span>
                    <span class="text-xl font-bold font-mono text-emerald-600 dark:text-emerald-400 mt-0.5 block">Rs. {{ number_format($totalServiceSum ?? 0, 0) }}</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center text-lg">
                    <i class="ri-settings-3-line"></i>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">Total Labour</span>
                    <span class="text-xl font-bold font-mono text-amber-600 dark:text-amber-400 mt-0.5 block">Rs. {{ number_format($totalLabourSum, 0) }}</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center text-lg">
                    <i class="ri-hand-coin-line"></i>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block">Total Net Freight</span>
                    <span class="text-xl font-bold font-mono text-emerald-600 dark:text-emerald-400 mt-0.5 block">Rs. {{ number_format($totalNetSum, 0) }}</span>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center text-lg">
                    <i class="ri-money-dollar-circle-line"></i>
                </div>
            </div>
        </div>

        <!-- Filter Card -->
        <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <form method="GET" action="{{ route('truck-arrivals.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
                @if ($isTrash ?? false)
                    <input type="hidden" name="trash" value="1">
                @endif
                <!-- Search -->
                <div class="lg:col-span-2">
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Search Vouchers</label>
                    <div class="relative">
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Code (TA...), Voucher #, Driver, Truck Plate..."
                            class="w-full pl-8 pr-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                        <i class="ri-search-line absolute left-2.5 top-2.5 text-slate-400"></i>
                    </div>
                </div>

                <!-- Vendor Filter -->
                <div>
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Filter by Vendor</label>
                    <x-searchable-select
                        name="vendor_id"
                        :options="collect($vendors)->map(fn($v) => ['value' => (string) $v->id, 'label' => $v->name, 'sublabel' => $v->city ?? 'Vendor'])->prepend(['value' => '', 'label' => 'All Vendors', 'sublabel' => null])->all()"
                        :value="request('vendor_id')"
                        placeholder="All Vendors"
                    />
                </div>

                <!-- Status Filter -->
                <div>
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Status</label>
                    <select
                        name="status"
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                    >
                        <option value="">All Statuses</option>
                        <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                        <option value="finalized" @selected(request('status') === 'finalized')>Finalized</option>
                        <option value="paid" @selected(request('status') === 'paid')>PAID</option>
                        <option value="partial" @selected(request('status') === 'partial')>PARTIAL PAID</option>
                        <option value="unpaid" @selected(request('status') === 'unpaid')>UN-PAID</option>
                    </select>
                </div>

                <!-- Date From -->
                <div>
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Date From</label>
                    <input
                        type="date"
                        name="from_date"
                        value="{{ request('from_date', request('date_from')) }}"
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                    >
                </div>

                <!-- Date To & Submit -->
                <div>
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Date To</label>
                    <div class="flex items-center gap-1.5">
                        <input
                            type="date"
                            name="to_date"
                            value="{{ request('to_date', request('date_to')) }}"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                        <button
                            type="submit"
                            class="px-3 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-semibold transition-colors shrink-0"
                            title="Filter"
                        >
                            <i class="ri-filter-line"></i>
                        </button>
                        @if (request()->anyFilled(['search', 'vendor_id', 'status', 'from_date', 'to_date', 'date_from', 'date_to']))
                            <a
                                href="{{ route('truck-arrivals.index', ($isTrash ?? false) ? ['trash' => 1] : []) }}"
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

        <!-- Manifests Table Card -->
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs min-h-[480px] flex flex-col">
            <div class="overflow-x-auto flex-1 pb-36">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 font-semibold tracking-wider uppercase text-[11px]">
                            <th class="py-3 px-4">Voucher #</th>
                            <th class="py-3 px-4">Arrival Date</th>
                            <th class="py-3 px-4">Vendor & Truck</th>
                            <th class="py-3 px-4">Driver</th>
                            <th class="py-3 px-4 text-center">Bilty Count</th>
                            <th class="py-3 px-4 text-right">Amounts Breakdown</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center w-14">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        @forelse ($manifests as $manifest)
                            <tr class="transition-colors {{ $manifest->status === 'draft' && !($isTrash ?? false) ? 'bg-amber-50/70 dark:bg-amber-950/20 hover:bg-amber-100/60 dark:hover:bg-amber-950/30 border-l-4 border-l-amber-500' : 'hover:bg-slate-50/70 dark:hover:bg-slate-800/40' }}">
                                <!-- Challan # Primary Link -->
                                <td class="py-3 px-4 font-mono">
                                    @if ($isTrash ?? false)
                                        <span class="font-bold text-slate-500 dark:text-slate-400 inline-flex items-center gap-1.5 text-xs">
                                            <i class="ri-delete-bin-line text-sm text-rose-400"></i>
                                            <span>{{ $manifest->challan_no ?: $manifest->code }}</span>
                                        </span>
                                    @elseif ($manifest->status === 'draft')
                                        <a href="{{ route('truck-arrivals.draft', $manifest->code) }}" class="font-bold text-amber-700 dark:text-amber-400 hover:underline inline-flex items-center gap-1.5 text-xs">
                                            <i class="ri-edit-line text-sm"></i>
                                            <span>{{ $manifest->challan_no ?: $manifest->code }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-sans font-bold uppercase bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-500/30">Draft</span>
                                        </a>
                                    @else
                                        <a href="{{ route('truck-arrivals.show', $manifest->code) }}" class="font-bold text-accent-600 dark:text-accent-400 hover:underline inline-flex items-center gap-1.5 text-xs">
                                            <i class="ri-file-list-3-line text-sm"></i>
                                            <span>{{ $manifest->challan_no ?: $manifest->code }}</span>
                                        </a>
                                    @endif
                                    <span class="block text-[11px] text-slate-400 font-sans mt-0.5">{{ $manifest->code }}</span>
                                </td>

                                <!-- Arrival Date -->
                                <td class="py-3 px-4 text-slate-700 dark:text-slate-300">
                                    {{ $manifest->arrival_date ? $manifest->arrival_date->format('d M, Y') : '—' }}
                                    <span class="block text-[10px] text-slate-400">{{ $manifest->origin_station }}</span>
                                </td>

                                <!-- Vendor & Truck -->
                                <td class="py-3 px-4">
                                    <span class="font-bold text-slate-900 dark:text-slate-100 block">{{ $manifest->truck_no ?? $manifest->truck->truck_no ?? 'Vehicle' }}</span>
                                    <span class="text-[11px] text-slate-400">{{ $manifest->vendor->name ?? $manifest->truck->transporter_name ?? 'Vendor Transporter' }}</span>
                                </td>

                                <!-- Driver -->
                                <td class="py-3 px-4 text-slate-600 dark:text-slate-400">
                                    <span class="font-medium text-slate-900 dark:text-slate-100 block">{{ $manifest->driver_name ?: ($manifest->truck->driver_name ?? '—') }}</span>
                                    <span class="text-[11px] font-mono text-slate-400">{{ $manifest->driver_phone ?: ($manifest->truck->driver_phone ?? '') }}</span>
                                </td>

                                <!-- Bilty Count -->
                                <td class="py-3 px-4 text-center">
                                    <span class="font-mono font-bold text-slate-900 dark:text-slate-100">
                                        {{ $manifest->bilties_count ?: $manifest->actual_bilty_count }}
                                    </span>
                                    <span class="text-slate-400 text-[10px] block">bilties</span>
                                </td>

                                <!-- Amounts Breakdown -->
                                <td class="py-3 px-4 text-right font-mono">
                                    <div class="font-bold text-slate-900 dark:text-slate-100 text-xs">
                                        Rs. {{ number_format((float) ($manifest->bilties->sum('net_amount') ?: $manifest->total_freight_amount), 0) }}
                                        <span class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">Net</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 space-x-1">
                                        <span title="Inward Freight">Fr: <strong class="text-accent-600 dark:text-accent-400 font-semibold">{{ number_format((float) $manifest->total_freight_amount, 0) }}</strong></span>
                                        <span>•</span>
                                        <span title="Local Unloading Labour">Lab: {{ number_format((float) $manifest->bilties->sum('labour_amount'), 0) }}</span>
                                    </div>
                                </td>

                                <!-- Status Badge -->
                                <td class="py-3 px-4 text-center">
                                    @php
                                        $paymentStatus = $manifest->status === 'draft' ? 'draft' : $manifest->payment_status;
                                    @endphp
                                    @if ($paymentStatus === 'draft')
                                        <span class="text-xs font-semibold text-amber-600">Draft</span>
                                    @elseif ($paymentStatus === 'paid')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                            <i class="ri-checkbox-circle-fill text-[10px]"></i>
                                            PAID
                                        </span>
                                    @elseif ($paymentStatus === 'partial')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                            <i class="ri-pie-chart-line text-[10px]"></i>
                                            PARTIAL PAID
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">
                                            <i class="ri-close-circle-fill text-[10px]"></i>
                                            UN-PAID
                                        </span>
                                    @endif
                                    @if($paymentStatus !== 'draft')
                                    @if($manifest->remaining_balance > 0 && $manifest->total_paid_to_vendor > 0)
                                        <div class="text-[10px] font-mono text-slate-500 dark:text-slate-400 mt-0.5">
                                            Due: Rs {{ number_format($manifest->remaining_balance, 0) }}
                                        </div>
                                    @endif
                                    <div class="text-[9px] text-slate-400 font-medium mt-0.5">
                                        {{ ucfirst($manifest->status) }}
                                    </div>
                                    @endif
                                </td>

                                <!-- Actions Dropdown (3 Vertical Dots) -->
                                <td class="py-3 px-4 text-center">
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
                                            class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 transition-colors focus:outline-none cursor-pointer"
                                            title="Actions"
                                        >
                                            <i class="ri-more-2-fill text-base"></i>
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
                                            class="absolute right-0 w-48 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xl py-1.5 z-50 text-xs text-left"
                                            style="display: none;"
                                        >
                                            @if ($isTrash ?? false)
                                                <form method="POST" action="{{ route('truck-arrivals.restore', $manifest->code) }}" onsubmit="return confirm('Restore voucher {{ $manifest->code }} and all its bilties & accounting entries?')" class="block">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="w-full flex items-center gap-2 px-3 py-2 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 transition-colors text-left cursor-pointer"
                                                    >
                                                        <i class="ri-history-line text-sm"></i>
                                                        <span>Restore</span>
                                                    </button>
                                                </form>
                                            @elseif ($manifest->status === 'draft')
                                                <a
                                                    href="{{ route('truck-arrivals.draft', $manifest->code) }}"
                                                    class="flex items-center gap-2 px-3 py-2 text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-950/30 transition-colors"
                                                >
                                                    <i class="ri-edit-line text-sm"></i>
                                                    <span>Complete Draft</span>
                                                </a>
                                                <form method="POST" action="{{ route('truck-arrivals.destroy', $manifest->code) }}" onsubmit="return confirm('Are you sure you want to delete this draft voucher?')" class="block">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="w-full flex items-center gap-2 px-3 py-2 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors text-left cursor-pointer"
                                                    >
                                                        <i class="ri-delete-bin-line text-sm"></i>
                                                        <span>Delete Draft</span>
                                                    </button>
                                                </form>
                                            @else
                                                <a
                                                    href="{{ route('truck-arrivals.show', $manifest->code) }}"
                                                    class="flex items-center gap-2 px-3 py-2 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
                                                >
                                                    <i class="ri-file-list-3-line text-sm text-slate-400"></i>
                                                    <span>View Challan</span>
                                                </a>
                                                <button
                                                    type="button"
                                                    onclick="window.openPrint('{{ route('print.voucher.bilties.a4', $manifest->code) }}', 'Voucher #{{ $manifest->challan_no ?: $manifest->code }} All Bilties')"
                                                    class="w-full flex items-center gap-2 px-3 py-2 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 transition-colors text-left cursor-pointer"
                                                >
                                                    <i class="ri-printer-line text-sm"></i>
                                                    <span>Print All Bilties</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    onclick="window.openPrint('{{ route('print.truck-arrival.a4', $manifest->code) }}', 'Truck Challan #{{ $manifest->challan_no ?: $manifest->code }}')"
                                                    class="w-full flex items-center gap-2 px-3 py-2 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors text-left cursor-pointer"
                                                >
                                                    <i class="ri-file-paper-2-line text-sm text-slate-400"></i>
                                                    <span>Print Truck Challan</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    onclick="window.openPrint('{{ route('print.truck-arrival.driver', $manifest->code) }}', 'Driver Challan #{{ $manifest->challan_no ?: $manifest->code }}')"
                                                    class="w-full flex items-center gap-2 px-3 py-2 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors text-left cursor-pointer"
                                                >
                                                    <i class="ri-steering-2-line text-sm text-slate-400"></i>
                                                    <span>Print Driver Copy</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    onclick="window.openPrint('{{ route('print.run-sheet.a4', $manifest->code) }}', 'Run Sheet #{{ $manifest->challan_no ?: $manifest->code }}')"
                                                    class="w-full flex items-center gap-2 px-3 py-2 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors text-left cursor-pointer"
                                                >
                                                    <i class="ri-file-list-2-line text-sm text-slate-400"></i>
                                                    <span>Print Run Sheet</span>
                                                </button>
                                                @if (auth()->user()?->isAdmin())
                                                    <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                                                    <a
                                                        href="{{ route('truck-arrivals.edit', $manifest->code) }}"
                                                        class="flex items-center gap-2 px-3 py-2 text-accent-600 dark:text-accent-400 hover:bg-accent-50 dark:hover:bg-accent-950/30 transition-colors"
                                                    >
                                                        <i class="ri-edit-line text-sm"></i>
                                                        <span>Edit Voucher</span>
                                                    </a>
                                                @endif
                                                <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                                                <form method="POST" action="{{ route('truck-arrivals.destroy', $manifest->code) }}" onsubmit="return confirm('Move voucher {{ $manifest->code }} to trash? Related bilties, payments, and accounting entries will be soft-deleted.')" class="block">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="w-full flex items-center gap-2 px-3 py-2 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors text-left cursor-pointer"
                                                    >
                                                        <i class="ri-delete-bin-line text-sm"></i>
                                                        <span>Delete Voucher</span>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-400">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center mx-auto mb-3 text-slate-400">
                                        <i class="ri-inbox-archive-line text-2xl"></i>
                                    </div>
                                    <p class="font-medium text-slate-600 dark:text-slate-300">No truck vouchers found</p>
                                    <p class="text-xs text-slate-400 mt-1">Get started by recording a new incoming truck from Lahore</p>
                                    <div class="mt-4">
                                        <a
                                            href="{{ route('truck-arrivals.create') }}"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold shadow-xs transition-colors"
                                        >
                                            <i class="ri-add-line"></i>
                                            <span>New Voucher</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($manifests->hasPages())
                <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                    {{ $manifests->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.dashboard>
