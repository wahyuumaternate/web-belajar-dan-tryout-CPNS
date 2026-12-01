import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import flowbitePlugin from 'flowbite/plugin';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './node_modules/flowbite/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                navy: {
                    50: '#EEF2FF',
                    100: '#E0E7FF',
                    200: '#C7D2FE',
                    500: '#3B5BDB',
                    700: '#1E3A8A',
                    800: '#172F6E',
                    900: '#0F1F4D',
                },
                sky: {
                    50: '#F0F9FF',
                    100: '#E0F2FE',
                    500: '#0EA5E9',
                    700: '#0369A1',
                },
                amber: {
                    50: '#FFFBEB',
                    100: '#FEF3C7',
                    500: '#F59E0B',
                    700: '#B45309',
                },
                slate: {
                    50: '#F5F7FB',
                    100: '#EEF2F7',
                    200: '#E2E8F0',
                    300: '#CBD5E1',
                    400: '#94A3B8',
                    500: '#64748B',
                    700: '#334155',
                    900: '#0F172A',
                },
                success: {
                    50: '#ECFDF5',
                    600: '#059669',
                },
                danger: {
                    50: '#FEF2F2',
                    600: '#DC2626',
                },
            },
        },
    },

    plugins: [forms, flowbitePlugin],
};
