<x-layouts.dashboard title="Edit Truck {{ $truck->truck_no }}">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                <a href="{{ route('trucks.index') }}" class="hover:underline">Trucks</a>
                <span>/</span>
                <span>Edit {{ $truck->truck_no }}</span>
            </div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                Edit Truck {{ $truck->truck_no }}
            </h1>
        </div>
        <div>
            <a
                href="{{ route('trucks.index') }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-medium"
            >
                <i class="ri-arrow-left-line"></i>
                <span>Back to List</span>
            </a>
        </div>
    </x-slot:header>

    <div class="max-w-2xl">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-xs">
            <form method="POST" action="{{ route('trucks.update', $truck) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <!-- Truck Registration Number -->
                <div>
                    <label for="truck_no" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Vehicle Registration Number <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="truck_no"
                        id="truck_no"
                        value="{{ old('truck_no', $truck->truck_no) }}"
                        required
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                    @error('truck_no')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Driver Details (Name & Phone) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="driver_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                            Default Driver Name
                        </label>
                        <input
                            type="text"
                            name="driver_name"
                            id="driver_name"
                            value="{{ old('driver_name', $truck->driver_name) }}"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('driver_name')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="driver_phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                            Driver Phone Number
                        </label>
                        <input
                            type="text"
                            name="driver_phone"
                            id="driver_phone"
                            value="{{ old('driver_phone', $truck->driver_phone) }}"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        @error('driver_phone')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Transporter / Fleet Name -->
                <div>
                    <label for="transporter_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Transporter / Fleet Owner
                    </label>
                    <input
                        type="text"
                        name="transporter_name"
                        id="transporter_name"
                        value="{{ old('transporter_name', $truck->transporter_name) }}"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                    @error('transporter_name')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Notes -->
                <div>
                    <label for="notes" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Notes / Vehicle Capacity
                    </label>
                    <textarea
                        name="notes"
                        id="notes"
                        rows="3"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    >{{ old('notes', $truck->notes) }}</textarea>
                    @error('notes')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Active Toggle -->
                <div class="pt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            {{ old('is_active', $truck->is_active) ? 'checked' : '' }}
                            class="w-4 h-4 rounded border-slate-300 text-accent-500 focus:ring-accent-500"
                        />
                        <span class="text-xs font-medium text-slate-700 dark:text-slate-300">
                            Active (available for new incoming manifest arrivals)
                        </span>
                    </label>
                </div>

                <!-- Form Action Buttons -->
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <button
                        type="button"
                        onclick="if(confirm('Delete truck {{ $truck->truck_no }}?')) { document.getElementById('delete-truck-form').submit(); }"
                        class="text-xs text-rose-600 hover:text-rose-700 font-medium"
                    >
                        Delete Truck
                    </button>

                    <div class="flex items-center gap-3">
                        <a
                            href="{{ route('trucks.index') }}"
                            class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-medium"
                        >
                            Cancel
                        </a>
                        <button
                            type="submit"
                            class="px-4 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold shadow-xs"
                        >
                            Update Truck
                        </button>
                    </div>
                </div>
            </form>

            <form id="delete-truck-form" method="POST" action="{{ route('trucks.destroy', $truck) }}" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
</x-layouts.dashboard>
