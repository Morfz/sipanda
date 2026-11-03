import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Livewire/**/*.php',
        './app/Services/**/*.php',
    ],

    safelist: [
        'md:hidden',
        'md:flex',
        'md:flex-col',
        'md:w-72',
        'md:static',
        'md:translate-x-0',
        'md:pb-0',
        'md:pb-8',
        'grid-cols-5',
        'inset-x-0',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
