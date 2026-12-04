import './bootstrap';

import Alpine from 'alpinejs';

const media = window.matchMedia('(prefers-color-scheme: dark)');

/**
 * Theme. Stored choice ('light' | 'dark') in localStorage "theme" wins; with no
 * choice we follow the OS ('system'). <head> applies the class before paint.
 */
window.themeHandler = function themeHandler() {
    return {
        isDark: document.documentElement.classList.contains('dark'),
        themeMode: localStorage.getItem('theme') || 'system',
        sidebarCollapsed: document.documentElement.classList.contains('sidebar-collapsed'),
        init() {
            media.addEventListener?.('change', (event) => {
                if (this.themeMode === 'system') this.apply(event.matches);
            });
        },
        apply(dark) {
            this.isDark = dark;
            document.documentElement.classList.toggle('dark', dark);
            document.querySelector('meta[name="theme-color"]')?.setAttribute('content', dark ? '#0B0B0E' : '#F7F7F5');
        },
        setTheme(mode) {
            this.themeMode = mode;
            if (mode === 'system') {
                localStorage.removeItem('theme');
                this.apply(media.matches);
            } else {
                localStorage.setItem('theme', mode);
                this.apply(mode === 'dark');
            }
        },
        toggleTheme() {
            this.setTheme(this.isDark ? 'light' : 'dark');
        },
        toggleSidebar() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            document.documentElement.classList.toggle('sidebar-collapsed', this.sidebarCollapsed);
            localStorage.setItem('dukaniq_sidebar', this.sidebarCollapsed ? 'collapsed' : 'expanded');
        },
    };
};

/**
 * Confirmation dialog. Any <form data-confirm="Message"> is intercepted and a
 * styled dialog is shown instead of the browser's confirm(). Optional:
 * data-confirm-title, data-confirm-action (button label).
 */
document.addEventListener('alpine:init', () => {
    Alpine.store('confirm', {
        open: false,
        title: '',
        message: '',
        action: 'Delete',
        form: null,
        ask(form) {
            this.form = form;
            this.title = form.dataset.confirmTitle || 'Are you sure?';
            this.message = form.dataset.confirm;
            this.action = form.dataset.confirmAction || 'Delete';
            this.open = true;
        },
        accept() {
            const form = this.form;
            this.open = false;
            if (!form) return;
            form.dataset.confirmed = '1';
            form.requestSubmit();
        },
        cancel() {
            this.open = false;
            this.form = null;
        },
    });
});

document.addEventListener(
    'submit',
    (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
        if (form.dataset.confirmed === '1') {
            delete form.dataset.confirmed;
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        Alpine.store('confirm').ask(form);
    },
    true,
);

/**
 * Navigation progress bar: thin brand line at the top while a page loads.
 * Downloads (exports) never unload the page, so they are excluded.
 */
const progress = () => document.getElementById('nav-progress');
const startProgress = () => progress()?.classList.add('is-loading');
const stopProgress = () => progress()?.classList.remove('is-loading');

document.addEventListener('click', (event) => {
    const link = event.target.closest?.('a[href]');
    if (!link || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
    const url = new URL(link.href, location.href);
    if (link.target || link.hasAttribute('download') || url.origin !== location.origin) return;
    if (url.pathname.includes('/export') || url.href.split('#')[0] === location.href.split('#')[0]) return;
    startProgress();
});
document.addEventListener('submit', (event) => {
    if (!event.defaultPrevented && event.target.method?.toLowerCase() !== 'dialog') startProgress();
});
window.addEventListener('pageshow', stopProgress);

window.Alpine = Alpine;

Alpine.start();
