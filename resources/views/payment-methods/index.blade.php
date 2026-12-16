<x-layouts.dashboard title="Payment Methods">
    <div class="space-y-6" x-data="{ createModalOpen: false }">

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Payment Methods & Channels
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Manage payment methods (Cash, Banks, Mobile Wallets) linked directly to Chart of Accounts asset heads.
                </p>
            </div>
            <div>
                <button
                    @click="createModalOpen = true"
                    type="button"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-accent-500 text-white font-semibold text-sm hover:bg-accent-600 transition-colors shadow-sm cursor-pointer"
                >
                    <i class="ri-add-line text-lg"></i>
                    <span>New Payment Method</span>
                </button>
            </div>
        </div>

        <!-- Payment Methods Table -->
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50/75 dark:bg-slate-950/75 border-b border-slate-200 dark:border-slate-800 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="py-3 px-4">Method Code</th>
                            <th class="py-3 px-4">Method Name</th>
                            <th class="py-3 px-4">Linked Ledger Account</th>
                            <th class="py-3 px-4 text-right">Account Balance</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 font-medium text-slate-700 dark:text-slate-300">
                        @forelse($methods as $method)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-slate-900 dark:text-slate-100">
                                    {{ $method->code }}
                                </td>
                                <td class="py-3 px-4 font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $method->name }}
                                </td>
                                <td class="py-3 px-4 font-mono text-xs">
                                    {{ $method->account->code ?? '-' }} — {{ $method->account->name ?? 'None' }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 dark:text-slate-100">
                                    Rs. {{ number_format((float) ($method->account->current_balance ?? 0), 2) }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($method->is_active)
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
                                    @if($method->account)
                                        <a
                                            href="{{ route('reports.ledger', ['account_id' => $method->account_id]) }}"
                                            class="p-1.5 rounded-lg text-slate-400 hover:text-accent-500 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                                            title="View Ledger Statement"
                                        >
                                            <i class="ri-file-list-3-line text-base"></i>
                                        </a>
                                    @endif

                                    <form method="POST" action="{{ route('payment-methods.toggle-status', $method) }}" class="inline">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="p-1.5 rounded-lg text-slate-400 hover:text-amber-500 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                                            title="{{ $method->is_active ? 'Deactivate' : 'Activate' }}"
                                        >
                                            <i class="{{ $method->is_active ? 'ri-pause-circle-line' : 'ri-play-circle-line' }} text-base"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400">
                                    <i class="ri-wallet-3-line text-4xl block mb-2"></i>
                                    No payment methods configured yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Create Payment Method Modal -->
        <div
            x-show="createModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
        >
            <div
                @click.away="createModalOpen = false"
                class="w-full max-w-md bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6 shadow-2xl"
            >
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100">Add Payment Method</h3>
                    <button @click="createModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('payment-methods.store') }}" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Method Name</label>
                        <input type="text" name="name" required placeholder="e.g. Meezan Bank Bund Road, EasyPaisa Counter" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Linked Asset Ledger Account</label>
                        <select name="account_id" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                            <option value="">-- Select Asset Account --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">
                                    {{ $acc->code }} — {{ $acc->name }} (Rs. {{ number_format((float) $acc->current_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="createModalOpen = false" class="px-4 py-2 text-sm font-semibold text-slate-600 hover:text-slate-800 dark:text-slate-400">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-accent-500 text-white font-semibold text-sm hover:bg-accent-600 shadow-sm cursor-pointer">Save Method</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-layouts.dashboard>

