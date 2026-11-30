import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['"Baloo 2"', ...defaultTheme.fontFamily.sans],
                body: ['"Work Sans"', ...defaultTheme.fontFamily.sans],
                inter: ['Inter', ...defaultTheme.fontFamily.sans],
                sf: ['"SF Pro Text"', '"SF Pro"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                ink: {
                    DEFAULT: '#3A2C24',
                    surface: '#2A1F19',
                },
                neutral: {
                    0: '#FFFFFF',
                    50: '#FBF7EF',
                    100: '#F1E6D2',
                    200: '#DACFBC',
                    300: '#C3B8A7',
                    500: '#96897B',
                    600: '#7F7265',
                },
                primary: {
                    DEFAULT: '#C1633A',
                    light: '#F3DACB',
                },
                secondary: {
                    DEFAULT: '#3E5C4E',
                },
                honey: {
                    DEFAULT: '#E0A458',
                    light: '#EFCEA5',
                },
            },
            // Everything appears with movement instead of popping up.
            keyframes: {
                'fade-in': {
                    from: { opacity: '0' },
                    to: { opacity: '1' },
                },
                'fade-in-up': {
                    from: { opacity: '0', transform: 'translateY(8px)' },
                    to: { opacity: '1', transform: 'translateY(0)' },
                },
                'pop-in': {
                    from: { opacity: '0', transform: 'translateY(12px) scale(0.96)' },
                    to: { opacity: '1', transform: 'translateY(0) scale(1)' },
                },
                'slide-from-right': {
                    from: { opacity: '0', transform: 'translateX(48px)' },
                    to: { opacity: '1', transform: 'translateX(0)' },
                },
                'slide-from-left': {
                    from: { opacity: '0', transform: 'translateX(-48px)' },
                    to: { opacity: '1', transform: 'translateX(0)' },
                },
            },
            animation: {
                'fade-in': 'fade-in 300ms ease-out both',
                'fade-in-up': 'fade-in-up 300ms ease-out both',
                'pop-in': 'pop-in 300ms cubic-bezier(0.16, 1, 0.3, 1) both',
                'slide-from-right': 'slide-from-right 250ms ease-out both',
                'slide-from-left': 'slide-from-left 250ms ease-out both',
            },
            boxShadow: {
                'elevation-3': '0px 6px 16px 0px rgba(0, 0, 0, 0.12)',
            },
        },
    },

    plugins: [forms],
};
