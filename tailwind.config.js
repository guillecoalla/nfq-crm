import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                ink: {
                    950: '#050505',
                    900: '#0b0b0d',
                    850: '#111116',
                    800: '#17171d',
                    700: '#22222a',
                    600: '#2e2e38',
                    500: '#4a4a55',
                    400: '#76767f',
                    300: '#a7a7ae',
                    100: '#f5f5f5',
                },
                coral: { DEFAULT: '#ff5757', 600: '#e94848' },
                violet: { DEFAULT: '#8c52ff', 600: '#7a3ff0' },
            },
            backgroundImage: {
                brand: 'linear-gradient(135deg,#ff5757 0%,#8c52ff 100%)',
            },
        },
    },

    plugins: [forms],
};
