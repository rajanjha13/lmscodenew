'use client';

import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { createContext, useContext, useEffect, useState, type ReactNode } from 'react';
import { AddOnsPicker } from '@/components/AddOnsPicker';
import { api, ApiError } from '@/lib/api';
import type { CourseDetail } from '@/lib/types';

const CourseLiveContext = createContext<CourseDetail | null>(null);

interface ProviderProps {
  slug: string;
  initialCourse: CourseDetail;
  children: ReactNode;
}

/**
 * Fetches the latest course payload once so static-export PDPs show current
 * prices and add-on groups from the LMS.
 */
export function CourseDetailLiveProvider({ slug, initialCourse, children }: ProviderProps) {
  const router = useRouter();
  const [course, setCourse] = useState<CourseDetail>(initialCourse);

  useEffect(() => {
    let cancelled = false;
    api
      .call<CourseDetail>(`/catalog/courses/${encodeURIComponent(slug)}`)
      .then((c) => {
        if (!cancelled) setCourse(c);
      })
      .catch((e) => {
        if (cancelled) return;
        if (e instanceof ApiError && e.status === 404) {
          router.replace('/courses');
        }
      });
    return () => {
      cancelled = true;
    };
  }, [slug, router]);

  return <CourseLiveContext.Provider value={course}>{children}</CourseLiveContext.Provider>;
}

function useLiveCourse(): CourseDetail {
  const c = useContext(CourseLiveContext);
  if (!c) {
    throw new Error('useLiveCourse must be used inside CourseDetailLiveProvider');
  }
  return c;
}

export function LiveAddOnsPicker() {
  const course = useLiveCourse();
  return <AddOnsPicker course={course} />;
}

export function LiveCourseCounsellorHint({ className }: { className?: string }) {
  return (
    <p className={className}>
      Need help choosing?{' '}
      <Link href="/contact" className="nex-link">
        Talk to our counsellor
      </Link>
      .
    </p>
  );
}
