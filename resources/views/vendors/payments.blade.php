<x-layouts.dashboard title="Vendor Freight Settlements & Payouts">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 dark:text-slate-500 mb-1">
                <a href="{{ route('vendors.index') }}" class="hover:text-accent-500 transition-colors">Vendors</a>
                <i class="ri-arrow-right-s-line"></i>
                <span class="text-slate-600 dark:text-slate-300">Freight Payouts & Settlements</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2.5">
                <i class="ri-refund-2-line text-accent-500"></i>
                <span>Vendor Freight Payouts</span>
            </h1>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                @click="payModalOpen = true; createModalOpen = true; $dispatch('open-pay-modal')"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-xs font-bold text-white shadow-xs transition-colors"
            >
                <i class="ri-add-line text-sm"></i>
                <span>Make Vendor Payout</span>
            </button>
            <a href="{{ route('vendors.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-medium text-slate-700 dark:text-slate-300 transition-colors">
                <i class="ri-truck-line"></i>
                <span>Vendors Roster</span>
            </a>
        </div>
    </x-slot:header>

    <div
        x-data="{
            payModalOpen: {{ ($prefillVendorId || $prefillArrivalId || $prefillAmount) ? 'true' : 'false' }},
            createModalOpen: {{ ($prefillVendorId || $prefillArrivalId || $prefillAmount) ? 'true' : 'false' }},
            selectedVendorId: '{{ $prefillVendorId ?? old('vendor_id', '') }}',
            selectedVoucherIds: [{{ $prefillArrivalId ? "'$prefillArrivalId'" : '' }}],
            amount: '{{ $prefillAmount ?? old('amount', '') }}',
            vendorVouchers: [],
            loadingVouchers: false,

            init() {
                if (this.selectedVendorId) {
                    this.fetchVouchers();
                }
                this.$watch('selectedVendorId', () => {
                    this.selectedVoucherIds = [];
                    this.fetchVouchers();
                });
            },

            async fetchVouchers() {
                if (!this.selectedVendorId) {
                    this.vendorVouchers = [];
                    return;
                }
                this.loadingVouchers = true;
                try {
                    const res = await fetch('{{ url('/vendors') }}/' + this.selectedVendorId + '/unpaid-vouchers');
                    const data = await res.json();
                    this.vendorVouchers = data.vouchers || [];
                    if (this.selectedVoucherIds.length === 0 && '{{ $prefillArrivalId }}') {
                        this.selectedVoucherIds = ['{{ $prefillArrivalId }}'];
                    }
                } catch (e) {
                    console.error('Failed to load unpaid vouchers', e);
                    this.vendorVouchers = [];
                } finally {
                    this.loadingVouchers = false;
                }
            },

            get totalSelectedDue() {
                return this.vendorVouchers
                    .filter(v => this.selectedVoucherIds.includes(String(v.id)))
                    .reduce((sum, v) => sum + parseFloat(v.remaining_balance || 0), 0);
            },

            toggleVoucher(id) {
                const sid = String(id);
                if (this.selectedVoucherIds.includes(sid)) {
                    this.selectedVoucherIds = this.selectedVoucherIds.filter(x => x !== sid);
                } else {
                    this.selectedVoucherIds.push(sid);
                }
            },

            selectAllVouchers() {
                this.selectedVoucherIds = this.vendorVouchers.map(v => String(v.id));
            },

            clearVouchers() {
                this.selectedVoucherIds = [];
            },

            applySelectedDue() {
                if (this.totalSelectedDue > 0) {
                    this.amount = this.totalSelectedDue.toFixed(2);
                }
            },

            allocationPreview() {
                const amt = parseFloat(this.amount) || 0;
                if (amt <= 0 || this.selectedVoucherIds.length === 0) return [];
                let rem = amt;
                const result = [];
                const selected = this.vendorVouchers.filter(v => this.selectedVoucherIds.includes(String(v.id)));
                for (const v of selected) {
                    const due = parseFloat(v.remaining_balance);
                    if (rem <= 0) {
                        result.push({ challan: v.challan_no, code: v.code, allocated: 0, balance: due, status: 'UNPAID' });
                        continue;
                    }
                    const alloc = Math.min(rem, due);
                    const left = Math.max(0, due - alloc);
                    const status = left <= 0 ? 'PAID' : 'PARTIAL';
                    result.push({ challan: v.challan_no, code: v.code, allocated: alloc, balance: left, status: status });
                    rem = Math.max(0, rem - alloc);
                }
                if (rem > 0) {
                    result.push({ challan: 'Excess / General Advance', code: 'UNALLOCATED', allocated: rem, balance: 0, status: 'ADVANCE' });
                }
                return result;
            }
        }"
        @open-pay-modal.window="payModalOpen = true; createModalOpen = true"
        class="space-y-6"
    >
        <!-- Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-accent-500/10 text-accent-500 flex items-center justify-center font-bold text-xl shrink-0">
                    <i class="ri-refund-2-line"></i>
                </div>
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider">Total Payouts Made</span>
                    <h3 class="text-xl font-bold font-mono text-slate-900 dark:text-slate-100 mt-0.5">
                        Rs. {{ number_format($totalPaid, 2) }}
                    </h3>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-sky-500/10 text-sky-500 flex items-center justify-center font-bold text-xl shrink-0">
                    <i class="ri-file-list-3-line"></i>
                </div>
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider">Transactions Count</span>
                    <h3 class="text-xl font-bold font-mono text-slate-900 dark:text-slate-100 mt-0.5">
                        {{ $payments->total() }} Payouts
                    </h3>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-rose-500/10 text-rose-500 flex items-center justify-center font-bold text-xl shrink-0">
                    <i class="ri-hand-coin-line"></i>
                </div>
                <div>
                    <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider">Current Outstanding Payables</span>
                    <h3 class="text-xl font-bold font-mono text-rose-500 mt-0.5">
                        Rs. {{ number_format(\App\Models\Vendor::sum('balance'), 2) }}
                    </h3>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <form action="{{ route('vendors.payments.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <!-- Filter by Vendor -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Filter by Vendor</label>
                    <select
                        name="vendor_id"
                        class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                    >
                        <option value="">All Transporters / Vendors</option>
                        @foreach($vendors as $v)
                            <option value="{{ $v->id }}" {{ (string)($filters['vendor_id'] ?? '') === (string)$v->id ? 'selected' : '' }}>
                                {{ $v->name }} ({{ $v->city ?? 'Main' }})
                            </option>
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
                        <span>Apply Filter</span>
                    </button>
                    <a
                        href="{{ route('vendors.payments.index') }}"
                        class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-xs font-medium text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                    >
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Payments Table -->
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-100/70 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 font-semibold tracking-wider uppercase text-[11px]">
                            <th class="py-3 px-4">Payment Code</th>
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-4">Vendor / Transporter</th>
                            <th class="py-3 px-4">Payment Source (COA)</th>
                            <th class="py-3 px-4">Method & Ref #</th>
                            <th class="py-3 px-4 text-right">Amount (Rs.)</th>
                            <th class="py-3 px-4">Recorded By</th>
                            <th class="py-3 px-4 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        @forelse($payments as $p)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                                <!-- Code -->
                                <td class="py-2.5 px-4 font-mono font-bold text-slate-900 dark:text-slate-100">
                                    <div>{{ $p->code }}</div>
                                    @if($p->truckArrival)
                                        <div class="mt-0.5">
                                            <a
                                                href="{{ route('truck-arrivals.show', $p->truckArrival->code) }}"
                                                class="inline-flex items-center gap-1 text-[11px] font-normal text-accent-600 dark:text-accent-400 hover:underline"
                                                title="Linked Inward Voucher"
                                            >
                                                <i class="ri-file-list-2-line text-xs"></i>
                                                <span>#{{ $p->truckArrival->challan_no ?? $p->truckArrival->code }}</span>
                                            </a>
                                        </div>
                                    @endif
                                </td>

                                <!-- Date -->
                                <td class="py-2.5 px-4 text-slate-600 dark:text-slate-400">
                                    {{ $p->payment_date ? $p->payment_date->format('d M Y') : '—' }}
                                </td>

                                <!-- Vendor -->
                                <td class="py-2.5 px-4 font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $p->vendor->name ?? '—' }}
                                    @if($p->vendor?->city)
                                        <span class="text-[10px] text-slate-400 font-normal">({{ $p->vendor->city }})</span>
                                    @endif
                                </td>

                                <!-- Payment Account -->
                                <td class="py-2.5 px-4 font-mono text-slate-700 dark:text-slate-300">
                                    {{ $p->paymentAccount->name ?? 'Cash Counter' }}
                                </td>

                                <!-- Method & Reference -->
                                <td class="py-2.5 px-4 text-slate-600 dark:text-slate-400">
                                    <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 uppercase">
                                        {{ $p->payment_method }}
                                    </span>
                                    @if($p->reference_no)
                                        <span class="font-mono text-slate-500 block text-[10px] mt-0.5">Ref: {{ $p->reference_no }}</span>
                                    @endif
                                    @if($p->truckArrival)
                                        <span class="font-mono text-slate-500 dark:text-slate-400 block text-[10px] mt-0.5">
                                            Voucher: #{{ $p->truckArrival->challan_no ?? $p->truckArrival->code }}
                                        </span>
                                    @endif
                                </td>

                                <!-- Amount (Red font for credit cash outflow) -->
                                <td class="py-2.5 px-4 text-right font-mono font-bold text-rose-500">
                                    Rs. {{ number_format((float) $p->amount, 2) }}
                                </td>

                                <!-- Recorded By -->
                                <td class="py-2.5 px-4 text-slate-500">
                                    {{ $p->creator->name ?? 'System' }}
                                </td>

                                <!-- Actions -->
                                <td class="py-2.5 px-4 text-center">
                                    <a
                                        href="{{ route('vendors.payments.print', $p->id) }}"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 text-[11px] font-medium text-slate-700 dark:text-slate-300 transition-colors"
                                        title="Print Payment Slip"
                                    >
                                        <i class="ri-printer-line"></i>
                                        <span>Print Slip</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 text-center text-slate-400">
                                    <i class="ri-refund-2-line text-3xl mb-2 block opacity-40"></i>
                                    <span>No vendor payouts recorded yet. Click "Make Vendor Payout" to disburse truck freight liabilities.</span>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($payments->hasPages())
                <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                    {{ $payments->links() }}
                </div>
            @endif
        </div>

        <!-- Make Vendor Payout Modal -->
        <div
            x-show="payModalOpen || createModalOpen"
            x-transition
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            style="display: none;"
        >
            <div
                @click.away="payModalOpen = false; createModalOpen = false"
                class="w-full max-w-5xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm"
            >
                <div class="p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-accent-500/10 text-accent-500 flex items-center justify-center font-bold text-sm">
                            <i class="ri-refund-2-line"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 uppercase tracking-wider">Record Vendor Freight Payout</h3>
                    </div>
                    <button @click="payModalOpen = false; createModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                        <i class="ri-close-line text-lg"></i>
                    </button>
                </div>

                <form action="{{ route('vendors.payments.store') }}" method="POST" class="p-5">
                    @csrf
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div class="space-y-4">

                    <!-- Vendor Select -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Select Vendor / Transporter <span class="text-rose-500">*</span>
                        </label>
                        <select
                            name="vendor_id"
                            x-model="selectedVendorId"
                            required
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                            <option value="">-- Choose Transporter --</option>
                            @foreach($vendors as $v)
                                <option value="{{ $v->id }}" {{ (string)($prefillVendorId ?? old('vendor_id')) === (string)$v->id ? 'selected' : '' }}>
                                    {{ $v->name }} (Payable: Rs. {{ number_format((float)$v->balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Multi-Voucher FIFO Allocation Selection -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                                Select Vouchers to Settle (Multi-Select)
                            </label>
                            <div class="flex items-center gap-2" x-show="vendorVouchers.length > 0">
                                <button type="button" @click="selectAllVouchers()" class="text-[11px] text-accent-500 hover:underline font-medium">Select All</button>
                                <span class="text-slate-300 dark:text-slate-700">•</span>
                                <button type="button" @click="clearVouchers()" class="text-[11px] text-slate-400 hover:underline">Clear</button>
                            </div>
                        </div>

                        <!-- Loading Indicator -->
                        <div x-show="loadingVouchers" class="p-3 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 text-center text-xs text-slate-400">
                            <i class="ri-loader-4-line animate-spin mr-1"></i> Loading pending vouchers for vendor...
                        </div>

                        <!-- Vouchers List -->
                        <div x-show="!loadingVouchers && vendorVouchers.length > 0" class="max-h-48 overflow-y-auto space-y-1.5 p-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50">
                            <template x-for="v in vendorVouchers" :key="v.id">
                                <label
                                    :class="selectedVoucherIds.includes(String(v.id)) ? 'border-accent-500 bg-accent-50/20 dark:bg-accent-950/20' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900'"
                                    class="flex items-center justify-between p-2 rounded-lg border text-xs cursor-pointer transition-colors hover:border-accent-400"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <input
                                            type="checkbox"
                                            :value="String(v.id)"
                                            :checked="selectedVoucherIds.includes(String(v.id))"
                                            @change="toggleVoucher(v.id)"
                                            class="rounded border-slate-300 text-accent-500 focus:ring-accent-400"
                                        >
                                        <div>
                                            <div class="font-bold font-mono text-slate-900 dark:text-slate-100 flex items-center gap-1.5">
                                                <span>#<span x-text="v.challan_no"></span></span>
                                                <span class="text-[10px] text-slate-400 font-normal" x-text="'(' + v.code + ')'"></span>
                                            </div>
                                            <div class="text-[10px] text-slate-500">
                                                <span x-text="v.arrival_date"></span> &bull; Truck: <span x-text="v.truck_no"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right font-mono">
                                        <div class="font-bold text-rose-500">
                                            Rs. <span x-text="parseFloat(v.remaining_balance).toLocaleString()"></span>
                                        </div>
                                        <div class="text-[10px] text-slate-400">
                                            Total: Rs. <span x-text="parseFloat(v.net_payable).toLocaleString()"></span>
                                        </div>
                                    </div>
                                </label>
                            </template>
                        </div>

                        <!-- Empty state when vendor selected but 0 pending vouchers -->
                        <div x-show="!loadingVouchers && selectedVendorId && vendorVouchers.length === 0" class="p-2.5 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 text-center text-xs text-slate-400">
                            No unpaid vouchers for this transporter. Payout will be recorded as general vendor advance.
                        </div>

                        <!-- Selected Summary Bar -->
                        <div x-show="selectedVoucherIds.length > 0" class="mt-2 p-2 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-between text-xs">
                            <span class="text-slate-600 dark:text-slate-400">
                                Selected: <strong x-text="selectedVoucherIds.length"></strong> voucher(s) &bull; Total Due: <strong class="text-rose-500 font-mono">Rs. <span x-text="totalSelectedDue.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></strong>
                            </span>
                            <button
                                type="button"
                                @click="applySelectedDue()"
                                class="px-2 py-0.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white font-semibold text-[11px] transition-colors"
                            >
                                Pay Full Due
                            </button>
                        </div>

                        <!-- Hidden Inputs for Form Submission -->
                        <template x-for="id in selectedVoucherIds" :key="'post-' + id">
                            <input type="hidden" name="selected_arrival_ids[]" :value="id">
                        </template>
                    </div>
                    </div>

                    <div class="space-y-4">
                    <!-- Payment Source Account -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Disbursement Account (Cash Counter or Bank) <span class="text-rose-500">*</span>
                        </label>
                        <select
                            name="payment_account_id"
                            required
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 font-mono"
                        >
                            @foreach($paymentAccounts as $pa)
                                <option value="{{ $pa->id }}" {{ old('payment_account_id') == $pa->id ? 'selected' : '' }}>
                                    [{{ $pa->code }}] {{ $pa->name }} (Bal: Rs. {{ number_format((float)$pa->current_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <!-- Amount -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Amount Paid (Rs.) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="1"
                                name="amount"
                                x-model="amount"
                                value="{{ $prefillAmount ?? old('amount', '') }}"
                                required
                                placeholder="e.g. 50000"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono font-bold text-rose-500 focus:outline-none focus:border-accent-500"
                            >
                        </div>

                        <!-- Date -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Payment Date <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="date"
                                name="payment_date"
                                value="{{ old('payment_date', date('Y-m-d')) }}"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                            >
                        </div>
                    </div>

                    <!-- Live FIFO Allocation Preview -->
                    <div x-show="allocationPreview().length > 0" class="p-3 rounded-xl border border-accent-200 dark:border-accent-900 bg-accent-50/20 dark:bg-accent-950/20 space-y-1.5">
                        <div class="flex items-center justify-between text-xs font-bold text-slate-900 dark:text-slate-100">
                            <span><i class="ri-git-merge-line text-accent-500 mr-1"></i> Sequential (FIFO) Payout Allocation:</span>
                            <span class="text-[11px] font-mono text-accent-600 dark:text-accent-400">Paying Rs. <span x-text="(parseFloat(amount) || 0).toLocaleString()"></span></span>
                        </div>
                        <div class="space-y-1 text-xs">
                            <template x-for="item in allocationPreview()" :key="item.code">
                                <div class="flex items-center justify-between py-1 border-b border-slate-200/50 dark:border-slate-800/50 last:border-none">
                                    <div class="flex items-center gap-1.5 font-mono">
                                        <span class="font-bold">#<span x-text="item.challan"></span></span>
                                        <span class="text-[10px] text-slate-400" x-text="item.code"></span>
                                    </div>
                                    <div class="flex items-center gap-2 font-mono">
                                        <span class="font-bold text-emerald-600 dark:text-emerald-400">
                                            Rs. <span x-text="item.allocated.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span>
                                        </span>
                                        <template x-if="item.status === 'PAID'">
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">PAID</span>
                                        </template>
                                        <template x-if="item.status === 'PARTIAL'">
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/20">
                                                PARTIAL (Due: Rs. <span x-text="item.balance.toLocaleString()"></span>)
                                            </span>
                                        </template>
                                        <template x-if="item.status === 'ADVANCE'">
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-500/10 text-blue-600 border border-blue-500/20">EXCESS ADVANCE</span>
                                        </template>
                                        <template x-if="item.status === 'UNPAID'">
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-500/10 text-rose-600 border border-rose-500/20">UNPAID</span>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <!-- Method -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Payment Method <span class="text-rose-500">*</span>
                            </label>
                            <select
                                name="payment_method"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                            >
                                <option value="Cash" {{ old('payment_method') === 'Cash' ? 'selected' : '' }}>Cash</option>
                                <option value="Bank Transfer" {{ old('payment_method') === 'Bank Transfer' ? 'selected' : '' }}>Bank Transfer / Online</option>
                                <option value="Cheque" {{ old('payment_method') === 'Cheque' ? 'selected' : '' }}>Cheque</option>
                                <option value="Other" {{ old('payment_method') === 'Other' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>

                        <!-- Reference No -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Cheque / Slip / Ref #
                            </label>
                            <input
                                type="text"
                                name="reference_no"
                                value="{{ old('reference_no', '') }}"
                                placeholder="e.g. CHQ-99120"
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                            >
                        </div>
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Payment Notes / Remarks
                        </label>
                        <input
                            type="text"
                            name="notes"
                            value="{{ old('notes', '') }}"
                            placeholder="Optional notes regarding receipt or settlement balance"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                    </div>

                    <!-- Buttons -->
                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <button
                            type="button"
                            @click="payModalOpen = false; createModalOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-bold text-xs shadow-xs transition-colors flex items-center gap-1.5"
                        >
                            <i class="ri-check-line"></i>
                            <span>Confirm & Disburse</span>
                        </button>
                    </div>
                    </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.dashboard>

