'use client';

import { useEffect, useState } from 'react';
import { fetchAchievementsLive } from '@/lib/livePublicData';
import type { Achievements } from '@/lib/types';

export function Testimonials({ initialData }: { initialData: Achievements }) {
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

  if (!data.testimonials || data.testimonials.length === 0) return null;
  return (
    <section className="container nex-lazy-section nex-section-tight">
      <header className="mb-6 md:mb-8 max-w-2xl">
        <h2 className="nex-section-title">{data.heading}</h2>
        {data.subheading ? <p className="nex-section-subtitle">{data.subheading}</p> : null}
      </header>
      <div className="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        {data.testimonials.map((t, i) => (
          <figure key={i} className="bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm hover:shadow-lg transition-shadow h-full flex flex-col justify-between">
            <div>
              <div className="flex items-center justify-between gap-2 mb-3">
                <span className="text-amber-400 text-xs tracking-wider" aria-hidden="true">★★★★★</span>
                <span className="text-slate-300 text-lg leading-none" aria-hidden="true">❝</span>
              </div>
              <blockquote className="text-slate-700 text-sm leading-relaxed">“{t.message}”</blockquote>
            </div>
            <figcaption className="mt-5 pt-4 border-t border-slate-100 flex items-center gap-3">
              {t.image ? (
                // eslint-disable-next-line @next/next/no-img-element
                <img src={t.image} alt={t.name} className="w-10 h-10 rounded-full object-cover ring-2 ring-slate-100" loading="lazy" decoding="async" />
              ) : (
                <span className="w-10 h-10 rounded-full bg-nex-brand/10 text-nex-brand grid place-items-center font-bold text-sm">
                  {t.name.slice(0, 1)}
                </span>
              )}
              <div className="min-w-0">
                <div className="font-bold text-sm text-slate-900 truncate">{t.name}</div>
                {t.role ? <div className="text-xs text-slate-500 truncate">{t.role}</div> : null}
              </div>
            </figcaption>
          </figure>
        ))}
      </div>
    </section>
  );
}
