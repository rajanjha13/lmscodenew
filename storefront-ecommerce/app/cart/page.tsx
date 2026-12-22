'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { useCart, readBookDeliveryPref, writeBookDeliveryPref } from '@/lib/cart';
import { formatCartSelectionSummary } from '@/lib/cartSelections';
import { api } from '@/lib/api';
import { formatINR } from '@/lib/format';
import { displayLinePrice, quoteRowForCartLine } from '@/lib/quoteLineMatch';
import { cartConvenienceTotal, lineConvenienceTotal } from '@/lib/quoteBreakdown';
import type { QuoteLineWithAddons } from '@/lib/quoteBreakdown';
import { Illustration } from '@/components/Illustration';

interface PhysicalFulfillment {
  has_books: boolean;
  offer_pickup: boolean;
  offer_home: boolean;
}

interface QuoteResp {
  lines: (QuoteLineWithAddons & { course_name: string; image?: string; mode?: string })[];
  subtotal: number;
  discount: number;
  tax: number;
  shipping?: number;
  shipping_label?: string;
  total: number;
  delivery_mode: string;
  needs_shipping_address?: boolean;
  physical_fulfillment?: PhysicalFulfillment;
  currency: string;
}

export default function CartPage() {
  const { lines, hydrated, removeLine, empty } = useCart();
  const [quote, setQuote] = useState<QuoteResp | null>(null);
  const [err, setErr] = useState('');
  const [bookDelivery, setBookDelivery] = useState<'self_pickup' | 'home_delivery'>(() =>
    typeof window !== 'undefined' ? readBookDeliveryPref() : 'self_pickup',
  );

  const explicitDelivery = (() => {
    for (const l of lines) {
      const picks = (l.selections as Record<string, unknown> | undefined)?.picks as Record<string, Record<string, unknown>> | undefined;
      if (!picks || typeof picks !== 'object') continue;
      for (const entry of Object.values(picks)) {
        if (!entry || typeof entry !== 'object') continue;
        const gLabel = String(entry.label || '').toLowerCase();
        const choice = entry.choice as Record<string, unknown> | undefined;
        const cLabel = String(choice?.label || '').toLowerCase();
        const cSku = String(choice?.sku || '').toLowerCase();
        if (gLabel.includes('delivery') || gLabel.includes('shipping') || cSku === 'ship_home' || cSku === 'ship_pickup') {
          if (cSku === 'ship_home' || cLabel.includes('home')) return 'home_delivery' as const;
          if (cSku === 'ship_pickup' || cLabel.includes('pickup') || cLabel.includes('self')) return 'self_pickup' as const;
        }
      }
    }
    return null;
  })();

  const pf = quote?.physical_fulfillment;
  const showBookDeliveryChoice = Boolean(!explicitDelivery && pf?.has_books && pf?.offer_pickup && pf?.offer_home);

  useEffect(() => {
    if (explicitDelivery && explicitDelivery !== bookDelivery) {
      setBookDelivery(explicitDelivery);
      writeBookDeliveryPref(explicitDelivery);
    }
  }, [explicitDelivery, bookDelivery]);

  useEffect(() => {
    if (!quote?.physical_fulfillment?.has_books) return;
    const p = quote.physical_fulfillment;
    if (p.offer_home && !p.offer_pickup) {
      setBookDelivery('home_delivery');
      writeBookDeliveryPref('home_delivery');
    }
  }, [quote?.physical_fulfillment?.has_books, quote?.physical_fulfillment?.offer_home, quote?.physical_fulfillment?.offer_pickup]);

  useEffect(() => {
    if (!hydrated) return;
    if (lines.length === 0) {
      setQuote(null);
      return;
    }
    (async () => {
      try {
        const q = await api.call<QuoteResp>('/cart/quote', {
          method: 'POST',
          body: JSON.stringify({
            lines: lines.map((l) => ({ course_id: l.course_id, selections: l.selections })),
            delivery_mode: bookDelivery,
          }),
        });
        setQuote(q);
        setErr('');
      } catch (e: unknown) {
        setErr(e instanceof Error ? e.message : 'Could not price your cart.');
      }
    })();
  }, [hydrated, lines, bookDelivery]);

  if (!hydrated) {
    return <div className="container nex-section text-center text-nex-muted">Loading cart…</div>;
  }

  return (
    <section className="container nex-section">
      <h1 className="font-display text-3xl font-bold">Your cart</h1>

      {lines.length === 0 ? (
        <div className="rounded-2xl border border-dashed border-nex-line bg-white/60 p-10 text-center mt-6">
          <Illustration name="empty-cart" className="mx-auto w-64 h-auto" />
          <p className="mt-4 font-display text-xl font-semibold text-nex-ink">Your cart is empty</p>
          <p className="mt-1 text-sm text-nex-muted">Pick a course and we&apos;ll set you up in minutes.</p>
          <Link href="/courses" className="nex-btn-primary mt-5 inline-flex">Browse courses</Link>
        </div>
      ) : (
        <div className="grid lg:grid-cols-3 gap-6 mt-6">
          <div className="lg:col-span-2 space-y-3">
            {lines.map((l, i) => (
              <div key={l.id} className="nex-card p-4 flex items-start gap-4">
                {l.image ? (
                  // eslint-disable-next-line @next/next/no-img-element
                  <img src={l.image} alt={l.name} className="w-16 h-20 object-cover object-top rounded-xl border border-nex-line shrink-0" loading="lazy" decoding="async" />
                ) : null}
                <div className="flex-1">
                  <Link href={`/course/?slug=${l.course_slug}`} className="font-semibold hover:text-nex-brand">{l.name}</Link>
                  {(() => {
                    const summary = formatCartSelectionSummary(l.selections as Record<string, unknown>);
                    return summary ? <p className="text-xs text-nex-muted mt-0.5">{summary}</p> : null;
                  })()}
                </div>
                <div className="text-right">
                  {(() => {
                    const ql = quoteRowForCartLine(l, quote?.lines);
                    const total = displayLinePrice(l, quote?.lines);
                    const conv = lineConvenienceTotal(ql);
                    const coursePart = Math.max(0, total - conv);
                    return (
                      <>
                        <p className="font-semibold tabular-nums">{formatINR(total)}</p>
                        {conv > 0 ? (
                          <p className="text-[11px] text-nex-muted mt-0.5 tabular-nums">
                            {formatINR(coursePart)} + {formatINR(conv)} fee
                          </p>
                        ) : null}
                      </>
                    );
                  })()}
                  <button
                    onClick={() => removeLine(l.id)}
                    className="flex items-center justify-end gap-1 text-xs text-red-600 hover:text-red-700 hover:bg-red-50 border border-red-200 hover:border-red-300 px-2.5 py-1.5 rounded-lg mt-2 font-semibold transition-all ml-auto"
                  >
                    <svg className="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.5} d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                    Remove
                  </button>
                </div>
              </div>
            ))}
            <button onClick={empty} className="text-xs text-nex-muted hover:text-nex-danger mt-2">
              Clear cart
            </button>
            {showBookDeliveryChoice ? (
              <div className="nex-card p-6 space-y-3 mt-4">
                <h3 className="font-semibold text-sm text-nex-ink">Book delivery options</h3>
                <p className="text-xs text-nex-muted">Choose how you would like to receive the books included in this course. You can change this at checkout.</p>
                <div className="grid gap-3 sm:grid-cols-2">
                  <label className={`flex items-start gap-3 cursor-pointer rounded-xl border p-3 transition-all ${bookDelivery === 'self_pickup' ? 'border-nex-brand bg-nex-brandSoft' : 'border-nex-line hover:bg-nex-paper'}`}>
                    <input
                      type="radio"
                      name="cart-book-fulfillment"
                      className="mt-1 text-nex-brand focus:ring-nex-brand"
                      checked={bookDelivery === 'self_pickup'}
                      onChange={() => { writeBookDeliveryPref('self_pickup'); setBookDelivery('self_pickup'); }}
                    />
                    <span>
                      <span className="font-semibold text-sm text-nex-ink block">Self pickup</span>
                      <span className="block text-[11px] text-nex-muted mt-0.5">Collect from our center (Free)</span>
                    </span>
                  </label>
                  <label className={`flex items-start gap-3 cursor-pointer rounded-xl border p-3 transition-all ${bookDelivery === 'home_delivery' ? 'border-nex-brand bg-nex-brandSoft' : 'border-nex-line hover:bg-nex-paper'}`}>
                    <input
                      type="radio"
                      name="cart-book-fulfillment"
                      className="mt-1 text-nex-brand focus:ring-nex-brand"
                      checked={bookDelivery === 'home_delivery'}
                      onChange={() => { writeBookDeliveryPref('home_delivery'); setBookDelivery('home_delivery'); }}
                    />
                    <span>
                      <span className="font-semibold text-sm text-nex-ink block">Home delivery</span>
                      <span className="block text-[11px] text-nex-muted mt-0.5">Courier to your address</span>
                    </span>
                  </label>
                </div>
              </div>
            ) : null}
          </div>
          <aside className="nex-card p-6 self-start">
            <h2 className="font-semibold mb-3">Order summary</h2>
            {err ? <p className="text-sm text-nex-danger mb-3">{err}</p> : null}
            {quote ? (
              <div className="mt-4 grid grid-cols-2 text-sm gap-y-1">
                {(() => {
                  const convSum = cartConvenienceTotal(quote.lines);
                  if (convSum <= 0) {
                    return (
                      <>
                        <span className="text-nex-muted">Subtotal</span>
                        <span className="text-right tabular-nums">{formatINR(quote.subtotal)}</span>
                      </>
                    );
                  }
                  const itemsOnly = Math.max(0, quote.subtotal - convSum);
                  return (
                    <>
                      <span className="text-nex-muted">Item total</span>
                      <span className="text-right tabular-nums">{formatINR(itemsOnly)}</span>
                      <span className="text-nex-muted">Convenience fee</span>
                      <span className="text-right tabular-nums">{formatINR(convSum)}</span>
                      <span className="col-span-2 -mt-0.5 mb-1 text-[10px] leading-tight text-nex-muted">
                        Payment &amp; handling on applicable courses
                      </span>
                    </>
                  );
                })()}
                {quote.discount > 0 ? (<><span className="text-nex-muted">Discount</span><span className="text-right">-{formatINR(quote.discount)}</span></>) : null}
                {quote.tax > 0 ? (<><span className="text-nex-muted">Tax</span><span className="text-right">{formatINR(quote.tax)}</span></>) : null}
                {quote.shipping && quote.shipping > 0 ? (
                  <>
                    <span className="text-nex-muted">{quote.shipping_label || 'Shipping'}</span>
                    <span className="text-right">{formatINR(quote.shipping)}</span>
                  </>
                ) : quote.delivery_mode === 'home_delivery' ? (
                  <>
                    <span className="text-nex-muted">{quote.shipping_label || 'Shipping'}</span>
                    <span className="text-right text-emerald-700">Free</span>
                  </>
                ) : null}
                <span className="font-semibold mt-2">Total</span><span className="text-right font-semibold mt-2">{formatINR(quote.total)}</span>
              </div>
            ) : (
              <p className="text-sm text-nex-muted mt-4">Pricing will appear once we recompute your cart.</p>
            )}
            {quote?.needs_shipping_address || quote?.delivery_mode === 'home_delivery' ? (
              <p className="mt-3 text-xs text-nex-muted">
                We&apos;ll collect your shipping address on the next step.
              </p>
            ) : null}
            <Link href="/checkout" className="nex-btn-primary w-full mt-5 inline-flex justify-center">
              Proceed to checkout
            </Link>
          </aside>
        </div>
      )}
    </section>
  );
}
