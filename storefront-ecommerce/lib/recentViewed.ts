'use client';

const KEY = 'nexedu_recent_courses_v1';

function safeParseIds(raw: string | null): number[] {
  if (!raw) return [];
  try {
    const arr = JSON.parse(raw) as unknown;
    if (!Array.isArray(arr)) return [];
    return arr
      .map((x) => Number.parseInt(String(x), 10))
      .filter((n) => Number.isFinite(n) && n > 0);
  } catch {
    return [];
  }
}

export function readRecentViewedIds(): number[] {
  if (typeof window === 'undefined') return [];
  return safeParseIds(window.localStorage.getItem(KEY));
}

export function pushRecentViewedId(id: number, limit = 24): void {
  if (typeof window === 'undefined') return;
  const cid = Number.isFinite(id) ? Math.trunc(id) : 0;
  if (cid <= 0) return;
  const prev = readRecentViewedIds();
  const next = [cid, ...prev.filter((x) => x !== cid)].slice(0, Math.max(1, limit));
  try {
    window.localStorage.setItem(KEY, JSON.stringify(next));
  } catch {
    /* ignore quota/private mode */
  }
}

