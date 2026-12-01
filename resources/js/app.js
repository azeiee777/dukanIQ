import './bootstrap';

import Alpine from 'alpinejs';

/**
 * Theme handling, shared by every layout.
 *
 * A stored choice ('light' | 'dark' in localStorage under "theme") always wins.
 * With no stored choice we follow the operating system. The initial class is
 * applied by a tiny inline script in <head> to avoid a flash; this component
 * keeps Alpine in sync and handles toggling.
 */
window.themeHandler = function themeHandler() {
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    const stored = () => localStorage.getItem('theme');

    return {
        isDark: document.documentElement.classList.contains('dark'),
        init() {
            media.addEventListener?.('change', (event) => {
                if (!stored()) {
                    this.apply(event.matches);
                }
            });
        },
        apply(dark) {
            this.isDark = dark;
            document.documentElement.classList.toggle('dark', dark);
            document
                .querySelector('meta[name="theme-color"]')
                ?.setAttribute('content', dark ? '#0A0B12' : '#F6F7F9');
        },
        toggleTheme() {
            const next = !this.isDark;
            localStorage.setItem('theme', next ? 'dark' : 'light');
            this.apply(next);
        },
    };
};

window.Alpine = Alpine;

Alpine.start();
