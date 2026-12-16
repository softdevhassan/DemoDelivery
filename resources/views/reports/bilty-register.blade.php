<x-layouts.dashboard title="Bilty Register & Search">
    <x-slot:header>
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <span>Bilty Register & Consignment Archive</span>
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Centralized consignment database with multi-dimensional filtering, receipt & register printing, and Excel export.
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if (auth()->user()?->isAdmin())
                <button
                    type="button"
                    onclick="window.openPrint('{{ route('print.reports.bilty-register', request()->all()) }}', 'Print')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-medium text-xs transition cursor-pointer"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
            @endif
            <a
                href="{{ route('reports.bilty-register.export', request()->all()) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs transition"
            >
                <i class="ri-file-excel-2-line text-sm"></i>
                <span>Export to Excel (.xlsx)</span>
            </a>
        </div>
    </x-slot:header>

    <!-- Multi-Filter Card -->
    <div class="p-4 sm:p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
        <form method="GET" action="{{ route('reports.bilty-register') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-3">
                <!-- Date From -->
                <!-- Date From -->
                <div>
                    <label for="from_date" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">
                        Arrival Date From
                    </label>
                    <input
                        type="date"
                        id="from_date"
                        name="from_date"
                        value="{{ request('from_date', request('date_from')) }}"
                        class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-accent-500"
                    />
                </div>

                <!-- Date To -->
                <div>
                    <label for="to_date" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">
                        Arrival Date To
                    </label>
                    <input
                        type="date"
                        id="to_date"
                        name="to_date"
                        value="{{ request('to_date', request('date_to')) }}"
                        class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-accent-500"
                    />
                </div>

                <!-- Manual Bilty # Search -->
                <div>
                    <label for="manual_bilty_no" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">
                        Manual Bilty #
                    </label>
                    <input
                        type="text"
                        id="manual_bilty_no"
                        name="manual_bilty_no"
                        placeholder="e.g. 88412"
                        dir="auto"
                        value="{{ request('manual_bilty_no') }}"
                        class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-accent-500"
                    />
                </div>

                <!-- Inward Challan # Search -->
                <div>
                    <label for="challan_no" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">
                        Inward Challan #
                    </label>
                    <input
                        type="text"
                        id="challan_no"
                        name="challan_no"
                        placeholder="e.g. CH-88412"
                        dir="auto"
                        value="{{ request('challan_no') }}"
                        class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-accent-500"
                    />
                </div>

                <!-- Truck -->
                <div>
                    <label for="truck_id" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">
                        Truck Fleet #
                    </label>
                    <x-searchable-select
                        id="truck_id"
                        name="truck_id"
                        size="sm"
                        :options="collect($trucks)->map(fn($truck) => ['value' => (string) $truck->id, 'label' => $truck->truck_no, 'sublabel' => $truck->driver_name ?? 'Driver'])->prepend(['value' => '', 'label' => 'All Trucks', 'sublabel' => null])->all()"
                        :value="request('truck_id')"
                        placeholder="All Trucks"
                    />
                </div>

                <!-- Party -->
                <div>
                    <label for="party_id" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">
                        Party / Client
                    </label>
                    <x-searchable-select
                        id="party_id"
                        name="party_id"
                        size="sm"
                        :options="collect($parties)->map(fn($p) => ['value' => (string) $p->id, 'label' => $p->name, 'sublabel' => $p->phone ?? null])->prepend(['value' => '', 'label' => 'All Parties', 'sublabel' => null])->all()"
                        :value="request('party_id')"
                        placeholder="All Parties"
                    />
                </div>

                <!-- Delivery Staff -->
                <div>
                    <label for="delivery_staff_id" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">
                        Delivery Staff
                    </label>
                    <x-searchable-select
                        id="delivery_staff_id"
                        name="delivery_staff_id"
                        size="sm"
                        :options="collect($deliveryStaff)->map(fn($s) => ['value' => (string) $s->id, 'label' => $s->name, 'sublabel' => $s->phone ?? null])->prepend(['value' => '', 'label' => 'All Delivery Staff', 'sublabel' => null])->all()"
                        :value="request('delivery_staff_id')"
                        placeholder="All Delivery Staff"
                    />
                </div>

                <!-- Delivery Status -->
                <div>
                    <label for="delivery_status" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">
                        Delivery Status
                    </label>
                    <select
                        id="delivery_status"
                        name="delivery_status"
                        class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-accent-500"
                    >
                        <option value="all">All Delivery Statuses</option>
                        <option value="in_warehouse" @selected(request('delivery_status') === 'in_warehouse')>In Warehouse</option>
                        <option value="assigned" @selected(request('delivery_status') === 'assigned')>Assigned</option>
                        <option value="out_for_delivery" @selected(request('delivery_status') === 'out_for_delivery')>Out for Delivery</option>
                        <option value="delivered" @selected(request('delivery_status') === 'delivered')>Delivered</option>
                        <option value="returned" @selected(request('delivery_status') === 'returned')>Returned</option>
                    </select>
                </div>

                <!-- Payment Status -->
                <div>
                    <label for="payment_status" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">
                        Payment Status
                    </label>
                    <select
                        id="payment_status"
                        name="payment_status"
                        class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-accent-500"
                    >
                        <option value="all">All Payment Statuses</option>
                        <option value="unpaid" @selected(request('payment_status') === 'unpaid')>Unpaid</option>
                        <option value="partial" @selected(request('payment_status') === 'partial')>Partial Paid</option>
                        <option value="paid" @selected(request('payment_status') === 'paid')>Fully Paid</option>
                    </select>
                </div>

                <!-- Payment Mode -->
                <div>
                    <label for="payment_type" class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase tracking-wider mb-1">
                        Payment Mode
                    </label>
                    <select
                        id="payment_type"
                        name="payment_type"
                        class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-accent-500"
                    >
                        <option value="all">All Modes</option>
                        <option value="to_pay" @selected(request('payment_type') === 'to_pay')>To Pay (COD)</option>
                        <option value="paid" @selected(request('payment_type') === 'paid')>Paid (Lahore)</option>
                        <option value="monthly_credit" @selected(request('payment_type') === 'monthly_credit')>Monthly Credit</option>
                    </select>
                </div>

                <!-- Buttons -->
                <div class="flex items-end gap-2">
                    <button
                        type="submit"
                        class="flex-1 px-4 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-medium text-xs transition text-center"
                    >
                        <i class="ri-filter-3-line"></i> Filter
                    </button>
                    <a
                        href="{{ route('reports.bilty-register') }}"
                        class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-500 text-xs text-center"
                        title="Reset"
                    >
                        <i class="ri-refresh-line"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Summary Metrics Ribbon -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <span class="text-[10px] uppercase font-bold text-slate-400 block">Filtered Biltys</span>
            <span class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ number_format($totalCount) }}</span>
        </div>
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <span class="text-[10px] uppercase font-bold text-slate-400 block">Packages (Rcvd/Book)</span>
            <span class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ number_format($totalReceivedPackages) }} / {{ number_format($totalBookedPackages) }}</span>
        </div>
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <span class="text-[10px] uppercase font-bold text-slate-400 block">Shortage Packages</span>
            <span class="text-xl font-bold {{ $totalShortages > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-slate-100' }}">
                {{ $totalShortages > 0 ? '-' . number_format($totalShortages) : '0' }}
            </span>
        </div>
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <span class="text-[10px] uppercase font-bold text-slate-400 block">Total Net Freight</span>
            <span class="text-xl font-bold text-slate-900 dark:text-slate-100 truncate">Rs. {{ number_format($totalNetAmount) }}</span>
        </div>
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <span class="text-[10px] uppercase font-bold text-slate-400 block">Total Collected</span>
            <span class="text-xl font-bold text-emerald-600 dark:text-emerald-400 truncate">Rs. {{ number_format($totalPaidAmount) }}</span>
        </div>
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <span class="text-[10px] uppercase font-bold text-slate-400 block">Pending Balance</span>
            <span class="text-xl font-bold text-rose-600 dark:text-rose-400 truncate">Rs. {{ number_format($totalBalanceAmount) }}</span>
        </div>
    </div>

    <!-- Bilty Table Component with Bulk Actions & Combined Billing -->
    <div
        x-data="{
            selectedBilties: [],
            selectAll: false,
            combinedModalOpen: false,
            bulkStatusModalOpen: false,
            bulkAssignModalOpen: false,
            toggleAll(event) {
                if (event.target.checked) {
                    this.selectedBilties = Array.from(document.querySelectorAll('.bilty-row-cb')).map(cb => parseInt(cb.value));
                    this.selectAll = true;
                } else {
                    this.selectedBilties = [];
                    this.selectAll = false;
                }
            },
            toggleRow(id) {
                id = parseInt(id);
                const idx = this.selectedBilties.indexOf(id);
                if (idx > -1) {
                    this.selectedBilties.splice(idx, 1);
                } else {
                    this.selectedBilties.push(id);
                }
                const allCheckboxes = document.querySelectorAll('.bilty-row-cb');
                this.selectAll = allCheckboxes.length > 0 && this.selectedBilties.length === allCheckboxes.length;
            },
            openCombinedBill() {
                if (this.selectedBilties.length === 0) return;
                const url = window.appUrl('print/combined-bill?ids=' + this.selectedBilties.join(','));
                window.openPrint(url, 'Combined Bill');
            }
        }"
        class="space-y-3"
    >
        <!-- Floating Bulk Action Bar -->
        <div
            x-show="selectedBilties.length > 0"
            x-transition
            class="p-3 rounded-2xl bg-slate-900 dark:bg-slate-800 text-white flex flex-wrap items-center justify-between gap-3 shadow-xl border border-slate-700"
        >
            <div class="flex items-center gap-2.5">
                <span class="px-2.5 py-1 rounded-lg bg-accent-500 text-white font-mono font-bold text-xs">
                    <span x-text="selectedBilties.length"></span> Selected
                </span>
                <span class="text-xs text-slate-300">Bulk Consignment Actions:</span>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <!-- Bulk Assign Delivery Staff -->
                <button
                    type="button"
                    @click="bulkAssignModalOpen = true"
                    class="px-3.5 py-1.5 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold flex items-center gap-1.5 transition-colors cursor-pointer"
                    title="Bulk Assign Delivery Staff"
                >
                    <i class="ri-user-shared-line"></i>
                    <span>Bulk Assign Staff</span>
                </button>

                <!-- Change Delivery Status -->
                <button
                    type="button"
                    @click="bulkStatusModalOpen = true"
                    class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold flex items-center gap-1.5 transition-colors cursor-pointer border border-white/10"
                    title="Bulk Status Change"
                >
                    <i class="ri-truck-line"></i>
                    <span>Bulk Status Change</span>
                </button>

                <!-- Create Combined Bill -->
                <button
                    type="button"
                    @click="openCombinedBill()"
                    class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold flex items-center gap-1.5 transition-colors cursor-pointer border border-white/10"
                    title="Generate Consolidated Bill & Receipt"
                >
                    <i class="ri-receipt-line"></i>
                    <span>Create Combined Bill</span>
                </button>

                <!-- Record Bulk Payment -->
                <button
                    type="button"
                    @click="combinedModalOpen = true"
                    class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold flex items-center gap-1.5 transition-colors cursor-pointer shadow-xs"
                    title="Record Single Bulk Payment for Selected Bilties"
                >
                    <i class="ri-money-dollar-circle-line"></i>
                    <span>Record Bulk Payment</span>
                </button>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs min-h-[480px] flex flex-col">
            <div class="overflow-x-auto flex-1 pb-36">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-950/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 font-semibold text-[10px] uppercase tracking-wider">
                            <th class="px-3 py-3 text-center w-8">
                                <input
                                    type="checkbox"
                                    @change="toggleAll($event)"
                                    :checked="selectAll"
                                    class="rounded border-slate-300 dark:border-slate-700 text-accent-500 focus:ring-accent-500"
                                >
                            </th>
                            <th class="px-3.5 py-3">Bilty #</th>
                            <th class="px-3.5 py-3">Receiver Name</th>
                            <th class="px-3.5 py-3">Sender Name</th>
                            <th class="px-3.5 py-3 text-center">Pkgs (R/B)</th>
                            <th class="px-3.5 py-3">Cargo Item</th>
                            <th class="px-3.5 py-3 text-center">Weight</th>
                            <th class="px-3.5 py-3 text-right">Total Freight</th>
                            <th class="px-3.5 py-3 text-right">Labour</th>
                            <th class="px-3.5 py-3 text-right">Total Net</th>
                            <th class="px-3.5 py-3">Phone</th>
                            <th class="px-3.5 py-3 text-center">Payment</th>
                            <th class="px-3.5 py-3 text-center">Delivery</th>
                            <th class="px-3.5 py-3">Staff</th>
                            <th class="px-3.5 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                        @forelse($bilties as $bilty)
                            @php
                                $short = $bilty->shortage_packages > 0 ? $bilty->shortage_packages : max(0, $bilty->booked_packages - $bilty->received_packages);

                                $staffList = collect();
                                if ($bilty->relationLoaded('deliveryAssignments')) {
                                    $lastAssign = $bilty->deliveryAssignments->last();
                                    if ($lastAssign && $lastAssign->relationLoaded('staff')) {
                                        $staffList = $lastAssign->staff;
                                    }
                                }

                                $rRawPhone = $bilty->receiver_phone;
                                $rCleanPhone = $rRawPhone ? preg_replace('/\D+/', '', (string) $rRawPhone) : '';
                                if ($rCleanPhone && str_starts_with($rCleanPhone, '03')) {
                                    $rCleanPhone = '92' . substr($rCleanPhone, 1);
                                } elseif ($rCleanPhone && str_starts_with($rCleanPhone, '3') && strlen($rCleanPhone) === 10) {
                                    $rCleanPhone = '92' . $rCleanPhone;
                                }

                                $rFreightText = $bilty->is_pp
                                    ? 'PP (Paid at Lahore)'
                                    : 'Rs. ' . number_format((float) $bilty->freight_amount);

                                $rWaLines = [
                                    '*Demo Delivery Logistics*',
                                    'محترم گاہک، آپ کا مال پہنچ چکا ہے۔',
                                    '',
                                    '*بلٹی نمبر:* #' . $bilty->manual_bilty_no,
                                    '*وصول کنندہ:* ' . $bilty->receiver_name,
                                    '*بھیجنے والا:* ' . ($bilty->sender_name ?: '—'),
                                    '*تعداد:* ' . $bilty->received_packages . ' نَگ' . ($bilty->item_name ? ' (' . $bilty->item_name . ')' : ''),
                                    '*کرایہ:* ' . $rFreightText,
                                    '*مزدوری:* Rs. ' . number_format((float) $bilty->labour_amount),
                                    '*سروس چارجز:* Rs. ' . number_format((float) $bilty->other_charges),
                                    '*کل واجب الادا:* Rs. ' . number_format((float) $bilty->balance_amount),
                                    '',
                                    '*اڈا:* پرانا لاری اڈا، ڈسکہ',
                                ];
                                $rWaText = implode("\n", $rWaLines);
                                $rWaUrl = $rCleanPhone ? 'https://wa.me/' . $rCleanPhone . '?text=' . rawurlencode($rWaText) : null;
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition">
                                <!-- Select Checkbox -->
                                <td class="px-3 py-3 text-center">
                                    <input
                                        type="checkbox"
                                        class="bilty-row-cb rounded border-slate-300 dark:border-slate-700 text-accent-500 focus:ring-accent-500"
                                        value="{{ $bilty->id }}"
                                        @change="toggleRow({{ $bilty->id }})"
                                        :checked="selectedBilties.includes({{ $bilty->id }})"
                                    >
                                </td>

                                <!-- 1. Bilty Manual No -->
                                <td class="px-3.5 py-3">
                                    <a
                                        href="{{ route('bilties.show', $bilty) }}"
                                        class="font-bold font-mono text-slate-900 dark:text-slate-100 text-sm hover:text-accent-500 hover:underline transition-colors"
                                        title="View Bilty Details"
                                    >
                                        #{{ $bilty->manual_bilty_no }}
                                    </a>
                                    @if($bilty->truckArrival)
                                        <div class="text-[10px] text-slate-400 mt-0.5 flex items-center gap-1.5 flex-wrap">
                                            @php
                                                $truckPlate = $bilty->truckArrival->truck_no ?: ($bilty->truckArrival->truck?->truck_no ?? '');
                                            @endphp
                                            @if($truckPlate)
                                                <a href="{{ route('trucks.index', ['search' => $truckPlate]) }}" class="font-mono text-slate-500 hover:text-accent-500 dark:text-slate-400 dark:hover:text-accent-400 underline decoration-dotted">
                                                    {{ $truckPlate }}
                                                </a>
                                            @endif
                                            @if($bilty->truckArrival->challan_no)
                                                <span>• Voucher: {{ $bilty->truckArrival->challan_no }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>

                                <!-- 2. Receiver Name -->
                                <td class="px-3.5 py-3">
                                    @if($bilty->party)
                                        <a
                                            href="{{ route('parties.show', $bilty->party) }}"
                                            class="font-semibold text-accent-500 hover:text-accent-600 hover:underline font-urdu block"
                                            dir="auto"
                                            title="View Party Account Ledger ({{ $bilty->party->code }})"
                                        >
                                            {{ $bilty->receiver_name }}
                                        </a>
                                    @else
                                        <div class="font-semibold text-slate-900 dark:text-slate-100 font-urdu" dir="auto">{{ $bilty->receiver_name }}</div>
                                    @endif
                                </td>

                                <!-- 3. Sender Name -->
                                <td class="px-3.5 py-3 text-slate-600 dark:text-slate-400 font-urdu text-xs" dir="auto">
                                    {{ $bilty->sender_name ?: '—' }}
                                </td>

                                <!-- 4. Pkgs (R/B) -->
                                <td class="px-3.5 py-3 text-center whitespace-nowrap">
                                    <span class="font-bold text-slate-900 dark:text-slate-100">{{ $bilty->received_packages }}</span>
                                    <span class="text-slate-400 text-[10px]">/ {{ $bilty->booked_packages }}</span>
                                    @if($short > 0)
                                        <span class="block text-[9px] font-bold text-rose-600 dark:text-rose-400">
                                            -{{ $short }} short
                                        </span>
                                    @endif
                                </td>

                                <!-- 5. Item Name -->
                                <td class="px-3.5 py-3 text-slate-700 dark:text-slate-300 font-urdu" dir="auto">
                                    {{ $bilty->item_name }}
                                </td>

                                <!-- 6. Weight -->
                                <td class="px-3.5 py-3 text-center font-mono text-[11px] text-slate-600 dark:text-slate-400">
                                    {{ $bilty->weight ?: '—' }}
                                </td>

                                <!-- 7. LHR Amount -->
                                <td class="px-3.5 py-3 text-right font-mono text-slate-700 dark:text-slate-300">
                                    {{ number_format((float)$bilty->freight_amount) }}
                                    @if($bilty->is_pp)
                                        <span class="inline-block px-1 py-0.2 text-[9px] font-bold rounded bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">PP</span>
                                    @endif
                                </td>

                                <!-- 8. Labour -->
                                <td class="px-3.5 py-3 text-right font-mono text-slate-700 dark:text-slate-300">
                                    {{ number_format((float)$bilty->labour_amount) }}
                                </td>

                                <!-- 9. Total Net Amount -->
                                <td class="px-3.5 py-3 text-right font-bold font-mono text-slate-900 dark:text-slate-100">
                                    Rs. {{ number_format((float)$bilty->net_amount) }}
                                </td>

                                <!-- 10. Phone No -->
                                <td class="px-3.5 py-3 font-mono text-[11px] text-slate-600 dark:text-slate-400 whitespace-nowrap">
                                    @if($bilty->receiver_phone)
                                        <div class="inline-flex items-center gap-1.5">
                                            <span>{{ $bilty->receiver_phone }}</span>
                                            @if($rWaUrl)
                                                <a
                                                    href="{{ $rWaUrl }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex items-center justify-center w-5 h-5 rounded-md hover:bg-emerald-50 dark:hover:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 transition-colors"
                                                    title="Send WhatsApp Arrival Notification"
                                                >
                                                    <i class="ri-whatsapp-line text-emerald-500 text-sm"></i>
                                                </a>
                                            @endif
                                        </div>
                                    @else
                                        <span>—</span>
                                    @endif
                                </td>

                                <!-- 11. Payment Badge -->
                                <td class="px-3.5 py-3 text-center">
                                    @if($bilty->is_pp && (float)$bilty->balance_amount > 0)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                            Due: Rs. {{ number_format((float)$bilty->balance_amount) }}
                                        </span>
                                        <div class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 mt-0.5">
                                            PP (Freight Paid)
                                        </div>
                                    @elseif($bilty->payment_status === 'paid')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                            Paid
                                        </span>
                                        <div class="text-[9px] text-slate-400 mt-0.5">
                                            {{ $bilty->is_pp ? 'PP (Paid)' : ($bilty->payment_type === 'to_pay' ? 'COD' : 'Credit') }}
                                        </div>
                                    @elseif($bilty->payment_status === 'partial')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                                            Partial
                                        </span>
                                        <div class="text-[9px] text-slate-400 mt-0.5">
                                            Due: Rs. {{ number_format((float)$bilty->balance_amount) }}
                                        </div>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">
                                            Unpaid
                                        </span>
                                        <div class="text-[9px] text-slate-400 mt-0.5">
                                            {{ $bilty->payment_type === 'to_pay' ? 'COD' : ($bilty->payment_type === 'paid' ? 'Paid' : 'Credit') }}
                                        </div>
                                    @endif
                                </td>

                            <!-- Delivery Status -->
                            <td class="px-3.5 py-3 text-center">
                                @php
                                    $deliveryClasses = match($bilty->delivery_status) {
                                        'in_warehouse' => 'bg-slate-500/10 text-slate-600 dark:text-slate-400 border-slate-500/20',
                                        'assigned' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
                                        'out_for_delivery' => 'bg-sky-500/10 text-sky-600 dark:text-sky-400 border-sky-500/20',
                                        'delivered' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                                        'returned' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20',
                                        default => 'bg-slate-500/10 text-slate-500 border-slate-500/20',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[9.5px] font-semibold border whitespace-nowrap {{ $deliveryClasses }}">
                                    {{ str_replace('_', ' ', ucfirst($bilty->delivery_status)) }}
                                </span>
                            </td>

                            <!-- Staff -->
                            <td class="px-3.5 py-3 text-slate-600 dark:text-slate-400 text-[11px] font-urdu" dir="auto">
                                @if($staffList->isNotEmpty())
                                    @foreach($staffList as $st)
                                        <a href="{{ route('delivery-staff.edit', $st) }}" class="hover:text-accent-500 hover:underline transition-colors inline-block mr-1" title="Edit Delivery Staff">
                                            {{ $st->name }}@if(!$loop->last),@endif
                                        </a>
                                    @endforeach
                                @else
                                    Unassigned
                                @endif
                            </td>

                            <!-- Actions Dropdown (3 Vertical Dots) -->
                            <td class="px-3.5 py-3 text-center">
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
                                            href="{{ route('bilties.show', $bilty) }}"
                                            class="flex items-center gap-2 px-3 py-2 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
                                        >
                                            <i class="ri-eye-line text-sm text-slate-400"></i>
                                            <span>View Bilty</span>
                                        </a>

                                        <a
                                            href="{{ route('print.bilty.a4', $bilty->code) }}"
                                            target="_blank"
                                            class="flex items-center gap-2 px-3 py-2 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 transition-colors"
                                        >
                                            <i class="ri-printer-line text-sm"></i>
                                            <span>Print Bilty</span>
                                        </a>

                                        @if($rWaUrl)
                                            <a
                                                href="{{ $rWaUrl }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="flex items-center gap-2 px-3 py-2 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 transition-colors"
                                            >
                                                <i class="ri-whatsapp-line text-sm text-emerald-500"></i>
                                                <span>WhatsApp Bill</span>
                                            </a>
                                        @endif


                                        @if($bilty->truckArrival)
                                            <a
                                                href="{{ route('truck-arrivals.show', $bilty->truckArrival->code ?? '') }}"
                                                class="flex items-center gap-2 px-3 py-2 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
                                            >
                                                <i class="ri-inbox-archive-line text-sm text-slate-400"></i>
                                                <span>Truck Challan</span>
                                            </a>
                                        @endif

                                        @if (auth()->user()?->isAdmin())
                                            <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                                            <a
                                                href="{{ route('bilties.edit', $bilty->code) }}"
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
                    @empty
                        <tr>
                            <td colspan="13" class="py-12 text-center text-slate-400">
                                <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-400 mb-2">
                                    <i class="ri-search-line text-xl"></i>
                                </div>
                                <p class="text-sm font-medium text-slate-600 dark:text-slate-300">No consignments found matching your filters</p>
                                <p class="text-xs text-slate-400 mt-1">Try widening your date range or clearing the manual bilty query.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($bilties->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                {{ $bilties->links() }}
            </div>
        @endif
    </div>

        <!-- ==================== MODAL: BULK PAYMENT ==================== -->
        <div
            x-show="combinedModalOpen"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.outside="combinedModalOpen = false"
                class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 max-w-md w-full shadow-2xl space-y-4"
            >
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Record Bulk Payment</h3>
                        <p class="text-xs text-slate-500"><span x-text="selectedBilties.length"></span> bilties selected</p>
                    </div>
                    <button type="button" @click="combinedModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                </div>

                <form method="POST" action="{{ route('bilties.combined-payment') }}" class="space-y-4">
                    @csrf
                    <template x-for="id in selectedBilties" :key="id">
                        <input type="hidden" name="bilty_ids[]" :value="id">
                    </template>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Total Payment Amount (Rs.) *</label>
                        <input
                            type="number"
                            step="0.01"
                            name="amount"
                            required
                            placeholder="e.g. 25000"
                            class="w-full px-3 py-2 text-sm font-mono font-bold rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Payment Method *</label>
                        <select name="payment_method" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                            <option value="cash">Cash Payment</option>
                            <option value="bank_transfer">Bank Transfer / Online</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Payment Date</label>
                        <input
                            type="date"
                            name="payment_date"
                            value="{{ date('Y-m-d') }}"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Notes / Voucher Reference</label>
                        <input
                            type="text"
                            name="notes"
                            placeholder="Optional notes or cheque #"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100"
                        >
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="combinedModalOpen = false" class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold">Cancel</button>
                        <button type="submit" class="px-4 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700">Record Bulk Payment</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ==================== MODAL: BULK STATUS CHANGE ==================== -->
        <div
            x-show="bulkStatusModalOpen"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.outside="bulkStatusModalOpen = false"
                class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 max-w-md w-full shadow-2xl space-y-4"
            >
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Change Delivery Status</h3>
                        <p class="text-xs text-slate-500"><span x-text="selectedBilties.length"></span> bilties selected</p>
                    </div>
                    <button type="button" @click="bulkStatusModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                </div>

                <form method="POST" action="{{ route('bilties.bulk-status') }}" class="space-y-4">
                    @csrf
                    <template x-for="id in selectedBilties" :key="id">
                        <input type="hidden" name="bilty_ids[]" :value="id">
                    </template>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">New Delivery Status *</label>
                        <select name="status" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                            <option value="in_warehouse">In Warehouse</option>
                            <option value="out_for_delivery">Out for Delivery</option>
                            <option value="delivered">Delivered</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Remarks / Notes</label>
                        <input
                            type="text"
                            name="remarks"
                            placeholder="Optional status notes"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100"
                        >
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="bulkStatusModalOpen = false" class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold">Cancel</button>
                        <button type="submit" class="px-4 py-1.5 rounded-xl bg-accent-600 text-white text-xs font-bold hover:bg-accent-700">Update Status</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ==================== MODAL: BULK STAFF ASSIGNMENT ==================== -->
        <div
            x-show="bulkAssignModalOpen"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.outside="bulkAssignModalOpen = false"
                class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 max-w-md w-full shadow-2xl space-y-4"
            >
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Bulk Assign Delivery Staff</h3>
                        <p class="text-xs text-slate-500"><span x-text="selectedBilties.length"></span> bilties selected</p>
                    </div>
                    <button type="button" @click="bulkAssignModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                </div>

                <form method="POST" action="{{ route('delivery-assignments.bulk') }}" class="space-y-4">
                    @csrf
                    <template x-for="id in selectedBilties" :key="id">
                        <input type="hidden" name="bilty_ids[]" :value="id">
                    </template>
                    <input type="hidden" name="delivery_status" value="out_for_delivery">

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Select Delivery Boy(s) <span class="text-rose-500">*</span>
                        </label>
                        <div class="space-y-1.5 max-h-48 overflow-y-auto border border-slate-200 dark:border-slate-700 rounded-lg p-2 bg-slate-50 dark:bg-slate-800">
                            @foreach($deliveryStaff as $staff)
                                <label class="flex items-center gap-2 p-1.5 rounded hover:bg-slate-100 dark:hover:bg-slate-700 cursor-pointer text-xs">
                                    <input
                                        type="checkbox"
                                        name="staff_ids[]"
                                        value="{{ $staff->id }}"
                                        class="rounded border-slate-300 text-accent-500 focus:ring-accent-500"
                                    />
                                    <span class="font-medium text-slate-800 dark:text-slate-200">{{ $staff->name }}</span>
                                    <span class="text-slate-400 text-[10px]">({{ $staff->vehicle_type ?? 'Bike' }})</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                            Run Sheet Notes (Optional)
                        </label>
                        <input
                            type="text"
                            name="notes"
                            placeholder="e.g. Bulk assignment run sheet"
                            class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        />
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="bulkAssignModalOpen = false" class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold">Cancel</button>
                        <button type="submit" class="px-4 py-1.5 rounded-xl bg-accent-500 text-white text-xs font-bold hover:bg-accent-600">Assign Staff</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.dashboard>
