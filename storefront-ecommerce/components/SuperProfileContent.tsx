'use client';

import Link from 'next/link';
import type { SiteSettings } from '@/lib/types';
import { SuperProfileHub } from '@/components/SuperProfileHub';

function isExternal(href: string): boolean {
  return /^https?:\/\//i.test(href);
}

/**
 * Public “link in bio” page — content from LMS Website Builder → Super Profile.
 */
export function SuperProfileContent({ settings }: { settings: SiteSettings }) {
  const sp = settings.super_profile;
  if (!sp?.enabled) return null;

  const layout = sp.layout === 'promo' ? 'promo' : 'hub';
  if (layout === 'hub') {
    return <SuperProfileHub sp={sp} brandName={settings.brand.name} />;
  }

  return <SuperProfilePromoLayout settings={settings} sp={sp} />;
}

function SuperProfilePromoLayout({
  settings,
  sp,
}: {
  settings: SiteSettings;
  sp: NonNullable<SiteSettings['super_profile']>;
}) {
  const { hero, links, footer_note } = sp;

  return (
    <div className="min-h-[70vh]">
      <section className="dark-section relative overflow-hidden">
        <div
          className="pointer-events-none absolute inset-0 opacity-[0.12]"
          style={{
            background:
              'radial-gradient(circle at 20% 20%, var(--brand) 0%, transparent 45%), radial-gradient(circle at 80% 10%, var(--accent) 0%, transparent 40%), radial-gradient(circle at 50% 80%, var(--brand-grad-to) 0%, transparent 35%)',
          }}
        />
        <HeroDecoration className="pointer-events-none absolute -right-8 top-6 hidden h-48 w-48 text-white/10 md:block lg:right-12 lg:top-10 lg:h-64 lg:w-64" />

        <div className="container relative py-10 md:py-14 lg:py-16">
          <div className="grid items-center gap-10 lg:grid-cols-2 lg:gap-14">
            <div>
              <p className="mb-3 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-white/80">
                <span className="h-1.5 w-1.5 rounded-full bg-[var(--brand)]" aria-hidden />
                {settings.brand.name}
              </p>
              <h1 className="text-3xl font-extrabold tracking-tight text-white md:text-4xl lg:text-[2.75rem] lg:leading-[1.1]">
                {hero.title}
              </h1>
              {hero.subtitle ? (
                <p className="mt-4 max-w-xl text-base leading-relaxed text-white/75 md:text-lg">{hero.subtitle}</p>
              ) : null}
              <div className="mt-8 flex flex-wrap gap-3">
                <Link
                  href="/"
                  className="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/15"
                >
                  ← Back to home
                </Link>
                <Link
                  href="/courses"
                  className="inline-flex items-center gap-2 rounded-xl bg-[var(--brand)] px-4 py-2.5 text-sm font-semibold text-slate-900 shadow-lg transition hover:brightness-110"
                >
                  Browse courses
                </Link>
              </div>
            </div>

            <div className="relative flex justify-center lg:justify-end">
              {hero.image_url ? (
                // eslint-disable-next-line @next/next/no-img-element
                <img
                  src={hero.image_url}
                  alt=""
                  className="relative z-[1] max-h-[320px] w-full max-w-md rounded-3xl object-cover shadow-2xl ring-1 ring-white/10"
                />
              ) : (
                <div className="relative z-[1] flex max-w-md flex-col items-center justify-center rounded-3xl border border-white/10 bg-white/5 p-10 text-center backdrop-blur">
                  <HeroIllustration className="mb-4 h-40 w-40 text-[var(--brand)]" />
                  <p className="text-sm font-medium text-white/70">Your hero image appears here when you upload one in the admin panel.</p>
                </div>
              )}
            </div>
          </div>
        </div>
      </section>

      <section className="border-b border-[var(--light-border)] bg-[var(--light-bg)] py-12 md:py-16">
        <div className="container">
          <div className="mx-auto mb-10 max-w-2xl text-center">
            <h2 className="text-2xl font-bold text-[var(--light-ink)] md:text-3xl">Quick links</h2>
            <p className="mt-2 text-sm text-[var(--light-muted)] md:text-base">
              Tap any card — opens in a new tab when it points outside this site.
            </p>
          </div>

          {links.length === 0 ? (
            <p className="text-center text-[var(--light-muted)]">
              No links yet. Add them in the LMS under <strong>Super Profile</strong> or <strong>Website Builder</strong>.
            </p>
          ) : (
            <ul className="mx-auto grid max-w-5xl grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
              {links.map((link, i) => {
                const ext = isExternal(link.href);
                const stripe = link.accent?.trim() || 'var(--brand)';
                return (
                  <li key={`${link.href}-${i}`}>
                    <a
                      href={link.href}
                      {...(ext ? { target: '_blank', rel: 'noopener noreferrer' } : {})}
                      className="group flex h-full flex-col rounded-2xl border border-[var(--light-border)] bg-[var(--light-surface)] p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                      style={{ borderLeftWidth: '4px', borderLeftColor: stripe }}
                    >
                      <div className="mb-3 flex items-start gap-3">
                        <span
                          className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[var(--light-bg)] text-xl text-[var(--brand)] ring-1 ring-[var(--light-border)] transition group-hover:ring-[var(--brand)]"
                          aria-hidden
                        >
                          <i className={link.icon || 'fa-solid fa-link'} />
                        </span>
                        <div className="min-w-0 flex-1">
                          <span className="block font-semibold text-[var(--light-ink)] group-hover:text-[var(--brand)]">
                            {link.label}
                            {ext ? (
                              <span className="ml-1 text-xs font-normal text-[var(--light-muted)]" aria-hidden>
                                ↗
                              </span>
                            ) : null}
                          </span>
                          {link.description ? (
                            <span className="mt-1 block text-sm leading-snug text-[var(--light-muted)]">{link.description}</span>
                          ) : null}
                        </div>
                      </div>
                    </a>
                  </li>
                );
              })}
            </ul>
          )}

          {footer_note ? (
            <p className="mx-auto mt-12 max-w-2xl text-center text-sm leading-relaxed text-[var(--light-muted)]">{footer_note}</p>
          ) : null}
        </div>
      </section>
    </div>
  );
}

function HeroIllustration({ className }: { className?: string }) {
  return (
    <svg className={className} viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden>
      <circle cx="100" cy="100" r="88" stroke="currentColor" strokeWidth="3" opacity="0.35" />
      <path
        d="M52 128c18-36 48-56 96-56 12 0 24 2 36 6M148 72c-16 32-44 52-92 52-14 0-28-2-40-6"
        stroke="currentColor"
        strokeWidth="4"
        strokeLinecap="round"
        opacity="0.55"
      />
      <circle cx="100" cy="88" r="22" fill="currentColor" opacity="0.85" />
      <path d="M76 154c14-10 32-16 52-16s38 6 52 16" stroke="currentColor" strokeWidth="4" strokeLinecap="round" opacity="0.45" />
    </svg>
  );
}

function HeroDecoration({ className }: { className?: string }) {
  return (
    <svg className={className} viewBox="0 0 400 400" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden>
      <path
        d="M320 40c40 80-20 200-140 240S20 360 40 280s80-200 200-240 120-40 180-40Z"
        stroke="currentColor"
        strokeWidth="2"
        opacity="0.35"
      />
      <circle cx="200" cy="200" r="6" fill="currentColor" opacity="0.5" />
      <circle cx="280" cy="120" r="4" fill="currentColor" opacity="0.35" />
      <circle cx="120" cy="260" r="4" fill="currentColor" opacity="0.35" />
    </svg>
  );
}
