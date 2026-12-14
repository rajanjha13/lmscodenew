import { Suspense } from 'react';
import type { Metadata } from 'next';
import { BlogPostViewClient } from '@/components/BlogPostViewClient';
import { ArticleSkeleton } from '@/components/Skeletons';

export const metadata: Metadata = {
  title: 'Blog article',
};

export default function BlogViewPage() {
  return (
    <Suspense
      fallback={<ArticleSkeleton />}
    >
      <BlogPostViewClient />
    </Suspense>
  );
}
