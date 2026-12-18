import type { Metadata } from 'next';
import { getSiteSettings } from '@/lib/fetchers';
import { ContactPageClient } from '@/components/ContactPageClient';

export async function generateMetadata(): Promise<Metadata> {
  const s = await getSiteSettings();
  const name = s.brand.name || 'our team';
  const description = `Reach ${name} via phone, email or WhatsApp.`;
  return {
    title: 'Contact us',
    description,
    alternates: { canonical: '/contact/' },
    openGraph: {
      type: 'website',
      siteName: s.brand.name || undefined,
      title: `Contact us · ${name}`,
      description,
      url: '/contact/',
      ...(s.brand.logo_url ? { images: [{ url: s.brand.logo_url }] } : {}),
    },
  };
}

export default async function ContactPage() {
  const s = await getSiteSettings();
  return <ContactPageClient initialSettings={s} />;
}
