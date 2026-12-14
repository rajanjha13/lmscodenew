'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { useCart, readBookDeliveryPref, writeBookDeliveryPref } from '@/lib/cart';
import { useAuth } from '@/lib/auth';
import { api, ApiError } from '@/lib/api';
import { formatINR } from '@/lib/format';
import { trackBeginCheckout } from '@/lib/track';
import { Illustration } from '@/components/Illustration';
import { CheckoutSkeleton } from '@/components/Skeletons';
import { rememberOrderToken } from '@/lib/orderToken';
import { loadRazorpayScript, openRazorpayCheckout } from '@/lib/razorpay';
import {
  isRestrictedInAppWebview,
  openZohoEmbeddedCheckout,
  type ZohoWidgetConfig,
} from '@/lib/zohoPayments';
import { displayLinePrice, quoteRowForCartLine } from '@/lib/quoteLineMatch';
import { cartConvenienceTotal, lineConvenienceTotal } from '@/lib/quoteBreakdown';
import type { QuoteLineWithAddons } from '@/lib/quoteBreakdown';
import { fetchSiteSettingsLive } from '@/lib/livePublicData';

interface QuoteLine extends QuoteLineWithAddons {
  course_name: string;
  line_total: number;
}

interface PhysicalFulfillment {
  has_books: boolean;
  offer_pickup: boolean;
  offer_home: boolean;
}

interface QuoteResp {
  lines: QuoteLine[];
  subtotal: number;
  discount: number;
  tax: number;
  shipping?: number;
  shipping_label?: string;
  total: number;
  delivery_mode: string;
  /** When true, show shipping address fields (home book delivery). */
  needs_shipping_address?: boolean;
  /** Hard-copy book fulfilment options for this cart (from live course config). */
  physical_fulfillment?: PhysicalFulfillment;
  currency: string;
  coupon_code?: string;
  coupon_input?: string;
  coupon_status?: 'none' | 'applied' | 'invalid' | 'expired' | 'min_unmet' | 'exhausted' | 'per_user_limit' | 'unknown';
  coupon_message?: string;
}

interface CheckoutResp {
  gateway?: 'zoho' | 'razorpay';
  order_no: string;
  order_id?: number;
  /** Zoho hosted page */
  redirect_url?: string;
  /** Zoho embedded modal widget config (present when API Key is configured in LMS) */
  zoho_widget?: ZohoWidgetConfig | null;
  session_id?: string;
  /** Razorpay */
  key_id?: string;
  razorpay_order_id?: string;
  amount_paise?: number;
  total: number;
  currency?: string;
  view_token?: string | null;
}

export default function CheckoutPage() {
  const { lines, hydrated, removeLine } = useCart();
  const { auth, hydrated: authHydrated } = useAuth();
  const router = useRouter();

  const [coupon, setCoupon] = useState('');
  const [couponDraft, setCouponDraft] = useState('');
  const [shipping, setShipping] = useState({
    address_line1: '', address_line2: '',
    city: '', state: '', pincode: '', country: 'IN',
  });

  const [quote, setQuote] = useState<QuoteResp | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [err, setErr] = useState('');
  const [step, setStep] = useState<1 | 2 | 3>(1);
  const [instituteName, setInstituteName] = useState('Your Institute');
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

  // Backend sets `needs_shipping_address` and/or `delivery_mode === 'home_delivery'`.
  const needsAddress = Boolean(
    quote?.needs_shipping_address || quote?.delivery_mode === 'home_delivery',
  );

  useEffect(() => {
    let cancelled = false;
    fetchSiteSettingsLive().then((settings) => {
      const name = settings?.brand?.name?.trim();
      if (!cancelled && name) setInstituteName(name);
    });
    return () => { cancelled = true; };
  }, []);

  useEffect(() => {
    if (!hydrated || lines.length === 0) return;
    if (!quote || quote.lines.length !== lines.length) return;
    trackBeginCheckout(
      lines.map((l) => ({
        id: l.course_id,
        name: quoteRowForCartLine(l, quote.lines)?.course_name || l.name,
        price: displayLinePrice(l, quote.lines),
        quantity: 1,
      })),
      quote.subtotal,
    );
  }, [hydrated, lines, quote]);

  useEffect(() => {
    if (!quote?.physical_fulfillment?.has_books) return;
    const p = quote.physical_fulfillment;
    if (p.offer_home && !p.offer_pickup) {
      setBookDelivery('home_delivery');
      writeBookDeliveryPref('home_delivery');
    }
  }, [quote?.physical_fulfillment?.has_books, quote?.physical_fulfillment?.offer_home, quote?.physical_fulfillment?.offer_pickup]);

  useEffect(() => {
    if (!hydrated || lines.length === 0 || !auth?.token) {
      if (!auth?.token) setQuote(null);
      return;
    }
    (async () => {
      try {
        const q = await api.call<QuoteResp>('/cart/quote', {
          method: 'POST',
          bearer: auth.token,
          body: JSON.stringify({
            lines: lines.map((l) => ({ course_id: l.course_id, selections: l.selections })),
            coupon_code: coupon.trim() || undefined,
            delivery_mode: bookDelivery,
          }),
        });
        setQuote(q);
        setErr('');
      } catch (e: unknown) {
        setErr(e instanceof Error ? e.message : 'Could not price your cart.');
      }
    })();
  }, [hydrated, lines, coupon, auth?.token, bookDelivery]);

  const onPay = async (e: React.FormEvent) => {
    e.preventDefault();
    if (submitting) return;
    setErr('');
    if (lines.length === 0) return setErr('Your cart is empty.');
    if (!auth?.token) return setErr('Please sign in to continue.');
    const { name: payName, email: payEmail, phone: payPhone } = auth.student;
    if (needsAddress) {
      const missing = (['address_line1', 'city', 'state', 'pincode'] as const).filter(
        (f) => !shipping[f]?.trim(),
      );
      if (missing.length > 0) {
        return setErr('Please complete the delivery address (' + missing.join(', ') + ').');
      }
    }
    setSubmitting(true);
    let handOffToRazorpay = false;
    try {
      const data = await api.call<CheckoutResp>('/checkout/create', {
        method: 'POST',
        bearer: auth!.token,
        body: JSON.stringify({
          lines: lines.map((l) => ({ course_id: l.course_id, selections: l.selections })),
          coupon_code: coupon.trim() || undefined,
          shipping: needsAddress ? shipping : undefined,
          delivery_mode: bookDelivery,
          // Zoho return URLs — backend validates against the CORS allowlist.
          return_origin: typeof window !== 'undefined' ? window.location.origin : undefined,
        }),
      });
      if (data.order_no && data.view_token) {
        rememberOrderToken(data.order_no, data.view_token);
      }

      const gw = data.gateway === 'zoho' ? 'zoho' : 'razorpay';

      if (gw === 'zoho') {
        const canUseWidget = Boolean(
          data.zoho_widget?.api_key
          && data.zoho_widget?.account_id
          && data.session_id
          && !isRestrictedInAppWebview()
        );
        if (canUseWidget && data.zoho_widget && data.session_id) {
          try {
            const zRes = await openZohoEmbeddedCheckout({
              widget: data.zoho_widget,
              sessionId: data.session_id,
              amount: Number(data.total ?? quote?.total ?? 0),
              currency: (data.currency || quote?.currency || 'INR').toUpperCase(),
              orderNo: data.order_no,
              description: `Order ${data.order_no}`,
              customer: { name: payName, email: payEmail, phone: payPhone },
            });
            // Confirm immediately with backend (server verifies via Zoho retrieve_session)
            const qs = new URLSearchParams({
              o: data.order_no,
              payments_session_id: zRes.payments_session_id || data.session_id,
            });
            if (zRes.payment_id) qs.set('payment_id', zRes.payment_id);
            try {
              await api.call(`/zoho/confirm?${qs.toString()}`);
            } catch {
              // /return page will also re-confirm if needed
            }
            router.push(`/return?${qs.toString()}`);
            return;
          } catch (zErr: unknown) {
            const code = (zErr as { code?: string })?.code || '';
            const msg = zErr instanceof Error ? zErr.message : String((zErr as { message?: string })?.message || '');
            // User explicitly closed the Zoho modal — stay on checkout so they can retry cleanly
            if (/widget_closed|closed|cancel/i.test(code) || /closed|cancel/i.test(msg)) {
              setSubmitting(false);
              return;
            }
            // Any script/load/config error — seamlessly fall back to Hosted Payment Page
            if (data.redirect_url) {
              window.location.href = data.redirect_url;
              return;
            }
            throw zErr;
          }
        }
        if (data.redirect_url) {
          window.location.href = data.redirect_url;
          return;
        }
      }

      if (
        gw === 'razorpay'
        && data.key_id
        && data.razorpay_order_id
        && typeof data.amount_paise === 'number'
      ) {
        await loadRazorpayScript();
        const cur = (data.currency || quote?.currency || 'INR').toUpperCase();
        handOffToRazorpay = true;
        openRazorpayCheckout({
          keyId: data.key_id,
          orderId: data.razorpay_order_id,
          amountPaise: data.amount_paise,
          currency: cur,
          name: instituteName,
          description: `Order ${data.order_no}`,
          prefill: { name: payName, email: payEmail, contact: payPhone },
          notes: { order_no: data.order_no },
          onSuccess: async (res) => {
            try {
              await api.call<{ order_no: string; status: string }>('/checkout/razorpay-verify', {
                method: 'POST',
                bearer: auth!.token,
                body: JSON.stringify({
                  order_no: data.order_no,
                  view_token: data.view_token || undefined,
                  razorpay_order_id: res.razorpay_order_id,
                  razorpay_payment_id: res.razorpay_payment_id,
                  razorpay_signature: res.razorpay_signature,
                }),
              });
              router.push(`/return?o=${encodeURIComponent(data.order_no)}`);
            } catch (ve: unknown) {
              setErr(ve instanceof Error ? ve.message : 'Payment succeeded but confirmation failed. Contact support with your order number.');
            } finally {
              setSubmitting(false);
            }
          },
          onFailure: (msg) => {
            setErr(msg);
            setSubmitting(false);
          },
          onDismiss: () => {
            setSubmitting(false);
          },
        });
        return;
      }

      setErr('Unexpected checkout response from server. Is the payment gateway configured?');
    } catch (e: unknown) {
      if (e instanceof ApiError && e.code === 'incomplete_profile') {
        setErr(
          `${e.message} You can update your profile in My account before trying again.`,
        );
      } else {
        setErr(e instanceof Error ? e.message : 'Could not start payment.');
      }
    } finally {
      if (!handOffToRazorpay) {
        setSubmitting(false);
      }
    }
  };

  if (!hydrated || !authHydrated) {
    return <CheckoutSkeleton />;
  }
  if (lines.length === 0) {
    return (
      <div className="container nex-section text-center max-w-md">
        <Illustration name="empty-cart" className="mx-auto w-56 h-auto" />
        <p className="mt-4 font-semibold text-nex-ink">Nothing to check out yet</p>
        <p className="mt-1 text-sm text-nex-muted">Add a course first, then come back to pay.</p>
        <Link href="/courses" className="nex-btn-primary mt-4 inline-flex">Browse courses</Link>
      </div>
    );
  }

  if (!auth?.token) {
    return (
      <div className="container nex-section text-center max-w-md mx-auto">
        <Illustration name="online-class" className="mx-auto w-56 h-auto" />
        <h1 className="mt-4 font-display text-2xl font-bold text-nex-ink">Sign in to purchase</h1>
        <p className="mt-2 text-sm text-nex-muted">
          Courses are sold to registered students only. Log in to an existing account or create one to continue checkout.
        </p>
        <div className="mt-6 flex flex-col sm:flex-row gap-3 justify-center">
          <Link href="/login?next=/checkout" className="nex-btn-primary inline-flex justify-center">
            Sign in
          </Link>
          <Link
            href="/register?next=/checkout"
            className="inline-flex justify-center rounded-xl border border-nex-line px-5 py-2.5 text-sm font-semibold hover:bg-nex-paper"
          >
            Create account
          </Link>
        </div>
        <p className="mt-6 text-xs text-nex-muted">
          <Link href="/cart" className="nex-link">Back to cart</Link>
        </p>
      </div>
    );
  }

  const validateStep2 = (): boolean => {
    setErr('');
    if (needsAddress) {
      const missing = (['address_line1', 'city', 'state', 'pincode'] as const).filter(
        (f) => !shipping[f]?.trim(),
      );
      if (missing.length > 0) {
        setErr('Please complete the delivery address (' + missing.join(', ') + ').');
        return false;
      }
      if (!/^\d{6}$/.test(shipping.pincode.trim())) {
        setErr('Please enter a valid 6-digit pincode.');
        return false;
      }
    }
    return true;
  };

  const goToStep = (target: 1 | 2 | 3) => {
    if (target > 2 && !validateStep2()) return;
    setErr('');
    setStep(target);
    if (typeof window !== 'undefined') {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  };

  const stepsMeta = [
    { id: 1 as const, label: 'Confirm Items', icon: 'fa-bag-shopping' },
    { id: 2 as const, label: needsAddress || showBookDeliveryChoice ? 'Student & Delivery' : 'Student Details', icon: 'fa-user-check' },
    { id: 3 as const, label: 'Payment', icon: 'fa-lock' },
  ];
  const progressPct = step === 1 ? '0%' : step === 2 ? '50%' : '100%';

  return (
    <section className="container py-8 sm:py-12 max-w-5xl">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-6">
        <div>
          <h1 className="font-display text-2xl sm:text-3xl font-extrabold text-slate-900">Checkout</h1>
          <p className="text-xs sm:text-sm text-slate-500 mt-0.5">Complete your enrollment in 3 quick steps</p>
        </div>
        <span className="inline-flex items-center gap-1.5 self-start rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-semibold text-emerald-700">
          <i className="fa-solid fa-shield-halved" aria-hidden />
          100% Secure Checkout
        </span>
      </div>

      {/* Animated Multi-Step Progress Bar */}
      <div className="mb-8 rounded-2xl border border-slate-200/90 bg-white/90 p-4 sm:p-5 shadow-xs">
        <div className="relative flex items-center justify-between">
          {/* Background Track */}
          <div className="absolute left-6 right-6 top-5 h-1 rounded-full bg-slate-200 -z-0" aria-hidden />
          {/* Animated Active Track */}
          <div
            className="absolute left-6 top-5 h-1 rounded-full bg-nex-brand transition-all duration-500 ease-out -z-0"
            style={{ width: `calc((100% - 3rem) * ${step === 1 ? 0 : step === 2 ? 0.5 : 1})` }}
            aria-hidden
          />

          {stepsMeta.map((s) => {
            const isDone = step > s.id;
            const isActive = step === s.id;
            const canClick = s.id < step;
            return (
              <button
                key={s.id}
                type="button"
                disabled={!canClick && !isActive}
                onClick={() => canClick && goToStep(s.id)}
                className={`relative z-10 flex flex-col items-center gap-2 text-center group ${
                  canClick ? 'cursor-pointer' : 'cursor-default'
                }`}
              >
                <span
                  className={`grid h-10 w-10 place-items-center rounded-full border-2 text-sm font-bold transition-all duration-300 ${
                    isDone
                      ? 'border-emerald-500 bg-emerald-500 text-white shadow-sm'
                      : isActive
                        ? 'border-nex-brand bg-nex-brand text-white ring-4 ring-nex-brand/20 scale-105 shadow-sm'
                        : 'border-slate-200 bg-white text-slate-400'
                  }`}
                >
                  {isDone ? (
                    <i className="fa-solid fa-check" aria-hidden />
                  ) : (
                    <i className={`fa-solid ${s.icon}`} aria-hidden />
                  )}
                </span>
                <span
                  className={`text-[11px] sm:text-xs font-semibold transition-colors ${
                    isActive ? 'text-slate-900' : isDone ? 'text-emerald-700' : 'text-slate-400'
                  }`}
                >
                  {s.label}
                </span>
              </button>
            );
          })}
        </div>
        <div className="sr-only" aria-live="polite">
          Step {step} of 3 ({progressPct})
        </div>
      </div>

      <form onSubmit={onPay} className="grid gap-6 lg:grid-cols-12 items-start">
        <div className="lg:col-span-8 space-y-4">
          {/* STEP 2: Student & Delivery */}
          {step === 2 ? (
            <div key="step-2" className="nex-step-in space-y-4">
              <div className="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs space-y-4">
                <div className="flex items-center justify-between gap-3">
                  <div>
                    <h2 className="font-display text-lg font-bold text-slate-900">Student Account</h2>
                    <p className="text-xs text-slate-500">Your course access and receipt will be linked to this profile.</p>
                  </div>
                  <Link href="/my-account" className="text-xs font-semibold text-nex-brand hover:underline shrink-0">
                    Edit Profile
                  </Link>
                </div>
                <div className="grid gap-3 sm:grid-cols-3 rounded-xl bg-slate-50 border border-slate-100 p-4 text-sm">
                  <div>
                    <span className="block text-[11px] uppercase tracking-wider text-slate-400 font-semibold">Name</span>
                    <span className="font-semibold text-slate-900">{auth.student?.name || 'Student'}</span>
                  </div>
                  <div>
                    <span className="block text-[11px] uppercase tracking-wider text-slate-400 font-semibold">Email</span>
                    <span className="font-medium text-slate-700 break-all">{auth.student?.email || '—'}</span>
                  </div>
                  <div>
                    <span className="block text-[11px] uppercase tracking-wider text-slate-400 font-semibold">Phone</span>
                    <span className="font-medium text-slate-700">{auth.student?.phone || '—'}</span>
                  </div>
                </div>
              </div>

              {showBookDeliveryChoice ? (
                <div className="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs space-y-3">
                  <h2 className="font-display text-base font-bold text-slate-900">Book Delivery Options</h2>
                  <p className="text-xs text-slate-500">
                    Choose how you would like to receive the books included in this order.
                  </p>
                  <div className="grid gap-3 sm:grid-cols-2">
                    <label
                      className={`flex items-start gap-3 cursor-pointer rounded-xl border p-3.5 transition-all ${
                        bookDelivery === 'self_pickup'
                          ? 'border-nex-brand bg-nex-brandSoft/70 ring-1 ring-nex-brand/30'
                          : 'border-slate-200 hover:border-slate-300'
                      }`}
                    >
                      <input
                        type="radio"
                        name="book-fulfillment"
                        className="mt-1 text-nex-brand focus:ring-nex-brand"
                        checked={bookDelivery === 'self_pickup'}
                        onChange={() => { writeBookDeliveryPref('self_pickup'); setBookDelivery('self_pickup'); }}
                      />
                      <span>
                        <span className="font-semibold text-sm text-slate-900 block">Self Pickup</span>
                        <span className="block text-[11px] text-slate-500 mt-0.5">Collect from the center (Free)</span>
                      </span>
                    </label>
                    <label
                      className={`flex items-start gap-3 cursor-pointer rounded-xl border p-3.5 transition-all ${
                        bookDelivery === 'home_delivery'
                          ? 'border-nex-brand bg-nex-brandSoft/70 ring-1 ring-nex-brand/30'
                          : 'border-slate-200 hover:border-slate-300'
                      }`}
                    >
                      <input
                        type="radio"
                        name="book-fulfillment"
                        className="mt-1 text-nex-brand focus:ring-nex-brand"
                        checked={bookDelivery === 'home_delivery'}
                        onChange={() => { writeBookDeliveryPref('home_delivery'); setBookDelivery('home_delivery'); }}
                      />
                      <span>
                        <span className="font-semibold text-sm text-slate-900 block">Home Delivery</span>
                        <span className="block text-[11px] text-slate-500 mt-0.5">Courier to your address</span>
                      </span>
                    </label>
                  </div>
                </div>
              ) : null}

              {needsAddress ? (
                <div className="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs space-y-4">
                  <div>
                    <h2 className="font-display text-base font-bold text-slate-900">Shipping Address</h2>
                    <p className="mt-0.5 text-xs text-slate-500">
                      An item in your order needs to be couriered. Please enter your delivery address.
                    </p>
                  </div>
                  <Field label="Address line 1">
                    <input
                      required
                      value={shipping.address_line1}
                      onChange={(e) => setShipping({ ...shipping, address_line1: e.target.value })}
                      className={inputCls}
                      placeholder="House / flat number, street"
                    />
                  </Field>
                  <Field label="Address line 2 (optional)">
                    <input
                      value={shipping.address_line2}
                      onChange={(e) => setShipping({ ...shipping, address_line2: e.target.value })}
                      className={inputCls}
                      placeholder="Area, landmark"
                    />
                  </Field>
                  <div className="grid gap-3 sm:grid-cols-3">
                    <Field label="City">
                      <input
                        required
                        value={shipping.city}
                        onChange={(e) => setShipping({ ...shipping, city: e.target.value })}
                        className={inputCls}
                      />
                    </Field>
                    <Field label="State">
                      <select
                        required
                        value={shipping.state}
                        onChange={(e) => setShipping({ ...shipping, state: e.target.value })}
                        className={inputCls}
                      >
                        <option value="">Select state…</option>
                        {INDIAN_STATES.map((s) => (
                          <option key={s} value={s}>{s}</option>
                        ))}
                      </select>
                    </Field>
                    <Field label="Pincode">
                      <input
                        required
                        value={shipping.pincode}
                        onChange={(e) => setShipping({ ...shipping, pincode: e.target.value.replace(/\D/g, '').slice(0, 6) })}
                        className={inputCls}
                        inputMode="numeric"
                        pattern="\d{6}"
                        maxLength={6}
                        placeholder="6-digit PIN"
                      />
                    </Field>
                  </div>
                </div>
              ) : null}

              {err ? <p className="text-sm text-nex-danger font-medium">{err}</p> : null}

              <div className="flex items-center justify-between gap-3">
                <button
                  type="button"
                  onClick={() => goToStep(1)}
                  className="nex-btn-ghost px-5 py-2.5 text-sm font-semibold"
                >
                  ← Back
                </button>
                <button
                  type="button"
                  onClick={() => goToStep(3)}
                  className="nex-btn-primary px-7 py-3 text-sm font-bold"
                >
                  Continue to Payment →
                </button>
              </div>
            </div>
          ) : null}

          {/* STEP 1: Confirm Items & Coupon */}
          {step === 1 ? (
            <div key="step-1" className="nex-step-in space-y-4">
              <div className="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs space-y-4">
                <div className="flex items-center justify-between">
                  <h2 className="font-display text-lg font-bold text-slate-900">Review Your Courses</h2>
                  <span className="text-xs font-medium text-slate-500">
                    {lines.length} {lines.length === 1 ? 'item' : 'items'}
                  </span>
                </div>

                <ul className="divide-y divide-slate-100 text-sm">
                  {lines.map((l) => {
                    const ql = quoteRowForCartLine(l, quote?.lines);
                    const title = ql?.course_name || l.name;
                    const lineAmt = displayLinePrice(l, quote?.lines);
                    const conv = lineConvenienceTotal(ql);
                    const coursePortion = Math.max(0, lineAmt - conv);
                    return (
                      <li key={l.id} className="flex justify-between gap-4 py-3.5 first:pt-0 last:pb-0">
                        <div className="min-w-0 flex-1">
                          <span className="block font-semibold text-slate-900">{title}</span>
                          {conv > 0 ? (
                            <span className="mt-0.5 block text-xs text-slate-500">
                              Course {formatINR(coursePortion)} · Convenience fee {formatINR(conv)}
                            </span>
                          ) : null}
                          <button
                            type="button"
                            onClick={() => removeLine(l.id)}
                            className="inline-flex items-center gap-1 text-[11px] text-red-600 hover:text-red-700 hover:bg-red-50 border border-red-100 hover:border-red-200 px-2 py-0.5 rounded-md mt-2 font-semibold transition-all"
                          >
                            <i className="fa-regular fa-trash-can" aria-hidden />
                            Remove
                          </button>
                        </div>
                        <span className="shrink-0 font-bold text-slate-900 whitespace-nowrap tabular-nums">
                          {formatINR(lineAmt)}
                        </span>
                      </li>
                    );
                  })}
                </ul>

                <div className="pt-4 border-t border-slate-100">
                  <label className="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                    Promo / Coupon Code
                  </label>
                  {coupon ? (
                    <div className="flex items-center justify-between gap-2 rounded-xl border border-emerald-300 bg-emerald-50 px-3.5 py-2.5">
                      <span className="text-sm font-bold text-emerald-900 flex items-center gap-2">
                        <i className="fa-solid fa-tag" aria-hidden />
                        {coupon}
                      </span>
                      <button
                        type="button"
                        onClick={() => { setCoupon(''); setCouponDraft(''); }}
                        className="text-xs font-semibold text-emerald-900 underline"
                      >
                        Remove
                      </button>
                    </div>
                  ) : (
                    <div className="flex gap-2">
                      <input
                        value={couponDraft}
                        onChange={(e) => setCouponDraft(e.target.value.toUpperCase())}
                        className={inputCls}
                        placeholder="e.g. WELCOME10"
                        style={{ textTransform: 'uppercase' }}
                      />
                      <button
                        type="button"
                        onClick={() => setCoupon(couponDraft.trim())}
                        className="rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm font-semibold text-slate-800 hover:bg-slate-100 transition-colors shrink-0"
                        disabled={!couponDraft.trim()}
                      >
                        Apply
                      </button>
                    </div>
                  )}
                  {quote?.coupon_input && quote.coupon_status && quote.coupon_status !== 'applied' ? (
                    <p className="mt-1.5 text-xs text-nex-danger">{quote.coupon_message || 'Coupon could not be applied.'}</p>
                  ) : null}
                  {quote?.coupon_status === 'applied' && quote.discount > 0 ? (
                    <p className="mt-1.5 text-xs font-semibold text-emerald-700">
                      You saved {formatINR(quote.discount)} with this coupon!
                    </p>
                  ) : null}
                </div>
              </div>

              <div className="flex items-center justify-between gap-3">
                <Link
                  href="/cart"
                  className="nex-btn-ghost px-5 py-2.5 text-sm font-semibold"
                >
                  ← Back to Cart
                </Link>
                <button
                  type="button"
                  onClick={() => goToStep(2)}
                  className="nex-btn-primary px-7 py-3 text-sm font-bold"
                >
                  {needsAddress || showBookDeliveryChoice ? 'Continue to Delivery →' : 'Continue to Details →'}
                </button>
              </div>
            </div>
          ) : null}

          {/* STEP 3: Payment */}
          {step === 3 ? (
            <div key="step-3" className="nex-step-in space-y-4">
              <div className="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs space-y-5">
                <div>
                  <h2 className="font-display text-lg font-bold text-slate-900">Complete Payment</h2>
                  <p className="text-xs text-slate-500 mt-0.5">
                    Review your details and click Pay Now to launch the secure payment gateway.
                  </p>
                </div>

                <div className="grid gap-3 sm:grid-cols-2 text-xs">
                  <div className="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                    <span className="font-bold uppercase tracking-wider text-slate-400 block mb-1">Student</span>
                    <p className="font-semibold text-slate-900">{auth.student?.name}</p>
                    <p className="text-slate-600">{auth.student?.email}</p>
                    <p className="text-slate-600">{auth.student?.phone}</p>
                  </div>
                  {needsAddress ? (
                    <div className="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                      <span className="font-bold uppercase tracking-wider text-slate-400 block mb-1">Shipping To</span>
                      <p className="font-semibold text-slate-900">{shipping.address_line1}</p>
                      <p className="text-slate-600">
                        {shipping.city}, {shipping.state} — {shipping.pincode}
                      </p>
                    </div>
                  ) : (
                    <div className="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                      <span className="font-bold uppercase tracking-wider text-slate-400 block mb-1">Access Type</span>
                      <p className="font-semibold text-slate-900">Instant Digital Enrollment</p>
                      <p className="text-slate-600">Access unlocked immediately after payment</p>
                    </div>
                  )}
                </div>

                <div className="rounded-xl border border-slate-200 bg-slate-50/70 p-4 flex flex-wrap items-center justify-between gap-3">
                  <div className="flex items-center gap-2.5 text-xs text-slate-600">
                    <i className="fa-solid fa-lock text-emerald-600 text-sm" aria-hidden />
                    <span>256-bit SSL encrypted · UPI, Cards, NetBanking &amp; Wallets</span>
                  </div>
                </div>

                {err ? <p className="text-sm text-nex-danger font-medium">{err}</p> : null}

                <div className="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
                  <button
                    type="button"
                    onClick={() => goToStep(2)}
                    className="nex-btn-ghost px-5 py-2.5 text-sm font-semibold justify-center"
                  >
                    ← Back to Review
                  </button>
                  <button
                    type="submit"
                    disabled={submitting || !quote}
                    className="nex-btn-primary px-8 py-3.5 text-sm font-bold justify-center"
                  >
                    {submitting ? 'Starting payment…' : `Pay ${quote ? formatINR(quote.total) : ''} →`}
                  </button>
                </div>
              </div>
            </div>
          ) : null}
        </div>

        {/* Persistent Order Summary Sidebar */}
        <aside className="lg:col-span-4 rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs lg:sticky lg:top-24">
          <h2 className="font-display text-base font-bold text-slate-900 pb-3 border-b border-slate-100">
            Price Summary
          </h2>
          {quote ? (
            <div className="mt-4 grid grid-cols-2 text-sm gap-y-2">
              {(() => {
                const convSum = cartConvenienceTotal(quote.lines);
                if (convSum <= 0) {
                  return (
                    <>
                      <span className="text-slate-500">Subtotal ({lines.length} {lines.length === 1 ? 'item' : 'items'})</span>
                      <span className="text-right tabular-nums font-medium text-slate-900">{formatINR(quote.subtotal)}</span>
                    </>
                  );
                }
                const itemsOnly = Math.max(0, quote.subtotal - convSum);
                return (
                  <>
                    <span className="text-slate-500">Item total</span>
                    <span className="text-right tabular-nums font-medium text-slate-900">{formatINR(itemsOnly)}</span>
                    <span className="text-slate-500">Convenience fee</span>
                    <span className="text-right tabular-nums font-medium text-slate-900">{formatINR(convSum)}</span>
                  </>
                );
              })()}
              {quote.discount > 0 ? (
                <>
                  <span className="text-emerald-700 font-medium">Coupon Discount</span>
                  <span className="text-right text-emerald-700 font-semibold">-{formatINR(quote.discount)}</span>
                </>
              ) : null}
              {quote.tax > 0 ? (
                <>
                  <span className="text-slate-500">Tax</span>
                  <span className="text-right font-medium text-slate-900">{formatINR(quote.tax)}</span>
                </>
              ) : null}
              {quote.shipping && quote.shipping > 0 ? (
                <>
                  <span className="text-slate-500">{quote.shipping_label || 'Shipping'}</span>
                  <span className="text-right font-medium text-slate-900">{formatINR(quote.shipping)}</span>
                </>
              ) : quote.delivery_mode === 'home_delivery' ? (
                <>
                  <span className="text-slate-500">{quote.shipping_label || 'Shipping'}</span>
                  <span className="text-right text-emerald-700 font-semibold">Free</span>
                </>
              ) : null}
              <div className="col-span-2 border-t border-slate-100 my-1" />
              <span className="font-display font-bold text-base text-slate-900">Total Payable</span>
              <span className="text-right font-display font-extrabold text-lg text-nex-brand tabular-nums">
                {formatINR(quote.total)}
              </span>
            </div>
          ) : (
            <p className="mt-4 text-xs text-slate-500">Calculating total…</p>
          )}
        </aside>
      </form>
    </section>
  );
}

const inputCls = 'w-full rounded-xl border border-nex-line px-3 py-2.5 text-sm';

function Field({ label, children }: { label: string; children: React.ReactNode }) {
  return (
    <label className="block">
      <span className="text-xs font-semibold text-nex-ink">{label}</span>
      <div className="mt-1">{children}</div>
    </label>
  );
}

const INDIAN_STATES = [
  'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh',
  'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jharkhand',
  'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur',
  'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Punjab',
  'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura',
  'Uttar Pradesh', 'Uttarakhand', 'West Bengal',
  'Andaman and Nicobar Islands', 'Chandigarh',
  'Dadra and Nagar Haveli and Daman and Diu', 'Delhi', 'Jammu and Kashmir',
  'Ladakh', 'Lakshadweep', 'Puducherry',
];
