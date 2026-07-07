/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './*.php',
    './admin/**/*.php',
    './api/**/*.php',
    './includes/**/*.php',
    './assets/js/**/*.js',
    './philippines/**/*.php',
    './ptn/**/*.php',
    './review/**/*.php',
    './survey/**/*.php',
  ],
  theme: {
    extend: {
      colors: {
        brand: {
          50: '#fef2f2',
          100: '#fee2e2',
          200: '#fecaca',
          300: '#fca5a5',
          400: '#f87171',
          500: '#ef4444',
          600: '#E30613',
          700: '#C8102E',
          800: '#A50034',
          900: '#7f1d1d',
          950: '#450a0a',
        },
        gold: { 400: '#FFD700', 500: '#FFC107' },
        shopee: { orange: '#EE4D2D', dark: '#D0011B' },
      },
      fontFamily: {
        heading: ['Manrope', 'Kanit', 'Sarabun', 'Noto Sans Thai', 'sans-serif'],
        body: ['Be Vietnam Pro', 'Kanit', 'Sarabun', 'Noto Sans Thai', 'sans-serif'],
        manrope: ['Manrope', 'sans-serif'],
        beviet: ['"Be Vietnam Pro"', 'sans-serif'],
      },
    },
  },
  plugins: [],
};
