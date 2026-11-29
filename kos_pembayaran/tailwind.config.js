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
                sans: ['system-ui', '-apple-system', '"Segoe UI"', 'Roboto', '"Noto Sans"', 'Arial', 'sans-serif'],
            },
            colors: {
                navy: {
                    900: '#001F57',
                },
                blue: {
                    50: '#EAF1FF',
                    600: '#005BF7',
                    700: '#0049C7',
                    800: '#003A9E',
                },
                'status-success': {
                    icon: '#059669',
                    bg: '#ECFDF5',
                    text: '#065F46',
                },
                'status-warning': {
                    icon: '#D97706',
                    bg: '#FFFBEB',
                    text: '#92400E',
                },
                'status-danger': {
                    icon: '#DC2626',
                    bg: '#FEF2F2',
                    text: '#991B1B',
                },
                'status-neutral': {
                    icon: '#64748B',
                    bg: '#F1F5F9',
                    text: '#334155',
                },
            },
        },
    },

    plugins: [forms],
};
