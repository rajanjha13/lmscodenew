import type { Metadata } from 'next';
import { LiveLegalPage } from '@/components/LiveLegalPage';
import { getSiteSettings } from '@/lib/fetchers';

export const metadata: Metadata = {
  title: 'Refund Policy',
  alternates: { canonical: '/refund-policy/' },
};

export default async function Page() {
  const s = await getSiteSettings();
  return (
    <LiveLegalPage initialSettings={s} pageKey="refund" badge="Legal" defaultTitle="Refund & Cancellation Policy" defaultUpdated="2026-05-09">
      <h2>Course refunds</h2>
      <p>Course access is granted for a defined batch validity period. We do not offer
      refunds once the batch is activated and live classes have begun.</p>
      <ul>
        <li>If your payment was deducted but the order failed, we'll refund within 7 working days.</li>
        <li>If you bought a duplicate course by mistake, contact us within 24 hours and we'll refund the duplicate.</li>
      </ul>
      <h2>Books &amp; physical add-ons</h2>
      <p>Damaged-in-transit returns are accepted within 48 hours of delivery. We replace
      the book; we do not refund shipping for change of mind.</p>
      <h2>Mode of refund</h2>
      <p>Refunds are credited to the original payment method (UPI / card / netbanking) within
      5–7 working days of approval.</p>
    </LiveLegalPage>
  );
}
