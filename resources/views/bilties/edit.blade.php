<x-layouts.dashboard :title="'Edit Bilty #' . $bilty->manual_bilty_no . ' — ' . $bilty->code">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mb-1">
                <a href="{{ route('bilties.index') }}" class="hover:text-accent-500 transition-colors">Bilties</a>
                <i class="ri-arrow-right-s-line"></i>
                <a href="{{ route('bilties.show', $bilty->code) }}" class="hover:text-accent-500 transition-colors">#{{ $bilty->manual_bilty_no }}</a>
                <i class="ri-arrow-right-s-line"></i>
                <span class="text-slate-800 dark:text-slate-200 font-medium">Edit Bilty</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2.5">
                <i class="ri-edit-box-line text-accent-500"></i>
                <span>Edit Bilty #{{ $bilty->manual_bilty_no }}</span>
            </h1>
        </div>
        <div class="flex items-center gap-2">
            <a
                href="{{ route('bilties.show', $bilty->code) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 transition-colors"
            >
                <i class="ri-arrow-left-line"></i>
                <span>Back to Bilty</span>
            </a>
        </div>
    </x-slot:header>

    @php
        $truckArrival = $bilty->truckArrival;
    @endphp

    <div
        x-data="{
            booked: {{ (int) old('booked_packages', $bilty->booked_packages) }},
            received: {{ (int) old('received_packages', $bilty->received_packages) }},
            freight: {{ (float) old('freight_amount', $bilty->freight_amount) }},
            labour: {{ (float) old('labour_amount', $bilty->labour_amount) }},
            other: {{ (float) old('other_charges', $bilty->other_charges) }},
            paid: {{ (float) $bilty->paid_amount }},
            paymentType: '{{ old('payment_type', $bilty->payment_type) }}',
            get shortage() {
                return Math.max(0, (parseInt(this.booked) || 0) - (parseInt(this.received) || 0));
            },
            get net() {
                return (parseFloat(this.freight) || 0) + (parseFloat(this.labour) || 0) + (parseFloat(this.other) || 0);
            },
            get balance() {
                if (this.paymentType === 'paid') return 0;
                return Math.max(0, this.net - (parseFloat(this.paid) || 0));
            }
        }"
        class="space-y-6"
    >
        <!-- Manifest & Truck Badge Banner -->
        @if ($truckArrival)
            <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-accent-500/10 text-accent-500 flex items-center justify-center font-bold">
                        <i class="ri-truck-line text-lg"></i>
                    </div>
                    <div>
                        <span class="font-bold text-slate-900 dark:text-slate-100">
                            Parent Voucher: #{{ $truckArrival->challan_no ?: $truckArrival->code }}
                        </span>
                        <span class="text-slate-500 dark:text-slate-400 block">
                            Truck {{ $truckArrival->truck->truck_no ?? 'Fleet' }} • {{ $truckArrival->origin_station }} • {{ $truckArrival->arrival_date ? $truckArrival->arrival_date->format('d-M-Y') : '—' }}
                        </span>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a
                        href="{{ route('truck-arrivals.show', $truckArrival->code) }}"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-semibold text-xs transition-colors"
                    >
                        View Manifest
                    </a>
                </div>
            </div>
        @endif

        <!-- Main Edit Form -->
        <form
            method="POST"
            action="{{ route('bilties.update', $bilty->code) }}"
            class="p-6 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 space-y-6"
        >
            @csrf
            @method('PUT')

            <!-- Section 1: Basic Identifiers & Parties -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-accent-600 dark:text-accent-400 mb-3 flex items-center gap-2">
                    <i class="ri-file-list-3-line"></i>
                    <span>1. Bilty & Parties</span>
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="manual_bilty_no" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Manual Bilty # <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="manual_bilty_no"
                            type="text"
                            name="manual_bilty_no"
                            required
                            placeholder="e.g. 5042"
                            value="{{ old('manual_bilty_no', $bilty->manual_bilty_no) }}"
                            class="w-full px-3.5 py-2.5 text-sm font-mono font-bold rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        />
                        @error('manual_bilty_no')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="receiver_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Receiver Name <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="receiver_name"
                            type="text"
                            name="receiver_name"
                            required
                            dir="auto"
                            placeholder="e.g. Asif Autos"
                            value="{{ old('receiver_name', $bilty->receiver_name) }}"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        />
                        @error('receiver_name')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="sender_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Sender Name (Optional)
                        </label>
                        <input
                            id="sender_name"
                            type="text"
                            name="sender_name"
                            dir="auto"
                            placeholder="e.g. Lahore Booking Office"
                            value="{{ old('sender_name', $bilty->sender_name) }}"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        />
                        @error('sender_name')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="party_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Party / Account (Optional)
                        </label>
                        <select
                            id="party_id"
                            name="party_id"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        >
                            <option value="">— Direct / Walk-In Customer —</option>
                            @foreach ($parties as $party)
                                <option
                                    value="{{ $party->id }}"
                                    {{ old('party_id', $bilty->party_id) == $party->id ? 'selected' : '' }}
                                >
                                    {{ $party->name }} ({{ $party->city ?: 'Local' }})
                                </option>
                            @endforeach
                        </select>
                        @error('party_id')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="receiver_phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Receiver Phone #
                        </label>
                        <input
                            id="receiver_phone"
                            type="text"
                            name="receiver_phone"
                            placeholder="e.g. 03000000000"
                            value="{{ old('receiver_phone', $bilty->receiver_phone) }}"
                            class="w-full px-3.5 py-2.5 text-sm font-mono rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        />
                        @error('receiver_phone')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="receiver_address" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Delivery Address
                        </label>
                        <input
                            id="receiver_address"
                            type="text"
                            name="receiver_address"
                            placeholder="e.g. Shop #12, City Market, Gujranwala"
                            value="{{ old('receiver_address', $bilty->receiver_address) }}"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        />
                        @error('receiver_address')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            System Generated Code
                        </label>
                        <input
                            type="text"
                            disabled
                            value="{{ $bilty->code }}"
                            class="w-full px-3.5 py-2.5 text-sm font-mono rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-100 dark:bg-slate-900 text-slate-500 dark:text-slate-400 cursor-not-allowed"
                        />
                    </div>
                </div>
            </div>

            <!-- Section 2: Cargo, Packages & Weight -->
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800">
                <h3 class="text-xs font-bold uppercase tracking-wider text-accent-600 dark:text-accent-400 mb-3 flex items-center gap-2">
                    <i class="ri-box-3-line"></i>
                    <span>2. Packages, Item & Weight</span>
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label for="booked_packages" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Booked Pkgs <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="booked_packages"
                            type="number"
                            min="1"
                            name="booked_packages"
                            required
                            x-model.number="booked"
                            class="w-full px-3.5 py-2.5 text-sm font-bold text-center rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        />
                        @error('booked_packages')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="received_packages" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Received Pkgs <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="received_packages"
                            type="number"
                            min="0"
                            name="received_packages"
                            required
                            x-model.number="received"
                            class="w-full px-3.5 py-2.5 text-sm font-bold text-center rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        />
                        @error('received_packages')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="item_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Item Name <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="item_name"
                            type="text"
                            name="item_name"
                            required
                            dir="auto"
                            placeholder="e.g. Auto Spare Parts / Cartons"
                            value="{{ old('item_name', $bilty->item_name) }}"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        />
                        @error('item_name')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="weight" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Weight
                        </label>
                        <input
                            id="weight"
                            type="text"
                            name="weight"
                            placeholder="e.g. 50 kg / 2.5 ton"
                            value="{{ old('weight', $bilty->weight) }}"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        />
                        @error('weight')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Shortage Alert Card -->
                <div x-show="shortage > 0" class="mt-3 p-3 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-600 dark:text-rose-400 text-xs flex items-center gap-2">
                    <i class="ri-error-warning-line text-base font-bold"></i>
                    <span>Consignment has a shortage of <strong x-text="shortage"></strong> package(s).</span>
                </div>
            </div>

            <!-- Section 4: Freight Charges & Billing -->
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800">
                <h3 class="text-xs font-bold uppercase tracking-wider text-accent-600 dark:text-accent-400 mb-3 flex items-center gap-2">
                    <i class="ri-money-dollar-circle-line"></i>
                    <span>Financial Charges & Payment Terms</span>
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="freight_amount" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Freight (Lahore) <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-mono text-slate-400">Rs</span>
                            <input
                                id="freight_amount"
                                type="number"
                                step="0.01"
                                min="0"
                                name="freight_amount"
                                required
                                x-model.number="freight"
                                class="w-full pl-9 pr-3.5 py-2.5 text-sm font-mono font-bold rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                            />
                        </div>
                        @error('freight_amount')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="labour_amount" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Labour / Mazdoori
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-mono text-slate-400">Rs</span>
                            <input
                                id="labour_amount"
                                type="number"
                                step="0.01"
                                min="0"
                                name="labour_amount"
                                x-model.number="labour"
                                class="w-full pl-9 pr-3.5 py-2.5 text-sm font-mono font-bold rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                            />
                        </div>
                        @error('labour_amount')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="other_charges" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Local Delivery / Other
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-mono text-slate-400">Rs</span>
                            <input
                                id="other_charges"
                                type="number"
                                step="0.01"
                                min="0"
                                name="other_charges"
                                x-model.number="other"
                                class="w-full pl-9 pr-3.5 py-2.5 text-sm font-mono font-bold rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                            />
                        </div>
                        @error('other_charges')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4">
                    <div>
                        <label for="payment_type" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Payment Term <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="payment_type"
                            name="payment_type"
                            required
                            x-model="paymentType"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        >
                            <option value="to_pay">To Pay (Cash on Delivery)</option>
                            <option value="paid">Paid (At Booking)</option>
                            <option value="credit">Credit / Account Ledger</option>
                        </select>
                        @error('payment_type')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="payment_status" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Payment Status <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="payment_status"
                            name="payment_status"
                            required
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        >
                            <option value="unpaid" {{ old('payment_status', $bilty->payment_status) === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                            <option value="paid" {{ old('payment_status', $bilty->payment_status) === 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="partial" {{ old('payment_status', $bilty->payment_status) === 'partial' ? 'selected' : '' }}>Partial</option>
                            <option value="billed" {{ old('payment_status', $bilty->payment_status) === 'billed' ? 'selected' : '' }}>Billed / Ledger</option>
                        </select>
                        @error('payment_status')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="delivery_status" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Delivery Status <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="delivery_status"
                            name="delivery_status"
                            required
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500 transition-colors"
                        >
                            <option value="in_warehouse" {{ old('delivery_status', $bilty->delivery_status) === 'in_warehouse' ? 'selected' : '' }}>In Warehouse</option>
                            <option value="out_for_delivery" {{ old('delivery_status', $bilty->delivery_status) === 'out_for_delivery' ? 'selected' : '' }}>Out for Delivery</option>
                            <option value="delivered" {{ old('delivery_status', $bilty->delivery_status) === 'delivered' ? 'selected' : '' }}>Delivered</option>
                            <option value="undelivered" {{ old('delivery_status', $bilty->delivery_status) === 'undelivered' ? 'selected' : '' }}>Undelivered</option>
                            <option value="returned" {{ old('delivery_status', $bilty->delivery_status) === 'returned' ? 'selected' : '' }}>Returned</option>
                            <option value="split_transit" {{ old('delivery_status', $bilty->delivery_status) === 'split_transit' ? 'selected' : '' }}>Split Transit</option>
                        </select>
                        @error('delivery_status')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Financial Calculation Summary Banner -->
                <div class="mt-4 p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 flex flex-wrap items-center justify-between gap-4 text-xs font-mono">
                    <div>
                        <span class="text-slate-500 block text-[11px]">CALCULATED NET AMOUNT:</span>
                        <span class="text-base font-bold text-slate-900 dark:text-slate-100">
                            Rs <span x-text="net.toFixed(2)"></span>
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[11px]">RECORDED PAID:</span>
                        <span class="text-base font-bold text-emerald-600 dark:text-emerald-400">
                            Rs <span x-text="paid.toFixed(2)"></span>
                        </span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[11px]">PROJECTED BALANCE:</span>
                        <span class="text-base font-bold" :class="balance > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'">
                            Rs <span x-text="balance.toFixed(2)"></span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Submit Action Footer -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                <a
                    href="{{ route('bilties.show', $bilty->code) }}"
                    class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-semibold transition-colors"
                >
                    Cancel
                </a>
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-semibold text-xs transition-colors flex items-center gap-2"
                >
                    <i class="ri-save-line text-base"></i>
                    <span>Save Bilty Changes</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>

