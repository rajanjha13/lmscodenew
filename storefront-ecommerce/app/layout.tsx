import type { Metadata, Viewport } from 'next';
import './globals.css';
import { SiteHeader } from '@/components/SiteHeader';
import { SiteFooter } from '@/components/SiteFooter';
import { FloatingRail } from '@/components/FloatingRail';
import { AnnouncementPopup } from '@/components/AnnouncementPopup';
import { BrandStyles } from '@/components/BrandStyles';
import { MarketingPixels } from '@/components/MarketingPixels';
import { LiveDocumentHead } from '@/components/LiveDocumentHead';
import { ScrollToTop } from '@/components/ScrollToTop';
import { getSiteSettings, resolveSiteBaseUrl } from '@/lib/fetchers';

export async function generateMetadata(): Promise<Metadata> {
  const s = await getSiteSettings();
  const base = (await resolveSiteBaseUrl()).replace(/\/$/, '');
  const metadataBase = base ? new URL(base) : undefined;
  const kw = s.brand.keywords?.split(',').map((x) => x.trim()).filter(Boolean) || [
    'online courses', 'coaching', 'education',
  ];
  const defaultTitle = s.brand.tagline?.trim()
    ? `${s.brand.name} — ${s.brand.tagline.trim()}`
    : `${s.brand.name} — Learn, grow and achieve`;
  const rawFav = (s.brand.favicon_url || '').trim();
  const isGoogleSafeFav = Boolean(rawFav) && !/\.webp(\?|$)/i.test(rawFav);
  return {
    ...(metadataBase ? { metadataBase } : {}),
    title: {
      default: defaultTitle,
      template: `%s · ${s.brand.name}`,
    },
    description:
      s.brand.tagline ||
      'Learning programs, experienced teachers and trusted student support.',
    keywords: kw,
    icons: isGoogleSafeFav
      ? {
          icon: [
            { url: '/favicon.ico', sizes: 'any' },
            { url: rawFav },
          ],
          shortcut: ['/favicon.ico'],
          apple: [{ url: rawFav }],
        }
      : {
          icon: [
            { url: '/favicon.ico', sizes: 'any' },
            { url: '/favicon-48x48.png', sizes: '48x48', type: 'image/png' },
            { url: '/favicon-96x96.png', sizes: '96x96', type: 'image/png' },
            { url: '/icon-192x192.png', sizes: '192x192', type: 'image/png' },
          ],
          shortcut: ['/favicon.ico'],
          apple: [{ url: '/apple-touch-icon.png', sizes: '180x180', type: 'image/png' }],
        },
    openGraph: {
      type: 'website',
      ...(base ? { url: base } : {}),
      siteName: s.brand.name,
      title: s.brand.name,
      description: s.brand.tagline,
      images: s.brand.logo_url ? [{ url: s.brand.logo_url }] : [],
    },
    twitter: {
      card: 'summary_large_image',
      title: s.brand.name,
      description: s.brand.tagline,
    },
    robots: process.env.NEXT_PUBLIC_NOINDEX === 'true'
      ? { index: false, follow: false, noarchive: true }
      : { index: true, follow: true },
  };
}

export const viewport: Viewport = {
  themeColor: '#01172e',
  width: 'device-width',
  initialScale: 1,
};

export default async function RootLayout({ children }: { children: React.ReactNode }) {
  const settings = await getSiteSettings();
  return (
    <html lang="en" data-site-mode={settings.storefront.mode === 'standard' ? 'standard' : 'commerce'}>
      <head>
        <BrandStyles settings={settings} />
        {/* Font Awesome 6 — drives admin-configured icon strings (fa-graduation-cap, fa-book, …) */}
        <link
          rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
          referrerPolicy="no-referrer"
        />
        {settings.seo?.google_verification ? (
          <meta name="google-site-verification" content={settings.seo.google_verification} />
        ) : null}
        <MarketingPixels settings={settings.marketing} position="head" />
      </head>
      <body className="min-h-screen flex flex-col relative overflow-x-clip">
        {/* Ambient background layer at z-0 (above body bg, below z-10 content) */}
        <div
          aria-hidden="true"
          className="pointer-events-none fixed inset-0 z-0 overflow-hidden"
        >
          <div className="nex-dot-grid absolute inset-0 opacity-75 [mask-image:radial-gradient(ellipse_at_top,black_40%,transparent_90%)]" />
          <div
            className="nex-ambient-orb absolute -top-24 -left-24 h-[28rem] w-[28rem] rounded-full blur-3xl opacity-[0.20]"
            style={{ background: 'radial-gradient(circle, var(--brand, #5b4ee8) 0%, transparent 70%)' }}
          />
          <div
            className="nex-ambient-orb absolute top-[32%] -right-24 h-[30rem] w-[30rem] rounded-full blur-3xl opacity-[0.16]"
            style={{
              background: 'radial-gradient(circle, var(--accent, #F59E0B) 0%, transparent 70%)',
              animationDelay: '-7s',
            }}
          />
          <div
            className="absolute -bottom-28 left-1/4 h-[26rem] w-[26rem] rounded-full blur-3xl opacity-[0.14]"
            style={{ background: 'radial-gradient(circle, var(--brand-grad-to, #7c5cff) 0%, transparent 70%)' }}
          />
          <div className="hidden md:block absolute top-24 right-[8%] h-64 w-64 rounded-full border-2 border-slate-900/[0.06]" />
          <div className="hidden md:block absolute top-36 right-[11%] h-40 w-40 rounded-full border border-dashed border-slate-900/[0.08]" />
          <div className="hidden lg:block absolute bottom-24 left-[6%] h-28 w-28 rotate-12 rounded-3xl border border-slate-900/[0.06]" />
        </div>
        <ScrollToTop />
        <LiveDocumentHead />
        <MarketingPixels settings={settings.marketing} position="body" />
        <div className="relative z-20">
          <SiteHeader settings={settings} />
        </div>
        <main className="flex-1 relative z-10">{children}</main>
        <div className="relative z-10">
          <SiteFooter settings={settings} />
        </div>
        <FloatingRail settings={settings} />
        <AnnouncementPopup initialPopup={settings.popup} />
      </body>
    </html>
  );
}
