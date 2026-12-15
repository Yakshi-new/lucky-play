/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './resources/views/**/*.blade.php',
    './resources/js/**/*.js',
  ],
  theme: {
    extend: {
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
      },
    },
  },
  plugins: [],
};
