{{-- resources/views/payments/show.blade.php --}}
<x-layouts.dashboard title="Payment Receipt — {{ $payment->code }}">
    @php
        $coveredBilties = $payment->bilties->isNotEmpty()
            ? $payment->bilties
            : ($payment->bilty ? collect([$payment->bilty]) : collect());
        
        $totalCoveredFreight = (float) $coveredBilties->sum('net_amount');
        $totalRemainingBalance = (float) $coveredBilties->sum('balance_amount');
    @endphp

    <div class="space-y-6">
        <!-- Top Action & Navigation Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-3">
                <a
                    href="{{ route('payments.index') }}"
                    class="p-2 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-500 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                    title="Back to Payments"
                >
                    <i class="ri-arrow-left-line text-lg"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-950 dark:text-white">
                            Receipt {{ $payment->code }}
                        </h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/80">
                            Recorded
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Received on {{ $payment->payment_date ? $payment->payment_date->format('d M, Y') : '—' }} • Processed by {{ $payment->receivedByUser?->name ?? 'System' }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    onclick="if(window.openPrint){ window.openPrint('{{ route('payments.print', $payment->code) }}', 'Payment Receipt'); } else { window.open('{{ route('payments.print', $payment->code) }}', '_blank'); }"
                    class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700/60 transition"
                >
                    <i class="ri-printer-line text-slate-500"></i>
                    Print Receipt
                </button>
                <a
                    href="{{ route('payments.create') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-slate-900 dark:bg-slate-100 dark:text-slate-900 rounded-lg hover:bg-slate-800 dark:hover:bg-slate-200 transition"
                >
                    <i class="ri-add-line"></i>
                    Receive Payment
                </a>
            </div>
        </div>

        <!-- Master Receipt Overview Card -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <!-- Total Amount Card -->
            <div class="p-5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex flex-col justify-between">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Amount Received</span>
                <div class="mt-2">
                    <span class="text-2xl sm:text-3xl font-extrabold tracking-tight font-mono text-emerald-600 dark:text-emerald-400">
                        Rs {{ number_format((float) $payment->amount, 2) }}
                    </span>
                </div>
                <div class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-xs">
                    <span class="text-slate-500">Method</span>
                    <span class="font-semibold text-slate-800 dark:text-slate-200 capitalize flex items-center gap-1.5">
                        @if($payment->payment_method === 'cash')
                            <i class="ri-money-dollar-circle-line text-emerald-600"></i> Cash
                        @elseif($payment->payment_method === 'bank_transfer')
                            <i class="ri-bank-line text-blue-600"></i> Bank Transfer
                        @elseif($payment->payment_method === 'cheque')
                            <i class="ri-bank-card-line text-amber-600"></i> Cheque
                        @else
                            {{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}
                        @endif
                    </span>
                </div>
            </div>

            <!-- Party / Payee Info -->
            <div class="p-5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex flex-col justify-between">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Payer / Account</span>
                <div class="mt-2">
                    @if($payment->party)
                        <a href="{{ route('parties.show', $payment->party->code) }}" class="text-base font-bold text-slate-900 dark:text-white hover:underline flex items-center gap-1">
                            <i class="ri-building-line text-slate-400 text-sm"></i>
                            {{ $payment->party->name }}
                        </a>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-mono">{{ $payment->party->code }}</span>
                    @elseif($payment->bilty)
                        <div class="text-base font-bold text-slate-900 dark:text-white">
                            {{ $payment->bilty->receiver_name }}
                        </div>
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ $payment->bilty->receiver_phone ?? 'Direct Consignee' }}</span>
                    @elseif($coveredBilties->isNotEmpty())
                        <div class="text-base font-bold text-slate-900 dark:text-white">
                            {{ $coveredBilties->first()->receiver_name ?? 'Multiple Consignees' }}
                        </div>
                        <span class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $coveredBilties->count() }} Bilties Covered
                        </span>
                    @else
                        <span class="text-sm font-semibold text-slate-600 dark:text-slate-300">Direct Customer</span>
                    @endif
                </div>
                <div class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-xs">
                    <span class="text-slate-500">Ref / Cheque #</span>
                    <span class="font-mono font-medium text-slate-800 dark:text-slate-200">
                        {{ $payment->transaction_ref ?: '—' }}
                    </span>
                </div>
            </div>

            <!-- Staff & Collector -->
            <div class="p-5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex flex-col justify-between">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Collected By</span>
                <div class="mt-2">
                    <div class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                        <i class="ri-user-follow-line text-slate-400"></i>
                        {{ $payment->deliveryStaff?->name ?? 'Office Counter / Direct' }}
                    </div>
                    @if($payment->deliveryStaff?->phone)
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ $payment->deliveryStaff->phone }}</span>
                    @endif
                </div>
                <div class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-xs">
                    <span class="text-slate-500">Cashier Accepted</span>
                    <span class="font-medium text-slate-800 dark:text-slate-200">
                        {{ $payment->receivedByUser?->name ?? 'Admin' }}
                    </span>
                </div>
            </div>

            <!-- Notes & Coverage Summary -->
            <div class="p-5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex flex-col justify-between">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Scope & Remarks</span>
                <div class="mt-2">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold {{ $coveredBilties->count() > 1 ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200 dark:border-blue-800' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                        <i class="ri-file-list-3-line"></i>
                        {{ $coveredBilties->count() > 1 ? "Bulk Settlement ({$coveredBilties->count()} Bilties)" : 'Single Consignment' }}
                    </span>
                </div>
                <div class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800/80 text-xs text-slate-500 truncate" title="{{ $payment->notes }}">
                    {{ $payment->notes ? Str::limit($payment->notes, 40) : 'No remarks attached.' }}
                </div>
            </div>
        </div>

        <!-- Bilties / Consignments Covered Table -->
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-950 dark:text-white">
                        Covered Bilties & Allocations
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Detailed breakdown of freight amounts and payments applied to each bilty in this settlement.
                    </p>
                </div>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                    {{ $coveredBilties->count() }} {{ Str::plural('Consignment', $coveredBilties->count()) }}
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50/75 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 font-bold uppercase tracking-wider text-[11px]">
                            <th class="py-3 px-4 w-12 text-center">#</th>
                            <th class="py-3 px-4">Bilty # / Code</th>
                            <th class="py-3 px-4">Voucher / Arrival</th>
                            <th class="py-3 px-4">Receiver / Consignee</th>
                            <th class="py-3 px-4">Item & Pkgs</th>
                            <th class="py-3 px-4 text-right">Net Freight</th>
                            <th class="py-3 px-4 text-right text-emerald-600 dark:text-emerald-400 font-bold">Allocated Payment</th>
                            <th class="py-3 px-4 text-right">Remaining Balance</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800/80 text-slate-800 dark:text-slate-200">
                        @forelse($coveredBilties as $index => $bilty)
                            @php
                                $allocated = isset($bilty->pivot) 
                                    ? (float) $bilty->pivot->allocated_amount 
                                    : (float) $payment->amount;
                            @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition">
                                <td class="py-3 px-4 text-center font-mono text-slate-400">{{ $index + 1 }}</td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900 dark:text-white font-mono text-sm">
                                        #{{ $bilty->manual_bilty_no }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 font-mono">
                                        {{ $bilty->code }}
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    @if($bilty->truckArrival)
                                        <a href="{{ route('truck-arrivals.show', $bilty->truckArrival->code) }}" class="font-semibold text-slate-900 dark:text-slate-100 hover:underline">
                                            {{ $bilty->truckArrival->challan_no ?: $bilty->truckArrival->code }}
                                        </a>
                                        <div class="text-[11px] text-slate-500">
                                            {{ $bilty->truckArrival->arrival_date ? \Carbon\Carbon::parse($bilty->truckArrival->arrival_date)->format('d-M-Y') : '—' }}
                                        </div>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">
                                        {{ $bilty->receiver_name }}
                                    </div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ $bilty->receiver_phone ?? '—' }}
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-900 dark:text-slate-100">
                                        {{ $bilty->item_name }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 font-mono">
                                        {{ $bilty->received_packages }} / {{ $bilty->booked_packages }} pkgs
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-medium">
                                    Rs {{ number_format((float) $bilty->net_amount, 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-50/30 dark:bg-emerald-950/20">
                                    Rs {{ number_format($allocated, 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-semibold {{ (float)$bilty->balance_amount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-400' }}">
                                    Rs {{ number_format((float) $bilty->balance_amount, 2) }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if((float)$bilty->balance_amount <= 0)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                            Paid
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                            Partial (Rs {{ number_format((float) $bilty->balance_amount, 0) }})
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($bilty->truckArrival)
                                        <a
                                            href="{{ route('truck-arrivals.show', $bilty->truckArrival->code) }}#bilty-{{ $bilty->id }}"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-semibold rounded border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                                            title="View in Voucher"
                                        >
                                            <i class="ri-external-link-line"></i>
                                            Voucher
                                        </a>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-8 text-center text-slate-500">
                                    No bilties recorded directly against this payment.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($coveredBilties->isNotEmpty())
                        <tfoot>
                            <tr class="bg-slate-50 dark:bg-slate-800/70 border-t-2 border-slate-200 dark:border-slate-800 font-bold text-slate-900 dark:text-white">
                                <td colspan="5" class="py-3 px-4 text-right uppercase tracking-wider text-[11px] text-slate-500 dark:text-slate-400">
                                    Summary Totals:
                                </td>
                                <td class="py-3 px-4 text-right font-mono">
                                    Rs {{ number_format($totalCoveredFreight, 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-emerald-600 dark:text-emerald-400 bg-emerald-50/50 dark:bg-emerald-950/30">
                                    Rs {{ number_format((float) $payment->amount, 2) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-amber-600 dark:text-amber-400">
                                    Rs {{ number_format($totalRemainingBalance, 2) }}
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</x-layouts.dashboard>
