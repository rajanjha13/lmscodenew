import type { SiteSettings, ThemeColors, ThemeFonts } from '@/lib/types';

/**
 * Server component that injects per-tenant brand tokens as CSS variables.
 *
 * The Website Builder (LMS admin → "Website Builder") populates these via
 * `/api/v1/site/settings`. Anything in the storefront that wants to honor
 * the buyer's brand should reference these variables, e.g.:
 *
 *   color: var(--brand);              // primary brand color (e.g. yellow)
 *   background: var(--bg);            // dark page background
 *   border-color: var(--border);
 *   font-family: var(--font-body);
 *
 * Falls back gracefully to the original Nex EDU palette when the LMS hasn't
 * filled in a value — so this works on day-1 of every fresh deployment.
 */

const FALLBACK_COLORS: ThemeColors = {
  brand: '#FACC15',
  brand_hover: '#FDE047',
  brand_grad_to: '#F59E0B',
  brand_glow: 'rgba(250,204,21,0.4)',
  accent: '#34D399',
  dark_bg: '#030712',
  dark_surface: 'rgba(255,255,255,0.03)',
  dark_border: 'rgba(255,255,255,0.08)',
  dark_text: '#F9FAFB',
  dark_muted: '#9CA3AF',
  light_bg: '#F8FAFC',
  light_surface: '#FFFFFF',
  light_border: '#E2E8F0',
  light_text: '#0F172A',
  light_muted: '#475569',
  star: '#F59E0B',
};

const FALLBACK_FONTS: ThemeFonts = {
  body: 'Plus Jakarta Sans',
  heading: 'Outfit',
  footer: 'Plus Jakarta Sans',
  footer_heading: 'Outfit',
};

function escapeCss(v: string): string {
  // Strip anything that could break out of the CSS string context.
  return String(v ?? '').replace(/[<>"']/g, '');
}

function readableTextColor(background: string): string {
  const value = String(background || '').trim();
  const match = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(value);
  if (!match) return '#ffffff';

  const hex = match[1].length === 3
    ? match[1].split('').map((part) => part + part).join('')
    : match[1];
  const channels = [0, 2, 4].map((offset) => Number.parseInt(hex.slice(offset, offset + 2), 16) / 255);
  const linear = channels.map((channel) => (
    channel <= 0.03928 ? channel / 12.92 : Math.pow((channel + 0.055) / 1.055, 2.4)
  ));
  const luminance = (0.2126 * linear[0]) + (0.7152 * linear[1]) + (0.0722 * linear[2]);
  return luminance > 0.43 ? '#0f172a' : '#ffffff';
}

function googleFontsHref(families: string[]): string {
  const seen = new Set<string>();
  const params = families
    .map((f) => (f || '').trim())
    .filter((f) => {
      if (!f) return false;
      const key = f.toLowerCase();
      if (seen.has(key)) return false;
      seen.add(key);
      return true;
    })
    .map((f) => `family=${encodeURIComponent(f).replace(/%20/g, '+')}:wght@400;500;600;700;800`)
    .join('&');
  return `https://fonts.googleapis.com/css2?${params}&display=swap`;
}

export function BrandStyles({ settings }: { settings: SiteSettings }) {
  const colors: ThemeColors = { ...FALLBACK_COLORS, ...(settings.theme?.colors || {}) };
  const rawFonts: ThemeFonts = { ...FALLBACK_FONTS, ...(settings.theme?.fonts || {}) };
  // Upgrade legacy uniform Plus Jakarta Sans heading to Outfit so headings have distinct EdTech hierarchy,
  // while honoring any custom heading font chosen in Website Builder.
  const fonts: ThemeFonts = {
    ...rawFonts,
    heading:
      !rawFonts.heading || (rawFonts.heading === 'Plus Jakarta Sans' && rawFonts.body === 'Plus Jakarta Sans')
        ? 'Outfit'
        : rawFonts.heading,
  };

  const css = `
:root {
  --brand: ${escapeCss(colors.brand)};
  --brand-contrast: ${readableTextColor(colors.brand)};
  --brand-hover: ${escapeCss(colors.brand_hover)};
  --brand-grad-to: ${escapeCss(colors.brand_grad_to)};
  --brand-glow: ${escapeCss(colors.brand_glow)};
  --accent: ${escapeCss(colors.accent)};
  --bg: ${escapeCss(colors.dark_bg)};
  --surface: ${escapeCss(colors.dark_surface)};
  --border: ${escapeCss(colors.dark_border)};
  --ink: ${escapeCss(colors.dark_text)};
  --muted: ${escapeCss(colors.dark_muted)};
  --light-bg: ${escapeCss(colors.light_bg)};
  --light-surface: ${escapeCss(colors.light_surface)};
  --light-border: ${escapeCss(colors.light_border)};
  --light-ink: ${escapeCss(colors.light_text)};
  --light-muted: ${escapeCss(colors.light_muted)};
  --star: ${escapeCss(colors.star)};
  --font-body: '${escapeCss(fonts.body)}', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
  --font-heading: '${escapeCss(fonts.heading)}', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
  --font-sans: var(--font-body);
  --font-display: var(--font-heading);
  --font-footer: '${escapeCss(fonts.footer)}', system-ui, -apple-system, sans-serif;
  --font-footer-heading: '${escapeCss(fonts.footer_heading)}', system-ui, -apple-system, sans-serif;
}
body { font-family: var(--font-body); background: var(--light-bg); color: var(--light-ink); }
h1, h2, h3, h4 { font-family: var(--font-heading); }
.brand-text { color: var(--brand); }
.brand-bg { background: var(--brand); }
.brand-border { border-color: var(--brand); }
a.brand-link, .brand-link { color: var(--brand); }
a.brand-link:hover, .brand-link:hover { color: var(--brand-hover); }
.brand-gradient {
  background-image: linear-gradient(135deg, var(--brand) 0%, var(--brand-grad-to) 100%);
  -webkit-background-clip: text; background-clip: text; color: transparent;
}
.brand-glow { box-shadow: 0 8px 30px var(--brand-glow); }
.dark-section { background: var(--bg); color: var(--ink); }
.dark-section .muted { color: var(--muted); }
footer.site-footer { font-family: var(--font-footer); }
footer.site-footer h4, footer.site-footer h5 { font-family: var(--font-footer-heading); }
`.trim();

  const fontHref = googleFontsHref([fonts.body, fonts.heading, fonts.footer, fonts.footer_heading]);

  return (
    <>
      <link rel="preconnect" href="https://fonts.googleapis.com" />
      <link rel="preconnect" href="https://fonts.gstatic.com" crossOrigin="" />
      <link rel="stylesheet" href={fontHref} />
      <style id="brand-tokens" dangerouslySetInnerHTML={{ __html: css }} />
    </>
  );
}
