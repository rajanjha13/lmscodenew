'use client';

import Link from 'next/link';
import { useSearchParams } from 'next/navigation';
import { useEffect, useMemo, useState } from 'react';
import { BlogCard } from '@/components/BlogCard';
import { BlogCategoryChips } from '@/components/BlogCategoryChips';
import { api } from '@/lib/api';
import { decodeHtmlEntities } from '@/lib/htmlEntities';
import type { BlogCategory, BlogList, BlogPostSummary, SiteSettings } from '@/lib/types';

function fmtDate(iso: string | null) {
  if (!iso) return '';
  try {
    return new Date(iso).toLocaleDateString('en-IN', {
      day: '2-digit',
      month: 'short',
      year: 'numeric',
    });
  } catch {
    return '';
  }
}

function readMins(text?: string | null) {
  if (!text) return 3;
  const words = String(text).split(/\s+/).filter(Boolean).length;
  return Math.max(2, Math.round(words / 220));
}

type SettingsPick = Pick<SiteSettings['brand'], 'name' | 'tagline'>;

export function BlogIndexFullClient({
  initialPosts,
  initialCategories,
  settings,
}: {
  initialPosts: BlogPostSummary[];
  initialCategories: BlogCategory[];
  settings: SettingsPick;
}) {
  const searchParams = useSearchParams();
  const categorySlug = (searchParams.get('category') || '').trim();
  const tagSlug = (searchParams.get('tag') || '').trim();
  const [posts, setPosts] = useState<BlogPostSummary[]>(initialPosts);
  const [categories, setCategories] = useState<BlogCategory[]>(initialCategories);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    let cancelled = false;
    const ts = Date.now(); // cache buster — forces fresh response on every load
    setLoading(true);
    (async () => {
      try {
        const postQuery = new URLSearchParams({ per_page: '24', _t: String(ts) });
        if (categorySlug) postQuery.set('category', categorySlug);
        if (tagSlug) postQuery.set('tag', tagSlug);
        const [listRaw, catRaw] = await Promise.all([
          api.call<BlogList>(`/blog/posts?${postQuery.toString()}`),
          api.call<{ items: BlogCategory[] }>(`/blog/categories?_t=${ts}`),
        ]);
        if (cancelled) return;
        if (Array.isArray(listRaw?.items)) setPosts(listRaw.items);
        if (Array.isArray(catRaw?.items)) setCategories(catRaw.items);
      } catch {
        /* keep current snapshot on error */
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [categorySlug, tagSlug]);

  const featured = posts[0];
  const featuredTitle = featured ? decodeHtmlEntities(featured.title) : '';
  const featuredExcerpt = featured?.excerpt ? decodeHtmlEntities(featured.excerpt) : '';
  const rest = posts.slice(1);
  const activeCategory = categories.find((category) => category.slug === categorySlug);
  const blogTitle = activeCategory
    ? `${decodeHtmlEntities(activeCategory.name)} articles`
    : tagSlug
      ? `Articles tagged #${decodeHtmlEntities(tagSlug.replace(/-/g, ' '))}`
      : settings.name ? `From the ${settings.name} blog` : 'From our blog';

  const sortedCats = useMemo(
    () => [...categories].sort((a, b) => (b.post_count ?? 0) - (a.post_count ?? 0)),
    [categories],
  );
  const chipCats = sortedCats.slice(0, 14);

  return (
    <div className="bg-gradient-to-b from-nex-bg/40 via-white to-white">
      <section className="border-b border-nex-line/70">
        <div className="nex-container py-12 md:py-16">
          <span className="nex-badge">Stories &amp; study notes</span>
          <h1 className="mt-3 font-display text-4xl md:text-5xl font-bold tracking-tight text-nex-ink">
            {blogTitle}
          </h1>
          <p className="mt-3 max-w-2xl text-nex-muted">
            {settings.tagline?.trim()
              ? settings.tagline
              : 'Latest articles, study guides and announcements from our team.'}
          </p>

          <BlogCategoryChips cats={chipCats} activeSlug={categorySlug} />
          {tagSlug ? (
            <div className="mt-4 flex flex-wrap items-center gap-2 text-sm">
              <span className="inline-flex items-center gap-1.5 rounded-full bg-nex-brand/10 px-3 py-1 font-semibold text-nex-brand">
                Tag: #{decodeHtmlEntities(tagSlug.replace(/-/g, ' '))}
              </span>
              <Link href="/blog/" className="text-xs font-semibold text-nex-muted underline underline-offset-4 hover:text-nex-brand">
                Clear filter
              </Link>
            </div>
          ) : null}
        </div>
      </section>

      {posts.length === 0 ? (
        <section className="nex-container py-16">
          <div className="nex-card mx-auto max-w-xl p-10 text-center">
            <div className="mx-auto mb-4 grid h-12 w-12 place-items-center rounded-full bg-nex-bg text-nex-muted">
              <svg
                width="22"
                height="22"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
                aria-hidden="true"
              >
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
              </svg>
            </div>
            <h2 className="text-lg font-semibold text-nex-ink">
              {categorySlug || tagSlug ? 'No matching articles found' : 'No posts published yet'}
            </h2>
            <p className="mt-1 text-sm text-nex-muted">
              {categorySlug || tagSlug
                ? 'Try selecting another category or view all published articles.'
                : 'We\u2019re putting the finishing touches on our first articles \u2014 please check back shortly.'}
            </p>
            {categorySlug || tagSlug ? (
              <Link href="/blog/" className="nex-btn-primary mt-5 inline-flex items-center">
                View all posts
              </Link>
            ) : null}
          </div>
        </section>
      ) : (
        <div className={loading ? 'opacity-60 transition-opacity duration-200' : 'transition-opacity duration-200'}>
          {featured ? (
            <section className="nex-container pt-10 md:pt-14">
              <div className="grid items-start gap-6 lg:grid-cols-[1.4fr_1fr]">
                <Link
                  href={`/blog/${featured.slug}/`}
                  className="group nex-card flex h-full flex-col overflow-hidden"
                >
                  <div className="relative w-full shrink-0 overflow-hidden bg-nex-bg aspect-[16/10] sm:aspect-[16/9]">
                    {featured.cover_image ? (
                      // eslint-disable-next-line @next/next/no-img-element
                      <img
                        src={featured.cover_image}
                        alt={featuredTitle}
                        className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                        loading="eager"
                      />
                    ) : (
                      <div className="flex h-full min-h-[12rem] w-full items-center justify-center px-6 text-center">
                        <span className="font-display text-lg font-semibold leading-snug text-nex-muted sm:text-xl">
                          {featuredTitle}
                        </span>
                      </div>
                    )}
                  </div>
                  <div className="flex flex-col gap-3 border-t border-nex-line/80 bg-white p-5 sm:p-6 md:p-7">
                    <div className="flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-wide text-nex-muted">
                      <span className="rounded-full bg-nex-brand/10 px-2.5 py-1 text-nex-brand">Featured</span>
                      {featured.category?.name ? (
                        <span className="rounded-full bg-nex-bg px-2.5 py-1 text-nex-ink">
                          {decodeHtmlEntities(featured.category.name)}
                        </span>
                      ) : null}
                      {featured.published_at ? (
                        <span className="font-medium normal-case text-nex-muted">{fmtDate(featured.published_at)}</span>
                      ) : null}
                      <span className="font-medium normal-case text-nex-muted">
                        · {readMins(featuredExcerpt)} min read
                      </span>
                    </div>
                    <h2 className="font-display text-xl font-bold leading-snug text-nex-ink sm:text-2xl lg:text-3xl">
                      {featuredTitle}
                    </h2>
                    {featuredExcerpt ? (
                      <p className="text-sm leading-relaxed text-nex-muted sm:text-base line-clamp-4 sm:line-clamp-3">
                        {featuredExcerpt}
                      </p>
                    ) : null}
                    <span className="inline-flex items-center gap-1.5 pt-1 text-sm font-semibold text-nex-brand">
                      Read the article <span aria-hidden="true">→</span>
                    </span>
                  </div>
                </Link>

                <div className="flex flex-col gap-4">
                  <div className="nex-card flex items-start gap-3 p-5">
                    <div className="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-nex-brand/10 text-nex-brand">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                        <path d="M12 2v20M2 12h20" />
                      </svg>
                    </div>
                    <div>
                      <p className="text-sm font-semibold text-nex-ink">Fresh every week</p>
                      <p className="mt-1 text-sm text-nex-muted">
                        New articles drop alongside every batch update — exam notifications, mock test breakdowns and
                        topic walk-throughs.
                      </p>
                    </div>
                  </div>

                  <div className="nex-card p-5">
                    <h3 className="text-sm font-semibold text-nex-ink">Recently posted</h3>
                    <ul className="mt-3 space-y-3">
                      {rest.slice(0, 4).map((p) => (
                        <li key={p.id}>
                          <Link
                            href={`/blog/${p.slug}/`}
                            className="group flex items-start gap-3 rounded-xl p-1.5 -m-1.5 text-sm transition hover:bg-nex-bg/80"
                          >
                            <span className="relative mt-0.5 h-14 w-14 shrink-0 overflow-hidden rounded-lg border border-nex-line/60 bg-nex-bg">
                              {p.cover_image ? (
                                // eslint-disable-next-line @next/next/no-img-element
                                <img src={p.cover_image} alt="" className="h-full w-full object-cover" loading="lazy" />
                              ) : (
                                <span className="flex h-full w-full items-center justify-center text-[10px] font-medium text-nex-muted">
                                  Post
                                </span>
                              )}
                            </span>
                            <span className="min-w-0 flex-1">
                              <span className="block font-medium text-nex-ink line-clamp-2 group-hover:text-nex-brand">
                                {decodeHtmlEntities(p.title)}
                              </span>
                              <span className="mt-0.5 block text-xs text-nex-muted">
                                {fmtDate(p.published_at)} · {readMins(p.excerpt)} min read
                              </span>
                            </span>
                          </Link>
                        </li>
                      ))}
                      {rest.length === 0 ? (
                        <li className="text-sm text-nex-muted">More posts coming soon.</li>
                      ) : null}
                    </ul>
                  </div>
                </div>
              </div>
            </section>
          ) : null}

          <section className="nex-container py-12 md:py-16">
            <div className="mb-6 flex items-end justify-between gap-4">
              <div>
                <h2 className="font-display text-2xl font-bold text-nex-ink md:text-3xl">Latest articles</h2>
                <p className="mt-1 text-sm text-nex-muted">
                  {posts.length} {posts.length === 1 ? 'post' : 'posts'} published
                </p>
              </div>
            </div>

            <div className="grid items-start gap-8 lg:grid-cols-[1fr_280px]">
              <div>
                <div className="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                  {rest.map((p) => (
                    <BlogCard
                      key={p.id}
                      slug={p.slug}
                      title={p.title}
                      excerpt={p.excerpt}
                      cover_url={p.cover_image || undefined}
                      category={p.category?.name ? decodeHtmlEntities(p.category.name) : undefined}
                      published_at={fmtDate(p.published_at)}
                    />
                  ))}
                </div>
              </div>

              <aside className="space-y-6 lg:sticky lg:top-24">
                <section className="nex-card p-5">
                  <div className="flex items-center justify-between">
                    <h3 className="font-semibold text-nex-ink">Browse categories</h3>
                    <Link href="/blog/" className="text-xs font-medium text-nex-muted hover:text-nex-brand">
                      View all
                    </Link>
                  </div>
                  {sortedCats.length === 0 ? (
                    <p className="mt-3 text-sm text-nex-muted">No categories yet.</p>
                  ) : (
                    <ul className="mt-3 divide-y divide-nex-line/70">
                      {sortedCats.map((c) => {
                        const isActive = c.slug === categorySlug;
                        return (
                          <li key={c.id}>
                            <Link
                              href={`/blog/?category=${encodeURIComponent(c.slug)}`}
                              className="group flex items-center justify-between py-2.5 text-sm"
                              aria-current={isActive ? 'true' : undefined}
                            >
                              <span className={isActive ? 'font-bold text-nex-brand' : 'text-nex-ink group-hover:text-nex-brand'}>{decodeHtmlEntities(c.name)}</span>
                              <span className={`rounded-full px-2 py-0.5 text-[11px] font-semibold ${isActive ? 'bg-nex-brand text-white' : 'bg-nex-bg text-nex-muted group-hover:bg-nex-brand/10 group-hover:text-nex-brand'}`}>
                                {c.post_count ?? 0}
                              </span>
                            </Link>
                          </li>
                        );
                      })}
                    </ul>
                  )}
                </section>

                <section className="nex-card overflow-hidden">
                  <div className="bg-gradient-to-br from-nex-brand to-nex-brand-grad-to p-5 text-white">
                    <h3 className="font-display text-lg font-semibold">Stay in the loop</h3>
                    <p className="mt-1 text-sm text-white/85">
                      Course launches, exam alerts and free study material — straight to your inbox.
                    </p>
                  </div>
                  <div className="p-5">
                    <Link href="/contact" className="nex-btn-primary inline-flex w-full items-center justify-center">
                      Talk to a counsellor
                    </Link>
                    <p className="mt-2 text-center text-[11px] text-nex-muted">We respond within one working day.</p>
                  </div>
                </section>
              </aside>
            </div>
          </section>
        </div>
      )}
    </div>
  );
}
