'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { fetchSiteSettingsLive } from '@/lib/livePublicData';
import type { SiteSettings } from '@/lib/types';

type ButtonConfig = SiteSettings['home_copy']['cta_primary'];

export function HeroButtons({
  primary: initialPrimary,
  secondary: initialSecondary,
  lmsPortalUrl: initialPortalUrl = '',
}: {
  primary: ButtonConfig;
  secondary: ButtonConfig;
  lmsPortalUrl?: string;
}) {
  const [primary, setPrimary] = useState(initialPrimary);
  const [secondary, setSecondary] = useState(initialSecondary);
  const [portalUrl, setPortalUrl] = useState(initialPortalUrl);

  useEffect(() => {
    let cancelled = false;
    fetchSiteSettingsLive().then((settings) => {
      if (cancelled || !settings?.home_copy) return;
      setPrimary(settings.home_copy.cta_primary);
      setSecondary(settings.home_copy.cta_secondary);
      if (settings.storefront?.lms_portal_url) setPortalUrl(settings.storefront.lms_portal_url);
    });
    return () => {
      cancelled = true;
    };
  }, []);

  if (primary.enabled === false && secondary.enabled === false) return null;

  return (
    <>
      {/* Commerce mode CTAs */}
      <div data-commerce-only className="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5 sm:gap-3 w-full sm:w-auto">
        {primary.enabled !== false ? (
          <Link
            href={primary.href}
            className="inline-flex items-center justify-center gap-2 rounded-xl px-4 sm:px-6 py-2.5 sm:py-3 text-xs sm:text-sm font-bold shadow-md transition-all hover:-translate-y-0.5 hover:shadow-lg"
            style={{
              background: 'linear-gradient(135deg, var(--brand, #5b4ee8), var(--brand-grad-to, #7c5cff))',
              color: 'var(--brand-contrast, #ffffff)',
            }}
          >
            <i className="fa-solid fa-graduation-cap text-xs" aria-hidden />
            <span className="truncate">{primary.label}</span>
            <span aria-hidden>→</span>
          </Link>
        ) : null}
        {secondary.enabled !== false ? (
          <Link
            href={secondary.href}
            className="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 sm:px-6 py-2.5 sm:py-3 text-xs sm:text-sm font-bold text-slate-800 shadow-xs transition-all hover:-translate-y-0.5 hover:border-nex-brand/50 hover:text-nex-brand hover:shadow-sm"
          >
            <i className="fa-solid fa-book-open text-xs text-nex-brand" aria-hidden />
            <span className="truncate">{secondary.label}</span>
          </Link>
        ) : null}
      </div>

      {/* Non-ecommerce (standard institute site) CTAs */}
      <div data-standard-only className="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5 sm:gap-3 w-full sm:w-auto">
        <Link
          href="/contact"
          className="inline-flex items-center justify-center gap-2 rounded-xl px-4 sm:px-6 py-2.5 sm:py-3 text-xs sm:text-sm font-bold shadow-md transition-all hover:-translate-y-0.5 hover:shadow-lg"
          style={{
            background: 'linear-gradient(135deg, var(--brand, #5b4ee8), var(--brand-grad-to, #7c5cff))',
            color: 'var(--brand-contrast, #ffffff)',
          }}
        >
          <i className="fa-solid fa-paper-plane text-xs" aria-hidden />
          <span>Enquire Now</span>
          <span aria-hidden>→</span>
        </Link>
        {portalUrl ? (
          <a
            href={portalUrl}
            className="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 sm:px-6 py-2.5 sm:py-3 text-xs sm:text-sm font-bold text-slate-800 shadow-xs transition-all hover:-translate-y-0.5 hover:border-nex-brand/50 hover:text-nex-brand hover:shadow-sm"
          >
            <i className="fa-solid fa-user-graduate text-xs text-nex-brand" aria-hidden />
            <span>Student Portal</span>
          </a>
        ) : (
          <Link
            href="/about"
            className="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 sm:px-6 py-2.5 sm:py-3 text-xs sm:text-sm font-bold text-slate-800 shadow-xs transition-all hover:-translate-y-0.5 hover:border-nex-brand/50 hover:text-nex-brand hover:shadow-sm"
          >
            <i className="fa-solid fa-circle-info text-xs text-nex-brand" aria-hidden />
            <span>About Us</span>
          </Link>
        )}
      </div>
    </>
  );
}
