/**
 * Universal Searchable Select Enhancer
 * Transforms standard <select> elements into accessible, searchable,
 * dark-mode aware comboboxes matching Hassan Ali's design system.
 */

// Active dropdown singleton tracking across the document
let activeInstance = null;

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

/**
 * Enhances a single <select> element
 * @param {HTMLSelectElement} select
 */
export function enhanceSelect(select) {
    if (!select || select.nodeType !== Node.ELEMENT_NODE) return;
    if (select.tagName !== 'SELECT') return;
    if (select.hasAttribute('data-no-search') || select.classList.contains('no-search')) return;
    if (select.multiple) return;
    if (select.dataset.searchableEnhanced === 'true') return;

    // Check if select is inside a template tag
    if (select.closest('template')) return;

    select.dataset.searchableEnhanced = 'true';

    // Build Wrapper
    const wrapper = document.createElement('div');
    wrapper.className = 'searchable-select-wrapper relative';

    // Transfer layout classes from original select to wrapper
    if (select.classList.contains('w-full') || select.style.width === '100%') {
        wrapper.classList.add('w-full', 'block');
    } else {
        wrapper.classList.add('inline-block');
    }

    if (select.classList.contains('flex-1')) wrapper.classList.add('flex-1');
    if (select.classList.contains('max-w-xs')) wrapper.classList.add('max-w-xs');
    if (select.classList.contains('max-w-sm')) wrapper.classList.add('max-w-sm');
    if (select.classList.contains('max-w-md')) wrapper.classList.add('max-w-md');

    // Build Trigger Button
    const isSmall = select.classList.contains('text-xs') || select.classList.contains('text-[11px]') || select.classList.contains('py-1') || select.classList.contains('py-1.5');
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');

    const paddingClass = isSmall ? 'px-2.5 py-1.5 text-xs' : 'px-3.5 py-2 text-sm';
    const roundedClass = isSmall ? 'rounded-lg' : 'rounded-xl';

    trigger.className = `searchable-trigger w-full flex items-center justify-between text-left font-sans transition-all duration-150 border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-850 dark:text-slate-100 hover:border-slate-300 dark:hover:border-slate-700 focus:outline-none focus:ring-2 focus:ring-accent-500 ${paddingClass} ${roundedClass}`;

    if (select.disabled) {
        trigger.disabled = true;
        trigger.classList.add('opacity-50', 'cursor-not-allowed');
    } else {
        trigger.classList.add('cursor-pointer');
    }

    trigger.innerHTML = `
        <div class="searchable-label flex items-center gap-2 min-w-0 flex-1 truncate select-none">
            <span class="truncate"></span>
        </div>
        <div class="flex items-center gap-1.5 shrink-0 ml-2 select-none">
            <span role="button" tabindex="0" class="searchable-clear hidden p-0.5 rounded hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer transition-colors" title="Clear selection">
                <i class="ri-close-line text-sm leading-none"></i>
            </span>
            <i class="searchable-chevron ri-arrow-down-s-line text-slate-400 text-base leading-none transition-transform duration-200"></i>
        </div>
    `;

    const labelSpan = trigger.querySelector('.searchable-label span');
    const clearBtn = trigger.querySelector('.searchable-clear');
    const chevronIcon = trigger.querySelector('.searchable-chevron');

    // Insert wrapper into DOM and place select inside
    select.parentNode.insertBefore(wrapper, select);
    wrapper.appendChild(select);
    wrapper.appendChild(trigger);

    // Style native select so it remains accessible to validation, Alpine x-model and form submit
    select.style.position = 'absolute';
    select.style.top = '0';
    select.style.left = '0';
    select.style.width = '100%';
    select.style.height = '100%';
    select.style.opacity = '0';
    select.style.pointerEvents = 'none';
    select.style.zIndex = '-1';
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');

    // Build Floating Dropdown Menu (appended to document.body for zero clipping)
    const dropdown = document.createElement('div');
    dropdown.className = 'searchable-dropdown fixed z-[99999] flex flex-col font-sans bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden text-slate-800 dark:text-slate-100 shadow-2xl transition-opacity duration-150';
    dropdown.style.display = 'none';
    dropdown.setAttribute('role', 'listbox');

    dropdown.innerHTML = `
        <div class="searchable-search-wrap p-2 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/60 shrink-0">
            <div class="relative flex items-center">
                <i class="ri-search-line absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                <input type="text"
                    placeholder="Search options..."
                    autocomplete="off"
                    spellcheck="false"
                    class="searchable-input w-full pl-8 pr-7 py-1.5 bg-white dark:bg-slate-900 rounded-lg text-xs border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:border-accent-500 focus:ring-1 focus:ring-accent-500" />
                <button type="button" class="searchable-input-clear hidden absolute right-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" title="Clear search">
                    <i class="ri-close-line text-sm"></i>
                </button>
            </div>
        </div>
        <div class="searchable-options-list max-h-60 overflow-y-auto p-1 divide-y divide-slate-100/40 dark:divide-slate-800/40 focus:outline-none"></div>
        <div class="searchable-empty hidden py-4 px-3 text-center text-xs text-slate-400 dark:text-slate-500 select-none">
            No matching options found
        </div>
    `;

    document.body.appendChild(dropdown);

    const searchInput = dropdown.querySelector('.searchable-input');
    const searchInputClear = dropdown.querySelector('.searchable-input-clear');
    const optionsList = dropdown.querySelector('.searchable-options-list');
    const emptyState = dropdown.querySelector('.searchable-empty');

    let isOpen = false;
    let highlightedIndex = -1;

    // Synchronize Trigger Label with Native Select
    function updateTriggerLabel() {
        const selectedOption = select.selectedOptions && select.selectedOptions[0];
        const val = select.value;

        if (selectedOption && (val !== '' || selectedOption.text.trim() !== '')) {
            labelSpan.textContent = selectedOption.text.trim();
            if (val === '') {
                labelSpan.classList.add('text-slate-400', 'dark:text-slate-500');
                labelSpan.classList.remove('text-slate-900', 'dark:text-slate-100', 'font-medium');
                clearBtn.classList.add('hidden');
            } else {
                labelSpan.classList.remove('text-slate-400', 'dark:text-slate-500');
                labelSpan.classList.add('text-slate-900', 'dark:text-slate-100', 'font-medium');
                if (!select.required && !select.disabled) {
                    clearBtn.classList.remove('hidden');
                } else {
                    clearBtn.classList.add('hidden');
                }
            }
        } else {
            const placeholder = select.getAttribute('placeholder') || (select.options[0] ? select.options[0].text : 'Select an option...');
            labelSpan.textContent = placeholder;
            labelSpan.classList.add('text-slate-400', 'dark:text-slate-500');
            labelSpan.classList.remove('text-slate-900', 'dark:text-slate-100', 'font-medium');
            clearBtn.classList.add('hidden');
        }
    }

    // Populate Options List into Dropdown
    function populateOptions() {
        optionsList.innerHTML = '';
        const groups = select.querySelectorAll('optgroup');

        const createOptionItem = (opt, idx) => {
            const isSelected = opt.selected || String(select.value) === String(opt.value);
            const item = document.createElement('div');
            item.role = 'option';
            item.dataset.value = opt.value;
            item.dataset.searchText = (opt.text + ' ' + opt.value).toLowerCase();
            item.tabIndex = -1;

            item.className = `searchable-option flex items-center justify-between px-3 py-2 rounded-lg cursor-pointer text-xs transition-colors duration-100 select-none ${
                isSelected
                    ? 'font-semibold bg-accent-50 dark:bg-accent-500/10 text-accent-600 dark:text-accent-400'
                    : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100/70 dark:hover:bg-slate-800/60'
            }`;

            const labelDiv = document.createElement('div');
            labelDiv.className = 'truncate pr-2';
            labelDiv.textContent = opt.text.trim() || '—';
            item.appendChild(labelDiv);

            if (isSelected) {
                const checkIcon = document.createElement('i');
                checkIcon.className = 'ri-check-line text-accent-500 text-sm shrink-0';
                item.appendChild(checkIcon);
            }

            item.addEventListener('mouseenter', () => {
                setHighlighted(item);
            });

            item.addEventListener('click', (e) => {
                e.stopPropagation();
                selectValue(opt.value);
            });

            return item;
        };

        if (groups.length > 0) {
            groups.forEach((group) => {
                const groupHeader = document.createElement('div');
                groupHeader.className = 'px-3 pt-2 pb-1 text-[10px] font-semibold tracking-wider uppercase text-slate-400 dark:text-slate-500 select-none';
                groupHeader.textContent = group.label;
                optionsList.appendChild(groupHeader);

                Array.from(group.children).forEach((opt, idx) => {
                    if (opt.tagName === 'OPTION') {
                        optionsList.appendChild(createOptionItem(opt, idx));
                    }
                });
            });
        } else {
            Array.from(select.options).forEach((opt, idx) => {
                optionsList.appendChild(createOptionItem(opt, idx));
            });
        }
    }

    // Filter Options based on Query
    function filterOptions(query) {
        const q = query.toLowerCase().trim();
        const items = optionsList.querySelectorAll('.searchable-option');
        let visibleCount = 0;
        let firstVisible = null;

        items.forEach((item) => {
            const text = item.dataset.searchText || '';
            const matches = !q || text.includes(q);
            if (matches) {
                item.classList.remove('hidden');
                visibleCount++;
                if (!firstVisible) firstVisible = item;
            } else {
                item.classList.add('hidden');
            }
        });

        if (visibleCount === 0) {
            emptyState.classList.remove('hidden');
            optionsList.classList.add('hidden');
        } else {
            emptyState.classList.add('hidden');
            optionsList.classList.remove('hidden');
        }

        if (firstVisible) {
            setHighlighted(firstVisible);
        } else {
            clearHighlighted();
        }
    }

    function getVisibleOptions() {
        return Array.from(optionsList.querySelectorAll('.searchable-option:not(.hidden)'));
    }

    function setHighlighted(item) {
        clearHighlighted();
        if (!item) return;
        item.classList.add('searchable-highlighted', 'bg-accent-500/10', 'text-accent-600', 'dark:text-accent-400');
        item.scrollIntoView({ block: 'nearest' });
    }

    function clearHighlighted() {
        const highlighted = optionsList.querySelector('.searchable-highlighted');
        if (highlighted) {
            highlighted.classList.remove('searchable-highlighted', 'bg-accent-500/10');
            // If it was not originally selected, restore text color
            if (!highlighted.querySelector('.ri-check-line')) {
                highlighted.classList.remove('text-accent-600', 'dark:text-accent-400');
            }
        }
    }

    function getHighlighted() {
        return optionsList.querySelector('.searchable-highlighted');
    }

    function positionDropdown() {
        if (!isOpen) return;
        const rect = trigger.getBoundingClientRect();
        if (rect.width === 0 && rect.height === 0) {
            closeDropdown();
            return;
        }

        const viewportHeight = window.innerHeight;
        const viewportWidth = window.innerWidth;
        const margin = 4;
        const width = Math.max(rect.width, 200);

        dropdown.style.display = 'flex';
        dropdown.style.visibility = 'hidden';
        const dropdownHeight = dropdown.offsetHeight || 280;
        dropdown.style.visibility = '';

        const spaceBelow = viewportHeight - rect.bottom;
        const spaceAbove = rect.top;

        let top;
        if (spaceBelow < dropdownHeight && spaceAbove > spaceBelow) {
            top = Math.max(8, rect.top - dropdownHeight - margin);
        } else {
            top = rect.bottom + margin;
        }

        let left = rect.left;
        if (left + width > viewportWidth - 8) {
            left = Math.max(8, viewportWidth - width - 8);
        }
        if (left < 8) left = 8;

        dropdown.style.top = `${Math.round(top)}px`;
        dropdown.style.left = `${Math.round(left)}px`;
        dropdown.style.width = `${Math.round(width)}px`;
    }

    function openDropdown() {
        if (select.disabled || isOpen) return;

        // Close any other open dropdown
        if (activeInstance && activeInstance !== instance) {
            activeInstance.close();
        }
        activeInstance = instance;

        isOpen = true;
        trigger.setAttribute('aria-expanded', 'true');
        trigger.classList.add('border-accent-500', 'ring-2', 'ring-accent-500/20');
        chevronIcon.classList.add('rotate-180', 'text-accent-500');

        populateOptions();
        searchInput.value = '';
        searchInputClear.classList.add('hidden');
        filterOptions('');

        positionDropdown();

        // Focus search input
        requestAnimationFrame(() => {
            searchInput.focus();
            // Highlight selected item initially
            const selectedItem = optionsList.querySelector('.ri-check-line')?.closest('.searchable-option');
            if (selectedItem) {
                setHighlighted(selectedItem);
            } else {
                const first = getVisibleOptions()[0];
                if (first) setHighlighted(first);
            }
        });

        window.addEventListener('scroll', onScrollOrResize, { passive: true, capture: true });
        window.addEventListener('resize', onScrollOrResize, { passive: true });
    }

    function closeDropdown() {
        if (!isOpen) return;
        isOpen = false;
        trigger.setAttribute('aria-expanded', 'false');
        trigger.classList.remove('border-accent-500', 'ring-2', 'ring-accent-500/20');
        chevronIcon.classList.remove('rotate-180', 'text-accent-500');

        dropdown.style.display = 'none';

        window.removeEventListener('scroll', onScrollOrResize, { capture: true });
        window.removeEventListener('resize', onScrollOrResize);

        if (activeInstance === instance) {
            activeInstance = null;
        }
    }

    function onScrollOrResize() {
        if (!isOpen) return;
        requestAnimationFrame(positionDropdown);
    }

    function selectValue(val) {
        select.value = val;
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));
        updateTriggerLabel();
        closeDropdown();
        trigger.focus();
    }

    // Trigger Click
    trigger.addEventListener('click', (e) => {
        e.preventDefault();
        if (isOpen) {
            closeDropdown();
        } else {
            openDropdown();
        }
    });

    // Clear Selection Button on Trigger
    clearBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        e.preventDefault();
        selectValue('');
    });

    // Trigger Keyboard Interactions
    trigger.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            openDropdown();
        }
    });

    // Search Input Real-time Filtering
    searchInput.addEventListener('input', () => {
        const val = searchInput.value;
        if (val) {
            searchInputClear.classList.remove('hidden');
        } else {
            searchInputClear.classList.add('hidden');
        }
        filterOptions(val);
    });

    searchInputClear.addEventListener('click', () => {
        searchInput.value = '';
        searchInputClear.classList.add('hidden');
        filterOptions('');
        searchInput.focus();
    });

    // Keyboard Navigation inside Search Input / Dropdown
    dropdown.addEventListener('keydown', (e) => {
        const visible = getVisibleOptions();
        const current = getHighlighted();
        const currentIndex = visible.indexOf(current);

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (visible.length === 0) return;
            const nextIndex = (currentIndex + 1) % visible.length;
            setHighlighted(visible[nextIndex]);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (visible.length === 0) return;
            const prevIndex = (currentIndex - 1 + visible.length) % visible.length;
            setHighlighted(visible[prevIndex]);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (current && !current.classList.contains('hidden')) {
                selectValue(current.dataset.value);
            }
        } else if (e.key === 'Escape') {
            e.preventDefault();
            closeDropdown();
            trigger.focus();
        } else if (e.key === 'Tab') {
            closeDropdown();
        }
    });

    // Native Select Event Listeners
    select.addEventListener('change', updateTriggerLabel);
    select.addEventListener('input', updateTriggerLabel);

    // If user clicks a <label for="..."> that targets this select, redirect focus to trigger
    select.addEventListener('focus', () => {
        trigger.focus();
    });

    // HTML5 Validation Handling
    select.addEventListener('invalid', () => {
        trigger.classList.add('border-rose-500', 'ring-2', 'ring-rose-500/20');
        trigger.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    });

    select.addEventListener('change', () => {
        if (select.checkValidity()) {
            trigger.classList.remove('border-rose-500', 'ring-2', 'ring-rose-500/20');
        }
    });

    // Support Form Reset
    if (select.form) {
        select.form.addEventListener('reset', () => {
            setTimeout(updateTriggerLabel, 20);
        });
    }

    // Observe changes to select's child options or disabled attribute
    const selectObserver = new MutationObserver(() => {
        updateTriggerLabel();
        if (select.disabled) {
            trigger.disabled = true;
            trigger.classList.add('opacity-50', 'cursor-not-allowed');
            trigger.classList.remove('cursor-pointer');
            closeDropdown();
        } else {
            trigger.disabled = false;
            trigger.classList.remove('opacity-50', 'cursor-not-allowed');
            trigger.classList.add('cursor-pointer');
        }
        if (isOpen) {
            populateOptions();
            filterOptions(searchInput.value);
        }
    });
    selectObserver.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'required'] });

    // Initial label populate
    updateTriggerLabel();

    const instance = {
        select,
        wrapper,
        trigger,
        dropdown,
        open: openDropdown,
        close: closeDropdown,
        destroy() {
            selectObserver.disconnect();
            dropdown.remove();
            if (activeInstance === instance) activeInstance = null;
        }
    };

    return instance;
}

// Global outside click handler
document.addEventListener('pointerdown', (e) => {
    if (!activeInstance) return;
    const { wrapper, dropdown } = activeInstance;
    if (!wrapper.contains(e.target) && !dropdown.contains(e.target)) {
        activeInstance.close();
    }
});

// Global Escape key handler
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && activeInstance) {
        activeInstance.close();
    }
});

/**
 * Initializes searchable select on all eligible <select> elements in the container
 * @param {HTMLElement|Document} root
 */
export function initSearchableSelects(root = document) {
    if (!root || !root.querySelectorAll) return;
    const selects = root.querySelectorAll('select');
    selects.forEach((select) => {
        enhanceSelect(select);
    });
}

// Run on DOMContentLoaded or immediately if already loaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initSearchableSelects(document.body);
    });
} else {
    initSearchableSelects(document.body);
}

// Observe dynamic DOM insertions (Modals, Alpine repeaters, AJAX content)
const observer = new MutationObserver((mutations) => {
    for (const mutation of mutations) {
        for (const node of mutation.addedNodes) {
            if (node.nodeType === Node.ELEMENT_NODE) {
                if (node.tagName === 'SELECT') {
                    enhanceSelect(node);
                } else if (node.querySelectorAll) {
                    node.querySelectorAll('select').forEach((sel) => {
                        enhanceSelect(sel);
                    });
                }
            }
        }
    }
});

if (document.body) {
    observer.observe(document.body, { childList: true, subtree: true });
} else {
    document.addEventListener('DOMContentLoaded', () => {
        observer.observe(document.body, { childList: true, subtree: true });
    });
}

// Expose on window for easy developer & testing access
window.initSearchableSelects = initSearchableSelects;
window.enhanceSelect = enhanceSelect;
