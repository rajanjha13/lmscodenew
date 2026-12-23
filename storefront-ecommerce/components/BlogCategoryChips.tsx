'use client';

import Link from 'next/link';
import { useState } from 'react';
import { decodeHtmlEntities } from '@/lib/htmlEntities';

export interface CategoryChip {
  id: number;
  name: string;
  slug: string;
  post_count?: number | null;
}

interface Props {
  cats: CategoryChip[];
  activeSlug?: string;
  /** How many chips to keep visible on mobile before the "Show more" toggle. */
  mobileVisible?: number;
}

/**
 * Mobile-first category strip for the blog index.
 *
 * Why client-side?
 *   • The previous server-rendered version used `overflow-x-auto` on phones,
 *     which made the chips a horizontal scroll that was easy to miss and
 *     impossible to reach with a thumb (the active fingertip target was
 *     ~28 px tall and got clipped at the edges).
 *   • Switching to `flex-wrap` on every breakpoint fixes the touch target
 *     issue but causes very long category lists to push the page hero way
 *     down on small screens. So on phones we collapse to N chips and reveal
 *     the rest behind a "Show more" toggle.
 *   • Tablets and up always see the full wrap-grid because vertical space
 *     is plentiful.
 */
export function BlogCategoryChips({ cats, activeSlug = '', mobileVisible = 6 }: Props) {
  const [expanded, setExpanded] = useState(false);

  if (!cats || cats.length === 0) return null;

  // Show every chip on tablet+ (md:flex) regardless of `expanded`. On mobile,
  // we hide the tail behind a button when there are more chips than will fit
  // comfortably on a 360–414 px wide screen.
  const collapsedTail = !expanded && cats.length > mobileVisible
    ? cats.slice(mobileVisible)
    : [];
  const headChips = !expanded && cats.length > mobileVisible
    ? cats.slice(0, mobileVisible)
    : cats;

  const isAllActive = !activeSlug;
  return (
    <div className="mt-6 grid grid-cols-2 gap-2 md:flex md:flex-wrap md:gap-2">
      <Link
        href="/blog/"
        aria-current={isAllActive ? 'true' : undefined}
        className={`col-span-2 inline-flex min-h-[44px] items-center justify-center rounded-2xl border px-4 py-2.5 text-sm font-semibold shadow-sm transition md:col-span-1 md:inline-flex md:w-auto md:justify-start md:rounded-full ${isAllActive ? 'border-nex-brand bg-nex-brand text-white' : 'border-nex-ink/15 bg-white text-nex-ink hover:border-nex-brand hover:text-nex-brand'}`}
      >
        All posts
      </Link>

      {headChips.map((c) => (
        <ChipLink key={c.id} cat={c} active={c.slug === activeSlug} />
      ))}

      {collapsedTail.length > 0 ? (
        <>
          {/* Hidden on mobile when collapsed; always visible from md upwards. */}
          <div className="hidden md:contents">
            {collapsedTail.map((c) => (
              <ChipLink key={c.id} cat={c} active={c.slug === activeSlug} />
            ))}
          </div>
          <button
            type="button"
            onClick={() => setExpanded(true)}
            className="col-span-2 inline-flex min-h-[44px] items-center justify-center gap-1 rounded-2xl border border-dashed border-nex-line bg-white px-4 py-2.5 text-sm font-semibold text-nex-muted shadow-sm transition hover:border-nex-brand hover:text-nex-brand md:hidden"
            aria-expanded={expanded}
          >
            +{collapsedTail.length} more
          </button>
        </>
      ) : null}

      {expanded && cats.length > mobileVisible ? (
        <button
          type="button"
          onClick={() => setExpanded(false)}
          className="col-span-2 inline-flex min-h-[44px] items-center justify-center gap-1 rounded-2xl border border-dashed border-nex-line bg-white px-4 py-2.5 text-sm font-semibold text-nex-muted shadow-sm transition hover:border-nex-brand hover:text-nex-brand md:hidden"
          aria-expanded={expanded}
        >
          Show less
        </button>
      ) : null}
    </div>
  );
}

function ChipLink({ cat, active = false }: { cat: CategoryChip; active?: boolean }) {
  const label = decodeHtmlEntities(cat.name);
  return (
    <Link
      href={`/blog/?category=${encodeURIComponent(cat.slug)}`}
      aria-current={active ? 'true' : undefined}
      className={`flex min-h-[44px] items-center justify-between gap-2 rounded-2xl border px-3 py-2.5 text-left text-sm font-medium shadow-sm transition md:inline-flex md:max-w-[16rem] md:rounded-full md:px-3.5 ${active ? 'border-nex-brand bg-nex-brand text-white' : 'border-nex-line bg-white text-nex-ink/90 hover:border-nex-brand hover:text-nex-brand'}`}
    >
      <span className="min-w-0 flex-1 break-words leading-snug line-clamp-2 md:line-clamp-none md:truncate">
        {label}
      </span>
      <span className={`shrink-0 rounded-md px-1.5 py-0.5 text-[11px] font-semibold tabular-nums ${active ? 'bg-white/20 text-white' : 'bg-nex-bg text-nex-muted'}`}>
        {cat.post_count ?? 0}
      </span>
    </Link>
  );
}
