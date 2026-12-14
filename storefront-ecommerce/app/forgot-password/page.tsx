'use client';

import Link from 'next/link';
import { useState } from 'react';
import { api } from '@/lib/api';

export default function ForgotPasswordPage() {
  const [email, setEmail] = useState('');
  const [loading, setLoading] = useState(false);
  const [done, setDone] = useState(false);
  const [err, setErr] = useState('');

  const onSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setErr('');
    setLoading(true);
    try {
      await api.call('/auth/forgot', {
        method: 'POST',
        body: JSON.stringify({ email }),
      });
      setDone(true);
    } catch (e: unknown) {
      setErr(e instanceof Error ? e.message : 'Could not process request.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <section className="container nex-section max-w-md">
      <span className="nex-badge">Reset password</span>
      <h1 className="mt-3 font-display text-3xl font-bold">Forgot your password?</h1>
      <p className="mt-2 text-nex-muted">
        Enter your account email and we'll send you a fresh password.
      </p>
      {done ? (
        <div className="nex-card mt-6 p-6 text-sm">
          <p>If an account exists for <strong>{email}</strong>, a password reset email has been sent.</p>
          <p className="mt-2 text-nex-muted">
            Didn't receive it? Check your spam folder or <Link href="/contact" className="nex-link">contact support</Link>.
          </p>
          <Link href="/login" className="nex-btn-primary mt-4 inline-flex">Back to sign in</Link>
        </div>
      ) : (
        <form onSubmit={onSubmit} className="nex-card mt-6 p-6 space-y-4">
          <label className="block">
            <span className="text-xs font-semibold text-nex-ink">Email</span>
            <input
              required
              type="email"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              className="mt-1 w-full rounded-xl border border-nex-line px-3 py-2.5 text-sm"
            />
          </label>
          {err ? <p className="text-sm text-nex-danger">{err}</p> : null}
          <button type="submit" disabled={loading} className="nex-btn-primary w-full">
            {loading ? 'Sending…' : 'Send reset email'}
          </button>
          <p className="text-xs text-nex-muted text-center">
            Remembered it? <Link href="/login" className="nex-link">Sign in</Link>
          </p>
        </form>
      )}
    </section>
  );
}
