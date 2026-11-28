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
                sans: ['"Plus Jakarta Sans"', 'Figtree', ...defaultTheme.fontFamily.sans],
                display: ['Fredoka', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                zeus: {
                    pink: {
                        DEFAULT: '#C0395D',
                        light: '#FDE8EF',
                        soft: '#F48BA7',
                        hover: '#A3294A',
                        dark: '#841B38',
                    },
                    orange: {
                        DEFAULT: '#E18441',
                        light: '#FDF2EA',
                        hover: '#C76A28',
                        dark: '#9E4E16',
                    },
                    green: {
                        DEFAULT: '#5E9E63',
                        light: '#EDF6EE',
                        dark: '#457A49',
                    },
                    yellow: {
                        DEFAULT: '#F4B831',
                        light: '#FEF7E6',
                        dark: '#C8931C',
                    },
                    cream: {
                        DEFAULT: '#FAF5DC',
                        light: '#FFFDF5',
                        dark: '#F1E9BE',
                        surface: '#FDFBF7',
                    },
                    canvas: '#F7B5CB',
                    chocolate: '#2A170F',
                    dark: '#1C1917',
                },
            },
            boxShadow: {
                'zeus': '0 12px 32px -8px rgba(192, 57, 93, 0.18)',
                'zeus-card': '0 8px 24px -4px rgba(42, 23, 15, 0.08)',
                'zeus-elevated': '0 20px 40px -12px rgba(192, 57, 93, 0.28)',
            },
            borderRadius: {
                '4xl': '2rem',
                '5xl': '2.5rem',
            },
        },
    },

    plugins: [forms],
};
