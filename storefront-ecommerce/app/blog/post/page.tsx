import { Suspense } from 'react';
import type { Metadata } from 'next';
import { BlogPostViewClient } from '@/components/BlogPostViewClient';
import { ArticleSkeleton } from '@/components/Skeletons';

export async function generateMetadata(): Promise<Metadata> {
  return {
    title: 'Blog Post',
    description: 'Read the latest post from our blog.',
  };
}

export default function BlogPostQueryPage() {
  return (
    <Suspense fallback={<ArticleSkeleton />}>
      <BlogPostViewClient />
    </Suspense>
  );
}
