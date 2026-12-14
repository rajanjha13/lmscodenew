'use client';

import { useEffect, useMemo, useState } from 'react';
import { api } from '@/lib/api';
import type { CourseSummary } from '@/lib/types';
import { CourseGrid } from '@/components/CourseGrid';

const RECENT_KEY = 'nexedu_recent_courses_v1';

type Resp = { items: CourseSummary[] };

function readRecentIds(): number[] {
  if (typeof window === 'undefined') return [];
  try {
    const raw = window.localStorage.getItem(RECENT_KEY);
    const parsed = raw ? (JSON.parse(raw) as unknown) : [];
    if (!Array.isArray(parsed)) return [];
    return parsed
      .map((x) => Number.parseInt(String(x), 10))
      .filter((n) => Number.isFinite(n) && n > 0)
      .slice(0, 16);
  } catch {
    return [];
  }
}

export function RecommendationsFromRecent({
  title = 'Recommended for you',
  excludeId,
}: {
  title?: string;
  excludeId?: number;
}) {
  const [items, setItems] = useState<CourseSummary[]>([]);

  const recent = useMemo(() => {
    const ids = readRecentIds();
    return excludeId ? ids.filter((x) => x !== excludeId) : ids;
  }, [excludeId]);

  useEffect(() => {
    let cancelled = false;
    if (recent.length === 0) return;
    api
      .call<Resp>(`/catalog/recommendations?recent=${encodeURIComponent(recent.join(','))}&limit=8`)
      .then((d) => {
        if (!cancelled) setItems(Array.isArray(d.items) ? d.items : []);
      })
      .catch(() => {});
    return () => {
      cancelled = true;
    };
  }, [recent.join(',')]);

  if (items.length === 0) return null;

  return (
    <CourseGrid
      title={title}
      subtitle="Based on courses you recently viewed"
      courses={items}
      emptyHint=""
    />
  );
}

