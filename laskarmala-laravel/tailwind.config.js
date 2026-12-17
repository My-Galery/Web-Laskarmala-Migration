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
            fontFamily: {
                sans: ['Plus Jakarta Sans', 'Inter', ...defaultTheme.fontFamily.sans],
                display: ['Newsreader', 'Georgia', ...defaultTheme.fontFamily.serif],
            },
            colors: {
                brand: {
                    DEFAULT: '#6ABCE2',
                    deep: '#1F6F96',
                    tint: '#E6F4FB',
                    soft: '#BFE2F2',
                },
                ink: {
                    DEFAULT: '#1E293B',
                    soft: '#475569',
                },
                surface: {
                    DEFAULT: '#F8FAFC',
                    alt: '#F0F4F6',
                },
            },
        },
    },

    plugins: [forms],
};
