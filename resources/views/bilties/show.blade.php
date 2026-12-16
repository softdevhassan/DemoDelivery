@php
    $otherSiblings = $bilty->otherSiblings();

    $rawPhone = $bilty->receiver_phone ?: ($bilty->party?->phone ?? '');
    $cleanPhone = preg_replace('/\D+/', '', (string) $rawPhone);
    if (str_starts_with($cleanPhone, '03')) {
        $cleanPhone = '92' . substr($cleanPhone, 1);
    } elseif (str_starts_with($cleanPhone, '3') && strlen($cleanPhone) === 10) {
        $cleanPhone = '92' . $cleanPhone;
    }

    $freightText = $bilty->is_pp
        ? 'PP (Paid at Lahore)'
        : 'Rs. ' . number_format((float) $bilty->freight_amount);

    $waLines = [
        '*Demo Delivery Logistics*',
        'محترم گاہک، آپ کا مال پہنچ چکا ہے۔',
        '',
        '*بلٹی نمبر:* #' . $bilty->manual_bilty_no,
        '*وصول کنندہ:* ' . $bilty->receiver_name,
        '*بھیجنے والا:* ' . ($bilty->sender_name ?: '—'),
        '*تعداد:* ' . $bilty->received_packages . ' نَگ' . ($bilty->item_name ? ' (' . $bilty->item_name . ')' : ''),
        '*کرایہ:* ' . $freightText,
        '*مزدوری:* Rs. ' . number_format((float) $bilty->labour_amount),
        '*سروس چارجز:* Rs. ' . number_format((float) $bilty->other_charges),
        '*کل واجب الادا:* Rs. ' . number_format((float) $bilty->balance_amount),
        '',
        '*اڈا:* پرانا لاری اڈا، ڈسکہ',
    ];
    $waText = implode("\n", $waLines);
    $waUrl = 'https://wa.me/' . ($cleanPhone ?: '') . '?text=' . rawurlencode($waText);
@endphp
<x-layouts.dashboard :title="'Bilty #' . $bilty->manual_bilty_no . ' — ' . $bilty->code">
    <x-slot:header>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <a href="{{ route('bilties.index') }}" class="hover:text-accent-500 transition-colors">Bilties</a>
                    <i class="ri-arrow-right-s-line"></i>
                    <span class="font-mono text-slate-900 dark:text-slate-100 font-semibold">#{{ $bilty->manual_bilty_no }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                        Bilty #{{ $bilty->manual_bilty_no }}
                    </h1>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-medium bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                        {{ $bilty->code }}
                    </span>
                    @if ($otherSiblings->isNotEmpty())
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20" title="Packages arrived across multiple trucks">
                            <i class="ri-git-branch-line"></i> Multi-Truck Split ({{ $otherSiblings->count() }} Sibling)
                        </span>
                    @endif
                </div>
            </div>

            <!-- Actions Bar -->
            <div class="flex items-center gap-2 flex-wrap">
                @if (auth()->user()?->isAdmin())
                    <a
                        href="{{ route('bilties.edit', $bilty->code) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-accent-500/30 bg-accent-500/10 hover:bg-accent-500/20 text-accent-600 dark:text-accent-400 font-semibold text-xs transition-colors"
                    >
                        <i class="ri-edit-line text-sm"></i>
                        <span>Edit Bilty</span>
                    </a>
                @endif

                <a
                    href="{{ $waUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs transition-colors shadow-xs"
                    title="Send Bilty Arrival & Bill to Customer via WhatsApp"
                >
                    <i class="ri-whatsapp-line text-base"></i>
                    <span>WhatsApp Bill</span>
                </a>

                @if ($bilty->isPrinted())
                    <button
                        type="button"
                        onclick="window.openPrintModal('{{ route('print.bilty.a4', $bilty->code) }}', 'Bilty #{{ $bilty->manual_bilty_no ?: $bilty->code }}')"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-amber-500/30 bg-amber-500/10 hover:bg-amber-500/20 text-amber-600 dark:text-amber-400 font-semibold text-xs transition-colors cursor-pointer"
                        title="Re-print Bilty Document (A4)"
                    >
                        <i class="ri-history-line text-sm"></i>
                        <span>Re-print (A4)</span>
                    </button>
                    <span
                        class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-mono font-medium bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20"
                        title="{{ $bilty->printed_at ? 'Last printed: ' . $bilty->printed_at->format('d-M-Y h:i A') : 'Printed' }}"
                    >
                        <i class="ri-printer-line text-xs"></i>
                        <span>Printed ({{ $bilty->print_count }}x)</span>
                        @if ($bilty->printed_at)
                            <span class="text-[10px] text-amber-500/80">• {{ $bilty->printed_at->format('d/m H:i') }}</span>
                        @endif
                    </span>
                @else
                    <button
                        type="button"
                        onclick="window.openPrintModal('{{ route('print.bilty.a4', $bilty->code) }}', 'Bilty #{{ $bilty->manual_bilty_no ?: $bilty->code }}')"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 font-semibold text-xs transition-colors cursor-pointer"
                        title="Print Full Bilty Document (A4)"
                    >
                        <i class="ri-printer-line text-sm"></i>
                        <span>Print Bilty (A4)</span>
                    </button>
                @endif

                <button
                    type="button"
                    onclick="window.openPrintModal('{{ route('print.bilty.thermal', $bilty->code) }}', 'Receipt #{{ $bilty->manual_bilty_no ?: $bilty->code }}')"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 font-semibold text-xs transition-colors cursor-pointer shadow-xs"
                    title="Print Receipt"
                >
                    <i class="ri-receipt-line text-sm text-slate-500"></i>
                    <span>Print Receipt</span>
                </button>


                @if ($bilty->delivery_status !== 'delivered')
                    <button
                        type="button"
                        onclick="openAssignModal()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-accent-500/10 text-accent-600 dark:text-accent-400 border border-accent-500/20 font-semibold text-xs hover:bg-accent-500/20 transition-colors cursor-pointer"
                    >
                        <i class="ri-user-shared-line text-sm"></i>
                        <span>Assign Delivery Boy</span>
                    </button>

                    <form method="POST" action="{{ route('bilties.deliver', $bilty) }}" onsubmit="return confirm('Mark this bilty as Delivered to receiver?')" class="inline-block">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-500 text-white font-semibold text-xs hover:bg-emerald-600 transition-colors cursor-pointer"
                        >
                            <i class="ri-checkbox-circle-line text-sm"></i>
                            <span>Mark as Delivered</span>
                        </button>
                    </form>
                @endif

                @if ($bilty->balance_amount > 0)
                    <button
                        type="button"
                        onclick="openPaymentModal()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-600 text-white font-semibold text-xs hover:bg-emerald-700 transition-colors shadow-xs cursor-pointer"
                    >
                        <i class="ri-money-dollar-circle-line text-sm"></i>
                        <span>Receive Payment</span>
                    </button>
                @endif
            </div>
        </div>
    </x-slot:header>

    <div class="space-y-6">
        <!-- 4 Stat Cards Row -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Payment Balance Card -->
            <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Payment Status</span>
                    @if ($bilty->isFullyPaid())
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                            <i class="ri-checkbox-circle-fill"></i> PAID
                        </span>
                    @elseif ($bilty->paid_amount > 0)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                            PARTIAL
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">
                            UNPAID
                        </span>
                    @endif
                </div>
                <div class="text-xl font-bold font-mono {{ $bilty->balance_amount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                    Rs. {{ number_format((float) $bilty->balance_amount, 2) }}
                </div>
                <div class="mt-2 text-xs flex justify-between text-slate-500 pt-2 border-t border-slate-100 dark:border-slate-800 font-mono">
                    <span>Total: Rs. {{ number_format((float) $bilty->net_amount, 2) }}</span>
                    <span class="text-emerald-600 font-semibold">Paid: Rs. {{ number_format((float) $bilty->paid_amount, 2) }}</span>
                </div>
            </div>

            <!-- Delivery Status Card -->
            <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Delivery Status</span>
                    <i class="ri-truck-line text-slate-400"></i>
                </div>
                <div class="text-base font-bold text-slate-900 dark:text-slate-100 capitalize">
                    @if ($bilty->delivery_status === 'delivered')
                        <span class="text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                            <i class="ri-checkbox-circle-line"></i> Delivered
                        </span>
                    @elseif ($bilty->delivery_status === 'out_for_delivery')
                        <span class="text-accent-600 dark:text-accent-400 flex items-center gap-1.5">
                            <i class="ri-e-bike-2-line"></i> Out for Delivery
                        </span>
                    @elseif ($bilty->delivery_status === 'assigned')
                        <span class="text-blue-600 dark:text-blue-400 flex items-center gap-1.5">
                            <i class="ri-user-shared-line"></i> Assigned to Staff
                        </span>
                    @else
                        <span class="text-slate-700 dark:text-slate-300 flex items-center gap-1.5">
                            <i class="ri-archive-line"></i> In Warehouse
                        </span>
                    @endif
                </div>
                <div class="mt-2 text-xs text-slate-500 pt-2 border-t border-slate-100 dark:border-slate-800 truncate">
                    @if ($bilty->deliveryAssignments->isNotEmpty())
                        Assigned to: <strong>{{ $bilty->deliveryAssignments->last()->staff->pluck('name')->implode(', ') ?: 'Staff' }}</strong>
                    @else
                        Ready for dispatch
                    @endif
                </div>
            </div>

            <!-- Package Count Card -->
            <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Packages (Booked / Recv)</span>
                    @if ($bilty->isShortage())
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-rose-500/10 text-rose-600 border border-rose-500/20">
                            -{{ $bilty->shortage_packages }} Short
                        </span>
                    @else
                        <span class="text-[11px] font-bold text-emerald-600">ALL RECEIVED</span>
                    @endif
                </div>
                <div class="text-xl font-bold font-mono text-slate-900 dark:text-slate-100">
                    {{ $bilty->received_packages }} <span class="text-slate-400 text-sm font-normal">/ {{ $bilty->booked_packages }} Pkgs</span>
                </div>
                <div class="mt-2 text-xs text-slate-500 pt-2 border-t border-slate-100 dark:border-slate-800 truncate">
                    Cargo: <strong>{{ $bilty->item_name }}</strong>
                </div>
            </div>

            <!-- Consignee / Party Card -->
            <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1">
                    <span>Consignee / Party</span>
                    <i class="ri-user-line text-slate-400"></i>
                </div>
                <div class="text-base font-bold text-slate-900 dark:text-slate-100 truncate">
                    @if ($bilty->party)
                        <a href="{{ route('parties.show', $bilty->party) }}" class="text-accent-600 dark:text-accent-400 hover:underline">
                            {{ $bilty->party->name }}
                        </a>
                    @else
                        {{ $bilty->receiver_name }}
                    @endif
                </div>
                <div class="mt-2 text-xs text-slate-500 pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between font-mono">
                    <span class="truncate">{{ $bilty->receiver_phone ?? 'No phone' }}</span>
                    <div class="flex items-center gap-2">
                        @if ($bilty->party)
                            <button
                                type="button"
                                onclick="window.openPrint('{{ route('print.party-ledger.a4', $bilty->party->code) }}', 'Party Ledger — {{ addslashes($bilty->party->name) }}')"
                                class="inline-flex items-center gap-1 text-[11px] font-sans font-medium text-accent-600 hover:text-accent-700 dark:text-accent-400 hover:underline cursor-pointer"
                                title="Print Party Ledger Statement"
                            >
                                <i class="ri-printer-line text-xs"></i> Ledger
                            </button>
                        @endif
                        @if ($cleanPhone)
                            <a
                                href="{{ $waUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 text-[11px] font-sans font-medium text-emerald-600 hover:text-emerald-700 dark:text-emerald-400 hover:underline shrink-0"
                                title="Chat on WhatsApp"
                            >
                                <i class="ri-whatsapp-line text-sm text-emerald-500"></i> WhatsApp
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- 2-Col Details Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left: Financial & Cargo Breakdown (2 cols) -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Cargo & Charges Details Card -->
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-4 flex items-center gap-2">
                        <i class="ri-file-list-3-line text-accent-500"></i>
                        <span>Cargo Details & Charges Breakdown</span>
                    </h3>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-xl bg-slate-50 dark:bg-slate-950/60 border border-slate-100 dark:border-slate-800/80 mb-4">
                        <div>
                            <span class="block text-[11px] text-slate-400 uppercase font-semibold">Total Freight</span>
                            <span class="block text-sm font-mono font-bold text-slate-800 dark:text-slate-200 mt-0.5">
                                Rs. {{ number_format((float) $bilty->freight_amount, 2) }}
                                @if($bilty->is_pp)
                                    <span class="inline-block ml-1 px-1.5 py-0.5 rounded text-[10px] font-black bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30">PP (PAID)</span>
                                @endif
                            </span>
                        </div>
                        <div>
                            <span class="block text-[11px] text-slate-400 uppercase font-semibold">Labour Cost</span>
                            <span class="block text-sm font-mono font-bold text-slate-800 dark:text-slate-200 mt-0.5">
                                Rs. {{ number_format((float) $bilty->labour_amount, 2) }}
                            </span>
                        </div>
                        <div>
                            <span class="block text-[11px] text-slate-400 uppercase font-semibold">Service Cost</span>
                            <span class="block text-sm font-mono font-bold text-slate-800 dark:text-slate-200 mt-0.5">
                                Rs. {{ number_format((float) $bilty->other_charges, 2) }}
                            </span>
                        </div>
                        <div>
                            <span class="block text-[11px] text-slate-400 uppercase font-semibold">{{ $bilty->is_pp ? 'Local Due Net' : 'Net Total' }}</span>
                            <span class="block text-sm font-mono font-bold text-accent-600 dark:text-accent-400 mt-0.5">
                                Rs. {{ number_format((float) $bilty->net_amount, 2) }}
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <span class="text-slate-400 block mb-0.5">Cargo Item:</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $bilty->item_name }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block mb-0.5">Weight:</span>
                            <span class="font-semibold font-mono text-slate-800 dark:text-slate-200">{{ $bilty->weight ?: '—' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block mb-0.5">Sender Name:</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $bilty->sender_name ?: '—' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block mb-0.5">Payment Type:</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200 uppercase font-mono">
                                @if($bilty->is_pp)
                                    PP (Paid At Origin) • Local Due: Rs. {{ number_format((float) $bilty->balance_amount, 2) }}
                                @elseif($bilty->payment_type === 'monthly_credit' || $bilty->party_id)
                                    Credit (Party Account)
                                @elseif($bilty->payment_type === 'to_pay')
                                    To Pay (COD)
                                @elseif($bilty->payment_type === 'paid')
                                    Paid
                                @else
                                    {{ str_replace('_', ' ', $bilty->payment_type) }}
                                @endif
                                <span class="sr-only">{{ $bilty->payment_type }}</span>
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block mb-0.5">Receiver Address:</span>
                            <span class="text-slate-700 dark:text-slate-300">{{ $bilty->receiver_address ?? 'Station Delivery' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block mb-0.5">Intake Date & Time:</span>
                            <span class="font-mono text-slate-700 dark:text-slate-300">{{ $bilty->created_at->format('d-M-Y h:i A') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Truck Vouchers Table (Which truck brought the packages) -->
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
                    <div class="p-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/60 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <i class="ri-truck-line text-accent-500"></i>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                                Truck Vouchers / Intake Manifests
                            </h3>
                        </div>
                        <span class="text-xs text-slate-400 font-mono">
                            {{ 1 + $otherSiblings->count() }} Voucher(s) Linked
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-100/60 dark:bg-slate-800/40 text-[11px] font-semibold text-slate-500 uppercase">
                                    <th class="py-2.5 px-3">Truck No</th>
                                    <th class="py-2.5 px-3">Challan #</th>
                                    <th class="py-2.5 px-3">Arrival Date</th>
                                    <th class="py-2.5 px-3 text-center">Packages Recv</th>
                                    <th class="py-2.5 px-3">Driver</th>
                                    <th class="py-2.5 px-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                                <!-- Current Truck Arrival -->
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                    <td class="py-2.5 px-3 font-semibold text-slate-900 dark:text-slate-100">
                                        {{ $bilty->truckArrival->truck->truck_no ?? 'Direct Entry' }}
                                    </td>
                                    <td class="py-2.5 px-3 font-mono font-medium text-accent-600 dark:text-accent-400">
                                        <a href="{{ route('truck-arrivals.show', $bilty->truckArrival->code) }}" class="hover:underline">
                                            {{ $bilty->truckArrival->challan_no ?? $bilty->truckArrival->code }}
                                        </a>
                                    </td>
                                    <td class="py-2.5 px-3 font-mono text-slate-600 dark:text-slate-400">
                                        {{ $bilty->truckArrival->arrival_date ? $bilty->truckArrival->arrival_date->format('d-M-Y') : 'N/A' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-center font-bold font-mono text-slate-900 dark:text-slate-100">
                                        {{ $bilty->received_packages }} Pkgs
                                    </td>
                                    <td class="py-2.5 px-3 text-slate-600 dark:text-slate-400">
                                        {{ $bilty->truckArrival->driver_name ?? '—' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('truck-arrivals.show', $bilty->truckArrival->code) }}" class="text-accent-600 hover:underline font-semibold">
                                                View Challan
                                            </a>
                                            <button
                                                type="button"
                                                onclick="window.openPrintModal('{{ route('print.truck-arrival.a4', $bilty->truckArrival->code) }}', 'Truck Challan #{{ $bilty->truckArrival->challan_no ?? $bilty->truckArrival->code }}')"
                                                class="text-slate-500 hover:text-accent-600 font-semibold cursor-pointer"
                                                title="Print Truck Challan"
                                            >
                                                <i class="ri-printer-line"></i>
                                            </button>
                                            @if (auth()->user()?->isAdmin())
                                                <a href="{{ route('truck-arrivals.edit', $bilty->truckArrival->code) }}" class="text-slate-500 hover:text-accent-600 font-semibold" title="Edit Challan">
                                                    <i class="ri-edit-line"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                <!-- Sibling Bilties (Split across other trucks) -->
                                @foreach ($otherSiblings as $sibling)
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 bg-amber-500/5">
                                        <td class="py-2.5 px-3 font-semibold text-slate-900 dark:text-slate-100">
                                            {{ $sibling->truckArrival->truck->truck_no ?? 'Truck' }}
                                        </td>
                                        <td class="py-2.5 px-3 font-mono font-medium text-amber-600 dark:text-amber-400">
                                            <a href="{{ route('truck-arrivals.show', $sibling->truckArrival->code) }}" class="hover:underline">
                                                {{ $sibling->truckArrival->challan_no ?? $sibling->truckArrival->code }}
                                            </a>
                                        </td>
                                        <td class="py-2.5 px-3 font-mono text-slate-600 dark:text-slate-400">
                                            {{ $sibling->truckArrival->arrival_date ? $sibling->truckArrival->arrival_date->format('d-M-Y') : 'N/A' }}
                                        </td>
                                        <td class="py-2.5 px-3 text-center font-bold font-mono text-slate-900 dark:text-slate-100">
                                            {{ $sibling->received_packages }} Pkgs
                                        </td>
                                        <td class="py-2.5 px-3 text-slate-600 dark:text-slate-400">
                                            {{ $sibling->truckArrival->driver_name ?? '—' }}
                                        </td>
                                        <td class="py-2.5 px-3 text-right">
                                            <div class="inline-flex items-center gap-2">
                                                <a href="{{ route('bilties.show', $sibling) }}" class="text-amber-600 hover:underline font-semibold">
                                                    View Sibling
                                                </a>
                                                <button
                                                    type="button"
                                                    onclick="window.openPrintModal('{{ route('print.bilty.a4', $sibling->code) }}', 'Bilty #{{ $sibling->manual_bilty_no ?: $sibling->code }}')"
                                                    class="text-slate-500 hover:text-amber-600 font-semibold cursor-pointer"
                                                    title="Print Sibling Bilty"
                                                >
                                                    <i class="ri-printer-line"></i>
                                                </button>
                                                @if (auth()->user()?->isAdmin())
                                                    <a href="{{ route('bilties.edit', $sibling->code) }}" class="text-slate-500 hover:text-accent-600 font-semibold" title="Edit Sibling Bilty">
                                                        <i class="ri-edit-line"></i>
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Payments Installment History Table -->
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
                    <div class="p-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/60 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <i class="ri-money-dollar-circle-line text-emerald-500"></i>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                                Payment Installments History
                            </h3>
                        </div>
                        <span class="text-xs font-mono font-bold text-emerald-600">
                            Total Paid: Rs. {{ number_format((float) $bilty->paid_amount, 2) }}
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        @if ($bilty->payments->isEmpty())
                            <div class="p-8 text-center text-xs text-slate-400">
                                <i class="ri-receipt-line text-3xl mb-1 block text-slate-300 dark:text-slate-700"></i>
                                No payment installments recorded yet for this bilty.
                            </div>
                        @else
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-100/60 dark:bg-slate-800/40 text-[11px] font-semibold text-slate-500 uppercase">
                                        <th class="py-2.5 px-3">Receipt #</th>
                                        <th class="py-2.5 px-3">Date & Time</th>
                                        <th class="py-2.5 px-3 text-right">Amount Paid</th>
                                        <th class="py-2.5 px-3">Method</th>
                                        <th class="py-2.5 px-3">Received By</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                                    @foreach ($bilty->payments as $pay)
                                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                            <td class="py-2.5 px-3 font-mono font-semibold text-slate-700 dark:text-slate-300">
                                                {{ $pay->receipt_no ?? $pay->code }}
                                            </td>
                                            <td class="py-2.5 px-3 font-mono text-slate-600 dark:text-slate-400">
                                                {{ $pay->payment_date ? $pay->payment_date->format('d-M-Y') : $pay->created_at->format('d-M-Y') }}
                                            </td>
                                            <td class="py-2.5 px-3 text-right font-bold font-mono text-emerald-600">
                                                Rs. {{ number_format((float) $pay->amount, 2) }}
                                            </td>
                                            <td class="py-2.5 px-3 uppercase text-[11px] font-semibold text-slate-600 dark:text-slate-400">
                                                {{ $pay->payment_method }}
                                            </td>
                                            <td class="py-2.5 px-3 text-slate-600 dark:text-slate-400">
                                                {{ $pay->receivedBy->name ?? 'Cashier' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Right: Delivery Staff & Dispatch Assignment (1 col) -->
            <div class="space-y-6">
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-3 flex items-center gap-2">
                        <i class="ri-user-star-line text-accent-500"></i>
                        <span>Delivery Staff Assignment</span>
                    </h3>

                    @if ($bilty->deliveryAssignments->isNotEmpty())
                        <div class="space-y-3">
                            @foreach ($bilty->deliveryAssignments as $assignment)
                                <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/60 space-y-1.5 text-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-slate-900 dark:text-slate-100">
                                            {{ $assignment->staff->pluck('name')->implode(', ') ?: 'Delivery Boy' }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $assignment->status === 'delivered' ? 'bg-emerald-500/10 text-emerald-600' : 'bg-blue-500/10 text-blue-600' }}">
                                            {{ $assignment->status }}
                                        </span>
                                    </div>
                                    <div class="text-slate-500 font-mono text-[11px]">
                                        Phone: {{ $assignment->staff->pluck('phone')->filter()->implode(', ') ?: '—' }}
                                    </div>
                                    <div class="text-[11px] text-slate-400">
                                        Assigned at: {{ $assignment->created_at->format('d-M-Y h:i A') }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-4 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 text-center text-xs text-slate-400">
                            No delivery staff assigned yet. Consignment is currently resting in Gujranwala warehouse.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div id="paymentModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div onclick="event.stopPropagation()" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 max-w-md w-full shadow-2xl space-y-4 my-auto relative">
            <form method="POST" action="{{ route('payments.store', $bilty) }}" onsubmit="return validatePaymentAmount(this)" class="space-y-4">
                @csrf
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Receive Payment / Installment</h3>
                        <p class="text-xs text-slate-500 font-mono">Bilty #{{ $bilty->manual_bilty_no }} • {{ $bilty->receiver_name }}</p>
                    </div>
                    <button type="button" onclick="closePaymentModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg">&times;</button>
                </div>

                @if($bilty->party)
                    <div class="px-3 py-2 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-900/60 text-xs text-blue-800 dark:text-blue-300 flex items-start gap-2">
                        <i class="ri-information-line text-sm mt-0.5 text-blue-600 dark:text-blue-400 shrink-0"></i>
                        <div>
                            <span>Consignment booked on credit for party <strong>{{ $bilty->party->name }}</strong>.</span>
                            <span class="block text-[11px] text-blue-600/80 dark:text-blue-400/80">Recording payment here clears the bilty balance and credits the party's ledger.</span>
                        </div>
                    </div>
                @endif

                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700/80 space-y-1 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Gross Net Amount:</span>
                        <span class="font-mono font-bold">Rs. {{ number_format((float) $bilty->net_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-emerald-600">Already Paid:</span>
                        <span class="font-mono font-bold text-emerald-600">Rs. {{ number_format((float) $bilty->paid_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 dark:border-slate-700 pt-1 font-bold">
                        <span class="text-rose-600">Current Balance Due:</span>
                        <span class="font-mono text-rose-600">Rs. {{ number_format((float) $bilty->balance_amount, 2) }}</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                        Amount to Collect (Rs.) <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="number"
                        step="0.01"
                        min="0.01"
                        max="{{ (float) $bilty->balance_amount }}"
                        name="amount"
                        id="paymentModalAmount"
                        value="{{ (float) $bilty->balance_amount }}"
                        required
                        class="w-full px-3 py-2 text-sm font-mono font-bold rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                    >
                    <p id="paymentModalError" class="hidden text-xs text-rose-600 font-medium mt-1"></p>
                    <span class="text-[11px] text-slate-400 block mt-1">Max allowed: Rs. {{ number_format((float) $bilty->balance_amount, 2) }}</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Payment Method</label>
                    <select name="payment_method" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                        <option value="cash" selected>Cash Counter</option>
                        <option value="bank_transfer">Bank Transfer / Online</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </div>

                @if($activeStaff->isNotEmpty())
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Received Via Delivery Staff (Optional)</label>
                        <select name="delivery_staff_id" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                            <option value="">-- Office Counter / Self --</option>
                            @foreach ($activeStaff as $staff)
                                <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->phone }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closePaymentModal()" class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition cursor-pointer">Record Payment</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Assign Staff Modal -->
    <div id="assignStaffModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div onclick="event.stopPropagation()" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 max-w-md w-full shadow-2xl space-y-4 my-auto relative">
            <form method="POST" action="{{ route('delivery-assignments.store', $bilty) }}" class="space-y-4">
                @csrf
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Assign Delivery Boy</h3>
                        <p class="text-xs text-slate-500 font-mono">Bilty #{{ $bilty->manual_bilty_no }} • {{ $bilty->receiver_name }}</p>
                    </div>
                    <button type="button" onclick="closeAssignModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg">&times;</button>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                        Select Delivery Boy <span class="text-rose-500">*</span>
                    </label>
                    <select name="staff_ids[]" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                        <option value="">-- Choose Delivery Staff --</option>
                        @foreach ($activeStaff as $staff)
                            <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->phone }})</option>
                        @endforeach
                    </select>
                </div>

                <input type="hidden" name="delivery_status" value="out_for_delivery">

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Notes (Optional)</label>
                    <input type="text" name="notes" placeholder="Optional dispatch instructions..." class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeAssignModal()" class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-1.5 rounded-xl bg-accent-600 text-white text-xs font-bold hover:bg-accent-700 transition cursor-pointer">Assign & Dispatch (Out for Delivery)</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openPaymentModal() {
            const m = document.getElementById('paymentModal');
            if (m) m.classList.remove('hidden');
        }
        function closePaymentModal() {
            const m = document.getElementById('paymentModal');
            if (m) m.classList.add('hidden');
        }
        function openAssignModal() {
            const m = document.getElementById('assignStaffModal');
            if (m) m.classList.remove('hidden');
        }
        function closeAssignModal() {
            const m = document.getElementById('assignStaffModal');
            if (m) m.classList.add('hidden');
        }

        function validatePaymentAmount(form) {
            const input = document.getElementById('paymentModalAmount');
            const err = document.getElementById('paymentModalError');
            const amount = parseFloat(input.value || 0);
            const max = parseFloat(input.getAttribute('max') || 0);

            if (amount <= 0 || isNaN(amount)) {
                err.textContent = 'Payment amount must be greater than zero.';
                err.classList.remove('hidden');
                return false;
            }

            if (amount > max) {
                err.textContent = 'Payment amount cannot exceed outstanding balance of Rs. ' + max.toLocaleString('en-US', { minimumFractionDigits: 2 });
                err.classList.remove('hidden');
                return false;
            }

            err.classList.add('hidden');
            return true;
        }

        document.addEventListener('DOMContentLoaded', () => {
            ['paymentModal', 'assignStaffModal'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.addEventListener('click', (e) => {
                        if (e.target === el) {
                            el.classList.add('hidden');
                        }
                    });
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closePaymentModal();
                    closeAssignModal();
                }
            });
        });
    </script>
</x-layouts.dashboard>
