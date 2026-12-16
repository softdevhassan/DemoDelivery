<x-layouts.dashboard title="Operations Dashboard & Analytics">
    <x-slot:header>
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <span>Operations Dashboard & Analytics</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                    Live
                </span>
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Real-time transport operations, incoming Lahore truck manifests, delivery tracking, and cash reconciliation.
            </p>
        </div>
        <div class="flex items-center flex-wrap gap-2">
            <button
                type="button"
                onclick="window.openCurrentPrintModal('Operations Dashboard & Analytics')"
                class="inline-flex items-center gap-1.5 bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold rounded-xl px-3.5 py-2 cursor-pointer shadow-xs transition-colors"
                title="Print Operations Dashboard"
            >
                <i class="ri-printer-line text-sm"></i>
                <span>Print</span>
            </button>
            <a
                href="{{ route('bilties.index') }}"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 font-medium text-xs transition shadow-xs"
            >
                <i class="ri-file-list-3-line text-sm"></i>
                <span>Bilties</span>
            </a>
        </div>
    </x-slot:header>

    <!-- Key Performance Stat Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
        <!-- Today's Trucks -->
        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Incoming Trucks</span>
                <div class="w-7 h-7 rounded-lg bg-blue-500/10 text-blue-500 flex items-center justify-center">
                    <i class="ri-truck-fill text-base"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                {{ number_format($todayTrucksCount) }}
            </p>
            <span class="text-[10px] text-slate-400 dark:text-slate-500 mt-1 block">Arrived today</span>
        </div>

        <!-- Today's Biltys -->
        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Today's Biltys</span>
                <div class="w-7 h-7 rounded-lg bg-indigo-500/10 text-indigo-500 flex items-center justify-center">
                    <i class="ri-article-line text-base"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                {{ number_format($todayBiltyCount) }}
            </p>
            <span class="text-[10px] text-slate-400 dark:text-slate-500 mt-1 block">Consignments created</span>
        </div>

        <!-- Pending Deliveries -->
        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pending Deliveries</span>
                <div class="w-7 h-7 rounded-lg bg-amber-500/10 text-amber-500 flex items-center justify-center">
                    <i class="ri-time-line text-base"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-amber-600 dark:text-amber-400">
                {{ number_format($pendingDeliveriesCount) }}
            </p>
            <span class="text-[10px] text-slate-400 dark:text-slate-500 mt-1 block">In warehouse / out</span>
        </div>

        <!-- Today's Cash Collected -->
        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Cash Collected</span>
                <div class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-500 flex items-center justify-center">
                    <i class="ri-money-dollar-circle-line text-base"></i>
                </div>
            </div>
            <p class="mt-2 text-xl font-bold tracking-tight text-emerald-600 dark:text-emerald-400 truncate">
                Rs. {{ number_format($todayCashCollected) }}
            </p>
            <span class="text-[10px] text-slate-400 dark:text-slate-500 mt-1 block">Received today</span>
        </div>

        <!-- Outstanding Monthly Credit -->
        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Monthly Credit</span>
                <div class="w-7 h-7 rounded-lg bg-rose-500/10 text-rose-500 flex items-center justify-center">
                    <i class="ri-wallet-3-line text-base"></i>
                </div>
            </div>
            <p class="mt-2 text-xl font-bold tracking-tight text-rose-600 dark:text-rose-400 truncate">
                Rs. {{ number_format($totalOutstandingCredit) }}
            </p>
            <span class="text-[10px] text-slate-400 dark:text-slate-500 mt-1 block">Total receivables</span>
        </div>

        <!-- Warehouse Packages -->
        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Warehouse Cargo</span>
                <div class="w-7 h-7 rounded-lg bg-purple-500/10 text-purple-500 flex items-center justify-center">
                    <i class="ri-archive-line text-base"></i>
                </div>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-purple-600 dark:text-purple-400">
                {{ number_format($totalPackagesInWarehouse) }}
            </p>
            <span class="text-[10px] text-slate-400 dark:text-slate-500 mt-1 block">Packages in store</span>
        </div>
    </div>

    <!-- Charts Row: Volume Trends & Breakdowns -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- 14-Day Freight Trend (Span 2 cols) -->
        <div class="lg:col-span-2 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">14-Day Freight Volume & Consignment Intake</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Daily booked freight amount (Rs.) and bilty intake counts</p>
                </div>
                <div class="flex items-center gap-3 text-xs">
                    <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                        <span class="w-3 h-3 rounded-sm bg-accent-500 inline-block"></span> Freight (Rs.)
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                        <span class="w-3 h-3 rounded-full bg-emerald-400 inline-block"></span> Bilty Count
                    </span>
                </div>
            </div>
            <div class="relative w-full h-72">
                <canvas id="freightVolumeChart"></canvas>
            </div>
        </div>

        <!-- Delivery Status Distribution -->
        <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Delivery Status Breakdown</h3>
                    <i class="ri-pie-chart-2-line text-slate-400 text-base"></i>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-4">Consignment distribution across warehouse and delivery pipeline</p>
                <div class="relative w-full h-52 flex items-center justify-center">
                    <canvas id="deliveryStatusChart"></canvas>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-800 grid grid-cols-2 gap-2 text-xs">
                @foreach ($statusLabels as $idx => $lbl)
                    <div class="flex items-center justify-between px-2 py-1 rounded-lg bg-slate-50 dark:bg-slate-800/50">
                        <span class="text-slate-600 dark:text-slate-400 text-[11px]">{{ $lbl }}</span>
                        <span class="font-bold text-slate-900 dark:text-slate-100">{{ $statusCounts[$idx] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Operations Two-Column Grid: Manifests & Credit Parties -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <!-- Recent Inward Truck Manifests -->
        <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Recent Inward Truck Manifests</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Incoming trucks received from Origin Hub</p>
                </div>
                <a href="{{ route('truck-arrivals.index') }}" class="text-xs font-medium text-accent-500 hover:text-accent-600">
                    View all manifests &rarr;
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 font-semibold text-[10px] uppercase">
                            <th class="py-2">Manifest</th>
                            <th class="py-2">Truck #</th>
                            <th class="py-2">Arrival</th>
                            <th class="py-2 text-center">Biltys</th>
                            <th class="py-2 text-right">Freight</th>
                            <th class="py-2 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        @forelse($recentArrivals as $arrival)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition">
                                <td class="py-2.5 font-medium text-slate-900 dark:text-slate-100">
                                    <a href="{{ route('truck-arrivals.show', $arrival->code) }}" class="hover:underline font-mono font-bold text-accent-500">
                                        {{ $arrival->challan_no ?: $arrival->code }}
                                    </a>
                                    <span class="block text-[10px] text-slate-400 font-mono">{{ $arrival->code }}</span>
                                </td>
                                <td class="py-2.5 font-bold text-slate-800 dark:text-slate-200">
                                    {{ $arrival->truck->truck_no ?? $arrival->truck_no ?? 'N/A' }}
                                </td>
                                <td class="py-2.5 text-slate-500 dark:text-slate-400">
                                    {{ $arrival->arrival_date ? \Carbon\Carbon::parse($arrival->arrival_date)->format('d M Y') : '-' }}
                                </td>
                                <td class="py-2.5 text-center font-semibold text-slate-700 dark:text-slate-300">
                                    {{ $arrival->actual_bilty_count > 0 ? $arrival->actual_bilty_count : $arrival->declared_bilty_count }}
                                </td>
                                <td class="py-2.5 text-right font-bold text-slate-900 dark:text-slate-100">
                                    Rs. {{ number_format((float)$arrival->total_freight_amount) }}
                                </td>
                                <td class="py-2.5 text-center">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            type="button"
                                            @click="window.openPrint('{{ route('print.truck-arrival.a4', $arrival->code) }}', 'A4 Cargo Manifest')"
                                            class="p-1 rounded-md text-slate-500 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800"
                                            title="Print A4 Manifest"
                                        >
                                            <i class="ri-printer-line text-sm"></i>
                                        </button>
                                        <a
                                            href="{{ route('truck-arrivals.show', $arrival->code) }}"
                                            class="p-1 rounded-md text-accent-500 hover:bg-accent-500/10"
                                            title="View Details"
                                        >
                                            <i class="ri-arrow-right-s-line text-base"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400">
                                    No incoming truck manifests recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top Credit Parties with Outstanding Receivables -->
        <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Top Monthly Credit Accounts</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Regular corporate clients settled at month-end</p>
                </div>
                <a href="{{ route('parties.index') }}" class="text-xs font-medium text-accent-500 hover:text-accent-600">
                    View all parties &rarr;
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 font-semibold text-[10px] uppercase">
                            <th class="py-2">Corporate Party</th>
                            <th class="py-2">Contact</th>
                            <th class="py-2 text-right">Outstanding Balance</th>
                            <th class="py-2 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        @forelse($topCreditParties as $party)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition">
                                <td class="py-2.5">
                                    <div class="font-bold text-slate-900 dark:text-slate-100">{{ $party->name }}</div>
                                </td>
                                <td class="py-2.5 text-slate-600 dark:text-slate-400">
                                    {{ $party->phone ?? 'N/A' }}
                                </td>
                                <td class="py-2.5 text-right font-bold text-rose-600 dark:text-rose-400">
                                    Rs. {{ number_format((float)$party->balance, 2) }}
                                </td>
                                <td class="py-2.5 text-center">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            type="button"
                                            @click="window.openPrint('{{ route('print.party-ledger.a4', $party->code) }}', 'Party Ledger Statement — {{ addslashes($party->name) }}')"
                                            class="p-1 rounded-md text-slate-500 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800"
                                            title="Print Monthly Statement"
                                        >
                                            <i class="ri-printer-line text-sm"></i>
                                        </button>
                                        <a
                                            href="{{ route('parties.show', $party->code) }}"
                                            class="p-1 rounded-md text-accent-500 hover:bg-accent-500/10"
                                            title="View Ledger"
                                        >
                                            <i class="ri-arrow-right-s-line text-base"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-slate-400">
                                    No pending credit accounts.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Printable Operational & Financial Reports Cards -->
    <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                    <i class="ri-printer-line text-accent-500"></i>
                    <span>Printable Operations & Financial Registers</span>
                </h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    One-click official A4 printable reports with universal print modal preview and audit controls.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <!-- 1. Bilty Consignments Register -->
            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/40 flex flex-col justify-between hover:border-accent-500/40 transition">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-900 dark:text-slate-100">
                            <i class="ri-file-list-3-line text-accent-500"></i>
                            <span>Bilty Consignments Register</span>
                        </span>
                        <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded bg-blue-500/10 text-blue-600 dark:text-blue-400">Operational</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Consignment bookings with senders, receivers, payment modes, charges, and delivery statuses.
                    </p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                    <a href="{{ route('bilties.index') }}" class="text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-accent-500">
                        View List &rarr;
                    </a>
                    <button
                        type="button"
                        onclick="window.openPrint('{{ route('print.reports.bilty-register') }}', 'Bilty Consignments Register')"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold shadow-xs cursor-pointer transition-colors"
                        title="Print Bilty Register"
                    >
                        <i class="ri-printer-line text-xs"></i>
                        <span>Print Report</span>
                    </button>
                </div>
            </div>

            <!-- 2. Truck Arrivals Manifests Register -->
            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/40 flex flex-col justify-between hover:border-accent-500/40 transition">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-900 dark:text-slate-100">
                            <i class="ri-truck-line text-accent-500"></i>
                            <span>Truck Vouchers & Manifests</span>
                        </span>
                        <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">Logistics</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Summary of incoming Lahore truck manifests, challan numbers, freight totals, and bilty counts.
                    </p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                    <a href="{{ route('truck-arrivals.index') }}" class="text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-accent-500">
                        View List &rarr;
                    </a>
                    <button
                        type="button"
                        onclick="window.openPrint('{{ route('print.reports.truck-arrivals') }}', 'Truck Manifests Register')"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold shadow-xs cursor-pointer transition-colors"
                        title="Print Truck Arrivals Report"
                    >
                        <i class="ri-printer-line text-xs"></i>
                        <span>Print Report</span>
                    </button>
                </div>
            </div>

            <!-- 3. Cash Collections Register -->
            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/40 flex flex-col justify-between hover:border-accent-500/40 transition">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-900 dark:text-slate-100">
                            <i class="ri-money-dollar-circle-line text-accent-500"></i>
                            <span>Cash Collections Register</span>
                        </span>
                        <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded bg-amber-500/10 text-amber-600 dark:text-amber-400">Cash Flow</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Daily cash collections, payment vouchers, party receipts, and delivery cashier handovers.
                    </p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                    <a href="{{ route('payments.index') }}" class="text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-accent-500">
                        View List &rarr;
                    </a>
                    <button
                        type="button"
                        onclick="window.openPrint('{{ route('print.reports.payments') }}', 'Cash Collections Register')"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold shadow-xs cursor-pointer transition-colors"
                        title="Print Collections Report"
                    >
                        <i class="ri-printer-line text-xs"></i>
                        <span>Print Report</span>
                    </button>
                </div>
            </div>

            <!-- 4. Corporate Parties Directory & Receivables -->
            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/40 flex flex-col justify-between hover:border-accent-500/40 transition">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-900 dark:text-slate-100">
                            <i class="ri-community-line text-accent-500"></i>
                            <span>Corporate Parties & Receivables</span>
                        </span>
                        <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded bg-purple-500/10 text-purple-600 dark:text-purple-400">Credit</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Monthly credit clients, credit limits, outstanding receivable balances, and contact details.
                    </p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                    <a href="{{ route('parties.index') }}" class="text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-accent-500">
                        View List &rarr;
                    </a>
                    <button
                        type="button"
                        onclick="window.openPrint('{{ route('print.reports.parties') }}', 'Parties Directory & Receivables')"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold shadow-xs cursor-pointer transition-colors"
                        title="Print Parties Report"
                    >
                        <i class="ri-printer-line text-xs"></i>
                        <span>Print Report</span>
                    </button>
                </div>
            </div>

            <!-- 5. General Ledger Audit Statement -->
            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/40 flex flex-col justify-between hover:border-accent-500/40 transition">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-900 dark:text-slate-100">
                            <i class="ri-book-open-line text-accent-500"></i>
                            <span>Account Ledger Audit</span>
                        </span>
                        <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">Financial</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Chronological double-entry transactions, contra references, running balances, and journal entries.
                    </p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                    <a href="{{ route('reports.ledger') }}" class="text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-accent-500">
                        View Ledger &rarr;
                    </a>
                    <button
                        type="button"
                        onclick="window.openPrint('{{ route('reports.ledger', ['print' => 1]) }}', 'General Ledger')"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold shadow-xs cursor-pointer transition-colors"
                        title="Print General Ledger"
                    >
                        <i class="ri-printer-line text-xs"></i>
                        <span>Print Report</span>
                    </button>
                </div>
            </div>

            <!-- 6. Trial Balance Verification -->
            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/40 flex flex-col justify-between hover:border-accent-500/40 transition">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-900 dark:text-slate-100">
                            <i class="ri-scales-3-line text-accent-500"></i>
                            <span>Trial Balance Verification</span>
                        </span>
                        <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded bg-indigo-500/10 text-indigo-600 dark:text-indigo-400">Financial</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Mathematical balance verification of all accounts ensuring debit equals credit across 5 standard heads.
                    </p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                    <a href="{{ route('reports.trial-balance') }}" class="text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-accent-500">
                        View Trial Balance &rarr;
                    </a>
                    <button
                        type="button"
                        onclick="window.openPrint('{{ route('reports.trial-balance', ['print' => 1]) }}', 'Trial Balance')"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold shadow-xs cursor-pointer transition-colors"
                        title="Print Trial Balance"
                    >
                        <i class="ri-printer-line text-xs"></i>
                        <span>Print Report</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart.js 4 Initialization Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof Chart === 'undefined') {
                console.warn('Chart.js not loaded');
                return;
            }

            const isDark = document.documentElement.classList.contains('dark');
            const gridColor = isDark ? 'rgba(51, 65, 85, 0.4)' : 'rgba(226, 232, 240, 0.8)';
            const textColor = isDark ? '#94a3b8' : '#64748b';

            // 1. Freight & Consignment Combo Chart
            const freightCtx = document.getElementById('freightVolumeChart');
            if (freightCtx) {
                new Chart(freightCtx, {
                    type: 'bar',
                    data: {
                        labels: @json($daysLabels),
                        datasets: [
                            {
                                type: 'bar',
                                label: 'Freight (Rs.)',
                                data: @json($freightData),
                                backgroundColor: isDark ? 'rgba(99, 102, 241, 0.75)' : 'rgba(79, 70, 229, 0.85)',
                                borderColor: 'transparent',
                                borderRadius: 6,
                                yAxisID: 'yFreight',
                                order: 2
                            },
                            {
                                type: 'line',
                                label: 'Bilty Count',
                                data: @json($biltyCountData),
                                borderColor: '#10b981',
                                backgroundColor: 'rgba(16, 185, 129, 0.15)',
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                pointBackgroundColor: '#10b981',
                                pointRadius: 3,
                                yAxisID: 'yCount',
                                order: 1
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false,
                        },
                        scales: {
                            x: {
                                grid: { color: gridColor },
                                ticks: { color: textColor, font: { size: 10 } }
                            },
                            yFreight: {
                                type: 'linear',
                                position: 'left',
                                grid: { color: gridColor },
                                ticks: {
                                    color: textColor,
                                    font: { size: 10 },
                                    callback: function(value) {
                                        return 'Rs.' + (value >= 1000 ? (value / 1000).toFixed(0) + 'k' : value);
                                    }
                                }
                            },
                            yCount: {
                                type: 'linear',
                                position: 'right',
                                grid: { drawOnChartArea: false },
                                ticks: { color: '#10b981', font: { size: 10 } }
                            }
                        },
                        plugins: {
                            legend: { display: false }
                        }
                    }
                });
            }

            // 2. Delivery Status Doughnut Chart
            const statusCtx = document.getElementById('deliveryStatusChart');
            if (statusCtx) {
                new Chart(statusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: @json($statusLabels),
                        datasets: [{
                            data: @json($statusCounts),
                            backgroundColor: [
                                '#64748b', // in_warehouse
                                '#f59e0b', // assigned
                                '#0ea5e9', // out_for_delivery
                                '#10b981', // delivered
                                '#f43f5e'  // returned
                            ],
                            borderWidth: 2,
                            borderColor: isDark ? '#0f172a' : '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        cutout: '65%'
                    }
                });
            }
        });
    </script>
</x-layouts.dashboard>
