'use client';

import { useEffect, useRef, useState } from 'react';
import { api } from '@/lib/api';
import { fetchSiteSettingsLive } from '@/lib/livePublicData';
import type { CatalogCoursesResult, CourseSummary } from '@/lib/types';
import { CourseCard } from '@/components/CourseCard';

interface CatalogStripProps {
  title: string;
  subtitle: string;
  emptyHint: string;
  /** Query string without leading `?`, e.g. `per_page=8&sort=newest` */
  query: string;
  initialCourses: CourseSummary[];
}

/** Refreshes the “browse catalog” strip after static export / CDN cache. */
export function LiveHomeCatalogGrid({
  title,
  subtitle,
  emptyHint,
  query,
  initialCourses,
}: CatalogStripProps) {
  const [courses, setCourses] = useState<CourseSummary[]>(initialCourses);

  useEffect(() => {
    let cancelled = false;
    api
      .call<CatalogCoursesResult>(`/catalog/courses?${query}`)
      .then((d) => {
        if (!cancelled) setCourses(d.items);
      })
      .catch(() => {});
    return () => {
      cancelled = true;
    };
  }, [query]);

  return (
    <HorizontalCourseStrip title={title} subtitle={subtitle} items={courses} emptyHint={emptyHint} marquee={false} />
  );
}

interface BannersStripProps {
  title: string;
  subtitle: string;
  emptyHint: string;
  initialCourses: CourseSummary[];
}

/** Homepage carousel row from `/catalog/banners` — kept in sync with LMS. */
export function LiveHomeBannersGrid({
  title: initialTitle,
  subtitle: initialSubtitle,
  emptyHint: initialEmptyHint,
  initialCourses,
}: BannersStripProps) {
  const [courses, setCourses] = useState<CourseSummary[]>(initialCourses);
  const [title, setTitle] = useState(initialTitle);
  const [subtitle, setSubtitle] = useState(initialSubtitle);
  const [emptyHint, setEmptyHint] = useState(initialEmptyHint);

  useEffect(() => {
    let cancelled = false;
    api
      .call<CourseSummary[]>('/catalog/banners')
      .then((items) => {
        if (!cancelled) setCourses(items);
      })
      .catch(() => {});
    return () => {
      cancelled = true;
    };
  }, []);

  useEffect(() => {
    let cancelled = false;
    fetchSiteSettingsLive().then((s) => {
      if (cancelled || !s?.home_copy?.sections) return;
      const sec = s.home_copy.sections;
      if (sec.offers_title) setTitle(sec.offers_title);
      if (sec.offers_subtitle !== undefined) setSubtitle(sec.offers_subtitle);
      if (sec.offers_empty !== undefined) setEmptyHint(sec.offers_empty);
    });
    return () => {
      cancelled = true;
    };
  }, []);

  return (
    <HorizontalCourseStrip title={title} subtitle={subtitle} items={courses} emptyHint={emptyHint} marquee={false} />
  );
}

/** Horizontal course cards with accessible buttons, trackpad scrolling and phone swipe snapping. */
export function HorizontalCourseStrip({
  title,
  subtitle,
  items,
  emptyHint,
  sectionClassName = 'nex-section-tight',
  marquee = false,
}: {
  title: string;
  subtitle: string;
  items: CourseSummary[];
  emptyHint: string;
  /** Section vertical padding (default: tighter home rhythm) */
  sectionClassName?: string;
  /** Infinite smooth scroll to the left (duplicated row). */
  marquee?: boolean;
}) {
  const railRef = useRef<HTMLDivElement | null>(null);

  const scrollRail = (direction: -1 | 1) => {
    const rail = railRef.current;
    if (!rail) return;
    const firstCard = rail.firstElementChild as HTMLElement | null;
    const distance = firstCard ? firstCard.getBoundingClientRect().width + 20 : rail.clientWidth * 0.82;
    rail.scrollBy({ left: direction * distance, behavior: 'smooth' });
  };

  return (
    <section className={`container nex-lazy-section ${sectionClassName}`}>
      <header className="mb-6 flex items-end justify-between gap-4">
        <div className="max-w-2xl">
          <h2 className="nex-section-title">{title}</h2>
          {subtitle ? <p className="nex-section-subtitle">{subtitle}</p> : null}
        </div>
        <div className="flex shrink-0 items-center gap-2">
          <a href="/courses" className="text-xs sm:text-sm font-semibold text-nex-brand hover:underline whitespace-nowrap mr-1">
            View all →
          </a>
          {items.length > 1 ? (
            <div className="hidden sm:flex shrink-0 items-center gap-2" aria-label={`${title} controls`}>
              <button type="button" onClick={() => scrollRail(-1)} className="grid h-11 w-11 place-items-center rounded-full border border-nex-line bg-white text-xl text-nex-ink shadow-sm transition hover:-translate-y-0.5 hover:border-nex-brand focus-visible:ring-2 focus-visible:ring-nex-brand" aria-label={`Previous ${title}`}>
                <span aria-hidden="true">←</span>
              </button>
              <button type="button" onClick={() => scrollRail(1)} className="grid h-11 w-11 place-items-center rounded-full border border-nex-line bg-white text-xl text-nex-ink shadow-sm transition hover:-translate-y-0.5 hover:border-nex-brand focus-visible:ring-2 focus-visible:ring-nex-brand" aria-label={`Next ${title}`}>
                <span aria-hidden="true">→</span>
              </button>
            </div>
          ) : null}
        </div>
      </header>

      {items.length === 0 ? (
        <div className="rounded-2xl border border-dashed border-nex-line bg-white/60 p-10 text-center text-nex-muted">
          {emptyHint || 'New courses are coming soon. Check back shortly!'}
        </div>
      ) : (
        <div
          ref={railRef}
          className="nex-course-strip flex items-stretch gap-5 overflow-x-auto pb-4 scroll-smooth"
          role="region"
          aria-label={`${title} courses`}
          tabIndex={0}
          data-former-marquee={marquee ? 'true' : 'false'}
        >
          {items.map((c) => (
            <div key={c.id} className="shrink-0 w-[46vw] min-w-[168px] max-w-[300px] sm:w-[270px] lg:w-[290px] flex">
              <CourseCard course={c} />
            </div>
          ))}
        </div>
      )}
    </section>
  );
}
