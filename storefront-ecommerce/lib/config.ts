/** Runtime config for the storefront (white-label / SaaS friendly).
 *
 * - **Never** ship a customer build with another tenant’s API URL baked in.
 *   Set `NEXT_PUBLIC_API_BASE` at build time (e.g. `https://lms.client.com/api/v1`).
 * - For same-origin installs (storefront reverse-proxies `/api/v1` to the LMS),
 *   you may set `NEXT_PUBLIC_API_BASE=/api/v1` — browser fetches stay on the
 *   public marketing domain so end users never see your central LMS hostname
 *   in the address bar (the Network tab still shows the resolved host unless
 *   the proxy is truly same-origin).
 * - Canonical site URL: prefer `NEXT_PUBLIC_SITE_URL`, or rely on
 *   `resolveSiteBaseUrl()` in `@/lib/fetchers` (reads Admin → Website Builder →
 *   Public site URL from `/site/settings`).
 */

function trimSlash(s: string): string {
  return s.replace(/\/+$/, '').trim();
}

const apiFromEnv = trimSlash(process.env.NEXT_PUBLIC_API_BASE || process.env.API_BASE || '');
// Separate browser-safe base (routes through same-origin PHP proxy to avoid CORS/WAF).
// If not set, falls back to API_BASE (which works for build-time SSG but not always browser).
const apiBrowserFromEnv = trimSlash(process.env.NEXT_PUBLIC_API_BROWSER_BASE || '');

/** Absolute API root used at BUILD TIME (Node.js SSG/SSR). Must be absolute URL. */
export const API_BASE: string =
  apiFromEnv ||
  (process.env.NODE_ENV === 'development' ? 'http://127.0.0.1:8080/api/v1' : '');

/**
 * API root used in the BROWSER (client-side fetches).
 * Defaults to `/api/v1` which Apache rewrites to the PHP proxy,
 * bypassing Hostinger WAF/CORS restrictions on cross-origin calls.
 */
export const API_BROWSER_BASE: string =
  apiBrowserFromEnv ||
  API_BASE ||
  '/api/v1';

/**
 * Optional explicit public site origin for metadata / JSON-LD. When empty,
 * use `resolveSiteBaseUrl()` so the admin-configured storefront URL drives SEO.
 */
export const SITE_URL: string = trimSlash(process.env.NEXT_PUBLIC_SITE_URL || '');

/** Derived default for the LMS portal — only when `NEXT_PUBLIC_API_BASE` is an absolute URL. */
export const LMS_PORTAL_FALLBACK: string =
  API_BASE && !API_BASE.startsWith('/')
    ? API_BASE.replace(/\/api\/v\d+\/?$/i, '')
    : '';

export const TOKEN_STORAGE_KEY = 'nexedu_auth_v1';
export const CART_STORAGE_KEY = 'nexedu_cart_v1';
/** Session preference for hard-copy book fulfilment (cart ↔ checkout). */
export const BOOK_DELIVERY_STORAGE_KEY = 'nexedu_book_delivery_v1';
