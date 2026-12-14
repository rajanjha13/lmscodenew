'use client';

import { useEffect, useState } from 'react';
import { HomeFAQ } from '@/components/HomeFAQ';
import { fetchSiteSettingsLive } from '@/lib/livePublicData';
import type { SiteSettings } from '@/lib/types';

type FaqBlock = NonNullable<SiteSettings['home_copy']['faq']>;

/**
 * FAQ accordion for the home page — refetches `/site/settings` after load so
 * Website Builder edits apply on static hosting without rebuilding the export.
 * (The FAQPage JSON-LD in page.tsx remains the build-time snapshot for crawlers.)
 */
export function LiveHomeFAQ({ initialFaq }: { initialFaq?: FaqBlock }) {
  const [faq, setFaq] = useState<FaqBlock | undefined>(
    initialFaq?.items?.length ? initialFaq : undefined,
  );

  useEffect(() => {
    let cancelled = false;
    fetchSiteSettingsLive().then((s) => {
      if (cancelled || !s?.home_copy?.faq) return;
      const next = s.home_copy.faq;
      if (next?.items?.length) setFaq(next);
      else setFaq(undefined);
    });
    return () => {
      cancelled = true;
    };
  }, []);

  if (!faq?.items?.length) return null;

  return <HomeFAQ key={faq.items.map((i) => i.question).join('|')} faq={faq} />;
}
