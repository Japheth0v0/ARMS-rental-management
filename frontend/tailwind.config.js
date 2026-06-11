/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{vue,js,ts}'],
  theme: {
    extend: {
      colors: {
        primary:  { DEFAULT:'#1a3a5c', 50:'#eef4fb', 100:'#d5e6f5', 200:'#aacceb', 300:'#7eb2e0', 400:'#5298d6', 500:'#2e7fcb', 600:'#1a5fa0', 700:'#1a3a5c', 800:'#122840', 900:'#0a1624' },
        accent:   { DEFAULT:'#e8a020', 50:'#fdf6e7', 100:'#faecc8', 200:'#f5d890', 300:'#f0c558', 400:'#eab230', 500:'#e8a020', 600:'#c07c10', 700:'#925e0c', 800:'#654008', 900:'#372204' },
        success:  '#16a34a',
        warning:  '#d97706',
        danger:   '#dc2626',
        muted:    '#64748b',
      },
      fontFamily: {
        sans:    ['"DM Sans"', 'sans-serif'],
        display: ['"Sora"', 'sans-serif'],
        mono:    ['"JetBrains Mono"', 'monospace'],
      },
      boxShadow: {
        card: '0 1px 3px 0 rgba(0,0,0,.06), 0 1px 2px 0 rgba(0,0,0,.04)',
        elevated: '0 4px 16px 0 rgba(26,58,92,.10)',
      }
    },
  },
  plugins: [],
}
