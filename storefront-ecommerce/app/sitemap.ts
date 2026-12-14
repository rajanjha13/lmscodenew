import type { MetadataRoute } from 'next';
import {
  getBlogPosts,
  getCourses,
  getLibraryCourses,
  resolveSiteBaseUrl,
} from '@/lib/fetchers';

/** Required for `output: 'export'` — sitemap is generated once at build time. */
export const dynamic = 'force-static';

/**
 * Full build-time sitemap (static marketing pages + all published courses,
 * blog posts, and free-book library courses). Uses trailing slashes to match
 * `trailingSlash: true` and excludes auth / transactional pages.
 */
export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const [raw, coursesRes, blogRes, libraryCourses] = await Promise.all([
    resolveSiteBaseUrl(),
    getCourses('per_page=500&sort=newest'),
    getBlogPosts('per_page=500'),
    getLibraryCourses(),
  ]);
  const base = (raw || 'https://localhost').replace(/\/$/, '');
  const now = new Date();

  const staticEntries: MetadataRoute.Sitemap = [
    { path: '/', changeFrequency: 'daily', priority: 1.0 },
    { path: '/courses/', changeFrequency: 'daily', priority: 0.9 },
    { path: '/blog/', changeFrequency: 'daily', priority: 0.8 },
    { path: '/free-books/', changeFrequency: 'weekly', priority: 0.7 },
    { path: '/about/', changeFrequency: 'monthly', priority: 0.6 },
    { path: '/contact/', changeFrequency: 'monthly', priority: 0.6 },
    { path: '/refund-policy/', changeFrequency: 'yearly', priority: 0.3 },
    { path: '/privacy/', changeFrequency: 'yearly', priority: 0.3 },
    { path: '/terms/', changeFrequency: 'yearly', priority: 0.3 },
    { path: '/shipping-policy/', changeFrequency: 'yearly', priority: 0.3 },
  ].map(({ path, changeFrequency, priority }) => ({
    url: `${base}${path}`,
    lastModified: now,
    changeFrequency: changeFrequency as MetadataRoute.Sitemap[number]['changeFrequency'],
    priority,
  }));

  const courseEntries: MetadataRoute.Sitemap = (coursesRes.items || [])
    .filter((c) => Boolean(c?.slug))
    .map((c) => ({
      url: `${base}/courses/${encodeURIComponent(c.slug)}/`,
      lastModified: now,
      changeFrequency: 'weekly',
      priority: 0.8,
    }));

  const blogEntries: MetadataRoute.Sitemap = (blogRes.items || [])
    .filter((p) => Boolean(p?.slug))
    .map((p) => {
      const parsed = p.published_at ? new Date(p.published_at) : null;
      const lastModified = parsed && !Number.isNaN(parsed.getTime()) ? parsed : now;
      return {
        url: `${base}/blog/${encodeURIComponent(p.slug)}/`,
        lastModified,
        changeFrequency: 'monthly',
        priority: 0.7,
      };
    });

  const libraryEntries: MetadataRoute.Sitemap = (libraryCourses || [])
    .filter((lib) => Boolean(lib?.slug))
    .map((lib) => ({
      url: `${base}/free-books/${encodeURIComponent(lib.slug)}/`,
      lastModified: now,
      changeFrequency: 'weekly',
      priority: 0.6,
    }));

  return [...staticEntries, ...courseEntries, ...blogEntries, ...libraryEntries];
}
