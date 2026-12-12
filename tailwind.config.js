import defaultTheme from 'tailwindcss/defaultTheme';
import colors from 'tailwindcss/colors';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

// Bảng màu toàn trang: trắng/đen làm nền, cam làm điểm nhấn, đỏ và vàng chỉ để báo hiệu.
// Các tên màu cũ (indigo, blue, green...) được ánh xạ về bảng này để mọi view dùng chung một bộ màu.
const primary = {
    50: colors.orange[50],
    100: colors.orange[100],
    200: colors.orange[200],
    300: colors.orange[300],
    400: colors.orange[400],
    500: colors.orange[600],
    600: colors.orange[700], // #C2410C
    700: colors.orange[800],
    800: colors.orange[900],
    900: colors.orange[950],
};

const success = {
    50: colors.neutral[50],
    100: colors.neutral[100],
    200: colors.neutral[200],
    300: colors.neutral[300],
    400: colors.neutral[400],
    500: colors.neutral[600],
    600: colors.neutral[800],
    700: colors.neutral[900],
    800: colors.neutral[900],
    900: colors.neutral[950],
};

// Vàng chỉ đi với chữ đen vì chữ trắng trên nền vàng rất khó đọc.
const highlight = {
    ...colors.yellow,
    600: colors.yellow[500],
    700: '#171717',
    800: '#171717',
    900: '#171717',
};

const danger = {
    ...colors.red,
    600: '#B91C1C',
    700: '#991B1B',
    800: '#7F1D1D',
};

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
                sans: ['Manrope', ...defaultTheme.fontFamily.sans],
                serif: ['Fraunces', ...defaultTheme.fontFamily.serif],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                bg:      '#FFFFFF',
                'bg-soft': '#FFF7ED',
                ink:     '#171717',
                sage:    '#C2410C',
                terra:   '#C2410C',
                muted:   '#737373',
                surface: '#FFFFFF',
                gray:    colors.neutral,
                slate:   colors.neutral,
                zinc:    colors.neutral,
                indigo:  primary,
                blue:    primary,
                sky:     primary,
                violet:  primary,
                purple:  primary,
                green:   success,
                emerald: success,
                teal:    success,
                yellow:  highlight,
                amber:   highlight,
                red:     danger,
            },
        },
    },

    plugins: [forms, typography],
};
