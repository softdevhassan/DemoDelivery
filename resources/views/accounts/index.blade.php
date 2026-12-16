<x-layouts.dashboard title="Chart of Accounts">
    <div
        class="space-y-6"
        x-data="{
            createModalOpen: false,
            editModalOpen: false,
            activeAccount: null,
            viewMode: '{{ request('view', 'hierarchy') }}',
            expandedCategories: {
                asset: true,
                liability: true,
                equity: true,
                revenue: true,
                expense: true
            },
            toggleCategory(cat) {
                this.expandedCategories[cat] = !this.expandedCategories[cat];
            },
            expandAll() {
                Object.keys(this.expandedCategories).forEach(k => this.expandedCategories[k] = true);
            },
            collapseAll() {
                Object.keys(this.expandedCategories).forEach(k => this.expandedCategories[k] = false);
            }
        }"
    >

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Chart of Accounts
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Manage assets, liabilities, equity, revenues, and expense accounts with double-entry integrity.
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    onclick="window.openCurrentPrintModal('Chart of Accounts')"
                    class="inline-flex items-center gap-1.5 bg-accent-500 hover:bg-accent-600 text-white text-xs font-semibold rounded-xl px-3.5 py-2 cursor-pointer shadow-xs transition-colors"
                    title="Print Chart of Accounts"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
                <button
                    @click="createModalOpen = true"
                    type="button"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors shadow-xs cursor-pointer"
                >
                    <i class="ri-add-line text-sm"></i>
                    <span>New Account</span>
                </button>
            </div>
        </div>

        <!-- Metric Badges -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <a href="{{ route('accounts.index', array_filter(['view' => request('view')])) }}" class="p-3.5 rounded-2xl border transition-all {{ empty($typeFilter) ? 'border-accent-500/50 bg-accent-500/5' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900' }}">
                <span class="text-xs text-slate-500 font-medium">All Accounts</span>
                <p class="text-xl font-bold text-slate-900 dark:text-slate-100 mt-1">{{ $counts['total'] }}</p>
            </a>
            <a href="{{ route('accounts.index', array_filter(['type' => 'asset', 'view' => request('view')])) }}" class="p-3.5 rounded-2xl border transition-all {{ $typeFilter === 'asset' ? 'border-accent-500/50 bg-accent-500/5' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900' }}">
                <span class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold uppercase tracking-wider">Assets</span>
                <p class="text-xl font-bold text-slate-900 dark:text-slate-100 mt-1">{{ $counts['asset'] }}</p>
            </a>
            <a href="{{ route('accounts.index', array_filter(['type' => 'liability', 'view' => request('view')])) }}" class="p-3.5 rounded-2xl border transition-all {{ $typeFilter === 'liability' ? 'border-accent-500/50 bg-accent-500/5' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900' }}">
                <span class="text-xs text-rose-600 dark:text-rose-400 font-semibold uppercase tracking-wider">Liabilities</span>
                <p class="text-xl font-bold text-slate-900 dark:text-slate-100 mt-1">{{ $counts['liability'] }}</p>
            </a>
            <a href="{{ route('accounts.index', array_filter(['type' => 'equity', 'view' => request('view')])) }}" class="p-3.5 rounded-2xl border transition-all {{ $typeFilter === 'equity' ? 'border-accent-500/50 bg-accent-500/5' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900' }}">
                <span class="text-xs text-purple-600 dark:text-purple-400 font-semibold uppercase tracking-wider">Equity</span>
                <p class="text-xl font-bold text-slate-900 dark:text-slate-100 mt-1">{{ $counts['equity'] }}</p>
            </a>
            <a href="{{ route('accounts.index', array_filter(['type' => 'revenue', 'view' => request('view')])) }}" class="p-3.5 rounded-2xl border transition-all {{ $typeFilter === 'revenue' ? 'border-accent-500/50 bg-accent-500/5' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900' }}">
                <span class="text-xs text-blue-600 dark:text-blue-400 font-semibold uppercase tracking-wider">Revenue</span>
                <p class="text-xl font-bold text-slate-900 dark:text-slate-100 mt-1">{{ $counts['revenue'] }}</p>
            </a>
            <a href="{{ route('accounts.index', array_filter(['type' => 'expense', 'view' => request('view')])) }}" class="p-3.5 rounded-2xl border transition-all {{ $typeFilter === 'expense' ? 'border-accent-500/50 bg-accent-500/5' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900' }}">
                <span class="text-xs text-amber-600 dark:text-amber-400 font-semibold uppercase tracking-wider">Expenses</span>
                <p class="text-xl font-bold text-slate-900 dark:text-slate-100 mt-1">{{ $counts['expense'] }}</p>
            </a>
        </div>

        <!-- Filter & View Mode Switcher Bar -->
        <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1">
                <form method="GET" action="{{ route('accounts.index') }}" class="w-full sm:w-80 relative">
                    @if(!empty($typeFilter))
                        <input type="hidden" name="type" value="{{ $typeFilter }}">
                    @endif
                    <input type="hidden" name="view" :value="viewMode">
                    <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Search by code, title, or sub-type..."
                        class="w-full pl-10 pr-4 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                    >
                </form>

                <!-- 2 Mode Tabs: Hierarchy (Default) & List -->
                <div class="inline-flex items-center p-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700/60 shrink-0">
                    <button
                        type="button"
                        @click="viewMode = 'hierarchy'"
                        :class="viewMode === 'hierarchy' ? 'bg-white dark:bg-slate-900 text-accent-600 dark:text-accent-400 font-bold shadow-sm' : 'text-slate-600 dark:text-slate-400 font-medium hover:text-slate-900 dark:hover:text-slate-200'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs transition-all cursor-pointer"
                        title="Hierarchical Tree Mode (Default)"
                    >
                        <i class="ri-node-tree text-sm"></i>
                        <span>Hierarchy Mode</span>
                    </button>
                    <button
                        type="button"
                        @click="viewMode = 'list'"
                        :class="viewMode === 'list' ? 'bg-white dark:bg-slate-900 text-accent-600 dark:text-accent-400 font-bold shadow-sm' : 'text-slate-600 dark:text-slate-400 font-medium hover:text-slate-900 dark:hover:text-slate-200'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs transition-all cursor-pointer"
                        title="Standard Tabular List Mode"
                    >
                        <i class="ri-table-line text-sm"></i>
                        <span>List Mode</span>
                    </button>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('reports.trial-balance') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                    <i class="ri-scales-3-line"></i>
                    <span>Trial Balance</span>
                </a>
                <a href="{{ route('reports.profit-loss') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                    <i class="ri-funds-line"></i>
                    <span>Profit & Loss</span>
                </a>
            </div>
        </div>

        <!-- MODE 1: HIERARCHY MODE (DEFAULT) -->
        <div x-show="viewMode === 'hierarchy'" class="space-y-4">
            <!-- Hierarchy Toolbar -->
            <div class="flex items-center justify-between px-1">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Showing accounts grouped by category, sub-ledger, and account code.
                </p>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="expandAll()"
                        class="text-xs font-semibold text-accent-600 dark:text-accent-400 hover:underline inline-flex items-center gap-1"
                    >
                        <i class="ri-add-circle-line"></i> Expand All
                    </button>
                    <span class="text-slate-300 dark:text-slate-700">|</span>
                    <button
                        type="button"
                        @click="collapseAll()"
                        class="text-xs font-semibold text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 inline-flex items-center gap-1"
                    >
                        <i class="ri-indeterminate-circle-line"></i> Collapse All
                    </button>
                </div>
            </div>

            <!-- Categories Tree -->
            <div class="space-y-4">
                @foreach($hierarchy as $typeKey => $category)
                    @if(empty($typeFilter) || $typeFilter === $typeKey)
                        @php
                            $catAccounts = $category['accounts'];
                            $groups = $catAccounts->groupBy('sub_type');
                            $colorMap = [
                                'emerald' => [
                                    'badge' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                                    'border' => 'hover:border-emerald-500/40',
                                    'total_bg' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
                                ],
                                'rose' => [
                                    'badge' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20',
                                    'border' => 'hover:border-rose-500/40',
                                    'total_bg' => 'bg-rose-500/10 text-rose-700 dark:text-rose-300',
                                ],
                                'purple' => [
                                    'badge' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20',
                                    'border' => 'hover:border-purple-500/40',
                                    'total_bg' => 'bg-purple-500/10 text-purple-700 dark:text-purple-300',
                                ],
                                'blue' => [
                                    'badge' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
                                    'border' => 'hover:border-blue-500/40',
                                    'total_bg' => 'bg-blue-500/10 text-blue-700 dark:text-blue-300',
                                ],
                                'amber' => [
                                    'badge' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
                                    'border' => 'hover:border-amber-500/40',
                                    'total_bg' => 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
                                ],
                            ];
                            $classes = $colorMap[$category['color']] ?? $colorMap['emerald'];
                        @endphp

                        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 relative transition-all">
                            <!-- Category Header / Accordion Button -->
                            <button
                                type="button"
                                @click="toggleCategory('{{ $typeKey }}')"
                                class="w-full px-5 py-4 flex items-center justify-between text-left hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors cursor-pointer border-b border-slate-100 dark:border-slate-800/60 rounded-t-2xl"
                            >
                                <div class="flex items-center gap-3">
                                    <i
                                        class="ri-arrow-down-s-line text-lg text-slate-400 transition-transform duration-200"
                                        :class="expandedCategories['{{ $typeKey }}'] ? 'transform rotate-0' : 'transform -rotate-90'"
                                    ></i>
                                    <span class="px-2.5 py-0.5 rounded-md font-mono text-xs font-bold border {{ $classes['badge'] }}">
                                        {{ $category['code_range'] }}
                                    </span>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-base font-bold text-slate-900 dark:text-slate-100">
                                                {{ $category['title'] }}
                                            </span>
                                            <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 font-semibold">
                                                {{ $catAccounts->count() }} {{ Str::plural('account', $catAccounts->count()) }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 hidden sm:block mt-0.5">
                                            {{ $category['description'] }}
                                        </p>
                                    </div>
                                </div>

                                <div class="text-right">
                                    <span class="text-[11px] uppercase tracking-wider text-slate-400 font-semibold block">Total {{ $category['title'] }}</span>
                                    <span class="font-mono text-sm font-bold text-slate-900 dark:text-slate-100">
                                        Rs. {{ number_format($category['total_balance'], 2) }}
                                    </span>
                                </div>
                            </button>

                            <!-- Category Body -->
                            <div x-show="expandedCategories['{{ $typeKey }}']" x-collapse>
                                @if($catAccounts->isEmpty())
                                    <div class="p-8 text-center text-xs text-slate-400 dark:text-slate-500">
                                        <i class="ri-inbox-line text-3xl mb-1 block"></i>
                                        No accounts found in this category.
                                    </div>
                                @else
                                    <div class="divide-y divide-slate-100 dark:divide-slate-800/60">
                                        @foreach($groups as $subType => $groupAccounts)
                                            @php
                                                $subTypeTitle = $subTypeLabels[$subType] ?? ucwords(str_replace('_', ' ', $subType));
                                                $subTypeTotal = (float) $groupAccounts->sum('current_balance');
                                            @endphp
                                            <div class="bg-slate-50/40 dark:bg-slate-950/20">
                                                <!-- Sub-Group Header -->
                                                <div class="px-5 py-2.5 flex items-center justify-between text-xs bg-slate-100/50 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800/50">
                                                    <div class="flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-300">
                                                        <i class="ri-folder-3-line text-accent-500"></i>
                                                        <span>{{ $subTypeTitle }}</span>
                                                        <span class="text-[11px] text-slate-400 font-normal">({{ $groupAccounts->count() }})</span>
                                                    </div>
                                                    <div class="font-mono text-xs font-semibold text-slate-600 dark:text-slate-400">
                                                        Subtotal: Rs. {{ number_format($subTypeTotal, 2) }}
                                                    </div>
                                                </div>

                                                <!-- Accounts List under this Sub-Group -->
                                                <div class="divide-y divide-slate-100 dark:divide-slate-800/40">
                                                    @foreach($groupAccounts as $acc)
                                                        @php
                                                            $isDebit = $acc->isDebitNormal() ? ($acc->current_balance >= 0) : ($acc->current_balance < 0);
                                                            $drCrLabel = $isDebit ? 'Dr' : 'Cr';
                                                            $drCrColor = $isDebit ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400';
                                                            $drCrBadge = $isDebit ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30' : 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/30';
                                                        @endphp
                                                        <div class="px-5 py-3 flex items-center justify-between hover:bg-slate-100/60 dark:hover:bg-slate-800/30 transition-colors text-xs">
                                                            <!-- Left: Tree connector + Code + Name & Details -->
                                                            <div class="flex items-center gap-3 pl-4 sm:pl-6 min-w-0">
                                                                <span class="text-slate-300 dark:text-slate-700 font-mono select-none">└──</span>
                                                                <span class="font-mono font-bold px-2 py-0.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-200 text-xs shrink-0">
                                                                    {{ $acc->code }}
                                                                </span>
                                                                <div class="min-w-0">
                                                                    <div class="flex items-center gap-2 flex-wrap">
                                                                        <a
                                                                            href="{{ route('reports.ledger', ['account_id' => $acc->id]) }}"
                                                                            class="font-semibold text-slate-900 dark:text-slate-100 hover:text-accent-500 hover:underline transition-colors text-xs"
                                                                        >
                                                                            {{ $acc->name }}
                                                                        </a>
                                                                        @if($acc->is_system)
                                                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-500 border border-slate-200 dark:border-slate-700">
                                                                                System
                                                                            </span>
                                                                        @endif
                                                                        @if($acc->ntn)
                                                                            <span class="px-1.5 py-0.2 rounded text-[10px] font-mono bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                                                                NTN: {{ $acc->ntn }}
                                                                            </span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="flex items-center gap-2 text-[11px] text-slate-400 flex-wrap mt-0.5">
                                                                        @if($acc->phone)
                                                                            <span class="font-mono">{{ $acc->phone }}</span>
                                                                        @endif
                                                                        @if($acc->email)
                                                                            <span>• {{ $acc->email }}</span>
                                                                        @endif
                                                                        @if($acc->address)
                                                                            <span class="truncate max-w-xs">• {{ Str::limit($acc->address, 45) }}</span>
                                                                        @endif
                                                                        @if($acc->notes)
                                                                            <span class="italic">• {{ Str::limit($acc->notes, 40) }}</span>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <!-- Right: Status + Balance (Green for Dr, Red for Cr) + 3-Dot Actions -->
                                                            <div class="flex items-center gap-4 shrink-0 pl-3">
                                                                <div>
                                                                    @if($acc->is_active)
                                                                        <span class="inline-flex items-center gap-1 text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold">
                                                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                                                                        </span>
                                                                    @else
                                                                        <span class="inline-flex items-center gap-1 text-[11px] text-slate-400 font-semibold">
                                                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Inactive
                                                                        </span>
                                                                    @endif
                                                                </div>

                                                                <div class="text-right min-w-[140px]">
                                                                    <div class="font-mono font-bold text-xs {{ $drCrColor }} flex items-center justify-end gap-1">
                                                                        <span>Rs. {{ number_format(abs((float) $acc->current_balance), 2) }}</span>
                                                                        <span class="px-1.5 py-0.2 rounded text-[10px] font-extrabold {{ $drCrBadge }}">{{ $drCrLabel }}</span>
                                                                    </div>
                                                                    @if((float) $acc->opening_balance > 0)
                                                                        <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                                                            Op: Rs. {{ number_format((float) $acc->opening_balance, 2) }}
                                                                            <span class="{{ $acc->opening_balance_type === 'debit' ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-rose-600 dark:text-rose-400 font-bold' }}">
                                                                                {{ strtoupper($acc->opening_balance_type === 'debit' ? 'Dr' : 'Cr') }}
                                                                            </span>
                                                                        </div>
                                                                    @endif
                                                                </div>

                                                                <!-- 3-Dot Action Menu -->
                                                                <div x-data="{ open: false }" class="relative inline-block text-left" :class="open ? 'z-50' : ''">
                                                                    <button
                                                                        type="button"
                                                                        @click="open = !open"
                                                                        @click.outside="open = false"
                                                                        class="p-1 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 transition-colors"
                                                                        title="Actions"
                                                                    >
                                                                        <i class="ri-more-2-fill text-xs"></i>
                                                                    </button>

                                                                    <div
                                                                        x-show="open"
                                                                        x-cloak
                                                                        x-transition
                                                                        class="absolute right-0 mt-1 w-40 origin-top-right rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xl py-1 z-50 divide-y divide-slate-100 dark:divide-slate-800"
                                                                    >
                                                                        <div class="py-1">
                                                                            <a
                                                                                href="{{ route('reports.ledger', ['account_id' => $acc->id]) }}"
                                                                                class="flex items-center gap-2 px-3 py-1.5 text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"
                                                                            >
                                                                                <i class="ri-file-list-3-line text-sm text-slate-400"></i>
                                                                                <span>View Ledger</span>
                                                                            </a>
                                                                        </div>

                                                                        @if(!$acc->is_system)
                                                                            <div class="py-1">
                                                                                <form method="POST" action="{{ route('accounts.toggle-status', $acc) }}">
                                                                                    @csrf
                                                                                    <button
                                                                                        type="submit"
                                                                                        class="w-full flex items-center gap-2 px-3 py-1.5 text-xs {{ $acc->is_active ? 'text-amber-600 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/40' : 'text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' }} text-left"
                                                                                    >
                                                                                        <i class="{{ $acc->is_active ? 'ri-pause-circle-line' : 'ri-play-circle-line' }} text-sm"></i>
                                                                                        <span>{{ $acc->is_active ? 'Deactivate' : 'Activate' }}</span>
                                                                                    </button>
                                                                                </form>
                                                                            </div>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>

        <!-- MODE 2: LIST / TABLE MODE ("JAISAY A RAHA HAI") -->
        <div x-show="viewMode === 'list'" class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs min-h-[480px] flex flex-col">
            <div class="overflow-x-auto flex-1 pb-36">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50/75 dark:bg-slate-950/75 border-b border-slate-200 dark:border-slate-800 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="py-3 px-4">Account Code</th>
                            <th class="py-3 px-4">Account Title</th>
                            <th class="py-3 px-4">Category</th>
                            <th class="py-3 px-4">Sub-Type</th>
                            <th class="py-3 px-4 text-right">Current Balance</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 font-medium text-slate-700 dark:text-slate-300">
                        @forelse($accounts as $acc)
                            @php
                                $isDebit = $acc->isDebitNormal() ? ($acc->current_balance >= 0) : ($acc->current_balance < 0);
                                $drCrLabel = $isDebit ? 'Dr' : 'Cr';
                                $drCrColor = $isDebit ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400';
                                $drCrBadge = $isDebit ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30' : 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/30';
                            @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-slate-900 dark:text-slate-100">
                                    {{ $acc->code }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <a href="{{ route('reports.ledger', ['account_id' => $acc->id]) }}" class="font-semibold text-slate-900 dark:text-slate-100 hover:text-accent-500 hover:underline">
                                            {{ $acc->name }}
                                        </a>
                                        @if($acc->is_system)
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-500 border border-slate-200 dark:border-slate-700">System</span>
                                        @endif
                                        @if($acc->ntn)
                                            <span class="px-1.5 py-0.2 rounded text-[10px] font-mono bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">NTN: {{ $acc->ntn }}</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-400 flex items-center gap-2 mt-0.5 flex-wrap">
                                        @if($acc->phone)
                                            <span class="font-mono">{{ $acc->phone }}</span>
                                        @endif
                                        @if($acc->email)
                                            <span>• {{ $acc->email }}</span>
                                        @endif
                                        @if($acc->address)
                                            <span class="truncate max-w-xs">• {{ Str::limit($acc->address, 35) }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    @if($acc->type === 'asset')
                                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">Asset</span>
                                    @elseif($acc->type === 'liability')
                                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400">Liability</span>
                                    @elseif($acc->type === 'equity')
                                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-purple-50 text-purple-700 dark:bg-purple-950/40 dark:text-purple-400">Equity</span>
                                    @elseif($acc->type === 'revenue')
                                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400">Revenue</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400">Expense</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-xs capitalize text-slate-500">
                                    {{ str_replace('_', ' ', $acc->sub_type) }}
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="font-mono font-bold text-xs {{ $drCrColor }} flex items-center justify-end gap-1">
                                        <span>Rs. {{ number_format(abs((float) $acc->current_balance), 2) }}</span>
                                        <span class="px-1.5 py-0.2 rounded text-[10px] font-extrabold {{ $drCrBadge }}">{{ $drCrLabel }}</span>
                                    </div>
                                    @if((float) $acc->opening_balance > 0)
                                        <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                            Op: Rs. {{ number_format((float) $acc->opening_balance, 2) }}
                                            <span class="{{ $acc->opening_balance_type === 'debit' ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-rose-600 dark:text-rose-400 font-bold' }}">
                                                {{ strtoupper($acc->opening_balance_type === 'debit' ? 'Dr' : 'Cr') }}
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($acc->is_active)
                                        <span class="inline-flex items-center gap-1 text-xs text-emerald-600 dark:text-emerald-400 font-semibold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-xs text-slate-400 font-semibold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Inactive
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div
                                        x-data="{ open: false, openUp: false }"
                                        x-init="$watch('open', value => {
                                            if (value) {
                                                const rect = $el.getBoundingClientRect();
                                                const container = $el.closest('.overflow-x-auto');
                                                const containerBottom = container ? container.getBoundingClientRect().bottom : window.innerHeight;
                                                const spaceBelow = Math.min(window.innerHeight, containerBottom) - rect.bottom;
                                                openUp = spaceBelow < 220 && (rect.top - (container ? container.getBoundingClientRect().top : 0)) > 220;
                                            }
                                        })"
                                        class="relative inline-block text-left"
                                        :class="open ? 'z-50' : ''"
                                    >
                                        <button
                                            type="button"
                                            @click="open = !open"
                                            @click.outside="open = false"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 transition-colors cursor-pointer"
                                            title="Actions"
                                        >
                                            <i class="ri-more-2-fill text-sm"></i>
                                        </button>

                                        <div
                                            x-show="open"
                                            x-cloak
                                            x-transition:enter="transition ease-out duration-100"
                                            x-transition:enter-start="transform opacity-0 scale-95"
                                            x-transition:enter-end="transform opacity-100 scale-100"
                                            x-transition:leave="transition ease-in duration-75"
                                            x-transition:leave-start="transform opacity-100 scale-100"
                                            x-transition:leave-end="transform opacity-0 scale-95"
                                            :class="openUp ? 'bottom-full mb-1 origin-bottom-right' : 'top-full mt-1 origin-top-right'"
                                            class="absolute right-0 w-44 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xl py-1 z-50 divide-y divide-slate-100 dark:divide-slate-800"
                                            style="display: none;"
                                        >
                                            <div class="py-1">
                                                <a
                                                    href="{{ route('reports.ledger', ['account_id' => $acc->id]) }}"
                                                    class="flex items-center gap-2 px-3 py-1.5 text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800"
                                                >
                                                    <i class="ri-file-list-3-line text-sm text-slate-400"></i>
                                                    <span>View Ledger</span>
                                                </a>
                                            </div>

                                            @if(!$acc->is_system)
                                                <div class="py-1">
                                                    <form method="POST" action="{{ route('accounts.toggle-status', $acc) }}">
                                                        @csrf
                                                        <button
                                                            type="submit"
                                                            class="w-full flex items-center gap-2 px-3 py-1.5 text-xs {{ $acc->is_active ? 'text-amber-600 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/40' : 'text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' }} text-left"
                                                        >
                                                            <i class="{{ $acc->is_active ? 'ri-pause-circle-line' : 'ri-play-circle-line' }} text-sm"></i>
                                                            <span>{{ $acc->is_active ? 'Deactivate' : 'Activate' }}</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <i class="ri-folder-open-line text-4xl block mb-2"></i>
                                    No accounts found in this category.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($accounts->hasPages())
                <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                    {{ $accounts->links() }}
                </div>
            @endif
        </div>

        <!-- Create Account Modal -->
        <div
            x-show="createModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
        >
            <div
                @click.away="createModalOpen = false"
                class="w-full max-w-lg bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6 shadow-2xl"
            >
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100">Add Account to Chart of Accounts</h3>
                    <button @click="createModalOpen = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('accounts.store') }}" class="mt-4 space-y-4">
                    @csrf

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Account Code</label>
                            <input type="text" name="code" required placeholder="e.g. 1040" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Category (Head)</label>
                            <select name="type" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                                <option value="asset">Asset (1000s)</option>
                                <option value="liability">Liability (2000s)</option>
                                <option value="equity">Equity (3000s)</option>
                                <option value="revenue">Revenue (4000s)</option>
                                <option value="expense">Expense (5000s)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Account Title / Name</label>
                        <input type="text" name="name" required placeholder="e.g. Allied Bank Gujranwala Branch" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">NTN / STRN (Optional)</label>
                            <input type="text" name="ntn" placeholder="e.g. 1234567-8" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Email (Optional)</label>
                            <input type="email" name="email" placeholder="e.g. contact@domain.com" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Phone Number (Optional)</label>
                            <input type="text" name="phone" placeholder="0300-1234567" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Sub-Type</label>
                            <select name="sub_type" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                                <option value="cash">Cash Account</option>
                                <option value="bank">Bank Account</option>
                                <option value="customer">Customer / Party</option>
                                <option value="vendor">Vendor / Transporter</option>
                                <option value="staff">Staff Advance</option>
                                <option value="direct_income">Direct Cargo Income</option>
                                <option value="direct_cost">Direct Freight Cost</option>
                                <option value="operating_expense">Operating Expense</option>
                                <option value="capital">Capital / Equity</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Postal / Business Address (Optional)</label>
                        <input type="text" name="address" placeholder="e.g. Stadium Road, Gujranwala" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Opening Date</label>
                            <input type="date" name="opening_date" value="{{ date('Y-m-d') }}" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Opening Balance (Rs.)</label>
                            <input type="number" step="0.01" name="opening_balance" value="0.00" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Balance Type</label>
                            <select name="opening_balance_type" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500 font-bold">
                                <option value="debit" class="text-emerald-600 font-bold">Debit (Dr) — Green</option>
                                <option value="credit" class="text-rose-600 font-bold">Credit (Cr) — Red</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Notes / Description (Optional)</label>
                        <textarea name="notes" rows="2" placeholder="Account details or remarks..." class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-accent-500"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="createModalOpen = false" class="px-4 py-2 text-sm font-semibold text-slate-600 hover:text-slate-800 dark:text-slate-400">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-accent-500 text-white font-semibold text-sm hover:bg-accent-600 shadow-sm cursor-pointer">Save Account</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-layouts.dashboard>

