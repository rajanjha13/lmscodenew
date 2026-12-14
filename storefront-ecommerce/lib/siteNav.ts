import type { MobileNavItem } from '@/components/MobileNav';
import type { SiteSettings } from '@/lib/types';

/**
 * Primary storefront navigation — honours Website Builder feature toggles
 * and the optional Super Profile link hub.
 */
export function buildSiteNav(settings: SiteSettings): MobileNavItem[] {
  const items: MobileNavItem[] = [
    { label: 'Home', href: '/' },
    { label: 'Courses', href: '/courses' },
  ];

  const sp = settings.super_profile;
  if (sp?.enabled && sp.show_in_nav) {
    items.push({
      label: (sp.nav_label || 'Super Profile').trim() || 'Super Profile',
      href: sp.href || '/super-profile',
    });
  }

  if (settings.features?.show_books !== false) {
    items.push({ label: 'Free Books', href: '/free-books' });
  }
  if (settings.features?.show_blog !== false) {
    items.push({ label: 'Blog', href: '/blog' });
  }

  items.push({ label: 'About', href: '/about' }, { label: 'Contact', href: '/contact' });

  return items;
}
