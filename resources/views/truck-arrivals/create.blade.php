<x-layouts.dashboard :title="$draft ? 'Edit Inward Voucher: ' . $draft->code : 'Inward Truck Voucher & Builty Ledger'">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 dark:text-slate-500 mb-1">
                <a href="{{ route('truck-arrivals.index') }}" class="hover:text-accent-500 transition-colors">Truck Vouchers</a>
                <i class="ri-arrow-right-s-line"></i>
                <span class="text-slate-600 dark:text-slate-300">{{ $draft ? 'Edit Voucher' : 'New Inward Voucher' }}</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2.5">
                <i class="ri-inbox-archive-line text-accent-500"></i>
                <span>{{ $draft ? 'Edit Truck Voucher' : 'Inward Truck Voucher & Builty Ledger' }}</span>
            </h1>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                Fast Keyboard Ledger Mode
            </span>
            <a href="{{ route('truck-arrivals.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-medium text-slate-700 dark:text-slate-300 transition-colors">
                <i class="ri-arrow-left-line"></i>
                <span>Vouchers List</span>
            </a>
        </div>
    </x-slot:header>

    @php
        $vendorOptions = ($vendors ?? collect())->map(fn($v) => [
            'value' => (string) $v->id,
            'label' => $v->name,
            'sublabel' => $v->city ? "Transporter • {$v->city}" : 'Transporter / Vendor',
        ])->all();
    @endphp

    <div
        x-data="gateIntake({
            vendors: {{ Js::from($vendors ?? []) }},
            paymentMethods: {{ Js::from($paymentMethods ?? []) }},
            parties: {{ Js::from($parties ?? []) }},
            deliveryStaff: {{ Js::from($deliveryStaff ?? []) }},
            draft: {{ Js::from($draft) }},
            defaultOrigin: '{{ $defaultOrigin }}',
            defaultDate: '{{ $defaultDate }}'
        })"
        @keydown.window="handleGlobalKeydown($event)"
        class="space-y-6"
    >
        <!-- Form Tag Wrapping All Inputs -->
        <form id="voucherForm" @input="scheduleAutosave()" @change="scheduleAutosave()" @submit.prevent="submitVoucher()">
            @csrf

            <!-- 1. Header Card: Vehicle Case, Transporter & Route -->
            <div class="p-5 sm:p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs mb-6">
                <!-- Vehicle Case Selection: Own Fleet Truck vs Vendor Truck -->
                <div class="mb-5 pb-4 border-b border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 whitespace-nowrap">
                            Vehicle Case
                        </span>
                        <div class="inline-flex p-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700/80">
                            <button
                                type="button"
                                @click="setCaseType('own_truck')"
                                :class="case_type === 'own_truck' ? 'bg-white dark:bg-slate-900 text-accent-600 dark:text-accent-400 font-semibold' : 'text-slate-600 dark:text-slate-400 font-medium hover:text-slate-900 dark:hover:text-slate-100'"
                                class="px-3.5 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
                            >
                                <i class="ri-building-line text-sm"></i>
                                <span>Case 1: Own Fleet (15%)</span>
                            </button>
                            <button
                                type="button"
                                @click="setCaseType('vendor_truck')"
                                :class="case_type === 'vendor_truck' ? 'bg-white dark:bg-slate-900 text-accent-600 dark:text-accent-400 font-semibold' : 'text-slate-600 dark:text-slate-400 font-medium hover:text-slate-900 dark:hover:text-slate-100'"
                                class="px-3.5 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
                            >
                                <i class="ri-truck-line text-sm"></i>
                                <span>Case 2: Vendor Truck (6%)</span>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 text-xs whitespace-nowrap">
                        <template x-if="isSavingDraft">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 font-medium">
                                <i class="ri-loader-4-line animate-spin text-xs"></i>
                                <span>Saving...</span>
                            </span>
                        </template>
                        <template x-if="!isSavingDraft && draftSavedAt">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 font-medium">
                                <i class="ri-check-double-line text-xs"></i>
                                <span>Draft Saved</span>
                            </span>
                        </template>
                        <span class="text-slate-400">Code:</span>
                        <span class="font-mono font-semibold px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300" x-text="code || 'Auto'"></span>
                    </div>
                </div>

                <!-- Input Fields Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
                    <!-- Truck Plate Number -->
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Truck Plate # <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <x-searchable-select
                                id="truck_id"
                                name="truck_id"
                                size="sm"
                                :options="collect($trucks ?? [])->map(fn($t) => ['value' => (string) $t->id, 'label' => $t->truck_no . ($t->transporter_name ? ' (' . $t->transporter_name . ')' : ''), 'sublabel' => $t->driver_name ? 'Driver: ' . $t->driver_name : 'Truck'])->prepend(['value' => '', 'label' => 'Select Truck', 'sublabel' => null])->all()"
                                :value="old('truck_id', $draft->truck_id ?? '')"
                                placeholder="Select Truck"
                            />
                            <input
                                type="text"
                                x-model="truck_no"
                                placeholder="Or type e.g. C-1571"
                                class="w-full px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-bold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 uppercase font-mono"
                            >
                        </div>
                    </div>

                    <!-- Origin City -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Origin City <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            x-model="origin_station"
                            placeholder="Lahore"
                            required
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                    </div>

                    <!-- Arrival Date -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Arrived Date <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="date"
                            x-model="arrival_date"
                            required
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                    </div>

                    <!-- Voucher # Challan -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Voucher # Challan <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            x-model="challan_no"
                            placeholder="e.g. 1596-1597"
                            required
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono uppercase font-bold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                    </div>

                    <!-- Declared Voucher Amount (Lahore Voucher Total) -->
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5 flex items-center justify-between">
                            <span>Declared Voucher Rs</span>
                            <span class="text-[10px] text-slate-400 font-normal">Challan Total</span>
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            x-model="declared_voucher_amount"
                            placeholder="e.g. 85000"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono font-bold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 text-right"
                        >
                        <!-- Live Comparison Indicator Badge -->
                        <div x-show="parseFloat(declared_voucher_amount) > 0" class="mt-1.5" x-cloak>
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition-all"
                                :class="{
                                    'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/30': declaredVoucherComparison.status === 'matched',
                                    'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/30': declaredVoucherComparison.status === 'minor',
                                    'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/30 font-bold animate-pulse': declaredVoucherComparison.status === 'major'
                                }"
                            >
                                <template x-if="declaredVoucherComparison.status === 'matched'">
                                    <i class="ri-checkbox-circle-line text-emerald-500"></i>
                                </template>
                                <template x-if="declaredVoucherComparison.status === 'minor'">
                                    <i class="ri-alert-line text-amber-500"></i>
                                </template>
                                <template x-if="declaredVoucherComparison.status === 'major'">
                                    <i class="ri-error-warning-line text-rose-500"></i>
                                </template>
                                <span class="whitespace-nowrap truncate text-[11px]">
                                    Declared: <strong x-text="formatNumber(declared_voucher_amount)"></strong>
                                    • Bilties: <strong x-text="formatNumber(totalVoucher)"></strong>
                                    • Diff: <strong x-text="(declaredVoucherDiff >= 0 ? '+' : '') + formatNumber(declaredVoucherDiff)"></strong>
                                </span>
                            </span>
                        </div>
                    </div>

                    <!-- Driver Name -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Driver Name
                        </label>
                        <input
                            type="text"
                            x-model="driver_name"
                            placeholder="e.g. Safdar"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                    </div>

                    <!-- Driver Phone -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Driver Phone
                        </label>
                        <input
                            type="text"
                            x-model="driver_phone"
                            placeholder="0300-1234567"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                    </div>

                    <!-- Transporter / Vendor (Always available to link accounts) -->
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Transporter / Vendor
                        </label>
                        <select
                            x-model="vendor_id"
                            @change="onVendorChange($event.target.value)"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        >
                            <option value="">-- Select Transporter / Vendor --</option>
                            @foreach($vendors as $v)
                                <option value="{{ $v->id }}">{{ $v->name }} ({{ $v->city ?? 'Lahore' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- CASE 1 SPECIFIC INPUTS: Rent of Goods & Paid Bilties (Image 2) -->
                    <template x-if="case_type === 'own_truck'">
                        <div class="contents">
                            <!-- Rent of Goods -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Rent of Goods (-)
                                </label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    x-model="goods_rent"
                                    @input="onGoodsRentInput()"
                                    placeholder="e.g. 35620"
                                    class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono font-bold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 text-right"
                                >
                            </div>

                            <!-- Paid Bilties Amount -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Paid Bilties (PP) (-)
                                </label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    x-model="paid_bilties_total"
                                    :placeholder="formatNumber(computedPaidBiltiesTotal)"
                                    class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono font-bold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 text-right"
                                >
                            </div>

                            <!-- Vendor Commission % (15% - 17%) -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Commission % (+)
                                </label>
                                <div class="relative">
                                    <input
                                        type="number"
                                        step="any"
                                        min="0"
                                        max="100"
                                        x-model="commission_rate"
                                        @input="onCommissionRateInput()"
                                        placeholder="e.g. 15 or 17.85"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-bold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 font-mono"
                                    >
                                    <span class="absolute right-3 top-2 text-xs text-slate-400 font-bold">%</span>
                                </div>
                            </div>

                            <!-- Commission Amount (Editable or Auto) -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Commission Rs (+)
                                </label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    x-model="commission_amount"
                                    @input="onCommissionAmountInput()"
                                    :placeholder="formatNumber(computedCommissionAmount)"
                                    class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono font-bold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 text-right"
                                >
                            </div>
                        </div>
                    </template>

                    <!-- CASE 2 SPECIFIC INPUTS: Delivery Commission % (Image 2) -->
                    <template x-if="case_type === 'vendor_truck'">
                        <div class="contents">
                            <!-- Delivery Commission Rate % -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Delivery Commission % (-)
                                </label>
                                <div class="relative">
                                    <input
                                        type="number"
                                        step="any"
                                        min="0"
                                        max="100"
                                        x-model="commission_rate"
                                        @input="onCommissionRateInput()"
                                        placeholder="e.g. 6"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-bold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 font-mono"
                                    >
                                    <span class="absolute right-3 top-2 text-xs text-slate-400 font-bold">%</span>
                                </div>
                            </div>

                            <!-- Delivery Commission Amount -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Commission Rs (-)
                                </label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    x-model="commission_amount"
                                    @input="onCommissionAmountInput()"
                                    :placeholder="formatNumber(computedCommissionAmount)"
                                    class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono font-bold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 text-right"
                                >
                            </div>
                        </div>
                    </template>

                    <!-- Spot Cash Paid to Driver at Gate -->
                    <div>
                        <label class="block text-xs font-semibold text-emerald-600 dark:text-emerald-400 mb-1.5">
                            Driver Cash at Gate (Rs.)
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            x-model="driver_paid_amount"
                            placeholder="0.00"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-bold text-emerald-600 dark:text-emerald-400 focus:outline-none focus:border-accent-500 font-mono text-right"
                        >
                    </div>

                    <!-- Payment Source for Driver Cash -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Gate Cash Account
                        </label>
                        <select
                            x-model="payment_method_id"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                            <option value="">Default (1010 Cash Counter)</option>
                            @foreach($paymentMethods as $pm)
                                <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Remarks / Operational Notes -->
                    <div :class="case_type === 'own_truck' ? 'sm:col-span-2 lg:col-span-4' : 'sm:col-span-2 lg:col-span-6'">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Remarks / Operational Notes
                        </label>
                        <input
                            type="text"
                            name="notes"
                            x-model="notes"
                            placeholder="e.g. Manifest condition, special delivery notes, damages, or remarks..."
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                        >
                    </div>
                </div>
            </div>

            <!-- Shortcut helper bar -->
            <div class="flex items-center gap-4 text-xs text-slate-500 dark:text-slate-400 py-1.5 px-3 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 mb-4">
                <span class="font-bold">Shortcuts:</span>
                <span><kbd class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-900 border text-[10px]">Ctrl+Enter</kbd> Add Row</span>
                <span><kbd class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-900 border text-[10px]">Alt+Del</kbd> Remove Row</span>
                <span><kbd class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-900 border text-[10px]">Navigate Rows</kbd> Arrow Keys</span>
                <span class="ml-auto flex items-center gap-2 font-mono text-[11px]">
                    <span class="px-1.5 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-semibold">LHR</span>
                    <span class="px-1.5 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-semibold">Lab</span>
                    <span class="px-1.5 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-semibold">Del</span>
                </span>
            </div>

            <!-- 2. Sticky Live Financial Reconciliation Bar (Image 2) -->
            <div class="sticky top-16 z-30 mb-6 p-4 rounded-2xl bg-slate-900 text-white shadow-xl border border-slate-800">
                <!-- Case 1 Live Bar -->
                <div x-show="case_type === 'own_truck'" :class="parseFloat(driver_paid_amount) > 0 ? 'sm:grid-cols-7' : 'sm:grid-cols-6'" class="grid grid-cols-2 gap-2.5 text-center text-xs">
                    <div class="p-2.5 rounded-xl bg-slate-800/80 border border-slate-700/60 relative">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Total Voucher</span>
                        <span class="text-sm sm:text-base font-bold font-mono text-white block mt-0.5">
                            Rs. <span x-text="formatNumber(totalVoucher)"></span>
                        </span>
                        <!-- Indicator pill if declared amount set -->
                        <template x-if="parseFloat(declared_voucher_amount) > 0">
                            <span
                                class="inline-flex items-center gap-1 px-1.5 py-0.5 mt-1 rounded text-[10px] font-mono font-semibold"
                                :class="{
                                    'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30': declaredVoucherComparison.status === 'matched',
                                    'bg-amber-500/20 text-amber-300 border border-amber-500/30': declaredVoucherComparison.status === 'minor',
                                    'bg-rose-500/20 text-rose-300 border border-rose-500/30 font-bold': declaredVoucherComparison.status === 'major'
                                }"
                                :title="'Declared: Rs ' + formatNumber(declared_voucher_amount) + ' | Bilties Total: Rs ' + formatNumber(totalVoucher) + ' | Diff: Rs ' + formatNumber(declaredVoucherDiff)"
                            >
                                <span x-text="declaredVoucherComparison.status === 'matched' ? '✓ Declared Matched' : 'Diff: ' + (declaredVoucherDiff >= 0 ? '+' : '') + formatNumber(declaredVoucherDiff)"></span>
                            </span>
                        </template>
                    </div>

                    <div class="p-2.5 rounded-xl bg-slate-800/80 border border-slate-700/60">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-amber-400 block">- Rent of Goods</span>
                        <span class="text-sm sm:text-base font-bold font-mono text-amber-400 block mt-0.5">
                            - Rs. <span x-text="formatNumber(goods_rent)"></span>
                        </span>
                    </div>

                    <div class="p-2.5 rounded-xl bg-slate-800/80 border border-slate-700/60">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-emerald-400 block">- Paid Bilties (PP)</span>
                        <span class="text-sm sm:text-base font-bold font-mono text-emerald-400 block mt-0.5">
                            - Rs. <span x-text="formatNumber(effectivePaidBiltiesTotal)"></span>
                        </span>
                    </div>

                    <div class="p-2.5 rounded-xl bg-slate-800/80 border border-slate-700/60">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-sky-400 block">= Subtotal</span>
                        <span class="text-sm sm:text-base font-bold font-mono text-sky-400 block mt-0.5">
                            Rs. <span x-text="formatNumber(case1Subtotal)"></span>
                        </span>
                    </div>

                    <div class="p-2.5 rounded-xl bg-slate-800/80 border border-slate-700/60">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-cyan-400 block">+ Commission</span>
                        <span class="text-sm sm:text-base font-bold font-mono text-cyan-400 block mt-0.5">
                            + Rs. <span x-text="formatNumber(effectiveCommissionAmount)"></span>
                        </span>
                    </div>

                    <div x-show="parseFloat(driver_paid_amount) > 0" class="p-2.5 rounded-xl bg-slate-800/80 border border-amber-500/50">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-amber-400 block">- Driver Cash</span>
                        <span class="text-sm sm:text-base font-bold font-mono text-amber-400 block mt-0.5">
                            - Rs. <span x-text="formatNumber(driver_paid_amount)"></span>
                        </span>
                    </div>

                    <div class="col-span-2 sm:col-span-1 p-2.5 rounded-xl bg-accent-500/20 border border-accent-500/50">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-accent-300 block">Net Payable (Vendor)</span>
                        <span class="text-sm sm:text-base font-extrabold font-mono text-accent-400 block mt-0.5">
                            Rs. <span x-text="formatNumber(case1NetPayable)"></span>
                        </span>
                    </div>
                </div>

                <!-- Case 2 Live Bar -->
                <div x-show="case_type === 'vendor_truck'" :class="parseFloat(driver_paid_amount) > 0 ? 'sm:grid-cols-5' : 'sm:grid-cols-4'" class="grid grid-cols-2 gap-3 text-center text-xs">
                    <div class="p-2.5 rounded-xl bg-slate-800/80 border border-slate-700/60 relative">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Total Voucher</span>
                        <span class="text-base sm:text-lg font-bold font-mono text-white block mt-0.5">
                            Rs. <span x-text="formatNumber(totalVoucher)"></span>
                        </span>
                        <!-- Indicator pill if declared amount set -->
                        <template x-if="parseFloat(declared_voucher_amount) > 0">
                            <span
                                class="inline-flex items-center gap-1 px-1.5 py-0.5 mt-1 rounded text-[10px] font-mono font-semibold"
                                :class="{
                                    'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30': declaredVoucherComparison.status === 'matched',
                                    'bg-amber-500/20 text-amber-300 border border-amber-500/30': declaredVoucherComparison.status === 'minor',
                                    'bg-rose-500/20 text-rose-300 border border-rose-500/30 font-bold': declaredVoucherComparison.status === 'major'
                                }"
                                :title="'Declared: Rs ' + formatNumber(declared_voucher_amount) + ' | Bilties Total: Rs ' + formatNumber(totalVoucher) + ' | Diff: Rs ' + formatNumber(declaredVoucherDiff)"
                            >
                                <span x-text="declaredVoucherComparison.status === 'matched' ? '✓ Declared Matched' : 'Diff: ' + (declaredVoucherDiff >= 0 ? '+' : '') + formatNumber(declaredVoucherDiff)"></span>
                            </span>
                        </template>
                    </div>

                    <div class="p-2.5 rounded-xl bg-slate-800/80 border border-slate-700/60">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-amber-400 block">
                            - Commission Delivery (<span x-text="commission_rate ? commission_rate + '%' : '6%'"></span>)
                        </span>
                        <span class="text-base sm:text-lg font-bold font-mono text-amber-400 block mt-0.5">
                            - Rs. <span x-text="formatNumber(effectiveCommissionAmount)"></span>
                        </span>
                    </div>

                    <div x-show="parseFloat(driver_paid_amount) > 0" class="p-2.5 rounded-xl bg-slate-800/80 border border-amber-500/50">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-amber-400 block">- Driver Cash</span>
                        <span class="text-base sm:text-lg font-bold font-mono text-amber-400 block mt-0.5">
                            - Rs. <span x-text="formatNumber(driver_paid_amount)"></span>
                        </span>
                    </div>

                    <div class="p-2.5 rounded-xl bg-rose-500/20 border border-rose-500/40">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-rose-300 block">Net Payable (Vendor)</span>
                        <span class="text-base sm:text-lg font-bold font-mono text-rose-400 block mt-0.5">
                            Rs. <span x-text="formatNumber(case2NetPayable)"></span>
                        </span>
                    </div>

                    <div :class="parseFloat(driver_paid_amount) > 0 ? 'col-span-2 sm:col-span-1' : ''" class="p-2.5 rounded-xl bg-accent-500/20 border border-accent-500/40">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-accent-300 block">Local Additions (Labour + S)</span>
                        <span class="text-base sm:text-lg font-extrabold font-mono text-accent-400 block mt-0.5">
                            + Rs. <span x-text="formatNumber(localAdditionTotal)"></span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- 3. Builty Ledger Grid Section (Image 1) -->
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
                <!-- Toolbar -->
                <div class="p-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/60 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-accent-500/10 text-accent-500 flex items-center justify-center font-bold text-sm">
                            <i class="ri-file-list-3-line"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100 uppercase tracking-wider">
                                Builty Ledger
                            </h2>
                            <p class="text-xs text-slate-400">
                                Enter Bilty #, Customer, Sender, Qty, Product, Total Freight (or PP), Labour & Service (Auto Rs. 150)
                            </p>
                        </div>
                    </div>

                    <!-- Bulk Row Generator & Add Row -->
                    <div class="flex items-center gap-2">
                        <div class="flex items-center gap-1.5 bg-white dark:bg-slate-800 p-1 rounded-xl border border-slate-200 dark:border-slate-700">
                            <span class="text-xs text-slate-500 pl-2">Rows:</span>
                            <input
                                type="number"
                                min="1"
                                max="200"
                                x-model.number="bulkRowCount"
                                class="w-16 px-2 py-1 text-xs font-bold text-center rounded-lg bg-slate-100 dark:bg-slate-900 text-slate-900 dark:text-slate-100 border-0 focus:ring-1 focus:ring-accent-500 font-mono"
                            >
                            <button
                                type="button"
                                @click="generateBulkRows()"
                                class="px-2.5 py-1 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold transition-colors flex items-center gap-1 cursor-pointer"
                            >
                                <i class="ri-flashlight-line"></i>
                                <span>Generate</span>
                            </button>
                        </div>

                        <button
                            type="button"
                            @click="addRow()"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 transition-colors cursor-pointer"
                        >
                            <i class="ri-add-line"></i>
                            <span>Add Row</span>
                        </button>
                    </div>
                </div>

                <!-- Keyboard & Format Hints -->
                <div class="px-4 py-2 border-b border-slate-100 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-950/40 text-[11px] text-slate-500 dark:text-slate-400 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <i class="ri-keyboard-line text-accent-500"></i>
                        <span><strong>Navigation:</strong> Press <kbd class="px-1.5 py-0.5 rounded bg-slate-200 dark:bg-slate-800 font-mono text-[10px] border">Tab</kbd> / <kbd class="px-1.5 py-0.5 rounded bg-slate-200 dark:bg-slate-800 font-mono text-[10px] border">Enter</kbd> to jump between cells. On the last column, <kbd class="px-1.5 py-0.5 rounded bg-slate-200 dark:bg-slate-800 font-mono text-[10px] border">Enter</kbd> automatically creates a new row!</span>
                    </div>
                    <div x-show="case_type === 'own_truck'" class="flex items-center gap-2 text-emerald-600 dark:text-emerald-400 font-medium">
                        <i class="ri-information-line"></i>
                        <span><strong>Own Fleet (15% Commission):</strong> Type amount followed by <strong>P</strong> (e.g. <code>13750 P</code>) or click the <strong>[P]</strong> badge in L. Total for paid bilties. Service (S) is fixed at Rs. 150.</span>
                    </div>
                    <div x-show="case_type === 'vendor_truck'" class="flex items-center gap-2 text-sky-600 dark:text-sky-400 font-medium">
                        <i class="ri-information-line"></i>
                        <span><strong>Vendor Truck (6% Commission):</strong> Enter Bilty #, Customer, Sender, Qty, Product & Freight. Net Vendor Payable = Total Voucher - 6% Delivery Commission.</span>
                    </div>
                </div>

                <!-- 9-Column Builty Ledger Table (Image 1) -->
                <div class="overflow-x-auto min-h-[480px] pb-36">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-100/70 dark:bg-slate-800/50 text-slate-600 dark:text-slate-300 font-semibold tracking-wider uppercase text-[11px]">
                                <th class="py-2.5 px-2.5 text-center w-10">#</th>
                                <th class="py-2.5 px-2.5 w-28">Bilty # *</th>
                                <th class="py-2.5 px-2.5 min-w-[200px] w-52">Customer (Receiver)</th>
                                <th class="py-2.5 px-2 text-center w-16">QTY</th>
                                <th class="py-2.5 px-2.5 w-32">Product</th>
                                <th class="py-2.5 px-2.5 w-32 text-right">Total Freight</th>
                                <th class="py-2.5 px-2 w-24 text-right">L (Labour)</th>
                                <th class="py-2.5 px-2 w-28 text-right">S (Service 150)</th>
                                <th class="py-2.5 px-2.5 w-28 text-right font-bold">Total (Rs.)</th>
                                <th class="py-2.5 px-2 text-center w-10">Del</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                            <template x-for="(row, index) in rows" :key="row.id">
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                                    <!-- Index -->
                                    <td class="py-2 px-2 text-center text-slate-400 font-mono text-[11px]" x-text="index + 1"></td>

                                    <!-- 1. Bilty # -->
                                    <td class="py-2 px-2">
                                        <input
                                            type="text"
                                            x-model="row.manual_bilty_no"
                                            :id="'cell_' + index + '_0'"
                                            @keydown="handleCellKeydown($event, index, 0)"
                                            placeholder="e.g. 1122"
                                            required
                                            class="w-full px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono font-bold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 uppercase"
                                        >
                                    </td>

                                    <!-- 2. Customer (Receiver) with Walk-in Account / Party Select & Name Input Underneath -->
                                    <td class="py-1.5 px-2 min-w-[210px] relative" x-data="{
                                        partyDropdownOpen: false,
                                        openUp: false,
                                        partySearch: '',
                                        checkPos() {
                                            const rect = $el.getBoundingClientRect();
                                            this.openUp = (window.innerHeight - rect.bottom) < 260;
                                        },
                                        get selectedParty() {
                                            return parties.find(p => p.id == row.party_id) || null;
                                        },
                                        get filteredParties() {
                                            const q = this.partySearch.toLowerCase().trim();
                                            if (!q) return parties;
                                            return parties.filter(p =>
                                                (p.name && p.name.toLowerCase().includes(q)) ||
                                                (p.phone && p.phone.toLowerCase().includes(q)) ||
                                                (p.city && p.city.toLowerCase().includes(q))
                                            );
                                        },
                                        selectParty(p) {
                                            const previous = this.selectedParty;
                                            if (!row.receiver_name || row.receiver_name === previous?.name || row.receiver_name === 'Walk-in Customer') {
                                                row.receiver_name = p?.name || '';
                                            }
                                            if (!row.receiver_phone || row.receiver_phone === previous?.phone) {
                                                row.receiver_phone = p?.phone || '';
                                            }
                                            if (!row.receiver_address || row.receiver_address === previous?.address?.slice(0, 255)) {
                                                row.receiver_address = p?.address?.slice(0, 255) || '';
                                            }
                                            row.party_id = p?.id || '';
                                            this.partyDropdownOpen = false;
                                            this.partySearch = '';
                                            scheduleAutosave();
                                        }
                                    }">
                                        <div class="space-y-1">
                                            <!-- Top: Party / Account Selector -->
                                            <div class="relative">
                                                <button
                                                    type="button"
                                                    @click="checkPos(); partyDropdownOpen = !partyDropdownOpen; if(partyDropdownOpen) { $nextTick(() => $refs.partySearchInput?.focus()); }"
                                                    @click.outside="partyDropdownOpen = false"
                                                    class="w-full px-2 py-1 rounded-md border text-[11px] text-left flex items-center justify-between gap-1 transition-colors cursor-pointer"
                                                    :class="row.party_id
                                                        ? 'border-accent-500/50 bg-accent-500/10 text-accent-700 dark:text-accent-300 font-bold'
                                                        : 'border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 text-slate-600 dark:text-slate-400 font-medium'"
                                                    title="Click to select registered party or keep walk-in customer"
                                                >
                                                    <div class="flex items-center gap-1.5 truncate">
                                                        <template x-if="!row.party_id">
                                                            <span class="inline-flex items-center gap-1 text-slate-500 dark:text-slate-400">
                                                                <i class="ri-user-line text-[11px] text-slate-400"></i>
                                                                <span>Walk-in Customer</span>
                                                            </span>
                                                        </template>
                                                        <template x-if="row.party_id">
                                                            <span class="inline-flex items-center gap-1 truncate">
                                                                <i class="ri-store-2-line text-[11px] text-accent-500"></i>
                                                                <span x-text="selectedParty ? selectedParty.name : 'Party Account'"></span>
                                                            </span>
                                                        </template>
                                                    </div>
                                                    <div class="flex items-center gap-1 shrink-0">
                                                        <template x-if="row.party_id">
                                                            <span
                                                                @click.stop="selectParty(null)"
                                                                class="hover:text-rose-500 p-0.5 rounded text-[10px] text-slate-400"
                                                                title="Switch back to Walk-in Customer"
                                                            >
                                                                <i class="ri-close-line"></i>
                                                            </span>
                                                        </template>
                                                        <i class="ri-arrow-down-s-line text-xs text-slate-400"></i>
                                                    </div>
                                                </button>

                                                <!-- Searchable Parties Dropdown Popover -->
                                                <div
                                                    x-show="partyDropdownOpen"
                                                    x-cloak
                                                    @click.outside="partyDropdownOpen = false"
                                                    :class="openUp ? 'bottom-full mb-1' : 'top-full mt-1'"
                                                    class="absolute left-0 w-64 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl p-2 z-50 text-xs"
                                                    style="display: none;"
                                                >
                                                    <!-- Search Input -->
                                                    <div class="relative mb-2">
                                                        <i class="ri-search-line absolute left-2 top-2 text-slate-400 text-xs"></i>
                                                        <input
                                                            type="text"
                                                            x-ref="partySearchInput"
                                                            x-model="partySearch"
                                                            @keydown.escape="partyDropdownOpen = false"
                                                            @keydown.enter.prevent="
                                                                if (filteredParties.length > 0) {
                                                                    selectParty(filteredParties[0]);
                                                                }
                                                            "
                                                            placeholder="Search party name, phone..."
                                                            autocomplete="off"
                                                            class="w-full pl-7 pr-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-xs focus:outline-none focus:border-accent-500"
                                                        >
                                                    </div>

                                                    <!-- Parties Options List -->
                                                    <div class="max-h-48 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                                                        <!-- Option 1: Walk-in Customer Account -->
                                                        <button
                                                            type="button"
                                                            @click="selectParty(null)"
                                                            class="w-full px-2 py-1.5 text-left hover:bg-slate-100 dark:hover:bg-slate-800 rounded flex items-center justify-between cursor-pointer transition-colors"
                                                            :class="!row.party_id ? 'bg-slate-100 dark:bg-slate-800 font-bold text-slate-900 dark:text-slate-100' : 'text-slate-600 dark:text-slate-400'"
                                                        >
                                                            <div class="flex items-center gap-1.5">
                                                                <i class="ri-user-line text-slate-400"></i>
                                                                <div>
                                                                    <span class="font-bold">Walk-in Customer</span>
                                                                    <span class="text-[10px] text-slate-400 block font-normal">Spot Cash / Single Account</span>
                                                                </div>
                                                            </div>
                                                            <template x-if="!row.party_id">
                                                                <i class="ri-check-line text-accent-500 font-bold"></i>
                                                            </template>
                                                        </button>

                                                        <!-- Registered Parties -->
                                                        <template x-for="p in filteredParties" :key="p.id">
                                                            <button
                                                                type="button"
                                                                @click="selectParty(p)"
                                                                class="w-full px-2 py-1.5 text-left hover:bg-accent-50 dark:hover:bg-accent-950/30 rounded flex items-center justify-between cursor-pointer transition-colors"
                                                                :class="row.party_id == p.id ? 'bg-accent-50 dark:bg-accent-950/40 text-accent-600 font-bold' : 'text-slate-800 dark:text-slate-200'"
                                                            >
                                                                <div class="flex flex-col truncate pr-1">
                                                                    <span class="font-medium text-slate-900 dark:text-slate-100" x-text="p.name"></span>
                                                                    <span class="text-[10px] text-slate-400" x-text="(p.city ? p.city + ' • ' : '') + (p.phone || '')"></span>
                                                                </div>
                                                                <template x-if="row.party_id == p.id">
                                                                    <i class="ri-check-line text-accent-500 font-bold shrink-0"></i>
                                                                </template>
                                                            </button>
                                                        </template>

                                                        <template x-if="filteredParties.length === 0">
                                                            <div class="p-2 text-center text-slate-400 text-[11px]">
                                                                No registered party match found
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Bottom: Customer Name Input -->
                                            <div>
                                                <input
                                                    type="text"
                                                    x-model="row.receiver_name"
                                                    :id="'cell_' + index + '_1'"
                                                    @keydown="handleCellKeydown($event, index, 1)"
                                                    :placeholder="row.party_id ? 'Party / Attn Name' : 'e.g. Ihsan (Customer Name)'"
                                                    class="w-full px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                                                >
                                                <input type="text" maxlength="255" x-model="row.receiver_address" placeholder="Receiver address" aria-label="Receiver address"
                                                    @input="scheduleAutosave()" class="mt-1 w-full px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs">
                                            </div>
                                        </div>
                                    </td>

                                    <!-- 4. Qty -->
                                    <td class="py-2 px-2 text-center">
                                        <input
                                            type="number"
                                            min="1"
                                            x-model.number="row.booked_packages"
                                            :id="'cell_' + index + '_3'"
                                            @keydown="handleCellKeydown($event, index, 3)"
                                            placeholder="1"
                                            class="w-full px-1.5 py-1.5 text-center rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono font-bold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                                        >
                                    </td>

                                    <!-- 5. Product -->
                                    <td class="py-2 px-2">
                                        <input
                                            type="text"
                                            x-model="row.item_name"
                                            :id="'cell_' + index + '_4'"
                                            @keydown="handleCellKeydown($event, index, 4)"
                                            placeholder="e.g. Carton"
                                            class="w-full px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                                        >
                                    </td>

                                    <!-- 6. L. Total (Supports numbers, e.g. 13750, or '13750 P' for Own Fleet) -->
                                    <td class="py-2 px-2">
                                        <div class="relative flex items-center">
                                            <button
                                                type="button"
                                                x-show="case_type === 'own_truck'"
                                                @click.stop="toggleRowPP(row)"
                                                :class="row.is_pp ? 'bg-emerald-500 text-white shadow-xs font-black' : 'bg-slate-100 dark:bg-slate-800 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 font-bold'"
                                                class="absolute left-1 px-1.5 py-0.5 rounded text-[10px] tracking-wider transition-all cursor-pointer z-10 select-none"
                                                title="Toggle Paid Bilty (PP / Origin Paid for Own Fleet)"
                                            >
                                                <span x-text="row.is_pp ? 'PP' : 'P'"></span>
                                            </button>
                                            <input
                                                type="text"
                                                x-model="row.freight_raw"
                                                @input="handleFreightInput(row)"
                                                :id="'cell_' + index + '_5'"
                                                @keydown="handleCellKeydown($event, index, 5)"
                                                :placeholder="case_type === 'own_truck' ? '2500 / 13750 P' : '2500'"
                                                class="w-full pr-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono font-bold text-right text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                                                :class="[
                                                    case_type === 'own_truck' ? 'pl-9' : 'px-2',
                                                    (case_type === 'own_truck' && row.is_pp) ? 'text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 border-emerald-500/40' : ''
                                                ]"
                                            >
                                        </div>
                                    </td>

                                    <!-- 7. Labour (L) -->
                                    <td class="py-2 px-2">
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            x-model="row.labour_amount"
                                            :id="'cell_' + index + '_6'"
                                            @keydown="handleCellKeydown($event, index, 6)"
                                            placeholder="0"
                                            class="w-full px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono text-right text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                                        >
                                    </td>

                                    <!-- 8. Service Charges (S) - Default Rs. 150 -->
                                    <td class="py-2 px-2">
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            x-model="row.other_charges"
                                            :id="'cell_' + index + '_7'"
                                            @keydown="handleCellKeydown($event, index, 7)"
                                            placeholder="150"
                                            class="w-full px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono text-right text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                                        >
                                    </td>

                                    <!-- 9. Total (Calculated) -->
                                    <td class="py-2 px-2 text-right font-mono font-bold text-slate-900 dark:text-slate-100 whitespace-nowrap">
                                        Rs. <span x-text="formatNumber(getRowNet(row))"></span>
                                    </td>

                                    <!-- Action: Delete -->
                                    <td class="py-2 px-2 text-center">
                                        <button
                                            type="button"
                                            @click="removeRow(index)"
                                            class="p-1 rounded-lg text-slate-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/20 transition-colors cursor-pointer"
                                            title="Delete row"
                                        >
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- Footer Action Bar -->
                <div class="p-4 bg-slate-50 dark:bg-slate-900/80 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="text-xs text-slate-500">
                        Total Ledger Entries: <strong class="text-slate-900 dark:text-slate-100 font-mono text-sm" x-text="rows.filter(r => r.manual_bilty_no && r.manual_bilty_no.trim() !== '').length"></strong> bilties.
                    </div>

                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            @click="addRow()"
                            class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                        >
                            + Add Row
                        </button>
                        <button
                            type="button"
                            @click="autosaveDraft()"
                            :disabled="isSavingDraft || isSubmitting"
                            class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 disabled:opacity-50 text-slate-700 dark:text-slate-200 font-semibold text-xs transition-all flex items-center gap-2 cursor-pointer"
                        >
                            <i class="ri-save-line text-sm" x-show="!isSavingDraft"></i>
                            <i class="ri-loader-4-line animate-spin text-sm" x-show="isSavingDraft" style="display: none;"></i>
                            <span x-text="isSavingDraft ? 'Saving Draft...' : 'Save Draft'"></span>
                        </button>
                        <button
                            type="submit"
                            :disabled="isSubmitting"
                            class="px-6 py-2.5 rounded-xl bg-accent-500 hover:bg-accent-600 disabled:opacity-50 text-white font-bold text-xs tracking-wide shadow-md transition-all flex items-center gap-2 cursor-pointer"
                        >
                            <i class="ri-check-line text-base" x-show="!isSubmitting"></i>
                            <i class="ri-loader-4-line animate-spin text-base" x-show="isSubmitting" style="display: none;"></i>
                            <span x-text="isSubmitting ? 'Saving Voucher & Builty Ledger...' : 'Save Inward Voucher & Print Options'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Alpine Script for Rapid Builty Ledger & Financial Math -->
    <script>
        function gateIntake(config) {
            return {
                vendors: config.vendors || [],
                paymentMethods: config.paymentMethods || [],
                parties: config.parties || [],
                deliveryStaff: config.deliveryStaff || [],
                draft: config.draft || null,
                code: config.draft?.code || '',
                case_type: config.draft?.case_type || 'own_truck', // Default to own fleet truck (Image 2)
                vendor_id: config.draft?.vendor_id || '',
                commission_rate: config.draft?.commission_rate !== undefined && config.draft?.commission_rate !== null ? config.draft.commission_rate : (config.draft?.case_type === 'vendor_truck' ? 6 : 15),
                commission_amount: config.draft?.commission_amount || '',
                goods_rent: config.draft?.goods_rent || '',
                paid_bilties_total: config.draft?.paid_bilties_total || '',
                truck_no: config.draft?.truck_no || '',
                origin_station: config.draft?.origin_station || config.defaultOrigin || '',
                arrival_date: (config.draft?.arrival_date ? String(config.draft.arrival_date).slice(0, 10) : null) || config.defaultDate,
                challan_no: config.draft?.challan_no || '',
                declared_voucher_amount: config.draft?.declared_voucher_amount || '',
                driver_name: config.draft?.driver_name || '',
                driver_phone: config.draft?.driver_phone || '',
                driver_paid_amount: config.draft?.driver_paid_amount || '',
                payment_method_id: config.draft?.payment_method_id || '',
                notes: config.draft?.notes || '',
                bulkRowCount: 15,
                isSubmitting: false,
                isSavingDraft: false,
                draftSavedAt: config.draft ? 'Loaded' : '',
                autosaveTimer: null,
                localStorageKey: 'demodelivery_voucher_draft',
                rows: [],

                init() {
                    if (this.draft && this.draft.bilties && this.draft.bilties.length > 0) {
                        this.rows = this.draft.bilties.map(b => ({
                            id: 'bilty_' + b.id,
                            manual_bilty_no: b.manual_bilty_no || '',
                            party_id: b.party_id || null,
                            receiver_name: b.receiver_name || '',
                            receiver_phone: b.receiver_phone || '',
                            receiver_address: b.receiver_address || '',
                            sender_name: b.sender_name || '',
                            booked_packages: b.booked_packages || 1,
                            item_name: b.item_name || '',
                            freight_raw: b.is_pp ? (b.freight_amount ? b.freight_amount + ' P' : 'P') : (b.freight_amount || ''),
                            freight_amount: b.freight_amount || 0,
                            is_pp: !!b.is_pp,
                            labour_amount: b.labour_amount || '',
                            other_charges: b.other_charges !== undefined && b.other_charges !== null ? b.other_charges : 150,
                            delivery_staff_id: b.delivery_staff_id || '',
                        }));
                    } else {
                        try { localStorage.removeItem(this.localStorageKey); } catch (e) {}
                        // Generate initial 10 clean rows with default Service (S) = 150
                        this.generateInitialRows(10);
                    }
                    if (!this.draft) {
                        this.onCommissionRateInput();
                    }
                },

                setCaseType(type) {
                    this.case_type = type;
                    if (type === 'own_truck') {
                        if (!this.commission_rate || this.commission_rate == 6) {
                            this.commission_rate = 15; // default 15% for own truck commission
                        }
                    } else {
                        if (!this.commission_rate || this.commission_rate == 15) {
                            this.commission_rate = 6; // default 6% for vendor truck delivery
                        }
                    }
                    this.onCommissionRateInput();
                    this.scheduleAutosave();
                },

                onCommissionRateInput() {
                    const rate = parseFloat(this.commission_rate) || 0;
                    if (this.case_type === 'own_truck') {
                        const basis = parseFloat(this.goods_rent) || 0;
                        this.commission_amount = Math.round(((basis * rate) / 100) * 100) / 100;
                    } else {
                        const basis = parseFloat(this.totalVoucher) || 0;
                        this.commission_amount = Math.round(((basis * rate) / 100) * 100) / 100;
                    }
                },

                onCommissionAmountInput() {
                    const amount = parseFloat(this.commission_amount) || 0;
                    if (this.case_type === 'own_truck') {
                        const basis = parseFloat(this.goods_rent) || 0;
                        this.commission_rate = basis > 0 ? Math.round(((amount / basis) * 100) * 100) / 100 : 0;
                    } else {
                        const basis = parseFloat(this.totalVoucher) || 0;
                        this.commission_rate = basis > 0 ? Math.round(((amount / basis) * 100) * 100) / 100 : 0;
                    }
                },

                onGoodsRentInput() {
                    if (this.case_type === 'own_truck') {
                        this.onCommissionRateInput();
                    }
                },

                createEmptyRow() {
                    return {
                        id: 'bilty_' + Date.now() + '_' + Math.random().toString(36).substring(2, 7),
                        manual_bilty_no: '',
                        party_id: null,
                        receiver_name: '',
                        receiver_phone: '',
                        receiver_address: '',
                        sender_name: '',
                        booked_packages: 1,
                        item_name: '',
                        freight_raw: '',
                        freight_amount: 0,
                        is_pp: false,
                        labour_amount: '',
                        other_charges: 150, // Image 1 Note: "fix service charges 150"
                        delivery_staff_id: '',
                    };
                },

                generateInitialRows(count) {
                    const newRows = [];
                    for (let i = 0; i < count; i++) {
                        newRows.push(this.createEmptyRow());
                    }
                    this.rows = newRows;
                },

                generateBulkRows() {
                    const count = Math.max(1, parseInt(this.bulkRowCount, 10) || 15);
                    const filledRows = this.rows.filter(r => r.manual_bilty_no && r.manual_bilty_no.trim() !== '');
                    const needed = Math.max(0, count - filledRows.length);
                    for (let i = 0; i < needed; i++) {
                        filledRows.push(this.createEmptyRow());
                    }
                    this.rows = filledRows;
                    this.$nextTick(() => {
                        if (this.case_type === 'vendor_truck') {
                            this.onCommissionRateInput();
                        }
                        const firstCell = document.getElementById('cell_0_0');
                        if (firstCell) firstCell.focus();
                    });
                },

                addRow() {
                    this.rows.push(this.createEmptyRow());
                    this.$nextTick(() => {
                        const lastIndex = this.rows.length - 1;
                        const cell = document.getElementById('cell_' + lastIndex + '_0');
                        if (cell) cell.focus();
                    });
                },

                removeRow(index) {
                    if (this.rows.length > 1) {
                        this.rows.splice(index, 1);
                    } else {
                        this.rows[0] = this.createEmptyRow();
                    }
                    if (this.case_type === 'vendor_truck') {
                        this.$nextTick(() => this.onCommissionRateInput());
                    }
                    this.scheduleAutosave();
                },

                handleFreightInput(row) {
                    const raw = (row.freight_raw || '').toString().trim();
                    const upper = raw.toUpperCase();

                    // Detect presence of P or PP (Strictly for Case 1: Own Fleet Truck with 15% commission)
                    const hasP = (this.case_type === 'own_truck') && (
                        /\b(P|PP)\b/i.test(upper) || upper.endsWith('P') || upper.endsWith('PP') || upper.startsWith('P') || upper.startsWith('PP')
                    );

                    // Extract numbers (ignoring P, letters, commas)
                    const cleaned = raw.replace(/[^0-9.]/g, '');
                    const parsed = parseFloat(cleaned);

                    if (!isNaN(parsed) && parsed > 0) {
                        row.freight_amount = parsed;
                    } else if (cleaned === '' || cleaned === '0') {
                        row.freight_amount = 0;
                    }

                    if (hasP) {
                        row.is_pp = true;
                    } else {
                        row.is_pp = false;
                    }

                    if (this.case_type === 'vendor_truck') {
                        this.onCommissionRateInput();
                    }
                },

                toggleRowPP(row) {
                    if (this.case_type !== 'own_truck') return;
                    row.is_pp = !row.is_pp;
                    const amount = parseFloat(row.freight_amount) || 0;
                    if (row.is_pp) {
                        if (amount > 0) {
                            row.freight_raw = amount + ' P';
                        } else if (!row.freight_raw || row.freight_raw.trim() === '') {
                            row.freight_raw = 'P';
                        } else if (!row.freight_raw.toUpperCase().includes('P')) {
                            row.freight_raw = row.freight_raw.trim() + ' P';
                        }
                    } else {
                        if (amount > 0) {
                            row.freight_raw = String(amount);
                        } else {
                            row.freight_raw = '';
                        }
                    }
                    this.scheduleAutosave();
                },

                onVendorChange(vendorId) {
                    if (vendorId) {
                        const v = this.vendors.find(item => String(item.id) === String(vendorId));
                        if (v && v.city && (!this.origin_station || this.origin_station === 'Lahore')) {
                            this.origin_station = v.city;
                        }
                    }
                    this.scheduleAutosave();
                },

                getRowNet(row) {
                    const labour = parseFloat(row.labour_amount) || 0;
                    const other = parseFloat(row.other_charges) || 0;
                    if (row.is_pp) {
                        // Consignee owes only Labour + Service at Gujranwala counter
                        return labour + other;
                    }
                    const freight = parseFloat(row.freight_amount) || 0;
                    return freight + labour + other;
                },

                get voucherTotal() {
                    return this.totalVoucher;
                },

                get totalVoucher() {
                    return this.rows.reduce((sum, r) => sum + (parseFloat(r.freight_amount) || 0), 0);
                },

                get computedPaidBiltiesTotal() {
                    return this.rows.filter(r => r.is_pp).reduce((sum, r) => sum + (parseFloat(r.freight_amount) || 0), 0);
                },

                get effectivePaidBiltiesTotal() {
                    if (this.paid_bilties_total !== '' && this.paid_bilties_total !== null) {
                        return parseFloat(this.paid_bilties_total) || 0;
                    }
                    return this.computedPaidBiltiesTotal;
                },

                // Case 1 Math: (Total Voucher - Rent of Goods - Paid Bilties)
                get case1Subtotal() {
                    const rent = parseFloat(this.goods_rent) || 0;
                    const paid = this.effectivePaidBiltiesTotal;
                    return Math.round((this.totalVoucher - rent - paid) * 100) / 100;
                },

                get computedCommissionAmount() {
                    const rate = parseFloat(this.commission_rate) || 0;
                    if (this.case_type === 'own_truck') {
                        // Commission on rent of goods (e.g. 15%-17% of rent) or subtotal
                        const base = (parseFloat(this.goods_rent) || 0);
                        return Math.round((base * rate) / 100 * 100) / 100;
                    } else {
                        // 6% delivery commission on total voucher
                        return Math.round((this.totalVoucher * rate) / 100 * 100) / 100;
                    }
                },

                get effectiveCommissionAmount() {
                    if (this.commission_amount !== '' && this.commission_amount !== null) {
                        return parseFloat(this.commission_amount) || 0;
                    }
                    return this.computedCommissionAmount;
                },

                // Case 1: Subtotal + Commission (Added) - Driver Cash
                get grossCase1Payable() {
                    return Math.round((this.case1Subtotal + this.effectiveCommissionAmount) * 100) / 100;
                },
                get case1NetPayable() {
                    const driverCash = parseFloat(this.driver_paid_amount) || 0;
                    return Math.max(0, Math.round((this.grossCase1Payable - driverCash) * 100) / 100);
                },

                // Case 2: Total Voucher - Commission (Deducted) - Driver Cash
                get grossCase2Payable() {
                    return Math.max(0, Math.round((this.totalVoucher - this.effectiveCommissionAmount) * 100) / 100);
                },
                get case2NetPayable() {
                    const driverCash = parseFloat(this.driver_paid_amount) || 0;
                    return Math.max(0, Math.round((this.grossCase2Payable - driverCash) * 100) / 100);
                },

                get localAdditionTotal() {
                    return this.rows.reduce((sum, r) => sum + (parseFloat(r.labour_amount) || 0) + (parseFloat(r.other_charges) || 0), 0);
                },

                get declaredVoucherDiff() {
                    const declared = parseFloat(this.declared_voucher_amount) || 0;
                    const bilties = parseFloat(this.totalVoucher) || 0;
                    return Math.round((bilties - declared) * 100) / 100;
                },

                get declaredVoucherComparison() {
                    const declared = parseFloat(this.declared_voucher_amount) || 0;
                    const bilties = parseFloat(this.totalVoucher) || 0;
                    if (declared <= 0) {
                        return { status: 'none', diff: 0, pct: 0 };
                    }
                    const diff = Math.round((bilties - declared) * 100) / 100;
                    const absDiff = Math.abs(diff);
                    const pct = declared > 0 ? (absDiff / declared) * 100 : 0;

                    if (absDiff < 0.01) {
                        return { status: 'matched', diff, pct, label: 'Balanced' };
                    } else if (pct > 20 || absDiff > 50000) {
                        return { status: 'major', diff, pct, label: 'Major Discrepancy' };
                    } else {
                        return { status: 'minor', diff, pct, label: 'Minor Difference' };
                    }
                },

                formatNumber(val) {
                    return (parseFloat(val) || 0).toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                },

                handleCellKeydown(event, rowIndex, colIndex) {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        if (colIndex < 8) {
                            // Move across cells in same row
                            const nextCell = document.getElementById('cell_' + rowIndex + '_' + (colIndex + 1));
                            if (nextCell) nextCell.focus();
                        } else {
                            // On last cell (Local D.Boy), jump to Bilty # of next row
                            if (rowIndex < this.rows.length - 1) {
                                const nextRowCell = document.getElementById('cell_' + (rowIndex + 1) + '_0');
                                if (nextRowCell) nextRowCell.focus();
                            } else {
                                this.addRow();
                            }
                        }
                    }
                },

                handleGlobalKeydown(event) {
                    if (event.ctrlKey && event.key === 'Enter') {
                        event.preventDefault();
                        this.submitVoucher();
                    }
                },

                saveLocalBackup() {
                    if (this.code) {
                        return;
                    }
                    try {
                        localStorage.setItem(this.localStorageKey, JSON.stringify({
                            case_type: this.case_type,
                            vendor_id: this.vendor_id,
                            commission_rate: this.commission_rate,
                            commission_amount: this.commission_amount,
                            goods_rent: this.goods_rent,
                            paid_bilties_total: this.paid_bilties_total,
                            truck_no: this.truck_no,
                            origin_station: this.origin_station,
                            arrival_date: this.arrival_date,
                            challan_no: this.challan_no,
                            declared_voucher_amount: this.declared_voucher_amount,
                            driver_name: this.driver_name,
                            driver_phone: this.driver_phone,
                            driver_paid_amount: this.driver_paid_amount,
                            payment_method_id: this.payment_method_id,
                            notes: this.notes,
                            rows: this.rows,
                        }));
                    } catch (e) {}
                },

                scheduleAutosave() {
                    if (this.isSubmitting) {
                        return;
                    }
                    clearTimeout(this.autosaveTimer);
                    this.autosaveTimer = setTimeout(() => {
                        this.autosaveDraft();
                    }, 2000);
                },

                buildPayload(selectedRows) {
                    return {
                        code: this.code,
                        case_type: this.case_type,
                        vendor_id: this.vendor_id || null,
                        commission_rate: this.commission_rate !== '' ? (parseFloat(this.commission_rate) || 0) : 0,
                        commission_amount: this.effectiveCommissionAmount,
                        commission_type: this.case_type === 'own_truck' ? 'add' : 'deduct',
                        goods_rent: parseFloat(this.goods_rent) || 0,
                        paid_bilties_total: this.effectivePaidBiltiesTotal,
                        subtotal_balance: this.case_type === 'own_truck' ? this.case1Subtotal : this.grossCase2Payable,
                        net_vendor_payable: this.case_type === 'own_truck' ? this.case1NetPayable : this.case2NetPayable,
                        truck_no: this.truck_no,
                        origin_station: this.origin_station,
                        arrival_date: this.arrival_date,
                        challan_no: this.challan_no,
                        declared_voucher_amount: parseFloat(this.declared_voucher_amount) || 0,
                        driver_name: this.driver_name,
                        driver_phone: this.driver_phone,
                        driver_paid_amount: this.driver_paid_amount || 0,
                        payment_method_id: this.payment_method_id || null,
                        notes: this.notes,
                        declared_bilty_count: selectedRows.length,
                        bilties: selectedRows.map(r => ({
                            manual_bilty_no: (r.manual_bilty_no || '').trim(),
                            party_id: r.party_id || null,
                            receiver_name: r.receiver_name ? r.receiver_name.trim() : 'Walk-in Customer',
                            receiver_phone: r.receiver_phone || null,
                            receiver_address: r.receiver_address || null,
                            sender_name: r.sender_name ? r.sender_name.trim() : (this.origin_station + ' Hub'),
                            booked_packages: parseInt(r.booked_packages, 10) || 1,
                            received_packages: parseInt(r.booked_packages, 10) || 1,
                            item_name: r.item_name ? r.item_name.trim() : 'General Goods',
                            freight_amount: parseFloat(r.freight_amount) || 0,
                            labour_amount: parseFloat(r.labour_amount) || 0,
                            other_charges: (r.other_charges !== '' && r.other_charges !== null && r.other_charges !== undefined && !isNaN(parseFloat(r.other_charges))) ? parseFloat(r.other_charges) : 150,
                            is_pp: (this.case_type === 'own_truck') ? !!r.is_pp : false,
                            payment_type: r.party_id ? 'monthly_credit' : 'to_pay',
                            delivery_staff_id: r.delivery_staff_id || null
                        }))
                    };
                },

                autosaveDraft() {
                    if (this.isSubmitting || this.isSavingDraft) {
                        return;
                    }
                    const draftRows = this.rows.filter(r =>
                        (r.manual_bilty_no && r.manual_bilty_no.trim() !== '') ||
                        (r.receiver_name && r.receiver_name.trim() !== '') ||
                        (r.item_name && r.item_name.trim() !== '') ||
                        (parseFloat(r.freight_amount) || 0) > 0
                    );
                    const payload = this.buildPayload(draftRows);
                    this.isSavingDraft = true;

                    fetch('{{ route("truck-arrivals.autosave") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.isSavingDraft = false;
                        if (data && data.status && data.data && data.data.code) {
                            this.code = data.data.code;
                            window.history.replaceState({}, '', '/vouchers/draft/' + data.data.code);
                            this.draftSavedAt = data.data.saved_at || new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                            try {
                                localStorage.removeItem(this.localStorageKey);
                            } catch (e) {}
                        }
                    })
                    .catch(() => {
                        this.isSavingDraft = false;
                    });
                },

                saveAndNewUrgent() {
                    if (this.isSubmitting || this.isSavingDraft) {
                        return;
                    }
                    clearTimeout(this.autosaveTimer);
                    const draftRows = this.rows.filter(r =>
                        (r.manual_bilty_no && r.manual_bilty_no.trim() !== '') ||
                        (r.receiver_name && r.receiver_name.trim() !== '') ||
                        (r.item_name && r.item_name.trim() !== '') ||
                        (parseFloat(r.freight_amount) || 0) > 0
                    );
                    const payload = this.buildPayload(draftRows);
                    this.isSavingDraft = true;

                    fetch('{{ route("truck-arrivals.autosave") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    })
                    .then(res => res.json())
                    .then(() => {
                        try {
                            localStorage.removeItem(this.localStorageKey);
                        } catch (e) {}
                        window.location.href = '{{ route("truck-arrivals.create") }}';
                    })
                    .catch(() => {
                        this.isSavingDraft = false;
                    });
                },

                submitVoucher() {
                    const validRows = this.rows.filter(r => r.manual_bilty_no && r.manual_bilty_no.trim() !== '');
                    if (validRows.length === 0) {
                        alert('Please enter at least one bilty with a Bilty Number.');
                        return;
                    }

                    if (!this.truck_no) {
                        alert('Please enter the Truck Plate Number.');
                        return;
                    }

                    if (!this.challan_no) {
                        alert('Please enter the Voucher / Challan Number.');
                        return;
                    }

                    clearTimeout(this.autosaveTimer);
                    this.isSubmitting = true;

                    const payload = this.buildPayload(validRows);

                    fetch('{{ route("truck-arrivals.store") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    })
                    .then(async res => {
                        const data = await res.json().catch(() => ({}));
                        return { ok: res.ok, data };
                    })
                    .then(({ ok, data }) => {
                        if (ok && data && data.status) {
                            try {
                                localStorage.removeItem(this.localStorageKey);
                            } catch (e) {}
                            window.location.href = data.redirect_url;
                        } else {
                            this.isSubmitting = false;
                            const firstError = data?.errors ? Object.values(data.errors).flat()[0] : null;
                            alert(firstError || data?.message || 'Error saving inward voucher.');
                        }
                    })
                    .catch(err => {
                        this.isSubmitting = false;
                        console.error(err);
                        alert('An unexpected error occurred. Please check your data and retry.');
                    });
                }
            };
        }
    </script>
</x-layouts.dashboard>
