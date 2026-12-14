/**
 * Zoho Payments Embedded Checkout Widget loader & modal helper.
 *
 * Uses Zoho's official client-side JS SDK:
 *   https://static.zohocdn.com/zpay/zpay-js/v1/zpayments.js
 *
 * Falls back cleanly (throws) if the script fails to load or the browser is an
 * in-app webview where popup/iframe UPI switches are unreliable, allowing
 * checkout/page.tsx to seamlessly redirect to Zoho's Hosted Payment Page.
 */

const ZOHO_WIDGET_URL = 'https://static.zohocdn.com/zpay/zpay-js/v1/zpayments.js';

export interface ZohoWidgetConfig {
  api_key: string;
  account_id: string;
  domain: 'IN' | 'US' | 'EU' | string;
}

export interface ZohoCheckoutOptions {
  widget: ZohoWidgetConfig;
  sessionId: string;
  amount: number;
  currency: string;
  orderNo: string;
  description: string;
  customer: {
    name?: string;
    email?: string;
    phone?: string;
  };
}

export interface ZohoPaymentResult {
  payment_id?: string;
  payments_session_id?: string;
  status?: string;
}

declare global {
  interface Window {
    ZPayments?: new (config: {
      account_id: string;
      domain: string;
      otherOptions?: { api_key: string };
    }) => {
      requestPaymentMethod: (opts: Record<string, unknown>) => Promise<ZohoPaymentResult>;
      close?: () => Promise<void> | void;
    };
  }
}

let scriptPromise: Promise<void> | null = null;

/** Detect Instagram / Facebook / WhatsApp in-app webviews where Hosted Page redirect is safer for UPI. */
export function isRestrictedInAppWebview(): boolean {
  if (typeof navigator === 'undefined') return false;
  const ua = navigator.userAgent || '';
  return /Instagram|FBAN|FBAV|FB_IAB|Line\/|Snapchat|Twitter|WebView|wv\)/i.test(ua);
}

export function loadZohoPaymentsScript(): Promise<void> {
  if (typeof window === 'undefined') {
    return Promise.reject(new Error('Zoho widget requires a browser environment.'));
  }
  if (typeof window.ZPayments === 'function') {
    return Promise.resolve();
  }
  if (scriptPromise) return scriptPromise;

  scriptPromise = new Promise<void>((resolve, reject) => {
    const existing = document.querySelector<HTMLScriptElement>(`script[src="${ZOHO_WIDGET_URL}"]`);
    if (existing && typeof window.ZPayments === 'function') {
      resolve();
      return;
    }

    const script = existing || document.createElement('script');
    script.src = ZOHO_WIDGET_URL;
    script.async = true;

    const timer = window.setTimeout(() => {
      scriptPromise = null;
      reject(new Error('Timed out loading Zoho Payments widget.'));
    }, 8000);

    script.onload = () => {
      window.clearTimeout(timer);
      if (typeof window.ZPayments === 'function') {
        resolve();
      } else {
        scriptPromise = null;
        reject(new Error('Zoho Payments widget script loaded without ZPayments constructor.'));
      }
    };
    script.onerror = () => {
      window.clearTimeout(timer);
      scriptPromise = null;
      reject(new Error('Failed to load Zoho Payments widget script.'));
    };

    if (!existing) {
      document.head.appendChild(script);
    }
  });

  return scriptPromise;
}

export async function openZohoEmbeddedCheckout(opts: ZohoCheckoutOptions): Promise<ZohoPaymentResult> {
  await loadZohoPaymentsScript();
  const ZPaymentsCtor = window.ZPayments;
  if (!ZPaymentsCtor) {
    throw new Error('Zoho Payments widget unavailable.');
  }

  const instance = new ZPaymentsCtor({
    account_id: opts.widget.account_id,
    domain: opts.widget.domain || 'IN',
    otherOptions: {
      api_key: opts.widget.api_key,
    },
  });

  const payload: Record<string, unknown> = {
    amount: opts.amount.toFixed(2),
    currency_code: (opts.currency || 'INR').toUpperCase(),
    payments_session_id: opts.sessionId,
    description: opts.description || `Order ${opts.orderNo}`,
    reference_number: opts.orderNo,
    invoice_number: opts.orderNo,
  };

  if (opts.customer.name || opts.customer.email || opts.customer.phone) {
    payload.address = {
      name: opts.customer.name || '',
      email: opts.customer.email || '',
      phone: opts.customer.phone || '',
    };
  }

  try {
    const res = await instance.requestPaymentMethod(payload);
    return res || {};
  } finally {
    try {
      await instance.close?.();
    } catch {
      // Ignore modal cleanup errors
    }
  }
}
