import type { ManualReview } from '@/lib/types';

export function ManualReviews({ reviews = [] }: { reviews?: ManualReview[] }) {
  const visible = reviews.filter((review) => review?.name?.trim() && review?.text?.trim());
  if (!visible.length) return null;

  return (
    <section className="container nex-section-tight">
      <header className="mx-auto max-w-3xl text-center">
        <span className="nex-badge">Student feedback</span>
        <h2 className="mt-3 font-display text-3xl font-bold md:text-4xl">What our students say</h2>
        <p className="mt-3 text-nex-muted">Feedback shared by our students and parents.</p>
      </header>
      <div className="mx-auto mt-8 grid max-w-6xl gap-5 md:grid-cols-2 lg:grid-cols-3">
        {visible.map((review, index) => {
          const rating = Math.max(1, Math.min(5, Number(review.rating) || 5));
          return (
            <article key={`${review.name}-${index}`} className="nex-card flex h-full flex-col p-6">
              <div className="flex items-start justify-between gap-4">
                <div className="min-w-0">
                  <h3 className="truncate font-display font-bold text-nex-ink">{review.name}</h3>
                  {review.role ? <p className="mt-1 text-sm text-nex-muted">{review.role}</p> : null}
                </div>
                <ManualStars value={rating} />
              </div>
              <p className="mt-5 whitespace-pre-line text-sm leading-7 text-nex-muted">{review.text}</p>
            </article>
          );
        })}
      </div>
    </section>
  );
}

function ManualStars({ value }: { value: number }) {
  return (
    <span className="inline-flex shrink-0 text-amber-500" aria-label={`${value} out of 5 stars`}>
      {[1, 2, 3, 4, 5].map((star) => (
        <svg key={star} viewBox="0 0 24 24" width="15" height="15" aria-hidden fill={star <= value ? 'currentColor' : 'none'} stroke="currentColor" strokeWidth="1.5">
          <path d="m12 17.3 6.18 3.7-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21Z" />
        </svg>
      ))}
    </span>
  );
}
