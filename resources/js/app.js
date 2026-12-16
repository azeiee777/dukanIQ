import Alpine from 'alpinejs';

const media = window.matchMedia('(prefers-color-scheme: dark)');

/**
 * Theme and shell state. A stored choice ('light' | 'dark') wins; otherwise we
 * follow the device. <head> applies the class before first paint.
 */
window.themeHandler = () => ({
    themeMode: localStorage.getItem('theme') || 'system',
    isDark: document.documentElement.classList.contains('dark'),
    sidebarCollapsed: document.documentElement.classList.contains('sidebar-collapsed'),
    init() {
        media.addEventListener?.('change', (event) => {
            if (this.themeMode === 'system') this.apply(event.matches);
        });
    },
    apply(dark) {
        this.isDark = dark;
        document.documentElement.classList.toggle('dark', dark);
        document.querySelector('meta[name="theme-color"]')?.setAttribute('content', dark ? '#161420' : '#F1F0F7');
    },
    setTheme(mode) {
        this.themeMode = mode;
        if (mode === 'system') localStorage.removeItem('theme');
        else localStorage.setItem('theme', mode);
        this.apply(mode === 'system' ? media.matches : mode === 'dark');
    },
    toggleTheme() {
        this.setTheme(this.isDark ? 'light' : 'dark');
    },
    toggleSidebar() {
        this.sidebarCollapsed = !this.sidebarCollapsed;
        document.documentElement.classList.toggle('sidebar-collapsed', this.sidebarCollapsed);
        localStorage.setItem('dukaniq_sidebar', this.sidebarCollapsed ? 'collapsed' : 'expanded');
    },
    /** The "New" tab opens the form in place when the Overview is already on screen. */
    newEntry(event) {
        if (!document.querySelector('[data-entry-host]')) return;
        event.preventDefault();
        window.dispatchEvent(new CustomEvent('new-entry'));
    },
});

/** Ctrl K box. */
window.jumpBox = (items) => ({
    open: false,
    query: '',
    index: 0,
    show() {
        this.query = '';
        this.index = 0;
        this.open = true;
        this.$nextTick(() => this.$refs.field.focus());
    },
    results() {
        const words = this.query.trim().toLowerCase().split(/\s+/);
        return items.filter((item) => words.every((word) => item.label.toLowerCase().includes(word)));
    },
    move(step) {
        const count = this.results().length;
        if (count) this.index = (this.index + step + count) % count;
    },
    go() {
        const item = this.results()[this.index];
        if (item) window.location.href = item.url;
    },
});

/**
 * Confirmation dialog. Any <form data-confirm="Message"> is held until the
 * person agrees. Optional: data-confirm-title, data-confirm-action.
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

/** Thin progress line while the next page loads. Exports never leave the page, so they are skipped. */
const progress = (on) => document.getElementById('nav-progress')?.classList.toggle('is-loading', on);

document.addEventListener('click', (event) => {
    const link = event.target.closest?.('a[href]');
    if (!link || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
    const url = new URL(link.href, location.href);
    if (link.target || link.hasAttribute('download') || url.origin !== location.origin) return;
    if (url.pathname.includes('/export') || url.href.split('#')[0] === location.href.split('#')[0]) return;
    progress(true);
});
document.addEventListener('submit', (event) => {
    if (!event.defaultPrevented) progress(true);
});
window.addEventListener('pageshow', () => progress(false));

/** The cast looks at the pointer. Skipped on touch screens and for people who prefer less motion. */
const cast = document.querySelectorAll('[data-buddy]');
if (cast.length && window.matchMedia('(hover: hover) and (prefers-reduced-motion: no-preference)').matches) {
    let frame = 0;
    document.addEventListener(
        'pointermove',
        (event) => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                for (const buddy of cast) {
                    const box = buddy.getBoundingClientRect();
                    const x = event.clientX - box.left - box.width / 2;
                    const y = event.clientY - box.top - box.height * 0.4;
                    const reach = Math.min(1, Math.hypot(x, y) / 160) * 4.5;
                    const angle = Math.atan2(y, x);
                    buddy.querySelector('.pupils').style.transform = `translate(${Math.cos(angle) * reach}px, ${Math.sin(angle) * reach}px)`;
                }
            });
        },
        { passive: true },
    );
}

window.Alpine = Alpine;
Alpine.start();
