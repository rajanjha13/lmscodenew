import type { Config } from 'tailwindcss';

const config: Config = {
  content: [
    './app/**/*.{ts,tsx,mdx}',
    './components/**/*.{ts,tsx}',
    './lib/**/*.{ts,tsx}',
  ],
  theme: {
    container: {
      center: true,
      padding: { DEFAULT: '1rem', md: '1.5rem', lg: '2rem' },
      screens: { sm: '640px', md: '768px', lg: '1024px', xl: '1200px', '2xl': '1280px' },
    },
    extend: {
      colors: {
        nex: {
          bg:        '#F8FAFC',
          surface:   '#FFFFFF',
          ink:       '#0F172A',
          muted:     '#475569',
          accent:    '#F4B400',
          accentInk: '#1B1300',
          brand:     '#01172e',
          brandSoft: '#E8EEF4',
          mint:      '#E5F4EE',
          mintInk:   '#0F5C3F',
          danger:    '#DC2626',
          line:      '#E2E8F0',
        },
      },
      fontFamily: {
        sans: ['var(--font-sans)', 'Plus Jakarta Sans', 'ui-sans-serif', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif'],
        display: ['var(--font-display)', 'Plus Jakarta Sans', 'ui-sans-serif', 'system-ui', 'sans-serif'],
      },
      borderRadius: {
        xl2: '1.25rem',
      },
      boxShadow: {
        soft: '0 6px 24px -8px rgba(15, 23, 42, 0.10)',
        ring: '0 0 0 4px rgba(244, 180, 0, 0.18)',
      },
      backgroundImage: {
        'nex-hero': 'radial-gradient(1200px 600px at 70% 20%, rgba(244,180,0,0.18), transparent 60%), radial-gradient(900px 500px at 10% 80%, rgba(1,23,46,0.14), transparent 60%)',
      },
    },
  },
  plugins: [],
};

export default config;
