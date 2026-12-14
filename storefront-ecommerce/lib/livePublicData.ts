/**
 * Client-side fetches with request coalescing + short TTL caching so many
 * components can refresh admin-driven content without spamming the API under load.
 */

import { api } from '@/lib/api';
import type { Achievements, SiteSettings } from '@/lib/types';

const SETTINGS_TTL_MS = 45_000;
let settingsCache: { at: number; data: SiteSettings } | null = null;
let settingsInflight: Promise<SiteSettings | null> | null = null;

/** GET /site/settings — deduped + cached ~45s (multiple home widgets share one network call). */
export async function fetchSiteSettingsLive(): Promise<SiteSettings | null> {
  const now = Date.now();
  if (settingsCache && now - settingsCache.at < SETTINGS_TTL_MS) {
    return settingsCache.data;
  }
  if (settingsInflight) return settingsInflight;

  settingsInflight = (async (): Promise<SiteSettings | null> => {
    for (let attempt = 0; attempt < 3; attempt++) {
      try {
        const data = await api.call<SiteSettings>('/site/settings');
        settingsCache = { at: Date.now(), data };
        return data;
      } catch {
        if (attempt < 2) await new Promise((r) => setTimeout(r, 400 * (attempt + 1)));
      }
    }
    return settingsCache?.data ?? null;
  })().finally(() => {
    settingsInflight = null;
  });

  return settingsInflight;
}

const ACH_TTL_MS = 60_000;
let achCache: { at: number; data: Achievements } | null = null;
let achInflight: Promise<Achievements | null> | null = null;

/** GET /catalog/achievements — deduped + cached ~60s (stats bar + testimonials). */
export async function fetchAchievementsLive(): Promise<Achievements | null> {
  const now = Date.now();
  if (achCache && now - achCache.at < ACH_TTL_MS) return achCache.data;
  if (achInflight) return achInflight;

  achInflight = (async () => {
    try {
      const data = await api.call<Achievements>('/catalog/achievements');
      achCache = { at: Date.now(), data };
      return data;
    } catch {
      return achCache?.data ?? null;
    } finally {
      achInflight = null;
    }
  })();

  return achInflight;
}
