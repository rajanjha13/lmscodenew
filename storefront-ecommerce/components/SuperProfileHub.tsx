'use client';

import Link from 'next/link';
import { useCallback, useEffect, useState } from 'react';
import type { SuperProfileBlock } from '@/lib/types';

const STORAGE_KEY = 'nexedu-super-profile-theme';

function isExternal(href: string): boolean {
  return /^https?:\/\//i.test(href);
}

interface Props {
  sp: SuperProfileBlock;
  brandName: string;
}

export function SuperProfileHub({ sp, brandName }: Props) {
  const allowToggle = sp.allow_light_mode !== false;
  const defaultTheme = sp.theme_default === 'light' ? 'light' : 'dark';
  const [mode, setMode] = useState<'dark' | 'light'>(defaultTheme);

  useEffect(() => {
    if (!allowToggle) {
      setMode(defaultTheme);
      return;
    }
    try {
      const stored = localStorage.getItem(STORAGE_KEY);
      if (stored === 'dark' || stored === 'light') {
        setMode(stored);
      }
    } catch {
      /* ignore */
    }
  }, [allowToggle, defaultTheme]);

  const setTheme = useCallback((next: 'dark' | 'light') => {
    setMode(next);
    if (!allowToggle) return;
    try {
      localStorage.setItem(STORAGE_KEY, next);
    } catch {
      /* ignore */
    }
  }, [allowToggle]);

  const sharePage = async () => {
    const url = typeof window !== 'undefined' ? window.location.href : '';
    try {
      if (navigator.share) {
        await navigator.share({
          title: sp.hero.title || brandName,
          text: sp.bio_line || sp.hero.subtitle || '',
          url,
        });
      } else if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(url);
        alert('Link copied to clipboard');
      }
    } catch {
      /* dismissed or unsupported */
    }
  };

  const isDark = mode === 'dark';
  const shell = isDark
    ? 'min-h-[calc(100vh-4rem)] bg-[#0a0e14] text-white'
    : 'min-h-[calc(100vh-4rem)] bg-slate-50 text-slate-900';
  const cardBase = isDark
    ? 'rounded-2xl border border-white/10 bg-white/[0.06] shadow-[0_0_0_1px_rgba(255,255,255,0.04)]'
    : 'rounded-2xl border border-slate-200 bg-white shadow-sm';
  const muted = isDark ? 'text-slate-400' : 'text-slate-500';
  const linkRow = isDark
    ? 'rounded-2xl border border-white/10 bg-white/[0.06] hover:bg-white/[0.1]'
    : 'rounded-2xl border border-slate-200 bg-white hover:border-slate-300';
  const iconTile = isDark
    ? 'flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-lg'
    : 'flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-lg text-slate-700';

  return (
    <div className={shell}>
      <div className="relative mx-auto max-w-md px-4 pb-16 pt-8 md:pt-12">
        <div className="absolute right-0 top-2 flex gap-2 md:right-1">
          {allowToggle ? (
            <button
              type="button"
              onClick={() => setTheme(mode === 'dark' ? 'light' : 'dark')}
              className={
                isDark
                  ? 'flex h-10 w-10 items-center justify-center rounded-full border border-white/15 bg-white/5 text-amber-300 hover:bg-white/10'
                  : 'flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-amber-500 shadow-sm hover:bg-slate-50'
              }
              aria-label={mode === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'}
            >
              <i className={mode === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon'} aria-hidden />
            </button>
          ) : null}
          <button
            type="button"
            onClick={() => void sharePage()}
            className={
              isDark
                ? 'flex h-10 w-10 items-center justify-center rounded-full border border-white/15 bg-white/5 text-white hover:bg-white/10'
                : 'flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-sm hover:bg-slate-50'
            }
            aria-label="Share this page"
          >
            <i className="fa-solid fa-share-nodes" aria-hidden />
          </button>
        </div>

        <div className="flex flex-col items-center text-center">
          <div
            className="relative mb-5"
            style={{
              filter: sp.hero.image_url ? 'drop-shadow(0 0 20px rgba(56, 189, 248, 0.35))' : undefined,
            }}
          >
            {sp.hero.image_url ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img
                src={sp.hero.image_url}
                alt=""
                className="h-28 w-28 rounded-full object-cover ring-4 ring-cyan-400/25 md:h-32 md:w-32"
              />
            ) : (
              <div
                className={
                  isDark
                    ? 'flex h-28 w-28 items-center justify-center rounded-full border border-white/15 bg-white/5 text-4xl text-cyan-300/80 md:h-32 md:w-32'
                    : 'flex h-28 w-28 items-center justify-center rounded-full border border-slate-200 bg-slate-100 text-4xl text-slate-400 md:h-32 md:w-32'
                }
              >
                <i className="fa-solid fa-user" aria-hidden />
              </div>
            )}
          </div>

          <h1 className="font-display text-2xl font-bold tracking-tight md:text-[1.75rem]">{sp.hero.title}</h1>
          {sp.handle ? (
            <p className={`mt-1 text-sm font-medium ${isDark ? 'text-sky-400' : 'text-sky-600'}`}>{sp.handle}</p>
          ) : null}
          {sp.bio_line ? (
            <p className={`mt-2 text-[11px] font-semibold uppercase tracking-[0.14em] ${muted}`}>{sp.bio_line}</p>
          ) : null}
          {!sp.bio_line && sp.hero.subtitle ? (
            <p className={`mt-3 max-w-sm text-sm leading-relaxed ${muted}`}>{sp.hero.subtitle}</p>
          ) : null}

          {(sp.metrics?.length ?? 0) > 0 ? (
            <div className="mt-8 grid w-full grid-cols-2 gap-3">
              {sp.metrics!.slice(0, 2).map((m, i) => (
                <div key={i} className={`${cardBase} px-3 py-4 text-center`}>
                  <div className="mb-2 flex justify-center text-xl" style={{ color: m.accent }}>
                    <i className={m.icon || 'fa-solid fa-chart-simple'} aria-hidden />
                  </div>
                  <p className="text-xl font-bold leading-tight" style={{ color: m.accent }}>
                    {m.value}
                  </p>
                  <p className={`mt-1 text-[10px] font-bold uppercase tracking-wider ${muted}`}>{m.label}</p>
                </div>
              ))}
            </div>
          ) : null}

          {sp.feature?.value ? (
            <div className={`${cardBase} mt-4 flex w-full items-center gap-4 px-4 py-4 text-left`}>
              <div
                className="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl text-white"
                style={{
                  background: `linear-gradient(135deg, ${sp.feature.accent}, ${sp.feature.accent}cc)`,
                  boxShadow: `0 0 24px ${sp.feature.accent}55`,
                }}
              >
                <i className={`text-xl ${sp.feature.icon}`} aria-hidden />
              </div>
              <div className="min-w-0">
                <p className="text-xl font-bold leading-tight">{sp.feature.value}</p>
                <p className={`mt-0.5 text-[11px] font-bold uppercase tracking-wider ${muted}`}>{sp.feature.label}</p>
              </div>
            </div>
          ) : null}
        </div>

        <ul className="mt-8 space-y-3">
          {sp.links.map((link, i) => {
            const ext = isExternal(link.href);
            const stripe = link.accent?.trim();
            return (
              <li key={`${link.href}-${i}`}>
                <a
                  href={link.href}
                  {...(ext ? { target: '_blank', rel: 'noopener noreferrer' } : {})}
                  className={`flex w-full items-center gap-3 px-4 py-3.5 transition ${linkRow}`}
                  style={stripe ? { borderLeftWidth: '4px', borderLeftColor: stripe } : undefined}
                >
                  <span className={iconTile} style={stripe ? { color: stripe } : undefined}>
                    <i className={link.icon || 'fa-solid fa-link'} aria-hidden />
                  </span>
                  <div className="min-w-0 flex-1 text-left">
                    <span className="block font-semibold leading-snug">{link.label}</span>
                    {link.description ? (
                      <span className={`mt-0.5 block text-sm ${muted}`}>{link.description}</span>
                    ) : null}
                  </div>
                  <span className={`shrink-0 text-lg ${muted}`} aria-hidden>
                    ›
                  </span>
                </a>
              </li>
            );
          })}
        </ul>

        {sp.footer_badge?.trim() ? (
          <div className="mt-10 flex justify-center">
            <span
              className={
                isDark
                  ? 'inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-4 py-2 text-[10px] font-bold uppercase tracking-wider text-white/90'
                  : 'inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-[10px] font-bold uppercase tracking-wider text-slate-700 shadow-sm'
              }
            >
              <i className="fa-solid fa-shield-heart text-emerald-400" aria-hidden />
              {sp.footer_badge.trim()}
            </span>
          </div>
        ) : null}

        {sp.footer_note ? (
          <p className={`mx-auto mt-8 max-w-sm text-center text-sm leading-relaxed ${muted}`}>{sp.footer_note}</p>
        ) : null}

        <div className="mt-10 flex flex-wrap items-center justify-center gap-2 text-xs">
          <Link
            href="/"
            className={
              isDark
                ? 'font-semibold text-sky-400/90 hover:underline'
                : 'font-semibold text-sky-700 hover:underline'
            }
          >
            ← {brandName || 'Home'}
          </Link>
          <span className={muted} aria-hidden>
            ·
          </span>
          <Link
            href="/courses"
            className={
              isDark
                ? 'font-semibold text-sky-400/90 hover:underline'
                : 'font-semibold text-sky-700 hover:underline'
            }
          >
            Courses
          </Link>
        </div>
      </div>
    </div>
  );
}
