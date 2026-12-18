import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

const v = (name) => `rgb(var(--rgb-${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './storage/framework/views/*.php',
    ],
    theme: {
        extend: {
            colors: {
                forest: { 900: v('forest-900'), 800: v('forest-800'), 700: v('forest-700'), 600: v('forest-600'), 500: v('forest-500') },
                mint: { 50: v('mint-50'), 100: v('mint-100') },
                cream: { 50: v('cream-50'), 100: v('cream-100') },
                accent: { 400: v('accent-400'), 500: v('accent-500'), 700: v('accent-700') },
                ink: { 600: v('ink-600'), 400: v('ink-400') },
                line: v('line'),
                danger: { DEFAULT: v('danger'), soft: v('danger-soft') },
                info: { DEFAULT: v('info'), soft: v('info-soft') },
            },
            fontFamily: {
                sans: ['var(--font-body)', ...defaultTheme.fontFamily.sans],
                display: ['var(--font-display)', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: { card: 'var(--radius-card)', xl2: 'var(--radius-surface)', control: 'var(--radius-control)' },
            boxShadow: {
                card: 'var(--shadow-card)',
                lift: 'var(--shadow-lift)',
            },
            maxWidth: { page: 'var(--layout-content)' },
        },
    },
    plugins: [forms],
};
