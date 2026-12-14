'use client';

import { useEffect, useMemo, useState } from 'react';
import { api } from '@/lib/api';
import { HorizontalCourseStrip } from '@/components/LiveHomeCourseGrids';
import { readRecentViewedIds } from '@/lib/recentViewed';
import type { CourseSummary } from '@/lib/types';

interface Resp {
  items: CourseSummary[];
  meta?: { based_on_recent_count?: number };
}

export function RecentlyViewedRecommendations({
  title = 'Recommended for you',
  subtitle = 'Based on what you viewed recently.',
}: {
  title?: string;
  subtitle?: string;
}) {
  const recent = useMemo(() => readRecentViewedIds().slice(0, 24), []);
  const [items, setItems] = useState<CourseSummary[]>([]);

  useEffect(() => {
    if (recent.length === 0) return;
    let cancelled = false;
    api
      .call<Resp>(`/catalog/recommendations?recent=${encodeURIComponent(recent.join(','))}&limit=8`)
      .then((d) => {
        if (!cancelled) setItems(Array.isArray(d.items) ? d.items : []);
      })
      .catch(() => {});
    return () => {
      cancelled = true;
    };
  }, [recent]);

  if (recent.length === 0 || items.length === 0) return null;

  return (
    <HorizontalCourseStrip title={title} subtitle={subtitle} items={items} emptyHint="" marquee />
  );
}

