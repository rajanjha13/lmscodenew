import type { ReactNode } from 'react';

interface Props {
  badge: string;
  title: string;
  updated: string;
  children: ReactNode;
}

export function LegalPage({ badge, title, updated, children }: Props) {
  return (
    <section className="container nex-section max-w-3xl prose prose-sm">
      <span className="nex-badge not-prose">{badge}</span>
      <h1 className="not-prose mt-3 font-display text-3xl md:text-4xl font-bold">{title}</h1>
      <p className="not-prose text-nex-muted mt-2">Last updated: {updated}</p>
      <div className="mt-6 [&>h2]:mt-8 [&>h2]:font-semibold [&>h2]:text-lg [&>p]:text-nex-muted [&>p]:mt-2 [&>ul]:list-disc [&>ul]:pl-5 [&>ul>li]:text-nex-muted">
        {children}
      </div>
    </section>
  );
}
