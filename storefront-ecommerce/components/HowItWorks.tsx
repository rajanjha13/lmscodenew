import Link from 'next/link';
import { Illustration } from './Illustration';

/**
 * "How it works" — three-step storyline shown on the home page between the
 * offers strip and the catalog grid. Pure presentational; no API calls.
 *
 * Designed to break up the long product grid with a cleaner visual rhythm and
 * give first-time visitors a quick mental model of how a purchase turns into a
 * live class.
 */
export function HowItWorks() {
  return (
    <section className="container nex-section-tight">
      <header className="mb-6 md:mb-8 max-w-2xl">
        <span className="nex-badge">How it works</span>
        <h2 className="nex-section-title mt-2">From your wishlist to your first class — in three taps</h2>
        <p className="nex-section-subtitle">
          Choose what you need—live or recorded, books, validity, devices—then start learning the same day.
        </p>
      </header>

      <ol className="grid gap-6 md:grid-cols-3">
        <Step
          n={1}
          tone="brand"
          illustration="study"
          title="Pick a course"
          body="Browse programs that match your goals and open the one that fits you best."
        />
        <Step
          n={2}
          tone="accent"
          illustration="online-class"
          title="Customise & checkout"
          body="Choose Live or Recorded, add books, validity and extra devices. See the final price live, then pay securely."
        />
        <Step
          n={3}
          tone="mint"
          illustration="success"
          title="Start learning today"
          body="Your access is set up right after payment. One login for live classes, recordings, and study materials."
        />
      </ol>

      <div className="mt-10 text-center">
        <Link href="/courses" className="nex-btn-primary inline-flex">Explore courses</Link>
      </div>
    </section>
  );
}

interface StepProps {
  n: number;
  tone: 'brand' | 'accent' | 'mint';
  illustration: 'study' | 'online-class' | 'success';
  title: string;
  body: string;
}

function Step({ n, tone, illustration, title, body }: StepProps) {
  const ring: Record<StepProps['tone'], string> = {
    brand:  'bg-nex-brand text-white',
    accent: 'bg-nex-accent text-nex-accentInk',
    mint:   'bg-nex-mint text-nex-mintInk',
  };
  const wash: Record<StepProps['tone'], string> = {
    brand:  'from-nex-brand/15',
    accent: 'from-nex-accent/15',
    mint:   'from-nex-mint/30',
  };
  return (
    <li className="bg-white border border-slate-200/90 rounded-2xl p-5 sm:p-6 relative overflow-hidden shadow-sm hover:shadow-lg transition-all h-full flex flex-col">
      <div className={`pointer-events-none absolute -top-12 -right-10 w-44 h-44 rounded-full bg-gradient-to-br ${wash[tone]} to-transparent`} />
      <div className="relative flex-1 flex flex-col">
        <div className="flex items-center gap-3">
          <span className={`inline-flex w-9 h-9 shrink-0 items-center justify-center rounded-full font-bold text-sm ${ring[tone]}`}>
            {n}
          </span>
          <h3 className="font-display text-base sm:text-lg font-bold text-slate-900">{title}</h3>
        </div>
        <div className="mt-4 mx-auto w-full max-w-[160px] sm:max-w-[200px]">
          <Illustration name={illustration} className="w-full h-auto max-h-28 sm:max-h-36" label="" />
        </div>
        <p className="mt-auto pt-4 text-sm text-slate-600 leading-relaxed">{body}</p>
      </div>
    </li>
  );
}
