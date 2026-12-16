{{-- resources/views/payments/index.blade.php --}}
<x-layouts.dashboard title="Cashier Daily Collection Ledger">
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800/80">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                    <i class="ri-hand-coin-line text-accent-500"></i>
                    Cashier Daily Collection Ledger
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Multi-installment payments, delivery boy cash handovers, and party settlement audit trail
                </p>
            </div>

            <!-- Export / Quick Info -->
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    onclick="window.openPrint('{{ route('print.reports.payments', request()->all()) }}', 'Payments Register')"
                    class="inline-flex items-center gap-1.5 bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold rounded-xl px-3.5 py-2 cursor-pointer shadow-xs whitespace-nowrap transition-colors"
                    title="Print Payments Register"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
                <a
                    href="{{ route('payments.create') }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold cursor-pointer transition shadow-xs whitespace-nowrap"
                >
                    <i class="ri-add-line text-sm"></i>
                    <span>Receive Payment</span>
                </a>
                <span class="text-xs px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400">
                    <strong class="text-slate-900 dark:text-slate-100">{{ number_format($summary['count']) }}</strong> Collections Recorded
                </span>
            </div>
        </div>

        <!-- Collection Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Total Collected -->
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4">
                <div class="flex items-center justify-between text-slate-400 text-xs mb-1">
                    <span class="uppercase tracking-wider font-medium">Total Collected</span>
                    <i class="ri-money-dollar-circle-line text-base text-accent-500"></i>
                </div>
                <div class="text-xl font-bold text-emerald-600 dark:text-emerald-400 font-mono">
                    Rs {{ number_format($summary['total_collected'], 2) }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    All payment modes combined
                </div>
            </div>

            <!-- Cash Collections -->
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4">
                <div class="flex items-center justify-between text-slate-400 text-xs mb-1">
                    <span class="uppercase tracking-wider font-medium">Cash in Hand</span>
                    <i class="ri-cash-line text-base text-emerald-500"></i>
                </div>
                <div class="text-xl font-bold text-emerald-600 dark:text-emerald-400 font-mono">
                    Rs {{ number_format($summary['cash_total'], 2) }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Physical cash collected at counter
                </div>
            </div>

            <!-- Bank Transfers -->
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4">
                <div class="flex items-center justify-between text-slate-400 text-xs mb-1">
                    <span class="uppercase tracking-wider font-medium">Bank Transfers</span>
                    <i class="ri-bank-line text-base text-sky-500"></i>
                </div>
                <div class="text-xl font-bold text-sky-600 dark:text-sky-400 font-mono">
                    Rs {{ number_format($summary['bank_total'], 2) }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Direct account deposits & IBFT
                </div>
            </div>

            <!-- Cheques -->
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4">
                <div class="flex items-center justify-between text-slate-400 text-xs mb-1">
                    <span class="uppercase tracking-wider font-medium">Cheques / Clearing</span>
                    <i class="ri-coupon-line text-base text-amber-500"></i>
                </div>
                <div class="text-xl font-bold text-amber-600 dark:text-amber-400 font-mono">
                    Rs {{ number_format($summary['cheque_total'], 2) }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Under clearing & post-dated cheques
                </div>
            </div>
        </div>

        <!-- Filter Form -->
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4">
            <form method="GET" action="{{ route('payments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <!-- Search Query -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Search Ref / Party / Bilty</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        dir="auto"
                        placeholder="Search..."
                        class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:outline-hidden focus:border-accent-500"
                    />
                </div>

                <!-- Delivery Staff Filter -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Delivery Boy</label>
                    <x-searchable-select
                        name="delivery_staff_id"
                        size="sm"
                        :options="collect($deliveryStaff)->map(fn($s) => ['value' => (string) $s->id, 'label' => $s->name, 'sublabel' => $s->phone ?? null])->prepend(['value' => '', 'label' => 'All Delivery Staff', 'sublabel' => null])->all()"
                        :value="request('delivery_staff_id')"
                        placeholder="All Delivery Staff"
                    />
                </div>

                <!-- Payment Method Filter -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Payment Method</label>
                    <select
                        name="payment_method"
                        class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:outline-hidden focus:border-accent-500"
                    >
                        <option value="">All Methods</option>
                        <option value="cash" {{ request('payment_method') === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="bank_transfer" {{ request('payment_method') === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                        <option value="cheque" {{ request('payment_method') === 'cheque' ? 'selected' : '' }}>Cheque</option>
                    </select>
                </div>

                <!-- Date From -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Date From</label>
                    <input
                        type="date"
                        name="from_date"
                        value="{{ request('from_date', request('date_from', request('date'))) }}"
                        class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:outline-hidden focus:border-accent-500"
                    />
                </div>

                <!-- Date To -->
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Date To</label>
                    <input
                        type="date"
                        name="to_date"
                        value="{{ request('to_date', request('date_to', request('date'))) }}"
                        class="w-full text-xs px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:outline-hidden focus:border-accent-500"
                    />
                </div>

                <!-- Filter Actions -->
                <div class="flex items-end gap-2">
                    <button
                        type="submit"
                        class="px-4 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold flex-1 transition"
                    >
                        Apply Filters
                    </button>
                    @if(request()->anyFilled(['search', 'date', 'delivery_staff_id', 'payment_method', 'from_date', 'to_date', 'date_from', 'date_to']))
                        <a
                            href="{{ route('payments.index') }}"
                            class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 text-xs transition"
                            title="Reset filters"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Ledger Transactions Table -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs min-h-[480px] flex flex-col">
            <div class="overflow-x-auto flex-1 pb-36">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="py-3 px-3 w-12 text-center">#</th>
                            <th class="py-3 px-3">Date</th>
                            <th class="py-3 px-3">Bilty / Reference</th>
                            <th class="py-3 px-3">Party / Receiver</th>
                            <th class="py-3 px-3">Collected By</th>
                            <th class="py-3 px-3">Cashier</th>
                            <th class="py-3 px-3 text-center">Method</th>
                            <th class="py-3 px-3">Trx Ref / Notes</th>
                            <th class="py-3 px-3 text-right">Amount</th>
                            <th class="py-3 px-3 text-center w-16">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 text-slate-700 dark:text-slate-300">
                        @forelse($payments as $payment)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                                <!-- Receipt # -->
                                <td class="py-3 px-3 text-center">
                                    <a
                                        href="{{ route('payments.show', $payment->code) }}"
                                        class="font-mono font-bold text-accent-500 hover:text-accent-600 hover:underline text-xs block"
                                        title="View Payment Breakdown"
                                    >
                                        {{ $payment->code }}
                                    </a>
                                    <span class="font-mono text-slate-400 text-[10px]">
                                        #{{ $loop->iteration }}
                                    </span>
                                </td>

                                <!-- Date -->
                                <td class="py-3 px-3 whitespace-nowrap text-slate-500">
                                    {{ $payment->payment_date ? $payment->payment_date->format('d-M-Y') : '—' }}
                                </td>

                                <!-- Bilty / Ref -->
                                <td class="py-3 px-3">
                                    @if($payment->bilties->isNotEmpty())
                                        @if($payment->bilties->count() === 1)
                                            @php $singleBilty = $payment->bilties->first(); @endphp
                                            <div class="font-medium text-slate-900 dark:text-slate-100">
                                                <a
                                                    href="{{ route('bilties.show', $singleBilty->code) }}"
                                                    class="hover:text-accent-500 hover:underline transition-colors"
                                                    title="View Bilty"
                                                >
                                                    Bilty #{{ $singleBilty->manual_bilty_no }}
                                                </a>
                                            </div>
                                            @if($singleBilty->truckArrival)
                                                <a
                                                    href="{{ route('truck-arrivals.show', $singleBilty->truckArrival->code) }}"
                                                    class="text-[10px] text-accent-500 hover:underline transition-colors block"
                                                    title="View Voucher"
                                                >
                                                    Voucher: {{ $singleBilty->truckArrival->challan_no ?: $singleBilty->truckArrival->code }}
                                                </a>
                                            @endif
                                        @else
                                            <div class="font-medium text-slate-900 dark:text-slate-100">
                                                <a
                                                    href="{{ route('payments.show', $payment->code) }}"
                                                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-accent-500/10 text-accent-600 dark:text-accent-400 border border-accent-500/20 hover:bg-accent-500/20"
                                                    title="View {{ $payment->bilties->count() }} Bilties Covered"
                                                >
                                                    <i class="ri-file-copy-2-line"></i> Bulk ({{ $payment->bilties->count() }} Bilties)
                                                </a>
                                            </div>
                                            <div class="flex flex-wrap gap-1 mt-1 max-w-xs">
                                                @foreach($payment->bilties->take(3) as $linkedBilty)
                                                    <a
                                                        href="{{ route('bilties.show', $linkedBilty->code) }}"
                                                        class="text-[10px] font-mono text-slate-600 dark:text-slate-400 hover:text-accent-500 hover:underline bg-slate-100 dark:bg-slate-800 px-1 py-0.5 rounded"
                                                        title="Bilty #{{ $linkedBilty->manual_bilty_no }} (Allocated: Rs {{ number_format((float) ($linkedBilty->pivot->allocated_amount ?? 0), 2) }})"
                                                    >
                                                        #{{ $linkedBilty->manual_bilty_no }}
                                                    </a>
                                                @endforeach
                                                @if($payment->bilties->count() > 3)
                                                    <a href="{{ route('payments.show', $payment->code) }}" class="text-[10px] text-slate-400 font-mono hover:text-accent-500">
                                                        +{{ $payment->bilties->count() - 3 }} more
                                                    </a>
                                                @endif
                                            </div>
                                        @endif
                                    @elseif($payment->bilty)
                                        <div class="font-medium text-slate-900 dark:text-slate-100">
                                            <a
                                                href="{{ route('bilties.show', $payment->bilty->code) }}"
                                                class="hover:text-accent-500 hover:underline transition-colors"
                                                title="View Bilty"
                                            >
                                                Bilty #{{ $payment->bilty->manual_bilty_no }}
                                            </a>
                                        </div>
                                        @if($payment->bilty->truckArrival)
                                            <a
                                                href="{{ route('truck-arrivals.show', $payment->bilty->truckArrival->code) }}"
                                                class="text-[10px] text-accent-500 hover:underline transition-colors block"
                                                title="View Voucher"
                                            >
                                                Voucher: {{ $payment->bilty->truckArrival->challan_no ?: $payment->bilty->truckArrival->code }}
                                            </a>
                                        @endif
                                    @elseif($payment->party)
                                        <a
                                            href="{{ route('parties.show', $payment->party) }}"
                                            class="text-xs font-semibold text-purple-600 dark:text-purple-400 hover:underline transition-colors"
                                            title="View Party Account Ledger"
                                        >
                                            Party Account Settlement
                                        </a>
                                    @else
                                        <span class="text-slate-400">Direct Entry</span>
                                    @endif
                                </td>

                                <!-- Party / Receiver -->
                                <td class="py-3 px-3 max-w-xs">
                                    @if($payment->bilty)
                                        @if($payment->bilty->party)
                                            <a
                                                href="{{ route('parties.show', $payment->bilty->party) }}"
                                                class="font-semibold text-accent-500 hover:text-accent-600 hover:underline truncate block font-urdu"
                                                dir="auto"
                                                title="View Party Account Ledger ({{ $payment->bilty->party->code }})"
                                            >
                                                {{ $payment->bilty->receiver_name }}
                                            </a>
                                        @else
                                            <div class="font-semibold text-slate-800 dark:text-slate-200 truncate font-urdu" dir="auto">
                                                {{ $payment->bilty->receiver_name }}
                                            </div>
                                        @endif
                                        @if($payment->bilty->receiver_phone)
                                            <div class="text-[10px] text-slate-400 truncate font-mono">
                                                {{ $payment->bilty->receiver_phone }}
                                            </div>
                                        @endif
                                    @elseif($payment->party)
                                        <div class="font-semibold text-slate-800 dark:text-slate-200">
                                            <a
                                                href="{{ route('parties.show', $payment->party) }}"
                                                class="text-accent-500 hover:text-accent-600 hover:underline transition-colors font-urdu"
                                                dir="auto"
                                                title="View Party Account Ledger ({{ $payment->party->code }})"
                                            >
                                                {{ $payment->party->name }}
                                            </a>
                                        </div>
                                    @else
                                        —
                                    @endif
                                </td>

                                <!-- Collected By Staff -->
                                <td class="py-3 px-3">
                                    @if($payment->deliveryStaff)
                                        <a
                                            href="{{ route('delivery-staff.edit', $payment->deliveryStaff) }}"
                                            class="flex items-center gap-1 font-medium text-slate-800 dark:text-slate-200 hover:text-accent-500 hover:underline transition-colors"
                                            title="Edit Delivery Staff"
                                        >
                                            <i class="ri-user-line text-xs text-slate-400"></i>
                                            <span class="font-urdu" dir="auto">{{ $payment->deliveryStaff->name }}</span>
                                        </a>
                                    @else
                                        <span class="text-slate-400">Counter / Direct</span>
                                    @endif
                                </td>

                                <!-- Cashier -->
                                <td class="py-3 px-3 text-slate-600 dark:text-slate-400">
                                    {{ $payment->receivedByUser?->name ?? 'System' }}
                                </td>

                                <!-- Payment Method Badge -->
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    @if($payment->payment_method === 'cash')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                            <i class="ri-cash-line text-[10px]"></i>
                                            Cash
                                        </span>
                                    @elseif($payment->payment_method === 'bank_transfer')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20">
                                            <i class="ri-bank-line text-[10px]"></i>
                                            Bank Trx
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                            <i class="ri-coupon-line text-[10px]"></i>
                                            Cheque
                                        </span>
                                    @endif
                                </td>

                                <!-- Transaction Ref / Notes -->
                                <td class="py-3 px-3 text-slate-500 max-w-xs truncate">
                                    @if($payment->transaction_ref)
                                        <span class="font-mono text-slate-700 dark:text-slate-300">{{ $payment->transaction_ref }}</span>
                                    @endif
                                    @if($payment->notes)
                                        <span class="text-[11px] text-slate-400 block truncate font-urdu" dir="auto">{{ $payment->notes }}</span>
                                    @endif
                                    @if(!$payment->transaction_ref && !$payment->notes)
                                        —
                                    @endif
                                </td>

                                <!-- Amount -->
                                <td class="py-3 px-3 text-right font-mono font-bold text-emerald-600 dark:text-emerald-400 whitespace-nowrap">
                                    Rs {{ number_format((float) $payment->amount, 2) }}
                                </td>

                                <!-- Actions Dropdown (3 Vertical Dots) -->
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <div
                                        x-data="{ open: false, openUp: false }"
                                        x-init="$watch('open', value => {
                                            if (value) {
                                                const rect = $el.getBoundingClientRect();
                                                const container = $el.closest('.overflow-x-auto');
                                                const containerBottom = container ? container.getBoundingClientRect().bottom : window.innerHeight;
                                                const spaceBelow = Math.min(window.innerHeight, containerBottom) - rect.bottom;
                                                openUp = spaceBelow < 220 && (rect.top - (container ? container.getBoundingClientRect().top : 0)) > 220;
                                            }
                                        })"
                                        class="relative inline-block text-left"
                                    >
                                        <button
                                            type="button"
                                            @click="open = !open"
                                            @click.outside="open = false"
                                            class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 transition-colors focus:outline-none cursor-pointer"
                                            title="Actions"
                                        >
                                            <i class="ri-more-2-fill text-base"></i>
                                        </button>

                                        <div
                                            x-show="open"
                                            x-cloak
                                            x-transition:enter="transition ease-out duration-100"
                                            x-transition:enter-start="transform opacity-0 scale-95"
                                            x-transition:enter-end="transform opacity-100 scale-100"
                                            x-transition:leave="transition ease-in duration-75"
                                            x-transition:leave-start="transform opacity-100 scale-100"
                                            x-transition:leave-end="transform opacity-0 scale-95"
                                            :class="openUp ? 'bottom-full mb-1 origin-bottom-right' : 'top-full mt-1 origin-top-right'"
                                            class="absolute right-0 w-44 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xl py-1.5 z-50 text-xs text-left"
                                            style="display: none;"
                                        >
                                            <a
                                                href="{{ route('payments.show', $payment->code) }}"
                                                class="flex items-center gap-2 px-3 py-2 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
                                            >
                                                <i class="ri-eye-line text-sm text-slate-400"></i>
                                                <span>View Payment</span>
                                            </a>
                                            <button
                                                type="button"
                                                @click="open = false"
                                                onclick="window.openPrintModal('{{ route('payments.print', $payment->code) }}', 'Payment Receipt #{{ $payment->receipt_no ?? $payment->code }}')"
                                                class="w-full flex items-center gap-2 px-3 py-2 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors text-left cursor-pointer"
                                            >
                                                <i class="ri-printer-line text-sm text-slate-400"></i>
                                                <span>Print Receipt</span>
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-8 text-center text-slate-400">
                                    No payment receipts recorded matching the filter criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($payments->hasPages())
                <div class="p-4 border-t border-slate-100 dark:border-slate-800">
                    {{ $payments->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.dashboard>
