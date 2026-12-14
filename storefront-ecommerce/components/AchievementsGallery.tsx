import type { GalleryItem } from '@/lib/types';

/* "Achievements" home-page row.
 *
 * Renders 4:5 portrait cards (Instagram-portrait aspect) in a responsive grid.
 * No play-glyph, no link affordance unless a URL is set — the focus is on
 * the image itself, with an optional title shown below it. */
interface Props {
  title?: string;
  subtitle?: string;
  items: GalleryItem[];
}

export function AchievementsGallery({ title, subtitle, items }: Props) {
  if (!items || items.length === 0) return null;
  return (
    <section className="container nex-section-tight">
      <header className="text-center max-w-2xl mx-auto">
        <span className="nex-badge">Achievements</span>
        <h2 className="mt-3 font-display text-3xl md:text-4xl font-bold">
          {title || 'Our students, our wins'}
        </h2>
        {subtitle ? <p className="mt-3 text-nex-muted">{subtitle}</p> : null}
      </header>

      <div className="mt-6 md:mt-8 grid gap-4 grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 max-w-6xl mx-auto">
        {items.map((it) => (
          <AchievementCard key={it.id} item={it} />
        ))}
      </div>
    </section>
  );
}

export function AchievementCard({ item, carousel }: { item: GalleryItem; carousel?: boolean }) {
  const inner = (
    <figure className="group relative overflow-hidden rounded-xl border border-nex-line bg-white shadow-sm">
      <div className="relative aspect-[4/5] overflow-hidden bg-nex-bg">
        {item.image_url ? (
          // eslint-disable-next-line @next/next/no-img-element
          <img
            src={item.image_url}
            alt={item.title || 'Achievement'}
            loading="lazy"
            decoding="async"
            className="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.05]"
          />
        ) : null}
        {item.title ? (
          <figcaption className="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent px-3 py-2">
            <p className="text-xs font-semibold text-white line-clamp-2">{item.title}</p>
          </figcaption>
        ) : null}
      </div>
      {item.caption ? (
        <p className="px-3 py-2 text-xs text-slate-600 line-clamp-2">
          {item.caption}
        </p>
      ) : null}
    </figure>
  );

  if (item.link_url && item.link_url.trim() !== '') {
    return (
      <a
        href={item.link_url}
        target="_blank"
        rel="noopener noreferrer"
        className="block focus:outline-none focus-visible:ring-2 focus-visible:ring-nex-brand rounded-xl"
      >
        {inner}
      </a>
    );
  }
  return inner;
}
