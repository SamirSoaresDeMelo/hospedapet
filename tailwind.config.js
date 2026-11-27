import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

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
            boxShadow: {
                'elevation-3': '0px 6px 16px 0px rgba(0, 0, 0, 0.12)',
            },
        },
    },

    plugins: [forms],
};
