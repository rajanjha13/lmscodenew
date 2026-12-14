'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import { fetchSiteSettingsLive } from '@/lib/livePublicData';
import type { PopupConfig } from '@/lib/types';

const STORAGE_KEY = 'nex_popup_dismissed_v1';

export function AnnouncementPopup({ initialPopup }: { initialPopup?: PopupConfig }) {
  const [popup, setPopup] = useState<PopupConfig | undefined>(initialPopup);
  const [open, setOpen] = useState(false);

  useEffect(() => {
    let cancelled = false;
    fetchSiteSettingsLive()
      .then((s) => {
        if (cancelled || !s?.popup) return;
        setPopup(s.popup);
      })
      .catch(() => {});
    return () => {
      cancelled = true;
    };
  }, []);

  useEffect(() => {
    if (!popup?.enabled) {
      setOpen(false);
      return;
    }
    const hasContent = Boolean(popup.image_url || popup.title?.trim() || popup.body?.trim());
    if (!hasContent) return;

    if (popup.once_per_session && typeof window !== 'undefined') {
      try {
        if (window.sessionStorage.getItem(STORAGE_KEY) === '1') return;
      } catch {
        /* ignore storage error */
      }
    }

    const timer = window.setTimeout(() => setOpen(true), 600);
    return () => window.clearTimeout(timer);
  }, [popup]);

  const close = () => {
    setOpen(false);
    if (popup?.once_per_session && typeof window !== 'undefined') {
      try {
        window.sessionStorage.setItem(STORAGE_KEY, '1');
      } catch {
        /* ignore */
      }
    }
  };

  useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') close();
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  });

  if (!open || !popup?.enabled) return null;

  const ctaHref = (popup.cta_href || '').trim();
  const ctaLabel = (popup.cta_label || '').trim();
  const isExternal = /^https?:\/\//i.test(ctaHref);

  return (
    <div
      className="fixed inset-0 z-[90] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
      role="dialog"
      aria-modal="true"
      aria-label={popup.title || 'Announcement'}
      onClick={close}
    >
      <div
        className="nex-step-in relative w-full max-w-md overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl"
        onClick={(e) => e.stopPropagation()}
      >
        <button
          type="button"
          onClick={close}
          aria-label="Close popup"
          className="absolute right-3 top-3 z-20 grid h-8 w-8 place-items-center rounded-full bg-slate-900/75 text-white shadow-md hover:bg-slate-900 transition-colors"
        >
          <i className="fa-solid fa-xmark text-sm" aria-hidden />
        </button>

        {popup.image_url ? (
          <div className="w-full overflow-hidden bg-slate-100">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img
              src={popup.image_url}
              alt={popup.title || 'Announcement'}
              className="block w-full h-auto max-h-72 object-cover"
            />
          </div>
        ) : null}

        {(popup.title || popup.body || (ctaLabel && ctaHref)) ? (
          <div className="p-5 sm:p-6 text-center space-y-3">
            {popup.title ? (
              <h2 className="font-display text-xl font-extrabold text-slate-900 leading-snug">
                {popup.title}
              </h2>
            ) : null}
            {popup.body ? (
              <p className="text-sm text-slate-600 leading-relaxed whitespace-pre-line">
                {popup.body}
              </p>
            ) : null}
            {ctaLabel && ctaHref ? (
              <div className="pt-1">
                {isExternal ? (
                  <a
                    href={ctaHref}
                    target="_blank"
                    rel="noopener noreferrer"
                    onClick={close}
                    className="inline-flex items-center justify-center gap-2 rounded-xl px-6 py-2.5 text-sm font-bold shadow-md transition-all hover:-translate-y-0.5"
                    style={{
                      background: 'linear-gradient(135deg, var(--brand, #5b4ee8), var(--brand-grad-to, #7c5cff))',
                      color: 'var(--brand-contrast, #ffffff)',
                    }}
                  >
                    {ctaLabel} →
                  </a>
                ) : (
                  <Link
                    href={ctaHref}
                    onClick={close}
                    className="inline-flex items-center justify-center gap-2 rounded-xl px-6 py-2.5 text-sm font-bold shadow-md transition-all hover:-translate-y-0.5"
                    style={{
                      background: 'linear-gradient(135deg, var(--brand, #5b4ee8), var(--brand-grad-to, #7c5cff))',
                      color: 'var(--brand-contrast, #ffffff)',
                    }}
                  >
                    {ctaLabel} →
                  </Link>
                )}
              </div>
            ) : null}
          </div>
        ) : null}
      </div>
    </div>
  );
}
