'use client';

import type { ReactNode } from 'react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { usePathname, useRouter, useSearchParams } from 'next/navigation';
import { CourseGrid } from '@/components/CourseGrid';
import { api } from '@/lib/api';
import { decodeHtmlEntities } from '@/lib/htmlEntities';
import type { CatalogCoursesResult, Category, CourseSummary } from '@/lib/types';
import { CardGridSkeleton } from '@/components/Skeletons';

const PER_PAGE = '120';

function parseId(v: string | null): number | null {
  if (v == null || v === '') return null;
  const n = Number.parseInt(v, 10);
  return Number.isFinite(n) && n > 0 ? n : null;
}

function buildCatalogQuery(catId: number | null, subId: number | null): string {
  const p = new URLSearchParams({ per_page: PER_PAGE, sort: 'newest' });
  if (catId != null) p.set('cat', String(catId));
  if (subId != null) p.set('sub', String(subId));
  return `/catalog/courses?${p.toString()}`;
}

interface Props {
  categories: Category[];
  initialItems: CourseSummary[];
  initialMeta: CatalogCoursesResult['meta'];
}

export function CoursesCatalogClient({ categories, initialItems, initialMeta }: Props) {
  const router = useRouter();
  const pathname = usePathname();
  const searchParams = useSearchParams();

  const urlCat = parseId(searchParams.get('cat'));
  const urlSub = parseId(searchParams.get('sub'));

  const [items, setItems] = useState<CourseSummary[]>(initialItems);
  const [meta, setMeta] = useState(initialMeta);
  const [loading, setLoading] = useState(initialItems.length === 0);
  const [err, setErr] = useState('');
  /** Always from API so admin category changes apply without rebuilding the static site */
  const [liveCategories, setLiveCategories] = useState<Category[]>(categories);

  const selectedCat = urlCat;
  const selectedSub = urlSub;

  const activeCategory = useMemo(
    () => (selectedCat != null ? liveCategories.find((c) => c.id === selectedCat) : undefined),
    [liveCategories, selectedCat],
  );

  useEffect(() => {
    let cancelled = false;
    api
      .call<Category[]>('/catalog/categories')
      .then((tree) => {
        if (!cancelled && Array.isArray(tree)) setLiveCategories(tree);
      })
      .catch(() => {});
    return () => {
      cancelled = true;
    };
  }, []);

  const subsForCat = activeCategory?.subcategories ?? [];

  const applyRoute = useCallback(
    (catId: number | null, subId: number | null) => {
      const p = new URLSearchParams();
      if (catId != null) p.set('cat', String(catId));
      if (subId != null) p.set('sub', String(subId));
      const q = p.toString();
      router.replace(q ? `${pathname}?${q}` : pathname, { scroll: false });
    },
    [pathname, router],
  );

  /** Drop stale ?cat / ?sub when admin removes categories (or sub) from the tree */
  useEffect(() => {
    if (selectedCat == null && selectedSub == null) return;
    if (liveCategories.length === 0) {
      if (selectedCat != null || selectedSub != null) applyRoute(null, null);
      return;
    }
    if (selectedCat != null) {
      const cat = liveCategories.find((c) => c.id === selectedCat);
      if (!cat) {
        applyRoute(null, null);
        return;
      }
      if (selectedSub != null) {
        const subOk = (cat.subcategories ?? []).some((s) => s.id === selectedSub);
        if (!subOk) applyRoute(selectedCat, null);
      }
    } else if (selectedSub != null) {
      applyRoute(null, null);
    }
  }, [liveCategories, selectedCat, selectedSub, applyRoute]);

  useEffect(() => {
    let cancelled = false;
    const isDefaultView = selectedCat == null && selectedSub == null;

    (async () => {
      if (!isDefaultView) {
        setLoading(true);
      }
      setErr('');
      try {
        const data = await api.call<CatalogCoursesResult>(buildCatalogQuery(selectedCat, selectedSub));
        if (cancelled) return;
        setItems(data.items);
        setMeta(data.meta);
      } catch (e: unknown) {
        if (cancelled) return;
        setErr(e instanceof Error ? e.message : 'Could not load courses.');
        setItems([]);
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();

    return () => {
      cancelled = true;
    };
  }, [selectedCat, selectedSub]);

  const onPickCategory = (catId: number | null) => {
    applyRoute(catId, null);
  };

  const onPickSub = (subId: number | null) => {
    if (selectedCat == null) return;
    applyRoute(selectedCat, subId);
  };

  const showSubRow = selectedCat != null && subsForCat.length > 0;
  const showFilters = liveCategories.length > 0;

  return (
    <>
      {showFilters ? (
        <section className="bg-gradient-to-b from-nex-bg/80 to-white border-b border-nex-line">
          <div className="container py-6 md:py-8">
            <div className="rounded-2xl border border-nex-line/80 bg-white/90 shadow-sm backdrop-blur-sm px-4 py-5 md:px-6 md:py-6">
              <div className="flex flex-col gap-1 md:flex-row md:items-end md:justify-between md:gap-6">
                <div>
                  <h2 className="text-sm font-semibold uppercase tracking-[0.12em] text-nex-muted">
                    Filter courses
                  </h2>
                  <p className="mt-1 text-xs text-nex-muted max-w-xl md:text-sm">
                    Choose a category, then narrow down with a sub-category when available.
                  </p>
                </div>
                {(selectedCat != null || selectedSub != null) && (
                  <button
                    type="button"
                    onClick={() => applyRoute(null, null)}
                    className="self-start md:self-auto text-sm font-medium text-nex-brand hover:underline"
                  >
                    Clear filters
                  </button>
                )}
              </div>

              <div className="mt-5">
                <p className="text-[11px] font-semibold uppercase tracking-wider text-nex-muted mb-2">
                  Category
                </p>
                <div
                  className="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1 snap-x snap-mandatory md:flex-wrap md:overflow-visible"
                  role="tablist"
                  aria-label="Course categories"
                >
                  <FilterChip
                    active={selectedCat == null}
                    onClick={() => onPickCategory(null)}
                    className="snap-start shrink-0"
                  >
                    All courses
                  </FilterChip>
                  {liveCategories.map((c) => (
                    <FilterChip
                      key={c.id}
                      active={selectedCat === c.id}
                      onClick={() => onPickCategory(c.id)}
                      className="snap-start shrink-0 max-w-[85vw] md:max-w-none"
                    >
                      {decodeHtmlEntities(c.name)}
                    </FilterChip>
                  ))}
                </div>
              </div>

              {showSubRow ? (
                <div className="mt-5 pt-5 border-t border-nex-line/60">
                  <p className="text-[11px] font-semibold uppercase tracking-wider text-nex-muted mb-2">
                    Sub-category
                    {activeCategory ? (
                      <span className="font-normal normal-case text-nex-muted/80">
                        {' '}
                        · {decodeHtmlEntities(activeCategory.name)}
                      </span>
                    ) : null}
                  </p>
                  <div className="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1 snap-x snap-mandatory md:flex-wrap md:overflow-visible">
                    <FilterChip
                      active={selectedSub == null}
                      onClick={() => onPickSub(null)}
                      className="snap-start shrink-0"
                    >
                      All in category
                    </FilterChip>
                    {subsForCat.map((s) => (
                      <FilterChip
                        key={s.id}
                        active={selectedSub === s.id}
                        onClick={() => onPickSub(s.id)}
                        className="snap-start shrink-0 max-w-[85vw] md:max-w-none"
                      >
                        {decodeHtmlEntities(s.name)}
                      </FilterChip>
                    ))}
                  </div>
                </div>
              ) : null}
            </div>
          </div>
        </section>
      ) : null}

      {err ? (
        <div className="container nex-section">
          <div className="rounded-2xl border border-nex-danger/30 bg-red-50/80 px-4 py-3 text-sm text-red-900">
            {err}
          </div>
        </div>
      ) : null}

      {loading && items.length === 0 ? (
        <div className="container py-6 md:py-8"><CardGridSkeleton /></div>
      ) : (
        <div className={loading ? 'opacity-60 pointer-events-none transition-opacity' : 'transition-opacity'} aria-busy={loading}>
          <CourseGrid
          title=""
          variant="catalog"
          courses={items}
          emptyHint={
            selectedCat != null || selectedSub != null
              ? 'No courses match these filters. Try another category or clear filters.'
              : 'No published courses yet — visit again soon.'
          }
          />
        </div>
      )}

      {!loading && meta.total > 0 ? (
        <div className="container pb-12 text-sm text-nex-muted">
          Showing {items.length} of {meta.total} course{meta.total === 1 ? '' : 's'}
          {meta.total_pages > 1 ? ' · Refine filters or ask your institute to publish more batches.' : '.'}
        </div>
      ) : null}
    </>
  );
}

function FilterChip({
  children,
  active,
  onClick,
  className = '',
}: {
  children: ReactNode;
  active: boolean;
  onClick: () => void;
  className?: string;
}) {
  return (
    <button
      type="button"
      role="tab"
      aria-selected={active}
      onClick={onClick}
      className={[
        'inline-flex items-center justify-center rounded-full border px-3.5 py-2 text-sm font-medium transition-colors min-h-[44px]',
        active
          ? 'border-nex-brand bg-nex-brand text-white shadow-sm'
          : 'border-nex-line bg-white text-nex-ink hover:border-nex-brand/40 hover:bg-nex-bg',
        className,
      ]
        .filter(Boolean)
        .join(' ')}
    >
      {children}
    </button>
  );
}
