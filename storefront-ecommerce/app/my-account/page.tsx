import { Suspense } from 'react';
import { getSiteSettings } from '@/lib/fetchers';
import { AccountSkeleton } from '@/components/Skeletons';
import { MyAccountInner } from './AccountClient';

/* The storefront `/my-account` is intentionally a *thin* page:
 *
 *   1. Profile card (name / email / enrolment ID) so the buyer can verify
 *      their account is real and matches the credentials they will use on
 *      the LMS / mobile app.
 *   2. "Your orders" — the only thing the storefront itself owns end-to-end.
 *   3. "Get the App" panel with the Android, Desktop and iOS download buttons,
 *      pulled from the Website Builder Social settings (`social_playstore`,
 *      `social_laptop_app`, `social_appstore`). Mirrors the old WordPress
 *      site's access portal so returning students see a familiar layout.
 *
 * App download URLs are also refreshed in the browser from GET /site/settings
 * so Hostinger static builds pick up Website Builder changes without a rebuild. */
export default async function MyAccountPage() {
  const settings = await getSiteSettings();
  const brandName = settings.brand.name || 'Your account';

  const apps = {
    android: (settings.contact.social as { playstore?: string }).playstore || '',
    laptop: (settings.contact.social as { laptop_app?: string }).laptop_app || '',
    ios: (settings.contact.social as { appstore?: string }).appstore || '',
  };

  return (
    <Suspense fallback={<AccountSkeleton />}>
      <MyAccountInner
        brandName={brandName}
        apps={apps}
      />
    </Suspense>
  );
}
