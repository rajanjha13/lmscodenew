'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { api } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatINR } from '@/lib/format';

interface OrderRow {
  order_no: string;
  created_at: string;
  status: string;
  amount: number;
  delivery_mode?: string;
  items_count: number;
}

interface OrdersResp { items: OrderRow[] }

export default function MyOrdersPage() {
  const { auth, hydrated } = useAuth();
  const router = useRouter();
  const [rows, setRows] = useState<OrderRow[] | null>(null);
  const [err, setErr] = useState('');
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    if (!hydrated) return;
    if (!auth) {
      router.push('/login?next=/my-orders');
      setLoading(false);
      return;
    }

    let cancelled = false;

    const load = async () => {
      try {
        const data = await api.call<OrdersResp>('/orders', { bearer: auth.token });
        if (cancelled) return;
        setRows(data.items || []);
        setErr('');
      } catch (e: unknown) {
        if (cancelled) return;
        setRows([]);
        setErr(e instanceof Error ? e.message : '');
      } finally {
        if (!cancelled) setLoading(false);
      }
    };

    setLoading(true);
    void load();

    const onRefetch = () => {
      if (document.visibilityState === 'visible') void load();
    };
    window.addEventListener('focus', onRefetch);
    document.addEventListener('visibilitychange', onRefetch);

    return () => {
      cancelled = true;
      window.removeEventListener('focus', onRefetch);
      document.removeEventListener('visibilitychange', onRefetch);
    };
  }, [hydrated, auth, router]);

  if (!hydrated || loading) {
    return <div className="container nex-section text-center text-nex-muted">Loading your orders…</div>;
  }

  return (
    <section className="container nex-section">
      <div className="flex items-center justify-between gap-3 flex-wrap">
        <h1 className="font-display text-3xl font-bold">My orders</h1>
        <Link href="/courses" className="nex-btn-ghost">Browse courses</Link>
      </div>

      {err ? <p className="mt-4 text-sm text-nex-danger">{err}</p> : null}

      {!rows || rows.length === 0 ? (
        <div className="rounded-2xl border border-dashed border-nex-line bg-white/60 p-10 text-center text-nex-muted mt-6">
          No orders yet.
        </div>
      ) : (
        <div className="mt-6 overflow-x-auto nex-card">
          <table className="w-full text-sm">
            <thead className="bg-nex-bg text-nex-muted text-left">
              <tr>
                <th className="px-4 py-3 font-medium">Order</th>
                <th className="px-4 py-3 font-medium">Date</th>
                <th className="px-4 py-3 font-medium">Items</th>
                <th className="px-4 py-3 font-medium">Delivery</th>
                <th className="px-4 py-3 font-medium">Status</th>
                <th className="px-4 py-3 font-medium text-right">Amount</th>
                <th className="px-4 py-3" />
              </tr>
            </thead>
            <tbody>
              {rows.map((r) => (
                <tr key={r.order_no} className="border-t border-nex-line">
                  <td className="px-4 py-3 font-semibold">{r.order_no}</td>
                  <td className="px-4 py-3 text-nex-muted">{r.created_at}</td>
                  <td className="px-4 py-3">{r.items_count}</td>
                  <td className="px-4 py-3 text-nex-muted">{r.delivery_mode || '—'}</td>
                  <td className="px-4 py-3"><span className="nex-pill">{r.status}</span></td>
                  <td className="px-4 py-3 text-right font-semibold">{formatINR(r.amount)}</td>
                  <td className="px-4 py-3 text-right">
                    <Link href={`/my-orders/view?order=${encodeURIComponent(r.order_no)}`} className="nex-link">Open →</Link>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </section>
  );
}
