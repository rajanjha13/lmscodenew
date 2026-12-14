/**
 * Tiny façade that fans out a single ecommerce event to every loaded pixel
 * (Google Analytics 4, Google Ads, Meta Pixel, TikTok Pixel, etc.).
 *
 * The functions are no-ops if a network's pixel hasn't been loaded — so it's
 * safe to call them unconditionally from any storefront component.
 *
 * Calls are queued via `setTimeout(fn,0)` so a render-time event never blocks
 * paint, and every call is wrapped in try/catch so a third-party crash can't
 * take the page down.
 */

/* eslint-disable @typescript-eslint/no-explicit-any */
declare global {
  interface Window {
    gtag?: (...args: unknown[]) => void;
    fbq?: (...args: unknown[]) => void;
    ttq?: any;
    snaptr?: (...args: unknown[]) => void;
    pintrk?: (...args: unknown[]) => void;
    twq?: (...args: unknown[]) => void;
    lintrk?: (...args: unknown[]) => void;
    dataLayer?: unknown[];
  }
}

interface TrackedItem {
  id: string | number;
  name: string;
  price: number;
  quantity?: number;
  category?: string;
}

const safe = (fn: () => void) => {
  if (typeof window === 'undefined') return;
  setTimeout(() => { try { fn(); } catch (_e) { /* swallow */ } }, 0);
};

/** Page navigation — usually fires automatically, exposed for SPA redirects. */
export function trackPageView(url?: string) {
  safe(() => {
    window.gtag?.('event', 'page_view', { page_path: url });
    window.fbq?.('track', 'PageView');
    window.ttq?.page?.();
    window.snaptr?.('track', 'PAGE_VIEW');
    window.pintrk?.('page');
  });
}

export function trackViewItem(item: TrackedItem, currency = 'INR') {
  safe(() => {
    window.gtag?.('event', 'view_item', {
      currency,
      value: item.price,
      items: [{ item_id: String(item.id), item_name: item.name, price: item.price, item_category: item.category }],
    });
    window.fbq?.('track', 'ViewContent', {
      content_ids: [String(item.id)],
      content_name: item.name,
      content_type: 'product',
      currency,
      value: item.price,
    });
    window.ttq?.track?.('ViewContent', {
      content_id: String(item.id), content_name: item.name, value: item.price, currency,
    });
    window.snaptr?.('track', 'VIEW_CONTENT', { item_ids: [String(item.id)], price: item.price, currency });
    window.pintrk?.('track', 'pagevisit');
  });
}

export function trackAddToCart(item: TrackedItem, currency = 'INR') {
  safe(() => {
    window.gtag?.('event', 'add_to_cart', {
      currency,
      value: item.price * (item.quantity || 1),
      items: [{ item_id: String(item.id), item_name: item.name, price: item.price, quantity: item.quantity || 1, item_category: item.category }],
    });
    window.fbq?.('track', 'AddToCart', {
      content_ids: [String(item.id)],
      content_name: item.name,
      content_type: 'product',
      currency,
      value: item.price,
    });
    window.ttq?.track?.('AddToCart', { content_id: String(item.id), content_name: item.name, value: item.price, currency });
    window.snaptr?.('track', 'ADD_CART', { item_ids: [String(item.id)], price: item.price, currency });
    window.pintrk?.('track', 'addtocart', { value: item.price, currency });
  });
}

export function trackBeginCheckout(items: TrackedItem[], total: number, currency = 'INR') {
  safe(() => {
    window.gtag?.('event', 'begin_checkout', {
      currency,
      value: total,
      items: items.map((i) => ({ item_id: String(i.id), item_name: i.name, price: i.price, quantity: i.quantity || 1 })),
    });
    window.fbq?.('track', 'InitiateCheckout', {
      content_ids: items.map((i) => String(i.id)),
      contents: items.map((i) => ({ id: String(i.id), quantity: i.quantity || 1 })),
      currency,
      value: total,
      num_items: items.length,
    });
    window.ttq?.track?.('InitiateCheckout', {
      contents: items.map((i) => ({ content_id: String(i.id), content_name: i.name, quantity: i.quantity || 1, price: i.price })),
      value: total, currency,
    });
    window.snaptr?.('track', 'START_CHECKOUT', { item_ids: items.map((i) => String(i.id)), price: total, currency });
    window.pintrk?.('track', 'checkout', { value: total, currency, line_items: items });
  });
}

interface PurchasePayload {
  order_id: string;
  total: number;
  currency?: string;
  items?: TrackedItem[];
  /** Google Ads conversion send_to (AW-XXXX/label). Filled by site settings. */
  google_ads_send_to?: string;
}

export function trackPurchase({ order_id, total, currency = 'INR', items = [], google_ads_send_to }: PurchasePayload) {
  safe(() => {
    window.gtag?.('event', 'purchase', {
      transaction_id: order_id,
      value: total,
      currency,
      items: items.map((i) => ({ item_id: String(i.id), item_name: i.name, price: i.price, quantity: i.quantity || 1 })),
    });
    if (google_ads_send_to) {
      window.gtag?.('event', 'conversion', {
        send_to: google_ads_send_to,
        value: total,
        currency,
        transaction_id: order_id,
      });
    }
    window.fbq?.('track', 'Purchase', {
      content_ids: items.map((i) => String(i.id)),
      contents: items.map((i) => ({ id: String(i.id), quantity: i.quantity || 1 })),
      value: total,
      currency,
      num_items: items.length,
    });
    window.ttq?.track?.('CompletePayment', { value: total, currency, order_id });
    window.snaptr?.('track', 'PURCHASE', { item_ids: items.map((i) => String(i.id)), price: total, currency, transaction_id: order_id });
    window.pintrk?.('track', 'checkout', { value: total, currency, order_id });
    window.twq?.('event', 'tw-purchase', { value: total, currency, conversion_id: order_id });
    window.lintrk?.('track', { conversion_id: order_id });
  });
}
