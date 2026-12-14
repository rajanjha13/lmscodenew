import type { Metadata } from 'next';
import { getSiteSettings } from '@/lib/fetchers';
import { Illustration } from '@/components/Illustration';
import { ContactFormClient } from '@/components/ContactFormClient';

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
  return (
    <>
      <section className="bg-white border-b border-nex-line">
        <div className="container py-8 md:py-10 grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
          <div className="max-w-xl">
            <span className="nex-badge">Talk to us</span>
            <h1 className="mt-3 font-display text-3xl md:text-4xl font-bold">We&apos;re here to help</h1>
            <p className="mt-3 text-nex-muted">
              Have a question about a course, a bulk order or your existing account? Pick whichever channel
              works for you — our team replies during business hours.
            </p>
          </div>
          <Illustration name="support" className="hidden sm:block w-full max-w-[220px] md:max-w-md mx-auto h-auto" />
        </div>
      </section>

      <section className="container py-8 md:py-12 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div className="lg:col-span-7 min-w-0">
          <ContactFormClient
            whatsapp={s.contact.whatsapp || s.contact.phone}
            email={s.contact.email}
            brandName={s.brand.name}
          />
        </div>
        <div className="lg:col-span-5 grid grid-cols-1 gap-4 min-w-0">
          <div className="nex-card p-5">
            <h3 className="font-semibold text-slate-900">Phone</h3>
            {s.contact.phone ? (
              <a href={`tel:${s.contact.phone}`} className="mt-1.5 block text-xl sm:text-2xl font-bold text-nex-brand break-all">{s.contact.phone}</a>
            ) : <p className="text-nex-muted">Coming soon.</p>}
            <p className="text-xs sm:text-sm text-nex-muted mt-1">Mon–Sat · 10am – 7pm IST</p>
          </div>
          <div className="nex-card p-5">
            <h3 className="font-semibold text-slate-900">Email</h3>
            {s.contact.email ? (
              <a href={`mailto:${s.contact.email}`} className="mt-1.5 block text-base sm:text-lg font-semibold text-nex-brand break-all">{s.contact.email}</a>
            ) : <p className="text-nex-muted">Coming soon.</p>}
            <p className="text-xs sm:text-sm text-nex-muted mt-1">We reply within 24 hours.</p>
          </div>
          <div className="nex-card p-5">
            <h3 className="font-semibold text-slate-900">WhatsApp</h3>
            {s.contact.whatsapp ? (
              <a
                href={`https://wa.me/${s.contact.whatsapp.replace(/[^0-9]/g, '')}`}
                target="_blank"
                rel="noopener noreferrer"
                className="mt-2 inline-flex nex-btn-primary w-full sm:w-auto"
              >
                Chat on WhatsApp
              </a>
            ) : <p className="text-nex-muted">Coming soon.</p>}
            <p className="text-xs sm:text-sm text-nex-muted mt-2">Quickest channel for course-fit questions.</p>
          </div>
        </div>
      </section>

      {s.contact.address ? (
        <section className="bg-white border-t border-nex-line">
          <div className="container py-12 max-w-3xl">
            <h2 className="nex-section-title">Visit us</h2>
            <p className="nex-section-subtitle">{s.contact.address}</p>
          </div>
        </section>
      ) : null}
    </>
  );
}
