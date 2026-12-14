import type { Metadata } from 'next';
import { LegalPage } from '@/components/LegalPage';
import { getSiteSettings } from '@/lib/fetchers';

export const metadata: Metadata = {
  title: 'Shipping Policy',
  alternates: { canonical: '/shipping-policy/' },
};

export default async function Page() {
  const settings = await getSiteSettings();
  const pickupLocation =
    settings.storefront?.pickup_location?.trim() ||
    settings.contact?.address?.trim() ||
    'our institute center';
  return (
    <LegalPage badge="Legal" title="Shipping Policy" updated="2026-05-09">
      <h2>Self pick-up</h2>
      <p>Books bought with the self-pickup option can be collected from {pickupLocation} during working hours. Please carry your order number.</p>
      <h2>Home delivery</h2>
      <p>We dispatch via reliable couriers. Most metros receive their books within 3–5
      working days; remote locations may take 7–10 working days.</p>
      <h2>Charges</h2>
      <p>Home-delivery charges are calculated based on your pin code and shown at the
      checkout step before payment. There are no hidden charges.</p>
    </LegalPage>
  );
}
