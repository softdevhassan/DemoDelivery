@props([
    'name',
    'id' => null,
    'options' => [],
    'value' => null,
    'placeholder' => 'Select an option...',
    'required' => false,
    'size' => 'md',
])

@php
    $elementId = $id ?? $name ?? 'searchable_select_' . \Illuminate\Support\Str::random(8);
    $normalizedOptions = collect($options)->map(function ($opt) {
        if (is_array($opt)) {
            return [
                'value' => (string) ($opt['value'] ?? $opt['id'] ?? ''),
                'label' => (string) ($opt['label'] ?? $opt['name'] ?? $opt['truck_no'] ?? ''),
                'sublabel' => isset($opt['sublabel']) ? (string) $opt['sublabel'] : (isset($opt['driver_name']) ? (string) $opt['driver_name'] : null),
            ];
        }
        if (is_object($opt)) {
            return [
                'value' => (string) ($opt->value ?? $opt->id ?? ''),
                'label' => (string) ($opt->label ?? $opt->name ?? $opt->truck_no ?? ''),
                'sublabel' => $opt->sublabel ?? $opt->driver_name ?? null,
            ];
        }
        return [
            'value' => (string) $opt,
            'label' => (string) $opt,
            'sublabel' => null,
        ];
    })->values()->all();

    $initialValue = old($name, $value);
@endphp

<div
    x-data="{
        isOpen: false,
        searchQuery: '',
        selectedValue: @js((string) $initialValue),
        options: @js($normalizedOptions),
        highlightedIndex: 0,
        placeholder: @js($placeholder),

        init() {
            this.$watch('selectedValue', (val) => {
                this.$dispatch('change', val);
                this.$dispatch('input', val);
                if (this.$refs.hiddenInput) {
                    this.$refs.hiddenInput.value = val;
                    this.$refs.hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                    this.$refs.hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
                }
            });
        },

        get selectedOption() {
            return this.options.find(opt => String(opt.value) === String(this.selectedValue)) || null;
        },

        get displayLabel() {
            return this.selectedOption ? this.selectedOption.label : this.placeholder;
        },

        get filteredOptions() {
            const q = this.searchQuery.toLowerCase().trim();
            if (!q) return this.options;
            return this.options.filter(opt =>
                (opt.label && opt.label.toLowerCase().includes(q)) ||
                (opt.sublabel && opt.sublabel.toLowerCase().includes(q))
            );
        },

        toggle() {
            this.isOpen = !this.isOpen;
            if (this.isOpen) {
                this.searchQuery = '';
                this.highlightedIndex = 0;
                this.$nextTick(() => {
                    this.$refs.searchInput?.focus();
                });
            }
        },

        close() {
            this.isOpen = false;
            this.searchQuery = '';
        },

        select(option) {
            this.selectedValue = String(option.value);
            this.close();
        },

        clear() {
            this.selectedValue = '';
            this.close();
        },

        selectNext() {
            const total = this.filteredOptions.length;
            if (total === 0) return;
            this.highlightedIndex = (this.highlightedIndex + 1) % total;
            this.scrollHighlightedIntoView();
        },

        selectPrev() {
            const total = this.filteredOptions.length;
            if (total === 0) return;
            this.highlightedIndex = (this.highlightedIndex - 1 + total) % total;
            this.scrollHighlightedIntoView();
        },

        selectHighlighted() {
            const opts = this.filteredOptions;
            if (opts[this.highlightedIndex]) {
                this.select(opts[this.highlightedIndex]);
            }
        },

        scrollHighlightedIntoView() {
            this.$nextTick(() => {
                const list = this.$refs.optionsList;
                if (!list) return;
                const active = list.children[this.highlightedIndex];
                if (active) {
                    active.scrollIntoView({ block: 'nearest' });
                }
            });
        }
    }"
    x-modelable="selectedValue"
    @click.outside="close()"
    @keydown.escape.stop="close()"
    {{ $attributes->merge(['class' => 'relative w-full']) }}
>
    <!-- Hidden Input for Form Submission -->
    <input
        type="hidden"
        name="{{ $name }}"
        id="{{ $elementId }}"
        x-ref="hiddenInput"
        :value="selectedValue"
        {{ $required ? 'required' : '' }}
    />

    <!-- Combobox Trigger Button -->
    <button
        type="button"
        @click="toggle()"
        class="w-full flex items-center justify-between {{ $size === 'sm' ? 'px-2.5 py-1 rounded-lg text-[11px]' : 'px-3 py-2 rounded-xl text-xs' }} border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 font-medium text-left transition-colors focus:outline-none focus:ring-2 focus:ring-accent-500 cursor-pointer"
        :class="isOpen ? 'border-accent-500 ring-2 ring-accent-500/20' : ''"
    >
        <div class="flex items-center gap-2 min-w-0">
            <template x-if="selectedOption">
                <div class="flex items-center gap-1.5 truncate">
                    <span class="text-slate-900 dark:text-slate-100 font-semibold truncate" x-text="selectedOption.label"></span>
                    <template x-if="selectedOption.sublabel">
                        <span class="text-[11px] text-slate-400 dark:text-slate-500 truncate" x-text="`(${selectedOption.sublabel})`"></span>
                    </template>
                </div>
            </template>
            <template x-if="!selectedOption">
                <span class="text-slate-400 dark:text-slate-500 truncate" x-text="placeholder"></span>
            </template>
        </div>

        <div class="flex items-center gap-1 shrink-0 ml-2">
            <template x-if="selectedValue">
                <span
                    role="button"
                    tabindex="0"
                    @click.stop="clear()"
                    class="p-0.5 rounded hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
                    title="Clear selection"
                >
                    <i class="ri-close-line text-sm"></i>
                </span>
            </template>
            <i
                class="ri-arrow-down-s-line text-slate-400 transition-transform duration-200"
                :class="isOpen ? 'rotate-180 text-accent-500' : ''"
            ></i>
        </div>
    </button>

    <!-- Dropdown Panel (0 box-shadow, 1px border) -->
    <div
        x-show="isOpen"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 translate-y-1 scale-98"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-1 scale-98"
        x-cloak
        class="absolute z-50 left-0 right-0 mt-1 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden"
    >
        <!-- Filter Search Bar -->
        <div class="p-2 border-b border-slate-100 dark:border-slate-800">
            <div class="relative">
                <i class="ri-search-line absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input
                    x-ref="searchInput"
                    x-model="searchQuery"
                    @keydown.down.prevent="selectNext()"
                    @keydown.up.prevent="selectPrev()"
                    @keydown.enter.prevent="selectHighlighted()"
                    type="text"
                    placeholder="Search options..."
                    class="w-full pl-8 pr-3 py-1.5 bg-slate-50 dark:bg-slate-800/80 rounded-lg text-xs border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:border-accent-500"
                />
            </div>
        </div>

        <!-- Options Scrollable List -->
        <div
            x-ref="optionsList"
            class="max-h-56 overflow-y-auto p-1 divide-y divide-slate-100 dark:divide-slate-800/50"
        >
            <template x-for="(opt, idx) in filteredOptions" :key="opt.value + '_' + idx">
                <div
                    @click="select(opt)"
                    @mouseenter="highlightedIndex = idx"
                    class="flex items-center justify-between px-2.5 py-2 rounded-lg cursor-pointer text-xs transition-colors"
                    :class="[
                        highlightedIndex === idx ? 'bg-accent-50 dark:bg-accent-500/10 text-accent-600 dark:text-accent-400' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800/50',
                        String(opt.value) === String(selectedValue) ? 'font-semibold' : ''
                    ]"
                >
                    <div class="min-w-0 pr-2">
                        <div class="truncate" x-text="opt.label"></div>
                        <template x-if="opt.sublabel">
                            <div class="text-[10px] text-slate-400 dark:text-slate-500 truncate" x-text="opt.sublabel"></div>
                        </template>
                    </div>
                    <template x-if="String(opt.value) === String(selectedValue)">
                        <i class="ri-check-line text-accent-500 text-sm shrink-0"></i>
                    </template>
                </div>
            </template>

            <template x-if="filteredOptions.length === 0">
                <div class="py-4 text-center text-xs text-slate-400 dark:text-slate-500">
                    No matching options found
                </div>
            </template>
        </div>
    </div>
</div>
