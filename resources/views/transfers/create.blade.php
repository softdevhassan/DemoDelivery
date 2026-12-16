<x-layouts.dashboard title="Transfer Funds">
    <div class="max-w-2xl mx-auto space-y-6">

        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Transfer Funds
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Record internal account movement (e.g. Cash Deposit into Bank or Counter Withdrawal).
                </p>
            </div>
            <a href="{{ route('transfers.index') }}" class="text-sm font-semibold text-accent-500 hover:underline">
                View All Transfers
            </a>
        </div>

        <!-- Form Card -->
        <div class="p-6 rounded-3xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm">
            <form method="POST" action="{{ route('transfers.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1.5">
                            Transfer Date
                        </label>
                        <input
                            type="date"
                            name="transfer_date"
                            value="{{ old('transfer_date', date('Y-m-d')) }}"
                            required
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1.5">
                            Amount to Transfer (Rs.)
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            name="amount"
                            value="{{ old('amount') }}"
                            required
                            placeholder="0.00"
                            class="w-full px-3.5 py-2.5 text-sm font-mono font-bold rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500"
                        >
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <div>
                        <label class="block text-xs font-bold uppercase text-rose-600 dark:text-rose-400 mb-1.5">
                            From Account (Debit Source / Paid Out)
                        </label>
                        <select
                            name="from_account_id"
                            required
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500"
                        >
                            <option value="">-- Select Source Account --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('from_account_id') == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->code }} — {{ $acc->name }} (Rs. {{ number_format((float) $acc->current_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-emerald-600 dark:text-emerald-400 mb-1.5">
                            To Account (Credit Destination / Received In)
                        </label>
                        <select
                            name="to_account_id"
                            required
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500"
                        >
                            <option value="">-- Select Destination Account --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('to_account_id') == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->code }} — {{ $acc->name }} (Rs. {{ number_format((float) $acc->current_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1.5">
                        Reference / Cheque Number / Transaction ID (Optional)
                    </label>
                    <input
                        type="text"
                        name="reference_no"
                        value="{{ old('reference_no') }}"
                        placeholder="e.g. Cheque # 882103, Meezan Slip # 104"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1.5">
                        Notes / Purpose
                    </label>
                    <textarea
                        name="notes"
                        rows="2"
                        placeholder="Reason for transfer, branch deposit, cashier handover..."
                        class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500"
                    >{{ old('notes') }}</textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <a href="{{ route('transfers.index') }}" class="px-4 py-2.5 text-sm font-semibold text-slate-600 dark:text-slate-400">Cancel</a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-accent-500 text-white font-semibold text-sm hover:bg-accent-600 shadow-sm cursor-pointer">
                        Complete Transfer
                    </button>
                </div>
            </form>
        </div>

    </div>
</x-layouts.dashboard>

