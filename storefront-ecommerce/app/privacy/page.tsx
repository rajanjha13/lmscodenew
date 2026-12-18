import type { Metadata } from 'next';
import { LiveLegalPage } from '@/components/LiveLegalPage';
import { getSiteSettings } from '@/lib/fetchers';

export const metadata: Metadata = {
  title: 'Privacy Policy',
  alternates: { canonical: '/privacy/' },
};

export default async function Page() {
  const s = await getSiteSettings();
  return (
    <LiveLegalPage initialSettings={s} pageKey="privacy" badge="Legal" defaultTitle="Privacy Policy" defaultUpdated="2026-05-09">
      <h2>What we collect</h2>
      <p>Account: name, email, mobile, password (hashed). Orders: address, payment status,
      device used. Usage: pages visited, lectures opened, mock-test attempts.</p>
      <h2>How we use it</h2>
      <ul>
        <li>To run your account, deliver classes, books and notifications.</li>
        <li>To improve our courses based on aggregate usage analytics.</li>
        <li>To send you product updates, batch reminders and offers (you can opt out).</li>
      </ul>
      <h2>Sharing</h2>
      <p>We do not sell personal data. We share with payment processors (Zoho Payments),
      analytics (privacy-friendly tools) and SMS/email gateways strictly for service delivery.</p>
      <h2>Your rights</h2>
      <p>You can request a copy or deletion of your data anytime by writing to our support
      email. We respond within 7 working days.</p>
    </LiveLegalPage>
  );
}
