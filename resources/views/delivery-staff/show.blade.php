@php
    $person = $deliveryStaff ?? $staff;
@endphp

<x-layouts.dashboard title="Staff — {{ $person->name }}">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                <a href="{{ route('delivery-staff.index') }}" class="hover:underline">Delivery Staff</a>
                <span>/</span>
                <span>{{ $person->name }}</span>
            </div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-3">
                <span class="font-urdu" dir="auto">{{ $person->name }}</span>
                <span class="text-xs font-mono font-normal px-2.5 py-0.5 rounded-full border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                    {{ $person->code }}
                </span>
            </h1>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick="window.openPrintModal('{{ route('print.delivery-run-sheet', $person->code) }}', 'Delivery Run Sheet — {{ addslashes($person->name) }}')"
                class="inline-flex items-center gap-1.5 bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold rounded-xl px-3.5 py-2 cursor-pointer shadow-xs transition-colors"
                title="Print Run Sheet"
            >
                <i class="ri-printer-line text-sm"></i>
                <span>Print Run Sheet</span>
            </button>
            <a
                href="{{ route('delivery-staff.edit', $person) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-semibold transition-colors cursor-pointer shadow-xs"
            >
                <i class="ri-edit-line text-sm"></i>
                <span>Edit Staff</span>
            </a>
            <a
                href="{{ route('delivery-staff.index') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-medium transition-colors"
            >
                <i class="ri-arrow-left-line"></i>
                <span>Back</span>
            </a>
        </div>
    </x-slot:header>

    <div class="space-y-6">
        <!-- Profile & Vehicle Card Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Personnel Info Card -->
            <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 md:col-span-2 space-y-4 shadow-xs">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Personnel Information</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium border {{ $person->is_active ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $person->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                        <span>{{ $person->is_active ? 'Active on Duty' : 'Inactive' }}</span>
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px] uppercase tracking-wider">Full Name</span>
                        <span class="font-bold text-slate-900 dark:text-slate-100 font-urdu text-sm" dir="auto">{{ $person->name }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px] uppercase tracking-wider">Staff Code</span>
                        <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">{{ $person->code }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px] uppercase tracking-wider">Phone / Mobile</span>
                        <span class="font-mono text-slate-700 dark:text-slate-300">{{ $person->phone ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px] uppercase tracking-wider">CNIC / ID Card</span>
                        <span class="font-mono text-slate-700 dark:text-slate-300">{{ $person->cnic ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px] uppercase tracking-wider">Email Address</span>
                        <span class="text-slate-700 dark:text-slate-300">{{ $person->email ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px] uppercase tracking-wider">NTN / Tax ID</span>
                        <span class="font-mono text-slate-700 dark:text-slate-300">{{ $person->ntn ?? '—' }}</span>
                    </div>
                    <div class="sm:col-span-2">
                        <span class="text-slate-400 block text-[11px] uppercase tracking-wider">Postal / Residential Address</span>
                        <span class="text-slate-700 dark:text-slate-300">{{ $person->address ?? '—' }}</span>
                    </div>
                </div>

                @if($person->account)
                    <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 flex items-center justify-between text-xs mt-2">
                        <div>
                            <span class="text-slate-400 block text-[11px]">Linked Chart of Accounts:</span>
                            <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">{{ $person->account->code }} — {{ $person->account->name }}</span>
                        </div>
                        <a
                            href="{{ route('reports.ledger', ['account_id' => $person->account_id]) }}"
                            class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-accent-500 hover:underline font-medium text-xs transition-colors"
                        >
                            View Ledger
                        </a>
                    </div>
                @endif
            </div>

            <!-- Vehicle & Dispatch Info Card -->
            <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 space-y-4 shadow-xs">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Assigned Vehicle</span>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px] uppercase tracking-wider">Vehicle Type</span>
                        <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $person->vehicle_type ?? 'No vehicle assigned' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px] uppercase tracking-wider">Registration / Plate #</span>
                        <span class="font-mono font-bold text-slate-800 dark:text-slate-200">{{ $person->vehicle_reg_no ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px] uppercase tracking-wider">Registered Since</span>
                        <span class="text-slate-700 dark:text-slate-300">{{ $person->created_at ? $person->created_at->format('d M Y') : '—' }}</span>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button
                        type="button"
                        onclick="window.openPrintModal('{{ route('print.delivery-run-sheet', $person->code) }}', 'Delivery Run Sheet — {{ addslashes($person->name) }}')"
                        class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors cursor-pointer"
                    >
                        <i class="ri-printer-line text-sm"></i>
                        <span>Print Run Sheet / Gate Pass</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-layouts.dashboard>
