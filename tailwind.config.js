import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['var(--font-sans)', ...defaultTheme.fontFamily.sans],
                display: ['var(--font-display)', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                canvas: 'var(--canvas)',
                surface: 'var(--surface)',
                'surface-2': 'var(--surface-2)',
                'surface-hover': 'var(--surface-hover)',
                ink: 'var(--ink)',
                muted: 'var(--muted)',
                line: 'var(--line)',
                accent: 'var(--accent)',
                'accent-ink': 'var(--accent-ink)',
                danger: 'var(--danger)',
                ok: 'var(--ok)',
            },
            borderRadius: {
                control: 'var(--radius-control)',
                card: 'var(--radius-card)',
                field: 'var(--radius-field)',
            },
            boxShadow: {
                overlay: 'var(--shadow)',
            },
        },
    },

    plugins: [forms],
};
