'use client';

import { useEffect } from 'react';
import { fetchSiteSettingsLive } from '@/lib/livePublicData';

function applyLiveTitle(current: string, brandName: string, tagline: string): string {
  const name = brandName.trim() || 'Site';
  const tag = tagline.trim();
  const dotSep = ' · ';
  if (current.includes(dotSep)) {
    const i = current.lastIndexOf(dotSep);
    return `${current.slice(0, i)}${dotSep}${name}`;
  }
  const dashSep = ' — ';
  if (current.includes(dashSep)) {
    const i = current.indexOf(dashSep);
    const tail = tag || current.slice(i + dashSep.length);
    return `${name}${dashSep}${tail}`;
  }
  return `${current}${dotSep}${name}`;
}

function applyFavicon(href: string) {
  if (!href || /\.webp(\?|$)/i.test(href)) return;
  const rels = ['icon', 'shortcut icon', 'apple-touch-icon'];
  for (const rel of rels) {
    const links = document.querySelectorAll<HTMLLinkElement>(`link[rel="${rel}"]`);
    links.forEach((el) => {
      el.href = href;
    });
  }
}

function applyOgSiteName(name: string) {
  const el = document.querySelector('meta[property="og:site_name"]');
  if (el) el.setAttribute('content', name);
}

function readableContrast(hex: string): string {
  const clean = hex.trim().replace(/^#/, '');
  if (!/^[0-9a-fA-F]{6}$/.test(clean)) return '#ffffff';
  const r = parseInt(clean.slice(0, 2), 16);
  const g = parseInt(clean.slice(2, 4), 16);
  const b = parseInt(clean.slice(4, 6), 16);
  const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
  return luminance > 0.62 ? '#0F172A' : '#ffffff';
}

function applyLiveThemeColors(colors?: Record<string, string>) {
  if (!colors) return;
  const root = document.documentElement;
  const map: Array<[string, string | undefined]> = [
    ['--brand', colors.brand],
    ['--brand-hover', colors.brand_hover],
    ['--brand-grad-to', colors.brand_grad_to],
    ['--brand-glow', colors.brand_glow],
    ['--accent', colors.accent],
    ['--nex-brand', colors.brand],
    ['--nex-brand-grad-to', colors.brand_grad_to],
    ['--nex-accent', colors.accent],
    ['--bg', colors.dark_bg],
    ['--surface', colors.dark_surface],
    ['--border', colors.dark_border],
    ['--ink', colors.dark_text],
    ['--muted', colors.dark_muted],
    ['--light-bg', colors.light_bg],
    ['--light-surface', colors.light_surface],
    ['--light-border', colors.light_border],
    ['--light-ink', colors.light_text],
    ['--light-muted', colors.light_muted],
    ['--star', colors.star],
  ];
  for (const [varName, val] of map) {
    if (val && typeof val === 'string' && val.trim()) {
      root.style.setProperty(varName, val.trim());
    }
  }
  if (colors.brand) {
    root.style.setProperty('--brand-contrast', readableContrast(colors.brand));
  }
}

/**
 * Keeps tab title, favicon, theme colors, and basic OG site name aligned with Website Builder
 * after load (static export otherwise keeps build-time metadata/colors until rebuild).
 */
export function LiveDocumentHead() {
  useEffect(() => {
    let cancelled = false;
    (async () => {
      const s = await fetchSiteSettingsLive();
      if (cancelled || !s) return;
      document.documentElement.setAttribute('data-site-mode', s.storefront?.mode === 'standard' ? 'standard' : 'commerce');
      applyLiveThemeColors(s.theme?.colors as Record<string, string> | undefined);
      const { name, tagline, favicon_url: fav } = s.brand;
      const cur = document.title;
      if (cur) document.title = applyLiveTitle(cur, name, tagline);
      if (fav) applyFavicon(fav);
      if (name) applyOgSiteName(name);
    })();
    return () => {
      cancelled = true;
    };
  }, []);

  return null;
}
