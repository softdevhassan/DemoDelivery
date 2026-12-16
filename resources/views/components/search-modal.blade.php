<div
    x-data="universalSearchModal()"
    @open-search-modal.window="open()"
    @keydown.window="handleGlobalKeydown($event)"
    @keydown.escape.window="close()"
>
    <!-- Backdrop & Modal Dialog -->
    <template x-if="isOpen">
        <div class="fixed inset-0 z-50 flex items-start justify-center pt-16 sm:pt-24 p-4">
            <!-- Backdrop -->
            <div
                @click="close()"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-slate-900/60 dark:bg-slate-950/80 backdrop-blur-xs"
            ></div>

            <!-- Modal Content -->
            <div
                @click.stop
                @keydown.down.prevent="selectNext()"
                @keydown.up.prevent="selectPrev()"
                @keydown.enter.prevent="confirmSelection()"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="relative w-full max-w-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden flex flex-col max-h-[80vh]"
            >
                <!-- Search Input Bar -->
                <div class="flex items-center px-4 border-b border-slate-200 dark:border-slate-800">
                    <i class="ri-search-line text-lg text-slate-400 dark:text-slate-500 mr-3"></i>
                    <input
                        x-ref="searchInput"
                        x-model="query"
                        @input.debounce.200ms="search()"
                        @keydown.down.prevent="selectNext()"
                        @keydown.up.prevent="selectPrev()"
                        @keydown.enter.prevent="confirmSelection()"
                        type="text"
                        placeholder="Search voucher, bilty, trucks, staff, username..."
                        class="w-full py-3.5 bg-transparent text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:outline-none"
                    />
                    <template x-if="isLoading">
                        <i class="ri-loader-4-line animate-spin text-slate-400 mr-2"></i>
                    </template>
                    <kbd class="hidden sm:inline-block px-1.5 py-0.5 text-[10px] font-semibold text-slate-400 dark:text-slate-500 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded">ESC</kbd>
                </div>

                <!-- Results List -->
                <div x-ref="resultsList" class="overflow-y-auto p-2 divide-y divide-slate-100 dark:divide-slate-800/50">
                    <template x-for="(item, index) in results" :key="item.url + '-' + index">
                        <a
                            :href="item.url"
                            :data-index="index"
                            @mouseenter="selectedIndex = index"
                            class="flex items-center justify-between p-2.5 rounded-xl text-left transition-colors cursor-pointer"
                            :class="selectedIndex === index ? 'bg-accent-50 dark:bg-slate-800 text-accent-600 dark:text-accent-400 border border-accent-500/30' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800/40 border border-transparent'"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div
                                    class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 border"
                                    :class="selectedIndex === index ? 'border-accent-500/30 bg-accent-500/10 text-accent-500' : 'border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-500'"
                                >
                                    <i :class="item.icon || 'ri-file-text-line'" class="text-base"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-sm font-medium truncate" x-text="item.title"></div>
                                    <div class="text-xs text-slate-400 dark:text-slate-500 truncate" x-text="item.subtitle"></div>
                                </div>
                            </div>
                            <div class="shrink-0 ml-2">
                                <span class="px-2 py-0.5 text-[11px] font-medium rounded border border-slate-200 dark:border-slate-700 text-slate-400 dark:text-slate-500" x-text="item.group || 'Item'"></span>
                            </div>
                        </a>
                    </template>

                    <template x-if="results.length === 0 && !isLoading">
                        <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                            <i class="ri-search-eye-line text-3xl mb-2 text-slate-400"></i>
                            <p>Nothing found matching &ldquo;<span x-text="query" class="font-medium text-slate-700 dark:text-slate-300"></span>&rdquo;</p>
                        </div>
                    </template>
                </div>

                <!-- Footer Shortcut Help -->
                <div class="px-4 py-2 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/70 flex items-center justify-between text-[11px] text-slate-400 dark:text-slate-500">
                    <div class="flex items-center gap-3">
                        <span><kbd class="px-1 py-0.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded">↑</kbd> <kbd class="px-1 py-0.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded">↓</kbd> to navigate</span>
                        <span><kbd class="px-1.5 py-0.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded">↵</kbd> to open</span>
                    </div>
                    <span>Press <kbd class="px-1.5 py-0.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded">ESC</kbd> to dismiss</span>
                </div>
            </div>
        </div>
    </template>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('universalSearchModal', () => ({
        isOpen: false,
        query: '',
        selectedIndex: 0,
        results: [],
        isLoading: false,
        staticLinks: [
            { title: 'Dashboard', subtitle: 'Overview & operational metrics', url: '{{ route('dashboard') }}', group: 'Navigation', icon: 'ri-dashboard-3-line' },
            { title: 'New Truck Voucher', subtitle: 'Record new truck intake & voucher', url: '{{ route('truck-arrivals.create') }}', group: 'Actions', icon: 'ri-add-box-line' },
            { title: 'New Vendor', subtitle: 'Add transporter or cargo vendor', url: '{{ route('vendors.index') }}', group: 'Actions', icon: 'ri-truck-line' },
            { title: 'New Delivery Staff', subtitle: 'Register new delivery boy or rider', url: '{{ route('delivery-staff.create') }}', group: 'Actions', icon: 'ri-user-add-line' },
            { title: 'New Party', subtitle: 'Add new customer or consignee ledger', url: '{{ route('parties.create') }}', group: 'Actions', icon: 'ri-user-follow-line' },
            { title: 'Vendors', subtitle: 'Transporter vendors & payable accounts', url: '{{ route('vendors.index') }}', group: 'Navigation', icon: 'ri-truck-line' },
            { title: 'Truck Vouchers', subtitle: 'Incoming truck vouchers & cargo arrivals', url: '{{ route('truck-arrivals.index') }}', group: 'Navigation', icon: 'ri-inbox-archive-line' },
            { title: 'Bilties', subtitle: 'Consignments & bilties intake register', url: '{{ route('bilties.index') }}', group: 'Navigation', icon: 'ri-file-text-line' },
            { title: 'Delivery Staff', subtitle: 'Delivery boys & staff roster', url: '{{ route('delivery-staff.index') }}', group: 'Navigation', icon: 'ri-user-star-line' },
            { title: 'Parties & Ledgers', subtitle: 'Consignees, customers & party accounts', url: '{{ route('parties.index') }}', group: 'Navigation', icon: 'ri-contacts-book-line' },
            { title: 'Payments Register', subtitle: 'Cashier installment collections & receipts', url: '{{ route('payments.index') }}', group: 'Navigation', icon: 'ri-money-dollar-circle-line' },
            { title: 'Users Management', subtitle: 'System operator accounts, roles & credentials', url: '{{ route('users.index') }}', group: 'System', icon: 'ri-shield-user-line' },
            { title: 'Database Backups', subtitle: 'Snapshot, download & restore database', url: '{{ route('backups.index') }}', group: 'System', icon: 'ri-database-2-line' },
            { title: 'Company Settings', subtitle: 'Rates, logos, printing & terminal config', url: '{{ route('settings.index') }}', group: 'Settings', icon: 'ri-settings-3-line' },
            { title: 'My Profile', subtitle: 'Account preferences & theme styling', url: '{{ route('profile') }}', group: 'Settings', icon: 'ri-user-settings-line' },
        ],

        init() {
            this.results = this.staticLinks;
        },

        open() {
            this.isOpen = true;
            this.query = '';
            this.results = this.staticLinks;
            this.selectedIndex = 0;
            this.$nextTick(() => {
                this.$refs.searchInput?.focus();
            });
        },

        close() {
            this.isOpen = false;
        },

        toggle() {
            this.isOpen ? this.close() : this.open();
        },

        handleGlobalKeydown(e) {
            if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
                e.preventDefault();
                e.stopPropagation();
                this.toggle();
            }
        },

        async search() {
            const q = this.query.trim().toLowerCase();
            if (!q) {
                this.results = this.staticLinks;
                this.selectedIndex = 0;
                return;
            }

            this.isLoading = true;
            try {
                const searchUrl = '{{ route('search') }}' + '?q=' + encodeURIComponent(q);
                const response = await fetch(searchUrl, {
                    headers: { 'Accept': 'application/json' }
                });
                const filteredStatic = this.staticLinks.filter(item =>
                    item.title.toLowerCase().includes(q) ||
                    (item.subtitle && item.subtitle.toLowerCase().includes(q)) ||
                    (item.group && item.group.toLowerCase().includes(q))
                );

                if (response.ok) {
                    const data = await response.json();
                    const serverResults = data.results || [];
                    const seenUrls = new Set();
                    const combined = [];

                    for (const item of [...filteredStatic, ...serverResults]) {
                        if (!seenUrls.has(item.url)) {
                            seenUrls.add(item.url);
                            combined.push(item);
                        }
                    }
                    this.results = combined;
                } else {
                    this.results = filteredStatic;
                }
            } catch (err) {
                this.results = this.staticLinks.filter(item =>
                    item.title.toLowerCase().includes(q) ||
                    (item.subtitle && item.subtitle.toLowerCase().includes(q)) ||
                    (item.group && item.group.toLowerCase().includes(q))
                );
            } finally {
                this.isLoading = false;
                this.selectedIndex = 0;
            }
        },

        selectNext() {
            if (this.results.length === 0) return;
            this.selectedIndex = (this.selectedIndex + 1) % this.results.length;
            this.scrollActiveIntoView();
        },

        selectPrev() {
            if (this.results.length === 0) return;
            this.selectedIndex = (this.selectedIndex - 1 + this.results.length) % this.results.length;
            this.scrollActiveIntoView();
        },

        confirmSelection() {
            if (this.results.length > 0 && this.results[this.selectedIndex]) {
                const targetUrl = this.results[this.selectedIndex].url;
                if (targetUrl) {
                    window.location.href = targetUrl;
                }
            }
        },

        scrollActiveIntoView() {
            this.$nextTick(() => {
                const activeEl = this.$refs.resultsList?.querySelector(`[data-index="${this.selectedIndex}"]`);
                if (activeEl) {
                    activeEl.scrollIntoView({ block: 'nearest' });
                }
            });
        }
    }));
});

// Infallible global helper function
window.openSearchModal = function() {
    window.dispatchEvent(new CustomEvent('open-search-modal'));
};
</script>
