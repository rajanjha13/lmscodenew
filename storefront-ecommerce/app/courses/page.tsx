import type { Metadata } from 'next';
import { Suspense } from 'react';
import { CoursesCatalogClient } from '@/components/CoursesCatalogClient';
import { CourseGrid } from '@/components/CourseGrid';
import { getCategories, getCourses, getSiteSettings } from '@/lib/fetchers';

export const revalidate = 300;

export async function generateMetadata(): Promise<Metadata> {
  const s = await getSiteSettings();
  const name = s.brand.name || 'Our institute';
  const description =
    'Explore live online and recorded coaching for BCom, BSc, CCF, CMA, CA Foundation and Class 11/12.';
  return {
    title: 'Courses',
    description,
    alternates: { canonical: '/courses/' },
    openGraph: {
      type: 'website',
      siteName: name,
      title: `Courses · ${name}`,
      description,
      url: '/courses/',
      ...(s.brand.logo_url ? { images: [{ url: s.brand.logo_url }] } : {}),
    },
  };
}

export default async function CoursesPage() {
  const [{ items, meta }, cats] = await Promise.all([
    getCourses('per_page=120&sort=newest'),
    getCategories(),
  ]);

  return (
    <>
      <section className="bg-white border-b border-nex-line">
        <div className="container py-8 md:py-10">
          <h1 className="font-display text-3xl md:text-4xl font-bold">All courses</h1>
        </div>
      </section>

      <Suspense
        fallback={
          <CourseGrid
            title=""
            variant="catalog"
            courses={items}
            emptyHint="No published courses yet — visit again soon."
          />
        }
      >
        <CoursesCatalogClient categories={cats} initialItems={items} initialMeta={meta} />
      </Suspense>
    </>
  );
}
