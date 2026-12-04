import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import plugin from 'tailwindcss/plugin';

// Every colour is a CSS variable (see resources/css/app.css), so light and dark
// themes are two deliberately designed token sets rather than per-class overrides.
const token = (name) => `rgb(var(--${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Geist', 'Inter', ...defaultTheme.fontFamily.sans],
                mono: ['"Geist Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                canvas: token('canvas'),
                surface: {
                    DEFAULT: token('surface'),
                    2: token('surface-2'),
                    3: token('surface-3'),
                },
                line: {
                    DEFAULT: token('line'),
                    strong: token('line-strong'),
                },
                fg: {
                    DEFAULT: token('fg'),
                    2: token('fg-2'),
                    3: token('fg-3'),
                },
                brand: {
                    DEFAULT: token('brand'),
                    hover: token('brand-hover'),
                    soft: token('brand-soft'),
                    fg: token('brand-fg'),
                },
                pos: { DEFAULT: token('pos'), soft: token('pos-soft') },
                neg: { DEFAULT: token('neg'), soft: token('neg-soft') },
                warn: { DEFAULT: token('warn'), soft: token('warn-soft') },
                chart: {
                    pos: token('chart-pos'),
                    neg: token('chart-neg'),
                    grid: token('chart-grid'),
                },
            },
            fontSize: {
                '2xs': ['0.6875rem', { lineHeight: '1rem' }],
                // Page title / section / card title scale.
                'title': ['1.375rem', { lineHeight: '1.75rem', letterSpacing: '-0.02em', fontWeight: '600' }],
                'section': ['0.9375rem', { lineHeight: '1.375rem', letterSpacing: '-0.01em', fontWeight: '600' }],
                'metric': ['1.625rem', { lineHeight: '2rem', letterSpacing: '-0.025em', fontWeight: '600' }],
            },
            boxShadow: {
                xs: '0 1px 2px 0 rgb(var(--shadow) / 0.05)',
                card: '0 1px 2px 0 rgb(var(--shadow) / 0.04), 0 1px 3px 0 rgb(var(--shadow) / 0.03)',
                pop: '0 12px 32px -8px rgb(var(--shadow) / 0.18), 0 2px 6px -1px rgb(var(--shadow) / 0.06)',
                focus: '0 0 0 3px rgb(var(--brand) / 0.22)',
            },
            keyframes: {
                'fade-in': {
                    '0%': { opacity: '0', transform: 'translateY(4px)' },
                    '100%': { opacity: '1', transform: 'none' },
                },
                shimmer: {
                    '100%': { transform: 'translateX(100%)' },
                },
                progress: {
                    '0%': { transform: 'scaleX(0)' },
                    '40%': { transform: 'scaleX(0.6)' },
                    '100%': { transform: 'scaleX(0.92)' },
                },
            },
            animation: {
                // `backwards` fill + ending on `none`: a retained transform would turn
                // the wrapper into the containing block for position:fixed children.
                'fade-in': 'fade-in 0.28s cubic-bezier(0.16, 1, 0.3, 1) backwards',
                progress: 'progress 8s cubic-bezier(0.1, 0.7, 0.2, 1) forwards',
            },
            transitionTimingFunction: {
                'out-expo': 'cubic-bezier(0.16, 1, 0.3, 1)',
            },
        },
    },

    plugins: [
        forms,
        plugin(({ addVariant }) => {
            // Desktop sidebar collapsed state, set on <html> before first paint.
            addVariant('collapsed', ':is(.sidebar-collapsed &)');
        }),
    ],
};
