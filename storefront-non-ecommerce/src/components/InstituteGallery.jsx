import { useCallback, useEffect, useRef, useState } from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

const InstituteGallery = ({ items, heading, subheading }) => {
  const gallery = Array.isArray(items) && items.length > 0
    ? items.map((item, idx) => ({
        id: item.id || idx + 1,
        image: item.image_url || item.image || '',
        title: item.title || '',
        caption: item.caption || '',
        linkUrl: item.link_url || '',
      })).filter((g) => Boolean(g.image))
    : [];

  const [idx, setIdx] = useState(0);
  const stripRef = useRef(null);

  const go = useCallback(
    (dir) => {
      if (gallery.length < 2) return;
      setIdx((prev) => (prev + dir + gallery.length) % gallery.length);
    },
    [gallery.length],
  );

  useEffect(() => {
    const strip = stripRef.current;
    const card = strip?.children.item(idx);
    if (!strip || !card) return;
    const left = card.offsetLeft - (strip.clientWidth - card.clientWidth) / 2;
    strip.scrollTo({ left: Math.max(0, left), behavior: 'smooth' });
  }, [idx]);

  if (gallery.length === 0) return null;

  return (
    <section className="w-full py-8 md:py-10">
      <div className="mx-auto max-w-6xl px-4">
        <header className="text-center max-w-2xl mx-auto mb-6 md:mb-8">
          <span className="inline-flex items-center rounded-full bg-blue-50 border border-blue-200/70 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-blue-700">
            Gallery
          </span>
          <h2 className="mt-2.5 text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight">
            {heading || 'Life at our institute'}
          </h2>
          {subheading ? (
            <p className="mt-2 text-sm sm:text-base text-slate-600">{subheading}</p>
          ) : null}
        </header>

        <div className="relative">
          {gallery.length > 4 ? (
            <div className="pointer-events-none absolute inset-x-0 top-1/2 z-10 hidden md:flex -translate-y-1/2 justify-between px-1">
              <button
                type="button"
                onClick={() => go(-1)}
                aria-label="Previous gallery image"
                className="pointer-events-auto grid h-10 w-10 place-items-center rounded-full border border-slate-200 bg-white/95 text-slate-900 shadow-md hover:text-blue-600 transition"
              >
                <ChevronLeft className="w-5 h-5" />
              </button>
              <button
                type="button"
                onClick={() => go(1)}
                aria-label="Next gallery image"
                className="pointer-events-auto grid h-10 w-10 place-items-center rounded-full border border-slate-200 bg-white/95 text-slate-900 shadow-md hover:text-blue-600 transition"
              >
                <ChevronRight className="w-5 h-5" />
              </button>
            </div>
          ) : null}

          <div
            ref={stripRef}
            className={`flex snap-x snap-mandatory gap-4 overflow-x-auto pb-2 ${
              gallery.length <= 4 ? 'lg:grid lg:grid-cols-4 lg:overflow-visible' : ''
            }`}
            style={{ scrollbarWidth: 'none' }}
          >
            {(gallery.length < 4
              ? Array.from({ length: 4 }, (_, slot) => ({
                  ...gallery[slot % gallery.length],
                  _slotKey: `${gallery[slot % gallery.length].id}-${slot}`,
                  _desktopRepeat: slot >= gallery.length,
                }))
              : gallery.map((item) => ({ ...item, _slotKey: item.id, _desktopRepeat: false }))
            ).map((item) => {
              const card = (
                <figure className="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md">
                  <div className="relative aspect-[4/5] overflow-hidden bg-slate-100">
                    <img
                      src={item.image}
                      alt={item.title || 'Institute gallery'}
                      loading="lazy"
                      className="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.04]"
                    />
                    {item.title ? (
                      <figcaption className="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/75 via-black/25 to-transparent px-3 py-2.5">
                        <p className="text-xs font-semibold text-white line-clamp-2">{item.title}</p>
                      </figcaption>
                    ) : null}
                  </div>
                  {item.caption ? (
                    <p className="px-3 py-2 text-xs text-slate-600 line-clamp-2">{item.caption}</p>
                  ) : null}
                </figure>
              );
              return (
                <div
                  key={item._slotKey}
                  className={`${item._desktopRepeat ? 'hidden lg:block' : ''} w-[72vw] max-w-[280px] shrink-0 snap-center sm:w-[260px] ${
                    gallery.length <= 4 ? 'lg:w-auto lg:max-w-none' : 'lg:w-[calc(25%-0.75rem)]'
                  }`}
                >
                  {item.linkUrl ? (
                    <a href={item.linkUrl} target="_blank" rel="noopener noreferrer" className="block">
                      {card}
                    </a>
                  ) : card}
                </div>
              );
            })}
          </div>
        </div>
      </div>
    </section>
  );
};

export default InstituteGallery;
