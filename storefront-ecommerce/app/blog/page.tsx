import type { Metadata } from 'next';
import { Suspense } from 'react';
import { BlogIndexFullClient } from '@/components/BlogIndexFullClient';
import { getBlogCategories, getBlogPosts, getSiteSettings } from '@/lib/fetchers';
import { PageSkeleton } from '@/components/Skeletons';

export async function generateMetadata(): Promise<Metadata> {
  const s = await getSiteSettings();
  const name = s.brand.name || 'Our institute';
  const description =
    s.brand.tagline || 'Insights, exam tips and recent updates from our team.';
  return {
    title: 'Blog',
    description,
    alternates: { canonical: '/blog/' },
    openGraph: {
      siteName: name,
      title: `Blog · ${name}`,
      description,
      url: '/blog/',
      type: 'website',
      ...(s.brand.logo_url ? { images: [{ url: s.brand.logo_url }] } : {}),
    },
  };
}

export default async function BlogIndexPage() {
  const [list, categories, settings] = await Promise.all([
    getBlogPosts('per_page=24'),
    getBlogCategories(),
    getSiteSettings(),
  ]);

  return (
    <Suspense fallback={<PageSkeleton />}>
      <BlogIndexFullClient
        initialPosts={list.items}
        initialCategories={categories}
        settings={{ name: settings.brand.name, tagline: settings.brand.tagline }}
      />
    </Suspense>
  );
}
