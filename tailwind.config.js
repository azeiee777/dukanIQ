import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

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
                sans: ['"Plus Jakarta Sans"', 'Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // "Ledger" design system — calm neutrals, one confident brand
                // colour, and semantic colours that only ever mean money.
                //
                // Neutral scale with a faint cool undertone. 50 = light-mode page,
                // 950 = dark-mode page.
                ink: {
                    50: '#F6F7F9',
                    100: '#EEF0F4',
                    200: '#E2E5EC',
                    300: '#C8CDD8',
                    400: '#959BAA',
                    500: '#6B7182',
                    600: '#4B5163',
                    700: '#323748',
                    750: '#272B3A',
                    800: '#1D2030',
                    850: '#171A27',
                    900: '#11131E',
                    950: '#0A0B12',
                },
                // Brand: a deep indigo-violet. Interactive colour, focus rings,
                // active navigation. Never used to mean "positive" or "negative".
                brand: {
                    50: '#F2F1FF',
                    100: '#E7E4FF',
                    200: '#D2CCFF',
                    300: '#B2A6FF',
                    400: '#8F7CFF',
                    500: '#7258FA',
                    600: '#6140EE',
                    700: '#5230D3',
                    800: '#4429AB',
                    900: '#3A2787',
                    950: '#22165A',
                },
                // Money in / receivable.
                mint: {
                    50: '#ECFDF6',
                    100: '#D1FAE9',
                    200: '#A7F3D4',
                    300: '#6EE7BA',
                    400: '#34D39C',
                    500: '#10B981',
                    600: '#059669',
                    700: '#047857',
                },
            },
            fontSize: {
                '2xs': ['0.6875rem', { lineHeight: '1rem' }],
            },
            borderRadius: {
                '4xl': '2rem',
            },
            boxShadow: {
                // Layered, low-contrast elevation — reads as "premium paper", not glow.
                'card': '0 1px 2px rgba(16, 19, 30, 0.04), 0 1px 1px rgba(16, 19, 30, 0.02)',
                'card-hover': '0 1px 2px rgba(16, 19, 30, 0.04), 0 8px 24px -12px rgba(16, 19, 30, 0.18)',
                'pop': '0 24px 48px -16px rgba(16, 19, 30, 0.28), 0 2px 6px rgba(16, 19, 30, 0.06)',
                'brand': '0 10px 30px -10px rgba(97, 64, 238, 0.55)',
                'fab': '0 14px 32px -10px rgba(97, 64, 238, 0.65), 0 4px 10px -4px rgba(16, 19, 30, 0.25)',
            },
            keyframes: {
                'fade-up': {
                    '0%': { opacity: '0', transform: 'translateY(6px)' },
                    // End on `none` and fill only backwards: a retained transform would
                    // make the animated wrapper the containing block for position:fixed
                    // children (FABs, bottom sheets) and pin them to the page, not the screen.
                    '100%': { opacity: '1', transform: 'none' },
                },
            },
            animation: {
                'fade-up': 'fade-up 0.35s cubic-bezier(0.16, 1, 0.3, 1) backwards',
            },
            transitionTimingFunction: {
                'out-expo': 'cubic-bezier(0.16, 1, 0.3, 1)',
            },
        },
    },

    plugins: [forms],
};
