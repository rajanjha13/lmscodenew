'use client';

import Link from 'next/link';
import { Suspense, useEffect, useRef, useState } from 'react';
import { useSearchParams } from 'next/navigation';
import { useCart } from '@/lib/cart';
import { useAuth } from '@/lib/auth';
import { api } from '@/lib/api';
import { trackPurchase } from '@/lib/track';
import type { SiteSettings } from '@/lib/types';
import { mergeGatewayAndOrderStatus, normalizeOrderStatus } from '@/lib/orderStatus';
import { Illustration } from '@/components/Illustration';
import { recallOrderToken, rememberOrderToken, forgetOrderToken } from '@/lib/orderToken';

interface OrderItem {
  course_id?: number;
  course_name?: string;
  name?: string;
  price?: number;
  unit_price?: number;
  line_total?: number;
}

interface OrderResp {
  order_no: string;
  status: string;
  amount: number;
  created_at: string;
  currency?: string;
  subtotal?: number;
  discount?: number;
  tax?: number;
  items?: OrderItem[];
}

interface ConfirmResp {
  order_no: string;
  status: string;
  view_token?: string | null;
}

const POLL_INTERVAL_MS = 2500;
const POLL_MAX_ATTEMPTS = 24; // ~60 s — gateway + DB can lag behind redirect

/* See login/page.tsx — `useSearchParams` must live below a <Suspense>. */
export default function ReturnPage() {
  return (
    <Suspense fallback={<ReturnFallback />}>
      <ReturnInner />
    </Suspense>
  );
}

function ReturnFallback() {
  return (
    <section className="container nex-section text-center max-w-xl">
      <Illustration name="success" className="mx-auto w-56 h-auto" />
      <span className="mt-4 nex-badge inline-block">Order received</span>
      <h1 className="mt-3 font-display text-3xl md:text-4xl font-bold">Thanks for your purchase!</h1>
      <p className="mt-2 text-nex-muted">Loading order details…</p>
    </section>
  );
}

function ReturnInner() {
  const params = useSearchParams();
  const orderNo = params.get('o') || '';
  // The `?t=` is sent if the buyer arrived via the email "View order" link.
  // Otherwise we fall back to whatever was stashed at /checkout/create.
  const tokenFromUrl = params.get('t') || '';
  const { auth, hydrated } = useAuth();
  const { empty } = useCart();
  const [order, setOrder] = useState<OrderResp | null>(null);
  const [status, setStatus] = useState<string>('pending');
  const [err, setErr] = useState('');
  const [attempt, setAttempt] = useState(0);
  const [pollEpoch, setPollEpoch] = useState(0);
  const purchaseFiredRef = useRef(false);
  const paramsRef = useRef(params);
  paramsRef.current = params;

  // Persist the token from the URL so subsequent polls don't depend on the
  // Zoho redirect being intact (some browsers strip query params on history
  // navigation).
  useEffect(() => {
    if (orderNo && tokenFromUrl) rememberOrderToken(orderNo, tokenFromUrl);
  }, [orderNo, tokenFromUrl]);

  useEffect(() => {
    if (!hydrated || !orderNo) return;
    let cancelled = false;
    let timer: ReturnType<typeof setTimeout> | null = null;

    const tick = async (n: number) => {
      if (cancelled) return;
      setAttempt(n);
      const token = tokenFromUrl || recallOrderToken(orderNo) || '';

      // 1. Confirm with the gateway. Idempotent on the backend — re-runs
      //    signature verification + an API status fetch when the webhook
      //    hasn't reported yet. Safe to call repeatedly.
      let confirmStatus = '';
      try {
        const qs = new URLSearchParams();
        qs.set('o', orderNo);
        paramsRef.current.forEach((value, key) => { if (key !== 'o') qs.set(key, value); });
        const conf = await api.call<ConfirmResp>(`/zoho/confirm?${qs.toString()}`);
        confirmStatus = String(conf?.status || '');
        if (conf?.view_token) rememberOrderToken(orderNo, conf.view_token);
      } catch (_e) { /* keep trying — webhook may have done the work already */ }

      // 2. Fetch the canonical order detail. Authed buyers go through their
      //    bearer token; guests pass the per-order view_token.
      try {
        const qsb = new URLSearchParams();
        if (token && !auth) qsb.set('t', token);
        qsb.set('cb', String(Date.now()));
        const path = `/orders/${encodeURIComponent(orderNo)}?${qsb.toString()}`;
        const data = await api.call<OrderResp>(path, { bearer: auth?.token || null });
        if (cancelled) return;
        setOrder(data);
        const merged = mergeGatewayAndOrderStatus(String(data.status || ''), confirmStatus);
        setStatus(merged);

        if (normalizeOrderStatus(merged) === 'paid') {
          empty();
          if (!purchaseFiredRef.current) {
            purchaseFiredRef.current = true;
            try {
              const settings = await api.call<SiteSettings>('/site/settings');
              const m = settings.marketing;
              const sendTo = m?.google_ads_id && m?.google_ads_purchase_label
                ? `${m.google_ads_id}/${m.google_ads_purchase_label}`
                : undefined;
              trackPurchase({
                order_id: data.order_no,
                total: Number(data.amount) || 0,
                currency: data.currency || 'INR',
                items: (data.items || []).map((i) => ({
                  id: i.course_id ?? 0,
                  name: i.course_name ?? i.name ?? '',
                  price: Number(i.line_total ?? i.price ?? i.unit_price ?? 0),
                  quantity: 1,
                })),
                google_ads_send_to: sendTo,
              });
            } catch (_e) { /* analytics best-effort */ }
          }
          // Token has done its job — drop it from sessionStorage so we don't
          // leak it into a future, unrelated checkout in the same tab.
          forgetOrderToken(orderNo);
          return; // stop polling
        }

        if (merged === 'failed' || merged === 'cancelled') {
          // Don't keep hammering — the buyer can retry from /cancel or here.
          return;
        }
      } catch (e: unknown) {
        if (!cancelled) {
          const fallback = mergeGatewayAndOrderStatus('', confirmStatus);
          if (normalizeOrderStatus(fallback) === 'paid') {
            setStatus('paid');
            empty();
          } else if (fallback && fallback !== 'pending') {
            setStatus(fallback);
          }
        }
        if (!order) {
          setErr(e instanceof Error ? e.message : 'Order details unavailable yet.');
        }
      }

      if (cancelled) return;
      if (n + 1 < POLL_MAX_ATTEMPTS) {
        timer = setTimeout(() => tick(n + 1), POLL_INTERVAL_MS);
      }
    };

    tick(0);
    return () => {
      cancelled = true;
      if (timer) clearTimeout(timer);
    };
  }, [hydrated, orderNo, auth?.token, tokenFromUrl, pollEpoch, empty]);

  const norm = normalizeOrderStatus(status);
  const isPaid = norm === 'paid';
  const isFailed = norm === 'failed' || norm === 'cancelled';
  const stillVerifying = !isPaid && !isFailed;

  return (
    <section className="container nex-section text-center max-w-xl">
      <Illustration name={isFailed ? 'empty-cart' : 'success'} className="mx-auto w-56 h-auto" />
      <span className="mt-4 nex-badge inline-block">
        {isPaid ? 'Payment confirmed' : isFailed ? 'Payment did not complete' : 'Verifying payment'}
      </span>
      <h1 className="mt-3 font-display text-3xl md:text-4xl font-bold">
        {isPaid ? 'Thanks for your purchase!' : isFailed ? 'We couldn\u2019t confirm a payment' : 'Just a moment\u2026'}
      </h1>
      <p className="mt-2 text-nex-muted">
        {isPaid ? (
          <>Order <strong>{orderNo}</strong> is paid. We&apos;ve emailed your receipt.</>
        ) : isFailed ? (
          <>Order <strong>{orderNo}</strong> wasn&apos;t completed. You can retry the payment without re-entering your cart.</>
        ) : (
          <>
            Order <strong>{orderNo || 'is processing'}</strong>. Asking the gateway for the latest status&hellip;
            {attempt > 1 ? <> ({attempt}/{POLL_MAX_ATTEMPTS})</> : null}
          </>
        )}
      </p>

      {order ? (
        <div className="nex-card mt-6 p-5 text-left text-sm space-y-2">
          <div className="flex justify-between">
            <span className="text-nex-muted">Order</span><span className="font-medium">{order.order_no}</span>
          </div>
          <div className="flex justify-between">
            <span className="text-nex-muted">Status</span>
            <span className={`font-semibold ${isPaid ? 'text-emerald-700' : isFailed ? 'text-red-700' : 'text-nex-muted'}`}>
              {norm.toUpperCase()}
            </span>
          </div>
          <div className="flex justify-between">
            <span className="text-nex-muted">Placed</span><span>{order.created_at}</span>
          </div>
          {order.items && order.items.length > 0 ? (
            <div className="border-t border-nex-line/60 pt-3 mt-3 space-y-1.5">
              {order.items.map((it, i) => (
                <div key={i} className="flex justify-between gap-3">
                  <span className="truncate">{it.course_name || it.name}</span>
                  <span className="font-medium whitespace-nowrap">
                    {(order.currency || 'INR')} {Number(it.line_total ?? it.price ?? 0).toFixed(2)}
                  </span>
                </div>
              ))}
              <div className="flex justify-between pt-2 mt-2 border-t border-nex-line/60 font-semibold">
                <span>Total</span>
                <span>{(order.currency || 'INR')} {Number(order.amount).toFixed(2)}</span>
              </div>
            </div>
          ) : null}
        </div>
      ) : err && !stillVerifying ? (
        <p className="text-xs text-nex-muted mt-4">{err}</p>
      ) : null}

      <div className="mt-6 flex flex-wrap justify-center gap-3">
        {isPaid ? (
          <>
            <Link href="/my-orders" className="nex-btn-primary">View my orders</Link>
            <Link href="/courses" className="nex-btn-ghost">Browse more courses</Link>
          </>
        ) : isFailed ? (
          <>
            <Link href={`/cancel?o=${encodeURIComponent(orderNo)}`} className="nex-btn-primary">Retry payment</Link>
            <Link href="/contact" className="nex-btn-ghost">Need help?</Link>
          </>
        ) : (
          <>
            <button
              type="button"
              onClick={() => setPollEpoch((x) => x + 1)}
              className="nex-btn-ghost"
            >
              Refresh status
            </button>
            <Link href="/contact" className="nex-btn-ghost">Need help?</Link>
          </>
        )}
      </div>

      {stillVerifying && attempt + 1 >= POLL_MAX_ATTEMPTS ? (
        <p className="mt-4 text-xs text-nex-muted">
          Still pending? Banks can take a few minutes — we&apos;ll send the confirmation email as soon as the
          gateway settles. You can safely close this tab.
        </p>
      ) : null}
    </section>
  );
}
