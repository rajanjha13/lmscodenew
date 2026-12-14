'use client';

import Link from 'next/link';
import { useRouter, useSearchParams } from 'next/navigation';
import { Suspense, useState } from 'react';
import { api } from '@/lib/api';
import { writeAuth } from '@/lib/auth';
import type { AuthResp } from '@/lib/types';

/* useSearchParams + static export: wrap in Suspense (same pattern as login). */

export default function RegisterPage() {
  return (
    <Suspense fallback={<RegisterFallback />}>
      <RegisterForm />
    </Suspense>
  );
}

function RegisterFallback() {
  return (
    <section className="container nex-section max-w-md">
      <span className="nex-badge">Create account</span>
      <h1 className="mt-3 font-display text-3xl font-bold">Create your account</h1>
      <div className="nex-card mt-6 p-6 text-sm text-nex-muted">Loading…</div>
    </section>
  );
}

function RegisterForm() {
  const router = useRouter();
  const search = useSearchParams();
  const next = search.get('next') || '/my-account?welcome=1';
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [mobile, setMobile] = useState('');
  const [password, setPassword] = useState('');
  const [confirm, setConfirm] = useState('');
  const [loading, setLoading] = useState(false);
  const [err, setErr] = useState('');

  const onSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setErr('');
    if (password.length < 8)         return setErr('Password must be at least 8 characters.');
    if (password !== confirm)        return setErr('Passwords do not match.');
    setLoading(true);
    try {
      const data = await api.call<AuthResp>('/auth/register', {
        method: 'POST',
        body: JSON.stringify({ name, email, mobile, password, password_confirm: confirm }),
      });
      writeAuth(data.token, data.student);
      router.push(next);
    } catch (e: unknown) {
      setErr(e instanceof Error ? e.message : 'Registration failed.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <section className="container nex-section max-w-md">
      <span className="nex-badge">Create account</span>
      <h1 className="mt-3 font-display text-3xl font-bold">Create your account</h1>
      <p className="mt-2 text-nex-muted">Free to create. You can buy any course later from the catalog.</p>
      <form onSubmit={onSubmit} className="nex-card mt-6 p-6 space-y-4">
        <Field label="Full name">
          <input required value={name} onChange={(e) => setName(e.target.value)} className="w-full rounded-xl border border-nex-line px-3 py-2.5 text-sm" />
        </Field>
        <Field label="Email">
          <input required type="email" value={email} onChange={(e) => setEmail(e.target.value)} className="w-full rounded-xl border border-nex-line px-3 py-2.5 text-sm" />
        </Field>
        <Field label="Mobile number">
          <input required type="tel" value={mobile} onChange={(e) => setMobile(e.target.value)} className="w-full rounded-xl border border-nex-line px-3 py-2.5 text-sm" />
        </Field>
        <Field label="Password">
          <input required type="password" value={password} onChange={(e) => setPassword(e.target.value)} className="w-full rounded-xl border border-nex-line px-3 py-2.5 text-sm" />
        </Field>
        <Field label="Confirm password">
          <input required type="password" value={confirm} onChange={(e) => setConfirm(e.target.value)} className="w-full rounded-xl border border-nex-line px-3 py-2.5 text-sm" />
        </Field>
        {err ? <p className="text-sm text-nex-danger">{err}</p> : null}
        <button type="submit" disabled={loading} className="nex-btn-primary w-full">
          {loading ? 'Creating account…' : 'Create account'}
        </button>
        <p className="text-xs text-nex-muted text-center">
          Already a member?{' '}
          <Link href={`/login?next=${encodeURIComponent(next)}`} className="nex-link">
            Sign in
          </Link>
        </p>
      </form>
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
