<x-layouts.dashboard title="Fund Transfers">
    <div class="space-y-6">

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Account Fund Transfers
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Transfer money between Cash counters, Bank accounts, and Wallets with automatic double entry.
                </p>
            </div>
            <div>
                <a
                    href="{{ route('transfers.create') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-accent-500 text-white font-semibold text-sm hover:bg-accent-600 transition-colors shadow-sm cursor-pointer"
                >
                    <i class="ri-swap-line text-lg"></i>
                    <span>Transfer Money</span>
                </a>
            </div>
        </div>

        <!-- Transfers Table -->
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto pb-4">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50/75 dark:bg-slate-950/75 border-b border-slate-200 dark:border-slate-800 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="py-3 px-4">Transfer Code</th>
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-4">From Account (Paid Out)</th>
                            <th class="py-3 px-4">To Account (Received In)</th>
                            <th class="py-3 px-4">Reference / Cheque</th>
                            <th class="py-3 px-4 text-right">Amount</th>
                            <th class="py-3 px-4">Transferred By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 font-medium text-slate-700 dark:text-slate-300">
                        @forelse($transfers as $tr)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-slate-900 dark:text-slate-100">
                                    {{ $tr->code }}
                                </td>
                                <td class="py-3 px-4">
                                    {{ $tr->transfer_date ? $tr->transfer_date->format('d-M-Y') : '-' }}
                                </td>
                                <td class="py-3 px-4 font-semibold text-rose-600 dark:text-rose-400">
                                    {{ $tr->fromAccount->name ?? 'Account' }}
                                    <span class="block text-xs font-mono text-slate-400 font-normal">({{ $tr->fromAccount->code ?? '-' }})</span>
                                </td>
                                <td class="py-3 px-4 font-semibold text-emerald-600 dark:text-emerald-400">
                                    {{ $tr->toAccount->name ?? 'Account' }}
                                    <span class="block text-xs font-mono text-slate-400 font-normal">({{ $tr->toAccount->code ?? '-' }})</span>
                                </td>
                                <td class="py-3 px-4 text-xs font-mono">
                                    {{ $tr->reference_no ?: '-' }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 dark:text-slate-100">
                                    Rs. {{ number_format((float) $tr->amount, 2) }}
                                </td>
                                <td class="py-3 px-4 text-xs text-slate-500">
                                    {{ $tr->creator->name ?? 'System' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <i class="ri-swap-box-line text-4xl block mb-2"></i>
                                    No fund transfers recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($transfers->hasPages())
                <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                    {{ $transfers->links() }}
                </div>
            @endif
        </div>

    </div>
</x-layouts.dashboard>

