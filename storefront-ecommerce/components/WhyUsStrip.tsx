import { Illustration } from './Illustration';

const ITEMS = [
  { icon: 'fa-solid fa-graduation-cap', title: 'Expert faculty',    text: 'Industry mentors and experienced educators.' },
  { icon: 'fa-solid fa-video',          title: 'Live + recorded',   text: 'Two-way live classes and watch-anytime recordings.' },
  { icon: 'fa-solid fa-book-open',      title: 'Free book library', text: 'Curated PDFs and notes for every subject.' },
  { icon: 'fa-solid fa-clipboard-check',title: 'Mock tests',        text: 'Chapter, sectional and full-syllabus practice.' },
  { icon: 'fa-solid fa-laptop',         title: 'Any device',        text: 'Phone, tablet, laptop or desktop — learn anywhere.' },
  { icon: 'fa-solid fa-comments',       title: 'Doubt support',     text: 'WhatsApp + in-app doubt clearing with mentors.' },
];

export function WhyUsStrip() {
  return (
    <section className="container nex-section-tight relative">
      <div aria-hidden="true" className="pointer-events-none absolute -z-10 top-12 right-0 w-72 h-72 rounded-full bg-nex-brand/10 blur-3xl" />
      <header className="mb-6 md:mb-8 max-w-2xl">
        <h2 className="nex-section-title">Why students choose us</h2>
        <p className="nex-section-subtitle">
          Everything a student needs — structured batches, books, tests and mentors — under one roof.
        </p>
      </header>
      <div className="grid gap-8 lg:grid-cols-12 items-start">
        <ul className="grid gap-4 sm:grid-cols-2 lg:col-span-8 lg:grid-cols-2">
          {ITEMS.map((it) => (
            <li key={it.title} className="bg-white border border-slate-200/90 rounded-2xl p-5 flex gap-4 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all">
              <span className="shrink-0 w-11 h-11 rounded-xl bg-nex-brand/10 text-nex-brand grid place-items-center text-lg">
                <i className={it.icon} aria-hidden="true" />
              </span>
              <div>
                <h3 className="font-bold text-slate-900">{it.title}</h3>
                <p className="text-sm text-slate-600 mt-1">{it.text}</p>
              </div>
            </li>
          ))}
        </ul>
        <aside className="hidden lg:block lg:col-span-4 lg:sticky lg:top-24">
          <div className="nex-card p-6 text-center">
            <Illustration name="community" className="w-full h-auto" />
            <p className="mt-3 font-semibold text-nex-ink">A community of learners</p>
            <p className="mt-1 text-sm text-nex-muted">
              Mentor-led batches, peer doubt-solving, and revision drives before every exam — never study alone.
            </p>
          </div>
        </aside>
      </div>
    </section>
  );
}
