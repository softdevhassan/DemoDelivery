<x-layouts.dashboard title="Vendor Statement — {{ $vendor->name }}">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 dark:text-slate-500 mb-1">
                <a href="{{ route('vendors.index') }}" class="hover:text-accent-500 transition-colors">Transporters &amp; Vendors</a>
                <span>/</span>
                <span class="text-slate-600 dark:text-slate-300">Vendor Statement</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-3">
                <span class="font-urdu" dir="auto">{{ $vendor->name }}</span>
                <span class="text-xs font-mono font-bold px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                    {{ $vendor->code }}
                </span>
            </h1>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick="window.openPrint('{{ route('print.party-ledger.a4', $vendor->code) }}', 'Vendor Statement — {{ addslashes($vendor->name) }}')"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold cursor-pointer shadow-xs transition-colors"
                title="Print Vendor Statement"
            >
                <i class="ri-printer-line text-sm"></i>
                <span>Print Statement</span>
            </button>
            <a
                href="{{ route('vendors.payments.index', ['vendor_id' => $vendor->id]) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-semibold transition-colors shadow-xs"
            >
                <i class="ri-refund-2-line text-sm text-accent-500"></i>
                <span>Make Payout</span>
            </a>
            <a
                href="{{ route('vendors.index') }}"
                class="inline-flex items-center gap-1 px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-medium transition-colors"
            >
                <i class="ri-arrow-left-line"></i>
                <span>Back</span>
            </a>
        </div>
    </x-slot:header>

    <div class="space-y-6">
        <!-- Vendor Profile & Account Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <!-- Details Card -->
            <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 md:col-span-2 space-y-3 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Transporter Profile</span>
                    @if ($vendor->is_active)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-500">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Inactive
                        </span>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs pt-1">
                    <div>
                        <span class="text-slate-400 block">Origin City:</span>
                        <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $vendor->city ?: 'Not specified' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Phone:</span>
                        <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">{{ $vendor->phone ?: 'Not provided' }}</span>
                    </div>
                    @if($vendor->ntn)
                        <div>
                            <span class="text-slate-400 block">NTN / Tax ID:</span>
                            <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">{{ $vendor->ntn }}</span>
                        </div>
                    @endif
                    @if($vendor->account)
                        <div>
                            <span class="text-slate-400 block">Linked COA Account:</span>
                            <a href="{{ route('reports.ledger', ['account_id' => $vendor->account_id]) }}" class="font-mono font-semibold text-accent-500 hover:underline">
                                {{ $vendor->account->code }} — {{ $vendor->account->name }}
                            </a>
                        </div>
                    @endif
                    @if($vendor->address)
                        <div class="col-span-2">
                            <span class="text-slate-400 block">Office Address:</span>
                            <span class="text-slate-700 dark:text-slate-300">{{ $vendor->address }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Inward Manifests / Arrivals Count -->
            <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex flex-col justify-between shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Truck Inwards</span>
                    <div class="w-8 h-8 rounded-xl bg-accent-500/10 text-accent-500 flex items-center justify-center font-bold">
                        <i class="ri-truck-line text-lg"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <p class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 font-mono">
                        {{ $vendor->truckArrivals()->count() }}
                    </p>
                    <p class="text-[11px] text-slate-400 mt-1">Arrival manifests recorded</p>
                </div>
            </div>

            <!-- Outstanding Balance (Cr / Dr) -->
            <div class="p-5 rounded-2xl border {{ (float)$vendor->balance > 0 ? 'border-rose-500/30 dark:border-rose-500/20 bg-rose-500/5 dark:bg-rose-500/10' : ((float)$vendor->balance < 0 ? 'border-emerald-500/30 dark:border-emerald-500/20 bg-emerald-500/5 dark:bg-emerald-500/10' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900') }} flex flex-col justify-between shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider {{ (float)$vendor->balance > 0 ? 'text-rose-600 dark:text-rose-400' : ((float)$vendor->balance < 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500') }}">
                        {{ (float)$vendor->balance > 0 ? 'Payable Balance (Cr)' : ((float)$vendor->balance < 0 ? 'Advance Balance (Dr)' : 'Settled Balance') }}
                    </span>
                    <i class="ri-funds-line {{ (float)$vendor->balance > 0 ? 'text-rose-500' : ((float)$vendor->balance < 0 ? 'text-emerald-500' : 'text-slate-400') }} text-lg"></i>
                </div>
                <div class="mt-3">
                    <p class="text-2xl sm:text-3xl font-bold font-mono tracking-tight {{ (float)$vendor->balance > 0 ? 'text-rose-600 dark:text-rose-400' : ((float)$vendor->balance < 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-900 dark:text-slate-100') }}">
                        Rs. {{ number_format(abs((float)$vendor->balance), 2) }}
                        @if((float)$vendor->balance > 0)
                            <span class="text-sm font-sans font-bold">Cr</span>
                        @elseif((float)$vendor->balance < 0)
                            <span class="text-sm font-sans font-bold">Dr</span>
                        @endif
                    </p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        {{ (float)$vendor->balance > 0 ? 'Credit liability payable to transporter' : ((float)$vendor->balance < 0 ? 'Debit advance paid to transporter' : 'No pending liability') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Inward Manifests / Arrivals History -->
        @php
            $arrivals = $vendor->truckArrivals()->with('truck')->latest('arrival_date')->take(20)->get();
        @endphp
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                        Inward Manifests &amp; Truck Arrivals
                    </h2>
                    <p class="text-xs text-slate-400">Recent consignments transported by this vendor</p>
                </div>
                <span class="text-xs font-semibold text-slate-500 font-mono">
                    {{ $arrivals->count() }} manifests
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-4">Manifest #</th>
                            <th class="py-3 px-4">Truck #</th>
                            <th class="py-3 px-4">Origin Station</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 font-medium text-slate-700 dark:text-slate-300">
                        @forelse($arrivals as $arrival)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-400">
                                    {{ $arrival->arrival_date ? \Illuminate\Support\Carbon::parse($arrival->arrival_date)->format('d/m/Y') : '—' }}
                                </td>
                                <td class="py-3 px-4 font-mono font-bold text-slate-900 dark:text-slate-100">
                                    <a href="{{ route('truck-arrivals.show', $arrival->code) }}" class="hover:text-accent-500 hover:underline">
                                        {{ $arrival->challan_no ?: $arrival->code }}
                                    </a>
                                </td>
                                <td class="py-3 px-4 font-mono font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $arrival->truck->truck_no ?? '—' }}
                                </td>
                                <td class="py-3 px-4">
                                    {{ $arrival->origin_station ?: '—' }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $arrival->status === 'unloaded' ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-amber-500/10 text-amber-600 dark:text-amber-400' }}">
                                        {{ ucfirst($arrival->status ?? 'in_transit') }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <button
                                        type="button"
                                        onclick="window.openPrint('{{ route('print.truck-arrival.a4', $arrival->code) }}', 'Truck Manifest — {{ $arrival->challan_no ?: $arrival->code }}')"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 text-[11px] font-medium text-slate-700 dark:text-slate-300 transition-colors cursor-pointer"
                                        title="Print Manifest"
                                    >
                                        <i class="ri-printer-line"></i>
                                        <span>Print</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400">
                                    No inward truck manifests recorded for this vendor.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payment Receipts & Direct Settlements Table -->
        @php
            $payments = $vendor->payments()->with(['creator', 'paymentAccount'])->latest('payment_date')->latest('id')->take(30)->get();
        @endphp
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                        Payment Receipts &amp; Payout Settlements
                    </h2>
                    <p class="text-xs text-slate-400">Direct freight payouts and disbursements to this vendor</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-slate-500 font-mono">
                        {{ $payments->count() }} payouts
                    </span>
                    <a
                        href="{{ route('vendors.payments.index', ['vendor_id' => $vendor->id]) }}"
                        class="text-xs text-accent-500 hover:underline font-semibold"
                    >
                        View All
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="py-3 px-4">Receipt #</th>
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-4">Method / Account</th>
                            <th class="py-3 px-4">Reference</th>
                            <th class="py-3 px-4">Notes</th>
                            <th class="py-3 px-4 text-right">Amount Disbursed</th>
                            <th class="py-3 px-4 text-center">Receipt</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 font-medium text-slate-700 dark:text-slate-300">
                        @forelse($payments as $payment)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-slate-900 dark:text-slate-100">
                                    {{ $payment->code }}
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-400">
                                    {{ $payment->payment_date ? \Illuminate\Support\Carbon::parse($payment->payment_date)->format('d/m/Y') : '—' }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="capitalize font-semibold text-slate-800 dark:text-slate-200">
                                        {{ str_replace('_', ' ', $payment->payment_method) }}
                                    </span>
                                    @if($payment->paymentAccount)
                                        <span class="block text-[10px] text-slate-400 font-mono">
                                            {{ $payment->paymentAccount->name }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-400">
                                    {{ $payment->reference_no ?: '—' }}
                                </td>
                                <td class="py-3 px-4 text-slate-500 dark:text-slate-400 font-urdu" dir="auto">
                                    {{ $payment->notes ?: '—' }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-rose-600 dark:text-rose-400">
                                    Rs. {{ number_format((float) $payment->amount, 2) }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <button
                                        type="button"
                                        onclick="window.openPrintModal('{{ route('vendors.payments.print', $payment->id) }}', 'Payment Slip — {{ $payment->code }}')"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 text-[11px] font-medium text-slate-700 dark:text-slate-300 transition-colors cursor-pointer"
                                        title="Print Payment Slip"
                                    >
                                        <i class="ri-printer-line"></i>
                                        <span>Print Slip</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400">
                                    No payouts recorded for this vendor yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.dashboard>
