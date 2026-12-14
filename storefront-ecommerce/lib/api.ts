import { API_BASE, API_BROWSER_BASE } from './config';
import type { ApiOk, ApiResp } from './types';

class ApiError extends Error {
  code: string;
  status: number;
  constructor(code: string, message: string, status: number) {
    super(message);
    this.code = code;
    this.status = status;
    this.name = 'ApiError';
  }
}

interface FetchOpts extends RequestInit {
  bearer?: string | null;
  /** When true, returns ApiResp<T> as-is instead of unwrapping data. */
  raw?: boolean;
}

async function call<T>(path: string, opts: FetchOpts = {}): Promise<T> {
  // Use the browser-safe base (same-origin /api/v1 proxy) for client fetches.
  // This avoids client-host WAF/CORS problems when the LMS API is on another origin.
  const base = typeof window !== 'undefined' ? API_BROWSER_BASE : API_BASE;
  const url = path.startsWith('http') ? path : `${base}${path}`;
  const headers = new Headers(opts.headers || {});
  headers.set('Accept', 'application/json');
  if (opts.body && !headers.has('Content-Type') && !(opts.body instanceof FormData)) {
    headers.set('Content-Type', 'application/json');
  }
  if (opts.bearer) {
    headers.set('Authorization', `Bearer ${opts.bearer}`);
  }
  let res: Response;
  try {
    const method = String(opts.method || 'GET').toUpperCase();
    const isPublicRead = method === 'GET' && !opts.bearer;
    res = await fetch(url, {
      ...opts,
      headers,
      mode: 'cors',
      // Public reads revalidate with ETag/Last-Modified instead of repeatedly
      // downloading unchanged JSON. Authenticated and mutating calls never cache.
      cache: opts.cache ?? (isPublicRead ? 'no-cache' : 'no-store'),
      signal: opts.signal ?? AbortSignal.timeout(30_000),
    });
  } catch (networkErr) {
    // Browsers throw a generic TypeError ("Failed to fetch") for CORS,
    // DNS, SSL and connection issues alike. Surface enough context for
    // the user to know they should retry / report the problem rather
    // than silently swallowing the call.
    const detail =
      networkErr instanceof Error ? networkErr.message : String(networkErr);
    throw new ApiError(
      'network',
      `Could not reach the API server. ${detail} (${url})`,
      0,
    );
  }

  let json: unknown;
  try {
    json = await res.json();
  } catch {
    throw new ApiError('bad_response', `Invalid response (${res.status})`, res.status);
  }

  if (opts.raw) {
    return json as T;
  }

  const env = json as ApiResp<T>;
  if (!env || typeof env !== 'object') {
    throw new ApiError('bad_response', 'Empty response.', res.status);
  }
  if (!env.ok) {
    const err = env.error || { code: 'unknown', message: `Request failed (${res.status})` };
    throw new ApiError(err.code, err.message, res.status);
  }
  return (env as ApiOk<T>).data;
}

/** Build-time fetch — uses force-cache and a 5-min revalidate window. */
async function callBuild<T>(path: string): Promise<T> {
  const url = path.startsWith('http') ? path : `${API_BASE}${path}`;
  try {
    const res = await fetch(url, {
      headers: { Accept: 'application/json' },
      next: { revalidate: 300 },
      // Never let an unavailable tenant API stall a static export. The
      // page-level fetchers below already provide safe empty fallbacks and
      // client components refresh the live data after the page loads.
      signal: AbortSignal.timeout(8_000),
    } as RequestInit);
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const env = (await res.json()) as ApiResp<T>;
    if (!env || env.ok !== true) {
      throw new Error(env && 'error' in env ? env.error.message : 'unknown');
    }
    return (env as ApiOk<T>).data;
  } catch (err) {
    // For static export we want builds to succeed even when the API is down;
    // pages that depend on missing data should render a graceful empty state.
    console.warn(`[api] callBuild ${path} failed:`, err);
    throw err;
  }
}

export const api = {
  call,
  callBuild,
  ApiError,
};

export { ApiError };
