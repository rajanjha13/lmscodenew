'use client';

import { useEffect, useState } from 'react';
import { abbrCount } from '@/lib/format';
import { fetchAchievementsLive } from '@/lib/livePublicData';
import type { Achievements } from '@/lib/types';

export function AchievementsBar({ initialData }: { initialData: Achievements }) {
  const [data, setData] = useState(initialData);

  useEffect(() => {
    let cancelled = false;
    fetchAchievementsLive().then((d) => {
      if (!cancelled && d) setData(d);
    });
    return () => {
      cancelled = true;
    };
  }, []);
  const hasStats = Array.isArray(data.stats) && data.stats.length > 0;
  const rating = data.avg_rating;
  if (!hasStats && !rating) return null;

  const tileCount = (hasStats ? data.stats.length : 0) + (rating ? 1 : 0);
  const colsClass = tileCount >= 4
    ? 'grid-cols-2 md:grid-cols-4'
    : tileCount === 3
      ? 'grid-cols-3'
      : tileCount === 2
        ? 'grid-cols-2'
        : 'grid-cols-1';

  return (
    <section className="container nex-section-tight">
      <div className={`rounded-3xl bg-gradient-to-r from-slate-900 via-slate-950 to-slate-900 text-white p-6 md:p-8 shadow-xl grid ${colsClass} gap-4 md:gap-6`}>
        {(data.stats || []).map((s) => (
          <div key={s.label} className="text-center rounded-2xl bg-white/5 border border-white/10 p-4 backdrop-blur-sm">
            <div className="text-2xl md:text-3xl font-display font-extrabold text-nex-accent">{abbrCount(s.value)}</div>
            <div className="mt-1 text-xs md:text-sm text-slate-300 font-medium">{s.label}</div>
          </div>
        ))}
        {rating ? (
          <div className="text-center rounded-2xl bg-white/5 border border-white/10 p-4 backdrop-blur-sm">
            <div className="text-2xl md:text-3xl font-display font-extrabold text-nex-accent">
              {rating.value.toFixed(1)}★
            </div>
            <div className="mt-1 text-xs md:text-sm text-slate-300 font-medium">{rating.label}</div>
          </div>
        ) : null}
      </div>
    </section>
  );
}
