import type { GalleryItem } from '@/lib/types';

/* "Featured" home-page row.
 *
 * Renders 16:9 cards in a responsive grid (1 → 2 → 3 columns), styled to
 * feel like YouTube thumbnails: rounded corners, subtle hover lift, a
 * play-glyph corner-badge, and an overlay with the title at the bottom.
 *
 * Each item is admin-managed at LMS → Admin → Home Gallery → Featured. */
interface Props {
  title?: string;
  subtitle?: string;
  items: GalleryItem[];
}

export function FeaturedShowcase({ title, subtitle, items }: Props) {
  if (!items || items.length === 0) return null;
  return (
    <section className="container nex-section-tight">
      <header className="text-center max-w-2xl mx-auto">
        <span className="nex-badge">Featured</span>
        <h2 className="mt-3 font-display text-3xl md:text-4xl font-bold">
          {title || 'Featured highlights'}
        </h2>
        {subtitle ? <p className="mt-3 text-nex-muted">{subtitle}</p> : null}
      </header>

      <div className="mt-6 md:mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        {items.map((it) => (
          <FeaturedCard key={it.id} item={it} />
        ))}
      </div>
    </section>
  );
}

export function FeaturedCard({ item, carousel }: { item: GalleryItem; carousel?: boolean }) {
  const youtubeId = getYouTubeId(item.link_url);
  const inner = (
    <div className="group relative overflow-hidden rounded-2xl border border-nex-line bg-white shadow-sm transition-all hover:shadow-lg hover:-translate-y-0.5">
      <div className="relative aspect-video overflow-hidden bg-nex-bg">
        {youtubeId ? (
          <iframe
            src={`https://www.youtube-nocookie.com/embed/${youtubeId}?rel=0&playsinline=1`}
            title={item.title || 'Home banner video'}
            loading="lazy"
            referrerPolicy="strict-origin-when-cross-origin"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
            allowFullScreen
            className="h-full w-full border-0"
          />
        ) : item.image_url ? (
          // eslint-disable-next-line @next/next/no-img-element
          <img
            src={item.image_url}
            alt={item.title || 'Featured'}
            loading="lazy"
            decoding="async"
            className="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.04]"
          />
        ) : null}
        {!youtubeId ? <span
          aria-hidden
          className="pointer-events-none absolute right-2 top-2 inline-flex items-center justify-center rounded-full bg-black/60 text-white p-1.5 backdrop-blur opacity-0 group-hover:opacity-100 transition-opacity"
        >
          <PlayIcon />
        </span> : null}
        {item.title ? (
          <div className="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/75 via-black/30 to-transparent p-3">
            <p className="text-sm font-semibold text-white line-clamp-2">{item.title}</p>
          </div>
        ) : null}
      </div>
      {item.caption || carousel ? (
        <p
          className={`px-4 py-3 text-xs text-nex-muted line-clamp-2 ${carousel ? 'min-h-[3.25rem]' : ''}`}
        >
          {item.caption ?? '\u00a0'}
        </p>
      ) : null}
    </div>
  );

  if (!youtubeId && item.link_url && item.link_url.trim() !== '') {
    return (
      <a
        href={item.link_url}
        target="_blank"
        rel="noopener noreferrer"
        className="block focus:outline-none focus-visible:ring-2 focus-visible:ring-nex-brand rounded-2xl"
      >
        {inner}
      </a>
    );
  }
  return inner;
}

export function getYouTubeId(value?: string): string {
  const raw = (value || '').trim();
  if (!raw) return '';
  try {
    const url = new URL(raw);
    const host = url.hostname.toLowerCase().replace(/^www\./, '');
    if (host === 'youtu.be') return validVideoId(url.pathname.split('/').filter(Boolean)[0]);
    if (host === 'youtube.com' || host === 'm.youtube.com' || host === 'youtube-nocookie.com') {
      if (url.pathname === '/watch') return validVideoId(url.searchParams.get('v'));
      const parts = url.pathname.split('/').filter(Boolean);
      if (['embed', 'shorts', 'live'].includes(parts[0])) return validVideoId(parts[1]);
    }
  } catch {
    return '';
  }
  return '';
}

function validVideoId(value?: string | null): string {
  return value && /^[A-Za-z0-9_-]{6,20}$/.test(value) ? value : '';
}

function PlayIcon() {
  return (
    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden>
      <path d="M8 5.14v13.72L19 12 8 5.14Z" />
    </svg>
  );
}
