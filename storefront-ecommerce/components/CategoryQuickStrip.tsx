import Link from 'next/link';
import type { Category } from '@/lib/types';
import { decodeHtmlEntities } from '@/lib/htmlEntities';

export function CategoryQuickStrip({ categories }: { categories: Category[] }) {
  if (!Array.isArray(categories) || categories.length === 0) return null;
  const visible = categories.slice(0, 8);
  return (
    <section data-commerce-only className="container py-6 md:py-8">
      <div className="flex items-end justify-between gap-3 mb-4">
        <div>
          <h2 className="text-lg sm:text-xl font-bold text-slate-900">Explore by Exam &amp; Category</h2>
          <p className="text-xs sm:text-sm text-slate-600">Pick your target track to view batches, notes &amp; test series</p>
        </div>
        <Link href="/courses" className="text-xs sm:text-sm font-semibold text-nex-brand hover:underline shrink-0">
          All categories →
        </Link>
      </div>
      <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
        {visible.map((cat) => (
          <Link
            key={cat.id}
            href={`/courses/?cat=${cat.id}`}
            className="group bg-white border border-slate-200/90 rounded-2xl p-3.5 sm:p-4 flex items-center justify-between gap-2 shadow-sm hover:border-nex-brand/50 hover:shadow-md hover:-translate-y-0.5 transition-all"
          >
            <div className="min-w-0">
              <div className="font-bold text-sm text-slate-900 truncate group-hover:text-nex-brand">
                {decodeHtmlEntities(cat.name)}
              </div>
              {cat.subcategories?.length ? (
                <div className="text-[11px] text-slate-500 mt-0.5 truncate">
                  {cat.subcategories.length} sub-tracks
                </div>
              ) : (
                <div className="text-[11px] text-slate-500 mt-0.5">View batches</div>
              )}
            </div>
            <span className="shrink-0 w-8 h-8 rounded-xl bg-slate-100 group-hover:bg-nex-brand group-hover:text-white text-slate-700 grid place-items-center text-xs transition-colors">
              →
            </span>
          </Link>
        ))}
      </div>
    </section>
  );
}
