import type { Metadata } from 'next';
import { LiveLegalPage } from '@/components/LiveLegalPage';
import { getSiteSettings } from '@/lib/fetchers';

export const metadata: Metadata = {
  title: 'Terms & Conditions',
  alternates: { canonical: '/terms/' },
};

export default async function Page() {
  const s = await getSiteSettings();
  return (
    <LiveLegalPage initialSettings={s} pageKey="terms" badge="Legal" defaultTitle="Terms & Conditions" defaultUpdated="2026-05-09">
      <h2>Account &amp; eligibility</h2>
      <p>You must be 13+ to create an account. Sharing your login with another student is
      a violation of these terms and may lead to account suspension.</p>
      <h2>Pricing &amp; payment</h2>
      <p>Prices on the website are inclusive of applicable taxes unless stated otherwise.
      Orders are confirmed only after our payment partner reports a successful charge.</p>
      <h2>Intellectual property</h2>
      <p>All lectures, notes, mocks and assessments are the property of the institute
      operating this platform.
      Unauthorised recording, redistribution or reuse is strictly prohibited.</p>
      <h2>Changes</h2>
      <p>We may update these terms from time to time. Material changes will be communicated
      via email and shown on this page.</p>
    </LiveLegalPage>
  );
}
