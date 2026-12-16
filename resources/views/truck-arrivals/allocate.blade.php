<x-layouts.dashboard :title="'Step 2: Allocate Consignees — Voucher #' . ($manifest->challan_no ?: $manifest->code)">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 dark:text-slate-500 mb-1">
                <a href="{{ route('truck-arrivals.index') }}" class="hover:text-accent-500 transition-colors">Truck Vouchers</a>
                <i class="ri-arrow-right-s-line"></i>
                <a href="{{ route('truck-arrivals.show', $manifest->code) }}" class="hover:text-accent-500 transition-colors">{{ $manifest->challan_no ?: $manifest->code }}</a>
                <i class="ri-arrow-right-s-line"></i>
                <span class="text-slate-600 dark:text-slate-300">Step 2: Billing & Consignee Allocation</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2.5">
                <i class="ri-user-shared-line text-accent-500"></i>
                <span>Step 2: Party & Consignee Allocation</span>
            </h1>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('truck-arrivals.show', $manifest->code) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-medium text-slate-700 dark:text-slate-300 transition-colors">
                <i class="ri-arrow-left-line"></i>
                <span>Back to Manifest</span>
            </a>
        </div>
    </x-slot:header>

    @php
        $partyOptions = $parties->map(fn($p) => [
            'value' => (string) $p->id,
            'label' => $p->name,
            'sublabel' => $p->city ?: null,
        ])->prepend(['value' => '', 'label' => '-- Walk-in Cash Customer --', 'sublabel' => null])->all();

        $staffOptions = ($deliveryStaff ?? collect())->map(fn($s) => [
            'value' => (string) $s->id,
            'label' => $s->name,
            'sublabel' => $s->phone ? "Staff • {$s->phone}" : 'Delivery Staff',
        ])->prepend(['value' => '', 'label' => '-- Select Delivery Boy --', 'sublabel' => null])->all();
    @endphp

    <div class="space-y-6">
        <!-- Voucher Overview Banner -->
        <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-accent-500/10 text-accent-500 flex items-center justify-center font-bold text-lg">
                    <i class="ri-truck-line"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-base font-bold text-slate-900 dark:text-slate-100">
                            Truck: {{ $manifest->truck_no ?? 'Vehicle' }} (Voucher #{{ $manifest->challan_no }})
                        </span>
                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                            {{ $manifest->case_type === 'vendor_truck' ? 'Vendor Truck' : 'Company Fleet' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-400">
                        Origin: <strong>{{ $manifest->origin_station }}</strong> • Date: <strong>{{ $manifest->arrival_date ? $manifest->arrival_date->format('d M Y') : '—' }}</strong> • Total Bilties: <strong>{{ $manifest->bilties->count() }}</strong>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3 text-xs">
                <div class="text-right">
                    <span class="text-slate-400 block text-[10px] uppercase font-bold">Consignment Total</span>
                    <span class="font-mono font-bold text-sm text-accent-600 dark:text-accent-400">
                        Rs. {{ number_format((float) $manifest->total_freight_amount, 2) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Allocation Form Grid -->
        <form action="{{ route('truck-arrivals.save-allocate', $manifest->code) }}" method="POST">
            @csrf

            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/60 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100 uppercase tracking-wider">Allocate Consignees & Goods Details</h2>
                        <p class="text-xs text-slate-400">Assign registered Party (or leave blank for Walk-in Cash Customer)</p>
                    </div>

                    <button
                        type="submit"
                        class="px-5 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-bold text-xs shadow-xs transition-colors flex items-center gap-1.5"
                    >
                        <i class="ri-save-line"></i>
                        <span>Save All Allocations</span>
                    </button>
                </div>

                <div class="overflow-x-auto lg:overflow-visible">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-100/70 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 font-semibold tracking-wider uppercase text-[11px]">
                                <th class="py-2.5 px-3 text-center w-10">#</th>
                                <th class="py-2.5 px-3 w-28">Bilty #</th>
                                <th class="py-2.5 px-3 w-44">Party / Account (COA)</th>
                                <th class="py-2.5 px-3 w-48">Delivery Boy</th>
                                <th class="py-2.5 px-3 w-44">Consignee Name</th>
                                <th class="py-2.5 px-3 w-36">Phone</th>
                                <th class="py-2.5 px-3 w-32 text-center">Pkgs (Bk/Rc)</th>
                                <th class="py-2.5 px-3 w-40">Item Description</th>
                                <th class="py-2.5 px-3 text-right w-32">Net Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                            @foreach($manifest->bilties as $index => $bilty)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                                    <td class="py-2 px-3 text-center text-slate-400 font-mono text-[11px]">{{ $index + 1 }}</td>

                                    <!-- Bilty # -->
                                    <td class="py-2 px-3 font-mono font-bold text-slate-900 dark:text-slate-100">
                                        {{ $bilty->manual_bilty_no }}
                                    </td>

                                    <!-- Party Selector (Searchable) -->
                                    <td class="py-2 px-3">
                                        <x-searchable-select
                                            name="bilties[{{ $bilty->id }}][party_id]"
                                            :id="'party_' . $bilty->id"
                                            :options="$partyOptions"
                                            :value="$bilty->party_id"
                                            placeholder="-- Walk-in Customer --"
                                            size="sm"
                                        />
                                    </td>

                                    <!-- Delivery Boy Selector (Searchable) -->
                                    <td class="py-2 px-3">
                                        <x-searchable-select
                                            name="bilties[{{ $bilty->id }}][delivery_staff_id]"
                                            :id="'staff_' . $bilty->id"
                                            :options="$staffOptions"
                                            :value="$bilty->delivery_staff_id"
                                            placeholder="-- Delivery Boy --"
                                            size="sm"
                                        />
                                    </td>

                                    <!-- Consignee Name -->
                                    <td class="py-2 px-3">
                                        <input
                                            type="text"
                                            name="bilties[{{ $bilty->id }}][receiver_name]"
                                            value="{{ $bilty->receiver_name }}"
                                            placeholder="Receiver Name"
                                            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                                        >
                                    </td>

                                    <!-- Receiver Phone -->
                                    <td class="py-2 px-3">
                                        <input
                                            type="text"
                                            name="bilties[{{ $bilty->id }}][receiver_phone]"
                                            value="{{ $bilty->receiver_phone }}"
                                            placeholder="0300-1234567"
                                            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                                        >
                                    </td>

                                    <!-- Packages (Booked & Received) -->
                                    <td class="py-2 px-3">
                                        <div class="flex items-center gap-1 justify-center">
                                            <input
                                                type="number"
                                                min="1"
                                                name="bilties[{{ $bilty->id }}][booked_packages]"
                                                value="{{ $bilty->booked_packages ?: 1 }}"
                                                title="Booked Packages"
                                                class="w-14 px-1.5 py-1 text-center font-mono rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                                            >
                                            <span class="text-slate-400 font-bold">/</span>
                                            <input
                                                type="number"
                                                min="1"
                                                name="bilties[{{ $bilty->id }}][received_packages]"
                                                value="{{ $bilty->received_packages ?: 1 }}"
                                                title="Received Packages"
                                                class="w-14 px-1.5 py-1 text-center font-mono rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                                            >
                                        </div>
                                    </td>

                                    <!-- Item Name -->
                                    <td class="py-2 px-3">
                                        <input
                                            type="text"
                                            name="bilties[{{ $bilty->id }}][item_name]"
                                            value="{{ $bilty->item_name }}"
                                            placeholder="General Goods"
                                            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-accent-500"
                                        >
                                    </td>

                                    <!-- Net Amount -->
                                    <td class="py-2 px-3 text-right font-mono font-bold text-slate-900 dark:text-slate-100">
                                        Rs. {{ number_format((float) $bilty->net_amount, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 bg-slate-50 dark:bg-slate-900/80 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <span class="text-xs text-slate-500">
                        Total Bilties: <strong class="text-slate-900 dark:text-slate-100 font-mono">{{ $manifest->bilties->count() }}</strong>
                    </span>
                    <button
                        type="submit"
                        class="px-6 py-2.5 rounded-xl bg-accent-500 hover:bg-accent-600 text-white font-bold text-xs shadow-md transition-colors flex items-center gap-2"
                    >
                        <i class="ri-check-line text-base"></i>
                        <span>Save Allocations & Complete</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-layouts.dashboard>

