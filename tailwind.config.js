import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                brand: {
                    50: '#ecf8f2', 100: '#d3f0e2', 200: '#a8e0c6', 300: '#74cba6', 400: '#3fb084',
                    500: '#1f9468', 600: '#0f7a55', 700: '#0b6246', 800: '#094e39', 900: '#073d2d', 950: '#03241a',
                },
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
