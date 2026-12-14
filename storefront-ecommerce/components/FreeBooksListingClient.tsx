'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { api } from '@/lib/api';
import type { LibraryCourseSummary } from '@/lib/types';

export function FreeBooksListingClient({ initialCourses }: { initialCourses: LibraryCourseSummary[] }) {
  const [courses, setCourses] = useState<LibraryCourseSummary[]>(initialCourses);
  const [loading, setLoading] = useState(initialCourses.length === 0);
  const [fetchDone, setFetchDone] = useState(false);

  useEffect(() => {
    let cancelled = false;
    api
      .call<{ items: LibraryCourseSummary[] }>('/library/courses')
      .then((r) => {
        if (!cancelled && Array.isArray(r?.items)) setCourses(r.items);
      })
      .catch(() => {})
      .finally(() => {
        if (!cancelled) {
          setLoading(false);
          setFetchDone(true);
        }
      });
    return () => {
      cancelled = true;
    };
  }, []);

  // Show loading skeleton while fetching
  if (loading) {
    return (
      <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        {[1, 2, 3].map((i) => (
          <li key={i}>
            <div className="nex-card flex h-full flex-col p-6 animate-pulse">
              <div className="h-14 w-14 rounded-2xl bg-slate-200" />
              <div className="mt-4 h-5 w-3/4 rounded bg-slate-200" />
              <div className="mt-2 h-4 w-full rounded bg-slate-100" />
              <div className="mt-auto flex items-center gap-3 pt-4">
                <div className="h-3 w-20 rounded bg-slate-100" />
                <div className="h-3 w-16 rounded bg-slate-100" />
              </div>
            </div>
          </li>
        ))}
      </ul>
    );
  }

  if (fetchDone && courses.length === 0) {
    return (
      <div className="nex-card mx-auto max-w-xl p-10 text-center">
        <h2 className="font-display text-2xl font-bold text-nex-ink">Library coming soon</h2>
        <p className="mt-2 text-nex-muted">
          Free downloads will appear here once the team adds courses from the admin panel. In the meantime, request
          resources on WhatsApp.
        </p>
        <Link href="/contact" className="nex-btn-primary mt-5 inline-block">
          Request a topic
        </Link>
      </div>
    );
  }

  return (
    <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
      {courses.map((c) => (
        <li key={c.id}>
          <Link
            href={`/free-books/${c.slug}`}
            className="group nex-card flex h-full flex-col p-6 transition-shadow hover:shadow-soft"
          >
            <div
              className="flex h-14 w-14 items-center justify-center rounded-2xl text-2xl"
              style={{ background: c.accent_color || '#facc15', color: '#0f172a' }}
            >
              <i className={`fas ${c.icon || 'fa-graduation-cap'}`} aria-hidden />
            </div>
            <h3 className="mt-4 font-semibold text-nex-ink group-hover:text-nex-brand">{c.name}</h3>
            {c.description ? <p className="mt-2 text-sm text-nex-muted line-clamp-3">{c.description}</p> : null}
            <div className="mt-auto flex items-center gap-3 pt-4 text-xs font-semibold uppercase tracking-wide text-nex-muted">
              <span>{c.section_count} sections</span>
              <span>·</span>
              <span>{c.resource_count} files</span>
            </div>
            <span className="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-nex-brand">
              Open library
              <svg width="14" height="14" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24" aria-hidden>
                <path d="M5 12h14" />
                <path d="m12 5 7 7-7 7" />
              </svg>
            </span>
          </Link>
        </li>
      ))}
    </ul>
  );
}
