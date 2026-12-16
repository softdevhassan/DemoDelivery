<x-layouts.dashboard title="Operating Business Expenses">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 dark:text-slate-500 mb-1">
                <a href="{{ route('accounts.index') }}" class="hover:text-accent-500 transition-colors">Accounts</a>
                <i class="ri-arrow-right-s-line"></i>
                <span class="text-slate-600 dark:text-slate-300">Business Expenses</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2.5">
                <i class="ri-hand-coin-line text-accent-500"></i>
                <span>Operating Business Expenses</span>
            </h1>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick="window.openPrint('{{ route('expenses.print', request()->all()) }}', 'Expenses Statement')"
                class="inline-flex items-center gap-1.5 bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold rounded-xl px-3.5 py-2 cursor-pointer shadow-xs transition-colors"
                title="Print Expenses Statement"
            >
                <i class="ri-printer-line text-sm"></i>
                <span>Print</span>
            </button>
            <button
                type="button"
                @click="$dispatch('open-expense-modal')"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-xs font-bold text-white shadow-xs transition-colors cursor-pointer"
            >
                <i class="ri-add-line text-sm"></i>
                <span>+ Add Expense</span>
            </button>
        </div>
    </x-slot:header>

    <div x-data="{ expenseModalOpen: false }" @open-expense-modal.window="expenseModalOpen = true" class="space-y-6">
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-rose-500/10 text-rose-500 flex items-center justify-center font-bold text-xl shrink-0">
                    <i class="ri-hand-coin-line"></i>
                </div>
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider">Total Expenses Recorded</span>
                    <h3 class="text-xl font-bold font-mono text-rose-500 mt-0.5">
                        Rs. {{ number_format($totalExpenses, 2) }}
                    </h3>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-sky-500/10 text-sky-500 flex items-center justify-center font-bold text-xl shrink-0">
                    <i class="ri-file-list-3-line"></i>
                </div>
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider">Expense Entries</span>
                    <h3 class="text-xl font-bold font-mono text-slate-900 dark:text-slate-100 mt-0.5">
                        {{ $expenses->total() }} Records
                    </h3>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center font-bold text-xl shrink-0">
                    <i class="ri-safe-2-line"></i>
                </div>
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider">Cash Counter Balance</span>
                    <h3 class="text-xl font-bold font-mono text-emerald-600 dark:text-emerald-400 mt-0.5">
                        Rs. {{ number_format(\App\Models\Account::where('code', '1010')->value('current_balance') ?? 0, 2) }}
                    </h3>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <form action="{{ route('expenses.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <!-- Category Filter -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Category</label>
                    <select
                        name="category"
                        class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                    >
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ ($filters['category'] ?? '') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- From Date -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">From Date</label>
                    <input
                        type="date"
                        name="from_date"
                        value="{{ $filters['from_date'] ?? '' }}"
                        class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                    >
                </div>

                <!-- To Date -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">To Date</label>
                    <input
                        type="date"
                        name="to_date"
                        value="{{ $filters['to_date'] ?? '' }}"
                        class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                    >
                </div>

                <div class="flex items-end gap-2">
                    <button
                        type="submit"
                        class="px-4 py-1.5 rounded-xl bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold hover:opacity-90 transition-opacity flex items-center gap-1.5"
                    >
                        <i class="ri-filter-line"></i>
                        <span>Apply</span>
                    </button>
                    <a
                        href="{{ route('expenses.index') }}"
                        class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-xs font-medium text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                    >
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Expenses Table -->
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs min-h-[480px] flex flex-col">
            <div class="overflow-x-auto flex-1 pb-36">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-100/70 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 font-semibold tracking-wider uppercase text-[11px]">
                            <th class="py-3 px-4">Code</th>
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-4">Category</th>
                            <th class="py-3 px-4">COA Expense Account</th>
                            <th class="py-3 px-4">Paid To</th>
                            <th class="py-3 px-4">Paid From</th>
                            <th class="py-3 px-4 text-right">Amount (Rs.)</th>
                            <th class="py-3 px-4">Recorded By</th>
                            <th class="py-3 px-4 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        @forelse($expenses as $exp)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="py-2.5 px-4 font-mono font-bold text-slate-900 dark:text-slate-100">
                                    {{ $exp->code }}
                                </td>
                                <td class="py-2.5 px-4 text-slate-600 dark:text-slate-400">
                                    {{ $exp->expense_date ? $exp->expense_date->format('d M Y') : '—' }}
                                </td>
                                <td class="py-2.5 px-4">
                                    <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                        {{ $exp->category }}
                                    </span>
                                    @if($exp->notes)
                                        <p class="text-[10px] text-slate-400 mt-0.5 truncate max-w-xs">{{ $exp->notes }}</p>
                                    @endif
                                </td>
                                <td class="py-2.5 px-4 font-mono text-slate-700 dark:text-slate-300">
                                    [{{ $exp->expenseAccount->code }}] {{ $exp->expenseAccount->name }}
                                </td>
                                <td class="py-2.5 px-4 font-medium text-slate-900 dark:text-slate-100">
                                    {{ $exp->paid_to ?? '—' }}
                                </td>
                                <td class="py-2.5 px-4 font-mono text-slate-600 dark:text-slate-400">
                                    {{ $exp->paymentAccount->name ?? 'Cash Counter' }}
                                </td>
                                <td class="py-2.5 px-4 text-right font-mono font-bold text-rose-500">
                                    Rs. {{ number_format((float) $exp->amount, 2) }}
                                </td>
                                <td class="py-2.5 px-4 text-slate-500">
                                    {{ $exp->creator->name ?? 'System' }}
                                </td>
                                <td class="py-2.5 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        @if($exp->receipt_path)
                                            <button
                                                type="button"
                                                onclick="window.openPrintModal('{{ Storage::url($exp->receipt_path) }}', 'Receipt #{{ $exp->code }}')"
                                                class="p-1 rounded text-slate-400 hover:text-accent-500 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                                                title="View / Print Receipt Attachment"
                                            >
                                                <i class="ri-attachment-line text-sm"></i>
                                            </button>
                                        @endif
                                        @if(auth()->user()?->isAdmin())
                                            <form action="{{ route('expenses.destroy', $exp->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this expense? The accounting entry will be reversed.')">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="p-1 rounded text-slate-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/20 transition-colors cursor-pointer"
                                                    title="Delete Expense"
                                                >
                                                    <i class="ri-delete-bin-line text-sm"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-slate-400">
                                    <i class="ri-hand-coin-line text-3xl mb-2 block opacity-40"></i>
                                    <span>No operating expenses recorded yet. Click "+ Add Expense" to record office overheads.</span>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($expenses->hasPages())
                <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                    {{ $expenses->links() }}
                </div>
            @endif
        </div>

        <!-- Add Expense Modal -->
        <div
            x-show="expenseModalOpen"
            x-transition
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            style="display: none;"
        >
            <div
                @click.away="expenseModalOpen = false"
                class="w-full max-w-lg bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden"
            >
                <div class="p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-accent-500/10 text-accent-500 flex items-center justify-center font-bold text-sm">
                            <i class="ri-hand-coin-line"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 uppercase tracking-wider">Record Business Expense</h3>
                    </div>
                    <button @click="expenseModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                        <i class="ri-close-line text-lg"></i>
                    </button>
                </div>

                <form action="{{ route('expenses.store') }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                    @csrf

                    <!-- Expense Account in COA -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Expense Head / Account (COA) <span class="text-rose-500">*</span>
                        </label>
                        <select
                            name="account_id"
                            required
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 font-mono"
                        >
                            @foreach($expenseAccounts as $ea)
                                <option value="{{ $ea->id }}">
                                    [{{ $ea->code }}] {{ $ea->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Payment Source -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Paid From Account (Cash or Bank) <span class="text-rose-500">*</span>
                        </label>
                        <select
                            name="payment_account_id"
                            required
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 font-mono"
                        >
                            @foreach($paymentAccounts as $pa)
                                <option value="{{ $pa->id }}">
                                    [{{ $pa->code }}] {{ $pa->name }} (Bal: Rs. {{ number_format((float)$pa->current_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <!-- Category -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Category <span class="text-rose-500">*</span>
                            </label>
                            <input
                                list="categoriesList"
                                name="category"
                                required
                                placeholder="Select or type..."
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                            >
                            <datalist id="categoriesList">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat }}"></option>
                                @endforeach
                            </datalist>
                        </div>

                        <!-- Amount -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Amount (Rs.) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="1"
                                name="amount"
                                required
                                placeholder="0.00"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono font-bold text-rose-500 focus:outline-none focus:border-accent-500"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <!-- Date -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Expense Date <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="date"
                                name="expense_date"
                                value="{{ date('Y-m-d') }}"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                            >
                        </div>

                        <!-- Paid To -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Paid To / Person
                            </label>
                            <input
                                type="text"
                                name="paid_to"
                                placeholder="e.g. Hotel / Chai wala"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                            >
                        </div>
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Description / Purpose
                        </label>
                        <input
                            type="text"
                            name="notes"
                            placeholder="e.g. Office tea for visitors & drivers"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                    </div>

                    <!-- Receipt Image Attachment -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Receipt / Bill Scan <span class="text-slate-400 font-normal">(Optional)</span>
                        </label>
                        <input
                            type="file"
                            name="receipt"
                            accept="image/*,application/pdf"
                            class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-500 file:mr-3 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 dark:file:bg-slate-800 file:text-slate-700 dark:file:text-slate-300"
                        >
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <button
                            type="button"
                            @click="expenseModalOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-bold text-xs shadow-xs transition-colors flex items-center gap-1.5"
                        >
                            <i class="ri-check-line"></i>
                            <span>Save Expense</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.dashboard>

