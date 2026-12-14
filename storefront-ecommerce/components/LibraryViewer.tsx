'use client';

import { useState, useMemo } from 'react';
import type { LibraryCourseDetail, LibrarySection } from '@/lib/types';

interface Props {
  course: LibraryCourseDetail;
}

/**
 * Faithful re-implementation of the captured nexedu.org "library viewer" UI:
 *   1. Numbered button dashboard (sections.short_label)
 *   2. Click a number → list of resources for that section
 *   3. Back to menu → returns to the dashboard
 *
 * All copy / accent / footer note come from the LMS Website Builder + Library
 * admin, so the same UI works for B.Com, BSc, CMA, NEET, etc.
 */
export function LibraryViewer({ course }: Props) {
  const [openSectionId, setOpenSectionId] = useState<number | null>(null);

  const accent = course.accent_color || '#facc15';
  const headerStyle = useMemo(
    () => ({
      background: 'linear-gradient(135deg, #0f172a 0%, #1e293b 100%)',
    }),
    [],
  );
  const buttonStyle = useMemo(
    () => ({
      '--lib-accent': accent,
    }) as React.CSSProperties,
    [accent],
  );

  const openSection = openSectionId
    ? course.sections.find((s) => s.id === openSectionId) || null
    : null;

  return (
    <div
      className="mx-auto flex w-full max-w-3xl flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-[0_20px_60px_-10px_rgba(0,0,0,0.15)]"
      style={buttonStyle}
    >
      {openSection ? (
        <SectionView
          section={openSection}
          onBack={() => setOpenSectionId(null)}
        />
      ) : (
        <Dashboard
          course={course}
          headerStyle={headerStyle}
          accent={accent}
          onPick={(id) => setOpenSectionId(id)}
        />
      )}

      {course.footer_note ? (
        <footer className="mt-auto border-t border-slate-200 bg-slate-50 px-5 py-4 text-center text-sm font-medium text-slate-600">
          <FooterNote text={course.footer_note} />
        </footer>
      ) : null}
    </div>
  );
}

/* ---------------------------------------------------------------- Dashboard */

function Dashboard({
  course,
  headerStyle,
  accent,
  onPick,
}: {
  course: LibraryCourseDetail;
  headerStyle: React.CSSProperties;
  accent: string;
  onPick: (id: number) => void;
}) {
  return (
    <>
      <header className="px-5 py-10 text-center" style={headerStyle}>
        <h1 className="text-2xl font-extrabold leading-tight text-white drop-shadow md:text-3xl">
          {course.dashboard_title || course.name}
        </h1>
        {course.dashboard_subtitle ? (
          <p className="mt-2 text-base font-normal text-slate-300">
            {course.dashboard_subtitle}
          </p>
        ) : null}

        {course.sections.length > 0 ? (
          <nav
            className="mt-7 flex flex-wrap justify-center gap-3"
            aria-label="Section selection"
          >
            {course.sections.map((s) => (
              <button
                key={s.id}
                type="button"
                onClick={() => onPick(s.id)}
                aria-label={`Open ${s.label}`}
                className="lib-num-btn flex h-12 w-12 items-center justify-center rounded-xl bg-white text-xl font-extrabold text-slate-900 shadow-md transition-all duration-200 hover:-translate-y-1 hover:scale-110 md:h-16 md:w-16 md:text-2xl"
                style={{
                  // Hover effect uses the accent color; styled below in <style>.
                  ['--lib-accent' as never]: accent,
                }}
              >
                {s.short_label || String(s.id)}
              </button>
            ))}
          </nav>
        ) : null}
      </header>

      <div className="px-10 py-10 text-center text-sm text-slate-400">
        {course.sections.length === 0 ? (
          <p>Resources will appear here soon. Check back!</p>
        ) : (
          <p>Select a section above to access study materials.</p>
        )}
      </div>

      <style jsx>{`
        :global(.lib-num-btn:hover) {
          background: var(--lib-accent) !important;
          color: #000 !important;
          box-shadow: 0 10px 20px
            color-mix(in oklab, var(--lib-accent) 40%, transparent);
        }
      `}</style>
    </>
  );
}

/* ----------------------------------------------------------------- List view */

function SectionView({
  section,
  onBack,
}: {
  section: LibrarySection;
  onBack: () => void;
}) {
  return (
    <div className="bg-white">
      <div className="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-5 py-5 sm:px-7">
        <h2 className="m-0 text-lg font-bold text-slate-800 sm:text-xl">
          {section.label}
        </h2>
        <button
          type="button"
          onClick={onBack}
          className="inline-flex items-center gap-1.5 rounded-full border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition hover:border-slate-900 hover:bg-slate-100 hover:text-slate-900"
        >
          ← Back to menu
        </button>
      </div>

      {section.resources.length === 0 ? (
        <div className="p-10 text-center text-sm text-slate-500">
          No resources in this section yet.
        </div>
      ) : (
        <ul className="grid gap-4 p-6 sm:grid-cols-2 sm:p-7">
          {section.resources.map((r) => (
            <li key={r.id}>
              <a
                href={r.url}
                target="_blank"
                rel="noopener noreferrer"
                title={r.tooltip || r.title}
                className="group flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 transition hover:-translate-y-0.5 hover:border-slate-400 hover:shadow-md"
              >
                <div className="flex-1">
                  <span className="block text-base font-bold text-slate-700">
                    {r.title}
                  </span>
                  {r.tag ? (
                    <span className="mt-1 inline-block rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-500">
                      {r.tag}
                    </span>
                  ) : null}
                </div>
                <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-500 transition group-hover:bg-blue-500 group-hover:text-white">
                  <svg
                    width="18"
                    height="18"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    viewBox="0 0 24 24"
                    aria-hidden
                  >
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                    <polyline points="7 10 12 15 17 10" />
                    <line x1="12" x2="12" y1="15" y2="3" />
                  </svg>
                </div>
              </a>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

/* Footer note: highlight the channel/anchor word in bold like the original. */
function FooterNote({ text }: { text: string }) {
  return <span className="[&_strong]:font-bold [&_strong]:text-slate-900">{text}</span>;
}
