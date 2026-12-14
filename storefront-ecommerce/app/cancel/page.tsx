'use client';

import Link from 'next/link';
import { Suspense, useState } from 'react';
import { useSearchParams } from 'next/navigation';
import { api } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { recallOrderToken, rememberOrderToken } from '@/lib/orderToken';

interface RetryResp {
  order_no: string;
  redirect_url: string;
  view_token?: string | null;
}

/* See login/page.tsx — `useSearchParams` must live below a <Suspense>. */
export default function CancelPage() {
  return (
    <Suspense fallback={<CancelFallback />}>
      <CancelInner />
    </Suspense>
  );
}

function CancelFallback() {
  return (
    <section className="container nex-section text-center max-w-xl">
      <span className="nex-badge">Payment cancelled</span>
      <h1 className="mt-3 font-display text-3xl md:text-4xl font-bold">No charges made</h1>
    </section>
  );
}

function CancelInner() {
  const params = useSearchParams();
  const orderNo = params.get('o') || '';
  const tokenFromUrl = params.get('t') || '';
  const { auth } = useAuth();
  const [submitting, setSubmitting] = useState(false);
  const [err, setErr] = useState('');

  const onRetry = async () => {
    setErr('');
    if (!orderNo) {
      // No order context — fall back to /checkout. The user will need to
      // re-add items if their cart is empty.
      window.location.href = '/checkout';
      return;
    }
    setSubmitting(true);
    try {
      const token = tokenFromUrl || recallOrderToken(orderNo) || '';
      const data = await api.call<RetryResp>('/checkout/retry', {
        method: 'POST',
        bearer: auth?.token || null,
        body: JSON.stringify({
          order_no: orderNo,
          view_token: token,
          return_origin: typeof window !== 'undefined' ? window.location.origin : undefined,
        }),
      });
      if (data.view_token) rememberOrderToken(orderNo, data.view_token);
      if (data.redirect_url) {
        window.location.href = data.redirect_url;
      } else {
        window.location.href = `/return?o=${encodeURIComponent(orderNo)}`;
      }
    } catch (e: unknown) {
      setErr(e instanceof Error ? e.message : 'Could not restart the payment. Please try again.');
      setSubmitting(false);
    }
  };

  return (
    <section className="container nex-section text-center max-w-xl">
      <span className="nex-badge">Payment cancelled</span>
      <h1 className="mt-3 font-display text-3xl md:text-4xl font-bold">No charges made</h1>
      <p className="mt-2 text-nex-muted">
        Your payment was cancelled and {orderNo ? <>order <strong>{orderNo}</strong></> : 'the order'} was not completed.
        {orderNo
          ? ' You can resume the same order — your cart is preserved on our side.'
          : ' Your cart items are still available — you can retry the checkout when you\u2019re ready.'}
      </p>

      {err ? <p className="mt-4 text-sm text-nex-danger">{err}</p> : null}

      <div className="mt-6 flex flex-wrap justify-center gap-3">
        {orderNo ? (
          <button
            type="button"
            onClick={onRetry}
            disabled={submitting}
            className="nex-btn-primary"
          >
            {submitting ? 'Restarting payment\u2026' : 'Retry payment'}
          </button>
        ) : (
          <Link href="/checkout" className="nex-btn-primary">Try again</Link>
        )}
        <Link href="/cart" className="nex-btn-ghost">Review cart</Link>
        <Link href="/contact" className="nex-btn-ghost">Need help?</Link>
      </div>
    </section>
  );
}
