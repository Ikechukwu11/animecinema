/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: "class",
  content: [
    "./resources/**/*.php",
    "./routes/**/*.php",
    "./core/helpers.php",
    "./public/assets/js/**/*.js",
    "./lib/tailwindcss/*.css",
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
        body: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
        headline: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
      },
      colors: {
        // Semantic AnimeCinema Theme Tokens (RGB for Tailwind opacity modifiers)
        bg: "rgb(var(--theme-bg-rgb) / <alpha-value>)",
        "surface-container": "rgb(var(--theme-surface-rgb) / <alpha-value>)",
        "surface-container-low": "rgb(var(--theme-surface-rgb) / <alpha-value>)",
        "surface-container-high": "rgb(var(--theme-surface-high-rgb) / <alpha-value>)",
        "surface-container-highest": "rgb(var(--theme-surface-high-rgb) / <alpha-value>)",
        "surface-highest": "rgb(var(--theme-surface-high-rgb) / <alpha-value>)",
        "on-surface": "rgb(var(--theme-on-surface-rgb) / <alpha-value>)",
        "on-surface-variant": "rgb(var(--theme-muted-rgb) / <alpha-value>)",
        main: "rgb(var(--theme-on-surface-rgb) / <alpha-value>)",
        muted: "rgb(var(--theme-muted-rgb) / <alpha-value>)",
        outline: "rgb(var(--theme-outline-rgb) / <alpha-value>)",
        "outline-variant": "rgb(var(--theme-outline-rgb) / <alpha-value>)",
        "border-color": "rgb(var(--theme-outline-rgb) / <alpha-value>)",
        "text-color": "rgb(var(--theme-on-surface-rgb) / <alpha-value>)",
        "text-muted": "rgb(var(--theme-muted-rgb) / <alpha-value>)",
        primary: {
          DEFAULT: "rgb(var(--theme-primary-rgb) / <alpha-value>)",
          dim: "rgb(var(--theme-accent-rgb) / <alpha-value>)",
        },
        secondary: {
          DEFAULT: "rgb(var(--theme-secondary-rgb) / <alpha-value>)",
          container: "rgb(var(--theme-secondary-rgb) / <alpha-value>)",
        },
        accent: "rgb(var(--theme-accent-rgb) / <alpha-value>)",
      },

      animation: {
        fadeInUp: "fadeInUp 0.8s cubic-bezier(0.22, 1, 0.36, 1) forwards",
        shimmer: "shimmer 1.2s linear infinite forwards",
      },
      keyframes: {
        fadeInUp: {
          "0%": {
            opacity: "0",
            transform: "translateY(20px)",
            filter: "blur(10px)",
          },
          "100%": {
            opacity: "1",
            transform: "translateY(0)",
            filter: "blur(0)",
          },
        },
        shimmer: {
          "0%": { backgroundPosition: "-468px 0" },
          "100%": { backgroundPosition: "468px 0" },
        },
      },
    },
  },
  plugins: [require("@tailwindcss/forms")],
};
