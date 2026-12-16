<x-layouts.dashboard title="Trial Balance">
    <div class="space-y-6">

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Trial Balance
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Mathematical verification of double-entry ledger balancing (Total Debits = Total Credits).
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    onclick="window.openCurrentPrintModal('Trial Balance')"
                    class="inline-flex items-center gap-1.5 bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold rounded-xl px-3.5 py-2 cursor-pointer shadow-xs transition-colors"
                    title="Print Trial Balance"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <form method="GET" action="{{ route('reports.trial-balance') }}" class="flex flex-wrap items-end gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1.5">As of Date</label>
                    <input type="date" name="as_of_date" value="{{ $asOfDate }}" class="px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1.5">Report Mode</label>
                    <select name="comparative" onchange="this.form.submit()" class="px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                        <option value="0" {{ empty($fromDate) ? 'selected' : '' }}>Simple Trial Balance (Closing Only)</option>
                        <option value="1" {{ !empty($fromDate) ? 'selected' : '' }}>Comparative (Opening, Period Dr/Cr, Closing)</option>
                    </select>
                </div>

                @if(!empty($fromDate))
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1.5">Period From Date</label>
                        <input type="date" name="from_date" value="{{ $fromDate }}" class="px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                    </div>
                @endif

                <button type="submit" class="px-5 py-2 rounded-xl bg-accent-500 text-white font-semibold text-sm hover:bg-accent-600 transition-colors shadow-sm cursor-pointer">
                    Apply Filter
                </button>
            </form>
        </div>

        @if((float)$trialBalance['difference'] != 0.0 || !$trialBalance['is_balanced'])
            <!-- Warning Alert when Difference != 0 -->
            <div class="p-4 rounded-2xl border border-rose-500/40 bg-rose-50 dark:bg-rose-950/30 text-rose-800 dark:text-rose-200 flex items-start sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center text-xl font-bold bg-rose-500 text-white shrink-0">
                        <i class="ri-error-warning-line"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-sm">Warning: Trial Balance Out of Balance!</h3>
                        <p class="text-xs opacity-90 mt-0.5">
                            Total debits (Rs. {{ number_format($trialBalance['total_debit'], 2) }}) and total credits (Rs. {{ number_format($trialBalance['total_credit'], 2) }}) do not balance. Out-of-balance discrepancy difference: <strong class="font-mono font-bold">Rs. {{ number_format($trialBalance['difference'], 2) }}</strong>. Please check recent journal entries.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <!-- Summary Cards: Total Debits, Total Credits, Difference -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <!-- 1. Total Debits -->
            <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider flex items-center justify-between">
                    <span>Total Debits</span>
                    <i class="ri-arrow-right-up-line text-sm"></i>
                </span>
                <p class="text-2xl font-mono font-bold text-emerald-600 dark:text-emerald-400 mt-1">
                    Rs. {{ number_format($trialBalance['total_debit'], 2) }}
                </p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 block">Assets, Expenses & Normal Debit Accounts</span>
            </div>

            <!-- 2. Total Credits -->
            <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                <span class="text-xs font-semibold text-rose-600 dark:text-rose-400 uppercase tracking-wider flex items-center justify-between">
                    <span>Total Credits</span>
                    <i class="ri-arrow-left-down-line text-sm"></i>
                </span>
                <p class="text-2xl font-mono font-bold text-rose-600 dark:text-rose-400 mt-1">
                    Rs. {{ number_format($trialBalance['total_credit'], 2) }}
                </p>
                <span class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 block">Liabilities, Capital & Normal Credit Accounts</span>
            </div>

            <!-- 3. Difference & Status Card -->
            <div class="p-5 rounded-2xl border {{ (float)$trialBalance['difference'] == 0.0 ? 'border-emerald-500/30 bg-emerald-50/20 dark:bg-emerald-950/20' : 'border-rose-500/40 bg-rose-50/30 dark:bg-rose-950/30' }}">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider {{ (float)$trialBalance['difference'] == 0.0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                        Difference
                    </span>
                    @if((float)$trialBalance['difference'] == 0.0)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200">
                            <i class="ri-checkbox-circle-fill text-xs"></i>
                            Balanced (0.00)
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-200">
                            <i class="ri-error-warning-fill text-xs"></i>
                            Out of Balance
                        </span>
                    @endif
                </div>
                <p class="text-2xl font-mono font-bold {{ (float)$trialBalance['difference'] == 0.0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-600 dark:text-rose-400' }} mt-1">
                    Rs. {{ number_format($trialBalance['difference'], 2) }}
                </p>
                <span class="text-[11px] {{ (float)$trialBalance['difference'] == 0.0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} mt-0.5 block font-medium">
                    {{ (float)$trialBalance['difference'] == 0.0 ? 'Balanced (0.00) — Double-entry books in parity' : 'Discrepancy: Debits do not equal credits' }}
                </span>
            </div>
        </div>

        <!-- Trial Balance Accounts Table -->
        <style>
            @media print {
                .trial-balance-table th:last-child,
                .trial-balance-table td:last-child {
                    display: table-cell !important;
                }
            }
        </style>
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm trial-balance-table">
                    <thead class="bg-slate-50/75 dark:bg-slate-950/75 border-b border-slate-200 dark:border-slate-800 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="py-3 px-4">Account Code</th>
                            <th class="py-3 px-4">Account Title</th>
                            @if($trialBalance['mode'] === 'comparative')
                                <th class="py-3 px-4 text-right">Opening Balance</th>
                                <th class="py-3 px-4 text-right">Period Debit</th>
                                <th class="py-3 px-4 text-right">Period Credit</th>
                            @endif
                            <th class="py-3 px-4 text-right text-emerald-600 dark:text-emerald-400 font-bold">Debit (Dr)</th>
                            <th class="py-3 px-4 text-right text-rose-600 dark:text-rose-400 font-bold">Credit (Cr)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 font-medium text-slate-700 dark:text-slate-300">
                        @php
                            $headTitles = [
                                'asset' => '1000 — Assets',
                                'liability' => '2000 — Liabilities',
                                'equity' => '3000 — Owner Equity & Capital',
                                'revenue' => '4000 — Revenue & Income',
                                'expense' => '5000 — Expenses & Costs',
                            ];
                        @endphp

                        @foreach(['asset', 'liability', 'equity', 'revenue', 'expense'] as $typeKey)
                            @php
                                $headAccounts = $trialBalance['accounts'][$typeKey] ?? [];
                                $subDr = array_sum(array_column($headAccounts, 'debit'));
                                $subCr = array_sum(array_column($headAccounts, 'credit'));
                            @endphp

                            @if(count($headAccounts) > 0)
                                <!-- Group Header Row -->
                                <tr class="bg-slate-100/70 dark:bg-slate-950 font-bold text-xs uppercase tracking-wider text-slate-700 dark:text-slate-300">
                                    <td colspan="{{ $trialBalance['mode'] === 'comparative' ? 7 : 4 }}" class="py-2.5 px-4">
                                        {{ $headTitles[$typeKey] }}
                                    </td>
                                </tr>

                                @foreach($headAccounts as $acc)
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition-colors">
                                        <td class="py-2.5 px-4 font-mono font-bold text-xs text-slate-900 dark:text-slate-100">
                                            {{ $acc['code'] }}
                                        </td>
                                        <td class="py-2.5 px-4">
                                            <a href="{{ route('reports.ledger', ['account_id' => $acc['id']]) }}" class="hover:text-accent-500 hover:underline">
                                                {{ $acc['name'] }}
                                            </a>
                                        </td>

                                        @if($trialBalance['mode'] === 'comparative')
                                            <td class="py-2.5 px-4 text-right font-mono text-xs text-slate-500">
                                                Rs. {{ number_format($acc['opening_balance'], 2) }}
                                            </td>
                                            <td class="py-2.5 px-4 text-right font-mono text-xs text-emerald-600 dark:text-emerald-400">
                                                {{ $acc['period_debit'] > 0 ? 'Rs. ' . number_format($acc['period_debit'], 2) : '—' }}
                                            </td>
                                            <td class="py-2.5 px-4 text-right font-mono text-xs text-rose-600 dark:text-rose-400">
                                                {{ $acc['period_credit'] > 0 ? 'Rs. ' . number_format($acc['period_credit'], 2) : '—' }}
                                            </td>
                                        @endif

                                        <td class="py-2.5 px-4 text-right font-mono font-semibold {{ $acc['debit'] > 0 ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-slate-300 dark:text-slate-600' }}">
                                            {{ $acc['debit'] > 0 ? 'Rs. ' . number_format($acc['debit'], 2) : '—' }}
                                        </td>
                                        <td class="py-2.5 px-4 text-right font-mono font-semibold {{ $acc['credit'] > 0 ? 'text-rose-600 dark:text-rose-400 font-bold' : 'text-slate-300 dark:text-slate-600' }}">
                                            {{ $acc['credit'] > 0 ? 'Rs. ' . number_format($acc['credit'], 2) : '—' }}
                                        </td>
                                    </tr>
                                @endforeach

                                <!-- Subtotal Row -->
                                <tr class="bg-slate-50/30 dark:bg-slate-950/30 font-semibold text-xs border-b border-slate-200 dark:border-slate-800">
                                    <td colspan="{{ $trialBalance['mode'] === 'comparative' ? 5 : 2 }}" class="py-2 px-4 text-right italic text-slate-500">
                                        Subtotal for {{ $headTitles[$typeKey] }}:
                                    </td>
                                    <td class="py-2 px-4 text-right font-mono text-emerald-600 dark:text-emerald-400 font-bold">
                                        Rs. {{ number_format($subDr, 2) }}
                                    </td>
                                    <td class="py-2 px-4 text-right font-mono text-rose-600 dark:text-rose-400 font-bold">
                                        Rs. {{ number_format($subCr, 2) }}
                                    </td>
                                </tr>
                            @endif
                        @endforeach

                        <!-- Grand Total Footer Row -->
                        <tr class="bg-slate-900 text-white dark:bg-black font-bold text-sm border-t-2 border-slate-900">
                            <td colspan="{{ $trialBalance['mode'] === 'comparative' ? 5 : 2 }}" class="py-3.5 px-4 text-right uppercase tracking-wider">
                                Grand Total (Debits / Credits):
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono text-emerald-400 font-bold">
                                Rs. {{ number_format($trialBalance['total_debit'], 2) }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono text-rose-400 font-bold">
                                Rs. {{ number_format($trialBalance['total_credit'], 2) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-layouts.dashboard>
