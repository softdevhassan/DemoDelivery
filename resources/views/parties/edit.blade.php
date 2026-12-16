<x-layouts.dashboard title="Edit Party {{ $party->name }}">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                <a href="{{ route('parties.index') }}" class="hover:underline">Parties</a>
                <span>/</span>
                <span>Edit {{ $party->name }}</span>
            </div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                Edit Party: {{ $party->name }}
            </h1>
        </div>
        <div>
            <a
                href="{{ route('parties.index') }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-medium"
            >
                <i class="ri-arrow-left-line"></i>
                <span>Back to Parties</span>
            </a>
        </div>
    </x-slot:header>

    <div class="max-w-2xl" x-data="{ isMonthlyCredit: {{ old('is_monthly_credit', $party->is_monthly_credit) ? 'true' : 'false' }} }">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
            <form method="POST" action="{{ route('parties.update', $party) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <!-- Party / Business Name -->
                <div>
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Party / Business Name <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        value="{{ old('name', $party->name) }}"
                        required
                        dir="auto"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                    @error('name')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Contact Phone Number -->
                <div>
                    <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Contact Phone Number
                    </label>
                    <input
                        type="text"
                        name="phone"
                        id="phone"
                        value="{{ old('phone', $party->phone) }}"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                    @error('phone')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Opening Balance, Balance Type (Dr / Cr), and Opening Date -->
                <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/40 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                            Chart of Accounts Opening Balance
                        </span>
                        <span class="text-[11px] text-slate-400">
                            Linked Account: {{ $party->account?->code ?? ('1100-' . $party->code) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="opening_balance" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">
                                Opening Balance (Rs.)
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                name="opening_balance"
                                id="opening_balance"
                                value="{{ old('opening_balance', $party->opening_balance ?? '0.00') }}"
                                class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500 font-mono"
                            />
                        </div>

                        <div>
                            <label for="opening_balance_type" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">
                                Balance Type
                            </label>
                            <select
                                name="opening_balance_type"
                                id="opening_balance_type"
                                class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500 font-bold"
                            >
                                <option value="debit" {{ old('opening_balance_type', $party->opening_balance_type ?? 'debit') === 'debit' ? 'selected' : '' }} class="text-emerald-600 font-bold">
                                    Debit (Dr) — Receivable (Green)
                                </option>
                                <option value="credit" {{ old('opening_balance_type', $party->opening_balance_type) === 'credit' ? 'selected' : '' }} class="text-rose-600 font-bold">
                                    Credit (Cr) — Advance / Payable (Red)
                                </option>
                            </select>
                        </div>

                        <div>
                            <label for="opening_date" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">
                                Opening Date
                            </label>
                            <input
                                type="date"
                                name="opening_date"
                                id="opening_date"
                                value="{{ old('opening_date', $party->opening_date ? $party->opening_date->format('Y-m-d') : date('Y-m-d')) }}"
                                class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500"
                            />
                        </div>
                    </div>
                </div>

                <!-- Address -->
                <div>
                    <label for="address" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Delivery / Office Address
                    </label>
                    <textarea
                        name="address"
                        id="address"
                        rows="2"
                        dir="auto"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    >{{ old('address', $party->address) }}</textarea>
                    @error('address')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Default Credit Billing -->
                <input type="hidden" name="is_monthly_credit" value="1" />

                <!-- Active Toggle -->
                <div class="pt-1">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            {{ old('is_active', $party->is_active) ? 'checked' : '' }}
                            class="w-4 h-4 rounded border-slate-300 text-accent-500 focus:ring-accent-500"
                        />
                        <span class="text-xs font-medium text-slate-700 dark:text-slate-300">
                            Active (available in party selector during truck inward intake)
                        </span>
                    </label>
                </div>

                <!-- Form Action Buttons -->
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <button
                        type="button"
                        onclick="if(confirm('Delete party {{ $party->name }}?')) { document.getElementById('delete-party-form').submit(); }"
                        class="text-xs text-rose-600 hover:text-rose-700 font-medium"
                    >
                        Delete Party
                    </button>

                    <div class="flex items-center gap-3">
                        <a
                            href="{{ route('parties.index') }}"
                            class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-medium"
                        >
                            Cancel
                        </a>
                        <button
                            type="submit"
                            class="px-4 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold"
                        >
                            Update Party
                        </button>
                    </div>
                </div>
            </form>

            <form id="delete-party-form" method="POST" action="{{ route('parties.destroy', $party) }}" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
</x-layouts.dashboard>
