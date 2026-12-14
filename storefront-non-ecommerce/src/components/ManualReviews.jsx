import { Quote, Star } from 'lucide-react';

const ManualReviews = ({ reviews = [] }) => {
  const visible = reviews.filter((review) => review?.name && review?.text);
  if (!visible.length) return null;

  return (
    <section className="py-8 md:py-10">
      <div className="container mx-auto px-4 max-w-6xl">
        <div className="mb-6 md:mb-8 text-center max-w-2xl mx-auto">
          <span className="inline-flex items-center rounded-full bg-blue-50 border border-blue-200/70 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-blue-700">
            Testimonials
          </span>
          <h2 className="mt-2.5 text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
            What Our Students Say
          </h2>
          <p className="mt-1.5 text-sm sm:text-base text-slate-600">
            Feedback shared by our students and parents.
          </p>
        </div>

        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 items-stretch">
          {visible.map((review, index) => {
            const initial = (review.name || 'S').trim().charAt(0).toUpperCase();
            const safeRating = Math.max(1, Math.min(5, Number(review.rating) || 5));
            return (
              <article
                key={`${review.name}-${index}`}
                className="h-full flex flex-col rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition-all hover:-translate-y-0.5 hover:shadow-md"
              >
                <div className="flex items-start justify-between gap-3">
                  <div className="flex items-center gap-3 min-w-0">
                    <span className="grid h-10 w-10 place-items-center rounded-full bg-amber-50 text-amber-700 font-bold text-sm border border-amber-200/70 shrink-0">
                      {initial}
                    </span>
                    <div className="min-w-0">
                      <h3 className="font-bold text-sm text-slate-900 truncate">{review.name}</h3>
                      {review.role ? (
                        <p className="text-xs text-slate-500 truncate">{review.role}</p>
                      ) : null}
                    </div>
                  </div>
                  <div className="flex text-amber-400 shrink-0 pt-0.5" aria-label={`${safeRating} out of 5 stars`}>
                    {[1, 2, 3, 4, 5].map((star) => (
                      <Star
                        key={star}
                        size={14}
                        fill={star <= safeRating ? 'currentColor' : 'none'}
                        className={star <= safeRating ? '' : 'text-slate-200'}
                      />
                    ))}
                  </div>
                </div>

                <div className="mt-3 flex-1">
                  <Quote size={14} className="text-slate-200 mb-1" aria-hidden="true" />
                  <p className="text-sm text-slate-600 leading-relaxed">{review.text}</p>
                </div>
              </article>
            );
          })}
        </div>
      </div>
    </section>
  );
};

export default ManualReviews;
