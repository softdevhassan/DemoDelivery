{{-- resources/views/settings/index.blade.php --}}
<x-layouts.dashboard title="Company & System Settings">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
                <span>/</span>
                <span>Settings</span>
            </div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <i class="ri-settings-3-line text-accent-500"></i>
                <span>Company & Route Settings</span>
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Configure company brand details, Origin hub, Gujranwala delivery destination, contact phones, and receipt templates.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="submit"
                form="settingsForm"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold transition-colors cursor-pointer"
            >
                <i class="ri-save-line text-sm"></i>
                <span>Save All Settings</span>
            </button>
        </div>
    </x-slot:header>

    @if(session('success'))
        <div class="mb-6 p-4 rounded-2xl border border-emerald-500/30 bg-emerald-500/5 dark:bg-emerald-500/10 border-l-[4px] border-l-emerald-500 flex items-start gap-3.5">
            <div class="w-9 h-9 rounded-xl bg-emerald-500/15 text-emerald-500 border border-emerald-500/25 flex items-center justify-center shrink-0 mt-0.5">
                <i class="ri-checkbox-circle-fill text-lg"></i>
            </div>
            <div class="flex-1 min-w-0 pt-0.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Settings Saved</span>
                <p class="text-xs font-semibold text-slate-800 dark:text-slate-100 mt-0.5 leading-snug">
                    {{ session('success') }}
                </p>
            </div>
        </div>
    @endif

    <form id="settingsForm" method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-6 max-w-4xl">
        @csrf

        <!-- Section 1: Company & Station Route -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6">
            <div class="flex items-center gap-2 pb-4 mb-5 border-b border-slate-100 dark:border-slate-800">
                <div class="w-8 h-8 rounded-lg bg-accent-500/10 text-accent-500 flex items-center justify-center font-bold text-sm">
                    <i class="ri-building-line"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Company Identity & Leadership</h2>
                    <p class="text-[11px] text-slate-400">Demo Delivery Logistics Company Demo Logistics official credentials</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Company / Brand Name -->
                <div class="sm:col-span-2">
                    <label for="brand_name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Company / Registered Name <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="brand_name"
                        name="brand_name"
                        dir="auto"
                        value="{{ old('brand_name', $settings['brand_name'] ?? 'Demo Delivery Logistics') }}"
                        required
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500 font-semibold"
                    />
                    @error('brand_name')
                        <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- CEO Name -->
                <div>
                    <label for="ceo_name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Chief Executive Officer (CEO)
                    </label>
                    <input
                        type="text"
                        id="ceo_name"
                        name="ceo_name"
                        value="{{ old('ceo_name', $settings['ceo_name'] ?? 'Demo Administrator') }}"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500 font-medium"
                        placeholder="Demo Administrator"
                    />
                    @error('ceo_name')
                        <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Co-Owner Name -->
                <div>
                    <label for="co_owner_name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Co-Owner
                    </label>
                    <input
                        type="text"
                        id="co_owner_name"
                        name="co_owner_name"
                        value="{{ old('co_owner_name', $settings['co_owner_name'] ?? 'Demo Operations') }}"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500 font-medium"
                        placeholder="Demo Operations"
                    />
                    @error('co_owner_name')
                        <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Company Logo Upload Card -->
                <div class="sm:col-span-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">
                        Company Logo (Brand Mark)
                    </label>
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 flex items-center justify-center overflow-hidden shrink-0">
                            @php
                                $currentLogo = $settings['company_logo'] ?? null;
                            @endphp
                            @if(!empty($currentLogo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($currentLogo))
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($currentLogo) }}" alt="Company Logo" class="max-w-full max-h-full object-contain">
                            @else
                                <i class="ri-truck-line text-2xl text-slate-400"></i>
                            @endif
                        </div>
                        <div class="space-y-1.5 flex-1">
                            <input
                                type="file"
                                name="company_logo"
                                id="company_logo"
                                accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-accent-500/10 file:text-accent-600 dark:file:text-accent-400 hover:file:bg-accent-500/20 cursor-pointer"
                            />
                            <p class="text-[11px] text-slate-400">
                                Recommended: Transparent PNG or SVG, max 2MB. If no logo is uploaded, system defaults to the outlined truck icon.
                            </p>
                            @if(!empty($currentLogo))
                                <label class="inline-flex items-center gap-1.5 text-xs text-rose-500 cursor-pointer pt-1">
                                    <input type="checkbox" name="remove_company_logo" value="1" class="rounded border-slate-300">
                                    <span>Remove current logo and restore default icon</span>
                                </label>
                            @endif
                            @error('company_logo')
                                <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Receiver City (Gujranwala - Fixed / Configurable) -->
                <div>
                    <label for="receiver_city" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Receiver / Local Office City (Destination) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input
                            type="text"
                            id="receiver_city"
                            name="receiver_city"
                            value="{{ old('receiver_city', $settings['receiver_city'] ?? 'Gujranwala') }}"
                            required
                            class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                        <span class="absolute right-3 top-2 text-[10px] uppercase font-bold text-accent-500 tracking-wider">Local Hub</span>
                    </div>
                    <p class="text-[10px] text-slate-400 mt-1">Your local delivery city printed on all chits and manifests (Gujranwala).</p>
                </div>
            </div>
        </div>

        <!-- Section 2: Contact Phones & Email -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6">
            <div class="flex items-center gap-2 pb-4 mb-5 border-b border-slate-100 dark:border-slate-800">
                <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-500 flex items-center justify-center font-bold text-sm">
                    <i class="ri-phone-line"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Official Contacts & Helpline</h2>
                    <p class="text-[11px] text-slate-400">Printed on A4 bilties, customer ledgers, and voucher documents</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Local Office Phone (Gujranwala) -->
                <div>
                    <label for="local_phone" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Gujranwala Office Contacts <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="local_phone"
                        name="local_phone"
                        value="{{ old('local_phone', $settings['local_phone'] ?? '0300-0000000, 0311-0000000, 0322-0000000') }}"
                        required
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        placeholder="0300-0000000, 0311-0000000, 0322-0000000"
                    />
                    <p class="text-[10px] text-slate-400 mt-1">Helpline: 0300-0000000 | Complaints Cell: 0311-0000000 | 0322-0000000</p>
                </div>

                <!-- Email -->
                <div class="sm:col-span-2">
                    <label for="email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Official Accounts Email Address
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email', $settings['email'] ?? 'info@demodelivery.test') }}"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>
            </div>
        </div>

        <!-- Section 3: Physical Office Addresses -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6">
            <div class="flex items-center gap-2 pb-4 mb-5 border-b border-slate-100 dark:border-slate-800">
                <div class="w-8 h-8 rounded-lg bg-purple-500/10 text-purple-500 flex items-center justify-center font-bold text-sm">
                    <i class="ri-map-pin-line"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Office & Hub Addresses</h2>
                    <p class="text-[11px] text-slate-400">Printed on official letterheads and consignment gate passes</p>
                </div>
            </div>

            <div class="space-y-4">
                <!-- Gujranwala Office Address -->
                <div>
                    <label for="office_address" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Gujranwala Main Delivery Office Address <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="office_address"
                        name="office_address"
                        dir="auto"
                        value="{{ old('office_address', $settings['office_address'] ?? 'Demo Logistics Hub, Main Commercial Road') }}"
                        required
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    />
                </div>
            </div>
        </div>

        <!-- Section 4: Operational Rates & Defaults -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6">
            <div class="flex items-center gap-2 pb-4 mb-5 border-b border-slate-100 dark:border-slate-800">
                <div class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-500 flex items-center justify-center font-bold text-sm">
                    <i class="ri-money-dollar-circle-line"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Operational Rates & Defaults</h2>
                    <p class="text-[11px] text-slate-400">Default per-bilty service charges auto-populated during inward manifest intake</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Default Service Charges -->
                <div>
                    <label for="default_labour_cost" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Service Charges (Rs.) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-2 text-xs font-mono font-semibold text-slate-400">Rs.</span>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            id="default_labour_cost"
                            name="default_labour_cost"
                            value="{{ old('default_labour_cost', $settings['default_labour_cost'] ?? '150.00') }}"
                            required
                            class="w-full pl-9 pr-3.5 py-2 text-xs font-mono rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                            placeholder="150.00"
                        />
                    </div>
                    <p class="text-[10px] text-slate-400 mt-1">Pre-filled in "Service Charges" column for every new bilty row in Truck Inward intake.</p>
                    @error('default_labour_cost')
                        <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Section 5: Bilty Terms & Print Customization -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6">
            <div class="flex items-center gap-2 pb-4 mb-5 border-b border-slate-100 dark:border-slate-800">
                <div class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-500 flex items-center justify-center font-bold text-sm">
                    <i class="ri-file-text-line"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Bilty Terms & Footer Notice</h2>
                    <p class="text-[11px] text-slate-400">Text printed at the bottom of A4 bilty slips</p>
                </div>
            </div>

            <div>
                <label for="receipt_footer_notes" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                    Customer Notice / Terms
                </label>
                <textarea
                    id="receipt_footer_notes"
                    name="receipt_footer_notes"
                    dir="auto"
                    rows="3"
                    class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500 leading-relaxed"
                >{{ old('receipt_footer_notes', $settings['receipt_footer_notes'] ?? 'Goods once delivered and signed cannot be claimed. Please verify package counts at delivery.') }}</textarea>
            </div>
        </div>

        @if(!empty($isDesktopMode))
        <!-- Section 6: Desktop & Offline Backup Architecture -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 space-y-5">
            <div class="flex items-center gap-2 pb-4 border-b border-slate-100 dark:border-slate-800">
                <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-500 flex items-center justify-center font-bold text-sm">
                    <i class="ri-hard-drive-2-line"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">Desktop & Offline Backup Architecture</h2>
                    <p class="text-[11px] text-slate-400">Configure automated local backup directory path and retention limit</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Backup Directory Path -->
                <div>
                    <label for="backup_directory_path" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Automated Backups Directory Path
                    </label>
                    <div class="flex items-center gap-2" x-data="{ isBrowsing: false }">
                        <div class="relative flex-1">
                            <span class="absolute left-3 top-2 text-xs font-mono text-slate-400"><i class="ri-folder-zip-line"></i></span>
                            <input
                                type="text"
                                id="backup_directory_path"
                                name="backup_directory_path"
                                value="{{ old('backup_directory_path', $settings['backup_directory_path'] ?? storage_path('app/backups')) }}"
                                class="w-full pl-9 pr-3.5 py-2 text-xs font-mono rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                                placeholder="{{ storage_path('app/backups') }}"
                            />
                        </div>
                        <button
                            type="button"
                            :disabled="isBrowsing"
                            @click="async () => {
                                isBrowsing = true;
                                try {
                                    const res = await fetch('{{ route('settings.select-folder') }}', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                        }
                                    });
                                    const data = await res.json();
                                    if (data.success && data.path) {
                                        const el = document.getElementById('backup_directory_path');
                                        if (el) {
                                            el.value = data.path;
                                            el.dispatchEvent(new Event('input', { bubbles: true }));
                                        }
                                    }
                                } catch (e) {
                                    console.error('Folder selection error:', e);
                                } finally {
                                    isBrowsing = false;
                                }
                            }"
                            class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition shrink-0 cursor-pointer disabled:opacity-50"
                            title="Browse local or external drive folder"
                        >
                            <i :class="isBrowsing ? 'ri-loader-4-line animate-spin text-accent-500' : 'ri-folder-open-line text-accent-500'"></i>
                            <span x-text="isBrowsing ? 'Selecting...' : 'Browse...'"></span>
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">
                        Specify an absolute path on your local drive or external storage (e.g. <code class="font-mono text-accent-500">D:\Backups\DemoDelivery</code> or <code class="font-mono text-accent-500">C:\DemoDeliveryBackups</code>). Automated background backups are saved here.
                    </p>
                    @error('backup_directory_path')
                        <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Retention Count -->
                <div>
                    <label for="backup_retention_copies" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Backup Retention Limit (Maximum Copies Kept)
                    </label>
                    <div class="relative max-w-xs">
                        <span class="absolute left-3 top-2 text-xs font-mono text-slate-400"><i class="ri-history-line"></i></span>
                        <input
                            type="number"
                            id="backup_retention_copies"
                            name="backup_retention_copies"
                            min="1"
                            max="50"
                            value="{{ old('backup_retention_copies', $settings['backup_retention_copies'] ?? 10) }}"
                            required
                            class="w-full pl-9 pr-3.5 py-2 text-xs font-mono rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">
                        Maximum number of latest backup archives to keep (default: 10). When a new automated backup is taken, older archives exceeding this count are automatically pruned.
                    </p>
                    @error('backup_retention_copies')
                        <p class="text-[11px] text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>
        @endif

        <!-- Bottom Save Button -->
        <div class="flex justify-end pt-2">
            <button
                type="submit"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-accent-500 hover:bg-accent-600 text-white text-xs font-bold transition-colors cursor-pointer"
            >
                <i class="ri-save-line text-base"></i>
                <span>Save All Settings</span>
            </button>
        </div>
    </form>
</x-layouts.dashboard>

