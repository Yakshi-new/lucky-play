/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './resources/views/**/*.blade.php',
    './resources/js/**/*.js',
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Inter', 'Manrope', 'Plus Jakarta Sans', 'Segoe UI', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
      },
      colors: {
        obsidian: {
          950: '#07090F',
          900: '#0E131F',
          850: '#151C2C',
          800: '#1D263B',
          border: '#26324B',
        },
        gold: {
          400: '#FCD34D',
          500: '#F5B731',
        },
        lucky: {
          green: '#10E896',
          emerald: '#10B981',
          red: '#FF4D6D',
          purple: '#A78BFA',
          text: '#F8FAFC',
          secondary: '#CBD5E1',
          muted: '#8595B2',
        },
        royal: {
          red: '#8B0000',
          crimson: '#720000',
          ruby: '#C8102E',
          bright: '#E31B23',
          gold: '#D4AF37',
          'gold-light': '#F4D77B',
          ivory: '#F7F4EF',
          ink: '#191316',
          muted: '#77717A',
          border: '#F0D9D5',
          success: '#168B48',
          amber: '#C9820B',
        },
      },
    },
  },
  plugins: [],
};
