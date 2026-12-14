'use client';

import { useState } from 'react';
import type { SiteSettings } from '@/lib/types';

interface Props {
  faq: NonNullable<SiteSettings['home_copy']['faq']>;
}

/* Accordion-style FAQ block for the home page.
 *
 * The data is admin-driven (Website Builder → FAQ). Each item is rendered
 * with first paragraph open, others closed; clicking toggles independently
 * so multiple answers can be open at once (mobile thumb scrolling friendly).
 *
 * The same `items` array is also serialised as `FAQPage` JSON-LD by the page
 * itself — see app/page.tsx — so Google can surface the answers as rich
 * results without us shipping a separate hidden block. */
export function HomeFAQ({ faq }: Props) {
  const [openMap, setOpenMap] = useState<Record<number, boolean>>(() => ({ 0: true }));

  if (!faq?.items?.length) return null;

  const toggle = (idx: number) =>
    setOpenMap((m) => ({ ...m, [idx]: !m[idx] }));

  return (
    <section className="container nex-section-tight">
      <header className="text-center max-w-2xl mx-auto">
        <span className="nex-badge">FAQ</span>
        <h2 className="mt-3 font-display text-3xl md:text-4xl font-bold">
          {faq.heading || 'Frequently asked questions'}
        </h2>
        {faq.subheading ? (
          <p className="mt-3 text-nex-muted">{faq.subheading}</p>
        ) : null}
      </header>

      <div className="mt-6 md:mt-8 max-w-3xl mx-auto space-y-3">
        {faq.items.map((item, idx) => {
          const open = !!openMap[idx];
          return (
            <div
              key={`${idx}-${item.question.slice(0, 24)}`}
              className={`nex-card overflow-hidden transition-shadow ${open ? 'shadow-md' : ''}`}
            >
              <button
                type="button"
                aria-expanded={open}
                aria-controls={`faq-panel-${idx}`}
                onClick={() => toggle(idx)}
                className="flex w-full items-start gap-4 px-5 py-4 text-left"
              >
                <span className="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-nex-brand/10 text-nex-brand font-semibold text-sm">
                  {idx + 1}
                </span>
                <span className="flex-1 font-semibold text-nex-ink leading-snug">
                  {item.question}
                </span>
                <Chevron open={open} />
              </button>
              <div
                id={`faq-panel-${idx}`}
                className={`grid transition-[grid-template-rows] duration-200 ease-out ${
                  open ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'
                }`}
              >
                <div className="overflow-hidden">
                  <div className="px-5 pb-5 pt-0 ml-11 text-sm text-nex-muted whitespace-pre-line leading-relaxed">
                    {item.answer}
                  </div>
                </div>
              </div>
            </div>
          );
        })}
      </div>
    </section>
  );
}

function Chevron({ open }: { open: boolean }) {
  return (
    <svg
      viewBox="0 0 24 24"
      width="20"
      height="20"
      fill="none"
      stroke="currentColor"
      strokeWidth="2"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden
      className={`shrink-0 mt-1 text-nex-muted transition-transform duration-200 ${open ? 'rotate-180' : ''}`}
    >
      <polyline points="6 9 12 15 18 9" />
    </svg>
  );
}
