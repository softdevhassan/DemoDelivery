<x-layouts.dashboard title="Account Ledger Statement & General Ledger">
    <div class="space-y-6">

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    {{ $selectedAccount ? 'Account Ledger Statement' : 'General Ledger (All Accounts)' }}
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    {{ $selectedAccount
                        ? 'Chronological audit trail for ' . $selectedAccount->code . ' — ' . $selectedAccount->name . ' with contra accounts and running balance.'
                        : 'Comprehensive general ledger across all chart of accounts with latest transactions first.' }}
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    onclick="window.openCurrentPrintModal('{{ $selectedAccount ? addslashes($selectedAccount->name) . ' Ledger' : 'General Ledger' }}')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold cursor-pointer transition-colors shadow-xs"
                    title="Print Ledger Statement"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <form method="GET" action="{{ route('reports.ledger') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">Select Account</label>
                    <select name="account_id" class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                        <option value="all" {{ empty($selectedAccount) ? 'selected' : '' }}>
                            -- All Accounts (General Ledger) --
                        </option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ ($selectedAccount && $selectedAccount->id === $acc->id) ? 'selected' : '' }}>
                                {{ $acc->code }} — {{ $acc->name }} ({{ strtoupper($acc->type) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">From Date</label>
                    <input type="date" name="from_date" value="{{ $fromDate }}" class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                </div>

                <div class="flex items-center gap-2">
                    <div class="flex-1">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">To Date</label>
                        <input type="date" name="to_date" value="{{ $toDate }}" class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                    </div>
                    <button type="submit" class="px-5 py-2.5 mt-5 rounded-xl bg-accent-500 text-white font-semibold text-sm hover:bg-accent-600 transition-colors cursor-pointer">
                        View
                    </button>
                    @if(request()->has('account_id') && request()->get('account_id') !== 'all')
                        <a href="{{ route('reports.ledger', ['from_date' => $fromDate, 'to_date' => $toDate]) }}" class="px-3.5 py-2.5 mt-5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors" title="Reset to All Accounts">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        @if($ledgerData)
            <!-- Statement Header Summary Cards -->
            @if($selectedAccount)
                <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <span class="text-xs text-slate-400 font-medium">Selected Account</span>
                        <p class="text-base font-bold text-slate-900 dark:text-slate-100 mt-0.5">
                            {{ $selectedAccount->code }} — {{ $selectedAccount->name }}
                        </p>
                        <span class="text-xs text-slate-500 uppercase tracking-wider font-semibold">
                            {{ $selectedAccount->type }} • {{ $selectedAccount->sub_type }}
                        </span>
                    </div>

                    <div>
                        <span class="text-xs text-slate-400 font-medium">Opening Balance (Before {{ date('d-M-Y', strtotime($fromDate)) }})</span>
                        <p class="text-lg font-mono font-bold text-slate-900 dark:text-slate-100 mt-0.5">
                            Rs. {{ number_format($ledgerData['opening_balance'], 2) }}
                        </p>
                    </div>

                    <div>
                        <span class="text-xs text-slate-400 font-medium">Period Activity (Dr / Cr)</span>
                        <p class="text-sm font-mono font-semibold mt-0.5">
                            <span class="text-emerald-600 dark:text-emerald-400 font-bold">Dr: Rs. {{ number_format($ledgerData['total_debit'], 2) }}</span>
                            <br>
                            <span class="text-rose-600 dark:text-rose-400 font-bold">Cr: Rs. {{ number_format($ledgerData['total_credit'], 2) }}</span>
                        </p>
                    </div>

                    <div>
                        <span class="text-xs text-slate-400 font-medium">Closing Balance (As of {{ date('d-M-Y', strtotime($toDate)) }})</span>
                        <p class="text-xl font-mono font-bold text-accent-600 dark:text-accent-400 mt-0.5">
                            Rs. {{ number_format($ledgerData['closing_balance'], 2) }}
                        </p>
                    </div>
                </div>
            @else
                <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <span class="text-xs text-slate-400 font-medium">Report Scope</span>
                        <p class="text-base font-bold text-slate-900 dark:text-slate-100 mt-0.5">
                            General Ledger (All Accounts)
                        </p>
                        <span class="text-xs text-slate-500 tracking-wider font-semibold">
                            {{ $accounts->count() }} Active Accounts Monitored
                        </span>
                    </div>

                    <div>
                        <span class="text-xs text-slate-400 font-medium">Statement Date Range</span>
                        <p class="text-sm font-bold text-slate-900 dark:text-slate-100 mt-0.5">
                            {{ date('d-M-Y', strtotime($fromDate)) }} ➔ {{ date('d-M-Y', strtotime($toDate)) }}
                        </p>
                        <span class="text-xs text-slate-500 font-medium">
                            Showing latest transactions at top
                        </span>
                    </div>

                    <div>
                        <span class="text-xs text-slate-400 font-medium">Total Period Debit & Credit</span>
                        <p class="text-sm font-mono font-semibold mt-0.5">
                            <span class="text-emerald-600 dark:text-emerald-400 font-bold">Dr: Rs. {{ number_format($ledgerData['total_debit'], 2) }}</span>
                            <br>
                            <span class="text-rose-600 dark:text-rose-400 font-bold">Cr: Rs. {{ number_format($ledgerData['total_credit'], 2) }}</span>
                        </p>
                    </div>

                    <div>
                        <span class="text-xs text-slate-400 font-medium">Double-Entry Status</span>
                        <div class="mt-1 flex items-center gap-2">
                            @if(abs($ledgerData['total_debit'] - $ledgerData['total_credit']) < 0.01)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                    <i class="ri-checkbox-circle-fill"></i> Perfectly Balanced
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-bold bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                    <i class="ri-error-warning-fill"></i> Diff: Rs. {{ number_format(abs($ledgerData['total_debit'] - $ledgerData['total_credit']), 2) }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            <!-- Ledger Transactions Table -->
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50/75 dark:bg-slate-950/75 border-b border-slate-200 dark:border-slate-800 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <tr>
                                <th class="py-3 px-4 whitespace-nowrap">Date & Time</th>
                                <th class="py-3 px-4">Account (Code & Name)</th>
                                <th class="py-3 px-4">Contra Account</th>
                                <th class="py-3 px-4">Module / Type</th>
                                <th class="py-3 px-4">Description / Notes</th>
                                <th class="py-3 px-4 text-right text-emerald-600 dark:text-emerald-400 whitespace-nowrap">Debit (Dr)</th>
                                <th class="py-3 px-4 text-right text-rose-600 dark:text-rose-400 whitespace-nowrap">Credit (Cr)</th>
                                <th class="py-3 px-4 text-right whitespace-nowrap">Balance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 font-medium text-slate-700 dark:text-slate-300">
                            @forelse($ledgerData['lines'] as $row)
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition-colors">
                                    <!-- Date & Time -->
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="font-bold text-slate-900 dark:text-slate-100 text-xs sm:text-sm">
                                            {{ $row['date_formatted'] }}
                                        </div>
                                        <div class="text-[11px] font-mono text-slate-400 mt-0.5 flex items-center gap-1.5">
                                            <span>{{ $row['time_formatted'] ?: '12:00 AM' }}</span>
                                            <span>•</span>
                                            <span class="text-accent-600 dark:text-accent-400 font-semibold">{{ $row['entry_code'] }}</span>
                                        </div>
                                    </td>

                                    <!-- Account (Code & Name) -->
                                    <td class="py-3 px-4">
                                        <div class="font-bold font-mono text-xs text-slate-900 dark:text-slate-100">
                                            {{ $row['account_code'] }}
                                        </div>
                                        <div class="text-xs text-slate-600 dark:text-slate-400 font-medium leading-tight mt-0.5 max-w-[180px] sm:max-w-none">
                                            {{ $row['account_name'] }}
                                        </div>
                                    </td>

                                    <!-- Contra / Counter Account -->
                                    <td class="py-3 px-4">
                                        <div class="text-xs font-medium text-slate-700 dark:text-slate-300 max-w-[200px] leading-tight">
                                            {{ $row['contra_account'] }}
                                        </div>
                                    </td>

                                    <!-- Transaction Module / Type -->
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        @php
                                            $mod = $row['module'];
                                            $badgeClass = match ($mod) {
                                                'Inward Voucher' => 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border-blue-200 dark:border-blue-800',
                                                'Customer Payment' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
                                                'Vendor Payment' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 border-amber-200 dark:border-amber-800',
                                                'Staff Salary' => 'bg-purple-50 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300 border-purple-200 dark:border-purple-800',
                                                'Expense' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 border-rose-200 dark:border-rose-800',
                                                'Transfer' => 'bg-cyan-50 text-cyan-700 dark:bg-cyan-950/60 dark:text-cyan-300 border-cyan-200 dark:border-cyan-800',
                                                default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                                            };
                                        @endphp
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold border {{ $badgeClass }}">
                                            {{ $mod }}
                                        </span>
                                        @if(!empty($row['reference']) && $row['reference'] !== '-')
                                            <div class="text-[11px] font-mono text-slate-400 mt-1">
                                                Ref: {{ $row['reference'] }}
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Description / Notes -->
                                    <td class="py-3 px-4">
                                        <div class="text-slate-900 dark:text-slate-100 font-medium text-xs sm:text-sm">
                                            {{ $row['description'] }}
                                        </div>
                                        @if(!empty($row['notes']))
                                            <div class="text-xs text-slate-400 italic mt-0.5">
                                                {{ $row['notes'] }}
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Debit -->
                                    <td class="py-3 px-4 text-right font-mono whitespace-nowrap {{ $row['debit'] > 0 ? 'font-bold text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                        {{ $row['debit'] > 0 ? 'Rs. ' . number_format($row['debit'], 2) : '—' }}
                                    </td>

                                    <!-- Credit -->
                                    <td class="py-3 px-4 text-right font-mono whitespace-nowrap {{ $row['credit'] > 0 ? 'font-bold text-rose-600 dark:text-rose-400' : 'text-slate-400' }}">
                                        {{ $row['credit'] > 0 ? 'Rs. ' . number_format($row['credit'], 2) : '—' }}
                                    </td>

                                    <!-- Balance -->
                                    <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 dark:text-slate-100 whitespace-nowrap">
                                        Rs. {{ number_format($row['running_balance'], 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-12 text-center text-slate-400 text-sm">
                                        <i class="ri-inbox-line text-3xl block mb-2 text-slate-300 dark:text-slate-600"></i>
                                        No ledger transactions found in this date range.
                                    </td>
                                </tr>
                            @endforelse

                            <!-- Optional Opening Balance Row at the bottom of the chronological reverse list -->
                            @if($selectedAccount)
                                <tr class="bg-slate-50/40 dark:bg-slate-950/40 font-semibold border-t border-slate-200 dark:border-slate-800">
                                    <td class="py-3 px-4 text-xs font-mono text-slate-500">{{ date('d-M-Y', strtotime($fromDate)) }}</td>
                                    <td class="py-3 px-4 text-xs font-mono text-slate-500">{{ $selectedAccount->code }}</td>
                                    <td class="py-3 px-4 text-xs text-slate-400">—</td>
                                    <td class="py-3 px-4 text-xs">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                                            Opening
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 italic text-xs text-slate-500">Opening Balance Brought Forward (Prior to {{ date('d-M-Y', strtotime($fromDate)) }})</td>
                                    <td class="py-3 px-4 text-right font-mono text-xs text-slate-400">—</td>
                                    <td class="py-3 px-4 text-right font-mono text-xs text-slate-400">—</td>
                                    <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 dark:text-slate-100">
                                        Rs. {{ number_format($ledgerData['opening_balance'], 2) }}
                                    </td>
                                </tr>
                            @endif

                            <!-- Totals Row -->
                            <tr class="bg-slate-50/75 dark:bg-slate-950/75 border-t-2 border-slate-200 dark:border-slate-800 font-bold">
                                <td colspan="5" class="py-3.5 px-4 text-right uppercase text-xs tracking-wider text-slate-500 dark:text-slate-400">
                                    Period Totals / {{ $selectedAccount ? 'Closing Balance' : 'Activity Summary' }}:
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono text-emerald-600 dark:text-emerald-400 font-bold whitespace-nowrap">
                                    Rs. {{ number_format($ledgerData['total_debit'], 2) }}
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono text-rose-600 dark:text-rose-400 font-bold whitespace-nowrap">
                                    Rs. {{ number_format($ledgerData['total_credit'], 2) }}
                                </td>
                                <td class="py-3.5 px-4 text-right font-mono text-accent-600 dark:text-accent-400 text-base font-bold whitespace-nowrap">
                                    @if($selectedAccount)
                                        Rs. {{ number_format($ledgerData['closing_balance'], 2) }}
                                    @else
                                        {{ abs($ledgerData['total_debit'] - $ledgerData['total_credit']) < 0.01 ? 'Balanced' : 'Rs. ' . number_format(abs($ledgerData['total_debit'] - $ledgerData['total_credit']), 2) }}
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

    </div>
</x-layouts.dashboard>
