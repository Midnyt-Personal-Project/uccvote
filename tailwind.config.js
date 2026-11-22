import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            // University of Cape Coast crest: navy shield, gold eagle, red banner, blue waves.
            colors: {
                ucc: {
                    navy: '#00205B',
                    'navy-dark': '#001233',
                    blue: '#1E4FA3',
                    gold: '#F5B800',
                    'gold-light': '#FFE08A',
                    red: '#C8102E',
                    cream: '#FFF8E6',
                },
            },
        },
    },
    plugins: [],
};
