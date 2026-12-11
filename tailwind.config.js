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
                // Font judul: Playfair Display (serif hangat) — TBD: bisa disesuaikan
                serif: ['Playfair Display', ...defaultTheme.fontFamily.serif],
                // Font isi: Plus Jakarta Sans (sans bersih)
                sans:  ['Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
            },

            colors: {
                // Tema Toples Lokal: hangat, rumahan, bersih
                cream: {
                    50:  '#fdfaf5',
                    100: '#faf3e7',
                    200: '#f4e3c7',
                    300: '#ebcf9f',
                    400: '#e0b577',
                    DEFAULT: '#f4e3c7', // latar utama
                },
                brown: {
                    50:  '#fdf8f3',
                    100: '#f5e9d8',
                    200: '#e8ccaa',
                    300: '#d4a574',
                    400: '#bc7c3f',
                    500: '#8b5e2f',
                    600: '#6b4423',
                    700: '#4e3019',
                    800: '#3b2410',
                    900: '#2c1a0b',
                    DEFAULT: '#4e3019', // teks utama
                },
                terracotta: {
                    50:  '#fdf4f0',
                    100: '#fbe5db',
                    200: '#f6c8b4',
                    300: '#efa383',
                    400: '#e57a52',
                    500: '#c05a2d',
                    600: '#a04420',
                    700: '#7d3219',
                    800: '#602514',
                    900: '#4a1d10',
                    DEFAULT: '#c05a2d', // tombol & aksen utama
                    light: '#e57a52',
                    dark:  '#a04420',
                },
                sage: {
                    50:  '#f4f7f4',
                    100: '#e5ede5',
                    200: '#c8d9c8',
                    300: '#a0bda0',
                    400: '#739e73',
                    500: '#517e51',
                    600: '#3d623d',
                    700: '#2f4c2f',
                    800: '#243924',
                    900: '#1a2b1a',
                    DEFAULT: '#517e51', // aksen tambahan
                    light: '#a0bda0',
                    dark:  '#3d623d',
                },
            },

            borderRadius: {
                // Sudut membulat konsisten
                'xl':  '0.75rem',
                '2xl': '1rem',
                '3xl': '1.5rem',
            },

            boxShadow: {
                'warm': '0 2px 12px 0 rgba(78,48,25,0.08)',
                'warm-lg': '0 4px 24px 0 rgba(78,48,25,0.12)',
            },
        },
    },

    plugins: [forms],
};

