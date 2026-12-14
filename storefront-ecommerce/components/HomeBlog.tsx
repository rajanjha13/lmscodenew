'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { api } from '@/lib/api';
import { decodeHtmlEntities } from '@/lib/htmlEntities';
import type { BlogList, BlogPostSummary } from '@/lib/types';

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

/**
 * Closing-section blog teaser for the home page — SSR snapshot then
 * `/blog/posts?per_page=3` so new publishes show without rebuilding static export.
 */
export function HomeBlog({ posts: initialPosts }: { posts: BlogPostSummary[] }) {
  const [posts, setPosts] = useState<BlogPostSummary[]>(initialPosts);

  useEffect(() => {
    let cancelled = false;
    api
      .call<BlogList>('/blog/posts?per_page=3')
      .then((list) => {
        if (!cancelled && Array.isArray(list?.items)) setPosts(list.items);
      })
      .catch(() => {});
    return () => {
      cancelled = true;
    };
  }, []);

  if (!posts || posts.length === 0) return null;

  const featured = posts[0];
  const featuredTitle = decodeHtmlEntities(featured.title);
  const featuredExcerpt = featured.excerpt ? decodeHtmlEntities(featured.excerpt) : '';
  const others = posts.slice(1, 3);

  return (
    <section className="container nex-section-tight">
      <header className="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div className="max-w-2xl">
          <span className="nex-badge">From the journal</span>
          <h2 className="nex-section-title mt-2">
            Latest stories, study notes &amp; exam updates
          </h2>
          <p className="nex-section-subtitle">
            Quick reads from our faculty — exam tips, syllabus updates and
            announcements you don&apos;t want to miss.
          </p>
        </div>
        <Link
          href="/blog"
          className="hidden sm:inline-flex items-center gap-1.5 text-sm font-semibold text-nex-brand hover:text-nex-ink"
        >
          View all stories
          <svg
            viewBox="0 0 24 24"
            width="16"
            height="16"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden
          >
            <path d="M5 12h14" />
            <path d="m13 5 7 7-7 7" />
          </svg>
        </Link>
      </header>

      <div className="grid gap-6 lg:grid-cols-5">
        {/* Featured */}
        <Link
          href={`/blog/${featured.slug}/`}
          className="group flex h-full flex-col overflow-hidden rounded-3xl border border-nex-line/70 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md lg:col-span-3"
        >
          <div className="relative aspect-[16/10] w-full shrink-0 overflow-hidden bg-gradient-to-br from-nex-brand/10 via-nex-mint/40 to-nex-accent/15 sm:aspect-[16/9]">
            {featured.cover_image ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img
                src={featured.cover_image}
                alt={featuredTitle}
                loading="lazy"
                className="h-full w-full object-cover transition-transform duration-700 group-hover:scale-[1.04]"
              />
            ) : (
              <div className="flex h-full min-h-[12rem] w-full items-center justify-center px-6 text-center font-display text-lg font-semibold leading-snug text-nex-ink/70 sm:text-xl">
                {featuredTitle}
              </div>
            )}
          </div>
          <div className="flex flex-col gap-3 border-t border-nex-line/70 p-5 sm:p-6">
            <div className="flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-wide text-nex-muted">
              <span className="rounded-full bg-nex-brand/10 px-3 py-1 text-nex-brand">
                Featured
              </span>
              {featured.category?.name ? (
                <span className="rounded-full bg-nex-bg px-3 py-1 text-nex-ink">
                  {decodeHtmlEntities(featured.category.name)}
                </span>
              ) : null}
              {featured.published_at ? (
                <span className="font-medium normal-case">{fmtDate(featured.published_at)}</span>
              ) : null}
              <span className="font-medium normal-case">· {readMins(featuredExcerpt)} min read</span>
            </div>
            <h3 className="font-display text-xl font-bold leading-snug text-nex-ink sm:text-2xl md:text-3xl">
              {featuredTitle}
            </h3>
            {featuredExcerpt ? (
              <p className="text-sm leading-relaxed text-nex-muted line-clamp-4 sm:line-clamp-3 md:text-base">
                {featuredExcerpt}
              </p>
            ) : null}
            <span className="inline-flex items-center gap-1.5 pt-1 text-sm font-semibold text-nex-brand">
              Read the article <span aria-hidden="true">→</span>
            </span>
          </div>
        </Link>

        {/* Side list */}
        <div className="flex flex-col gap-4 lg:col-span-2">
          {others.length === 0 ? (
            <div className="flex h-full flex-col items-center justify-center rounded-3xl border border-dashed border-nex-line bg-white/70 p-8 text-center text-nex-muted">
              <p className="text-sm">More stories coming soon.</p>
            </div>
          ) : (
            others.map((p) => <SidePost key={p.id} p={p} />)
          )}
        </div>
      </div>

      <div className="mt-10 text-center">
        <Link href="/blog" className="nex-btn-primary inline-flex">
          Read all stories
          <svg
            viewBox="0 0 24 24"
            width="14"
            height="14"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden
            className="ml-1.5"
          >
            <path d="M5 12h14" />
            <path d="m13 5 7 7-7 7" />
          </svg>
        </Link>
      </div>
    </section>
  );
}

function SidePost({ p }: { p: BlogPostSummary }) {
  const cleanTitle = decodeHtmlEntities(p.title);
  const cleanExcerpt = p.excerpt ? decodeHtmlEntities(p.excerpt) : '';
  return (
    <Link
      href={`/blog/${p.slug}/`}
      className="group flex flex-1 gap-4 overflow-hidden rounded-2xl border border-nex-line/70 bg-white p-3 shadow-sm transition hover:-translate-y-0.5 hover:border-nex-brand/40 hover:shadow-md"
    >
      <div className="relative aspect-[4/3] w-32 shrink-0 overflow-hidden rounded-xl bg-nex-bg sm:w-40">
        {p.cover_image ? (
          // eslint-disable-next-line @next/next/no-img-element
          <img
            src={p.cover_image}
            alt={cleanTitle}
            loading="lazy"
            className="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.05]"
          />
        ) : (
          <div className="absolute inset-0 grid place-items-center px-2 text-center text-xs font-medium text-nex-muted">
            {cleanTitle.slice(0, 28)}
          </div>
        )}
      </div>
      <div className="flex min-w-0 flex-1 flex-col py-1">
        <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] font-medium uppercase tracking-wide text-nex-muted">
          {p.category?.name ? (
            <span className="rounded-full bg-nex-brand/10 px-2 py-0.5 text-nex-brand">
              {decodeHtmlEntities(p.category.name)}
            </span>
          ) : null}
          {p.published_at ? <span>{fmtDate(p.published_at)}</span> : null}
        </div>
        <h3 className="mt-1.5 line-clamp-2 font-semibold leading-snug text-nex-ink group-hover:text-nex-brand">
          {cleanTitle}
        </h3>
        {cleanExcerpt ? (
          <p className="mt-1 line-clamp-2 text-xs text-nex-muted">
            {cleanExcerpt}
          </p>
        ) : null}
        <span className="mt-auto pt-2 text-xs font-semibold text-nex-brand">
          Read more →
        </span>
      </div>
    </Link>
  );
}
