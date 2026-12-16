<x-layouts.dashboard title="Receive Payment — Collection Voucher">
    <div class="space-y-6" x-data="paymentCreator({
        unpaidBilties: @js($unpaidBilties->map(fn($b) => [
            'id' => $b->id,
            'code' => $b->code,
            'manual_bilty_no' => $b->manual_bilty_no,
            'party_id' => $b->party_id,
            'receiver_name' => $b->receiver_name,
            'item_name' => $b->item_name,
            'voucher_no' => $b->truckArrival?->challan_no ?: ($b->truckArrival?->code ?? '—'),
            'net_amount' => (float) $b->net_amount,
            'paid_amount' => (float) $b->paid_amount,
            'balance_amount' => (float) $b->balance_amount,
        ])->values()),
        preselectedIds: @js($preselectedBiltyIds),
        selectedPartyId: @js($selectedPartyId ?? '')
    })">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800/80">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                    <a href="{{ route('payments.index') }}" class="hover:text-accent-500">Payments</a>
                    <i class="ri-arrow-right-s-line"></i>
                    <span>Receive Payment</span>
                </div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                    <i class="ri-hand-coin-line text-accent-500"></i>
                    Receive Payment (Single or Bulk Bilties)
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Record full or partial collections against one or multiple bilties with automatic balance tracking
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('payments.index') }}"
                    class="px-3.5 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition"
                >
                    Back to Payments
                </a>
            </div>
        </div>

        @if(session('error'))
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-600 dark:text-rose-400 text-xs font-medium">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-600 dark:text-rose-400 text-xs font-medium">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('payments.store-independent') }}"
            @submit="if(Number(amount) > Number(totalSelectedBalance)) { $event.preventDefault(); if(window.notify) { window.notify('error', 'Payment amount cannot exceed total outstanding balance of selected bilties.'); } else { alert('Payment amount cannot exceed total outstanding balance.'); } }"
            class="space-y-6"
        >
            @csrf

            <!-- Step 1: Filter / Select Party & Bilties -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-accent-500/10 text-accent-600 font-bold text-xs flex items-center justify-center">1</span>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Select Bilties to Settle</h2>
                    </div>

                    <!-- Optional Party Filter -->
                    <div class="flex items-center gap-2">
                        <label class="text-xs text-slate-500 whitespace-nowrap">Filter by Party:</label>
                        <select
                            x-model="selectedPartyId"
                            @change="filterByParty()"
                            class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:border-accent-500"
                        >
                            <option value="">-- All Parties & Walk-in Customers --</option>
                            @foreach($parties as $party)
                                <option value="{{ $party->id }}" {{ (string)$selectedPartyId === (string)$party->id ? 'selected' : '' }}>
                                    {{ $party->name }} (Rs {{ number_format((float)$party->balance) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Unpaid Bilties Multi-Select Table -->
                <div class="overflow-x-auto max-h-96 border border-slate-200 dark:border-slate-800 rounded-xl">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-500 dark:text-slate-400 uppercase tracking-wider font-semibold sticky top-0 border-b border-slate-200 dark:border-slate-800 z-10">
                            <tr>
                                <th class="py-2.5 px-3 w-10 text-center">
                                    <input
                                        type="checkbox"
                                        @change="toggleSelectAll($event.target.checked)"
                                        class="rounded border-slate-300 text-accent-600 focus:ring-accent-500"
                                    >
                                </th>
                                <th class="py-2.5 px-3">Bilty #</th>
                                <th class="py-2.5 px-3">Voucher #</th>
                                <th class="py-2.5 px-3">Party / Receiver</th>
                                <th class="py-2.5 px-3">Item</th>
                                <th class="py-2.5 px-3 text-right">Freight</th>
                                <th class="py-2.5 px-3 text-right">Already Paid</th>
                                <th class="py-2.5 px-3 text-right">Outstanding Balance</th>
                                <th class="py-2.5 px-3 text-right text-emerald-600 dark:text-emerald-400">Allocating</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 text-slate-700 dark:text-slate-300">
                            <template x-for="b in filteredBilties" :key="b.id">
                                <tr
                                    class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition cursor-pointer"
                                    :class="selectedIds.includes(b.id) ? 'bg-accent-500/5 dark:bg-accent-500/10' : ''"
                                    @click="toggleBilty(b.id)"
                                >
                                    <td class="py-2.5 px-3 text-center" @click.stop>
                                        <input
                                            type="checkbox"
                                            :value="b.id"
                                            x-model="selectedIds"
                                            @change="recalculateAllocation()"
                                            class="rounded border-slate-300 text-accent-600 focus:ring-accent-500"
                                        >
                                        <input
                                            type="hidden"
                                            name="bilty_ids[]"
                                            :value="b.id"
                                            :disabled="!selectedIds.includes(b.id)"
                                        >
                                    </td>
                                    <td class="py-2.5 px-3 font-mono font-bold text-slate-900 dark:text-slate-100" x-text="'#' + b.manual_bilty_no"></td>
                                    <td class="py-2.5 px-3 font-mono text-slate-500" x-text="b.voucher_no"></td>
                                    <td class="py-2.5 px-3 font-medium" x-text="b.receiver_name"></td>
                                    <td class="py-2.5 px-3 text-slate-500" x-text="b.item_name"></td>
                                    <td class="py-2.5 px-3 text-right font-mono" x-text="'Rs ' + Number(b.net_amount).toLocaleString()"></td>
                                    <td class="py-2.5 px-3 text-right font-mono text-slate-500" x-text="'Rs ' + Number(b.paid_amount).toLocaleString()"></td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold text-rose-600 dark:text-rose-400" x-text="'Rs ' + Number(b.balance_amount).toLocaleString()"></td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                        <span x-text="'Rs ' + Number(allocations[b.id] || 0).toLocaleString()"></span>
                                    </td>
                                </tr>
                            </template>
                            <template x-if="filteredBilties.length === 0">
                                <tr>
                                    <td colspan="9" class="py-8 text-center text-slate-400">
                                        No unsettled bilties found matching the current party filter.
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- Selection Summary Card -->
                <div class="flex flex-wrap items-center justify-between p-3.5 bg-slate-50 dark:bg-slate-800/40 rounded-xl border border-slate-200 dark:border-slate-800">
                    <div class="text-xs text-slate-600 dark:text-slate-400">
                        Selected: <strong class="text-slate-900 dark:text-slate-100" x-text="selectedIds.length"></strong> bilties
                    </div>
                    <div class="flex items-center gap-4 text-xs font-mono">
                        <div>
                            Total Outstanding:
                            <strong class="text-rose-600 dark:text-rose-400 font-bold" x-text="'Rs ' + totalSelectedBalance.toLocaleString()"></strong>
                        </div>
                        <div>
                            Total Allocated:
                            <strong class="text-emerald-600 dark:text-emerald-400 font-bold" x-text="'Rs ' + Number(amount || 0).toLocaleString()"></strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 2: Payment Receipt Details & Amounts -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-4">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-accent-500/10 text-accent-600 font-bold text-xs flex items-center justify-center">2</span>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Payment Collection Details</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Amount Paid -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Amount Received (Rs) <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                type="number"
                                name="amount"
                                step="0.01"
                                min="0.01"
                                :max="totalSelectedBalance > 0 ? totalSelectedBalance : null"
                                required
                                x-model="amount"
                                @input="recalculateAllocation()"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-sm font-mono font-bold text-emerald-600 dark:text-emerald-400 focus:outline-none focus:border-accent-500"
                                placeholder="0.00"
                            >
                            <button
                                type="button"
                                @click="amount = totalSelectedBalance; recalculateAllocation()"
                                class="absolute right-2 top-2 text-[10px] px-2 py-0.5 rounded bg-accent-500/10 text-accent-600 font-semibold hover:bg-accent-500/20"
                            >
                                Full Pay
                            </button>
                        </div>
                        <p x-show="Number(amount) > totalSelectedBalance" class="text-[11px] text-rose-500 font-semibold mt-1" style="display: none;">
                            Cannot exceed total selected balance of Rs <span x-text="Number(totalSelectedBalance).toLocaleString()"></span>
                        </p>
                        <p x-show="Number(amount) <= totalSelectedBalance" class="text-[10px] text-slate-400 mt-1">
                            Accepts partial payments; automatically distributed across bilties in order.
                        </p>
                    </div>

                    <!-- Payment Method -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Payment Method <span class="text-rose-500">*</span>
                        </label>
                        <select
                            name="payment_method"
                            required
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                            <option value="cash">Cash Collection</option>
                            <option value="bank_transfer">Bank Transfer / Online</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>

                    <!-- Payment Date -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Payment Date
                        </label>
                        <input
                            type="date"
                            name="payment_date"
                            value="{{ date('Y-m-d') }}"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                    </div>

                    <!-- Delivery Boy / Staff Handover -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Delivered / Collected By <span class="text-slate-400 font-normal">(Optional)</span>
                        </label>
                        <select
                            name="delivery_staff_id"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                            <option value="">-- Office Counter / Direct Cashier --</option>
                            @foreach($deliveryStaff as $staff)
                                <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->phone }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Transaction Ref / Cheque No -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Transaction Reference / Cheque # <span class="text-slate-400 font-normal">(Optional)</span>
                        </label>
                        <input
                            type="text"
                            name="transaction_ref"
                            placeholder="e.g. TRX-98234 or Cheque # 001928"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 font-mono"
                        >
                    </div>

                    <!-- Notes -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Remarks / Settlement Notes <span class="text-slate-400 font-normal">(Optional)</span>
                        </label>
                        <input
                            type="text"
                            name="notes"
                            placeholder="e.g. Received partial cash against consolidated delivery"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
                    <a
                        href="{{ route('payments.index') }}"
                        class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 transition"
                    >
                        Cancel
                    </a>
                    <button
                        type="submit"
                        :disabled="selectedIds.length === 0 || !amount || Number(amount) <= 0"
                        class="px-5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer shadow-xs"
                    >
                        <i class="ri-check-line text-sm"></i>
                        <span>Record Payment (Rs <span x-text="Number(amount || 0).toLocaleString()"></span>)</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        function paymentCreator(config) {
            return {
                unpaidBilties: config.unpaidBilties || [],
                selectedPartyId: config.selectedPartyId || '',
                selectedIds: (config.preselectedIds || []).map(Number),
                amount: '',
                allocations: {},

                get filteredBilties() {
                    if (!this.selectedPartyId) {
                        return this.unpaidBilties;
                    }
                    return this.unpaidBilties.filter(b => String(b.party_id) === String(this.selectedPartyId));
                },

                get totalSelectedBalance() {
                    return this.unpaidBilties
                        .filter(b => this.selectedIds.includes(b.id))
                        .reduce((sum, b) => sum + Number(b.balance_amount || 0), 0);
                },

                filterByParty() {
                    // Auto select all filtered bilties if party chosen
                    if (this.selectedPartyId) {
                        this.selectedIds = this.filteredBilties.map(b => b.id);
                    }
                    this.recalculateAllocation();
                },

                toggleSelectAll(checked) {
                    if (checked) {
                        this.selectedIds = this.filteredBilties.map(b => b.id);
                    } else {
                        this.selectedIds = [];
                    }
                    this.recalculateAllocation();
                },

                toggleBilty(id) {
                    const idx = this.selectedIds.indexOf(id);
                    if (idx > -1) {
                        this.selectedIds.splice(idx, 1);
                    } else {
                        this.selectedIds.push(id);
                    }
                    this.recalculateAllocation();
                },

                recalculateAllocation() {
                    let remaining = Number(this.amount || 0);
                    const newAlloc = {};

                    for (const b of this.unpaidBilties) {
                        if (!this.selectedIds.includes(b.id)) {
                            newAlloc[b.id] = 0;
                            continue;
                        }

                        const bal = Number(b.balance_amount || 0);
                        if (remaining > 0 && bal > 0) {
                            const alloc = Math.min(bal, remaining);
                            newAlloc[b.id] = alloc;
                            remaining -= alloc;
                        } else {
                            newAlloc[b.id] = 0;
                        }
                    }

                    this.allocations = newAlloc;
                },

                init() {
                    if (this.selectedIds.length > 0) {
                        this.amount = this.totalSelectedBalance;
                    }
                    this.recalculateAllocation();
                }
            };
        }
    </script>
</x-layouts.dashboard>

