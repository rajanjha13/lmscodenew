'use client';

import { useEffect, useRef, useState } from 'react';
import type { CourseSummary } from '@/lib/types';
import { CourseCard } from './CourseCard';

interface Props {
  title?: string;
  subtitle?: string;
  courses: CourseSummary[];
  emptyHint?: string;
  /** Course catalog: two cards per row on phones, tighter gaps */
  variant?: 'default' | 'catalog';
}

const INITIAL_BATCH = 12;
const LOAD_STEP = 12;

export function CourseGrid({ title, subtitle, courses, emptyHint, variant = 'default' }: Props) {
  const [visibleCount, setVisibleCount] = useState(INITIAL_BATCH);
  const sentinelRef = useRef<HTMLDivElement | null>(null);

  useEffect(() => {
    setVisibleCount(INITIAL_BATCH);
  }, [courses]);

  useEffect(() => {
    const el = sentinelRef.current;
    if (!el || visibleCount >= courses.length) return;
    if (typeof IntersectionObserver === 'undefined') {
      setVisibleCount(courses.length);
      return;
    }
    const obs = new IntersectionObserver(
      (entries) => {
        if (entries.some((e) => e.isIntersecting)) {
          setVisibleCount((prev) => Math.min(courses.length, prev + LOAD_STEP));
        }
      },
      { rootMargin: '420px 0px' }
    );
    obs.observe(el);
    return () => obs.disconnect();
  }, [visibleCount, courses.length]);

  const sectionPad = variant === 'catalog' ? 'py-5 md:py-8' : 'nex-section';
  const grid = 'grid grid-cols-2 items-start gap-2.5 sm:gap-4 lg:grid-cols-3 xl:grid-cols-4';
  const shownCourses = courses.slice(0, visibleCount);
  const hasMore = visibleCount < courses.length;

  return (
    <section className={`container ${sectionPad}`}>
      {title ? (
        <header className="mb-5 md:mb-8 max-w-2xl">
          <h2 className="nex-section-title">{title}</h2>
          {subtitle ? <p className="nex-section-subtitle">{subtitle}</p> : null}
        </header>
      ) : null}

      {courses.length === 0 ? (
        <div className="rounded-2xl border border-dashed border-nex-line bg-white/60 p-10 text-center text-nex-muted">
          {emptyHint || 'New courses are coming soon. Check back shortly!'}
        </div>
      ) : (
        <>
          <div className={grid}>
            {shownCourses.map((c) => (
              <CourseCard key={c.id} course={c} />
            ))}
          </div>
          {hasMore ? (
            <div ref={sentinelRef} className="mt-6 flex justify-center">
              <button
                type="button"
                onClick={() => setVisibleCount((prev) => Math.min(courses.length, prev + LOAD_STEP))}
                className="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-xs sm:text-sm font-bold text-slate-800 hover:bg-slate-50 transition"
              >
                Load More Courses ({courses.length - visibleCount} remaining)
              </button>
            </div>
          ) : null}
        </>
      )}
    </section>
  );
}
