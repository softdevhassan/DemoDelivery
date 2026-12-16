<x-layouts.dashboard :title="'Edit Voucher: ' . ($manifest->challan_no ?: $manifest->code)">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mb-1">
                <a href="{{ route('truck-arrivals.index') }}" class="hover:text-accent-500 transition-colors">Vouchers</a>
                <i class="ri-arrow-right-s-line"></i>
                <a href="{{ route('truck-arrivals.show', $manifest->code) }}" class="hover:text-accent-500 transition-colors">{{ $manifest->code }}</a>
                <i class="ri-arrow-right-s-line"></i>
                <span class="text-slate-800 dark:text-slate-200 font-medium">Edit Voucher</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2.5">
                <i class="ri-edit-box-line text-accent-500"></i>
                <span>Edit Voucher & Manifest Header</span>
            </h1>
        </div>
        <div class="flex items-center gap-2">
            <a
                href="{{ route('truck-arrivals.show', $manifest->code) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 transition-colors"
            >
                <i class="ri-arrow-left-line"></i>
                <span>Back to Manifest</span>
            </a>
        </div>
    </x-slot:header>

    @php
        $biltiesTotalFreight = (float) $manifest->bilties->sum('freight_amount');
        $initialDeclared = (float) old('declared_voucher_amount', $manifest->declared_voucher_amount ?: $manifest->origin_total);
    @endphp

    <div class="space-y-6" x-data="{
        declared_voucher_amount: {{ Js::from($initialDeclared) }},
        biltiesTotal: {{ Js::from($biltiesTotalFreight) }},
        formatNumber(val) {
            return (parseFloat(val) || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        },
        get diff() {
            const declared = parseFloat(this.declared_voucher_amount) || 0;
            return Math.round((this.biltiesTotal - declared) * 100) / 100;
        },
        get comparison() {
            const declared = parseFloat(this.declared_voucher_amount) || 0;
            if (declared <= 0) {
                return { status: 'none', diff: 0, pct: 0, label: 'Not Set' };
            }
            const diff = Math.round((this.biltiesTotal - declared) * 100) / 100;
            const absDiff = Math.abs(diff);
            const pct = declared > 0 ? (absDiff / declared) * 100 : 0;

            if (absDiff < 0.01) {
                return { status: 'matched', diff, pct, label: 'Balanced' };
            } else if (pct > 20 || absDiff > 50000) {
                return { status: 'major', diff, pct, label: 'Major Discrepancy' };
            } else {
                return { status: 'minor', diff, pct, label: 'Minor Difference' };
            }
        }
    }">
        <!-- Edit Form Card -->
        <form
            method="POST"
            action="{{ route('truck-arrivals.update', $manifest->code) }}"
            class="p-6 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 space-y-6"
        >
            @csrf
            @method('PUT')

            <div class="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800/80">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-accent-500/10 text-accent-500 border border-accent-500/20 flex items-center justify-center font-bold text-sm">
                        <i class="ri-truck-line text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">
                            Voucher #{{ $manifest->challan_no ?: $manifest->code }}
                        </h2>
                        <span class="text-xs text-slate-500 dark:text-slate-400">
                            Manifest Code: <strong class="font-mono text-accent-600 dark:text-accent-400">{{ $manifest->code }}</strong>
                        </span>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-lg text-xs font-semibold uppercase tracking-wider bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                    Status: {{ ucwords(str_replace('_', ' ', $manifest->status)) }}
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <!-- Transporter / Vendor -->
                <div>
                    <label for="vendor_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Transporter / Vendor
                    </label>
                    <select
                        id="vendor_id"
                        name="vendor_id"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                    >
                        <option value="">-- No Vendor / Internal --</option>
                        @foreach ($vendors as $vendor)
                            <option
                                value="{{ $vendor->id }}"
                                {{ old('vendor_id', $manifest->vendor_id) == $vendor->id ? 'selected' : '' }}
                            >
                                {{ $vendor->name }} ({{ $vendor->city ?: 'All Pakistan' }})
                            </option>
                        @endforeach
                    </select>
                    @error('vendor_id')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Vehicle / Truck Plate Number -->
                <div>
                    <label for="truck_no" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Vehicle Number / Truck Plate
                    </label>
                    <input
                        id="truck_no"
                        type="text"
                        name="truck_no"
                        placeholder="e.g. TTA-451 or LES-18-5420"
                        value="{{ old('truck_no', $manifest->truck_no ?? $manifest->truck?->truck_no) }}"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors uppercase font-mono font-bold"
                    />
                    @error('truck_no')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Arrival Date -->
                <div>
                    <label for="arrival_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Arrival Date <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="arrival_date"
                        type="date"
                        name="arrival_date"
                        required
                        value="{{ old('arrival_date', $manifest->arrival_date ? $manifest->arrival_date->format('Y-m-d') : '') }}"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                    />
                    @error('arrival_date')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Voucher Number -->
                <div>
                    <label for="challan_no" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Voucher / Manifest #
                    </label>
                    <input
                        id="challan_no"
                        type="text"
                        name="challan_no"
                        placeholder="e.g. LHR-2611-01"
                        value="{{ old('challan_no', $manifest->challan_no) }}"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                    />
                    @error('challan_no')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Declared Voucher Amount -->
                <div>
                    <label for="declared_voucher_amount" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5 flex items-center justify-between">
                        <span>Declared Voucher (Rs)</span>
                        <span class="text-[10px] text-slate-400 font-normal">Challan Total</span>
                    </label>
                    <input
                        id="declared_voucher_amount"
                        type="number"
                        step="0.01"
                        min="0"
                        name="declared_voucher_amount"
                        x-model="declared_voucher_amount"
                        placeholder="e.g. 85000"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors font-mono font-bold text-right"
                    />
                    @error('declared_voucher_amount')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror

                    <!-- Live Comparison Indicator Badge -->
                    <div x-show="parseFloat(declared_voucher_amount) > 0" class="mt-2" x-cloak>
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition-all"
                            :class="{
                                'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/30': comparison.status === 'matched',
                                'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/30': comparison.status === 'minor',
                                'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/30 font-bold animate-pulse': comparison.status === 'major'
                            }"
                        >
                            <template x-if="comparison.status === 'matched'">
                                <i class="ri-checkbox-circle-line text-emerald-500"></i>
                            </template>
                            <template x-if="comparison.status === 'minor'">
                                <i class="ri-alert-line text-amber-500"></i>
                            </template>
                            <template x-if="comparison.status === 'major'">
                                <i class="ri-error-warning-line text-rose-500"></i>
                            </template>
                            <span>
                                Declared: Rs <span x-text="formatNumber(declared_voucher_amount)"></span>
                                | Bilties Total: Rs <span x-text="formatNumber(biltiesTotal)"></span>
                                | Diff: <span x-text="(diff >= 0 ? '+' : '') + formatNumber(diff)"></span>
                            </span>
                        </span>
                    </div>
                </div>

                <!-- Origin Station -->
                <div>
                    <label for="origin_station" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Origin Station <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="origin_station"
                        type="text"
                        name="origin_station"
                        required
                        placeholder="e.g. Origin Hub"
                        value="{{ old('origin_station', $manifest->origin_station) }}"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                    />
                    @error('origin_station')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Driver Name -->
                <div>
                    <label for="driver_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Driver Name
                    </label>
                    <input
                        id="driver_name"
                        type="text"
                        name="driver_name"
                        placeholder="e.g. Tariq Mahmood"
                        value="{{ old('driver_name', $manifest->driver_name) }}"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                    />
                    @error('driver_name')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Driver Phone -->
                <div>
                    <label for="driver_phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Driver Phone No
                    </label>
                    <input
                        id="driver_phone"
                        type="text"
                        name="driver_phone"
                        placeholder="e.g. 03000000000"
                        value="{{ old('driver_phone', $manifest->driver_phone) }}"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                    />
                    @error('driver_phone')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Notes -->
            <div>
                <label for="notes" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                    Operational Notes / Remarks
                </label>
                <textarea
                    id="notes"
                    name="notes"
                    rows="3"
                    placeholder="Add any manifest instructions, gate pass details or unloading remarks..."
                    class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                >{{ old('notes', $manifest->notes) }}</textarea>
                @error('notes')
                    <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Submit Action Footer -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                <a
                    href="{{ route('truck-arrivals.show', $manifest->code) }}"
                    class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-semibold transition-colors"
                >
                    Cancel
                </a>
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-semibold text-xs transition-colors flex items-center gap-2"
                >
                    <i class="ri-save-line text-base"></i>
                    <span>Save Voucher Changes</span>
                </button>
            </div>
        </form>

        <!-- Linked Bilties Table (Quick Edit Bilty Access) -->
        <div class="p-6 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                        <i class="ri-article-line text-accent-500"></i>
                        <span>Linked Bilties ({{ $manifest->bilties->count() }})</span>
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Click 'Edit Bilty' on any entry below to modify consignment items, packages, or billing charges.
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/70">
                            <th class="py-2.5 px-3 font-semibold text-slate-700 dark:text-slate-300">Bilty #</th>
                            <th class="py-2.5 px-3 font-semibold text-slate-700 dark:text-slate-300">System Code</th>
                            <th class="py-2.5 px-3 font-semibold text-slate-700 dark:text-slate-300">Receiver</th>
                            <th class="py-2.5 px-3 font-semibold text-slate-700 dark:text-slate-300">Item</th>
                            <th class="py-2.5 px-3 font-semibold text-slate-700 dark:text-slate-300 text-center">Pkgs</th>
                            <th class="py-2.5 px-3 font-semibold text-slate-700 dark:text-slate-300 text-right">Net Amount</th>
                            <th class="py-2.5 px-3 font-semibold text-slate-700 dark:text-slate-300">Delivery Status</th>
                            <th class="py-2.5 px-3 font-semibold text-slate-700 dark:text-slate-300 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($manifest->bilties as $bilty)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="py-2.5 px-3 font-mono font-bold text-slate-900 dark:text-slate-100">
                                    #{{ $bilty->manual_bilty_no }}
                                </td>
                                <td class="py-2.5 px-3 font-mono text-slate-500 dark:text-slate-400">
                                    {{ $bilty->code }}
                                </td>
                                <td class="py-2.5 px-3 font-medium text-slate-800 dark:text-slate-200">
                                    {{ $bilty->receiver_name }}
                                </td>
                                <td class="py-2.5 px-3 text-slate-600 dark:text-slate-400">
                                    {{ $bilty->item_name }}
                                </td>
                                <td class="py-2.5 px-3 text-center font-bold text-slate-800 dark:text-slate-200">
                                    {{ $bilty->received_packages }} / {{ $bilty->booked_packages }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900 dark:text-slate-100">
                                    Rs {{ number_format((float) $bilty->net_amount, 2) }}
                                </td>
                                <td class="py-2.5 px-3">
                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-semibold uppercase
                                        @if($bilty->delivery_status === 'delivered') bg-emerald-500/10 text-emerald-600 border border-emerald-500/20
                                        @elseif($bilty->delivery_status === 'out_for_delivery') bg-sky-500/10 text-sky-600 border border-sky-500/20
                                        @else bg-amber-500/10 text-amber-600 border border-amber-500/20 @endif">
                                        {{ str_replace('_', ' ', $bilty->delivery_status) }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-right">
                                    <a
                                        href="{{ route('bilties.edit', $bilty->code) }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-accent-500/10 hover:bg-accent-500/20 text-accent-600 dark:text-accent-400 font-semibold text-[11px] transition-colors"
                                    >
                                        <i class="ri-edit-line"></i>
                                        <span>Edit Bilty</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-4 text-center text-slate-400">
                                    No bilties recorded in this manifest.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.dashboard>

