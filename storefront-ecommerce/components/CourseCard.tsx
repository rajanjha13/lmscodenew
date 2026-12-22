import Link from 'next/link';
import type { CourseSummary } from '@/lib/types';
import { formatINR } from '@/lib/format';
import { decodeHtmlEntities } from '@/lib/htmlEntities';

export function CourseCard({ course }: { course: CourseSummary }) {
  const detailHref = `/course/?slug=${encodeURIComponent(course.slug)}`;
  const buyHref = `/course/?slug=${encodeURIComponent(course.slug)}#buy`;
  const isContactOnly = Boolean(course.is_contact_only);
  const contactHref = (course.contact_url || '').trim() || '/contact';
  const isExternalContact = /^https?:\/\//i.test(contactHref);
  const contactLabel = (course.contact_button_label || '').trim() || 'Contact to Enroll';
  const savings = (course.mrp && course.price && course.mrp > course.price)
    ? (course.mrp - course.price)
    : 0;
  return (
    <div
      style={{ contentVisibility: 'auto', containIntrinsicSize: '0 460px' }}
      className="group w-full min-w-0 h-full bg-white border border-slate-200/90 rounded-xl sm:rounded-2xl shadow-sm overflow-hidden flex flex-col transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:border-nex-brand/40"
    >
      <Link href={detailHref} className="block">
        <div className="aspect-[4/5] bg-slate-100 overflow-hidden relative">
          {course.image ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img
              src={course.image}
              alt={course.name}
              className="absolute inset-0 w-full h-full object-cover object-top group-hover:scale-[1.04] transition-transform duration-500"
              loading="lazy"
              decoding="async"
              fetchPriority="low"
            />
          ) : (
            <div className="absolute inset-0 grid place-items-center text-nex-muted text-xs sm:text-sm font-semibold px-3 text-center">
              {course.name.slice(0, 36)}
            </div>
          )}
          <div className="pointer-events-none absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-slate-950/60 via-slate-950/15 to-transparent" />
          {course.discount_pct > 0 ? (
            <span className="absolute top-2 left-2 sm:top-2.5 sm:left-2.5 rounded-full bg-rose-600 text-white text-[9.5px] sm:text-[11px] font-extrabold px-2 sm:px-2.5 py-0.5 sm:py-1 shadow-md">
              {course.discount_pct}% OFF
            </span>
          ) : null}
          {course.discount_pct >= 20 ? (
            <span className="hidden sm:inline-flex absolute top-2.5 right-2.5 rounded-full bg-slate-950/80 backdrop-blur-sm text-amber-300 text-[10px] font-bold px-2.5 py-1 shadow-sm">
              Best Value
            </span>
          ) : null}
          {course.category?.name ? (
            <span className="absolute bottom-1.5 left-2 right-2 sm:bottom-2 sm:left-2.5 sm:right-2.5 truncate max-w-[calc(100%-1rem)] inline-flex items-center rounded-full bg-white/95 backdrop-blur-sm px-2 sm:px-2.5 py-0.5 text-[9px] sm:text-[10px] font-bold uppercase tracking-wide text-slate-800 shadow-sm w-fit">
              {decodeHtmlEntities(course.category.name)}
              {course.subcategory?.name ? ` · ${decodeHtmlEntities(course.subcategory.name)}` : ''}
            </span>
          ) : null}
        </div>
      </Link>

      <div className="p-2.5 sm:p-4 flex-1 flex flex-col min-w-0">
        <h3 className="font-bold text-[13px] sm:text-[15.5px] text-slate-900 leading-snug line-clamp-2 min-h-[2.25rem] sm:min-h-[2.65rem] break-words group-hover:text-nex-brand">
          <Link href={detailHref} className="hover:underline underline-offset-4">
            {course.name}
          </Link>
        </h3>

        <p className="mt-1 text-[11px] sm:text-sm text-slate-600 line-clamp-2 min-h-[1.95rem] sm:min-h-[2.5rem] break-words">
          {course.short || ''}
        </p>

        {(course.badges || []).length > 0 ? (
          <div className="mt-1.5 sm:mt-2 flex flex-wrap gap-1">
            {(course.badges || []).slice(0, 2).map((b) => (
              <span
                key={b}
                className="text-[9px] sm:text-[10px] font-semibold uppercase tracking-wide text-slate-700 bg-slate-100 border border-slate-200/80 rounded-md px-1.5 sm:px-2 py-0.5 truncate max-w-full"
              >
                ✓ {b}
              </span>
            ))}
          </div>
        ) : null}

        <div className="mt-auto pt-2.5 sm:pt-3 border-t border-slate-100">
          <div className="flex flex-wrap items-center justify-between gap-x-1.5 gap-y-1">
            <div className="flex items-baseline gap-1.5 min-w-0">
              {course.price != null ? (
                <span className="text-[15px] sm:text-xl font-extrabold text-slate-900 leading-none">{formatINR(course.price)}</span>
              ) : (
                <span className="text-xs sm:text-sm font-semibold text-nex-muted">
                  {isContactOnly ? 'Enquire for details' : 'Pricing on request'}
                </span>
              )}
              {course.mrp && course.price && course.mrp > course.price ? (
                <span className="text-[10.5px] sm:text-xs line-through text-slate-400 leading-none">{formatINR(course.mrp)}</span>
              ) : null}
            </div>
            {savings > 0 ? (
              <span className="text-[9.5px] sm:text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-full px-1.5 sm:px-2 py-0.5 whitespace-nowrap">
                Save {formatINR(savings)}
              </span>
            ) : null}
          </div>

          <div className="mt-2.5">
            {isContactOnly ? (
              isExternalContact ? (
                <a
                  href={contactHref}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="nex-btn-primary w-full inline-flex items-center justify-center !rounded-xl !py-2 sm:!py-2.5 !px-3 text-[12px] sm:text-[13px] font-bold text-center whitespace-nowrap"
                >
                  {contactLabel} →
                </a>
              ) : (
                <a
                  href={contactHref}
                  className="nex-btn-primary w-full inline-flex items-center justify-center !rounded-xl !py-2 sm:!py-2.5 !px-3 text-[12px] sm:text-[13px] font-bold text-center whitespace-nowrap"
                >
                  {contactLabel} →
                </a>
              )
            ) : (
              <Link
                href={buyHref}
                className="nex-btn-primary w-full inline-flex items-center justify-center !rounded-xl !py-2 sm:!py-2.5 !px-3 text-[12px] sm:text-[13px] font-bold text-center whitespace-nowrap"
              >
                Enroll Now →
              </Link>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
