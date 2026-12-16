{{-- resources/views/truck-arrivals/show.blade.php --}}
<x-layouts.dashboard title="Truck Voucher {{ $manifest->challan_no ?: $manifest->code }} Operations">
    @php
        $bilties = $manifest->bilties;
        $totalCount = $bilties->count();
        $deliveredCount = $bilties->where('delivery_status', 'delivered')->count();
        $progressPercent = $totalCount > 0 ? (int) round(($deliveredCount / $totalCount) * 100) : 0;
        $totalBooked = $bilties->sum('booked_packages');
        $totalReceived = $bilties->sum('received_packages');
        $totalShortage = $bilties->sum('shortage_packages');
        $totalInwardFreight = (float) $bilties->sum('freight_amount');
        $totalLabourCost = (float) $bilties->sum('labour_amount');
        $totalLocalDeliveryCost = (float) $bilties->sum('other_charges');
        $totalFreight = (float) $bilties->sum('net_amount');
        $totalPaid = (float) $bilties->sum('paid_amount');
        $totalBalance = (float) $bilties->sum('balance_amount');

        $staffOptions = $deliveryStaff->map(fn($s) => [
            'value' => (string) $s->id,
            'label' => $s->name,
            'sublabel' => trim(($s->vehicle_type ?? 'Bike') . ($s->phone ? ' • ' . $s->phone : '')),
        ])->all();

        $paymentStaffOptions = array_merge([
            ['value' => '', 'label' => 'Office / Direct Cashier', 'sublabel' => null]
        ], $staffOptions);
    @endphp

    <div
        x-data="manifestOperations({
            bilties: {{ Js::from($bilties->map(fn($b) => [
                'id' => $b->id,
                'code' => $b->code,
                'manual_bilty_no' => $b->manual_bilty_no,
                'receiver_name' => $b->receiver_name,
                'sender_name' => $b->sender_name,
                'receiver_phone' => $b->receiver_phone,
                'item_name' => $b->item_name,
                'weight' => $b->weight,
                'booked_packages' => (int) $b->booked_packages,
                'received_packages' => (int) $b->received_packages,
                'shortage_packages' => (int) ($b->shortage_packages ?? max(0, $b->booked_packages - $b->received_packages)),
                'freight_amount' => (float) $b->freight_amount,
                'labour_amount' => (float) $b->labour_amount,
                'other_charges' => (float) $b->other_charges,
                'net_amount' => (float) $b->net_amount,
                'paid_amount' => (float) $b->paid_amount,
                'balance_amount' => (float) $b->balance_amount,
                'is_pp' => (bool) ($b->is_pp ?? false),
                'delivery_status' => $b->delivery_status,
                'payment_status' => $b->payment_status,
                'print_count' => (int) ($b->print_count ?? 0),
                'is_printed' => (bool) $b->isPrinted(),
                'staff_assigned' => $b->deliveryAssignments->flatMap->staff->pluck('name')->unique()->values()->all(),
                'siblings' => $b->siblingBilties
                    ->filter(fn($sib) => (int)$sib->truck_arrival_id !== (int)$b->truck_arrival_id && (int)$sib->id !== (int)$b->id)
                    ->map(fn($sib) => [
                        'code' => $sib->code,
                        'truck_no' => $sib->truckArrival?->truck?->truck_no ?? 'Fleet',
                        'challan_no' => $sib->truckArrival?->challan_no ?? $sib->truckArrival?->code,
                        'arrival_date' => $sib->truckArrival?->arrival_date ? \Carbon\Carbon::parse($sib->truckArrival->arrival_date)->format('d-M-Y') : '—',
                        'received_packages' => (int) $sib->received_packages,
                        'booked_packages' => (int) $sib->booked_packages,
                        'delivery_status' => $sib->delivery_status,
                    ])->values()->all(),
            ])) }},
            deliveryStaff: {{ Js::from($deliveryStaff->map(fn($s) => [
                'id' => $s->id,
                'code' => $s->code,
                'name' => $s->name,
                'phone' => $s->phone,
                'vehicle' => $s->vehicle_type ?? 'Bike',
            ])) }},
            manifestCode: '{{ $manifest->code }}'
        })"
        class="space-y-6"
    >
        <!-- Page Header & Quick Navigation -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/80 dark:border-slate-800/80">
            <div class="flex items-center gap-3">
                <a
                    href="{{ route('truck-arrivals.index') }}"
                    class="p-2 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-500 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                    title="Back to Vouchers"
                >
                    <i class="ri-arrow-left-line text-lg"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                            Truck {{ $manifest->truck_no ?? $manifest->truck->truck_no ?? 'Vehicle' }} — Voucher #{{ $manifest->challan_no ?? 'Inward' }}
                        </h1>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase tracking-wider
                            @if($manifest->status === 'finalized') bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20
                            @elseif($manifest->status === 'in_dispatch') bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20
                            @elseif($manifest->status === 'completed') bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20
                            @else bg-slate-500/10 text-slate-600 dark:text-slate-400 border border-slate-500/20 @endif"
                        >
                            {{ str_replace('_', ' ', $manifest->status) }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Inward Voucher Operations & Delivery Dispatch Desk
                    </p>
                </div>
            </div>

            <!-- Header Action Buttons -->
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('truck-arrivals.allocate', $manifest->code) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-xs font-bold text-white shadow-xs transition"
                >
                    <i class="ri-user-shared-line text-sm"></i>
                    <span>Step 2: Allocate Consignees</span>
                </a>

                @if (auth()->user()?->isAdmin())
                    <a
                        href="{{ route('truck-arrivals.edit', $manifest->code) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-accent-500/30 bg-accent-500/10 hover:bg-accent-500/20 text-xs font-semibold text-accent-600 dark:text-accent-400 transition"
                    >
                        <i class="ri-edit-line text-sm"></i>
                        <span>Edit Voucher</span>
                    </a>
                @endif

                <button
                    type="button"
                    onclick="window.openPrintModal('{{ route('print.voucher.bilties.a4', $manifest->code) }}', 'Voucher Bilties #{{ $manifest->challan_no ?: $manifest->code }}')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border border-emerald-500/40 bg-emerald-500/15 hover:bg-emerald-500/25 text-xs font-bold text-emerald-600 dark:text-emerald-400 shadow-xs transition cursor-pointer"
                    title="Same Voucher All Bills (A4 Print - strictly 4 per page)"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Same Voucher All Bills (A4 Print)</span>
                    <span class="sr-only">Print Receipt</span>
                </button>

                <button
                    type="button"
                    onclick="window.openPrintModal('{{ route('print.truck-arrival.a4', $manifest->code) }}', 'Truck Challan #{{ $manifest->challan_no ?: $manifest->code }}')"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-medium text-slate-700 dark:text-slate-200 transition cursor-pointer"
                    title="Print Truck Arrival Challan Sheet"
                >
                    <i class="ri-file-paper-2-line text-sm"></i>
                    <span>Print Truck Challan</span>
                </button>

                <button
                    type="button"
                    onclick="window.openPrintModal('{{ route('print.truck-arrival.driver', $manifest->code) }}', 'Driver Challan #{{ $manifest->challan_no ?: $manifest->code }}')"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-medium text-slate-700 dark:text-slate-200 transition cursor-pointer"
                    title="Print Driver Copy Challan Sheet"
                >
                    <i class="ri-steering-2-line text-sm"></i>
                    <span>Driver Challan</span>
                </button>

                <button
                    type="button"
                    onclick="window.openPrintModal('{{ route('print.run-sheet.a4', $manifest->code) }}', 'Run Sheet #{{ $manifest->challan_no ?: $manifest->code }}')"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-medium text-slate-700 dark:text-slate-200 transition cursor-pointer"
                    title="Print Delivery Run Sheet"
                >
                    <i class="ri-file-list-2-line text-sm"></i>
                    <span>Run Sheet</span>
                </button>
            </div>
        </div>

        <!-- Truck & Challan Summary Header Card -->
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Truck & Driver Info -->
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-lg bg-accent-500/10 border border-accent-500/20 flex items-center justify-center text-accent-500 shrink-0">
                        <i class="ri-truck-line text-xl"></i>
                    </div>
                    <div>
                        <span class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Vendor / Transporter</span>
                        <p class="text-sm font-bold text-slate-900 dark:text-slate-100">
                            {{ $manifest->vendor->name ?? $manifest->truck->transporter_name ?? 'Vendor Transporter' }}
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Truck: <strong class="text-slate-700 dark:text-slate-300 font-mono">{{ $manifest->truck_no ?? $manifest->truck->truck_no ?? 'Fleet' }}</strong> •
                            Driver: <strong class="text-slate-700 dark:text-slate-300">{{ $manifest->driver_name ?? '—' }}</strong>
                            @if($manifest->driver_phone)
                                ({{ $manifest->driver_phone }})
                            @endif
                        </p>
                        @if((float)($manifest->driver_paid_amount ?? 0) > 0)
                            <div class="mt-1 text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold">
                                Driver Spot Cash Paid: Rs {{ number_format((float)$manifest->driver_paid_amount, 2) }}
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Origin & Voucher -->
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-lg bg-sky-500/10 border border-sky-500/20 flex items-center justify-center text-sky-500 shrink-0">
                        <i class="ri-file-text-line text-xl"></i>
                    </div>
                    <div>
                        <span class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Origin & Voucher</span>
                        <p class="text-sm font-bold text-slate-900 dark:text-slate-100">
                            Voucher #{{ $manifest->challan_no ?? 'N/A' }}
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            From: <strong class="text-slate-700 dark:text-slate-300">{{ $manifest->origin_station }}</strong> •
                            {{ $manifest->arrival_date ? $manifest->arrival_date->format('d-M-Y') : 'Today' }}
                        </p>
                    </div>
                </div>

                <!-- Package Summary & Shortages -->
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-lg @if($totalShortage > 0) bg-rose-500/10 border-rose-500/20 text-rose-500 @else bg-emerald-500/10 border-emerald-500/20 text-emerald-500 @endif border flex items-center justify-center shrink-0">
                        <i class="ri-inbox-line text-xl"></i>
                    </div>
                    <div>
                        <span class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Packages Received</span>
                        <p class="text-sm font-bold text-slate-900 dark:text-slate-100">
                            {{ number_format($totalReceived) }} / {{ number_format($totalBooked) }} Pkgs
                        </p>
                        @if($totalShortage > 0)
                            <p class="text-xs font-semibold text-rose-600 dark:text-rose-400">
                                ⚠ Shortage: {{ $totalShortage }} Packages
                            </p>
                        @else
                            <p class="text-xs text-emerald-600 dark:text-emerald-400">
                                ✓ All packages accounted for
                            </p>
                        @endif
                    </div>
                </div>

                <!-- Financial Health Summary -->
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-lg bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-500 shrink-0">
                        <i class="ri-money-dollar-circle-line text-xl"></i>
                    </div>
                    <div class="space-y-1">
                        <span class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Charges & Collections</span>
                        <p class="text-sm font-bold text-slate-900 dark:text-slate-100 font-mono">
                            Net: Rs {{ number_format($totalFreight, 2) }}
                        </p>
                        <div class="text-[10px] text-slate-500 dark:text-slate-400 space-y-0.5">
                            <div>Lahore: <strong class="text-slate-700 dark:text-slate-300 font-mono">Rs {{ number_format($totalInwardFreight, 2) }}</strong></div>
                            <div>Labour: <strong class="text-slate-700 dark:text-slate-300 font-mono">Rs {{ number_format($totalLabourCost, 2) }}</strong></div>
                            <div>Local: <strong class="text-slate-700 dark:text-slate-300 font-mono">Rs {{ number_format($totalLocalDeliveryCost, 2) }}</strong></div>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 pt-1 border-t border-slate-100 dark:border-slate-800">
                            Paid: <span class="text-emerald-600 dark:text-emerald-400 font-medium font-mono">Rs {{ number_format($totalPaid, 2) }}</span> •
                            Due: <span class="text-rose-600 dark:text-rose-400 font-medium font-mono">Rs {{ number_format($totalBalance, 2) }}</span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Delivery Progress Bar -->
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800/60">
                <div class="flex items-center justify-between text-xs mb-1.5">
                    <span class="font-medium text-slate-600 dark:text-slate-300">
                        Delivery Progress: <strong>{{ $deliveredCount }} of {{ $totalCount }} Consignments Delivered</strong>
                    </span>
                    <span class="font-bold text-slate-900 dark:text-slate-100">{{ $progressPercent }}%</span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                    <div
                        class="h-full bg-emerald-500 rounded-full transition-all duration-500"
                        style="width: {{ $progressPercent }}%;"
                    ></div>
                </div>
            </div>
        </div>

        @php
            $isCase1 = ($manifest->commission_type === 'own_truck' || $manifest->case_type === 'own_truck');
            $driverPaid = (float)($manifest->driver_paid_amount ?? 0);
            $vendorPaid = (float)($vendorPayoutsTotal ?? 0);
            $commRate = (float)($manifest->commission_rate ?? ($isCase1 ? 15 : 6));
            $commAmount = (float)($manifest->commission_amount ?? 0);

            if ($isCase1) {
                $subtotal = (float)($manifest->subtotal_balance ?? 0);
                if ($subtotal == 0 && (float)$manifest->total_freight > 0) {
                    $subtotal = (float)$manifest->total_freight - (float)$manifest->goods_rent - (float)$manifest->paid_bilties_total;
                }
                if ($commAmount == 0 && $commRate > 0) {
                    $commAmount = round(((float)$manifest->goods_rent * $commRate) / 100, 2);
                }
                $grossPayable = round($subtotal + $commAmount, 2);
            } else {
                $voucherTotal = (float)$manifest->total_freight;
                if ($commAmount == 0 && $commRate > 0) {
                    $commAmount = round(($voucherTotal * $commRate) / 100, 2);
                }
                $grossPayable = round($voucherTotal - $commAmount, 2);
            }

            $netVendorPayable = (float)($manifest->remaining_balance ?? max(0.0, round($grossPayable - (float)($manifest->total_paid_to_vendor ?? 0), 2)));
        @endphp

        @if($manifest->commission_type || $manifest->case_type || (float)$manifest->total_freight > 0)
            <!-- Vehicle Operation Case Settlement Card (Image 2) -->
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full {{ $isCase1 ? 'bg-amber-500' : 'bg-sky-500' }}"></span>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                            {{ $isCase1 ? 'Case 1: Own Fleet Truck / Hired Sent' : 'Case 2: Vendor Truck Coming' }}
                        </h3>
                    </div>
                    <span class="text-xs text-slate-500 font-mono">
                        Challan: #{{ $manifest->challan_no ?: '—' }} • Truck: {{ $manifest->truck_no ?? ($manifest->truck->truck_no ?? '-') }}
                    </span>
                </div>

                @if($isCase1)
                    <!-- Case 1 Breakdown: Subtotal, Commission (15%), Gross Payable (Subtotal + Commission), Driver Spot Cash Paid (- Rs. X), Net Vendor Balance Payable (Remaining) -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2.5 pt-3 text-xs">
                        <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60">
                            <span class="text-[10px] text-slate-400 block uppercase font-medium">Total Voucher</span>
                            <span class="text-sm font-bold font-mono text-slate-900 dark:text-slate-100">Rs {{ number_format((float)$manifest->total_freight, 2) }}</span>
                        </div>

                        <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60">
                            <span class="text-[10px] text-rose-500 block uppercase font-medium">- Rent of Goods</span>
                            <span class="text-sm font-bold font-mono text-rose-600 dark:text-rose-400">Rs {{ number_format((float)$manifest->goods_rent, 2) }}</span>
                        </div>

                        <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60">
                            <span class="text-[10px] text-rose-500 block uppercase font-medium">- Paid Bilties (PP)</span>
                            <span class="text-sm font-bold font-mono text-rose-600 dark:text-rose-400">Rs {{ number_format((float)$manifest->paid_bilties_total, 2) }}</span>
                        </div>

                        <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60">
                            <span class="text-[10px] text-slate-500 block uppercase font-medium">= Subtotal</span>
                            <span class="text-sm font-bold font-mono text-slate-900 dark:text-slate-100">Rs {{ number_format($subtotal, 2) }}</span>
                        </div>

                        <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60">
                            <span class="text-[10px] text-emerald-500 block uppercase font-medium">+ Commission ({{ $commRate }}%)</span>
                            <span class="text-sm font-bold font-mono text-emerald-600 dark:text-emerald-400">Rs {{ number_format($commAmount, 2) }}</span>
                        </div>

                        <div class="p-2.5 rounded-lg bg-sky-50/60 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/60">
                            <span class="text-[10px] text-sky-700 dark:text-sky-400 block uppercase font-semibold">= Gross Payable</span>
                            <span class="text-sm font-bold font-mono text-sky-700 dark:text-sky-300">Rs {{ number_format($grossPayable, 2) }}</span>
                        </div>

                        @php
                            $totalPaidBox = (float) ($manifest->total_paid_to_vendor ?? max($driverPaid, $vendorPaid));
                            $laterPaidBox = max(0.0, round($totalPaidBox - $driverPaid, 2));
                        @endphp
                        <div class="p-2.5 rounded-lg {{ $totalPaidBox > 0 ? 'bg-emerald-500/10 dark:bg-emerald-950/40 border border-emerald-500/40 text-emerald-700 dark:text-emerald-400' : 'bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60' }}">
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-[10px] {{ $totalPaidBox > 0 ? 'text-emerald-700 dark:text-emerald-400 font-bold' : 'text-slate-400 font-medium' }} block uppercase">- Vendor Payouts</span>
                                @if($totalPaidBox > 0)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-emerald-600 text-white">PAID</span>
                                @endif
                            </div>
                            <span class="text-base font-bold font-mono {{ $totalPaidBox > 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }} mt-0.5 block">
                                {{ $totalPaidBox > 0 ? '- Rs. ' . number_format($totalPaidBox, 2) : 'Rs. 0.00' }}
                            </span>
                            <div class="text-[10px] font-mono text-slate-500 dark:text-slate-400 mt-1 space-y-0.5">
                                <div>Spot: Rs. {{ number_format($driverPaid, 2) }}</div>
                                <div>Later: Rs. {{ number_format($laterPaidBox, 2) }}</div>
                            </div>
                        </div>

                        @if($netVendorPayable == 0)
                            <div class="p-2.5 rounded-lg bg-emerald-500/10 dark:bg-emerald-950/30 border border-emerald-500/40">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-[10px] text-emerald-800 dark:text-emerald-300 block uppercase font-bold">Net Vendor Payable</span>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-600 text-white uppercase tracking-wider">
                                        SETTLED
                                    </span>
                                </div>
                                <span class="text-sm font-extrabold font-mono text-emerald-700 dark:text-emerald-300 mt-0.5 block">Rs 0.00</span>
                                @if($driverPaid > 0 || $vendorPaid > 0)
                                    <span class="text-[9px] text-emerald-600 dark:text-emerald-400 block mt-0.5 font-medium leading-tight">Fully settled</span>
                                @endif
                            </div>
                        @else
                            <div class="p-2.5 rounded-lg bg-amber-50 dark:bg-amber-950/20 border border-amber-300 dark:border-amber-800/60">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-[10px] text-amber-800 dark:text-amber-300 block uppercase font-bold">Net Vendor Payable</span>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-500 text-white uppercase tracking-wider">
                                        REMAINING
                                    </span>
                                </div>
                                <span class="text-sm font-extrabold font-mono text-amber-700 dark:text-amber-300 mt-0.5 block">Rs {{ number_format($netVendorPayable, 2) }}</span>
                                @if($driverPaid > 0 || $vendorPaid > 0)
                                    <span class="text-[9px] text-amber-600 dark:text-amber-400 block mt-0.5 font-medium leading-tight">After deducting payments</span>
                                @endif
                                @if($manifest->vendor_id)
                                    <a href="{{ Route::has('vendor-payments.index') ? route('vendor-payments.index', ['vendor_id' => $manifest->vendor_id, 'arrival_id' => $manifest->id, 'amount' => $netVendorPayable]) : (Route::has('vendors.payments.index') ? route('vendors.payments.index', ['vendor_id' => $manifest->vendor_id, 'arrival_id' => $manifest->id, 'amount' => $netVendorPayable]) : url('/vendors/payments?vendor_id=' . $manifest->vendor_id . '&arrival_id=' . $manifest->id . '&amount=' . $netVendorPayable)) }}" class="mt-2 inline-flex items-center justify-center gap-1 w-full px-2 py-1 rounded bg-amber-600 hover:bg-amber-700 text-white text-[10px] font-bold tracking-tight shadow-xs transition">
                                        + Pay Remaining
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @else
                    <!-- Case 2 Breakdown: Total Voucher, Commission Delivery (- 6%), Gross Payable, Driver Spot Cash Paid (- Rs. X), Net Vendor Balance Payable (Remaining) -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 pt-3 text-xs">
                        <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60">
                            <span class="text-[10px] text-slate-400 block uppercase font-medium">Total Voucher</span>
                            <span class="text-sm font-bold font-mono text-slate-900 dark:text-slate-100">Rs {{ number_format((float)$manifest->total_freight, 2) }}</span>
                        </div>

                        <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60">
                            <span class="text-[10px] text-rose-500 block uppercase font-medium">- Commission Delivery ({{ $commRate }}%)</span>
                            <span class="text-sm font-bold font-mono text-rose-600 dark:text-rose-400">- Rs {{ number_format($commAmount, 2) }}</span>
                        </div>

                        <div class="p-2.5 rounded-lg bg-sky-50/60 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/60">
                            <span class="text-[10px] text-sky-700 dark:text-sky-400 block uppercase font-semibold">= Gross Payable</span>
                            <span class="text-sm font-bold font-mono text-sky-700 dark:text-sky-300">Rs {{ number_format($grossPayable, 2) }}</span>
                        </div>

                        @php
                            $totalPaidBox = (float) ($manifest->total_paid_to_vendor ?? max($driverPaid, $vendorPaid));
                            $laterPaidBox = max(0.0, round($totalPaidBox - $driverPaid, 2));
                        @endphp
                        <div class="p-2.5 rounded-lg {{ $totalPaidBox > 0 ? 'bg-emerald-500/10 dark:bg-emerald-950/40 border border-emerald-500/40 text-emerald-700 dark:text-emerald-400' : 'bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60' }}">
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-[10px] {{ $totalPaidBox > 0 ? 'text-emerald-700 dark:text-emerald-400 font-bold' : 'text-slate-400 font-medium' }} block uppercase">- Vendor Payouts</span>
                                @if($totalPaidBox > 0)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-emerald-600 text-white">PAID</span>
                                @endif
                            </div>
                            <span class="text-base font-bold font-mono {{ $totalPaidBox > 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }} mt-0.5 block">
                                {{ $totalPaidBox > 0 ? '- Rs. ' . number_format($totalPaidBox, 2) : 'Rs. 0.00' }}
                            </span>
                            <div class="text-[10px] font-mono text-slate-500 dark:text-slate-400 mt-1 space-y-0.5">
                                <div>Spot: Rs. {{ number_format($driverPaid, 2) }}</div>
                                <div>Later: Rs. {{ number_format($laterPaidBox, 2) }}</div>
                            </div>
                        </div>

                        @if($netVendorPayable == 0)
                            <div class="p-2.5 rounded-lg bg-emerald-500/10 dark:bg-emerald-950/30 border border-emerald-500/40">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-[10px] text-emerald-800 dark:text-emerald-300 block uppercase font-bold">Net Vendor Payable</span>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-600 text-white uppercase tracking-wider">
                                        SETTLED
                                    </span>
                                </div>
                                <span class="text-sm font-extrabold font-mono text-emerald-700 dark:text-emerald-300 mt-0.5 block">Rs 0.00</span>
                                @if($driverPaid > 0 || $vendorPaid > 0)
                                    <span class="text-[9px] text-emerald-600 dark:text-emerald-400 block mt-0.5 font-medium leading-tight">Fully settled</span>
                                @endif
                            </div>
                        @else
                            <div class="p-2.5 rounded-lg bg-amber-50 dark:bg-amber-950/20 border border-amber-300 dark:border-amber-800/60">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-[10px] text-amber-800 dark:text-amber-300 block uppercase font-bold">Net Vendor Payable</span>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-500 text-white uppercase tracking-wider">
                                        REMAINING
                                    </span>
                                </div>
                                <span class="text-sm font-extrabold font-mono text-amber-700 dark:text-amber-300 mt-0.5 block">Rs {{ number_format($netVendorPayable, 2) }}</span>
                                @if($driverPaid > 0 || $vendorPaid > 0)
                                    <span class="text-[9px] text-amber-600 dark:text-amber-400 block mt-0.5 font-medium leading-tight">After deducting payments</span>
                                @endif
                                @if($manifest->vendor_id)
                                    <a href="{{ Route::has('vendor-payments.index') ? route('vendor-payments.index', ['vendor_id' => $manifest->vendor_id, 'arrival_id' => $manifest->id, 'amount' => $netVendorPayable]) : (Route::has('vendors.payments.index') ? route('vendors.payments.index', ['vendor_id' => $manifest->vendor_id, 'arrival_id' => $manifest->id, 'amount' => $netVendorPayable]) : url('/vendors/payments?vendor_id=' . $manifest->vendor_id . '&arrival_id=' . $manifest->id . '&amount=' . $netVendorPayable)) }}" class="mt-2 inline-flex items-center justify-center gap-1 w-full px-2 py-1 rounded bg-amber-600 hover:bg-amber-700 text-white text-[10px] font-bold tracking-tight shadow-xs transition">
                                        + Pay Remaining
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        <!-- Bulk Action Floating Toolbar (Appears when checkboxes are selected) -->
        <div
            x-show="selectedIds.length > 0"
            x-transition
            x-cloak
            class="sticky top-2 z-30 p-3 rounded-xl bg-slate-900 text-white shadow-xl border border-slate-700 flex flex-wrap items-center justify-between gap-3"
        >
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-accent-500 text-white text-xs font-bold" x-text="selectedIds.length"></span>
                <span class="text-xs font-medium text-slate-200">
                    <span x-text="selectedIds.length"></span> Consignment(s) selected
                </span>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <!-- Bulk Status Change Dropdown -->
                <div class="relative" x-data="{ statusDropdownOpen: false }">
                    <button
                        type="button"
                        @click="statusDropdownOpen = !statusDropdownOpen"
                        class="px-3 py-1.5 rounded-lg border border-slate-700 bg-slate-800 hover:bg-slate-700 text-white text-xs font-medium flex items-center gap-1.5 transition"
                    >
                        <i class="ri-refresh-line"></i>
                        <span>Bulk Status Change</span>
                        <i class="ri-arrow-down-s-line text-xs"></i>
                    </button>
                    <div
                        x-show="statusDropdownOpen"
                        @click.outside="statusDropdownOpen = false"
                        x-cloak
                        class="absolute left-0 mt-1 w-44 rounded-xl bg-slate-800 border border-slate-700 shadow-xl py-1 text-xs z-40 divide-y divide-slate-700/50"
                    >
                        <button
                            type="button"
                            @click="bulkUpdateStatus('in_warehouse'); statusDropdownOpen = false"
                            class="w-full text-left px-3 py-2 hover:bg-slate-700 text-slate-200 flex items-center gap-2 cursor-pointer"
                        >
                            <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                            <span>In Warehouse</span>
                        </button>
                        <button
                            type="button"
                            @click="bulkUpdateStatus('out_for_delivery'); statusDropdownOpen = false"
                            class="w-full text-left px-3 py-2 hover:bg-slate-700 text-sky-400 flex items-center gap-2 cursor-pointer"
                        >
                            <span class="w-2 h-2 rounded-full bg-sky-400"></span>
                            <span>Out for Delivery</span>
                        </button>
                        <button
                            type="button"
                            @click="bulkUpdateStatus('delivered'); statusDropdownOpen = false"
                            class="w-full text-left px-3 py-2 hover:bg-slate-700 text-emerald-400 flex items-center gap-2 cursor-pointer"
                        >
                            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                            <span>Delivered</span>
                        </button>
                    </div>
                </div>

                <!-- Print Selected Bilties (A4 4-per-page) -->
                <button
                    type="button"
                    @click="printSelectedBilties()"
                    class="px-3 py-1.5 rounded-lg border border-emerald-500/40 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer shadow-xs"
                    title="Print selected bilties (strictly 4 per A4 page)"
                >
                    <i class="ri-printer-line"></i>
                    <span>Print Selected Bilties</span>
                </button>

                <!-- Bulk Assign Delivery Staff -->
                <button
                    type="button"
                    @click="openBulkAssignModal()"
                    class="px-3 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold flex items-center gap-1.5 transition"
                >
                    <i class="ri-user-shared-line"></i>
                    <span>Bulk Assign Delivery Staff</span>
                </button>

                <!-- Deselect All -->
                <button
                    type="button"
                    @click="clearSelection()"
                    class="px-2.5 py-1.5 rounded-lg border border-slate-700 hover:bg-slate-800 text-slate-300 text-xs transition"
                >
                    Deselect All
                </button>
            </div>
        </div>

        <!-- Bilty Table Filter & Controls -->
        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            <!-- Search & Filter Bar -->
            <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex flex-col md:flex-row items-center justify-between gap-3">
                <div class="relative w-full md:w-80">
                    <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input
                        type="text"
                        x-model="searchQuery"
                        placeholder="Filter by bilty #, receiver, item..."
                        class="w-full pl-9 pr-3 py-1.5 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:outline-hidden focus:border-accent-500 transition"
                    />
                </div>

                <div class="flex items-center gap-2 w-full md:w-auto justify-end flex-wrap">
                    <!-- Delivery Status Filter -->
                    <select
                        x-model="statusFilter"
                        class="px-2.5 py-1.5 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:outline-hidden focus:border-accent-500"
                    >
                        <option value="">All Delivery Statuses</option>
                        <option value="in_warehouse">In Warehouse</option>
                        <option value="assigned">Assigned</option>
                        <option value="out_for_delivery">Out for Delivery</option>
                        <option value="delivered">Delivered</option>
                        <option value="returned">Returned</option>
                    </select>

                    <!-- Payment Status Filter -->
                    <select
                        x-model="paymentFilter"
                        class="px-2.5 py-1.5 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:outline-hidden focus:border-accent-500"
                    >
                        <option value="">All Payment Statuses</option>
                        <option value="unpaid">Unpaid</option>
                        <option value="partial">Partial</option>
                        <option value="paid">Paid</option>
                    </select>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto min-h-[480px] pb-36">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="p-3 w-10 text-center">
                                <input
                                    type="checkbox"
                                    @change="toggleSelectAll($event)"
                                    :checked="isAllSelected()"
                                    class="rounded border-slate-300 dark:border-slate-700 text-accent-500 focus:ring-accent-500"
                                />
                            </th>
                            <th class="py-3 px-3">Bilty #</th>
                            <th class="py-3 px-3">Customer</th>
                            <th class="py-3 px-3">Sender</th>
                            <th class="py-3 px-3 text-center">Qty</th>
                            <th class="py-3 px-3">Product</th>
                            <th class="py-3 px-3 text-right">L. Total</th>
                            <th class="py-3 px-3 text-right">L (Labour)</th>
                            <th class="py-3 px-3 text-right">S (Service)</th>
                            <th class="py-3 px-3 text-right">Total Net</th>
                            <th class="py-3 px-3 text-right">Paid / Due</th>
                            <th class="py-3 px-3">Delivery Boy</th>
                            <th class="py-3 px-3 text-center">Status</th>
                            <th class="py-3 px-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 text-slate-700 dark:text-slate-300">
                        <template x-for="item in filteredBilties" :key="item.code">
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                                <!-- Checkbox -->
                                <td class="p-3 text-center">
                                    <input
                                        type="checkbox"
                                        :value="item.code"
                                        x-model="selectedIds"
                                        class="rounded border-slate-300 dark:border-slate-700 text-accent-500 focus:ring-accent-500"
                                    />
                                </td>

                                <!-- 1. Bilty Number -->
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <div class="font-bold font-mono text-sm text-slate-900 dark:text-slate-100">
                                            <a :href="window.appUrl('bilties/' + item.code)" class="hover:text-accent-500 hover:underline" title="View Dedicated Bilty Details">
                                                #<span x-text="item.manual_bilty_no"></span>
                                            </a>
                                        </div>
                                        <template x-if="item.print_count > 0 || item.is_printed">
                                            <span
                                                class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[9.5px] font-mono font-semibold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20"
                                                :title="'Printed ' + item.print_count + ' time(s)'"
                                            >
                                                <i class="ri-printer-line text-[10px]"></i>
                                                <span x-text="item.print_count + 'x'"></span>
                                            </span>
                                        </template>
                                    </div>
                                    <template x-if="item.siblings && item.siblings.length > 0">
                                        <div class="mt-1">
                                            <span
                                                class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9.5px] font-semibold bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 cursor-help"
                                                :title="'Multi-Truck Split Consignment:\n' + item.siblings.map(s => '• ' + s.received_packages + ' pkgs on Truck ' + s.truck_no + ' (Voucher #' + s.challan_no + ' on ' + s.arrival_date + ') — ' + formatStatus(s.delivery_status)).join('\n')"
                                            >
                                                <i class="ri-git-merge-line text-[10px]"></i>
                                                <span x-text="(item.siblings.length + 1) + ' Trucks Split'"></span>
                                            </span>
                                        </div>
                                    </template>
                                </td>

                                <!-- 2. Customer (Receiver Name + Phone) -->
                                <td class="py-3 px-3 max-w-xs font-urdu" dir="auto">
                                    <div class="font-semibold text-slate-900 dark:text-slate-100 truncate" x-text="item.receiver_name"></div>
                                    <template x-if="item.receiver_phone">
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="text-[10px] font-mono text-slate-400" x-text="item.receiver_phone"></span>
                                            <a
                                                :href="getWhatsAppUrl(item)"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex items-center justify-center p-0.5 rounded hover:bg-emerald-50 dark:hover:bg-emerald-950/40 text-emerald-500 transition-colors cursor-pointer"
                                                title="Send WhatsApp Alert to Customer"
                                            >
                                                <i class="ri-whatsapp-line text-emerald-500 text-sm"></i>
                                            </a>
                                        </div>
                                    </template>
                                </td>

                                <!-- 3. Sender Name -->
                                <td class="py-3 px-3 max-w-xs font-urdu" dir="auto">
                                    <div class="text-xs text-slate-600 dark:text-slate-400 truncate" x-text="item.sender_name || '—'"></div>
                                </td>

                                <!-- 4. Qty (Packages) -->
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    <div class="font-bold text-slate-900 dark:text-slate-100 text-xs">
                                        <span x-text="item.received_packages"></span>
                                        <span class="text-slate-400 font-normal">/</span>
                                        <span class="text-slate-500 font-normal" x-text="item.booked_packages"></span>
                                    </div>
                                    <template x-if="item.shortage_packages > 0">
                                        <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20 mt-0.5">
                                            -<span x-text="item.shortage_packages"></span> Short
                                        </span>
                                    </template>
                                </td>

                                <!-- 5. Product (Cargo Item) -->
                                <td class="py-3 px-3 max-w-xs font-urdu" dir="auto">
                                    <div class="text-slate-900 dark:text-slate-100 truncate font-medium" x-text="item.item_name"></div>
                                    <template x-if="item.weight">
                                        <div class="text-[10px] font-mono text-slate-400" x-text="item.weight"></div>
                                    </template>
                                </td>

                                <!-- 6. L. Total (Total Freight) -->
                                <td class="py-2.5 px-3 text-right font-mono text-slate-700 dark:text-slate-300">
                                    <template x-if="item.is_pp">
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                            <span x-text="formatNumber(item.freight_amount)"></span>
                                            <span class="text-[9px] font-black uppercase">PP</span>
                                        </span>
                                    </template>
                                    <template x-if="!item.is_pp">
                                        <span x-text="formatNumber(item.freight_amount)"></span>
                                    </template>
                                </td>

                                <!-- 7. L (Labour Amount) -->
                                <td class="py-2.5 px-3 text-right font-mono text-slate-700 dark:text-slate-300">
                                    <span x-text="formatNumber(item.labour_amount)"></span>
                                </td>

                                <!-- 8. S (Service Charges) -->
                                <td class="py-2.5 px-3 text-right font-mono text-slate-700 dark:text-slate-300">
                                    <span x-text="formatNumber(item.other_charges)"></span>
                                </td>

                                <!-- 9. Total Net Amount -->
                                <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap">
                                    <div class="font-bold text-slate-900 dark:text-slate-100 text-xs">
                                        Rs <span x-text="formatNumber(item.net_amount)"></span>
                                    </div>
                                </td>

                                <!-- 10. Paid / Balance -->
                                <td class="py-3 px-3 text-right font-mono whitespace-nowrap">
                                    <div class="text-emerald-600 dark:text-emerald-400 text-[11px] font-medium">
                                        Paid: Rs <span x-text="formatNumber(item.paid_amount)"></span>
                                    </div>
                                    <div class="text-slate-900 dark:text-slate-100 font-semibold" :class="item.balance_amount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400'">
                                        Due: Rs <span x-text="formatNumber(item.balance_amount)"></span>
                                    </div>
                                </td>

                                <!-- 11. Local Delivery Boy -->
                                <td class="py-3 px-3 text-xs">
                                    <template x-if="item.staff_assigned && item.staff_assigned.length > 0">
                                        <div class="text-sky-600 dark:text-sky-400 flex items-center gap-1 font-medium">
                                            <i class="ri-user-line text-[11px]"></i>
                                            <span x-text="item.staff_assigned.join(', ')"></span>
                                        </div>
                                    </template>
                                    <template x-if="!item.staff_assigned || item.staff_assigned.length === 0">
                                        <span class="text-slate-400 italic text-[11px]">Unassigned</span>
                                    </template>
                                </td>

                                <!-- 12. Combined Status Badge -->
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <div class="flex flex-col items-center gap-1">
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium border"
                                            :class="{
                                                'bg-slate-500/10 text-slate-600 dark:text-slate-400 border-slate-500/20': item.delivery_status === 'in_warehouse',
                                                'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20': item.delivery_status === 'assigned',
                                                'bg-sky-500/10 text-sky-600 dark:text-sky-400 border-sky-500/20': item.delivery_status === 'out_for_delivery',
                                                'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20': item.delivery_status === 'delivered',
                                                'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20': item.delivery_status === 'returned'
                                            }"
                                            x-text="formatStatus(item.delivery_status)"
                                        ></span>

                                        <button
                                            type="button"
                                            @click="openHistoryModal(item)"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border transition hover:opacity-80"
                                            :class="{
                                                'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20': item.payment_status === 'unpaid',
                                                'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20': item.payment_status === 'partial',
                                                'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20': item.payment_status === 'paid'
                                            }"
                                            title="Click to view installment history"
                                        >
                                            <span x-text="item.payment_status.toUpperCase()"></span>
                                        </button>
                                    </div>
                                </td>

                                <!-- 13. Actions (Vertical 3-Dot Dropdown & Quick Actions) -->
                                <td class="py-3 px-3 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <template x-if="item.receiver_phone">
                                            <a
                                                :href="getWhatsAppUrl(item)"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="w-8 h-8 rounded-lg border border-emerald-500/30 bg-emerald-500/10 hover:bg-emerald-500/20 flex items-center justify-center text-emerald-600 dark:text-emerald-400 transition-colors cursor-pointer"
                                                title="Send WhatsApp Alert to Customer"
                                            >
                                                <i class="ri-whatsapp-line text-emerald-500 text-base"></i>
                                            </a>
                                        </template>

                                        <div
                                            x-data="{
                                                open: false,
                                                openUp: false,
                                                checkPos() {
                                                    const rect = $el.getBoundingClientRect();
                                                    this.openUp = (window.innerHeight - rect.bottom) < 260;
                                                }
                                            }"
                                            class="relative inline-block text-left"
                                        >
                                            <button
                                                type="button"
                                                @click="checkPos(); open = !open"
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
                                                class="absolute right-0 w-52 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xl py-1.5 z-50 text-xs text-left"
                                                style="display: none;"
                                            >
                                                <!-- View Bilty -->
                                                <a
                                                    :href="window.appUrl('bilties/' + item.code)"
                                                    class="flex items-center gap-2 px-3 py-2 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
                                                >
                                                    <i class="ri-eye-line text-sm text-slate-400"></i>
                                                    <span>View Bilty</span>
                                                </a>

                                                <!-- Print Bilty / Re-print (A4 - 4 slips per page) -->
                                                <template x-if="item.print_count > 0 || item.is_printed">
                                                    <button
                                                        type="button"
                                                        @click="open = false; window.openPrintModal(window.appUrl('print/bilty/a4/' + item.code), 'Bilty #' + (item.manual_bilty_no || item.code))"
                                                        class="w-full flex items-center justify-between px-3 py-2 text-amber-600 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/30 transition-colors text-left cursor-pointer"
                                                        :title="'Already printed ' + item.print_count + ' time(s)'"
                                                    >
                                                        <div class="flex items-center gap-2">
                                                            <i class="ri-history-line text-sm"></i>
                                                            <span>Re-print</span>
                                                        </div>
                                                        <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-amber-500/10 border border-amber-500/20 font-semibold" x-text="item.print_count + 'x'"></span>
                                                    </button>
                                                </template>
                                                <template x-if="!item.print_count && !item.is_printed">
                                                    <button
                                                        type="button"
                                                        @click="open = false; window.openPrintModal(window.appUrl('print/bilty/a4/' + item.code), 'Bilty #' + (item.manual_bilty_no || item.code))"
                                                        class="w-full flex items-center gap-2 px-3 py-2 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 transition-colors text-left cursor-pointer"
                                                    >
                                                        <i class="ri-printer-line text-sm"></i>
                                                        <span>Print Bilty</span>
                                                    </button>
                                                </template>

                                                <!-- Send WhatsApp Alert -->
                                                <template x-if="item.receiver_phone">
                                                    <a
                                                        :href="getWhatsAppUrl(item)"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="flex items-center gap-2 px-3 py-2 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 transition-colors"
                                                        title="Send WhatsApp Alert to Customer"
                                                    >
                                                        <i class="ri-whatsapp-line text-sm text-emerald-500"></i>
                                                        <span>Send WhatsApp Alert</span>
                                                    </a>
                                                </template>

                                            <!-- Logistics Workflow Actions -->
                                            <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>

                                            <!-- Stage 1: In Warehouse -->
                                            <template x-if="item.delivery_status === 'in_warehouse'">
                                                <div>
                                                    <button
                                                        type="button"
                                                        @click="openAssignModal(item); open = false"
                                                        class="w-full flex items-center gap-2 px-3 py-2 text-accent-600 dark:text-accent-400 hover:bg-accent-50 dark:hover:bg-accent-950/30 transition-colors text-left cursor-pointer"
                                                    >
                                                        <i class="ri-user-shared-line text-sm"></i>
                                                        <span>Assign Delivery Boy</span>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="quickDeliver(item); open = false"
                                                        class="w-full flex items-center gap-2 px-3 py-2 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors text-left cursor-pointer"
                                                    >
                                                        <i class="ri-checkbox-circle-line text-sm text-emerald-600"></i>
                                                        <span>Counter Deliver</span>
                                                    </button>
                                                </div>
                                            </template>

                                            <!-- Stage 2: Out For Delivery / Assigned -->
                                            <template x-if="item.delivery_status === 'out_for_delivery' || item.delivery_status === 'assigned'">
                                                <div>
                                                    <button
                                                        type="button"
                                                        @click="quickDeliver(item); open = false"
                                                        class="w-full flex items-center gap-2 px-3 py-2 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 transition-colors text-left font-semibold cursor-pointer"
                                                    >
                                                        <i class="ri-check-line text-sm"></i>
                                                        <span>Mark Delivered</span>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="openAssignModal(item); open = false"
                                                        class="w-full flex items-center gap-2 px-3 py-2 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors text-left cursor-pointer"
                                                    >
                                                        <i class="ri-user-shared-line text-sm text-slate-400"></i>
                                                        <span>Re-assign Staff</span>
                                                    </button>
                                                </div>
                                            </template>

                                            <!-- Payment Collection (If Due > 0) -->
                                            <template x-if="item.balance_amount > 0">
                                                <button
                                                    type="button"
                                                    @click="openPaymentModal(item); open = false"
                                                    class="w-full flex items-center gap-2 px-3 py-2 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors text-left cursor-pointer font-medium"
                                                >
                                                    <i class="ri-hand-coin-line text-sm"></i>
                                                    <span>Receive Due: Rs <span x-text="formatNumber(item.balance_amount)"></span></span>
                                                </button>
                                            </template>

                                            <!-- Installment / Payment History -->
                                            <button
                                                type="button"
                                                @click="openHistoryModal(item); open = false"
                                                class="w-full flex items-center gap-2 px-3 py-2 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors text-left cursor-pointer"
                                            >
                                                <i class="ri-history-line text-sm text-slate-400"></i>
                                                <span>Payment History</span>
                                            </button>

                                            <!-- Edit Bilty (Admin Only) -->
                                            @if (auth()->user()?->isAdmin())
                                                <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                                                <a
                                                    :href="window.appUrl('bilties/' + item.code + '/edit')"
                                                    class="flex items-center gap-2 px-3 py-2 text-accent-600 dark:text-accent-400 hover:bg-accent-50 dark:hover:bg-accent-950/30 transition-colors"
                                                >
                                                    <i class="ri-edit-line text-sm"></i>
                                                    <span>Edit Consignment</span>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <template x-if="filteredBilties.length === 0">
                            <tr>
                                <td colspan="14" class="py-8 text-center text-slate-400">
                                    No bilties match the current filter.
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== MODAL 1: SINGLE STAFF ASSIGNMENT ==================== -->
        <template x-teleport="body">
            <div
                x-show="assignModalOpen"
                x-cloak
                class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
            >
                <div
                    @click.outside="assignModalOpen = false"
                    class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 max-w-md w-full shadow-2xl space-y-4 my-auto relative"
                >
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Assign Delivery Staff</h3>
                            <p class="text-xs text-slate-500 font-mono" x-text="activeItem ? `Bilty #${activeItem.manual_bilty_no}` : ''"></p>
                        </div>
                        <button type="button" @click="assignModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                            <i class="ri-close-line text-lg"></i>
                        </button>
                    </div>

                    <form @submit.prevent="submitSingleAssign()">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Select Delivery Boy(s) <span class="text-rose-500">*</span>
                                </label>
                                <div class="mb-2">
                                    <x-searchable-select
                                        name="single_assign_staff"
                                        :options="$staffOptions"
                                        placeholder="Search delivery staff..."
                                        @change="
                                            const val = parseInt($event.target.value, 10);
                                            if (val && !selectedStaffIds.includes(val)) {
                                                selectedStaffIds.push(val);
                                            }
                                        "
                                    />
                                </div>
                                <div class="space-y-1.5 max-h-40 overflow-y-auto border border-slate-200 dark:border-slate-700 rounded-lg p-2 bg-slate-50 dark:bg-slate-800">
                                    <template x-for="staff in deliveryStaff" :key="staff.id">
                                        <label class="flex items-center gap-2 p-1.5 rounded hover:bg-slate-100 dark:hover:bg-slate-700 cursor-pointer text-xs">
                                            <input
                                                type="checkbox"
                                                :value="staff.id"
                                                x-model="selectedStaffIds"
                                                class="rounded border-slate-300 text-accent-500 focus:ring-accent-500"
                                            />
                                            <span class="font-medium text-slate-800 dark:text-slate-200" x-text="staff.name"></span>
                                            <span class="text-slate-400 text-[10px]" x-text="`(${staff.vehicle})`"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                    Dispatch Notes (Optional)
                                </label>
                                <input
                                    type="text"
                                    x-model="assignmentNotes"
                                    placeholder="e.g. Deliver before 4 PM"
                                    class="w-full text-xs px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:outline-hidden focus:border-accent-500"
                                />
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                                <button
                                    type="button"
                                    @click="assignModalOpen = false"
                                    class="px-3 py-1.5 text-xs text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    :disabled="selectedStaffIds.length === 0 || isSubmitting"
                                    class="px-4 py-1.5 text-xs font-semibold text-white bg-accent-500 hover:bg-accent-600 rounded-lg transition disabled:opacity-50"
                                >
                                    <span x-show="!isSubmitting">Confirm Assignment</span>
                                    <span x-show="isSubmitting">Saving...</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- ==================== MODAL 2: BULK STAFF ASSIGNMENT ==================== -->
        <template x-teleport="body">
            <div
                x-show="bulkAssignModalOpen"
                x-cloak
                class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
            >
                <div
                    @click.outside="bulkAssignModalOpen = false"
                    class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 max-w-md w-full shadow-2xl space-y-4 my-auto relative"
                >
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Bulk Assign Delivery Staff</h3>
                            <p class="text-xs text-slate-500">
                                Assigning <span class="font-bold text-accent-500" x-text="selectedIds.length"></span> Consignments to Run Sheet
                            </p>
                        </div>
                        <button type="button" @click="bulkAssignModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                            <i class="ri-close-line text-lg"></i>
                        </button>
                    </div>

                    <form @submit.prevent="submitBulkAssign()">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1.5">
                                    Select Delivery Boy(s) <span class="text-rose-500">*</span>
                                </label>
                                <div class="mb-2">
                                    <x-searchable-select
                                        name="bulk_assign_staff"
                                        :options="$staffOptions"
                                        placeholder="Search delivery staff..."
                                        @change="
                                            const val = parseInt($event.target.value, 10);
                                            if (val && !selectedStaffIds.includes(val)) {
                                                selectedStaffIds.push(val);
                                            }
                                        "
                                    />
                                </div>
                                <div class="space-y-1.5 max-h-40 overflow-y-auto border border-slate-200 dark:border-slate-700 rounded-lg p-2 bg-slate-50 dark:bg-slate-800">
                                    <template x-for="staff in deliveryStaff" :key="staff.id">
                                        <label class="flex items-center gap-2 p-1.5 rounded hover:bg-slate-100 dark:hover:bg-slate-700 cursor-pointer text-xs">
                                            <input
                                                type="checkbox"
                                                :value="staff.id"
                                                x-model="selectedStaffIds"
                                                class="rounded border-slate-300 text-accent-500 focus:ring-accent-500"
                                            />
                                            <span class="font-medium text-slate-800 dark:text-slate-200" x-text="staff.name"></span>
                                            <span class="text-slate-400 text-[10px]" x-text="`(${staff.vehicle})`"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                    Run Sheet Notes
                                </label>
                                <input
                                    type="text"
                                    x-model="assignmentNotes"
                                    placeholder="e.g. Lahore Manifest Morning Run Sheet"
                                    class="w-full text-xs px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:outline-hidden focus:border-accent-500"
                                />
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                                <button
                                    type="button"
                                    @click="bulkAssignModalOpen = false"
                                    class="px-3 py-1.5 text-xs text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    :disabled="selectedStaffIds.length === 0 || isSubmitting"
                                    class="px-4 py-1.5 text-xs font-semibold text-white bg-accent-500 hover:bg-accent-600 rounded-lg transition disabled:opacity-50"
                                >
                                    <span x-show="!isSubmitting">Dispatch & Print Run Sheet</span>
                                    <span x-show="isSubmitting">Processing...</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- ==================== MODAL 3: CASHIER PAYMENT ==================== -->
        <template x-teleport="body">
            <div
                x-show="paymentModalOpen"
                x-cloak
                class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
            >
                <div
                    @click.outside="paymentModalOpen = false"
                    class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 max-w-md w-full shadow-2xl space-y-4 my-auto relative"
                >
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Cashier Receive Payment</h3>
                            <p class="text-xs text-slate-500" x-text="activeItem ? `Bilty #${activeItem.manual_bilty_no} • ${activeItem.receiver_name}` : ''"></p>
                        </div>
                        <button type="button" @click="paymentModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                            <i class="ri-close-line text-lg"></i>
                        </button>
                    </div>

                    <!-- Financial Balance Overview Box -->
                    <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700/80 space-y-2">
                        <div class="grid grid-cols-3 gap-2 text-center text-xs">
                            <div>
                                <span class="text-[10px] uppercase text-slate-400 block font-medium">Net Total</span>
                                <span class="font-bold text-slate-800 dark:text-slate-200 font-mono">
                                    Rs <span x-text="formatNumber(activeItem?.net_amount || 0)"></span>
                                </span>
                            </div>
                            <div>
                                <span class="text-[10px] uppercase text-slate-400 block font-medium">Already Paid</span>
                                <span class="font-bold text-emerald-600 dark:text-emerald-400 font-mono">
                                    Rs <span x-text="formatNumber(activeItem?.paid_amount || 0)"></span>
                                </span>
                            </div>
                            <div>
                                <span class="text-[10px] uppercase text-slate-400 block font-medium">Due Balance</span>
                                <span class="font-bold text-rose-600 dark:text-rose-400 font-mono">
                                    Rs <span x-text="formatNumber(activeItem?.balance_amount || 0)"></span>
                                </span>
                            </div>
                        </div>
                        <div class="text-[10px] text-slate-500 dark:text-slate-400 border-t border-slate-200 dark:border-slate-700 pt-1.5 flex justify-between font-mono">
                            <span>Lahore: Rs <span x-text="formatNumber(activeItem?.freight_amount || 0)"></span></span>
                            <span>Labour: Rs <span x-text="formatNumber(activeItem?.labour_amount || 0)"></span></span>
                            <span>Local: Rs <span x-text="formatNumber(activeItem?.other_charges || 0)"></span></span>
                        </div>
                    </div>

                    <form @submit.prevent="submitPayment()">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                    Installment Amount (Rs) <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    :max="activeItem ? activeItem.balance_amount : 1"
                                    x-model="paymentAmount"
                                    required
                                    class="w-full text-sm font-mono px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:outline-hidden focus:border-accent-500"
                                />
                                <p class="text-[11px] text-slate-400 mt-1">
                                    Max allowed: Rs <span x-text="formatNumber(activeItem?.balance_amount || 0)"></span>
                                </p>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                        Payment Method <span class="text-rose-500">*</span>
                                    </label>
                                    <select
                                        x-model="paymentMethod"
                                        required
                                        class="w-full text-xs px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:outline-hidden focus:border-accent-500"
                                    >
                                        <option value="cash">Cash</option>
                                        <option value="bank_transfer">Bank Transfer</option>
                                        <option value="cheque">Cheque</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                        Collected By Staff
                                    </label>
                                    <x-searchable-select
                                        name="payment_staff_id"
                                        :options="$paymentStaffOptions"
                                        x-model="paymentStaffId"
                                        placeholder="Office / Direct Cashier"
                                    />
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                    Transaction Ref / Receipt No
                                </label>
                                <input
                                    type="text"
                                    x-model="paymentTransactionRef"
                                    placeholder="e.g. Online Trx #9921 or Cheque #8812"
                                    class="w-full text-xs px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:outline-hidden focus:border-accent-500"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                    Notes
                                </label>
                                <input
                                    type="text"
                                    x-model="paymentNotes"
                                    placeholder="e.g. Received partial cash at warehouse counter"
                                    class="w-full text-xs px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:outline-hidden focus:border-accent-500"
                                />
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                                <button
                                    type="button"
                                    @click="paymentModalOpen = false"
                                    class="px-3 py-1.5 text-xs text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    :disabled="paymentAmount <= 0 || isSubmitting"
                                    class="px-4 py-1.5 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition disabled:opacity-50 flex items-center gap-1.5"
                                >
                                    <i class="ri-check-line text-sm" x-show="!isSubmitting"></i>
                                    <span x-show="!isSubmitting">Record Payment</span>
                                    <span x-show="isSubmitting">Recording...</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- ==================== MODAL 4: PAYMENT HISTORY ==================== -->
        <template x-teleport="body">
            <div
                x-show="historyModalOpen"
                x-cloak
                class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
            >
                <div
                    @click.outside="historyModalOpen = false"
                    class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 max-w-lg w-full shadow-2xl space-y-4 my-auto relative"
                >
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Payment Installment History</h3>
                            <p class="text-xs text-slate-500 font-mono" x-text="activeItem ? `Bilty #${activeItem.manual_bilty_no}` : ''"></p>
                        </div>
                        <button type="button" @click="historyModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                            <i class="ri-close-line text-lg"></i>
                        </button>
                    </div>

                    <div class="space-y-3">
                        <template x-if="isLoadingHistory">
                            <div class="py-8 text-center text-slate-400">
                                <i class="ri-loader-4-line text-2xl animate-spin inline-block mb-1"></i>
                                <p class="text-xs">Loading payment transactions...</p>
                            </div>
                        </template>

                        <template x-if="!isLoadingHistory && historyPayments.length === 0">
                            <div class="py-8 text-center text-slate-400">
                                <i class="ri-money-dollar-circle-line text-3xl block mb-1 opacity-60"></i>
                                <p class="text-xs">No installment payments recorded yet.</p>
                            </div>
                        </template>

                        <template x-if="!isLoadingHistory && historyPayments.length > 0">
                            <div class="max-h-60 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 border border-slate-200 dark:border-slate-800 rounded-lg">
                                <template x-for="p in historyPayments" :key="p.id">
                                    <div class="p-3 flex items-center justify-between text-xs">
                                        <div>
                                            <div class="flex items-center gap-1.5 font-bold text-slate-900 dark:text-slate-100 font-mono">
                                                <span class="text-emerald-600 dark:text-emerald-400">Rs <span x-text="formatNumber(p.amount)"></span></span>
                                                <span class="text-slate-400">•</span>
                                                <span class="text-slate-500 font-normal uppercase text-[10px]" x-text="p.payment_method"></span>
                                            </div>
                                            <div class="text-[11px] text-slate-500 mt-0.5">
                                                <span x-text="p.payment_date"></span> • Collected by: <span class="font-medium text-slate-700 dark:text-slate-300" x-text="p.delivery_boy"></span>
                                            </div>
                                            <template x-if="p.transaction_ref && p.transaction_ref !== '—'">
                                                <div class="text-[10px] text-slate-400">Ref: <span x-text="p.transaction_ref"></span></div>
                                            </template>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-[10px] font-mono text-slate-400" x-text="p.code"></span>
                                            <div class="text-[10px] text-slate-500">By: <span x-text="p.cashier"></span></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <div class="flex items-center justify-end pt-2 border-t border-slate-100 dark:border-slate-800">
                            <button
                                type="button"
                                @click="historyModalOpen = false"
                                class="px-3 py-1.5 text-xs text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition"
                            >
                                Close
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </template>


    </div>

    <!-- Alpine.js Operations Controller Component -->
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('manifestOperations', (config) => ({
                bilties: config.bilties || [],
                deliveryStaff: config.deliveryStaff || [],
                manifestCode: config.manifestCode,
                selectedIds: [],
                searchQuery: '',
                statusFilter: '',
                paymentFilter: '',

                // Modal state
                assignModalOpen: false,
                bulkAssignModalOpen: false,
                paymentModalOpen: false,
                historyModalOpen: false,
                isSubmitting: false,
                isLoadingHistory: false,

                // Active targets
                activeItem: null,
                selectedStaffIds: [],
                assignmentStatus: 'out_for_delivery',
                assignmentNotes: '',

                // Payment form fields
                paymentAmount: 0,
                paymentMethod: 'cash',
                paymentStaffId: '',
                paymentTransactionRef: '',
                paymentNotes: '',
                historyPayments: [],

                get filteredBilties() {
                    return this.bilties.filter(item => {
                        const q = this.searchQuery.toLowerCase().trim();
                        const matchesSearch = !q ||
                            (item.code && item.code.toLowerCase().includes(q)) ||
                            (item.manual_bilty_no && item.manual_bilty_no.toLowerCase().includes(q)) ||
                            (item.receiver_name && item.receiver_name.toLowerCase().includes(q)) ||
                            (item.item_name && item.item_name.toLowerCase().includes(q));

                        const matchesStatus = !this.statusFilter || item.delivery_status === this.statusFilter;
                        const matchesPayment = !this.paymentFilter || item.payment_status === this.paymentFilter;

                        return matchesSearch && matchesStatus && matchesPayment;
                    });
                },

                findRawBilty(code) {
                    return this.bilties.find(b => b.code === code);
                },

                toggleSelectAll(e) {
                    if (e.target.checked) {
                        this.selectedIds = this.filteredBilties.map(b => b.code);
                    } else {
                        this.selectedIds = [];
                    }
                },

                isAllSelected() {
                    return this.filteredBilties.length > 0 &&
                        this.filteredBilties.every(b => this.selectedIds.includes(b.code));
                },

                clearSelection() {
                    this.selectedIds = [];
                },

                printSelectedBilties() {
                    if (this.selectedIds.length === 0) return;
                    const url = (typeof window.appUrl === 'function' ? window.appUrl('print/bilties/a4') : '/print/bilties/a4') + '?codes=' + encodeURIComponent(this.selectedIds.join(','));
                    window.openPrintModal(url, 'Selected Bilties (' + this.selectedIds.length + ')');
                },

                openAssignModal(item) {
                    this.activeItem = item;
                    this.selectedStaffIds = [];
                    this.assignmentStatus = 'out_for_delivery';
                    this.assignmentNotes = '';
                    this.assignModalOpen = true;
                },

                openBulkAssignModal() {
                    if (this.selectedIds.length === 0) return;
                    this.selectedStaffIds = [];
                    this.assignmentStatus = 'out_for_delivery';
                    this.assignmentNotes = '';
                    this.bulkAssignModalOpen = true;
                },

                openPaymentModal(item) {
                    this.activeItem = item;
                    if (item.balance_amount <= 0) {
                        this.openHistoryModal(item);
                        return;
                    }
                    this.paymentAmount = item.balance_amount;
                    this.paymentMethod = 'cash';
                    this.paymentStaffId = '';
                    this.paymentTransactionRef = '';
                    this.paymentNotes = '';
                    this.paymentModalOpen = true;
                },

                async openHistoryModal(item) {
                    this.activeItem = item;
                    this.historyPayments = [];
                    this.isLoadingHistory = true;
                    this.historyModalOpen = true;

                    try {
                        const historyUrl = typeof window.appUrl === 'function' ? window.appUrl(`payments/bilties/${item.code}/history`) : `/payments/bilties/${item.code}/history`;
                        const res = await fetch(historyUrl, {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await res.json();
                        if (data.status && data.data) {
                            this.historyPayments = data.data.payments || [];
                        }
                    } catch (err) {
                        console.error('Failed to load payment history:', err);
                    } finally {
                        this.isLoadingHistory = false;
                    }
                },

                async submitSingleAssign() {
                    if (!this.activeItem || this.selectedStaffIds.length === 0) return;
                    this.isSubmitting = true;

                    try {
                        const assignUrl = typeof window.appUrl === 'function' ? window.appUrl(`delivery-assignments/bilties/${this.activeItem.code}`) : `/delivery-assignments/bilties/${this.activeItem.code}`;
                        const res = await fetch(assignUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            },
                            body: JSON.stringify({
                                staff_ids: this.selectedStaffIds,
                                delivery_status: 'out_for_delivery',
                                notes: this.assignmentNotes,
                            }),
                        });

                        const result = await res.json();
                        if (result.status) {
                            this.activeItem.delivery_status = 'out_for_delivery';
                            const staffNames = this.deliveryStaff
                                .filter(s => this.selectedStaffIds.includes(s.id))
                                .map(s => s.name);
                            this.activeItem.staff_assigned = staffNames;

                            if (window.toast) {
                                window.toast.success(result.message);
                            }
                            this.assignModalOpen = false;
                        } else {
                            if (window.toast) {
                                window.toast.error(result.message || 'Assignment failed');
                            }
                        }
                    } catch (err) {
                        console.error(err);
                        if (window.toast) {
                            window.toast.error('An error occurred while saving assignment.');
                        }
                    } finally {
                        this.isSubmitting = false;
                    }
                },

                async submitBulkAssign() {
                    if (this.selectedIds.length === 0 || this.selectedStaffIds.length === 0) return;
                    this.isSubmitting = true;

                    try {
                        const bulkUrl = typeof window.appUrl === 'function' ? window.appUrl('delivery-assignments/bulk') : `/delivery-assignments/bulk`;
                        const res = await fetch(bulkUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            },
                            body: JSON.stringify({
                                bilty_codes: this.selectedIds,
                                staff_ids: this.selectedStaffIds,
                                delivery_status: 'out_for_delivery',
                                notes: this.assignmentNotes,
                            }),
                        });

                        const result = await res.json();
                        if (result.status) {
                            const staffNames = this.deliveryStaff
                                .filter(s => this.selectedStaffIds.includes(s.id))
                                .map(s => s.name);

                            this.bilties.forEach(b => {
                                if (this.selectedIds.includes(b.code)) {
                                    b.delivery_status = 'out_for_delivery';
                                    b.staff_assigned = staffNames;
                                }
                            });

                            if (window.toast) {
                                window.toast.success(result.message);
                            }

                            this.bulkAssignModalOpen = false;
                            this.selectedIds = [];

                            if (result.data?.run_sheet_url) {
                                window.openPrintModal(result.data.run_sheet_url, 'Delivery Run Sheet');
                            }
                        } else {
                            if (window.toast) {
                                window.toast.error(result.message || 'Bulk assignment failed');
                            }
                        }
                    } catch (err) {
                        console.error(err);
                        if (window.toast) {
                            window.toast.error('An error occurred during bulk assignment.');
                        }
                    } finally {
                        this.isSubmitting = false;
                    }
                },

                async bulkUpdateStatus(newStatus) {
                    if (this.selectedIds.length === 0) return;
                    const label = newStatus.replace(/_/g, ' ');
                    if (!confirm(`Update status of ${this.selectedIds.length} consignment(s) to "${label}"?`)) return;

                    this.isSubmitting = true;
                    try {
                        const bulkUrl = typeof window.appUrl === 'function' ? window.appUrl('bilties/bulk-status') : '/bilties/bulk-status';
                        const res = await fetch(bulkUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            },
                            body: JSON.stringify({
                                bilty_ids: this.selectedIds,
                                status: newStatus,
                            }),
                        });

                        const result = await res.json();
                        if (result.status) {
                            this.bilties.forEach(b => {
                                if (this.selectedIds.includes(b.code) || this.selectedIds.includes(b.id)) {
                                    b.delivery_status = newStatus;
                                }
                            });

                            if (window.toast) {
                                window.toast.success(result.message);
                            }
                            this.selectedIds = [];
                        } else {
                            if (window.toast) {
                                window.toast.error(result.message || 'Bulk status update failed.');
                            }
                        }
                    } catch (err) {
                        console.error(err);
                        if (window.toast) {
                            window.toast.error('An error occurred during bulk status update.');
                        }
                    } finally {
                        this.isSubmitting = false;
                    }
                },

                async submitPayment() {
                    if (!this.activeItem) return;
                    const amount = Number(this.paymentAmount);
                    const maxBalance = Number(this.activeItem.balance_amount || 0);

                    if (amount <= 0 || isNaN(amount)) {
                        const msg = 'Payment amount must be greater than zero.';
                        if (window.toast) window.toast.error(msg);
                        else if (window.notify) window.notify('error', msg);
                        return;
                    }

                    if (amount > maxBalance) {
                        const msg = `Payment amount cannot exceed outstanding balance of Rs ${this.formatNumber(maxBalance)}.`;
                        if (window.toast) window.toast.error(msg);
                        else if (window.notify) window.notify('error', msg);
                        return;
                    }

                    this.isSubmitting = true;

                    try {
                        const paymentUrl = typeof window.appUrl === 'function' ? window.appUrl(`payments/bilties/${this.activeItem.code}`) : `/payments/bilties/${this.activeItem.code}`;
                        const res = await fetch(paymentUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            },
                            body: JSON.stringify({
                                amount: this.paymentAmount,
                                payment_method: this.paymentMethod,
                                delivery_staff_id: this.paymentStaffId || null,
                                transaction_ref: this.paymentTransactionRef,
                                notes: this.paymentNotes,
                            }),
                        });

                        const result = await res.json();
                        if (result.status && result.data) {
                            this.activeItem.paid_amount = result.data.bilty.paid_amount;
                            this.activeItem.balance_amount = result.data.bilty.balance_amount;
                            this.activeItem.payment_status = result.data.bilty.payment_status;

                            if (window.toast) {
                                window.toast.success(result.message);
                            }
                            this.paymentModalOpen = false;
                        } else {
                            if (window.toast) {
                                window.toast.error(result.message || 'Payment recording failed');
                            }
                        }
                    } catch (err) {
                        console.error(err);
                        if (window.toast) {
                            window.toast.error('An error occurred while saving payment.');
                        }
                    } finally {
                        this.isSubmitting = false;
                    }
                },

                async quickDeliver(item) {
                    if (!confirm(`Mark Bilty #${item.manual_bilty_no} as Delivered?`)) return;

                    try {
                        const deliverUrl = typeof window.appUrl === 'function' ? window.appUrl(`bilties/${item.code}/deliver`) : `/bilties/${item.code}/deliver`;
                        const res = await fetch(deliverUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            },
                        });

                        const result = await res.json();
                        if (result.status) {
                            item.delivery_status = 'delivered';
                            if (window.toast) {
                                window.toast.success(result.message);
                            }
                        }
                    } catch (err) {
                        console.error(err);
                    }
                },


                printManifest() {
                    const printUrl = typeof window.appUrl === 'function' ? window.appUrl(`print/truck-arrival/a4/${this.manifestCode}`) : `/print/truck-arrival/a4/${this.manifestCode}`;
                    window.openPrintModal(printUrl, 'Truck Challan #' + (this.manifestCode || ''));
                },

                printRunSheet() {
                    const printUrl = typeof window.appUrl === 'function' ? window.appUrl(`print/run-sheet/a4/${this.manifestCode}`) : `/print/run-sheet/a4/${this.manifestCode}`;
                    window.openPrintModal(printUrl, 'Run Sheet #' + (this.manifestCode || ''));
                },

                formatNumber(val) {
                    return Number(val || 0).toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                },

                formatStatus(status) {
                    if (!status) return '—';
                    return status.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                },

                cleanPhone(phone) {
                    if (!phone) return '';
                    let digits = String(phone).replace(/\D/g, '');
                    if (digits.startsWith('0092')) {
                        digits = digits.substring(2);
                    } else if (digits.startsWith('0')) {
                        digits = '92' + digits.substring(1);
                    } else if (!digits.startsWith('92')) {
                        digits = '92' + digits;
                    }
                    return digits;
                },

                getWhatsAppUrl(item) {
                    if (!item || !item.receiver_phone) return '#';
                    const phone = this.cleanPhone(item.receiver_phone);
                    if (!phone) return '#';

                    const biltyNo = item.manual_bilty_no || item.code || '';
                    const receiver = item.receiver_name || 'Customer';
                    const pkgs = item.received_packages || item.booked_packages || 1;
                    const itemDesc = item.item_name || 'Goods';
                    const net = this.formatNumber(item.net_amount);
                    const due = this.formatNumber(item.balance_amount);

                    const text = `*Demo Delivery Logistics*\nمحترم گاہک، آپ کا مال پہنچ چکا ہے۔\n\n*بلٹی نمبر:* #${biltyNo}\n*وصول کنندہ:* ${receiver}\n*تعداد:* ${pkgs} نَگ (${itemDesc})\n*کل کرایہ:* Rs. ${net}\n*کل واجب الادا:* Rs. ${due}\n\n*اڈا:* پرانا لاری اڈا، ڈسکہ`;

                    return `https://wa.me/${phone}?text=${encodeURIComponent(text)}`;
                }
            }));
        });
    </script>
</x-layouts.dashboard>
