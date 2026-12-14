'use client';

import { useEffect, useState } from 'react';
import { fetchSiteSettingsLive } from '@/lib/livePublicData';
import type { SiteSettings } from '@/lib/types';
import { SocialIcons } from '@/components/SocialIcons';

const ITEM_CLASS =
  'inline-flex h-10 w-10 items-center justify-center rounded-full border border-nex-line/80 bg-white/80 text-nex-muted shadow-sm transition-colors hover:text-white hover:bg-nex-brand hover:border-nex-brand';

export function HeroSocialIcons({
  initialSocial,
}: {
  initialSocial: SiteSettings['contact']['social'];
}) {
  const [social, setSocial] = useState(initialSocial);

  useEffect(() => {
    let cancelled = false;
    fetchSiteSettingsLive().then((s) => {
      if (!cancelled && s?.contact?.social) setSocial(s.contact.social);
    });
    return () => {
      cancelled = true;
    };
  }, []);

  return <SocialIcons social={social} className="mt-6" itemClassName={ITEM_CLASS} />;
}
