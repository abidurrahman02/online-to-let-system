// Only needed if you change the design: rebuilds assets/tailwind.css from the classes used in the PHP pages.
//   npm install -D tailwindcss@3
//   npx tailwindcss -i assets/tailwind.src.css -o assets/tailwind.css --minify
module.exports = {
  content: ['./**/*.php'],
  theme: { extend: {} },
  plugins: [],
};
