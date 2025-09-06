// tailwind.config.js
import preset from './tailwind.config.preset.js';

/** @type {import('tailwindcss').Config} */
export default {
  presets: [preset],
  content: [
    './resources/views/**/*.blade.php',
    './resources/js/**/*.js',
    './app/Filament/**/*.php',
    './resources/views/vendor/filament/**/*.blade.php',
  ],
  
  darkMode: 'class', // Activamos el modo oscuro basado en clases
  
  theme: {
    extend: {
      colors: {
        // Colores personalizados para el tema claro y oscuro
        primary: {
          50: 'rgb(var(--primary-50) / <alpha-value>)',
          100: 'rgb(var(--primary-100) / <alpha-value>)',
          200: 'rgb(var(--primary-200) / <alpha-value>)',
          300: 'rgb(var(--primary-300) / <alpha-value>)',
          400: 'rgb(var(--primary-400) / <alpha-value>)',
          500: 'rgb(var(--primary-500) / <alpha-value>)',
          600: 'rgb(var(--primary-600) / <alpha-value>)',
          700: 'rgb(var(--primary-700) / <alpha-value>)',
          800: 'rgb(var(--primary-800) / <alpha-value>)',
          900: 'rgb(var(--primary-900) / <alpha-value>)',
          950: 'rgb(var(--primary-950) / <alpha-value>)',
        },
        gray: {
          50: 'rgb(var(--gray-50) / <alpha-value>)',
          100: 'rgb(var(--gray-100) / <alpha-value>)',
          200: 'rgb(var(--gray-200) / <alpha-value>)',
          300: 'rgb(var(--gray-300) / <alpha-value>)',
          400: 'rgb(var(--gray-400) / <alpha-value>)',
          500: 'rgb(var(--gray-500) / <alpha-value>)',
          600: 'rgb(var(--gray-600) / <alpha-value>)',
          700: 'rgb(var(--gray-700) / <alpha-value>)',
          800: 'rgb(var(--gray-800) / <alpha-value>)',
          900: 'rgb(var(--gray-900) / <alpha-value>)',
          950: 'rgb(var(--gray-950) / <alpha-value>)',
        },
      },
    },
  },

  // Safelist para asegurar que ciertos estilos no sean purgados
  safelist: [
    { pattern: /^bg-/ },
    { pattern: /^text-/ },
    { pattern: /^p-/ },
    { pattern: /^m-/ },
    { pattern: /^grid/ },
    { pattern: /^shadow/ },
    { pattern: /^rounded-/ },
    // Agregamos patrones específicos para el tema oscuro
    { pattern: /^dark:/ },
  ],

  variants: {
    extend: {
      backgroundColor: ['dark', 'file'],
      textColor: ['dark', 'file'],
      borderColor: ['dark', 'file'],
      padding: ['file'],
      borderRadius: ['file'],
    },
  },

  plugins: [
    // Plugin para asegurar que las utilidades del tema oscuro se generen correctamente
    function({ addBase, config }) {
      addBase({
        ':root': {
          colorScheme: 'light',
        },
        '.dark': {
          colorScheme: 'dark',
        },
      })
    },
  ],
}
