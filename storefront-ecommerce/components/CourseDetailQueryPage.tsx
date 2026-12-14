'use client';

import { useEffect, useState } from 'react';
import { useSearchParams, useRouter } from 'next/navigation';
import Link from 'next/link';
import { api, ApiError } from '@/lib/api';
import type { CourseDetail } from '@/lib/types';
import { TrackViewItem } from '@/components/TrackViewItem';
import { AddOnsPicker } from '@/components/AddOnsPicker';
import { DetailPageSkeleton } from '@/components/Skeletons';
import { ProductMediaGallery } from '@/components/ProductMediaGallery';

export function CourseDetailQueryPage() {
  const router = useRouter();
  const sp = useSearchParams();
  let slug = (sp.get('slug') || '').trim();
  if (!slug && typeof window !== 'undefined') {
    const pathParts = window.location.pathname.split('/').filter(Boolean);
    const coursesIndex = pathParts.indexOf('courses');
    if (coursesIndex >= 0 && pathParts[coursesIndex + 1]) {
      slug = pathParts[coursesIndex + 1];
    }
  }

  useEffect(() => {
    if (slug && typeof window !== 'undefined') {
      const pathname = window.location.pathname;
      if (pathname.includes('/course/')) {
        const basePath = pathname.slice(0, pathname.indexOf('/course/'));
        window.history.replaceState(null, '', `${basePath}/courses/${encodeURIComponent(slug)}/`);
      }
    }
  }, [slug]);

  const [course, setCourse] = useState<CourseDetail | null>(null);
  const [err, setErr] = useState('');
  const [openModule, setOpenModule] = useState<number | null>(0);

  useEffect(() => {
    if (!slug) return;
    let cancelled = false;
    setErr('');
    setCourse(null);
    api
      .call<CourseDetail>(`/catalog/courses/${encodeURIComponent(slug)}`)
      .then((c) => {
        if (!cancelled) setCourse(c);
      })
      .catch((e) => {
        if (cancelled) return;
        if (e instanceof ApiError && e.status === 404) {
          setErr('Course not found.');
        } else {
          setErr(e instanceof Error ? e.message : 'Could not load course.');
        }
      });
    return () => {
      cancelled = true;
    };
  }, [slug]);

  if (!slug) {
    return (
      <div className="container nex-section">
        <div className="nex-card p-8 text-center">
          <p className="text-nex-muted">Missing course slug.</p>
          <Link href="/courses" className="nex-link block mt-3">Browse courses</Link>
        </div>
      </div>
    );
  }

  if (err) {
    return (
      <div className="container nex-section">
        <div className="nex-card p-8 text-center">
          <p className="text-nex-muted">{err}</p>
          <Link href="/courses" className="nex-link block mt-3">Browse courses</Link>
        </div>
      </div>
    );
  }

  if (!course) {
    return <DetailPageSkeleton />;
  }

  const metaPills: { icon: string; label: string }[] = [];
  if (course.course_duration) metaPills.push({ icon: 'fa-regular fa-calendar', label: course.course_duration });
  if (course.time_duration) metaPills.push({ icon: 'fa-regular fa-clock', label: course.time_duration });
  if (course.class_size) metaPills.push({ icon: 'fa-solid fa-users', label: course.class_size });
  if (course.meta_extra?.language) metaPills.push({ icon: 'fa-solid fa-language', label: course.meta_extra.language });
  if (course.meta_extra?.level) metaPills.push({ icon: 'fa-solid fa-signal', label: course.meta_extra.level });
  if (course.fulfillment_type === 'shippable') {
    metaPills.push({ icon: 'fa-solid fa-box-open', label: 'Study Material Included' });
  }

  return (
    <>
      <TrackViewItem
        id={typeof course.id === 'number' ? course.id : 0}
        name={course.name}
        price={typeof course.price === 'number' ? course.price : 0}
        category={course.category?.name}
      />

      {/* Compact Breadcrumb */}
      <section className="bg-white/60 backdrop-blur-xs border-b border-slate-200/70">
        <div className="container py-3">
          <nav className="flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
            <Link href="/" className="hover:text-nex-brand transition-colors">Home</Link>
            <span>/</span>
            <Link href="/courses" className="hover:text-nex-brand transition-colors">Courses</Link>
            {course.category?.name ? (
              <>
                <span>/</span>
                <span className="text-slate-600">{course.category.name}</span>
              </>
            ) : null}
            <span>/</span>
            <span className="text-slate-900 font-medium line-clamp-1">{course.name}</span>
          </nav>
        </div>
      </section>

      {/* Main 2-Column Content: Image & Buy Box immediately above the fold */}
      <section className="container py-5 sm:py-8 grid lg:grid-cols-12 gap-6 lg:gap-10">
        <div className="lg:col-span-7 space-y-6">
          <div>
            <div className="flex flex-wrap items-center gap-2">
              <span className="nex-badge">{course.category?.name || 'Course'}</span>
              {course.subcategory?.name ? (
                <span className="inline-flex items-center rounded-full bg-white/80 px-2.5 py-0.5 text-xs font-medium text-slate-700 border border-slate-200">
                  {course.subcategory.name}
                </span>
              ) : null}
            </div>
            <h1 className="mt-2 font-display text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-tight">
              {course.name}
            </h1>
          </div>

          <ProductMediaGallery
            name={course.name}
            image={course.image}
            promoVideoUrl={course.promo_video_url}
            media={course.media}
          />

          {/* Mobile Buy Box */}
          <div className="lg:hidden space-y-3">
            <AddOnsPicker course={course} />
            <div className="rounded-xl border border-slate-200 bg-white/85 px-4 py-3 flex items-center justify-between gap-3 text-xs">
              <span className="text-slate-600">Have questions before enrolling?</span>
              <Link href="/contact" className="font-semibold text-nex-brand hover:underline shrink-0">
                Talk to Counsellor →
              </Link>
            </div>
          </div>

          {/* Course Summary & Key Details (shifted below image & enroll buttons) */}
          {(course.short || metaPills.length > 0) ? (
            <section className="rounded-2xl border border-slate-200/90 bg-white/90 p-5 sm:p-6 shadow-xs space-y-4">
              {course.short ? (
                <p className="text-sm sm:text-base text-slate-600 leading-relaxed">
                  {course.short}
                </p>
              ) : null}
              {metaPills.length > 0 ? (
                <div className="flex flex-wrap gap-2">
                  {metaPills.map((m, i) => (
                    <span
                      key={i}
                      className="inline-flex items-center gap-1.5 rounded-lg bg-slate-50 border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700"
                    >
                      <i className={`${m.icon} text-nex-brand`} aria-hidden />
                      {m.label}
                    </span>
                  ))}
                </div>
              ) : null}
            </section>
          ) : null}

          {/* Course Highlights */}
          {Array.isArray(course.highlights) && course.highlights.length > 0 ? (
            <section className="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs">
              <h2 className="font-display text-lg sm:text-xl font-bold text-slate-900">
                What&apos;s Included
              </h2>
              <ul className="mt-4 grid gap-3 sm:grid-cols-2">
                {course.highlights.map((h, i) => (
                  <li key={i} className="flex items-start gap-2.5 text-sm text-slate-700">
                    <span className="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-50 text-emerald-600 border border-emerald-200/70">
                      <i className="fa-solid fa-check text-[10px]" aria-hidden />
                    </span>
                    <span className="leading-snug">{h}</span>
                  </li>
                ))}
              </ul>
            </section>
          ) : null}

          {/* About This Course */}
          {course.long_description || course.description ? (
            <article className="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs">
              <h2 className="font-display text-lg sm:text-xl font-bold text-slate-900 mb-3">
                About This Course
              </h2>
              <div
                className="nex-prose text-slate-700"
                dangerouslySetInnerHTML={{ __html: course.long_description || course.description }}
              />
            </article>
          ) : null}

          {/* Curriculum / Syllabus */}
          {Array.isArray(course.curriculum) && course.curriculum.length > 0 ? (
            <section className="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs">
              <div className="flex items-center justify-between gap-2 mb-4">
                <h2 className="font-display text-lg sm:text-xl font-bold text-slate-900">
                  Course Curriculum
                </h2>
                <span className="text-xs font-medium text-slate-500">
                  {course.curriculum.length} {course.curriculum.length === 1 ? 'Module' : 'Modules'}
                </span>
              </div>
              <div className="space-y-2.5">
                {course.curriculum.map((mod, idx) => {
                  const isOpen = openModule === idx;
                  return (
                    <div key={idx} className="rounded-xl border border-slate-200 overflow-hidden">
                      <button
                        type="button"
                        onClick={() => setOpenModule(isOpen ? null : idx)}
                        className="w-full flex items-center justify-between gap-3 px-4 py-3 text-left bg-slate-50/70 hover:bg-slate-100/70 transition-colors"
                      >
                        <span className="font-semibold text-sm text-slate-900">{mod.title}</span>
                        <span className="text-xs text-slate-500 shrink-0">
                          {Array.isArray(mod.items) ? `${mod.items.length} lessons` : ''}
                          <i
                            className={`fa-solid fa-chevron-down ml-2 transition-transform ${isOpen ? 'rotate-180' : ''}`}
                            aria-hidden
                          />
                        </span>
                      </button>
                      {isOpen && Array.isArray(mod.items) && mod.items.length > 0 ? (
                        <ul className="divide-y divide-slate-100 bg-white px-4 py-2">
                          {mod.items.map((item, j) => (
                            <li key={j} className="py-2 flex items-center gap-2.5 text-sm text-slate-600">
                              <i className="fa-regular fa-circle-play text-nex-brand text-xs shrink-0" aria-hidden />
                              <span>{item}</span>
                            </li>
                          ))}
                        </ul>
                      ) : null}
                    </div>
                  );
                })}
              </div>
            </section>
          ) : null}

          {/* Instructor Card */}
          {course.instructor?.name ? (
            <section className="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-xs">
              <h2 className="font-display text-lg sm:text-xl font-bold text-slate-900 mb-4">
                Your Instructor
              </h2>
              <div className="flex items-start gap-4">
                {course.instructor.photo ? (
                  /* eslint-disable-next-line @next/next/no-img-element */
                  <img
                    src={course.instructor.photo}
                    alt={course.instructor.name}
                    className="h-16 w-16 rounded-2xl object-cover border border-slate-200 shrink-0"
                  />
                ) : (
                  <div className="h-16 w-16 rounded-2xl bg-nex-brandSoft text-nex-brand grid place-items-center font-bold text-xl shrink-0">
                    {course.instructor.name.charAt(0).toUpperCase()}
                  </div>
                )}
                <div className="min-w-0">
                  <h3 className="font-bold text-base text-slate-900">{course.instructor.name}</h3>
                  {course.instructor.bio ? (
                    <p className="mt-1 text-sm text-slate-600 leading-relaxed">{course.instructor.bio}</p>
                  ) : null}
                </div>
              </div>
            </section>
          ) : null}
        </div>

        {/* Desktop Sticky Buy Box */}
        <aside className="hidden lg:block lg:col-span-5 lg:sticky lg:top-24 self-start space-y-4">
          <AddOnsPicker course={course} />
          <div className="rounded-2xl border border-slate-200/90 bg-slate-50/80 p-4 flex items-center justify-between gap-3">
            <div>
              <p className="text-sm font-semibold text-slate-900">Need help choosing?</p>
              <p className="text-xs text-slate-500">Speak with our academic counsellor</p>
            </div>
            <Link
              href="/contact"
              className="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-nex-brand hover:border-nex-brand transition-colors shrink-0"
            >
              Contact Us
            </Link>
          </div>
        </aside>
      </section>
    </>
  );
}

