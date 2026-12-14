import type { MetadataRoute } from 'next';
import { resolveSiteBaseUrl } from '@/lib/fetchers';

/** Required for `output: 'export'` — robots must be fully static at build time. */
export const dynamic = 'force-static';

/**
 * Storefront robots policy.
 *
 * - Search engines: full crawl, except personal-area pages and tracker
 *   query strings that produce duplicate URLs.
 * - AI crawlers (ChatGPT, Perplexity, Claude, Gemini, Bing CoPilot, etc.):
 *   explicitly allow so the brand surfaces in AI-powered search.
 * - References sitemap.xml + llms.txt so discovery is one fetch away.
 */
export default async function robots(): Promise<MetadataRoute.Robots> {
  const raw = await resolveSiteBaseUrl();
  const base = (raw || 'https://localhost').replace(/\/$/, '');
  if (process.env.NEXT_PUBLIC_NOINDEX === 'true') {
    return { rules: [{ userAgent: '*', disallow: '/' }] };
  }

  const baseUrl = new URL(base);
  const pathPrefix = baseUrl.pathname === '/' ? '' : baseUrl.pathname.replace(/\/$/, '');
  const withPrefix = (path: string) => `${pathPrefix}${path}` || '/';

  const personalAreaDisallow = [
    '/cart',
    '/checkout',
    '/my-account',
    '/my-orders',
    '/order-tracking',
    '/login',
    '/register',
    '/forgot-password',
    '/return',
    '/cancel',
  ].map(withPrefix);
  const trackerQueryDisallow = ['/*?utm_*', '/*?ref=*', '/*?gclid=*', '/*?fbclid=*'];

  const aiAgents = [
    'GPTBot',
    'OAI-SearchBot',
    'ChatGPT-User',
    'PerplexityBot',
    'Perplexity-User',
    'ClaudeBot',
    'Claude-User',
    'anthropic-ai',
    'Google-Extended',
    'Applebot-Extended',
    'Bytespider',
    'Amazonbot',
    'CCBot',
    'cohere-ai',
    'YouBot',
    'meta-externalagent',
    'DuckAssistBot',
  ];

  return {
    rules: [
      {
        userAgent: 'Googlebot',
        allow: withPrefix('/'),
        disallow: personalAreaDisallow,
      },
      {
        userAgent: 'Googlebot-Image',
        allow: withPrefix('/'),
      },
      {
        userAgent: '*',
        allow: withPrefix('/'),
        disallow: [...personalAreaDisallow, ...trackerQueryDisallow],
      },
      ...aiAgents.map((ua) => ({
        userAgent: ua,
        allow: withPrefix('/'),
        disallow: personalAreaDisallow,
      })),
    ],
    sitemap: [`${base}/sitemap.xml`],
    host: baseUrl.origin,
  };
}
