/**
 * Load Razorpay Checkout.js once (https://checkout.razorpay.com/v1/checkout.js).
 */
export function loadRazorpayScript(): Promise<void> {
  if (typeof window === 'undefined') {
    return Promise.reject(new Error('Razorpay must run in the browser'));
  }
  const w = window as Window & { Razorpay?: unknown };
  if (w.Razorpay) return Promise.resolve();

  return new Promise((resolve, reject) => {
    const existing = document.querySelector('script[data-nex-razorpay="1"]');
    if (existing) {
      existing.addEventListener('load', () => resolve(), { once: true });
      existing.addEventListener('error', () => reject(new Error('Could not load Razorpay')), { once: true });
      return;
    }
    const s = document.createElement('script');
    s.src = 'https://checkout.razorpay.com/v1/checkout.js';
    s.async = true;
    s.dataset.nexRazorpay = '1';
    s.onload = () => resolve();
    s.onerror = () => reject(new Error('Could not load Razorpay Checkout'));
    document.body.appendChild(s);
  });
}

export type RazorpaySuccessResponse = {
  razorpay_order_id: string;
  razorpay_payment_id: string;
  razorpay_signature: string;
};

type RazorpayConstructor = new (options: Record<string, unknown>) => {
  open: () => void;
  on: (event: string, fn: (payload: unknown) => void) => void;
};

export function openRazorpayCheckout(opts: {
  keyId: string;
  orderId: string;
  amountPaise: number;
  currency: string;
  name: string;
  description: string;
  prefill: { name: string; email: string; contact: string };
  notes?: Record<string, string>;
  onSuccess: (res: RazorpaySuccessResponse) => void;
  onFailure: (message: string) => void;
  onDismiss: () => void;
}): void {
  const w = window as Window & { Razorpay?: RazorpayConstructor };
  const Ctor = w.Razorpay;
  if (!Ctor) {
    opts.onFailure('Razorpay is not available. Please refresh and try again.');
    return;
  }

  const options: Record<string, unknown> = {
    key: opts.keyId,
    amount: opts.amountPaise,
    currency: opts.currency || 'INR',
    order_id: opts.orderId,
    name: opts.name,
    description: opts.description,
    prefill: opts.prefill,
    notes: opts.notes || {},
    theme: { color: '#2563eb' },
    modal: {
      ondismiss: () => opts.onDismiss(),
    },
    handler: (response: RazorpaySuccessResponse) => {
      opts.onSuccess(response);
    },
  };

  const rzp = new Ctor(options);
  rzp.on('payment.failed', (payload: unknown) => {
    const p = payload as { error?: { description?: string; reason?: string } };
    const msg = p?.error?.description || p?.error?.reason || 'Payment failed.';
    opts.onFailure(msg);
  });
  rzp.open();
}
