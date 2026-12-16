<x-layouts.dashboard title="Ledger — {{ $party->name }}">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                <a href="{{ route('parties.index') }}" class="hover:underline">Parties</a>
                <span>/</span>
                <span>Account Ledger</span>
            </div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-3">
                <span class="font-urdu" dir="auto">{{ $party->name }}</span>
            </h1>
        </div>
        <div class="flex items-center gap-2">
            @if (auth()->user()?->isAdmin())
                <button
                    type="button"
                    onclick="window.openPrint('{{ route('print.party-ledger.a4', array_filter(['code' => $party->code, 'start_date' => request('start_date', request('from_date')), 'end_date' => request('end_date', request('to_date'))])) }}', 'Party Ledger — {{ addslashes($party->name) }}')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold cursor-pointer shadow-xs transition-colors"
                    title="Party Ledger"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print Statement</span>
                </button>
            @endif
            <a
                href="{{ route('parties.edit', $party) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold transition-colors shadow-xs"
            >
                <i class="ri-edit-line text-sm"></i>
                <span>Edit Account</span>
            </a>
        </div>
    </x-slot:header>

    <!-- Party Summary Card -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <!-- Contact & Account Card -->
        <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 md:col-span-2 space-y-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Account Details</span>
                <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full {{ $party->is_active ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'border-slate-300 dark:border-slate-700 bg-slate-100 text-slate-500' }}">
                    {{ $party->is_active ? 'Active Party' : 'Inactive' }}
                    <span class="sr-only">Monthly Credit Account</span>
                </span>
            </div>

            <div class="grid grid-cols-2 gap-3 text-xs pt-1">
                <div class="col-span-2 sm:col-span-1">
                    <span class="text-slate-400 block">Phone:</span>
                    <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $party->phone ?? 'Not provided' }}</span>
                </div>
                @if($party->account)
                    <div class="col-span-2 sm:col-span-1">
                        <span class="text-slate-400 block">Linked COA Account:</span>
                        <a href="{{ route('reports.ledger', ['account_id' => $party->account_id]) }}" class="font-mono font-semibold text-accent-500 hover:underline">
                            {{ $party->account->code }} — {{ $party->account->name }}
                        </a>
                    </div>
                @endif
                <div class="col-span-2">
                    <span class="text-slate-400 block">Address:</span>
                    <span class="text-slate-700 dark:text-slate-300 font-urdu" dir="auto">{{ $party->address ?? 'Not provided' }}</span>
                </div>
            </div>
        </div>

        <!-- Invoiced & Paid Cards -->
        <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Bilty Freight</span>
                <i class="ri-file-text-line text-slate-400 text-lg"></i>
            </div>
            <div class="mt-3">
                <p class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Rs {{ number_format($totalDebit, 2) }}
                </p>
                <p class="text-[11px] text-slate-400 mt-1">Total credit consignments invoiced</p>
            </div>
        </div>

        <!-- Net Outstanding Balance Card -->
        <div class="p-5 rounded-2xl border {{ (float)$party->balance > 0 ? 'border-emerald-500/30 dark:border-emerald-500/20 bg-emerald-500/5 dark:bg-emerald-500/10' : ((float)$party->balance < 0 ? 'border-rose-500/30 dark:border-rose-500/20 bg-rose-500/5 dark:bg-rose-500/10' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900') }} flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider {{ (float)$party->balance > 0 ? 'text-emerald-600 dark:text-emerald-400' : ((float)$party->balance < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-500') }}">
                    {{ (float)$party->balance > 0 ? 'Current Balance Due (Dr)' : ((float)$party->balance < 0 ? 'Advance Received (Cr)' : 'Account Settled') }}
                </span>
                <i class="ri-funds-line {{ (float)$party->balance > 0 ? 'text-emerald-500' : ((float)$party->balance < 0 ? 'text-rose-500' : 'text-slate-400') }} text-lg"></i>
            </div>
            <div class="mt-3">
                <p class="text-3xl font-bold tracking-tight {{ (float)$party->balance > 0 ? 'text-emerald-600 dark:text-emerald-400' : ((float)$party->balance < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-slate-100') }}">
                    Rs {{ number_format(abs((float)$party->balance), 2) }}
                    @if((float)$party->balance > 0)
                        <span class="text-base font-semibold">Dr</span>
                    @elseif((float)$party->balance < 0)
                        <span class="text-base font-semibold">Cr</span>
                    @endif
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Debit is receivable from party</p>
            </div>
        </div>
    </div>

    <!-- Date Range Filter Toolbar -->
    <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
        <form method="GET" action="{{ route('parties.show', $party) }}" class="flex flex-col sm:flex-row items-center gap-3">
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <span class="text-xs font-semibold text-slate-600 dark:text-slate-400 whitespace-nowrap">Date From:</span>
                <input
                    type="date"
                    name="start_date"
                    value="{{ request('start_date') }}"
                    class="px-3 py-1.5 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                />
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <span class="text-xs font-semibold text-slate-600 dark:text-slate-400 whitespace-nowrap">Date To:</span>
                <input
                    type="date"
                    name="end_date"
                    value="{{ request('end_date') }}"
                    class="px-3 py-1.5 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                />
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="px-3 py-1.5 rounded-xl bg-slate-900 dark:bg-slate-800 text-white hover:bg-slate-800 text-xs font-medium cursor-pointer"
                >
                    Apply Filter
                </button>

                @if (request()->hasAny(['start_date', 'end_date']))
                    <a
                        href="{{ route('parties.show', $party) }}"
                        class="px-2.5 py-1.5 text-xs font-medium text-slate-500 hover:text-slate-800 dark:hover:text-slate-200"
                    >
                        Clear
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Consignments / Bilties History Table -->
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                    Consignment Bilty Ledger Records
                </h2>
                <p class="text-xs text-slate-400">All bilties addressed to this party</p>
            </div>
            <span class="text-xs font-semibold text-slate-500">
                {{ $bilties->total() }} records
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase tracking-wider font-semibold">
                    <tr>
                        <th class="py-3 px-4">Date</th>
                        <th class="py-3 px-4">Bilty #</th>
                        <th class="py-3 px-4">Challan / Truck</th>
                        <th class="py-3 px-4">Item & Pkgs</th>
                        <th class="py-3 px-4 text-center">Payment Type</th>
                        <th class="py-3 px-4 text-right">Freight</th>
                        <th class="py-3 px-4 text-right">Paid</th>
                        <th class="py-3 px-4 text-right">Balance</th>
                        <th class="py-3 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                    @forelse ($bilties as $bilty)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-400">
                                {{ $bilty->created_at->format('d/m/Y') }}
                            </td>
                            <td class="py-3 px-4 font-bold font-mono text-slate-900 dark:text-slate-100">
                                <div class="flex items-center gap-1.5">
                                    @if ($bilty->truckArrival)
                                        <a
                                            href="{{ route('truck-arrivals.show', ['code' => $bilty->truckArrival->code, 'bilty_code' => $bilty->code]) }}"
                                            class="hover:text-accent-500 hover:underline transition-colors"
                                            title="View Manifest & Bilty"
                                        >
                                            #{{ $bilty->manual_bilty_no }}
                                        </a>
                                    @else
                                        <span>#{{ $bilty->manual_bilty_no }}</span>
                                    @endif
                                    <button
                                        type="button"
                                        onclick="window.openPrintModal('{{ route('print.bilty.a4', $bilty->code) }}', 'Bilty #{{ $bilty->manual_bilty_no }}')"
                                        class="text-slate-400 hover:text-accent-500 transition-colors p-0.5 rounded cursor-pointer"
                                        title="Print Bilty #{{ $bilty->manual_bilty_no }}"
                                    >
                                        <i class="ri-printer-line text-xs"></i>
                                    </button>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-slate-600 dark:text-slate-400">
                                @if ($bilty->truckArrival)
                                    <a
                                        href="{{ route('truck-arrivals.show', $bilty->truckArrival) }}"
                                        class="font-medium text-slate-800 dark:text-slate-200 hover:text-accent-500 hover:underline transition-colors block"
                                        title="View Inward Manifest"
                                    >
                                        {{ $bilty->truckArrival->challan_no }}
                                    </a>
                                    <span class="block text-[10px] text-slate-400">Origin: {{ $bilty->truckArrival->origin_station }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-700 dark:text-slate-300">
                                <div class="font-urdu" dir="auto">{{ $bilty->item_name }}</div>
                                <div class="text-[10px] text-slate-400">
                                    {{ $bilty->received_packages }} pkgs
                                    @if ($bilty->shortage_packages > 0)
                                        <span class="text-rose-500 font-semibold">({{ $bilty->shortage_packages }} short)</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if ($bilty->payment_type === 'monthly_credit')
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded bg-indigo-500/10 text-indigo-600 border border-indigo-500/30">Credit</span>
                                @elseif ($bilty->payment_type === 'paid')
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded bg-emerald-500/10 text-emerald-600 border border-emerald-500/30">Paid LHR</span>
                                @else
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded bg-amber-500/10 text-amber-600 border border-amber-500/30">COD</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-medium">
                                Rs {{ number_format((float)$bilty->net_amount, 2) }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-emerald-600 dark:text-emerald-400">
                                Rs {{ number_format((float)$bilty->paid_amount, 2) }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold {{ $bilty->balance_amount > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                Rs {{ number_format((float)$bilty->balance_amount, 2) }}
                                @if($bilty->balance_amount > 0)
                                    <span class="text-[10px] font-normal">Dr</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $bilty->payment_status === 'paid' ? 'bg-emerald-500/10 text-emerald-600' : ($bilty->payment_status === 'partial' ? 'bg-amber-500/10 text-amber-600' : 'bg-rose-500/10 text-rose-600') }}">
                                    {{ ucfirst($bilty->payment_status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-400 dark:text-slate-500">
                                <i class="ri-inbox-archive-line text-3xl block mb-1 text-slate-300 dark:text-slate-600"></i>
                                <p class="text-xs font-medium">No consignment bilties recorded for this party.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($bilties->hasPages())
            <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                {{ $bilties->links() }}
            </div>
        @endif
    </div>

    <!-- Direct Payments / Settlements Table -->
    @if ($payments->isNotEmpty())
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800">
                <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                    Payment Receipts & Direct Settlements
                </h2>
                <p class="text-xs text-slate-400">Payments credited against party account</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="py-3 px-4">Payment Code</th>
                            <th class="py-3 px-4">Date</th>
                            <th class="py-3 px-4">Method</th>
                            <th class="py-3 px-4">Transaction Ref</th>
                            <th class="py-3 px-4">Notes</th>
                            <th class="py-3 px-4 text-right">Amount Credited</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        @foreach ($payments as $payment)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                <td class="py-3 px-4 font-mono font-medium text-slate-500">
                                    <div class="flex items-center gap-1.5">
                                        <span>#{{ $payment->code ?? $loop->iteration }}</span>
                                        @if(!empty($payment->code))
                                            <button
                                                type="button"
                                                onclick="window.openPrintModal('{{ route('payments.print', $payment->code) }}', 'Payment Receipt #{{ $payment->code }}')"
                                                class="text-slate-400 hover:text-accent-500 transition-colors p-0.5 rounded cursor-pointer"
                                                title="Print Receipt #{{ $payment->code }}"
                                            >
                                                <i class="ri-printer-line text-xs"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-400">
                                    {{ $payment->payment_date->format('d/m/Y') }}
                                </td>
                                <td class="py-3 px-4 capitalize font-medium text-slate-800 dark:text-slate-200">
                                    {{ str_replace('_', ' ', $payment->payment_method) }}
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-400">
                                    {{ $payment->transaction_ref ?? '—' }}
                                </td>
                                <td class="py-3 px-4 text-slate-500 dark:text-slate-400 font-urdu" dir="auto">
                                    {{ $payment->notes ?? '—' }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                    Rs {{ number_format((float)$payment->amount, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-layouts.dashboard>
