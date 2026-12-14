/**
 * Per-order opaque token returned by `POST /api/v1/checkout/create`.
 *
 * Used so a guest buyer can:
 *  - read their own order on /return without having an LMS account
 *  - retry a cancelled / failed payment from /cancel without re-entering details
 *
 * Stored in sessionStorage (cleared on tab close) keyed by order_no so the
 * token never crosses tabs or persists past the current shopping session.
 * Falls back to in-memory map when sessionStorage is unavailable (SSR /
 * privacy mode).
 */

const PREFIX = 'nex_order_token:';
const memory: Record<string, string> = {};

function safeStorage(): Storage | null {
  if (typeof window === 'undefined') return null;
  try {
    const s = window.sessionStorage;
    const k = '__nex_probe__';
    s.setItem(k, '1');
    s.removeItem(k);
    return s;
  } catch {
    return null;
  }
}

export function rememberOrderToken(orderNo: string, token: string | null | undefined) {
  if (!orderNo || !token) return;
  const s = safeStorage();
  if (s) s.setItem(PREFIX + orderNo, token);
  else memory[orderNo] = token;
}

export function recallOrderToken(orderNo: string): string | null {
  if (!orderNo) return null;
  const s = safeStorage();
  const v = s ? s.getItem(PREFIX + orderNo) : memory[orderNo] || null;
  return v && v.length > 0 ? v : null;
}

export function forgetOrderToken(orderNo: string) {
  if (!orderNo) return;
  const s = safeStorage();
  if (s) s.removeItem(PREFIX + orderNo);
  delete memory[orderNo];
}
