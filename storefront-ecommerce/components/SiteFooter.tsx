import Link from 'next/link';
import type { FooterLink, SiteSettings } from '@/lib/types';
import { SocialIcons } from './SocialIcons';

interface Props { settings: SiteSettings }

const DEFAULT_COL2: FooterLink[] = [
  { label: 'Courses', href: '/courses' },
  { label: 'Free book library', href: '/free-books' },
  { label: 'Blog', href: '/blog' },
  { label: 'About us', href: '/about' },
  { label: 'Contact', href: '/contact' },
];

const DEFAULT_COL3: FooterLink[] = [
  { label: 'Track an order', href: '/order-tracking' },
  { label: 'Refund policy', href: '/refund-policy' },
  { label: 'Shipping policy', href: '/shipping-policy' },
  { label: 'Terms & conditions', href: '/terms' },
  { label: 'Privacy policy', href: '/privacy' },
];

function FooterColumn({ title, links }: { title: string; links: FooterLink[] }) {
  return (
    <div>
      <h4 className="mb-4 text-lg font-bold text-white">{title}</h4>
      <ul className="space-y-3 text-sm text-slate-300">
        {links.map((l) => (
          <li key={`${l.label}-${l.href}`} data-commerce-only={/^\/(courses|cart|checkout|order-|shipping-policy|refund-policy)/.test(l.href) ? '' : undefined}>
            <Link href={l.href} className="transition hover:text-white">
              {l.label}
            </Link>
          </li>
        ))}
      </ul>
    </div>
  );
}

export function SiteFooter({ settings }: Props) {
  const year = new Date().getFullYear();
  const social = settings.contact.social;
  const footer = settings.footer;
  const col2Title = footer?.col2_title || 'Explore';
  const col3Title = footer?.col3_title || 'Help';
  const col2Links = footer?.col2_links?.length ? footer.col2_links : DEFAULT_COL2;
  const col3Links = footer?.col3_links?.length ? footer.col3_links : DEFAULT_COL3;
  /* The text below the logo is the *site description* the admin types in
   * the Website Builder / legacy site-settings page. The API exposes it as
   * `brand.tagline` (with `site_details.site_description` as its own backstop
   * — see /api/v1/site/settings). We prefer it over `footer.about` so the
   * admin doesn't need to fill two fields with the same blurb. */
  const aboutText =
    footer?.about?.trim() ||
    settings.brand.tagline?.trim() ||
    settings.seo?.description?.trim() ||
    'A trusted learning destination for students, families and lifelong learners.';
  const copyright =
    footer?.copyright || `© ${year} ${settings.brand.name}. All rights reserved.`;

  return (
    <footer className="site-footer mt-20 text-white" style={{ backgroundColor: 'var(--bg, #0f172a)' }}>
      <div className="container grid gap-12 py-16 md:grid-cols-2 lg:grid-cols-4 lg:py-20">
        <div>
          {settings.brand.logo_url ? (
            // eslint-disable-next-line @next/next/no-img-element
            <span className="mb-5 inline-flex rounded-xl bg-white p-2"><img src={settings.brand.logo_url} alt={settings.brand.name} className="h-12 w-auto" loading="lazy" decoding="async" /></span>
          ) : (
            <h3 className="text-lg font-bold">{settings.brand.name}</h3>
          )}
          <p className="max-w-sm text-sm leading-7 text-slate-300">{aboutText}</p>
        </div>

        <FooterColumn title={col2Title} links={col2Links} />
        <FooterColumn title={col3Title} links={col3Links} />

        <div>
          <h4 className="mb-4 text-lg font-bold text-white">Contact Details</h4>
          <ul className="space-y-3 text-sm text-slate-300">
            {settings.contact.phone ? (
              <li>☎ <a href={`tel:${settings.contact.phone}`} className="hover:text-white">{settings.contact.phone}</a></li>
            ) : null}
            {settings.contact.email ? (
              <li>✉ <a href={`mailto:${settings.contact.email}`} className="hover:text-white">{settings.contact.email}</a></li>
            ) : null}
            {settings.contact.address ? (
              <li>📍 {settings.contact.map_url ? (
                <a href={settings.contact.map_url} target="_blank" rel="noopener noreferrer" className="hover:text-white">
                  {settings.contact.address}
                </a>
              ) : settings.contact.address}</li>
            ) : null}
          </ul>
          <SocialIcons
            social={social}
            className="mt-5 gap-3"
            itemClassName="inline-flex h-11 w-11 items-center justify-center rounded-full border border-white/45 bg-white/5 text-white shadow-sm transition-all hover:-translate-y-0.5 hover:border-white hover:bg-white hover:text-slate-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
          />
        </div>
      </div>
      <div className="border-t border-white/10">
        <div className="container flex flex-wrap items-center justify-between gap-2 py-6 text-xs text-slate-400">
          <span>{copyright}</span>
          <span>
            {settings.brand.name} · Managed by{' '}
            <a
              href="https://www.classbackupapp.in/"
              target="_blank"
              rel="noopener noreferrer"
              className="font-semibold text-white/90 hover:text-white underline underline-offset-2"
            >
              Class Backup
            </a>
          </span>
        </div>
      </div>
    </footer>
  );
}
