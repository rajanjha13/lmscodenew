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
  const catLabel = course.category?.name
    ? `${decodeHtmlEntities(course.category.name)}${course.subcategory?.name ? ` · ${decodeHtmlEntities(course.subcategory.name)}` : ''}`
    : '';
  const cardBadges = (course.badges || []).slice(0, 2);
  const hasTopBar = Boolean(catLabel || cardBadges.length > 0);
  return (
    <div
      style={{ contentVisibility: 'auto', containIntrinsicSize: '0 440px' }}
      className="group w-full min-w-0 h-full bg-white border border-slate-200/85 rounded-2xl shadow-sm overflow-hidden flex flex-col transition-all duration-300 hover:-translate-y-1 hover:shadow-lg hover:border-nex-brand/40"
    >
      {hasTopBar ? (
        <div className="flex items-center justify-between gap-2 px-2.5 pt-2.5 sm:px-3 sm:pt-3 min-w-0">
          <div className="min-w-0 flex-1">
            {catLabel ? (
              <span className="inline-flex max-w-full items-center truncate rounded-md bg-slate-100 px-2 py-0.5 text-[9.5px] sm:text-[10px] font-bold uppercase tracking-wider text-slate-600">
                {catLabel}
              </span>
            ) : null}
          </div>
          {cardBadges.length > 0 ? (
            <div className="flex shrink-0 items-center gap-1">
              {cardBadges.map((b) => (
                <span
                  key={b}
                  className="inline-flex items-center rounded-md border border-nex-brand/20 bg-nex-brand/10 px-1.5 py-0.5 text-[9px] sm:text-[9.5px] font-bold uppercase tracking-wide text-nex-brand whitespace-nowrap"
                >
                  {b}
                </span>
              ))}
            </div>
          ) : null}
        </div>
      ) : null}

      <Link href={detailHref} className={`block px-2.5 sm:px-3 ${hasTopBar ? 'pt-2' : 'pt-2.5 sm:pt-3'}`}>
        <div className="aspect-[4/5] w-full rounded-xl bg-slate-50 overflow-hidden relative border border-slate-100 flex items-center justify-center">
          {course.image ? (
            <>
              {/* Ambient blurred backdrop so 16:9 / 1:1 banners blend smoothly inside 4:5 cards */}
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src={course.image}
                alt=""
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 w-full h-full object-cover scale-110 blur-xl opacity-25"
                loading="lazy"
                decoding="async"
              />
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src={course.image}
                alt={course.name}
                className="relative z-[1] w-full h-full object-contain object-center transition-transform duration-500 group-hover:scale-[1.03]"
                loading="lazy"
                decoding="async"
                fetchPriority="low"
              />
            </>
          ) : (
            <div className="absolute inset-0 grid place-items-center text-nex-muted text-xs sm:text-sm font-semibold px-3 text-center">
              {course.name.slice(0, 36)}
            </div>
          )}
        </div>
      </Link>

      <div className="px-3 pt-2.5 pb-3 sm:px-3.5 sm:pt-3 sm:pb-3.5 flex-1 flex flex-col min-w-0 text-center">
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
