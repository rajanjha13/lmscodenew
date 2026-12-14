'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import { useSearchParams } from 'next/navigation';
import { api } from '@/lib/api';
import { LibraryViewer } from '@/components/LibraryViewer';
import type { LibraryCourseDetail } from '@/lib/types';

interface Props {
  /** Pre-resolved slug from the [course] route param (takes priority). */
  initialSlug?: string;
}

export function LibraryCourseViewClient({ initialSlug }: Props = {}) {
  const searchParams = useSearchParams();

  // Resolve slug: prefer route param → query param → URL path fallback
  let courseSlug = initialSlug || searchParams.get('course')?.trim() || '';
  if (!courseSlug && typeof window !== 'undefined') {
    const pathParts = window.location.pathname.split('/').filter(Boolean);
    const libraryIndex = pathParts.indexOf('free-books');
    const candidate = libraryIndex >= 0 ? pathParts[libraryIndex + 1] : '';
    if (candidate && candidate !== 'view') {
      courseSlug = candidate;
    }
  }

  const [course, setCourse] = useState<LibraryCourseDetail | null>(null);
  const [err, setErr] = useState('');
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    if (!courseSlug) {
      setLoading(false);
      setErr('Missing course.');
      return;
    }
    let cancelled = false;
    setLoading(true);
    setErr('');
    api
      .call<LibraryCourseDetail>(`/library/courses/${encodeURIComponent(courseSlug)}`)
      .then((c) => {
        if (!cancelled) setCourse(c);
      })
      .catch((e: unknown) => {
        if (!cancelled) setErr(e instanceof Error ? e.message : 'Could not load this library.');
      })
      .finally(() => {
        if (!cancelled) setLoading(false);
      });
    return () => {
      cancelled = true;
    };
  }, [courseSlug]);

  if (!courseSlug) {
    return (
      <div className="container py-20 text-center">
        <p className="text-nex-muted">No course selected.</p>
        <Link href="/free-books" className="nex-btn-primary mt-4 inline-flex">
          All library courses
        </Link>
      </div>
    );
  }

  if (loading) {
    return (
      <div className="container py-20 text-center">
        <div className="mx-auto flex flex-col items-center gap-4">
          <div className="h-10 w-10 animate-spin rounded-full border-4 border-slate-200 border-t-slate-800" />
          <p className="text-nex-muted font-medium">Loading library…</p>
        </div>
      </div>
    );
  }

  if (err || !course) {
    return (
      <div className="container py-20 text-center max-w-md mx-auto">
        <p className="text-nex-muted">{err || 'This library course was not found.'}</p>
        <Link href="/free-books" className="nex-btn-primary mt-4 inline-flex">
          All library courses
        </Link>
      </div>
    );
  }

  return (
    <>
      <section className="bg-white border-b border-nex-line">
        <div className="container py-6 max-w-4xl">
          <nav className="text-sm text-nex-muted">
            <Link href="/free-books" className="hover:text-nex-brand">
              ← All courses
            </Link>
          </nav>
        </div>
      </section>
      <section className="container py-8">
        <LibraryViewer course={course} />
      </section>
    </>
  );
}
