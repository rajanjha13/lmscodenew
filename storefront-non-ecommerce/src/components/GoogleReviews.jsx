import { ExternalLink, Quote, Star } from 'lucide-react';
import { useEffect, useState } from 'react';

function GoogleLogo({ size = 18 }) {
  return (
    <svg viewBox="0 0 24 24" width={size} height={size} aria-hidden="true">
      <path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5c-.3 1.5-1.1 2.8-2.4 3.6v3h3.9c2.3-2.1 3.5-5.2 3.5-8.8Z" />
      <path fill="#34A853" d="M12 24c3.2 0 6-1.1 8-3l-3.9-3c-1.1.7-2.5 1.2-4.1 1.2-3.2 0-5.9-2.1-6.8-5H1.2v3.1C3.2 21.3 7.3 24 12 24Z" />
      <path fill="#FBBC05" d="M5.2 14.2c-.2-.7-.4-1.5-.4-2.2s.1-1.5.4-2.2V6.7H1.2C.4 8.3 0 10.1 0 12s.4 3.7 1.2 5.3l4-3.1Z" />
      <path fill="#EA4335" d="M12 4.8c1.8 0 3.3.6 4.6 1.8l3.4-3.4C17.9 1.2 15.2 0 12 0 7.3 0 3.2 2.7 1.2 6.7l4 3.1c.9-2.9 3.6-5 6.8-5Z" />
    </svg>
  );
}

const cleanReviewText = (txt) =>
  String(txt || '')
    .replace(/(?:^|[\s\n])\?{2,}(?=$|[\s\n.,!])/g, '')
    .replace(/\s{2,}/g, ' ')
    .trim();

function ReviewCard({ author, photo, rating, timeLabel, text }) {
  const initial = (author || 'S').trim().charAt(0).toUpperCase();
  const safeRating = Math.max(1, Math.min(5, Number(rating) || 5));
  return (
    <article className="h-full flex flex-col rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition-all hover:-translate-y-0.5 hover:shadow-md">
      <div className="flex items-start justify-between gap-3">
        <div className="flex items-center gap-3 min-w-0">
          {photo ? (
            <img
              src={photo}
              alt={author}
              referrerPolicy="no-referrer"
              loading="lazy"
              className="h-10 w-10 rounded-full object-cover border border-slate-200 shrink-0"
            />
          ) : (
            <span className="grid h-10 w-10 place-items-center rounded-full bg-blue-50 text-blue-700 font-bold text-sm border border-blue-100 shrink-0">
              {initial}
            </span>
          )}
          <div className="min-w-0">
            <h3 className="font-bold text-sm text-slate-900 truncate">{author}</h3>
            {timeLabel ? (
              <p className="text-[11px] text-slate-500 truncate">{timeLabel}</p>
            ) : null}
          </div>
        </div>
        <span className="shrink-0 opacity-90" title="Verified on Google">
          <GoogleLogo size={16} />
        </span>
      </div>

      <div className="mt-3 flex items-center gap-1 text-amber-400" aria-label={`${safeRating} out of 5 stars`}>
        {[1, 2, 3, 4, 5].map((s) => (
          <Star key={s} size={14} fill={s <= safeRating ? 'currentColor' : 'none'} className={s <= safeRating ? '' : 'text-slate-200'} />
        ))}
      </div>

      <div className="relative mt-3 flex-1">
        <Quote size={14} className="text-slate-200 mb-1" aria-hidden="true" />
        <p className="text-sm text-slate-600 leading-relaxed line-clamp-5 whitespace-pre-line">
          {cleanReviewText(text)}
        </p>
      </div>
    </article>
  );
}

const GoogleReviews = ({ config, fallbackUrl = '' }) => {
  const widgetId = (config?.featurable_widget_id || '').trim();
  const [data, setData] = useState(null);
  const [failed, setFailed] = useState(false);

  useEffect(() => {
    if (!widgetId) return undefined;
    let cancelled = false;
    setFailed(false);
    fetch(`https://featurable.com/api/v1/widgets/${encodeURIComponent(widgetId)}`)
      .then((response) => {
        if (!response.ok) throw new Error('Google reviews are temporarily unavailable');
        return response.json();
      })
      .then((payload) => { if (!cancelled && payload?.success !== false) setData(payload); })
      .catch(() => { if (!cancelled) setFailed(true); });
    return () => { cancelled = true; };
  }, [widgetId]);

  const useLiveWidget = Boolean(widgetId && !failed && data);
  const liveReviews = useLiveWidget && Array.isArray(data.reviews)
    ? data.reviews.filter((r) => r?.comment).slice(0, 6).map((r) => ({
        author: r.reviewer?.displayName || 'Google user',
        photo: r.reviewer?.profilePhotoUrl || '',
        rating: r.starRating || 5,
        timeLabel: r.createTime ? new Date(r.createTime).toLocaleDateString() : 'Verified review',
        text: r.comment,
      }))
    : [];

  const cachedReviews = !useLiveWidget && config?.enabled && Array.isArray(config?.reviews)
    ? config.reviews.filter((r) => r?.text && r.text.trim() !== '').slice(0, 6).map((r) => ({
        author: r.author_name || 'Google user',
        photo: r.profile_photo_url || '',
        rating: r.rating || 5,
        timeLabel: r.relative_time || 'Verified review',
        text: r.text,
      }))
    : [];

  const items = useLiveWidget ? liveReviews : cachedReviews;
  if (items.length === 0) return null;

  const rating = Number(useLiveWidget ? data.averageRating : config?.rating || 5).toFixed(1);
  const total = Number(useLiveWidget ? data.totalReviewCount : config?.total || items.length);
  const profileUrl = (useLiveWidget ? data.profileUrl : config?.place_url) || fallbackUrl || 'https://www.google.com/maps';
  const heading = config?.heading || 'What our students say on Google';
  const subheading = config?.subheading || 'Verified reviews from students and parents on our Google Business Profile.';

  return (
    <section className="py-8 md:py-10">
      <div className="container mx-auto px-4 max-w-6xl">
        <div className="grid items-center gap-6 lg:grid-cols-[1fr_auto] mb-6 md:mb-8">
          <div>
            <span className="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-bold text-slate-700 shadow-2xs">
              <GoogleLogo size={14} />
              Google Reviews
            </span>
            <h2 className="mt-3 text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight text-slate-900">
              {heading}
            </h2>
            {subheading ? (
              <p className="mt-2 max-w-2xl text-sm sm:text-base text-slate-600">{subheading}</p>
            ) : null}
          </div>

          <a
            href={profileUrl}
            target="_blank"
            rel="noopener noreferrer"
            className="group rounded-2xl border border-amber-200/80 bg-white px-5 py-4 shadow-xs transition hover:-translate-y-0.5 hover:shadow-md"
          >
            <div className="flex items-center gap-3.5">
              <span className="grid h-12 w-12 place-items-center rounded-xl border border-slate-100 bg-slate-50">
                <GoogleLogo size={24} />
              </span>
              <div>
                <div className="flex items-baseline gap-1.5">
                  <strong className="text-2xl font-extrabold text-slate-900">{rating}</strong>
                  <small className="text-xs text-slate-500">/ 5</small>
                </div>
                <div className="flex text-amber-400">
                  {[1, 2, 3, 4, 5].map((star) => <Star key={star} size={15} fill="currentColor" />)}
                </div>
                <span className="mt-1 block text-xs text-slate-600">
                  {total.toLocaleString()} Google ratings · <span className="text-blue-600 font-semibold group-hover:underline">View all</span>
                </span>
              </div>
              <ExternalLink size={15} className="text-slate-400 group-hover:text-blue-600 transition-colors" />
            </div>
          </a>
        </div>

        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 items-stretch">
          {items.map((item, idx) => (
            <ReviewCard key={idx} {...item} />
          ))}
        </div>
      </div>
    </section>
  );
};

export default GoogleReviews;
