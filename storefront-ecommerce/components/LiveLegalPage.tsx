'use client';

import type { ReactNode } from 'react';
import { useEffect, useState } from 'react';
import { fetchSiteSettingsLive } from '@/lib/livePublicData';
import { LegalPage } from '@/components/LegalPage';
import type { SiteSettings } from '@/lib/types';

interface Props {
  initialSettings: SiteSettings;
  pageKey: 'privacy' | 'terms' | 'refund';
  badge?: string;
  defaultTitle: string;
  defaultUpdated: string;
  children: ReactNode;
}

export function LiveLegalPage({
  initialSettings,
  pageKey,
  badge = 'Legal',
  defaultTitle,
  defaultUpdated,
  children,
}: Props) {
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

  const page = settings.pages?.[pageKey];
  const title = page?.title?.trim() || defaultTitle;
  const updated = page?.updated?.trim() || defaultUpdated;
  const content = page?.content?.trim() || '';
  const isHtml = /<[a-z][\s\S]*>/i.test(content);

  return (
    <LegalPage badge={badge} title={title} updated={updated}>
      {content ? (
        isHtml ? (
          <div
            className="[&>h2]:mt-8 [&>h2]:font-semibold [&>h2]:text-lg [&>p]:text-nex-muted [&>p]:mt-2 [&>ul]:list-disc [&>ul]:pl-5 [&>ul>li]:text-nex-muted"
            dangerouslySetInnerHTML={{ __html: content }}
          />
        ) : (
          <div className="whitespace-pre-line text-nex-muted leading-relaxed">{content}</div>
        )
      ) : (
        children
      )}
    </LegalPage>
  );
}
