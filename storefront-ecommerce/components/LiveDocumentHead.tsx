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

/**
 * Keeps tab title, favicon, and basic OG site name aligned with Website Builder
 * after load (static Hostinger export otherwise keeps build-time metadata).
 */
export function LiveDocumentHead() {
  useEffect(() => {
    let cancelled = false;
    (async () => {
      const s = await fetchSiteSettingsLive();
      if (cancelled || !s) return;
      document.documentElement.setAttribute('data-site-mode', s.storefront?.mode === 'standard' ? 'standard' : 'commerce');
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
