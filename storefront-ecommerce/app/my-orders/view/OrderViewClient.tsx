'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { useRouter, useSearchParams } from 'next/navigation';
import { api } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatCartSelectionSummary } from '@/lib/cartSelections';
import { formatINR } from '@/lib/format';

interface OrderDetail {
  order_no: string;
  created_at: string;
  status: string;
  amount: number;
  subtotal: number;
  discount: number;
  tax: number;
  items: { name: string; qty: number; price: number; selections?: Record<string, unknown> }[];
  shipping?: { mode: string; status?: string; address_line?: string; tracking_url?: string };
  invoice_url?: string;
}

function orderDetailPath(orderNo: string) {
  const q = new URLSearchParams({ order: orderNo });
  return `/my-orders/view?${q.toString()}`;
}

export function OrderViewClient() {
  const searchParams = useSearchParams();
  const orderNo = decodeURIComponent(searchParams.get('order') || searchParams.get('o') || '');
  const { auth, hydrated } = useAuth();
  const router = useRouter();
  const [data, setData] = useState<OrderDetail | null>(null);
  const [err, setErr] = useState('');
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    if (!hydrated) return;
    if (!orderNo) {
      setErr('Missing order number.');
      setLoading(false);
      return;
    }
    if (!auth) {
      const next = orderDetailPath(orderNo);
      router.push(`/login?next=${encodeURIComponent(next)}`);
      return;
    }

    let cancelled = false;

    const load = async () => {
      try {
        const r = await api.call<OrderDetail>(`/orders/${encodeURIComponent(orderNo)}`, { bearer: auth.token });
        if (cancelled) return;
        setData(r);
        setErr('');
      } catch (e: unknown) {
        if (cancelled) return;
        setErr(e instanceof Error ? e.message : 'Order not found.');
      } finally {
        if (!cancelled) setLoading(false);
      }
    };

    setLoading(true);
    void load();

    const onVis = () => {
      if (document.visibilityState === 'visible') void load();
    };
    window.addEventListener('focus', onVis);
    document.addEventListener('visibilitychange', onVis);

    return () => {
      cancelled = true;
      window.removeEventListener('focus', onVis);
      document.removeEventListener('visibilitychange', onVis);
    };
  }, [hydrated, auth, router, orderNo]);

  if (!hydrated || loading) {
    return <div className="container nex-section text-center text-nex-muted">Loading order…</div>;
  }
  if (err || !data) {
    return (
      <div className="container nex-section text-center">
        <p className="text-nex-danger">{err || 'Order not found.'}</p>
        <Link href="/my-orders" className="nex-btn-primary mt-4 inline-flex">Back to orders</Link>
      </div>
    );
  }

  return (
    <section className="container nex-section max-w-3xl">
      <Link href="/my-orders" className="text-sm text-nex-muted hover:text-nex-brand">← All orders</Link>
      <div className="flex items-center justify-between gap-3 flex-wrap mt-3">
        <div>
          <h1 className="font-display text-2xl font-bold">{data.order_no}</h1>
          <p className="text-sm text-nex-muted">Placed on {data.created_at}</p>
        </div>
        <span className="nex-pill">{data.status}</span>
      </div>

      <div className="nex-card mt-6 p-6 text-sm">
        <h2 className="font-semibold mb-3">Items</h2>
        <ul className="divide-y divide-nex-line">
          {data.items.map((it, i) => (
            <li key={i} className="py-3 flex items-center justify-between">
              <div>
                <p className="font-semibold">{it.name}</p>
                {it.selections && Object.keys(it.selections).length > 0 ? (
                  <p className="text-xs text-nex-muted">
                    {formatCartSelectionSummary(it.selections)}
                  </p>
                ) : null}
              </div>
              <span>× {it.qty} · {formatINR(it.price)}</span>
            </li>
          ))}
        </ul>
        <div className="mt-4 grid grid-cols-2 gap-y-1 text-sm">
          <span className="text-nex-muted">Subtotal</span><span className="text-right">{formatINR(data.subtotal)}</span>
          {data.discount > 0 ? (<><span className="text-nex-muted">Discount</span><span className="text-right">-{formatINR(data.discount)}</span></>) : null}
          {data.tax > 0 ? (<><span className="text-nex-muted">Tax</span><span className="text-right">{formatINR(data.tax)}</span></>) : null}
          <span className="font-semibold">Total</span><span className="text-right font-semibold">{formatINR(data.amount)}</span>
        </div>
        {data.invoice_url ? (
          <a href={data.invoice_url} target="_blank" rel="noopener noreferrer" className="nex-btn-ghost mt-5 inline-flex">
            Download invoice (PDF)
          </a>
        ) : null}
      </div>

      {data.shipping ? (
        <div className="nex-card mt-4 p-6 text-sm">
          <h2 className="font-semibold mb-2">Shipping</h2>
          <p>Mode: <strong>{data.shipping.mode}</strong></p>
          {data.shipping.status ? <p>Status: {data.shipping.status}</p> : null}
          {data.shipping.address_line ? <p className="text-nex-muted">{data.shipping.address_line}</p> : null}
          {data.shipping.tracking_url ? (
            <a className="nex-link" href={data.shipping.tracking_url} target="_blank" rel="noopener noreferrer">
              Track with courier ↗
            </a>
          ) : null}
        </div>
      ) : null}
    </section>
  );
}
