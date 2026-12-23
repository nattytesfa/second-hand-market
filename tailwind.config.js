import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                ink: '#0b1220',
                forest: {
                    DEFAULT: '#2563eb',
                    deep: '#1d4ed8',
                    soft: '#3b82f6',
                },
                mist: '#eef2f7',
                fog: '#f6f7fb',
                saffron: {
                    DEFAULT: '#f59e0b',
                    bright: '#fbbf24',
                },
                stone: {
                    DEFAULT: '#667085',
                    light: '#98a2b3',
                },
            },
            fontFamily: {
                sans: ['Inter', 'Noto Sans Ethiopic', ...defaultTheme.fontFamily.sans],
                display: ['Plus Jakarta Sans', 'Noto Sans Ethiopic', ...defaultTheme.fontFamily.sans],
            },
            boxShadow: {
                soft: '0 1px 2px rgba(16, 24, 40, 0.04), 0 1px 3px rgba(16, 24, 40, 0.06)',
                panel: '0 18px 48px -20px rgba(16, 24, 40, 0.22)',
                lift: '0 32px 64px -32px rgba(11, 18, 32, 0.35)',
            },
            borderRadius: {
                panel: '1rem',
            },
            maxWidth: {
                shell: '1240px',
            },
        },
    },

    plugins: [forms],
};
