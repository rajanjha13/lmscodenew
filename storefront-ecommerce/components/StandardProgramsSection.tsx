import Link from 'next/link';
import type { Category } from '@/lib/types';

export function StandardProgramsSection({
  categories,
  brandName,
  tagline,
}: {
  categories: Category[];
  brandName?: string;
  tagline?: string;
}) {
  return (
    <section data-standard-only className="container py-8 sm:py-12 space-y-10">
      {/* NVS-style Institute Motto / Quote Strip */}
      <div className="mx-auto max-w-4xl rounded-3xl border border-slate-200/80 bg-white/90 px-5 py-7 sm:px-10 sm:py-9 text-center shadow-xs">
        <div className="inline-flex items-center justify-center gap-2 text-amber-500 mb-2">
          <i className="fa-solid fa-award text-lg sm:text-xl" aria-hidden />
          <span className="text-xs font-bold uppercase tracking-widest text-nex-brand">
            {brandName || 'Our Mission'}
          </span>
          <i className="fa-solid fa-award text-lg sm:text-xl" aria-hidden />
        </div>
        <h2 className="font-display text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 leading-tight">
          Empowering Excellence, Shaping Futures
        </h2>
        <p className="mx-auto mt-3 max-w-2xl text-sm sm:text-base text-slate-600 leading-relaxed">
          {tagline ||
            'Committed to academic excellence, structured mentorship, and personal guidance to help every student achieve their goals.'}
        </p>
      </div>

      {Array.isArray(categories) && categories.length > 0 ? (
        <div>
          <div className="flex flex-wrap items-end justify-between gap-3 mb-6">
        <div>
          <span className="nex-badge">Academic Programs</span>
          <h2 className="mt-2 font-display text-2xl sm:text-3xl font-extrabold text-slate-900">
            Streams &amp; Courses We Offer
          </h2>
          <p className="mt-1 text-sm text-slate-600">
            Explore our academic divisions and connect with our team for batch schedules and admissions.
          </p>
        </div>
        <Link
          href="/contact"
          className="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs sm:text-sm font-bold text-nex-brand hover:border-nex-brand transition-colors"
        >
          Request Batch Details →
        </Link>
      </div>

      <div className="grid gap-4 grid-cols-2 sm:grid-cols-3 lg:grid-cols-4">
        {categories.map((cat) => (
          <Link
            key={cat.id}
            href="/contact"
            className="group rounded-2xl border border-slate-200/90 bg-white/95 p-4 sm:p-5 shadow-xs transition-all hover:-translate-y-0.5 hover:border-nex-brand/50 hover:shadow-md flex flex-col justify-between"
          >
            <div>
              <span className="grid h-10 w-10 place-items-center rounded-xl bg-nex-brandSoft text-nex-brand mb-3">
                <i className="fa-solid fa-graduation-cap text-sm" aria-hidden />
              </span>
              <h3 className="font-display font-bold text-sm sm:text-base text-slate-900 group-hover:text-nex-brand transition-colors">
                {cat.name}
              </h3>
            </div>
            <span className="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-nex-brand">
              Enquire Now <span aria-hidden>→</span>
            </span>
          </Link>
        ))}
          </div>
        </div>
      ) : null}
    </section>
  );
}
