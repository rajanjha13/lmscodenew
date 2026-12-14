'use client';

import { useState } from 'react';
import { api } from '@/lib/api';
import { formatINR } from '@/lib/format';

interface OrderResp {
  order_no: string;
  status: string;
  created_at: string;
  amount: number;
  items: { name: string; qty: number; price: number }[];
  shipping?: { mode: string; status?: string; address_line?: string };
}

export default function OrderTrackingPage() {
  const [orderNo, setOrderNo] = useState('');
  const [email, setEmail] = useState('');
  const [loading, setLoading] = useState(false);
  const [err, setErr] = useState('');
  const [order, setOrder] = useState<OrderResp | null>(null);

  const onSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setErr('');
    setOrder(null);
    if (!orderNo.trim() || !email.trim()) {
      setErr('Please enter both order number and email.');
      return;
    }
    setLoading(true);
    try {
      const data = await api.call<OrderResp>(
        `/orders/track?order_no=${encodeURIComponent(orderNo.trim())}&email=${encodeURIComponent(email.trim())}`
      );
      setOrder(data);
    } catch (e: unknown) {
      setErr(e instanceof Error ? e.message : 'Lookup failed.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <section className="container nex-section max-w-3xl">
      <span className="nex-badge">Track an order</span>
      <h1 className="mt-3 font-display text-3xl md:text-4xl font-bold">Where's my order?</h1>
      <p className="mt-2 text-nex-muted">
        Enter the order number from your confirmation email and the email used to place the order.
      </p>

      <form onSubmit={onSubmit} className="nex-card mt-6 p-6 grid sm:grid-cols-3 gap-3">
        <input
          className="rounded-xl border border-nex-line px-3 py-2.5 text-sm"
          placeholder="Order number e.g. NEX-2026-000123"
          value={orderNo}
          onChange={(e) => setOrderNo(e.target.value)}
        />
        <input
          className="rounded-xl border border-nex-line px-3 py-2.5 text-sm"
          placeholder="Email used at checkout"
          value={email}
          onChange={(e) => setEmail(e.target.value)}
        />
        <button type="submit" className="nex-btn-primary" disabled={loading}>
          {loading ? 'Looking…' : 'Track order'}
        </button>
      </form>

      {err ? <p className="mt-4 text-sm text-nex-danger">{err}</p> : null}

      {order ? (
        <div className="nex-card mt-6 p-6">
          <div className="flex items-center justify-between gap-3">
            <div>
              <p className="text-xs text-nex-muted uppercase">Order</p>
              <p className="text-lg font-bold">{order.order_no}</p>
            </div>
            <span className="nex-pill">{order.status}</span>
          </div>
          <p className="text-sm text-nex-muted mt-1">Placed on {order.created_at}</p>

          <ul className="mt-4 divide-y divide-nex-line">
            {order.items.map((it, i) => (
              <li key={i} className="py-2 flex items-center justify-between text-sm">
                <span>{it.name} × {it.qty}</span>
                <span className="font-semibold">{formatINR(it.price)}</span>
              </li>
            ))}
          </ul>
          <div className="mt-3 flex items-center justify-between text-sm">
            <span className="text-nex-muted">Total</span>
            <span className="text-base font-bold">{formatINR(order.amount)}</span>
          </div>

          {order.shipping ? (
            <div className="mt-5 border-t border-nex-line pt-4 text-sm">
              <p className="font-semibold">Shipping</p>
              <p className="text-nex-muted">
                Mode: <strong>{order.shipping.mode}</strong>
                {order.shipping.status ? ` · ${order.shipping.status}` : ''}
              </p>
              {order.shipping.address_line ? (
                <p className="text-nex-muted">{order.shipping.address_line}</p>
              ) : null}
            </div>
          ) : null}
        </div>
      ) : null}
    </section>
  );
}
