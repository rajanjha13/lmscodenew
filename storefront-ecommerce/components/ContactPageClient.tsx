'use client';

import { useEffect, useState } from 'react';
import { fetchSiteSettingsLive } from '@/lib/livePublicData';
import { Illustration } from '@/components/Illustration';
import { ContactFormClient } from '@/components/ContactFormClient';
import type { SiteSettings } from '@/lib/types';

export function ContactPageClient({ initialSettings }: { initialSettings: SiteSettings }) {
  const [settings, setSettings] = useState(initialSettings);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      const s = await fetchSiteSettingsLive();
      if (!cancelled && s) setSettings(s);
    })();
    return () => {
      cancelled = true;
    };
  }, []);

  const cp = settings.pages?.contact;
  const badge = cp?.badge?.trim() || 'Talk to us';
  const heading = cp?.heading?.trim() || "We're here to help";
  const subheading =
    cp?.subheading?.trim() ||
    'Have a question about a course, a bulk order or your existing account? Pick whichever channel works for you — our team replies during business hours.';
  const hours = cp?.hours?.trim() || settings.contact.hours?.trim() || 'Mon–Sat · 10am – 7pm IST';
  const visitHeading = cp?.visit_heading?.trim() || 'Visit us';

  return (
    <>
      <section className="bg-white border-b border-nex-line">
        <div className="container py-8 md:py-10 grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
          <div className="max-w-xl">
            <span className="nex-badge">{badge}</span>
            <h1 className="mt-3 font-display text-3xl md:text-4xl font-bold">{heading}</h1>
            <p className="mt-3 text-nex-muted whitespace-pre-line">{subheading}</p>
          </div>
          <Illustration name="support" className="hidden sm:block w-full max-w-[220px] md:max-w-md mx-auto h-auto" />
        </div>
      </section>

      <section className="container py-8 md:py-12 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div className="lg:col-span-7 min-w-0">
          <ContactFormClient
            whatsapp={settings.contact.whatsapp || settings.contact.phone}
            email={settings.contact.email}
            brandName={settings.brand.name}
          />
        </div>
        <div className="lg:col-span-5 grid grid-cols-1 gap-4 min-w-0">
          <div className="nex-card p-5">
            <h3 className="font-semibold text-slate-900">Phone</h3>
            {settings.contact.phone ? (
              <a href={`tel:${settings.contact.phone}`} className="mt-1.5 block text-xl sm:text-2xl font-bold text-nex-brand break-all">
                {settings.contact.phone}
              </a>
            ) : (
              <p className="text-nex-muted">Coming soon.</p>
            )}
            <p className="text-xs sm:text-sm text-nex-muted mt-1">{hours}</p>
          </div>
          <div className="nex-card p-5">
            <h3 className="font-semibold text-slate-900">Email</h3>
            {settings.contact.email ? (
              <a href={`mailto:${settings.contact.email}`} className="mt-1.5 block text-base sm:text-lg font-semibold text-nex-brand break-all">
                {settings.contact.email}
              </a>
            ) : (
              <p className="text-nex-muted">Coming soon.</p>
            )}
            <p className="text-xs sm:text-sm text-nex-muted mt-1">We reply within 24 hours.</p>
          </div>
          <div className="nex-card p-5">
            <h3 className="font-semibold text-slate-900">WhatsApp</h3>
            {settings.contact.whatsapp ? (
              <a
                href={`https://wa.me/${settings.contact.whatsapp.replace(/[^0-9]/g, '')}`}
                target="_blank"
                rel="noopener noreferrer"
                className="mt-2 inline-flex nex-btn-primary w-full sm:w-auto"
              >
                Chat on WhatsApp
              </a>
            ) : (
              <p className="text-nex-muted">Coming soon.</p>
            )}
            <p className="text-xs sm:text-sm text-nex-muted mt-2">Quickest channel for course-fit questions.</p>
          </div>
        </div>
      </section>

      {settings.contact.address ? (
        <section className="bg-white border-t border-nex-line">
          <div className="container py-12 max-w-3xl">
            <h2 className="nex-section-title">{visitHeading}</h2>
            <p className="nex-section-subtitle whitespace-pre-line">{settings.contact.address}</p>
          </div>
        </section>
      ) : null}
    </>
  );
}
