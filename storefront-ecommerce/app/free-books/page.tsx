import type { Metadata } from 'next';
import { FreeBooksListingClient } from '@/components/FreeBooksListingClient';
import { getSiteSettings } from '@/lib/fetchers';

export async function generateMetadata(): Promise<Metadata> {
  const s = await getSiteSettings();
  const name = s.brand.name || 'Our institute';
  const description =
    'Free PDF notes, syllabi and previous year questions — organised by course and semester.';
  return {
    title: 'E-Library',
    description,
    alternates: { canonical: '/free-books/' },
    openGraph: {
      type: 'website',
      siteName: name,
      title: `E-Library · ${name}`,
      description,
      url: '/free-books/',
      ...(s.brand.logo_url ? { images: [{ url: s.brand.logo_url }] } : {}),
    },
  };
}

/**
 * The listing page renders an empty-shell at build time and
 * FreeBooksListingClient fetches the live course list client-side,
 * so any courses added from the admin panel appear instantly.
 */
export default function FreeBooksPage() {
  return (
    <>
      <section className="bg-white border-b border-nex-line">
        <div className="container py-10 max-w-3xl flex items-center gap-5">
          <span
            aria-hidden
            className="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-nex-brand/10 text-nex-brand"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              width="30"
              height="30"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              strokeWidth="1.7"
              strokeLinecap="round"
              strokeLinejoin="round"
            >
              <path d="M3 5.5A1.5 1.5 0 0 1 4.5 4H10a2 2 0 0 1 2 2v13" />
              <path d="M21 5.5A1.5 1.5 0 0 0 19.5 4H14a2 2 0 0 0-2 2v13" />
              <path d="M3 5.5V18a1 1 0 0 0 1 1h7" />
              <path d="M21 5.5V18a1 1 0 0 1-1 1h-7" />
            </svg>
          </span>
          <div>
            <span className="nex-badge">E-Library</span>
            <h1 className="mt-2 font-display text-3xl md:text-4xl font-bold">Choose Course</h1>
          </div>
        </div>
      </section>

      <section className="container nex-section">
        <FreeBooksListingClient initialCourses={[]} />
      </section>
    </>
  );
}
