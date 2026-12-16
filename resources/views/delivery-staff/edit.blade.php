<x-layouts.dashboard title="Edit Staff {{ $staff->name }}">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                <a href="{{ route('delivery-staff.index') }}" class="hover:underline">Delivery Staff</a>
                <span>/</span>
                <span>Edit {{ $staff->name }}</span>
            </div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                Edit Delivery Staff: {{ $staff->name }}
            </h1>
        </div>
        <div>
            <a
                href="{{ route('delivery-staff.index') }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-medium"
            >
                <i class="ri-arrow-left-line"></i>
                <span>Back to Roster</span>
            </a>
        </div>
    </x-slot:header>

    <div class="max-w-2xl">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
            <form method="POST" action="{{ route('delivery-staff.update', $staff) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <!-- Full Name -->
                <div>
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Full Name <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        value="{{ old('name', $staff->name) }}"
                        required
                        dir="auto"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                    @error('name')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Phone & CNIC -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                            Phone / Mobile Number
                        </label>
                        <input
                            type="text"
                            name="phone"
                            id="phone"
                            value="{{ old('phone', $staff->phone) }}"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('phone')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="cnic" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                            National ID / CNIC
                        </label>
                        <input
                            type="text"
                            name="cnic"
                            id="cnic"
                            value="{{ old('cnic', $staff->cnic) }}"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('cnic')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Email & NTN -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                            Email (Optional)
                        </label>
                        <input
                            type="email"
                            name="email"
                            id="email"
                            value="{{ old('email', $staff->email) }}"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('email')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="ntn" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                            NTN / Tax Number (Optional)
                        </label>
                        <input
                            type="text"
                            name="ntn"
                            id="ntn"
                            value="{{ old('ntn', $staff->ntn) }}"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('ntn')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Address -->
                <div>
                    <label for="address" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Residential / Postal Address
                    </label>
                    <input
                        type="text"
                        name="address"
                        id="address"
                        value="{{ old('address', $staff->address) }}"
                        placeholder="House / Street address..."
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                    @error('address')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                @if($staff->account)
                    <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 flex items-center justify-between text-xs">
                        <div>
                            <span class="text-slate-400 block text-[11px]">Linked Chart of Accounts:</span>
                            <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">{{ $staff->account->code }} — {{ $staff->account->name }}</span>
                        </div>
                        <a href="{{ route('reports.ledger', ['account_id' => $staff->account_id]) }}" class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-accent-500 hover:underline font-medium text-[11px]">
                            View Ledger
                        </a>
                    </div>
                @endif

                <!-- Vehicle Details (Type & Registration Number) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="vehicle_type" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                            Vehicle Type
                        </label>
                        <input
                            type="text"
                            name="vehicle_type"
                            id="vehicle_type"
                            value="{{ old('vehicle_type', $staff->vehicle_type) }}"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('vehicle_type')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="vehicle_reg_no" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                            Vehicle Number Plate
                        </label>
                        <input
                            type="text"
                            name="vehicle_reg_no"
                            id="vehicle_reg_no"
                            value="{{ old('vehicle_reg_no', $staff->vehicle_reg_no) }}"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('vehicle_reg_no')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Active Toggle -->
                <div class="pt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            {{ old('is_active', $staff->is_active) ? 'checked' : '' }}
                            class="w-4 h-4 rounded border-slate-300 text-accent-500 focus:ring-accent-500"
                        />
                        <span class="text-xs font-medium text-slate-700 dark:text-slate-300">
                            Active (available for assigning consignments and collections)
                        </span>
                    </label>
                </div>

                <!-- Form Action Buttons -->
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <button
                        type="button"
                        onclick="if(confirm('Delete staff member {{ $staff->name }}?')) { document.getElementById('delete-staff-form').submit(); }"
                        class="text-xs text-rose-600 hover:text-rose-700 font-medium"
                    >
                        Delete Staff
                    </button>

                    <div class="flex items-center gap-3">
                        <a
                            href="{{ route('delivery-staff.index') }}"
                            class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-medium"
                        >
                            Cancel
                        </a>
                        <button
                            type="submit"
                            class="px-4 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold"
                        >
                            Update Staff
                        </button>
                    </div>
                </div>
            </form>

            <form id="delete-staff-form" method="POST" action="{{ route('delivery-staff.destroy', $staff) }}" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
</x-layouts.dashboard>
