/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ['./app/**/*.php', './public/**/*.php', './public/assets/**/*.js', './docs/**/*.html'],
  theme: {
    extend: {
      colors: {
        navy: '#007F9D',
        navydark: '#00657E',
        gold: '#C9A227',
        golddark: '#A8861E',
        nude: '#E8D5C4',
        nudelight: '#F5EDE4',
        page: '#FAF7F2',
        bluelight: '#33A0B8',
      },
      fontFamily: {
        display: ['"Playfair Display"', 'Georgia', 'serif'],
        sans: ['Montserrat', 'system-ui', 'sans-serif'],
      },
    },
  },
};
