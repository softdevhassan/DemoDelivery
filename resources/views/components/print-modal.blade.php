{{-- resources/views/components/print-modal.blade.php --}}
<div
    id="print-modal"
    x-data="universalPrintModal()"
    x-on:print-document.window="openModal($event.detail?.url || $event.detail, $event.detail?.title || 'Print Document')"
    x-on:keydown.escape.window="if (isOpen) { close(); }"
    x-on:keydown.ctrl.p.window="if (isOpen) { $event.preventDefault(); doPrint(); }"
    x-on:keydown.meta.p.window="if (isOpen) { $event.preventDefault(); doPrint(); }"
    class="fixed inset-0 z-[9990]"
    style="display: none;"
    x-show="isOpen"
    x-cloak
    role="dialog"
    aria-modal="true"
    aria-labelledby="print-modal-title"
>
    <!-- Dark Backdrop Overlay -->
    <div
        class="fixed inset-0 bg-slate-950/80 backdrop-blur-xs transition-opacity cursor-pointer"
        @click="close()"
        aria-hidden="true"
    ></div>

    <!-- Modal Dialog Window Container -->
    <div class="fixed inset-0 z-10 flex items-center justify-center p-2 sm:p-4 md:p-6 overflow-hidden pointer-events-none">
        <div
            class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl flex flex-col w-full max-w-5xl h-[95vh] sm:h-[90vh] transition-all overflow-hidden shadow-2xl pointer-events-auto ring-1 ring-black/5"
            @click.stop
        >
            <!-- Modal Header Bar -->
            <div class="px-4 py-3 sm:px-5 sm:py-3.5 border-b border-slate-200 dark:border-slate-800 bg-slate-50/90 dark:bg-slate-950/60 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-accent-500/10 text-accent-500 flex items-center justify-center font-bold shrink-0">
                        <i class="ri-printer-line text-base"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 id="print-modal-title" class="text-sm font-bold text-slate-900 dark:text-slate-100 truncate" x-text="title">
                            Print Document
                        </h3>
                        <p class="text-[11px] text-slate-400 truncate">
                            Document Preview (A4 Standard)
                        </p>
                    </div>
                </div>

                <!-- Header Actions: Open in Tab, Print & Close -->
                <div class="flex items-center gap-2 shrink-0">
                    <a id="print-modal-excel-btn" x-cloak x-show="excelUrl" :href="excelUrl" download
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-700 text-white text-xs font-semibold"
                       title="Export to Excel">
                        <i class="ri-file-excel-2-line"></i> Export Excel
                    </a>
                    <a
                        :href="iframeSrc !== 'about:blank' ? iframeSrc : '#'"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-medium cursor-pointer transition-colors"
                        title="Open in new window / tab"
                    >
                        <i class="ri-external-link-line text-sm text-slate-400"></i>
                        <span>Open Tab</span>
                    </a>

                    <button
                        type="button"
                        @click="doPrint()"
                        :disabled="loading"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-accent-500 hover:bg-accent-600 active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-semibold cursor-pointer transition-all shadow-xs"
                        title="Send directly to printer (Ctrl+P)"
                    >
                        <i class="ri-printer-line text-sm"></i>
                        <span>Print</span>
                    </button>

                    <button
                        type="button"
                        @click="close()"
                        class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                        title="Close popup (Esc)"
                        aria-label="Close"
                    >
                        <i class="ri-close-line text-lg"></i>
                    </button>
                </div>
            </div>

            <!-- Modal Content / Iframe Viewer -->
            <div class="relative flex-1 bg-slate-100 dark:bg-slate-950 overflow-hidden flex items-center justify-center">
                <!-- Loading Spinner -->
                <div
                    x-show="loading"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="absolute inset-0 z-10 bg-white/85 dark:bg-slate-900/85 backdrop-blur-xs flex flex-col items-center justify-center p-4 text-center pointer-events-none"
                >
                    <div class="w-10 h-10 rounded-full border-2 border-accent-500 border-t-transparent animate-spin mb-3"></div>
                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">Rendering Print Preview...</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Please wait while the document prepares.</p>
                </div>

                <!-- Iframe Container -->
                <div class="w-full h-full overflow-auto flex justify-center p-2 sm:p-4">
                    <iframe
                        x-ref="printIframe"
                        :src="iframeSrc"
                        @load="handleIframeLoaded()"
                        class="border-0 transition-all w-full h-full bg-white rounded-lg shadow-sm"
                        title="Document Print Preview"
                    ></iframe>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    // 1. Immediately define the global print functions on window so they can be called
    // at any time by inline onclick handlers, Alpine components, or scripts anywhere.
    window.openPrintModal = function(url, title = 'Print Document') {
        if (!url) {
            console.warn('openPrintModal called without a URL');
            return;
        }
        let targetUrl = url;
        let targetTitle = title || 'Print Document';

        if (typeof url === 'object' && url !== null) {
            targetUrl = url.url || url.href || '';
            targetTitle = url.title || title || 'Print Document';
        }

        if (!targetUrl || targetUrl === '#') return;

        if (typeof window.appUrl === 'function' && typeof targetUrl === 'string' && targetUrl.startsWith('/') && !targetUrl.startsWith('//')) {
            targetUrl = window.appUrl(targetUrl);
        }

        if (window.__universalPrintModal && typeof window.__universalPrintModal.openModal === 'function') {
            window.__universalPrintModal.openModal(targetUrl, targetTitle);
        } else {
            window.__pendingPrint = { url: targetUrl, title: targetTitle };
            window.dispatchEvent(new CustomEvent('print-document', {
                detail: { url: targetUrl, title: targetTitle }
            }));
        }
    };

    window.openPrint = function(url, title = 'Print Document') {
        window.openPrintModal(url, title);
    };

    window.printDocument = function(url, title = 'Print Document') {
        window.openPrintModal(url, title);
    };

    window.triggerModalPrint = function() {
        if (window.__universalPrintModal && typeof window.__universalPrintModal.doPrint === 'function') {
            window.__universalPrintModal.doPrint();
        }
    };

    window.openCurrentPrintModal = function(title = 'Print Document') {
        try {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('print', '1');
            window.openPrintModal(currentUrl.toString(), title);
        } catch (e) {
            const sep = window.location.href.includes('?') ? '&' : '?';
            window.openPrintModal(window.location.href + sep + 'print=1', title);
        }
    };

    // 2. Global click delegation for [data-print-modal] attributes
    document.addEventListener('click', function(e) {
        const modalTrigger = e.target.closest('[data-print-modal]');
        if (modalTrigger) {
            e.preventDefault();
            const url = modalTrigger.getAttribute('href') || modalTrigger.getAttribute('data-print-url') || modalTrigger.dataset?.printUrl;
            const title = modalTrigger.getAttribute('data-print-title') || modalTrigger.getAttribute('title') || modalTrigger.innerText?.trim() || 'Print Preview';
            if (url && url !== '#' && !url.startsWith('javascript:')) {
                window.openPrintModal(url, title);
            }
        }
    });

    // 3. Register Alpine data component
    const registerUniversalPrintModal = () => {
        if (typeof Alpine === 'undefined') return;
        if (Alpine.data && !window.__universalPrintModalRegistered) {
            window.__universalPrintModalRegistered = true;
            Alpine.data('universalPrintModal', () => ({
                isOpen: false,
                loading: true,
                iframeSrc: 'about:blank',
                get excelUrl() {
                    if (this.iframeSrc === 'about:blank') return '';
                    const url = new URL(this.iframeSrc, window.location.href);
                    if (url.origin !== window.location.origin ||
                        !/\/print\/(?:reports\/)?(?:bilty-register|bilties|parties|vendors|payments|truck-arrivals|trucks|delivery-staff)\/?$/.test(url.pathname)) return '';
                    url.searchParams.set('export', '1');
                    return url.href;
                },
                title: 'Print Document',
                loadTimeout: null,

                init() {
                    window.__universalPrintModal = this;
                    if (window.__pendingPrint) {
                        const pending = window.__pendingPrint;
                        window.__pendingPrint = null;
                        this.openModal(pending.url, pending.title);
                    }
                },

                openModal(url, docTitle) {
                    if (!url) return;
                    let targetUrl = url;
                    let targetTitle = docTitle || 'Print Document';

                    if (typeof url === 'object' && url !== null) {
                        targetUrl = url.url || url.href || '';
                        targetTitle = url.title || docTitle || 'Print Document';
                    }

                    if (!targetUrl || targetUrl === '#') return;

                    if (typeof window.appUrl === 'function' && typeof targetUrl === 'string' && targetUrl.startsWith('/') && !targetUrl.startsWith('//')) {
                        targetUrl = window.appUrl(targetUrl);
                    }

                    this.title = (typeof targetTitle === 'string' && targetTitle.trim()) ? targetTitle.trim() : 'Print Document';
                    this.loading = true;
                    this.isOpen = true;
                    this.iframeSrc = targetUrl;

                    if (this.loadTimeout) clearTimeout(this.loadTimeout);
                    this.loadTimeout = setTimeout(() => {
                        if (this.isOpen && this.loading) {
                            this.loading = false;
                        }
                    }, 4000);
                },

                handleIframeLoaded() {
                    if (!this.iframeSrc || this.iframeSrc === 'about:blank') return;
                    if (this.loadTimeout) clearTimeout(this.loadTimeout);
                    this.loading = false;
                    try {
                        const frame = this.$refs.printIframe;
                        if (frame && frame.contentWindow) {
                            frame.contentWindow.focus();
                        }
                    } catch (_) {}
                },

                doPrint() {
                    try {
                        const frame = this.$refs.printIframe;
                        if (frame && frame.contentWindow) {
                            frame.contentWindow.focus();
                            frame.contentWindow.print();
                        } else {
                            window.print();
                        }
                    } catch (e) {
                        console.error('Print modal error:', e);
                        if (this.iframeSrc && this.iframeSrc !== 'about:blank') {
                            window.open(this.iframeSrc, '_blank');
                        }
                    }
                },

                close() {
                    if (this.loadTimeout) clearTimeout(this.loadTimeout);
                    this.isOpen = false;
                    this.loading = true;
                    this.iframeSrc = 'about:blank';
                }
            }));
        }
    };

    if (window.Alpine) {
        registerUniversalPrintModal();
    } else {
        document.addEventListener('alpine:init', registerUniversalPrintModal);
    }
})();
</script>
