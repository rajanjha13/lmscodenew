import type { Metadata } from 'next';
import { Suspense } from 'react';
import { CourseDetailQueryPage } from '@/components/CourseDetailQueryPage';
import { DetailPageSkeleton } from '@/components/Skeletons';

export const metadata: Metadata = {
  title: 'Course',
};

export default function CourseQueryPage() {
  return (
    <Suspense
      fallback={<DetailPageSkeleton />}
    >
      <CourseDetailQueryPage />
    </Suspense>
  );
}

