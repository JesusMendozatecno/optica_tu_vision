/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ['./app/**/*.php', './public/**/*.php', './public/assets/**/*.js', './docs/**/*.html'],
  theme: {
    extend: {
      colors: {
        navy: '#1E3A5F',
        navydark: '#16293F',
        gold: '#C9A227',
        golddark: '#A8861E',
        nude: '#E8D5C4',
        nudelight: '#F5EDE4',
        page: '#FAF7F2',
        bluelight: '#2E5E9E',
      },
      fontFamily: {
        display: ['"Playfair Display"', 'Georgia', 'serif'],
        sans: ['Montserrat', 'system-ui', 'sans-serif'],
      },
    },
  },
};
