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
  const shortText = (course.short || '').trim();
  return (
    <div
      style={{ contentVisibility: 'auto', containIntrinsicSize: '0 440px' }}
      className="group w-full min-w-0 h-full bg-white border border-slate-200/85 rounded-2xl shadow-sm overflow-hidden flex flex-col transition-all duration-300 hover:-translate-y-1 hover:shadow-lg hover:border-nex-brand/40"
    >
      <Link href={detailHref} className="block p-2.5 pb-0 sm:p-3 sm:pb-0">
        <div className="aspect-[4/5] w-full rounded-xl bg-slate-50 overflow-hidden relative border border-slate-100">
          {course.image ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img
              src={course.image}
              alt={course.name}
              className="absolute inset-0 w-full h-full object-cover object-top group-hover:scale-[1.03] transition-transform duration-500"
              loading="lazy"
              decoding="async"
              fetchPriority="low"
            />
          ) : (
            <div className="absolute inset-0 grid place-items-center text-nex-muted text-xs sm:text-sm font-semibold px-3 text-center">
              {course.name.slice(0, 36)}
            </div>
          )}
        </div>
      </Link>

      <div className="px-3 pt-2.5 pb-3 sm:px-3.5 sm:pt-3 sm:pb-3.5 flex-1 flex flex-col min-w-0 text-center">
        {course.category?.name ? (
          <p className="mb-1 text-[10px] sm:text-[10.5px] font-bold uppercase tracking-wider text-slate-500 truncate">
            {decodeHtmlEntities(course.category.name)}
            {course.subcategory?.name ? ` · ${decodeHtmlEntities(course.subcategory.name)}` : ''}
          </p>
        ) : null}

        <h3 className="font-bold text-[13.5px] sm:text-[15px] text-slate-900 leading-snug line-clamp-2 break-words group-hover:text-nex-brand">
          <Link href={detailHref} className="hover:underline underline-offset-4">
            {course.name}
          </Link>
        </h3>

        {shortText ? (
          <p className="mt-1 text-[11px] sm:text-xs text-slate-500 line-clamp-1 break-words">
            {shortText}
          </p>
        ) : null}

        {(course.badges || []).length > 0 ? (
          <div className="mt-1.5 flex flex-wrap items-center justify-center gap-1">
            {(course.badges || []).slice(0, 2).map((b) => (
              <span
                key={b}
                className="text-[9px] sm:text-[10px] font-semibold uppercase tracking-wide text-slate-600 bg-slate-100 border border-slate-200/70 rounded-md px-1.5 py-0.5 truncate max-w-full"
              >
                {b}
              </span>
            ))}
          </div>
        ) : null}

        <div className="mt-auto pt-2.5">
          <div className="flex flex-wrap items-center justify-center gap-x-1.5 gap-y-1">
            {course.price != null ? (
              <span className="text-[15px] sm:text-[18px] font-extrabold text-nex-brand leading-none">{formatINR(course.price)}</span>
            ) : (
              <span className="text-xs sm:text-sm font-semibold text-nex-muted">
                {isContactOnly ? 'Enquire for details' : 'Pricing on request'}
              </span>
            )}
            {course.mrp && course.price && course.mrp > course.price ? (
              <span className="text-[11px] sm:text-xs line-through text-slate-400 leading-none">{formatINR(course.mrp)}</span>
            ) : null}
            {course.discount_pct > 0 ? (
              <span className="text-[9.5px] sm:text-[10.5px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200/80 rounded-full px-1.5 py-0.5 leading-none whitespace-nowrap">
                {course.discount_pct}% OFF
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
                  className="nex-btn-primary w-full inline-flex items-center justify-center !rounded-xl !py-2 sm:!py-2.5 !px-3 text-[12px] sm:text-[13px] font-bold text-center whitespace-nowrap !shadow-sm hover:!shadow-md"
                >
                  {contactLabel} →
                </a>
              ) : (
                <a
                  href={contactHref}
                  className="nex-btn-primary w-full inline-flex items-center justify-center !rounded-xl !py-2 sm:!py-2.5 !px-3 text-[12px] sm:text-[13px] font-bold text-center whitespace-nowrap !shadow-sm hover:!shadow-md"
                >
                  {contactLabel} →
                </a>
              )
            ) : (
              <Link
                href={buyHref}
                className="nex-btn-primary w-full inline-flex items-center justify-center !rounded-xl !py-2 sm:!py-2.5 !px-3 text-[12px] sm:text-[13px] font-bold text-center whitespace-nowrap !shadow-sm hover:!shadow-md"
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
