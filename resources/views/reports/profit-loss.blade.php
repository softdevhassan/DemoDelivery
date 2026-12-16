<x-layouts.dashboard title="Profit & Loss Statement">
    <div class="space-y-6">

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Profit & Loss Statement
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Income statement showing cargo revenue, direct transportation costs, gross margin, and net profitability.
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    onclick="window.openCurrentPrintModal('Profit & Loss Statement')"
                    class="inline-flex items-center gap-1.5 bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold rounded-xl px-3.5 py-2 cursor-pointer shadow-xs transition-colors"
                    title="Print Profit & Loss Statement"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <form method="GET" action="{{ route('reports.profit-loss') }}" class="flex flex-wrap items-end gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1.5">From Date</label>
                    <input type="date" name="from_date" value="{{ $fromDate }}" class="px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1.5">To Date</label>
                    <input type="date" name="to_date" value="{{ $toDate }}" class="px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                </div>

                <button type="submit" class="px-5 py-2 rounded-xl bg-accent-500 text-white font-semibold text-sm hover:bg-accent-600 transition-colors shadow-sm cursor-pointer">
                    Generate Statement
                </button>
            </form>
        </div>

        <!-- Summary KPI Cards -->
        @php
            $totalExpenses = $statement['total_expenses'] ?? ($statement['total_direct_cost'] + $statement['total_operating_expense']);
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <!-- 1. Total Revenue / Income -->
            <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider flex items-center justify-between">
                    <span>Total Revenue / Income</span>
                    <i class="ri-line-chart-line text-sm text-emerald-500"></i>
                </span>
                <p class="text-xl font-mono font-bold text-emerald-600 dark:text-emerald-400 mt-1">
                    Rs. {{ number_format($statement['total_revenue'], 2) }}
                </p>
                <span class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5 block">All billed freight, service &amp; commission income</span>
            </div>

            <!-- 2. Total Direct & Operating Expenses -->
            <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                <span class="text-xs font-semibold text-rose-600 uppercase tracking-wider flex items-center justify-between">
                    <span>Total Direct &amp; Operating Expenses</span>
                    <i class="ri-truck-line text-sm text-rose-500"></i>
                </span>
                <p class="text-xl font-mono font-bold text-rose-600 dark:text-rose-400 mt-1">
                    Rs. {{ number_format($totalExpenses, 2) }}
                </p>
                <span class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5 block">Linehaul, truck hire, salaries &amp; office expenses</span>
            </div>

            <!-- 3. Net Profit / (Loss) -->
            <div class="p-5 rounded-2xl border {{ $statement['net_profit'] >= 0 ? 'border-emerald-500/40 bg-emerald-50/20 dark:bg-emerald-950/20' : 'border-rose-500/40 bg-rose-50/20 dark:bg-rose-950/20' }}">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider {{ $statement['net_profit'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                        Net Profit / (Loss)
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold {{ $statement['net_profit'] >= 0 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200' : 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-200' }}">
                        {{ $statement['net_profit'] >= 0 ? 'PROFIT' : 'LOSS' }}
                    </span>
                </div>
                <p class="text-2xl font-mono font-extrabold mt-1 {{ $statement['net_profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                    Rs. {{ number_format($statement['net_profit'], 2) }}
                </p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 block">
                    Total Revenue minus Total Expenses (includes accrued vendor freight costs).
                </span>
            </div>
        </div>

        <!-- Profit and Loss Breakdown Card -->
        <div class="rounded-3xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden p-6 space-y-6">

            <!-- 1. Revenue Section (4000 Series) -->
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-900 dark:text-slate-100 pb-2 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                    <div>
                        <span>1. Total Operating Revenue</span>
                        <span class="text-xs font-normal text-slate-400 ml-2 font-mono">(4000 Series)</span>
                    </div>
                    <span class="font-mono text-emerald-600 dark:text-emerald-400 font-bold">Rs. {{ number_format($statement['total_revenue'], 2) }}</span>
                </h3>
                <div class="divide-y divide-slate-100 dark:divide-slate-800/40 mt-2">
                    @forelse($statement['revenues'] as $rev)
                        <div class="py-2 flex items-center justify-between text-sm">
                            <span class="text-slate-700 dark:text-slate-300 font-mono text-xs">{{ $rev['code'] }} — <span class="font-sans text-sm">{{ $rev['name'] }}</span></span>
                            <span class="font-mono font-semibold text-slate-900 dark:text-slate-100">Rs. {{ number_format($rev['amount'], 2) }}</span>
                        </div>
                    @empty
                        <div class="py-3 text-xs italic text-slate-400">No revenue booked in this date range.</div>
                    @endforelse
                </div>
            </div>

            <!-- 2. Direct Costs Section (5010 Series) -->
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-900 dark:text-slate-100 pb-2 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                    <div>
                        <span>2. Cost of Transportation (Direct Costs)</span>
                        <span class="text-xs font-normal text-slate-400 ml-2 font-mono">(5010 Series)</span>
                    </div>
                    <span class="font-mono text-rose-600 dark:text-rose-400 font-bold">Rs. {{ number_format($statement['total_direct_cost'], 2) }}</span>
                </h3>
                <div class="divide-y divide-slate-100 dark:divide-slate-800/40 mt-2">
                    @forelse($statement['direct_costs'] as $cost)
                        <div class="py-2 flex items-center justify-between text-sm">
                            <span class="text-slate-700 dark:text-slate-300 font-mono text-xs">{{ $cost['code'] }} — <span class="font-sans text-sm">{{ $cost['name'] }}</span></span>
                            <span class="font-mono font-semibold text-slate-900 dark:text-slate-100">Rs. {{ number_format($cost['amount'], 2) }}</span>
                        </div>
                    @empty
                        <div class="py-3 text-xs italic text-slate-400">No direct freight expenses recorded.</div>
                    @endforelse
                </div>
            </div>

            <!-- Gross Margin Callout: Total Operating Revenue (4000 series) minus Direct Costs (5010 series) -->
            <div class="p-4 rounded-2xl {{ $statement['gross_profit'] >= 0 ? 'bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-500/20' : 'bg-rose-50/50 dark:bg-rose-950/20 border border-rose-500/20' }} flex items-center justify-between font-bold text-sm">
                <div>
                    <span class="text-slate-900 dark:text-slate-100 uppercase tracking-wide">Gross Profit</span>
                    <span class="text-xs font-normal text-slate-500 dark:text-slate-400 ml-2">(Total Operating Revenue minus Direct Costs • Margin: {{ $statement['gross_margin_percentage'] }}%)</span>
                </div>
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold {{ $statement['gross_profit'] >= 0 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200' : 'bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-200' }}">
                        {{ $statement['gross_profit'] >= 0 ? 'Gross Margin: ' . $statement['gross_margin_percentage'] . '%' : 'Gross Deficit' }}
                    </span>
                    <span class="font-mono text-base font-bold {{ $statement['gross_profit'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                        Rs. {{ number_format($statement['gross_profit'], 2) }}
                    </span>
                </div>
            </div>

            <!-- 3. Operating Expenses Section (5020+ Series) -->
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-900 dark:text-slate-100 pb-2 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                    <div>
                        <span>3. Administrative & Operating Expenses</span>
                        <span class="text-xs font-normal text-slate-400 ml-2 font-mono">(5020+ Series)</span>
                    </div>
                    <span class="font-mono text-amber-600 dark:text-amber-400 font-bold">Rs. {{ number_format($statement['total_operating_expense'], 2) }}</span>
                </h3>
                <div class="divide-y divide-slate-100 dark:divide-slate-800/40 mt-2">
                    @forelse($statement['operating_expenses'] as $exp)
                        <div class="py-2 flex items-center justify-between text-sm">
                            <span class="text-slate-700 dark:text-slate-300 font-mono text-xs">{{ $exp['code'] }} — <span class="font-sans text-sm">{{ $exp['name'] }}</span></span>
                            <span class="font-mono font-semibold text-slate-900 dark:text-slate-100">Rs. {{ number_format($exp['amount'], 2) }}</span>
                        </div>
                    @empty
                        <div class="py-3 text-xs italic text-slate-400">No administrative expenses recorded.</div>
                    @endforelse
                </div>
            </div>

            <!-- Net Profit Grand Total Row: Total Revenue minus Total Direct & Operating Expenses -->
            <div class="p-5 rounded-2xl bg-slate-900 text-white dark:bg-black flex flex-col sm:flex-row sm:items-center justify-between gap-3 font-extrabold text-base">
                <div>
                    <span class="uppercase tracking-wider block">Net Profit / (Loss) for the Period</span>
                    <span class="text-xs font-normal text-slate-300 block mt-1">
                        Total Revenue (Rs. {{ number_format($statement['total_revenue'], 2) }}) minus Total Direct &amp; Operating Expenses (Rs. {{ number_format($totalExpenses, 2) }}).
                        @if($statement['net_profit'] < 0)
                            Note: Accrued vendor/truck freight costs are counted here when billed, even if not yet paid in cash.
                        @endif
                    </span>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold {{ $statement['net_profit'] >= 0 ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : 'bg-rose-500/20 text-rose-300 border border-rose-500/40' }}">
                        {{ $statement['net_profit'] >= 0 ? 'PROFIT' : 'LOSS' }}
                    </span>
                    <span class="font-mono text-xl {{ $statement['net_profit'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                        Rs. {{ number_format($statement['net_profit'], 2) }}
                    </span>
                </div>
            </div>

        </div>

    </div>
</x-layouts.dashboard>
