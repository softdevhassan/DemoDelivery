import './searchable-select.js';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

// Global toast notification helper
window.notify = function (type, message, title = '') {
    window.dispatchEvent(
        new CustomEvent('app-notify', {
            detail: { 
                type: type || 'info', 
                message: message || '', 
                title: title || '' 
            },
        })
    );
};

window.toast = {
    success: (message, title = '') => window.notify('success', message, title),
    error: (message, title = '') => window.notify('error', message, title),
    warning: (message, title = '') => window.notify('warning', message, title),
    info: (message, title = '') => window.notify('info', message, title),
};

// Top YouTube-style progress bar controller
window.topBar = {
    el: null,
    progress: 0,
    timer: null,
    getEl() {
        if (!this.el) this.el = document.getElementById('top-loading-bar');
        return this.el;
    },
    start() {
        const el = this.getEl();
        if (!el) return;
        clearInterval(this.timer);
        this.progress = 15;
        el.style.opacity = '1';
        el.style.width = this.progress + '%';
        this.timer = setInterval(() => {
            if (this.progress < 85) {
                this.progress += Math.random() * 10 + 4;
                if (this.progress > 85) this.progress = 85;
                el.style.width = this.progress + '%';
            }
        }, 150);
    },
    set(pct) {
        const el = this.getEl();
        if (!el) return;
        this.progress = pct;
        el.style.opacity = '1';
        el.style.width = pct + '%';
    },
    finish() {
        const el = this.getEl();
        if (!el) return;
        clearInterval(this.timer);
        this.progress = 100;
        el.style.width = '100%';
        setTimeout(() => {
            el.style.opacity = '0';
            setTimeout(() => {
                el.style.width = '0%';
                this.progress = 0;
            }, 250);
        }, 200);
    }
};

// 1. Initial page load
window.topBar.start();
window.addEventListener('load', () => window.topBar.finish());

// 2. Navigation link clicks (internal URLs)
document.addEventListener('click', (e) => {
    const anchor = e.target.closest('a');
    if (!anchor || !anchor.href) return;
    if (anchor.target === '_blank' || anchor.hasAttribute('download')) return;
    const href = anchor.getAttribute('href') || '';
    if (href.startsWith('#') || href.startsWith('javascript:')) return;
    if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;

    try {
        const url = new URL(anchor.href, window.location.origin);
        if (url.origin === window.location.origin && (url.pathname !== window.location.pathname || url.search !== window.location.search)) {
            window.topBar.start();
        }
    } catch (_) {}
});

// 3. Intercept fetch calls for AJAX loading indication & subfolder URL resolution
if (window.fetch) {
    const originalFetch = window.fetch;
    window.fetch = async function(resource, init) {
        if (typeof resource === 'string' && resource.startsWith('/') && !resource.startsWith('//') && typeof window.appUrl === 'function') {
            resource = window.appUrl(resource);
        }
        window.topBar.start();
        try {
            const response = await originalFetch.call(this, resource, init);
            window.topBar.finish();
            return response;
        } catch (err) {
            window.topBar.finish();
            throw err;
        }
    };
}

// Global form loading handler per design-system
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    window.topBar.start();
    const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
    if (submitBtn && !submitBtn.hasAttribute('data-no-loading')) {
        submitBtn.setAttribute('data-loading', 'true');
        submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
        const spinner = submitBtn.querySelector('.btn-spinner');
        if (spinner) {
            spinner.classList.remove('hidden');
        }
    }
});

window.addEventListener('pageshow', () => {
    window.topBar.finish();
    document.querySelectorAll('[data-loading="true"]').forEach((btn) => {
        btn.removeAttribute('data-loading');
        btn.classList.remove('opacity-75', 'cursor-not-allowed');
        const spinner = btn.querySelector('.btn-spinner');
        if (spinner) {
            spinner.classList.add('hidden');
        }
    });
});

// Accent color helper
window.setAccent = function (hex) {
    localStorage.setItem('demodelivery_accent', hex);
    document.cookie = `demodelivery_accent=${hex};path=/;max-age=31536000;SameSite=Lax`;
    document.documentElement.style.setProperty('--accent', hex);
};

// Initial accent apply
const savedAccent = localStorage.getItem('demodelivery_accent');
if (savedAccent) {
    document.documentElement.style.setProperty('--accent', savedAccent);
}

// Theme switcher helper
window.setThemeMode = function (mode) {
    localStorage.setItem('demodelivery_theme_mode', mode);
    document.cookie = `demodelivery_theme_mode=${mode};path=/;max-age=31536000;SameSite=Lax`;
    applyTheme();
};

function applyTheme() {
    const saved = localStorage.getItem('demodelivery_theme_mode') || 'system';
    const isDark =
        saved === 'dark' ||
        (saved === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);

    if (isDark) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }
    document.documentElement.setAttribute('data-theme-mode', saved);
}

// Initial theme apply
applyTheme();

window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    const saved = localStorage.getItem('demodelivery_theme_mode') || 'system';
    if (saved === 'system') {
        applyTheme();
    }
});

Alpine.start();
