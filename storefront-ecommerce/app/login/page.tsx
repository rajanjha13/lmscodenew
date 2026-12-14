'use client';

import Link from 'next/link';
import { useRouter, useSearchParams } from 'next/navigation';
import { Suspense, useState } from 'react';
import { api } from '@/lib/api';
import { writeAuth } from '@/lib/auth';
import type { AuthResp } from '@/lib/types';
import { Illustration } from '@/components/Illustration';

/* Next 15 + `output: 'export'` requires every component that calls
 * `useSearchParams()` to live inside a <Suspense> boundary, otherwise
 * `next build` aborts with
 *   "useSearchParams() should be wrapped in a suspense boundary".
 * Splitting the form into <LoginForm /> and rendering it inside <Suspense>
 * fixes the build _and_ keeps the redirect-to-`next` UX. */

export default function LoginPage() {
  return (
    <Suspense fallback={<LoginFallback />}>
      <LoginForm />
    </Suspense>
  );
}

function LoginFallback() {
  return (
    <section className="container nex-section max-w-md">
      <span className="nex-badge">Sign in</span>
      <h1 className="mt-3 font-display text-3xl font-bold">Welcome back</h1>
      <div className="nex-card mt-6 p-6 text-sm text-nex-muted">Loading…</div>
    </section>
  );
}

function LoginForm() {
  const router = useRouter();
  const search = useSearchParams();
  const next = search.get('next') || '/my-account';

  const [identifier, setIdentifier] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const [err, setErr] = useState('');

  const onSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setErr('');
    setLoading(true);
    try {
      const data = await api.call<AuthResp>('/auth/login', {
        method: 'POST',
        body: JSON.stringify({
          email: identifier.trim(),
          identifier: identifier.trim(),
          password,
        }),
      });
      writeAuth(data.token, data.student);
      router.push(next);
    } catch (e: unknown) {
      setErr(e instanceof Error ? e.message : 'Sign-in failed.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <section className="container nex-section grid lg:grid-cols-2 gap-10 items-center">
      <div className="hidden lg:block">
        <Illustration name="online-class" className="w-full max-w-md mx-auto h-auto" />
        <p className="mt-4 text-center text-sm text-nex-muted max-w-sm mx-auto">
          One login for the storefront and the learning portal — your purchases, classes and notes stay in sync.
        </p>
      </div>
      <div className="max-w-md w-full mx-auto lg:mx-0">
      <span className="nex-badge">Sign in</span>
      <h1 className="mt-3 font-display text-3xl font-bold">Welcome back</h1>
      <p className="mt-2 text-nex-muted">
        Sign in with email, mobile number, or your NEX enrolment ID — same password as the learning portal.
      </p>
      <form onSubmit={onSubmit} className="nex-card mt-6 p-6 space-y-4">
        <Field label="Email, mobile, or Enrolment ID">
          <input
            type="text"
            autoComplete="username"
            required
            value={identifier}
            onChange={(e) => setIdentifier(e.target.value)}
            className="w-full rounded-xl border border-nex-line px-3 py-2.5 text-sm"
          />
        </Field>
        <Field label="Password">
          <input
            type="password"
            autoComplete="current-password"
            required
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            className="w-full rounded-xl border border-nex-line px-3 py-2.5 text-sm"
          />
        </Field>
        {err ? <p className="text-sm text-nex-danger">{err}</p> : null}
        <button type="submit" disabled={loading} className="nex-btn-primary w-full">
          {loading ? 'Signing in…' : 'Sign in'}
        </button>
        <p className="text-xs text-nex-muted text-center">
          Forgot password? <Link href="/forgot-password" className="nex-link">Reset it</Link>
        </p>
        <p className="text-xs text-nex-muted text-center">
          Don&apos;t have an account? <Link href="/register" className="nex-link">Create one</Link>
        </p>
      </form>
      </div>
    </section>
  );
}

function Field({ label, children }: { label: string; children: React.ReactNode }) {
  return (
    <label className="block">
      <span className="text-xs font-semibold text-nex-ink">{label}</span>
      <div className="mt-1">{children}</div>
    </label>
  );
}
