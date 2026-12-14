'use client';

import Link from 'next/link';
import { useAuth } from '@/lib/auth';

/**
 * Header actions: sign-in / register for guests, "Hi, {name}" link to the
 * account page for signed-in buyers. The dedicated "Sign out" button has
 * been moved to /my-account so it doesn't crowd the mobile header (it was
 * eating real-estate that the hamburger needs).
 */
export function AuthAwareHeaderActions() {
  const { auth, hydrated } = useAuth();

  if (!hydrated) {
    return (
      <div className="flex items-center gap-2">
        <span className="nex-btn-ghost text-sm opacity-50">Sign in</span>
      </div>
    );
  }
  if (!auth) {
    return (
      <div className="flex items-center gap-2">
        <Link href="/login" className="nex-btn-ghost text-sm">Sign in</Link>
        <Link href="/register" className="nex-btn-primary text-sm hidden sm:inline-flex">
          Join now
        </Link>
      </div>
    );
  }
  return (
    <div className="flex items-center gap-2">
      <Link href="/my-account" className="nex-btn-ghost text-sm">
        Hi, {auth.student.name?.split(' ')[0] || 'You'}
      </Link>
    </div>
  );
}
