<div
    x-data="{
        toasts: [],
        add(type, message, title = '') {
            if (!message) return;
            const id = Date.now() + Math.random();
            const defaultTitles = {
                success: 'Operation Successful',
                error: 'Attention Required',
                warning: 'Warning Notice',
                info: 'System Update'
            };
            const toastTitle = title || defaultTitles[type] || 'Notice';
            const duration = type === 'error' ? 7000 : 5000;

            const item = {
                id,
                type,
                message,
                title: toastTitle,
                duration,
                timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
                timer: null,
                hovered: false
            };

            item.timer = setTimeout(() => this.remove(id), duration);
            this.toasts.push(item);
        },
        remove(id) {
            const idx = this.toasts.findIndex(t => t.id === id);
            if (idx !== -1) {
                clearTimeout(this.toasts[idx].timer);
                this.toasts.splice(idx, 1);
            }
        },
        pause(toast) {
            clearTimeout(toast.timer);
            toast.hovered = true;
        },
        resume(toast) {
            toast.hovered = false;
            toast.timer = setTimeout(() => this.remove(toast.id), 2000);
        }
    }"
    x-init="
        window.addEventListener('app-notify', (e) => {
            if (e.detail && e.detail.message) {
                add(e.detail.type || 'info', e.detail.message, e.detail.title || '');
            }
        });
        @if (session('success'))
            add('success', @js(session('success')), 'Operation Successful');
        @endif
        @if (session('error'))
            add('error', @js(session('error')), 'Attention Required');
        @elseif ($errors->any())
            add('error', @js($errors->first()), 'Validation Error');
        @endif
        @if (session('info'))
            add('info', @js(session('info')), 'System Update');
        @endif
        @if (session('status'))
            add('info', @js(session('status')), 'Notice');
        @endif
    "
    class="fixed bottom-5 right-5 sm:bottom-6 sm:right-6 z-[9999] flex flex-col-reverse gap-2 max-w-xs w-auto pointer-events-none"
    role="region"
    aria-label="Notifications"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition:enter="transform ease-out duration-300 transition"
            x-transition:enter-start="translate-y-4 opacity-0 scale-95 sm:translate-y-4 sm:translate-x-0"
            x-transition:enter-end="translate-y-0 opacity-100 scale-100 sm:translate-x-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="translate-y-4 opacity-0 scale-95 sm:translate-x-6"
            @mouseenter="pause(toast)"
            @mouseleave="resume(toast)"
            class="pointer-events-auto rounded-xl border bg-slate-900 dark:bg-slate-950 text-white shadow-sm overflow-hidden relative"
            :class="{
                'border-emerald-500/40': toast.type === 'success',
                'border-rose-500/40': toast.type === 'error',
                'border-amber-500/40': toast.type === 'warning',
                'border-slate-700': toast.type === 'info'
            }"
            role="alert"
        >
            <div class="p-2.5 flex items-center gap-2.5">
                <!-- Icon Badge -->
                <div
                    class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 border"
                    :class="{
                        'bg-emerald-500/20 text-emerald-400 border-emerald-500/30': toast.type === 'success',
                        'bg-rose-500/20 text-rose-400 border-rose-500/30': toast.type === 'error',
                        'bg-amber-500/20 text-amber-400 border-amber-500/30': toast.type === 'warning',
                        'bg-accent-500/20 text-accent-400 border-accent-500/30': toast.type === 'info'
                    }"
                >
                    <i
                        class="text-sm"
                        :class="{
                            'ri-checkbox-circle-fill': toast.type === 'success',
                            'ri-error-warning-fill': toast.type === 'error',
                            'ri-alert-fill': toast.type === 'warning',
                            'ri-information-fill': toast.type === 'info'
                        }"
                    ></i>
                </div>

                <!-- Message Body -->
                <div class="flex-1 min-w-0 pt-0.5">
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="text-[10px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded"
                            :class="{
                                'bg-emerald-500/20 text-emerald-300': toast.type === 'success',
                                'bg-rose-500/20 text-rose-300': toast.type === 'error',
                                'bg-amber-500/20 text-amber-300': toast.type === 'warning',
                                'bg-accent-500/20 text-accent-300': toast.type === 'info'
                            }"
                            x-text="toast.title"
                        ></span>
                        <span class="text-[10px] text-slate-400 font-mono whitespace-nowrap" x-text="toast.timestamp"></span>
                    </div>
                    <p class="text-xs font-medium text-slate-100 leading-snug break-words mt-1" x-text="toast.message"></p>
                </div>

                <!-- Close Action Button -->
                <button
                    type="button"
                    @click="remove(toast.id)"
                    class="w-6 h-6 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors flex items-center justify-center shrink-0 cursor-pointer focus:outline-none"
                    aria-label="Dismiss alert"
                >
                    <i class="ri-close-line text-sm font-bold"></i>
                </button>
            </div>

            <!-- Animated Progress Bar -->
            <div class="h-0.5 w-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                <div
                    class="h-full origin-left"
                    :style="{
                        'animation': 'toast-bar-shrink ' + toast.duration + 'ms linear forwards',
                        'animationPlayState': toast.hovered ? 'paused' : 'running'
                    }"
                    :class="{
                        'bg-emerald-400': toast.type === 'success',
                        'bg-rose-400': toast.type === 'error',
                        'bg-amber-400': toast.type === 'warning',
                        'bg-accent-400': toast.type === 'info'
                    }"
                ></div>
            </div>
        </div>
    </template>

    <style>
        @keyframes toast-bar-shrink {
            from { width: 100%; }
            to { width: 0%; }
        }
    </style>
</div>
