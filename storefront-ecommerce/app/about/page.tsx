import type { Metadata } from 'next';
import { AboutPageClient } from '@/components/AboutPageClient';
import { getAchievements, getSiteSettings } from '@/lib/fetchers';

export async function generateMetadata(): Promise<Metadata> {
  const s = await getSiteSettings();
  const name = s.brand.name || 'Us';
  const description =
    s.brand.tagline ||
    `Our story, mission and team — learn more about ${name}.`;
  return {
    /* Short segment + root template → "About us · {brand}" so tab title tracks brand edits live. */
    title: 'About us',
    description,
    alternates: { canonical: '/about/' },
    openGraph: {
      type: 'website',
      siteName: name,
      title: `About us · ${name}`,
      description,
      url: '/about/',
      ...(s.brand.logo_url ? { images: [{ url: s.brand.logo_url }] } : {}),
    },
  };
}

export default async function AboutPage() {
  const [s, a] = await Promise.all([getSiteSettings(), getAchievements()]);
  return <AboutPageClient initialSettings={s} initialAchievements={a} />;
}
