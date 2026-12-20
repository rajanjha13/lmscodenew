"use client";

import { useEffect, useState } from 'react';
import type { GoogleReview, GoogleReviewsBlock } from '@/lib/types';
import { api } from '@/lib/api';

/* Renders the cached Google Business Profile reviews returned by the LMS
 * site-settings endpoint. The LMS only contacts Google when the admin
 * clicks "Refresh now" in Website Builder — this component just paints
 * the cached payload, never triggers a fetch.
 *
 * Hidden entirely when:
 *   - the admin hasn't enabled the feature, or
 *   - no review with text is available yet (e.g. admin enabled the feature
 *     but never clicked Refresh, or every cached review is rating-only).
 *
 * Per Google's Places API attribution requirements we always show the
 * Google "G" logo near the rating + a "Powered by Google" footer with a
 * link to the merchant's Google listing. */
type FeaturableReview = {
  reviewId?: string;
  reviewer?: { displayName?: string; profilePhotoUrl?: string };
  starRating?: number | string;
  comment?: string;
  createTime?: string;
};

type FeaturablePayload = {
  success?: boolean;
  averageRating?: number | string;
  totalReviewCount?: number | string;
  profileUrl?: string;
  reviews?: FeaturableReview[];
};

function normaliseFeaturable(payload: FeaturablePayload, current: GoogleReviewsBlock): GoogleReviewsBlock {
  const reviews: GoogleReview[] = (Array.isArray(payload.reviews) ? payload.reviews : [])
    .filter((review) => typeof review?.comment === 'string' && review.comment.trim() !== '')
    .slice(0, 10)
    .map((review) => ({
      author_name: review.reviewer?.displayName?.trim() || 'Google user',
      author_url: '',
      profile_photo_url: review.reviewer?.profilePhotoUrl || '',
      rating: Math.max(1, Math.min(5, Number(review.starRating) || 5)),
      text: review.comment?.trim() || '',
      relative_time: review.createTime
        ? new Intl.DateTimeFormat(undefined, { year: 'numeric', month: 'short', day: 'numeric' }).format(new Date(review.createTime))
        : 'Verified review',
      time_iso: review.createTime || '',
    }));

  if (!reviews.length) return current;
  return {
    ...current,
    rating: Number(payload.averageRating) || current.rating,
    total: Number(payload.totalReviewCount) || reviews.length,
    place_url: payload.profileUrl || current.place_url,
    reviews,
  };
}

export function GoogleReviews({
  block: initialBlock,
  reviewLink = '',
}: {
  block?: GoogleReviewsBlock;
  reviewLink?: string;
}) {
  const [block, setBlock] = useState<GoogleReviewsBlock | undefined>(initialBlock);

  useEffect(() => {
    let cancelled = false;
    // Re-fetch site settings on the client so reviews stay fresh without a rebuild on static hosting.
    api.call<any>('/site/settings')
      .then((data) => {
        if (!cancelled && data && data.google_reviews) {
          const freshBlock = data.google_reviews as GoogleReviewsBlock;
          setBlock(freshBlock);

          const widgetId = freshBlock.featurable_widget_id?.trim();
          if (widgetId) {
            fetch(`https://api.featurable.com/v1/widgets/${encodeURIComponent(widgetId)}`)
              .then((response) => {
                if (!response.ok) throw new Error('Google reviews are temporarily unavailable');
                return response.json() as Promise<FeaturablePayload>;
              })
              .then((payload) => {
                if (!cancelled && payload?.success !== false) {
                  setBlock(normaliseFeaturable(payload, freshBlock));
                }
              })
              .catch(() => {
                // Keep the server-side cached reviews. The external widget is an enhancement,
                // never a single point of failure for the storefront.
              });
          }
        }
      })
      .catch((e) => console.warn('Failed to refresh Google reviews:', e));

    return () => { cancelled = true; };
  }, []);

  if (!block?.enabled) return null;
  const reviews = (block.reviews ?? []).filter((r) => r.text && r.text.trim() !== '');
  const placeUrl = block.place_url || reviewLink;
  if (reviews.length === 0) {
    return placeUrl ? <GoogleReviewsLink url={placeUrl} /> : null;
  }

  return (
    <section className="container nex-section-tight">
      <header className="flex flex-wrap items-start justify-between gap-6 max-w-5xl mx-auto">
        <div className="flex-1 min-w-[260px]">
          <span className="nex-badge inline-flex items-center gap-1.5">
            <GoogleG /> Google reviews
          </span>
          <h2 className="mt-3 font-display text-3xl md:text-4xl font-bold">
            {block.heading || 'What our students say on Google'}
          </h2>
          {block.subheading ? (
            <p className="mt-3 text-nex-muted max-w-2xl">{block.subheading}</p>
          ) : null}
        </div>
        <RatingHero
          rating={block.rating}
          total={block.total}
          placeUrl={placeUrl}
          placeName={block.place_name}
        />
      </header>

      <div className="mt-6 md:mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        {reviews.map((r, idx) => (
          <ReviewCard key={`${idx}-${r.author_name}`} r={r} />
        ))}
      </div>

      <PoweredByGoogle placeUrl={placeUrl} />
    </section>
  );
}

function GoogleReviewsLink({ url }: { url: string }) {
  return (
    <section className="container nex-section-tight">
      <div className="mx-auto max-w-3xl rounded-3xl border border-amber-200 bg-gradient-to-br from-amber-50 to-white p-7 text-center shadow-sm md:p-10">
        <span className="mx-auto grid h-12 w-12 place-items-center rounded-full bg-white shadow-sm ring-1 ring-amber-200">
          <GoogleG size={24} />
        </span>
        <h2 className="mt-4 font-display text-2xl font-bold md:text-3xl">Read our Google reviews</h2>
        <p className="mx-auto mt-3 max-w-xl text-nex-muted">
          See feedback from students and parents directly on our Google Maps business page.
        </p>
        <a href={url} target="_blank" rel="noopener noreferrer" className="nex-btn-primary mt-6 inline-flex items-center gap-2">
          View all reviews on Google <ExternalIcon />
        </a>
      </div>
    </section>
  );
}

/* Featured rating block — designed to look like the rating chip on the
 * Google Maps listing so users instantly recognise it as authentic. */
function RatingHero({
  rating,
  total,
  placeUrl,
  placeName,
}: {
  rating: number;
  total: number;
  placeUrl: string;
  placeName?: string;
}) {
  if (!rating || !total) return null;
  const Wrapper: React.ElementType = placeUrl ? 'a' : 'div';
  const wrapperProps = placeUrl
    ? {
        href: placeUrl,
        target: '_blank' as const,
        rel: 'noopener noreferrer',
        'aria-label': `Open ${placeName || 'our Google listing'} in a new tab`,
      }
    : {};
  return (
    <Wrapper
      {...wrapperProps}
      className="group flex items-center gap-4 rounded-2xl border border-nex-line bg-white px-5 py-4 shadow-sm transition-all hover:shadow-md hover:border-nex-brand/40"
    >
      <span className="grid h-12 w-12 place-items-center rounded-2xl bg-white border border-nex-line shadow-inner">
        <GoogleG size={26} />
      </span>
      <div>
        <div className="flex items-baseline gap-2">
          <strong className="font-display text-2xl leading-none">{rating.toFixed(1)}</strong>
          <span className="text-xs text-nex-muted">/ 5</span>
        </div>
        <Stars value={rating} size={16} />
        <p className="text-xs text-nex-muted leading-tight mt-1">
          {total.toLocaleString()} Google rating{total === 1 ? '' : 's'}
          {placeUrl ? (
            <span className="text-nex-brand group-hover:underline ml-1">· View on Google</span>
          ) : null}
        </p>
      </div>
    </Wrapper>
  );
}

function sanitizeReviewText(text: string): string {
  // Strip legacy corrupted 4-byte emoji placeholders ('??', '????') left by non-utf8mb4 DB caches.
  return String(text || '')
    .replace(/(?:^|[\s\n])\?{2,}(?=$|[\s\n.,!])/g, '')
    .replace(/\s{2,}/g, ' ')
    .trim();
}

function ReviewCard({ r }: { r: import('@/lib/types').GoogleReview }) {
  const initials = (r.author_name || 'G').trim().slice(0, 1).toUpperCase();
  const cleanText = sanitizeReviewText(r.text);
  return (
    <article className="nex-card p-5 flex flex-col gap-3 relative">
      <div className="flex items-start gap-3">
        {r.profile_photo_url ? (
          // eslint-disable-next-line @next/next/no-img-element
          <img
            src={r.profile_photo_url}
            alt={r.author_name}
            referrerPolicy="no-referrer"
            loading="lazy"
            decoding="async"
            className="h-10 w-10 rounded-full object-cover"
          />
        ) : (
          <span className="grid h-10 w-10 place-items-center rounded-full bg-nex-mint text-nex-mintInk font-bold text-sm">
            {initials}
          </span>
        )}
        <div className="flex-1 min-w-0">
          {r.author_url ? (
            <a
              href={r.author_url}
              target="_blank"
              rel="noopener noreferrer"
              className="font-semibold text-sm text-nex-ink truncate block hover:text-nex-brand"
            >
              {r.author_name}
            </a>
          ) : (
            <p className="font-semibold text-sm text-nex-ink truncate">{r.author_name}</p>
          )}
          <div className="flex items-center gap-2 mt-0.5">
            <Stars value={r.rating} />
            {r.relative_time ? (
              <span className="text-xs text-nex-muted">{r.relative_time}</span>
            ) : null}
          </div>
        </div>
        <span aria-hidden title="From Google" className="opacity-80">
          <GoogleG />
        </span>
      </div>
      <p className="text-sm text-nex-muted leading-relaxed line-clamp-6 whitespace-pre-line">
        {cleanText}
      </p>
    </article>
  );
}

/* Per Google's Places API policy, content sourced from Place Details must
 * carry a "Powered by Google" attribution near the reviews. We render it
 * as a centred footer strip that doubles as the call-to-action linking to
 * the merchant's Google profile. */
function PoweredByGoogle({ placeUrl }: { placeUrl?: string }) {
  return (
    <div className="mt-8 flex flex-col items-center gap-3">
      {placeUrl ? (
        <a
          href={placeUrl}
          target="_blank"
          rel="noopener noreferrer"
          className="nex-btn-ghost inline-flex items-center gap-2"
        >
          <GoogleG /> Read all reviews on Google
          <ExternalIcon />
        </a>
      ) : null}
      <p className="text-[11px] uppercase tracking-wider text-nex-muted/70 inline-flex items-center gap-1.5">
        Powered by <GoogleWordmark />
      </p>
    </div>
  );
}

function Stars({ value, size = 14 }: { value: number; size?: number }) {
  const v = Math.max(0, Math.min(5, value));
  const full = Math.floor(v);
  const half = v - full >= 0.5;
  const empty = 5 - full - (half ? 1 : 0);
  return (
    <span className="inline-flex items-center text-amber-500" aria-label={`${v} out of 5 stars`}>
      {Array.from({ length: full }).map((_, i) => <Star key={`f-${i}`} kind="full" size={size} />)}
      {half ? <Star kind="half" size={size} /> : null}
      {Array.from({ length: empty }).map((_, i) => <Star key={`e-${i}`} kind="empty" size={size} />)}
    </span>
  );
}

function Star({ kind, size = 14 }: { kind: 'full' | 'half' | 'empty'; size?: number }) {
  if (kind === 'full') {
    return (
      <svg viewBox="0 0 24 24" width={size} height={size} aria-hidden fill="currentColor">
        <path d="m12 17.3 6.18 3.7-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21Z" />
      </svg>
    );
  }
  if (kind === 'empty') {
    return (
      <svg viewBox="0 0 24 24" width={size} height={size} aria-hidden fill="none" stroke="currentColor" strokeWidth="1.5">
        <path d="m12 17.3 6.18 3.7-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21Z" />
      </svg>
    );
  }
  return (
    <svg viewBox="0 0 24 24" width={size} height={size} aria-hidden>
      <defs>
        <linearGradient id={`halfStar-${size}`}><stop offset="50%" stopColor="currentColor" /><stop offset="50%" stopColor="transparent" /></linearGradient>
      </defs>
      <path
        d="m12 17.3 6.18 3.7-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21Z"
        fill={`url(#halfStar-${size})`}
        stroke="currentColor"
        strokeWidth="1.2"
      />
    </svg>
  );
}

function GoogleG({ size = 16 }: { size?: number } = {}) {
  return (
    <svg viewBox="0 0 24 24" width={size} height={size} aria-hidden>
      <path fill="#4285F4" d="M21.6 12.227c0-.713-.064-1.4-.182-2.058H12v3.892h5.396a4.617 4.617 0 0 1-2.003 3.026v2.51h3.24c1.892-1.741 2.967-4.31 2.967-7.37Z" />
      <path fill="#34A853" d="M12 22c2.7 0 4.965-.894 6.62-2.42l-3.24-2.51c-.9.6-2.05.96-3.38.96-2.6 0-4.804-1.755-5.59-4.116H3.06v2.59A9.997 9.997 0 0 0 12 22Z" />
      <path fill="#FBBC05" d="M6.41 13.914A6.002 6.002 0 0 1 6.09 12c0-.665.114-1.31.32-1.914V7.496H3.06A9.997 9.997 0 0 0 2 12c0 1.614.387 3.14 1.06 4.504l3.35-2.59Z" />
      <path fill="#EA4335" d="M12 5.957c1.469 0 2.787.505 3.825 1.495l2.866-2.866C16.96 2.96 14.695 2 12 2A9.997 9.997 0 0 0 3.06 7.496l3.35 2.59C7.196 7.712 9.4 5.957 12 5.957Z" />
    </svg>
  );
}

/* Brand-coloured "Google" wordmark used in the attribution footer. */
function GoogleWordmark() {
  return (
    <span className="font-semibold text-[12px] tracking-normal" aria-label="Google">
      <span style={{ color: '#4285F4' }}>G</span>
      <span style={{ color: '#EA4335' }}>o</span>
      <span style={{ color: '#FBBC05' }}>o</span>
      <span style={{ color: '#4285F4' }}>g</span>
      <span style={{ color: '#34A853' }}>l</span>
      <span style={{ color: '#EA4335' }}>e</span>
    </span>
  );
}

function ExternalIcon() {
  return (
    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden>
      <path d="M7 17 17 7" />
      <path d="M8 7h9v9" />
    </svg>
  );
}
