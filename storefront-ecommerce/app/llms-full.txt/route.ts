import { API_BASE } from '@/lib/config';
import { resolveSiteBaseUrl } from '@/lib/fetchers';

/**
 * Long-form llms.txt with every published course, library entry and blog
 * post inlined. Snapshotted at build time from the LMS endpoint
 * `${API_BASE}/seo/llms-full.txt`.
 */
export const dynamic = 'force-static';
export const revalidate = false;

export async function GET() {
  let body = '';
  if (API_BASE) {
    try {
      const r = await fetch(`${API_BASE}/seo/llms-full.txt`, {
        headers: { Accept: 'text/plain' },
        cache: 'no-store',
      });
      if (r.ok) body = await r.text();
    } catch {
      /* fall through */
    }
  }
  if (!body || body.trim().length < 32) {
    const base = ((await resolveSiteBaseUrl()) || 'https://localhost').replace(/\/$/, '');
    body =
      '# Full index unavailable.\n\n' +
      `Visit [${base}/sitemap.xml](${base}/sitemap.xml) for the canonical URL list.\n`;
  }
  return new Response(body, {
    headers: {
      'Content-Type': 'text/plain; charset=utf-8',
      'Cache-Control': 'public, max-age=21600',
    },
  });
}
