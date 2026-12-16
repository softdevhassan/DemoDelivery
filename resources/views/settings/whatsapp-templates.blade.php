{{-- resources/views/settings/whatsapp-templates.blade.php --}}
<x-layouts.dashboard title="WhatsApp Notification Templates">
    <x-slot:header>
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
                <span>/</span>
                <a href="{{ route('settings.index') }}" class="hover:underline">Settings</a>
                <span>/</span>
                <span>WhatsApp Templates</span>
            </div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <i class="ri-whatsapp-line text-emerald-500"></i>
                <span>WhatsApp Message Templates</span>
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Customize automated WhatsApp dispatch alerts and notifications for consignment intake, delivery, and cash collection.
            </p>
        </div>
    </x-slot:header>

    @if(session('success'))
        <div class="mb-6 p-4 rounded-2xl border border-emerald-500/30 bg-emerald-500/5 dark:bg-emerald-500/10 border-l-[4px] border-l-emerald-500 flex items-start gap-3.5">
            <div class="w-9 h-9 rounded-xl bg-emerald-500/15 text-emerald-500 border border-emerald-500/25 flex items-center justify-center shrink-0 mt-0.5">
                <i class="ri-checkbox-circle-fill text-lg"></i>
            </div>
            <div class="flex-1 min-w-0 pt-0.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Templates Updated</span>
                <p class="text-xs font-semibold text-slate-800 dark:text-slate-100 mt-0.5 leading-snug">
                    {{ session('success') }}
                </p>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 p-4 rounded-2xl border border-rose-500/30 bg-rose-500/5 dark:bg-rose-500/10 border-l-[4px] border-l-rose-500 flex items-start gap-3.5">
            <div class="w-9 h-9 rounded-xl bg-rose-500/15 text-rose-500 border border-rose-500/25 flex items-center justify-center shrink-0 mt-0.5">
                <i class="ri-error-warning-fill text-lg"></i>
            </div>
            <div class="flex-1 min-w-0 pt-0.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400">Validation Error</span>
                <ul class="text-xs font-medium text-rose-700 dark:text-rose-300 mt-1 list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="space-y-6 max-w-4xl" x-data="{
        copiedTag: '',
        copyTag(tag) {
            navigator.clipboard.writeText(tag);
            this.copiedTag = tag;
            setTimeout(() => { if (this.copiedTag === tag) this.copiedTag = ''; }, 2000);
        }
    }">
        <!-- Available Dynamic Placeholders Reference Box -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5">
            <div class="flex items-center gap-2 pb-3 mb-3 border-b border-slate-100 dark:border-slate-800">
                <div class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-500 flex items-center justify-center font-bold text-sm">
                    <i class="ri-code-s-slash-line"></i>
                </div>
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-slate-100">Dynamic Template Placeholders</h2>
                    <p class="text-[11px] text-slate-400">Click any tag below to copy it. The system dynamically substitutes these values before opening WhatsApp.</p>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 pt-1">
                @php
                    $placeholders = [
                        ['tag' => '{customer_name}', 'desc' => 'Receiver / Consignee Name'],
                        ['tag' => '{bilty_no}', 'desc' => 'Bilty Number / Code'],
                        ['tag' => '{packages}', 'desc' => 'Package Count (e.g. 5)'],
                        ['tag' => '{item}', 'desc' => 'Item Description (e.g. Cloth)'],
                        ['tag' => '{freight}', 'desc' => 'Total Freight Charges (Rs.)'],
                        ['tag' => '{balance_due}', 'desc' => 'Remaining Balance Due (Rs.)'],
                        ['tag' => '{hub_address}', 'desc' => 'Local Delivery Station Address'],
                        ['tag' => '{delivery_boy}', 'desc' => 'Assigned Delivery Staff / Rider'],
                        ['tag' => '{phone}', 'desc' => 'Local Booking Office Phone'],
                    ];
                @endphp

                @foreach($placeholders as $ph)
                    <button
                        type="button"
                        @click="copyTag('{{ $ph['tag'] }}')"
                        class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 hover:border-emerald-500/50 bg-slate-50 dark:bg-slate-800/50 hover:bg-emerald-50/50 dark:hover:bg-emerald-950/20 text-left transition-all cursor-pointer group"
                    >
                        <div class="flex items-center justify-between">
                            <code class="text-xs font-mono font-bold text-emerald-600 dark:text-emerald-400 group-hover:underline">{{ $ph['tag'] }}</code>
                            <span x-show="copiedTag === '{{ $ph['tag'] }}'" class="text-[10px] text-emerald-500 font-bold">Copied!</span>
                        </div>
                        <span class="block text-[10px] text-slate-400 mt-0.5 truncate">{{ $ph['desc'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <form id="whatsappTemplatesForm" method="POST" action="{{ route('settings.whatsapp-templates.update') }}" class="space-y-6">
            @csrf

            <!-- EVENT 1: Consignment Arrival (Voucher Created) -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6" x-data="{ enabled: {{ old('whatsapp_tpl_arrival_enabled', $settings['whatsapp_tpl_arrival_enabled'] ?? '0') == '1' ? 'true' : 'false' }} }">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 mb-4 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-blue-500/10 text-blue-500 flex items-center justify-center font-bold text-base shrink-0">
                            <i class="ri-inbox-archive-line"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">1. Consignment Arrival (Voucher Created)</h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" :class="enabled ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-slate-500/15 text-slate-500'">
                                    <span x-text="enabled ? 'Active' : 'Disabled'"></span>
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400">Triggered when goods arrive at the station and are received in warehouse</p>
                        </div>
                    </div>

                    <!-- Toggle On/Off Switch -->
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="whatsapp_tpl_arrival_enabled"
                            value="1"
                            x-model="enabled"
                            class="sr-only peer"
                        >
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-800 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500 relative"></div>
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-300" x-text="enabled ? 'Enabled' : 'Disabled'"></span>
                    </label>
                </div>

                <div>
                    <label for="whatsapp_tpl_arrival_body" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Message Template Text (Urdu / English) <span class="text-rose-500">*</span>
                    </label>
                    <textarea
                        id="whatsapp_tpl_arrival_body"
                        name="whatsapp_tpl_arrival_body"
                        rows="7"
                        dir="auto"
                        class="w-full rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 px-3.5 py-2.5 text-xs text-slate-800 dark:text-slate-200 font-mono leading-relaxed focus:bg-white dark:focus:bg-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500 transition-colors"
                        required
                    >{{ old('whatsapp_tpl_arrival_body', $settings['whatsapp_tpl_arrival_body'] ?? "*Demo Delivery Logistics*\nمحترم گاہک {customer_name}، آپ کا مال پہنچ چکا ہے۔\n\n*بلٹی نمبر:* #{bilty_no}\n*تعداد:* {packages} نَگ ({item})\n*کل کرایہ:* Rs. {freight}\n*کل واجب الادا:* Rs. {balance_due}\n\n*اڈا:* {hub_address}\n*رابطہ:* {phone}") }}</textarea>
                    <p class="text-[10px] text-slate-400 mt-1">
                        Formats standard WhatsApp markdown (`*bold*`, `_italic_`). Dynamic values will be substituted automatically.
                    </p>
                </div>
            </div>

            <!-- EVENT 2: Consignment Out for Delivery -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6" x-data="{ enabled: {{ old('whatsapp_tpl_out_for_delivery_enabled', $settings['whatsapp_tpl_out_for_delivery_enabled'] ?? '0') == '1' ? 'true' : 'false' }} }">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 mb-4 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center font-bold text-base shrink-0">
                            <i class="ri-e-bike-2-line"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">2. Consignment Out for Delivery</h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" :class="enabled ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-slate-500/15 text-slate-500'">
                                    <span x-text="enabled ? 'Active' : 'Disabled'"></span>
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400">Triggered when consignment is assigned to delivery staff rider for doorstep delivery</p>
                        </div>
                    </div>

                    <!-- Toggle On/Off Switch -->
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="whatsapp_tpl_out_for_delivery_enabled"
                            value="1"
                            x-model="enabled"
                            class="sr-only peer"
                        >
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-800 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500 relative"></div>
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-300" x-text="enabled ? 'Enabled' : 'Disabled'"></span>
                    </label>
                </div>

                <div>
                    <label for="whatsapp_tpl_out_for_delivery_body" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Message Template Text (Urdu / English) <span class="text-rose-500">*</span>
                    </label>
                    <textarea
                        id="whatsapp_tpl_out_for_delivery_body"
                        name="whatsapp_tpl_out_for_delivery_body"
                        rows="7"
                        dir="auto"
                        class="w-full rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 px-3.5 py-2.5 text-xs text-slate-800 dark:text-slate-200 font-mono leading-relaxed focus:bg-white dark:focus:bg-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500 transition-colors"
                        required
                    >{{ old('whatsapp_tpl_out_for_delivery_body', $settings['whatsapp_tpl_out_for_delivery_body'] ?? "*Demo Delivery Logistics*\nمحترم گاہک {customer_name}، آپ کا مال ڈیلیوری کے لیے روانہ ہو چکا ہے۔\n\n*بلٹی نمبر:* #{bilty_no}\n*ڈیلیوری رائیڈر:* {delivery_boy}\n*کل واجب الادا:* Rs. {balance_due}\n\nبراہ کرم ڈیلیوری وصول کر کے رقم ادا فرمائیں۔\n*رابطہ:* {phone}") }}</textarea>
                    <p class="text-[10px] text-slate-400 mt-1">
                        Alerts consignee that delivery rider is on the way with their packages.
                    </p>
                </div>
            </div>

            <!-- EVENT 3: Delivery Completed & Cash Collected -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6" x-data="{ enabled: {{ old('whatsapp_tpl_delivered_enabled', $settings['whatsapp_tpl_delivered_enabled'] ?? '0') == '1' ? 'true' : 'false' }} }">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 mb-4 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center font-bold text-base shrink-0">
                            <i class="ri-checkbox-circle-line"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">3. Delivery Completed & Cash Collected</h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" :class="enabled ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-slate-500/15 text-slate-500'">
                                    <span x-text="enabled ? 'Active' : 'Disabled'"></span>
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400">Triggered upon successful package handover and settlement receipt</p>
                        </div>
                    </div>

                    <!-- Toggle On/Off Switch -->
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="whatsapp_tpl_delivered_enabled"
                            value="1"
                            x-model="enabled"
                            class="sr-only peer"
                        >
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer dark:bg-slate-800 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500 relative"></div>
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-300" x-text="enabled ? 'Enabled' : 'Disabled'"></span>
                    </label>
                </div>

                <div>
                    <label for="whatsapp_tpl_delivered_body" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                        Message Template Text (Urdu / English) <span class="text-rose-500">*</span>
                    </label>
                    <textarea
                        id="whatsapp_tpl_delivered_body"
                        name="whatsapp_tpl_delivered_body"
                        rows="7"
                        dir="auto"
                        class="w-full rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 px-3.5 py-2.5 text-xs text-slate-800 dark:text-slate-200 font-mono leading-relaxed focus:bg-white dark:focus:bg-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500 transition-colors"
                        required
                    >{{ old('whatsapp_tpl_delivered_body', $settings['whatsapp_tpl_delivered_body'] ?? "*Demo Delivery Logistics*\nمحترم گاہک {customer_name}، آپ کا مال بلٹی #{bilty_no} کامیابی سے ڈیلیور ہو گیا ہے اور رقم وصول پا چکی ہے۔\n\nپاک وطن گڈز ٹرانسپورٹ پر اعتماد کا شکریہ!\n*رابطہ:* {phone}") }}</textarea>
                    <p class="text-[10px] text-slate-400 mt-1">
                        Confirmation and thank-you receipt sent to customer following delivery.
                    </p>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                <a
                    href="{{ route('settings.index') }}"
                    class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
                >
                    Cancel
                </a>
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors cursor-pointer shadow-sm"
                >
                    <i class="ri-save-line text-sm"></i>
                    <span>Save WhatsApp Templates</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
