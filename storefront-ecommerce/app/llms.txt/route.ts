import { API_BASE } from '@/lib/config';
import { getSiteSettings, resolveSiteBaseUrl } from '@/lib/fetchers';

/**
 * https://llmstxt.org/ — short Markdown index for LLM crawlers.
 *
 * Snapshotted at build time from the LMS endpoint
 * `${API_BASE}/seo/llms.txt`, which already knows the brand name, contact
 * info, course catalog, library and blog. If the LMS is unreachable at
 * build time we still emit a minimal stub so robots get a valid file.
 */
export const dynamic = 'force-static';
export const revalidate = false;

export async function GET() {
  let body = '';
  if (API_BASE) {
    try {
      const r = await fetch(`${API_BASE}/seo/llms.txt`, {
        headers: { Accept: 'text/plain' },
        cache: 'no-store',
      });
      if (r.ok) body = await r.text();
    } catch {
      /* fall through to stub */
    }
  }
  if (!body || body.trim().length < 32) {
    body = await stubLlms();
  }
  return new Response(body, {
    headers: {
      'Content-Type': 'text/plain; charset=utf-8',
      'Cache-Control': 'public, max-age=3600',
    },
  });
}

async function stubLlms(): Promise<string> {
  const [rawBase, settings] = await Promise.all([resolveSiteBaseUrl(), getSiteSettings()]);
  const base = (rawBase || 'https://localhost').replace(/\/$/, '');
  const brandName = settings.brand.name?.trim() || 'NEX Edu Classes';
  const tagline =
    settings.brand.tagline?.trim() ||
    'Online & offline coaching, structured courses, study notes, and student support.';
  return [
    `# ${brandName}`,
    '',
    `> ${tagline}`,
    '',
    '## Site',
    '',
    `- [Home](${base}/)`,
    `- [Courses](${base}/courses/)`,
    `- [Free book library](${base}/free-books/)`,
    `- [Blog](${base}/blog/)`,
    `- [About us](${base}/about/)`,
    `- [Contact us](${base}/contact/)`,
    '',
    '## Optional',
    '',
    `- [Sitemap](${base}/sitemap.xml)`,
    `- [llms-full.txt](${base}/llms-full.txt): expanded variant.`,
    '',
  ].join('\n');
}
