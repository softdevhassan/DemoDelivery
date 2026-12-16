<x-layouts.dashboard title="Bilties">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 dark:text-slate-500 mb-1">
                <span>Operations</span>
                <i class="ri-arrow-right-s-line"></i>
                <span class="text-slate-600 dark:text-slate-300">Bilties</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2.5">
                <i class="ri-file-text-line text-accent-500"></i>
                <span>Bilties Register</span>
                <span class="sr-only">Bilty Register</span>
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Centralized consignment database with multi-dimensional filtering, receipt & register printing, and Excel export.
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if (auth()->user()?->isAdmin())
                <a
                    href="{{ ($isTrash ?? false) ? route('bilties.index') : route('bilties.index', ['trash' => 1]) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border text-xs font-semibold transition {{ ($isTrash ?? false) ? 'border-rose-500/40 bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-500/20' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}"
                    title="{{ ($isTrash ?? false) ? 'Back to Active Bilties' : 'View Trashed Bilties' }}"
                >
                    <i class="ri-delete-bin-line text-sm"></i>
                    <span>{{ ($isTrash ?? false) ? 'Active Bilties' : 'Trash (' . ($trashCount ?? 0) . ')' }}</span>
                </a>
                <button
                    type="button"
                    onclick="window.openPrint('{{ route('print.reports.bilty-register', request()->all()) }}', 'Bilties Register')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold transition cursor-pointer shadow-xs"
                    title="Print Bilties Register"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
            @endif
            <a
                href="{{ route('bilties.export', request()->all()) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs transition"
            >
                <i class="ri-file-excel-2-line text-sm"></i>
                <span>Export to Excel (.xlsx)</span>
            </a>
        </div>
    </x-slot:header>

    <!-- Multi-Filter Card -->
    <div class="p-4 sm:p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
        <form method="GET" action="{{ route('bilties.index') }}" class="space-y-4">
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
                        :options="collect($parties)->map(fn($p) => ['value' => (string) $p->id, 'label' => $p->name, 'sublabel' => $p->phone ?? null])->prepend(['value' => 'walkin', 'label' => 'Walk-in Customers Only', 'sublabel' => 'No Party Account'])->prepend(['value' => '', 'label' => 'All Parties', 'sublabel' => null])->all()"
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
    @php
        $totalDiscountAmount = max(0, round((float) $totalNetAmount - (float) $totalPaidAmount - (float) $totalBalanceAmount, 2));
    @endphp
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <span class="text-[10px] uppercase font-bold text-slate-400 dark:text-slate-500 tracking-wider block">Filtered Bilties</span>
            <span class="text-lg font-bold font-mono text-slate-900 dark:text-slate-100">{{ number_format($totalCount) }}</span>
        </div>
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <span class="text-[10px] uppercase font-bold text-slate-400 dark:text-slate-500 tracking-wider block">Packages (Rcvd/Book)</span>
            <span class="text-lg font-bold font-mono text-slate-900 dark:text-slate-100">{{ number_format($totalReceivedPackages) }} / {{ number_format($totalBookedPackages) }}</span>
        </div>
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <span class="text-[10px] uppercase font-bold text-slate-400 dark:text-slate-500 tracking-wider block">Shortage Packages</span>
            <span class="text-lg font-bold font-mono {{ $totalShortages > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-slate-100' }}">
                {{ $totalShortages > 0 ? '-' . number_format($totalShortages) : '0' }}
            </span>
        </div>
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <span class="text-[10px] uppercase font-bold text-slate-400 dark:text-slate-500 tracking-wider block">Total Net Freight</span>
            <span class="text-lg font-bold font-mono text-slate-900 dark:text-slate-100 truncate block">Rs. {{ number_format($totalNetAmount) }}</span>
        </div>
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <span class="text-[10px] uppercase font-bold text-slate-400 dark:text-slate-500 tracking-wider block">Total Collected</span>
            <span class="text-lg font-bold font-mono text-emerald-600 dark:text-emerald-400 truncate block">Rs. {{ number_format($totalPaidAmount) }}</span>
        </div>
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <span class="text-[10px] uppercase font-bold text-slate-400 dark:text-slate-500 tracking-wider block">Total Discount</span>
            <span class="text-lg font-bold font-mono text-amber-600 dark:text-amber-400 truncate block">Rs. {{ number_format($totalDiscountAmount) }}</span>
        </div>
        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
            <span class="text-[10px] uppercase font-bold text-slate-400 dark:text-slate-500 tracking-wider block">Pending Balance</span>
            <span class="text-lg font-bold font-mono text-rose-600 dark:text-rose-400 truncate block">Rs. {{ number_format($totalBalanceAmount) }}</span>
        </div>
    </div>

    <!-- Bilty Table Component with Bulk Actions & Combined Billing -->
    @php
        $deliveryStaffPayload = $deliveryStaff->map(fn($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'phone' => $s->phone ?? '',
        ])->values();

        $biltiesMap = [];
        foreach ($bilties as $b) {
            $staffNames = '';
            $staffId = $b->delivery_staff_id;
            if ($b->relationLoaded('deliveryAssignments')) {
                $lastAssign = $b->deliveryAssignments->last();
                if ($lastAssign && $lastAssign->relationLoaded('staff') && $lastAssign->staff->isNotEmpty()) {
                    $staffNames = $lastAssign->staff->pluck('name')->join(', ');
                    if (! $staffId) {
                        $staffId = $lastAssign->staff->first()->id;
                    }
                }
            }
            $biltiesMap[$b->code] = [
                'code' => $b->code,
                'manual_bilty_no' => $b->manual_bilty_no,
                'receiver_name' => $b->receiver_name,
                'receiver_phone' => $b->receiver_phone ?? '',
                'net_amount' => (float) $b->net_amount,
                'paid_amount' => (float) $b->paid_amount,
                'balance_amount' => (float) $b->balance_amount,
                'payment_status' => $b->payment_status,
                'delivery_status' => $b->delivery_status,
                'staff_id' => $staffId,
                'staff_name' => $staffNames,
            ];
        }
    @endphp
    <div
        x-data="{
            selectedBilties: [],
            selectAll: false,
            combinedModalOpen: false,
            bulkStatusModalOpen: false,
            bulkAssignModalOpen: false,

            deliveryStaffList: @js($deliveryStaffPayload),
            biltiesData: @js($biltiesMap),
            activeBilty: null,
            paymentModalOpen: false,
            paymentAmount: '',
            paymentDiscount: 0,
            paymentMethod: 'cash',
            paymentStaffId: '',
            paymentNotes: '',
            paymentSubmitting: false,
            paymentError: '',

            openPaymentModal(bilty) {
                if (!bilty) return;
                this.activeBilty = { ...bilty };
                this.paymentAmount = Number(bilty.balance_amount);
                this.paymentDiscount = 0;
                this.paymentMethod = 'cash';
                this.paymentStaffId = bilty.staff_id || '';
                this.paymentNotes = '';
                this.paymentError = '';
                this.paymentModalOpen = true;
            },
            closePaymentModal() {
                this.paymentModalOpen = false;
                this.activeBilty = null;
                this.paymentError = '';
                this.paymentSubmitting = false;
            },
            validatePaymentAmount() {
                const val = parseFloat(this.paymentAmount);
                const discount = Math.max(0, parseFloat(this.paymentDiscount || 0));
                const balance = parseFloat(this.activeBilty?.balance_amount || 0);
                if (isNaN(val) || val <= 0) {
                    this.paymentError = 'Payment amount must be greater than zero.';
                } else if ((val + discount) > balance + 0.001) {
                    this.paymentError = 'Payment + Discount cannot exceed balance of Rs. ' + balance.toLocaleString() + '.';
                } else {
                    this.paymentError = '';
                }
            },
            submitPayment() {
                this.validatePaymentAmount();
                if (this.paymentError) return;
                if (!this.activeBilty || !this.activeBilty.code) return;

                const amountVal = parseFloat(this.paymentAmount);
                if (isNaN(amountVal) || amountVal <= 0) {
                    this.paymentError = 'Payment amount must be greater than zero.';
                    return;
                }

                this.paymentSubmitting = true;
                const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '{{ csrf_token() }}';
                const payload = {
                    amount: amountVal,
                    discount_amount: Math.max(0, parseFloat(this.paymentDiscount || 0)),
                    payment_method: this.paymentMethod,
                    delivery_staff_id: this.paymentStaffId ? parseInt(this.paymentStaffId) : null,
                    notes: this.paymentNotes || null
                };

                const biltyCode = this.activeBilty.code;
                const endpoint = typeof window.appUrl === 'function'
                    ? window.appUrl('payments/bilties/' + biltyCode)
                    : ('/payments/bilties/' + biltyCode);

                fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify(payload)
                })
                .then(async res => {
                    const result = await res.json();
                    if (!res.ok) {
                        throw new Error(result.message || 'Payment failed');
                    }
                    return result;
                })
                .then(result => {
                    if (this.biltiesData[biltyCode] && result.data?.bilty) {
                        this.biltiesData[biltyCode].paid_amount = Number(result.data.bilty.paid_amount);
                        this.biltiesData[biltyCode].balance_amount = Number(result.data.bilty.balance_amount);
                        this.biltiesData[biltyCode].payment_status = result.data.bilty.payment_status;
                    }
                    const successMsg = result.message || 'Payment successfully recorded!';
                    if (window.toast?.success) {
                        window.toast.success(successMsg);
                    } else if (window.notify) {
                        window.notify('success', successMsg);
                    }
                    this.closePaymentModal();
                })
                .catch(err => {
                    const errorMsg = err.message || 'Error recording payment';
                    this.paymentError = errorMsg;
                    if (window.toast?.error) {
                        window.toast.error(errorMsg);
                    } else if (window.notify) {
                        window.notify('error', errorMsg);
                    }
                })
                .finally(() => {
                    this.paymentSubmitting = false;
                });
            },
            assignStaff(biltyCode, staffId, staffName) {
                if (!biltyCode || !staffId) return;
                const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '{{ csrf_token() }}';

                const endpoint = typeof window.appUrl === 'function'
                    ? window.appUrl('delivery-assignments/bilties/' + biltyCode)
                    : ('/delivery-assignments/bilties/' + biltyCode);

                fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify({
                        staff_ids: [parseInt(staffId)],
                        delivery_status: 'out_for_delivery'
                    })
                })
                .then(async res => {
                    const result = await res.json();
                    if (!res.ok) {
                        throw new Error(result.message || 'Failed to assign staff');
                    }
                    return result;
                })
                .then(result => {
                    if (this.biltiesData[biltyCode]) {
                        this.biltiesData[biltyCode].delivery_status = result.data?.assignment?.delivery_status || 'out_for_delivery';
                        this.biltiesData[biltyCode].staff_name = result.data?.assignment?.staff || staffName;
                        this.biltiesData[biltyCode].staff_id = staffId;
                    }
                    const msg = result.message || ('Assigned to ' + staffName + ' (Out for Delivery)');
                    if (window.toast?.success) {
                        window.toast.success(msg);
                    } else if (window.notify) {
                        window.notify('success', msg);
                    }
                })
                .catch(err => {
                    const errorMsg = err.message || 'Error assigning delivery staff';
                    if (window.toast?.error) {
                        window.toast.error(errorMsg);
                    } else if (window.notify) {
                        window.notify('error', errorMsg);
                    } else {
                        alert(errorMsg);
                    }
                });
            },
            deliveryBadgeClass(status) {
                switch (status) {
                    case 'out_for_delivery':
                        return 'bg-sky-500/10 text-sky-600 dark:text-sky-400 border-sky-500/20';
                    case 'delivered':
                        return 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20';
                    case 'assigned':
                        return 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20';
                    case 'returned':
                        return 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20';
                    case 'in_warehouse':
                    default:
                        return 'bg-slate-500/10 text-slate-600 dark:text-slate-400 border-slate-500/20';
                }
            },
            deliveryStatusLabel(status) {
                if (!status) return 'In Warehouse';
                return status.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
            },
            paymentBadgeClass(status) {
                switch (status) {
                    case 'paid':
                        return 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20';
                    case 'partial':
                        return 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20';
                    case 'unpaid':
                    default:
                        return 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20';
                }
            },
            paymentStatusLabel(status) {
                if (status === 'paid') return 'Paid';
                if (status === 'partial') return 'Partial';
                return 'Unpaid';
            },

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
            },
            openBulkPrint() {
                if (this.selectedBilties.length === 0) return;
                const codes = Array.from(document.querySelectorAll('.bilty-row-cb:checked')).map(cb => cb.dataset.code).filter(Boolean);
                if (codes.length === 0) return;
                const url = window.appUrl('print/bilties/a4?codes=' + codes.join(','));
                window.openPrintModal(url, 'Bulk Bilties (A4)');
            }
        }"
        class="space-y-3"
    >
        <!-- Floating Bulk Action Bar -->
        <div
            x-show="selectedBilties.length > 0"
            x-transition
            class="fixed bottom-4 left-4 right-4 lg:left-[17rem] z-40 max-w-4xl mx-auto px-3 py-2 rounded-xl bg-slate-900 dark:bg-slate-950 text-white flex items-center justify-between gap-2 border border-slate-700 shadow-sm overflow-x-auto"
        >
            <div class="flex items-center gap-2 shrink-0">
                <span class="px-2 py-0.5 rounded-md bg-accent-500 text-white font-mono font-bold text-[11px]">
                    <span x-text="selectedBilties.length"></span> Selected
                </span>
            </div>
            <div class="flex items-center gap-1.5 flex-nowrap shrink-0">
                @if($isTrash ?? false)
                    <form method="POST" action="{{ route('bilties.bulk-restore') }}" class="inline-flex">
                        @csrf
                        <template x-for="id in selectedBilties" :key="'restore-' + id">
                            <input type="hidden" name="bilty_ids[]" :value="id">
                        </template>
                        <button
                            type="submit"
                            class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap"
                        >
                            <i class="ri-arrow-go-back-line"></i>
                            <span>Restore Selected</span>
                        </button>
                    </form>
                @else
                <button
                    type="button"
                    @click="bulkAssignModalOpen = true"
                    class="px-2.5 py-1.5 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-[11px] font-semibold flex items-center gap-1 transition-colors cursor-pointer whitespace-nowrap"
                    title="Bulk Assign Delivery Staff"
                >
                    <i class="ri-user-shared-line"></i>
                    <span>Assign Staff</span>
                </button>
                <button
                    type="button"
                    @click="bulkStatusModalOpen = true"
                    class="px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 border border-white/15 text-white text-[11px] font-semibold flex items-center gap-1 transition-colors cursor-pointer whitespace-nowrap"
                    title="Bulk Status Change"
                >
                    <i class="ri-truck-line"></i>
                    <span>Status</span>
                </button>
                <button
                    type="button"
                    @click="openCombinedBill()"
                    class="px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 border border-white/15 text-white text-[11px] font-semibold flex items-center gap-1 transition-colors cursor-pointer whitespace-nowrap"
                    title="Generate Consolidated Bill & Receipt"
                >
                    <i class="ri-receipt-line"></i>
                    <span>Combined Bill</span>
                </button>
                <button
                    type="button"
                    @click="openBulkPrint()"
                    class="px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 border border-white/15 text-white text-[11px] font-semibold flex items-center gap-1 transition-colors cursor-pointer whitespace-nowrap"
                    title="Print Selected Bilties"
                >
                    <i class="ri-printer-line"></i>
                    <span>Print</span>
                </button>
                <button
                    type="button"
                    @click="combinedModalOpen = true"
                    class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold flex items-center gap-1 transition-colors cursor-pointer whitespace-nowrap"
                    title="Record Single Bulk Payment for Selected Bilties"
                >
                    <i class="ri-money-dollar-circle-line"></i>
                    <span>Pay</span>
                </button>
                @endif
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 min-h-[480px] flex flex-col">
            <div class="overflow-x-auto flex-1 pb-36">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 font-semibold text-[11px] uppercase tracking-wider">
                            <th class="px-3 py-3 text-center w-9">
                                <input
                                    type="checkbox"
                                    @change="toggleAll($event)"
                                    :checked="selectAll"
                                    class="rounded border-slate-300 dark:border-slate-700 text-accent-500 focus:ring-accent-500 cursor-pointer"
                                >
                            </th>
                            <th class="px-3.5 py-3 whitespace-nowrap">Bilty & Arrival</th>
                            <th class="px-3.5 py-3 whitespace-nowrap">Consignee (Receiver)</th>
                            <th class="px-3.5 py-3 whitespace-nowrap">Sender & Station</th>
                            <th class="px-3.5 py-3 whitespace-nowrap">Cargo & Packages</th>
                            <th class="px-3.5 py-3 whitespace-nowrap text-right">Freight & Net</th>
                            <th class="px-3.5 py-3 whitespace-nowrap text-center">Payment & Due</th>
                            <th class="px-3.5 py-3 whitespace-nowrap">Delivery & Staff</th>
                            <th class="px-3.5 py-3 whitespace-nowrap text-center w-28">Actions</th>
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
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                                <!-- Select Checkbox -->
                                <td class="px-3 py-2.5 text-center align-top pt-3">
                                    <input
                                        type="checkbox"
                                        class="bilty-row-cb rounded border-slate-300 dark:border-slate-700 text-accent-500 focus:ring-accent-500 cursor-pointer"
                                        value="{{ $bilty->id }}"
                                        data-code="{{ $bilty->code }}"
                                        @change="toggleRow({{ $bilty->id }})"
                                        :checked="selectedBilties.includes({{ $bilty->id }})"
                                    >
                                </td>

                                <!-- 1. Bilty, Voucher & Date (Merged) -->
                                <td class="px-3.5 py-2.5 whitespace-nowrap align-top space-y-0.5">
                                    <div class="flex items-center gap-1.5">
                                        <a
                                            href="{{ route('bilties.show', $bilty) }}"
                                            class="font-bold font-mono text-slate-900 dark:text-slate-100 text-xs hover:text-accent-500 hover:underline transition-colors"
                                            title="View Bilty Details"
                                        >
                                            #{{ $bilty->manual_bilty_no }}
                                        </a>
                                        @if ($bilty->isPrinted())
                                            <span
                                                class="inline-flex items-center gap-0.5 px-1.5 py-0.2 rounded text-[9.5px] font-mono font-medium bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20"
                                                title="Printed {{ $bilty->print_count }} times{{ $bilty->printed_at ? ' (Last: ' . $bilty->printed_at->format('d-M-Y H:i') . ')' : '' }}"
                                            >
                                                <i class="ri-printer-line text-[9px]"></i>
                                                <span>{{ $bilty->print_count }}x</span>
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 font-mono flex items-center gap-1">
                                        <span class="text-slate-400">Voucher:</span>
                                        @if($bilty->truckArrival)
                                            @php
                                                $truckPlate = $bilty->truckArrival->truck_no ?: ($bilty->truckArrival->truck?->truck_no ?? '');
                                            @endphp
                                            <a href="{{ route('truck-arrivals.show', $bilty->truckArrival->code) }}" class="font-semibold text-accent-600 dark:text-accent-400 hover:underline" title="View Truck Arrival Voucher">
                                                #{{ $bilty->truckArrival->challan_no ?: $bilty->truckArrival->code }}
                                            </a>
                                            @if($truckPlate)
                                                <span class="text-slate-300 dark:text-slate-600">•</span>
                                                <a href="{{ route('trucks.index', ['search' => $truckPlate]) }}" class="text-slate-500 hover:text-accent-500 dark:text-slate-400 dark:hover:text-accent-400 hover:underline" title="View Truck Fleet">
                                                    {{ $truckPlate }}
                                                </a>
                                            @endif
                                        @else
                                            <span>—</span>
                                        @endif
                                    </div>
                                    <div class="text-[10.5px] text-slate-400 font-mono">
                                        {{ $bilty->truckArrival?->arrival_date ? $bilty->truckArrival->arrival_date->format('d M Y') : ($bilty->created_at ? $bilty->created_at->format('d M Y') : '—') }}
                                    </div>
                                </td>

                                <!-- 2. Consignee (Receiver) & Phone (Merged) -->
                                <td class="px-3.5 py-2.5 whitespace-nowrap align-top space-y-0.5">
                                    <div>
                                        @if($bilty->party)
                                            <a
                                                href="{{ route('parties.show', $bilty->party) }}"
                                                class="font-semibold text-accent-600 dark:text-accent-400 hover:underline text-xs"
                                                title="View Party Account Ledger ({{ $bilty->party->code }})"
                                            >
                                                {{ $bilty->receiver_name }}
                                            </a>
                                        @else
                                            <span class="font-semibold text-slate-900 dark:text-slate-100 text-xs">{{ $bilty->receiver_name }}</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400 flex items-center gap-1">
                                        <i class="ri-phone-line text-[10px] text-slate-400"></i>
                                        <span>{{ $bilty->receiver_phone ?: '—' }}</span>
                                    </div>
                                </td>

                                <!-- 3. Sender & Station (Merged) -->
                                <td class="px-3.5 py-2.5 whitespace-nowrap align-top space-y-0.5">
                                    <div class="font-medium text-slate-800 dark:text-slate-200 text-xs">
                                        {{ $bilty->sender_name ?: '—' }}
                                    </div>
                                    <div class="text-[11px] text-slate-400 flex items-center gap-1">
                                        <i class="ri-map-pin-line text-[10px] text-slate-400"></i>
                                        <span>{{ $bilty->truckArrival?->origin_station ?: 'Lahore Central' }}</span>
                                    </div>
                                </td>

                                <!-- 4. Cargo & Packages (Merged) -->
                                <td class="px-3.5 py-2.5 whitespace-nowrap align-top space-y-0.5">
                                    <div class="text-xs">
                                        <span class="font-mono font-bold text-slate-900 dark:text-slate-100">{{ $bilty->received_packages }}</span>
                                        @if($bilty->booked_packages != $bilty->received_packages)
                                            <span class="text-slate-400 text-[11px]">/{{ $bilty->booked_packages }}</span>
                                        @endif
                                        <span class="text-slate-500 dark:text-slate-400 text-[11px] font-medium">Pkgs</span>
                                        @if($short > 0)
                                            <span class="ml-1 text-[10px] font-bold text-rose-600 dark:text-rose-400">(-{{ $short }})</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-600 dark:text-slate-300 font-medium truncate max-w-[140px]" title="{{ $bilty->item_name }}">
                                        {{ $bilty->item_name ?: 'Consignment' }}
                                    </div>
                                </td>

                                <!-- 5. Freight & Net Amount (Merged) -->
                                <td class="px-3.5 py-2.5 whitespace-nowrap text-right align-top space-y-0.5 font-mono">
                                    <div class="font-bold text-slate-900 dark:text-slate-100 text-xs">
                                        Rs. {{ number_format((float)$bilty->net_amount) }}
                                    </div>
                                    <div class="text-[10.5px] text-slate-500 dark:text-slate-400">
                                        <span title="Inward Freight">Fr: {{ number_format((float)$bilty->freight_amount) }}</span>
                                        <span class="text-slate-300 dark:text-slate-600 mx-0.5">•</span>
                                        <span title="Labour (Hamali)">L: {{ number_format((float)$bilty->labour_amount) }}</span>
                                        <span class="text-slate-300 dark:text-slate-600 mx-0.5">•</span>
                                        <span title="Service Charges">S: {{ number_format((float)$bilty->other_charges) }}</span>
                                    </div>
                                </td>

                                <!-- 6. Payment Status & Due (Merged) -->
                                <td class="px-3.5 py-2.5 whitespace-nowrap text-center align-top space-y-1">
                                    <div class="inline-flex items-center gap-1">
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border transition-colors"
                                            :class="paymentBadgeClass(biltiesData['{{ $bilty->code }}']?.payment_status)"
                                            x-text="paymentStatusLabel(biltiesData['{{ $bilty->code }}']?.payment_status)"
                                        >
                                            {{ ucfirst($bilty->payment_status) }}
                                        </span>
                                        <span class="text-[10.5px] font-medium text-slate-400">
                                            ({{ $bilty->payment_type === 'to_pay' ? 'COD' : ($bilty->payment_type === 'paid' ? 'Paid' : 'Credit') }})
                                        </span>
                                    </div>
                                    <div
                                        x-show="Number(biltiesData['{{ $bilty->code }}']?.balance_amount) > 0"
                                        class="font-mono text-[10.5px] font-semibold text-rose-600 dark:text-rose-400"
                                    >
                                        Due: Rs <span x-text="Number(biltiesData['{{ $bilty->code }}']?.balance_amount).toLocaleString()">{{ number_format($bilty->balance_amount) }}</span>
                                    </div>
                                    <div
                                        x-show="Number(biltiesData['{{ $bilty->code }}']?.balance_amount) <= 0"
                                        class="text-[10px] text-emerald-600 dark:text-emerald-400 font-medium"
                                    >
                                        Fully Settled
                                    </div>
                                </td>

                                <!-- 7. Delivery Status & Staff (Merged) -->
                                <td class="px-3.5 py-2.5 whitespace-nowrap align-top space-y-1.5 min-w-[135px]">
                                    <div>
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border whitespace-nowrap transition-colors"
                                            :class="deliveryBadgeClass(biltiesData['{{ $bilty->code }}']?.delivery_status)"
                                            x-text="deliveryStatusLabel(biltiesData['{{ $bilty->code }}']?.delivery_status)"
                                        >
                                            {{ str_replace('_', ' ', ucfirst($bilty->delivery_status)) }}
                                        </span>
                                    </div>
                                    <div>
                                        <div
                                            x-data="{
                                                open: false,
                                                search: '',
                                                get filteredStaff() {
                                                    if (!this.search) return deliveryStaffList;
                                                    const q = this.search.toLowerCase();
                                                    return deliveryStaffList.filter(s => (s.name && s.name.toLowerCase().includes(q)) || (s.phone && s.phone.includes(q)));
                                                }
                                            }"
                                            class="relative inline-block w-full"
                                        >
                                            <button
                                                type="button"
                                                @click="open = !open; if(open) $nextTick(() => $refs.staffInput?.focus())"
                                                @click.outside="open = false"
                                                class="w-full h-6 flex items-center justify-between gap-1 px-2 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 hover:bg-white dark:hover:bg-slate-900 hover:border-accent-500 text-[11px] transition cursor-pointer"
                                                title="Click to assign delivery staff"
                                            >
                                                <span class="truncate flex items-center gap-1 text-left">
                                                    <i class="ri-user-line text-[10px]" :class="biltiesData['{{ $bilty->code }}']?.staff_name ? 'text-accent-500' : 'text-slate-400'"></i>
                                                    <span
                                                        class="truncate font-medium text-[11px]"
                                                        :class="biltiesData['{{ $bilty->code }}']?.staff_name ? 'text-slate-800 dark:text-slate-200' : 'text-slate-400 italic'"
                                                        x-text="biltiesData['{{ $bilty->code }}']?.staff_name || 'Assign Staff...'"
                                                    >
                                                        {{ $staffList->isNotEmpty() ? $staffList->pluck('name')->join(', ') : 'Assign Staff...' }}
                                                    </span>
                                                </span>
                                                <i class="ri-arrow-down-s-line text-slate-400 shrink-0 text-[11px] transition-transform duration-150" :class="open ? 'rotate-180' : ''"></i>
                                            </button>

                                            <!-- Searchable Dropdown Menu -->
                                            <div
                                                x-show="open"
                                                x-cloak
                                                x-transition:enter="transition ease-out duration-100"
                                                x-transition:enter-start="transform opacity-0 scale-95"
                                                x-transition:enter-end="transform opacity-100 scale-100"
                                                x-transition:leave="transition ease-in duration-75"
                                                x-transition:leave-start="transform opacity-100 scale-100"
                                                x-transition:leave-end="transform opacity-0 scale-95"
                                                class="absolute left-0 top-full mt-1 w-60 p-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xl z-40 space-y-1.5"
                                            >
                                                <div class="relative">
                                                    <i class="ri-search-line absolute left-2.5 top-2 text-[11px] text-slate-400"></i>
                                                    <input
                                                        type="text"
                                                        x-ref="staffInput"
                                                        x-model="search"
                                                        placeholder="Search name or phone..."
                                                        @click.stop
                                                        class="w-full pl-7 pr-2.5 py-1 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-accent-500"
                                                    />
                                                </div>
                                                <div class="max-h-48 overflow-y-auto space-y-0.5">
                                                    <template x-for="st in filteredStaff" :key="st.id">
                                                        <button
                                                            type="button"
                                                            @click="assignStaff('{{ $bilty->code }}', st.id, st.name); open = false;"
                                                            class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs hover:bg-slate-100 dark:hover:bg-slate-800 transition flex items-center justify-between cursor-pointer"
                                                            :class="biltiesData['{{ $bilty->code }}']?.staff_id == st.id ? 'bg-accent-50 dark:bg-accent-950/40 text-accent-600 dark:text-accent-400 font-semibold' : 'text-slate-700 dark:text-slate-300'"
                                                        >
                                                            <span class="truncate" x-text="st.name"></span>
                                                            <span class="text-[10px] text-slate-400 font-mono shrink-0 ml-1.5" x-text="st.phone || ''"></span>
                                                        </button>
                                                    </template>
                                                    <div x-show="filteredStaff.length === 0" class="text-[11px] text-slate-400 text-center py-2 italic">
                                                        No delivery staff found
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- 8. Actions Column -->
                                <td class="px-3.5 py-2.5 whitespace-nowrap text-center align-top pt-3">
                                    <div class="flex items-center justify-center gap-1">
                                        @if ($isTrash ?? false)
                                            @if (auth()->user()?->isAdmin())
                                                <form method="POST" action="{{ route('bilties.restore', $bilty->code) }}" class="inline">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center gap-1 h-7 px-2.5 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-xs font-semibold transition cursor-pointer"
                                                        title="Restore Bilty"
                                                    >
                                                        <i class="ri-arrow-go-back-line text-xs"></i>
                                                        <span>Restore</span>
                                                    </button>
                                                </form>
                                            @endif
                                        @else
                                        <!-- Compact Receive Payment Action Button -->
                                        <button
                                            type="button"
                                            x-show="Number(biltiesData['{{ $bilty->code }}']?.balance_amount) > 0"
                                            @click="openPaymentModal(biltiesData['{{ $bilty->code }}'])"
                                            class="inline-flex items-center gap-1 h-7 px-2 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-xs font-semibold transition cursor-pointer"
                                            title="Receive Payment"
                                        >
                                            <i class="ri-hand-coin-line text-xs"></i>
                                            <span>Pay</span>
                                        </button>

                                        <!-- Quick View Bilty Details -->
                                        <a
                                            href="{{ route('bilties.show', $bilty) }}"
                                            class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 hover:text-slate-900 dark:hover:text-slate-100 transition"
                                            title="View Bilty Details"
                                        >
                                            <i class="ri-eye-line text-xs"></i>
                                        </a>

                                        <!-- Quick Print A4 -->
                                        <button
                                            type="button"
                                            @click="window.openPrintModal('{{ route('print.bilty.a4', $bilty->code) }}', 'Bilty #{{ $bilty->manual_bilty_no ?: $bilty->code }}')"
                                            class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 hover:text-slate-900 dark:hover:text-slate-100 transition cursor-pointer"
                                            title="Print Bilty (A4)"
                                        >
                                            <i class="ri-printer-line text-xs"></i>
                                        </button>

                                        <!-- 3-Dots More Options Menu -->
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
                                                class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center text-slate-500 hover:text-slate-900 dark:hover:text-slate-100 transition cursor-pointer"
                                                title="More Options"
                                            >
                                                <i class="ri-more-2-fill text-xs"></i>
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
                                                <button
                                                    type="button"
                                                    x-show="Number(biltiesData['{{ $bilty->code }}']?.balance_amount) > 0"
                                                    @click="open = false; openPaymentModal(biltiesData['{{ $bilty->code }}'])"
                                                    class="w-full flex items-center gap-2 px-3 py-1.5 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 transition text-left cursor-pointer font-medium"
                                                >
                                                    <i class="ri-hand-coin-line text-sm"></i>
                                                    <span>Receive Payment</span>
                                                </button>

                                                <button
                                                    type="button"
                                                    @click="open = false; window.openPrintModal('{{ route('print.bilty.thermal', $bilty->code) }}', 'Receipt #{{ $bilty->manual_bilty_no ?: $bilty->code }}')"
                                                    class="w-full flex items-center gap-2 px-3 py-1.5 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition text-left cursor-pointer"
                                                >
                                                    <i class="ri-receipt-line text-sm text-slate-400"></i>
                                                    <span>Print Thermal</span>
                                                </button>

                                                @if($bilty->party)
                                                    <button
                                                        type="button"
                                                        @click="open = false; window.openPrint('{{ route('print.party-ledger.a4', $bilty->party->code) }}', 'Party Ledger — {{ addslashes($bilty->party->name) }}')"
                                                        class="w-full flex items-center gap-2 px-3 py-1.5 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition text-left cursor-pointer"
                                                        title="Print Party Ledger"
                                                    >
                                                        <i class="ri-file-user-line text-sm text-slate-400"></i>
                                                        <span>Print Ledger</span>
                                                    </button>
                                                @endif

                                                @if($bilty->truckArrival)
                                                    <a
                                                        href="{{ route('truck-arrivals.show', $bilty->truckArrival->code ?? '') }}"
                                                        class="flex items-center gap-2 px-3 py-1.5 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition"
                                                    >
                                                        <i class="ri-inbox-archive-line text-sm text-slate-400"></i>
                                                        <span>Truck Challan</span>
                                                    </a>
                                                @endif

                                                @if (auth()->user()?->isAdmin())
                                                    <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                                                    <a
                                                        href="{{ route('bilties.edit', $bilty->code) }}"
                                                        class="flex items-center gap-2 px-3 py-1.5 text-accent-600 dark:text-accent-400 hover:bg-accent-50 dark:hover:bg-accent-950/30 transition"
                                                    >
                                                        <i class="ri-edit-line text-sm"></i>
                                                        <span>Edit Consignment</span>
                                                    </a>
                                                    <form
                                                        method="POST"
                                                        action="{{ route('bilties.destroy', $bilty) }}"
                                                        onsubmit="return confirm('Move Bilty #{{ $bilty->manual_bilty_no ?: $bilty->code }} to Trash?');"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button
                                                            type="submit"
                                                            class="w-full flex items-center gap-2 px-3 py-1.5 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition text-left cursor-pointer"
                                                        >
                                                            <i class="ri-delete-bin-line text-sm"></i>
                                                            <span>Move to Trash</span>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-slate-400">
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

        <!-- ==================== MODAL: RECEIVE PAYMENT (CENTERED & TELEPORTED) ==================== -->
        <template x-teleport="body">
            <div
                x-show="paymentModalOpen"
                x-cloak
                class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
                @keydown.escape.window="if (paymentModalOpen) closePaymentModal()"
            >
                <div
                    @click.outside="closePaymentModal()"
                    class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 max-w-md w-full shadow-2xl space-y-4"
                >
                    <!-- Modal Header -->
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold">
                                <i class="ri-hand-coin-line text-lg"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Receive Payment</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Record cash / online counter collection</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="closePaymentModal()"
                            class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-lg transition cursor-pointer p-1"
                        >
                            <i class="ri-close-line"></i>
                        </button>
                    </div>

                    <!-- Bilty Summary Card -->
                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800 text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Bilty #</span>
                            <span class="font-mono font-bold text-slate-900 dark:text-slate-100" x-text="'#' + (activeBilty?.manual_bilty_no || activeBilty?.code)"></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Customer Name</span>
                            <span class="font-bold text-slate-900 dark:text-slate-100 font-urdu text-sm" dir="auto" x-text="activeBilty?.receiver_name"></span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-200 dark:border-slate-700 text-center">
                            <div>
                                <span class="text-[10px] text-slate-400 uppercase font-semibold block">Net Total</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-slate-100 text-xs">Rs <span x-text="Number(activeBilty?.net_amount || 0).toLocaleString()"></span></span>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-400 uppercase font-semibold block">Paid</span>
                                <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400 text-xs">Rs <span x-text="Number(activeBilty?.paid_amount || 0).toLocaleString()"></span></span>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-400 uppercase font-semibold block">Due Balance</span>
                                <span class="font-mono font-bold text-rose-600 dark:text-rose-400 text-xs">Rs <span x-text="Number(activeBilty?.balance_amount || 0).toLocaleString()"></span></span>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Form -->
                    <form @submit.prevent="submitPayment()" class="space-y-4">
                        <!-- Payment Amount -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    Payment Amount (Rs.) <span class="text-rose-500">*</span>
                                </label>
                                <button
                                    type="button"
                                    @click="paymentAmount = Number(activeBilty?.balance_amount || 0); validatePaymentAmount()"
                                    class="text-[11px] text-accent-600 dark:text-accent-400 hover:underline cursor-pointer"
                                >
                                    Full Balance
                                </button>
                            </div>
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-xs font-bold text-slate-400">Rs.</span>
                                <input
                                    type="number"
                                    step="any"
                                    min="1"
                                    :max="activeBilty?.balance_amount"
                                    x-model="paymentAmount"
                                    @input="validatePaymentAmount()"
                                    required
                                    placeholder="Enter amount"
                                    class="w-full pl-9 pr-3 py-2 text-sm font-mono font-bold rounded-xl border bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1"
                                    :class="paymentError ? 'border-rose-500 focus:ring-rose-500 text-rose-600' : 'border-slate-200 dark:border-slate-800 focus:border-accent-500 focus:ring-accent-500'"
                                />
                            </div>
                            <p x-show="paymentError" x-cloak class="mt-1 text-[11px] font-semibold text-rose-600 dark:text-rose-400 flex items-center gap-1">
                                <i class="ri-error-warning-line"></i>
                                <span x-text="paymentError"></span>
                            </p>
                        </div>

                        <!-- Discount (Optional) -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    Discount (Rs.) <span class="text-[10px] font-normal text-slate-400">(Recorded as Expense)</span>
                                </label>
                            </div>
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-xs font-bold text-slate-400">Rs.</span>
                                <input
                                    type="number"
                                    step="any"
                                    min="0"
                                    :max="activeBilty?.balance_amount"
                                    x-model="paymentDiscount"
                                    @input="validatePaymentAmount()"
                                    placeholder="0"
                                    class="w-full pl-9 pr-3 py-2 text-sm font-mono font-bold rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 focus:ring-1 focus:ring-accent-500"
                                />
                            </div>
                        </div>

                        <!-- Payment Method -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                Payment Method <span class="text-rose-500">*</span>
                            </label>
                            <select
                                x-model="paymentMethod"
                                required
                                class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-accent-500"
                            >
                                <option value="cash">Cash Payment</option>
                                <option value="bank_transfer">Bank Transfer / Online</option>
                                <option value="cheque">Cheque</option>
                            </select>
                        </div>

                        <!-- Delivery Staff Collector (Optional) -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                Delivery Staff (Collector)
                            </label>
                            <select
                                x-model="paymentStaffId"
                                class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-accent-500"
                            >
                                <option value="">Direct Counter Collection (No Staff)</option>
                                <template x-for="st in deliveryStaffList" :key="st.id">
                                    <option :value="st.id" x-text="st.name + (st.phone ? ' (' + st.phone + ')' : '')"></option>
                                </template>
                            </select>
                        </div>

                        <!-- Notes (Optional) -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                Notes / Voucher Reference (Optional)
                            </label>
                            <input
                                type="text"
                                x-model="paymentNotes"
                                placeholder="e.g. Received at doorstep or counter"
                                class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-accent-500"
                            />
                        </div>

                        <!-- Modal Actions -->
                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <button
                                type="button"
                                @click="closePaymentModal()"
                                class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-semibold transition cursor-pointer"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="paymentSubmitting || !!paymentError"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-bold transition shadow-xs cursor-pointer"
                            >
                                <i x-show="paymentSubmitting" class="ri-loader-4-line animate-spin text-sm"></i>
                                <i x-show="!paymentSubmitting" class="ri-check-line text-sm"></i>
                                <span>Confirm Payment</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>
    </div>
</x-layouts.dashboard>
