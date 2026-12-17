import Link from 'next/link';
import type { SiteSettings } from '@/lib/types';
import { buildSiteNav } from '@/lib/siteNav';
import { AuthAwareHeaderActions } from './AuthAwareHeaderActions';
import { CartButton } from './CartButton';
import { MobileNav } from './MobileNav';

interface Props { settings: SiteSettings }

export function SiteHeader({ settings }: Props) {
  const phone = settings.contact.phone;
  const navItems = buildSiteNav(settings);
  return (
    <>
      {settings.home_copy?.badge ? (
        <div className="text-white text-xs py-1.5 px-3" style={{ backgroundColor: 'var(--bg, #030712)' }}>
          <div className="container flex items-center justify-between gap-3">
            <span className="truncate font-medium">
              <span className="inline-block w-2 h-2 rounded-full bg-emerald-400 mr-2 align-middle" />
              {settings.home_copy.badge}
            </span>
            {phone ? (
              <a href={`tel:${phone}`} className="hidden sm:inline-flex items-center gap-1.5 text-slate-200 hover:text-white shrink-0 font-semibold">
                <i className="fa-solid fa-phone text-[10px]" aria-hidden="true" /> {phone}
              </a>
            ) : null}
          </div>
        </div>
      ) : null}
      <header className="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-[0_2px_12px_rgba(15,23,42,0.04)]">
      <div className="container flex items-center justify-between gap-4 py-3">
        <Link href="/" className="flex items-center gap-3">
          {settings.brand.logo_url ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img
              src={settings.brand.logo_url}
              alt={settings.brand.name}
              className="h-10 w-auto"
              loading="eager"
            />
          ) : (
            <span className="text-xl font-display font-bold text-nex-ink">{settings.brand.name || 'Your Institute'}</span>
          )}
        </Link>

        <nav className="hidden lg:flex items-center gap-7 text-sm font-medium text-nex-ink/90">
          {navItems.map((n) => (
            <Link key={`${n.label}-${n.href}`} href={n.href} data-commerce-only={n.href === '/courses' ? '' : undefined} className="hover:text-nex-brand transition-colors">
              {n.label}
            </Link>
          ))}
        </nav>

        <div className="flex items-center gap-2">
          {phone ? (
            <a
              href={`tel:${phone}`}
              className="hidden md:inline-flex items-center gap-1.5 rounded-full border border-nex-line px-3 py-1.5 text-xs font-semibold text-nex-ink hover:bg-nex-bg"
            >
              <PhoneIcon /> {phone}
            </a>
          ) : null}
          <span data-commerce-only className="contents">
              <CartButton className="hidden sm:inline-flex" />
              <CartButton compact className="sm:hidden" />
              <AuthAwareHeaderActions />
          </span>
          {settings.storefront.lms_portal_url ? (
            <a data-standard-only href={settings.storefront.lms_portal_url} className="nex-btn-primary hidden sm:inline-flex">Student login</a>
          ) : null}
          {/* Hamburger menu — on mobile it must be unconditionally visible
              even if other actions try to grow, so we order it last but pin
              it to a high stacking context. */}
          <MobileNav items={navItems} lmsPortalUrl={settings.storefront.lms_portal_url} />
        </div>
      </div>
    </header>
    </>
  );
}

function PhoneIcon() {
  return (
    <svg className="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
      <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.86 19.86 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.86 19.86 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92Z" strokeLinecap="round" strokeLinejoin="round"/>
    </svg>
  );
}
