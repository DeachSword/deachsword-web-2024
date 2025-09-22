/** @type {import('tailwindcss').Config} */

module.exports = {
  important: "#app",
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.tsx",
  ],
  theme: {
    extend: {
      colors: {
        com: {
          50: 'hsla(var(--ds-colour-b0), <alpha-value>)',
          100: 'hsla(var(--ds-colour-b1), <alpha-value>)',
          200: 'hsla(var(--ds-colour-b2), <alpha-value>)',
          300: 'hsla(var(--ds-colour-b3), <alpha-value>)',
          400: 'hsla(var(--ds-colour-b4), <alpha-value>)',
          500: 'hsla(var(--ds-colour-b5), <alpha-value>)',
          600: 'hsla(var(--ds-colour-b6), <alpha-value>)',
          700: 'hsla(var(--ds-colour-b7), <alpha-value>)',
          800: 'hsla(var(--ds-colour-b8), <alpha-value>)',
          900: 'hsla(var(--ds-colour-b9), <alpha-value>)',
          950: 'hsla(var(--ds-colour-bf), <alpha-value>)',
        },
      },
      maxHeight: {
        'ds-full': 'calc(100dvh - 200px)',
      },
      minHeight: {
        'ds-half': 'calc(50dvh - 200px)',
        'ds-full': 'calc(100dvh - 200px)',
      }
    },
  },
  plugins: [],
}

