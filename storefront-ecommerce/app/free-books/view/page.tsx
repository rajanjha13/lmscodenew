import { Suspense } from 'react';
import type { Metadata } from 'next';
import { LibraryCourseViewClient } from '@/components/LibraryCourseViewClient';
import { DetailPageSkeleton } from '@/components/Skeletons';

export const metadata: Metadata = {
  title: 'E-Library course',
};

export default function FreeBooksViewPage() {
  return (
    <Suspense
      fallback={<DetailPageSkeleton />}
    >
      <LibraryCourseViewClient />
    </Suspense>
  );
}
