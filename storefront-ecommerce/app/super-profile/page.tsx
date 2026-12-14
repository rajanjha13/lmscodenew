import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { SuperProfileContent } from '@/components/SuperProfileContent';
import { SuperProfileLivePage } from '@/components/SuperProfileLivePage';
import { getSiteSettings } from '@/lib/fetchers';

export async function generateMetadata(): Promise<Metadata> {
  const s = await getSiteSettings();
  const sp = s.super_profile;
  if (!sp?.enabled) {
    return { title: 'Not found', robots: { index: false, follow: false } };
  }
  const rawTitle = sp.page_title?.trim();
  const navLabel = (sp.nav_label || 'Super Profile').trim();
  const ogTitle = rawTitle || `${navLabel} · ${s.brand.name}`;
  const description = (
    sp.bio_line ||
    sp.hero.subtitle ||
    s.brand.tagline ||
    ''
  ).slice(0, 160);
  return {
    title: rawTitle ? { absolute: rawTitle } : navLabel,
    description: description || undefined,
    alternates: { canonical: '/super-profile/' },
    openGraph: {
      title: ogTitle,
      description: description || undefined,
      url: '/super-profile/',
      siteName: s.brand.name,
      type: 'website',
      ...(s.brand.logo_url ? { images: [{ url: s.brand.logo_url }] } : {}),
    },
  };
}

export default async function SuperProfilePage() {
  const settings = await getSiteSettings();
  if (!settings.super_profile?.enabled) {
    notFound();
  }
  return <SuperProfileLivePage initial={settings} />;
}
