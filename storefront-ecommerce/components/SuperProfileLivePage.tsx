'use client';

import { useEffect, useState } from 'react';
import { api, ApiError } from '@/lib/api';
import type { SiteSettings } from '@/lib/types';
import { SuperProfileContent } from '@/components/SuperProfileContent';

export function SuperProfileLivePage({ initial }: { initial: SiteSettings }) {
  const [settings, setSettings] = useState<SiteSettings>(initial);

  useEffect(() => {
    let cancelled = false;
    api
      .call<SiteSettings>('/site/settings')
      .then((s) => {
        if (!cancelled) setSettings(s);
      })
      .catch(() => {});
    return () => {
      cancelled = true;
    };
  }, []);

  // When admin turns it off, hide the page quickly without requiring rebuild.
  if (!settings.super_profile?.enabled) {
    return (
      <div className="container nex-section">
        <div className="nex-card p-8 text-center">
          <p className="text-nex-muted">This page is currently unavailable.</p>
        </div>
      </div>
    );
  }

  return <SuperProfileContent settings={settings} />;
}

