'use client';

import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { useEffect, useState } from 'react';
import { createPortal } from 'react-dom';
import { useAuth } from '@/lib/auth';

export interface MobileNavItem {
  label: string;
  href: string;
}

/**
 * Mobile navigation for viewports below `lg`. The desktop `<nav>` is hidden
 * on small screens, so without this there was no way to reach About,
 * Contact, Blog, etc. on phones.
 *
 * We render the backdrop + slide-out panel through a body-level portal to
 * dodge any stacking-context trap that the sticky header (which uses
 * `backdrop-blur`) would otherwise create. Without the portal, the panel
 * was sometimes hidden behind page content on mobile devices.
 */
export function MobileNav({ items, lmsPortalUrl }: { items: MobileNavItem[]; lmsPortalUrl?: string }) {
  const [open, setOpen] = useState(false);
  const [mounted, setMounted] = useState(false);
  const { auth, signOut } = useAuth();
  const router = useRouter();

  useEffect(() => { setMounted(true); }, []);

  useEffect(() => {
    if (!open) return;
    const prev = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setOpen(false);
    };
    window.addEventListener('keydown', onKey);
    return () => {
      document.body.style.overflow = prev;
      window.removeEventListener('keydown', onKey);
    };
  }, [open]);

  const close = () => setOpen(false);

  const panel = open && mounted ? (
    <div className="fixed inset-0 z-[2147483646] lg:hidden">
      <button
        type="button"
        className="absolute inset-0 bg-slate-950/60 backdrop-blur-xs"
        aria-label="Close menu"
        onClick={close}
      />
      <div
        id="mobile-nav-panel"
        className="absolute inset-y-0 right-0 flex w-[min(100vw-3rem,20rem)] flex-col bg-white shadow-2xl"
        role="dialog"
        aria-modal="true"
      >
        <div className="flex items-center justify-between border-b border-nex-line px-4 py-3">
          <span className="text-sm font-semibold text-nex-ink">Menu</span>
          <button
            type="button"
            className="inline-flex h-9 w-9 items-center justify-center rounded-lg hover:bg-nex-bg"
            aria-label="Close menu"
            onClick={close}
          >
            <CloseIcon />
          </button>
        </div>
        <nav className="flex flex-1 flex-col overflow-y-auto px-2 py-3">
          {items.map((n) => (
            <Link
              key={`${n.label}-${n.href}`}
              href={n.href}
              data-commerce-only={n.href === '/courses' ? '' : undefined}
              className="rounded-xl px-4 py-3.5 text-base font-medium text-nex-ink hover:bg-nex-bg"
              onClick={close}
            >
              {n.label}
            </Link>
          ))}
          <div data-commerce-only className="contents">
          {auth ? (
            <>
              <Link
                href="/my-account"
                className="rounded-xl px-4 py-3.5 text-base font-medium text-nex-ink hover:bg-nex-bg"
                onClick={close}
              >
                My account
              </Link>
              <button
                type="button"
                onClick={() => { signOut(); close(); router.push('/'); }}
                className="mt-2 rounded-xl px-4 py-3.5 text-left text-base font-medium text-nex-danger hover:bg-nex-bg"
              >
                Sign out
              </button>
            </>
          ) : (
            <Link
              href="/login"
              className="mt-2 rounded-xl bg-nex-brand px-4 py-3.5 text-center text-base font-semibold text-white hover:bg-[#001525]"
              onClick={close}
            >
              Sign in
            </Link>
          )}
          </div>
          {lmsPortalUrl ? (
            <a data-standard-only href={lmsPortalUrl} className="mt-2 rounded-xl bg-nex-brand px-4 py-3.5 text-center text-base font-semibold text-white">
              Student login
            </a>
          ) : null}
        </nav>
      </div>
    </div>
  ) : null;

  return (
    <>
      <button
        type="button"
        className="relative z-[2147483645] lg:hidden inline-flex h-10 w-10 items-center justify-center rounded-xl border border-nex-line text-nex-ink hover:bg-nex-bg"
        aria-expanded={open}
        aria-controls="mobile-nav-panel"
        aria-label={open ? 'Close menu' : 'Open menu'}
        onClick={() => setOpen((v) => !v)}
      >
        {open ? <CloseIcon /> : <MenuIcon />}
      </button>
      {mounted ? createPortal(panel, document.body) : null}
    </>
  );
}

function MenuIcon() {
  return (
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" aria-hidden>
      <path d="M4 6h16M4 12h16M4 18h16" />
    </svg>
  );
}

function CloseIcon() {
  return (
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" aria-hidden>
      <path d="M18 6 6 18M6 6l12 12" />
    </svg>
  );
}
