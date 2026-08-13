import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.tsx',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Manrope', 'IBM Plex Sans Arabic', 'Figtree', ...defaultTheme.fontFamily.sans],
                display: ['Manrope', 'IBM Plex Sans Arabic', 'system-ui', 'sans-serif'],
                arabic: ['IBM Plex Sans Arabic', 'Manrope', 'system-ui', 'sans-serif'],
            },
        },
    },

    plugins: [forms],
};
