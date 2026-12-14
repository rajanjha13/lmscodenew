'use client';

import type { Dispatch, SetStateAction } from 'react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { fetchSiteSettingsLive } from '@/lib/livePublicData';
import type { GalleryItem } from '@/lib/types';
import { FeaturedCard } from '@/components/FeaturedShowcase';
import { AchievementCard } from '@/components/AchievementsGallery';

const CAROUSEL_MS = 5500;

function Dots({
  count,
  active,
  onSelect,
}: {
  count: number;
  active: number;
  onSelect: (i: number) => void;
}) {
  if (count < 2) return null;
  return (
    <div className="mt-4 flex justify-center gap-2" role="tablist" aria-label="Slide markers">
      {Array.from({ length: count }, (_, i) => (
        <button
          key={i}
          type="button"
          role="tab"
          aria-selected={active === i}
          className={`h-2 rounded-full transition-all ${
            active === i ? 'w-8 bg-nex-brand' : 'w-2 bg-nex-line hover:bg-nex-muted'
          }`}
          onClick={() => onSelect(i)}
        />
      ))}
    </div>
  );
}

function GalleryCarousel({
  items,
  idx,
  setIdx,
}: {
  items: GalleryItem[];
  idx: number;
  setIdx: Dispatch<SetStateAction<number>>;
}) {
  const stripRef = useRef<HTMLDivElement>(null);
  const go = useCallback(
    (dir: -1 | 1) => {
      setIdx((i) => (i + dir + items.length) % items.length);
    },
    [items.length, setIdx],
  );

  useEffect(() => {
    if (items.length < 2) return;
    const t = window.setInterval(() => {
      setIdx((i) => (i + 1) % items.length);
    }, CAROUSEL_MS);
    return () => clearInterval(t);
  }, [items.length, setIdx]);

  useEffect(() => {
    const strip = stripRef.current;
    const card = strip?.children.item(idx) as HTMLElement | null;
    if (!strip || !card) return;
    strip.scrollTo({ left: Math.max(0, card.offsetLeft - strip.offsetLeft), behavior: 'smooth' });
  }, [idx]);

  if (items.length === 0) return null;

  return (
    <div className="relative max-w-full overflow-hidden [overflow-anchor:none]">
      <div className="pointer-events-none absolute inset-x-0 top-1/2 z-10 flex -translate-y-1/2 justify-between px-2 sm:px-4">
        <button
          type="button"
          aria-label="Previous slide"
          className="pointer-events-auto grid h-12 w-12 place-items-center rounded-full border border-nex-line bg-white/95 text-3xl leading-none text-nex-ink shadow-lg hover:text-nex-brand"
          onClick={() => go(-1)}
        >
          ‹
        </button>
        <button
          type="button"
          aria-label="Next slide"
          className="pointer-events-auto grid h-12 w-12 place-items-center rounded-full border border-nex-line bg-white/95 text-3xl leading-none text-nex-ink shadow-lg hover:text-nex-brand"
          onClick={() => go(1)}
        >
          ›
        </button>
      </div>

      <div ref={stripRef} className="nex-hide-scrollbar flex gap-3 overflow-x-hidden px-3 py-4 sm:gap-5 sm:px-4">
        {items.map((item) => (
          <div key={item.id} className="w-[84vw] shrink-0 sm:w-[calc(50%-0.625rem)]">
            <FeaturedCard item={item} />
          </div>
        ))}
      </div>
    </div>
  );
}

function GalleryCardScroller({
  items,
  idx,
  setIdx,
}: {
  items: GalleryItem[];
  idx: number;
  setIdx: Dispatch<SetStateAction<number>>;
}) {
  const stripRef = useRef<HTMLDivElement>(null);

  const go = useCallback(
    (dir: -1 | 1) => {
      setIdx((i) => (i + dir + items.length) % items.length);
    },
    [items.length, setIdx],
  );

  useEffect(() => {
    if (items.length < 2) return;
    const t = window.setInterval(() => {
      setIdx((i) => (i + 1) % items.length);
    }, CAROUSEL_MS);
    return () => clearInterval(t);
  }, [items.length, setIdx]);

  useEffect(() => {
    const strip = stripRef.current;
    const card = strip?.children.item(idx) as HTMLElement | null;
    if (!strip || !card) return;
    const left = card.offsetLeft - (strip.clientWidth - card.clientWidth) / 2;
    strip.scrollTo({ left: Math.max(0, left), behavior: 'smooth' });
  }, [idx]);

  const syncActiveCard = () => {
    const strip = stripRef.current;
    if (!strip || strip.children.length === 0) return;
    const centre = strip.scrollLeft + strip.clientWidth / 2;
    let nearest = 0;
    let distance = Number.POSITIVE_INFINITY;
    Array.from(strip.children).forEach((node, index) => {
      const card = node as HTMLElement;
      const nextDistance = Math.abs(card.offsetLeft + card.clientWidth / 2 - centre);
      if (nextDistance < distance) {
        distance = nextDistance;
        nearest = index;
      }
    });
    if (nearest !== idx) setIdx(nearest);
  };

  return (
    <div className="relative mx-auto max-w-6xl [overflow-anchor:none]">
      <div className={`pointer-events-none absolute inset-x-0 top-1/2 z-10 flex -translate-y-1/2 justify-between px-1 sm:px-2 ${items.length <= 4 ? 'lg:hidden' : ''}`}>
        <button
          type="button"
          aria-label="Previous gallery image"
          className="pointer-events-auto grid h-11 w-11 place-items-center rounded-full border border-nex-line bg-white/95 text-2xl leading-none text-nex-ink shadow-md transition hover:border-nex-brand hover:text-nex-brand"
          onClick={() => go(-1)}
        >
          ‹
        </button>
        <button
          type="button"
          aria-label="Next gallery image"
          className="pointer-events-auto grid h-11 w-11 place-items-center rounded-full border border-nex-line bg-white/95 text-2xl leading-none text-nex-ink shadow-md transition hover:border-nex-brand hover:text-nex-brand"
          onClick={() => go(1)}
        >
          ›
        </button>
      </div>

      <div
        ref={stripRef}
        onScroll={syncActiveCard}
        className={`nex-hide-scrollbar flex snap-x snap-mandatory gap-4 overflow-x-auto overscroll-x-contain py-3 px-4 sm:px-12 ${
          items.length <= 4 ? 'lg:grid lg:grid-cols-4 lg:overflow-visible lg:px-0' : ''
        }`}
        aria-label="Institute photo gallery"
      >
        {(items.length < 4
          ? Array.from({ length: 4 }, (_, slot) => ({
              item: items[slot % items.length],
              slotKey: `${items[slot % items.length].id}-${slot}`,
              desktopRepeat: slot >= items.length,
            }))
          : items.map((item) => ({ item, slotKey: String(item.id), desktopRepeat: false }))
        ).map(({ item, slotKey, desktopRepeat }) => (
          <div
            key={slotKey}
            className={`${desktopRepeat ? 'hidden lg:block' : ''} w-[74vw] max-w-[290px] shrink-0 snap-center sm:w-[270px] ${
              items.length <= 4 ? 'lg:w-auto lg:max-w-none' : 'lg:w-[calc(25%-0.75rem)]'
            }`}
          >
            <AchievementCard item={item} />
          </div>
        ))}
      </div>
    </div>
  );
}

function AchieverCarousel({ items, idx, setIdx }: { items: GalleryItem[]; idx: number; setIdx: Dispatch<SetStateAction<number>> }) {
  const stripRef = useRef<HTMLDivElement>(null);
  const go = useCallback(
    (dir: -1 | 1) => setIdx((i) => (i + dir + items.length) % items.length),
    [items.length, setIdx],
  );

  useEffect(() => {
    if (items.length <= 4) return;
    const timer = window.setInterval(() => go(1), CAROUSEL_MS);
    return () => window.clearInterval(timer);
  }, [go, items.length]);

  useEffect(() => {
    const strip = stripRef.current;
    const card = strip?.children.item(idx) as HTMLElement | null;
    if (!strip || !card) return;
    const left = card.offsetLeft - (strip.clientWidth - card.clientWidth) / 2;
    strip.scrollTo({ left: Math.max(0, left), behavior: 'smooth' });
  }, [idx]);

  if (!items.length) return null;

  return (
    <div className="relative mx-auto max-w-6xl [overflow-anchor:none]">
      {items.length > 4 ? (
        <div className="pointer-events-none absolute inset-x-0 top-1/2 z-10 hidden md:flex -translate-y-1/2 justify-between px-1">
          <button
            type="button"
            aria-label="Previous achiever"
            onClick={() => go(-1)}
            className="pointer-events-auto grid h-11 w-11 place-items-center rounded-full border border-slate-200 bg-white/95 text-2xl text-slate-900 shadow-md transition hover:border-nex-brand hover:text-nex-brand"
          >
            ‹
          </button>
          <button
            type="button"
            aria-label="Next achiever"
            onClick={() => go(1)}
            className="pointer-events-auto grid h-11 w-11 place-items-center rounded-full border border-slate-200 bg-white/95 text-2xl text-slate-900 shadow-md transition hover:border-nex-brand hover:text-nex-brand"
          >
            ›
          </button>
        </div>
      ) : null}

      <div
        ref={stripRef}
        className={`nex-hide-scrollbar flex snap-x snap-mandatory gap-4 overflow-x-auto py-3 px-4 sm:px-10 ${
          items.length <= 4 ? 'lg:grid lg:grid-cols-4 lg:overflow-visible lg:px-0' : ''
        }`}
      >
        {(items.length < 4
          ? Array.from({ length: 4 }, (_, slot) => ({
              item: items[slot % items.length],
              slotKey: `${items[slot % items.length].id}-${slot}`,
              desktopRepeat: slot >= items.length,
            }))
          : items.map((item) => ({ item, slotKey: String(item.id), desktopRepeat: false }))
        ).map(({ item, slotKey, desktopRepeat }) => (
          <div
            key={slotKey}
            className={`${desktopRepeat ? 'hidden lg:block' : ''} w-[74vw] max-w-[290px] shrink-0 snap-center sm:w-[270px] ${
              items.length <= 4 ? 'lg:w-auto lg:max-w-none' : 'lg:w-[calc(25%-0.75rem)]'
            }`}
          >
            <AchievementCard item={item} />
          </div>
        ))}
      </div>
    </div>
  );
}

export function LiveFeaturedGallery({
  initialItems,
  title,
  subtitle,
}: {
  initialItems: GalleryItem[];
  title?: string;
  subtitle?: string;
}) {
  const [items, setItems] = useState(initialItems);
  const [idx, setIdx] = useState(0);

  useEffect(() => {
    let cancelled = false;
    fetchSiteSettingsLive().then((s) => {
      if (cancelled || !s) return;
      const next = s.home_galleries?.featured ?? [];
      if (next.length > 0) {
        setItems(next);
        setIdx(0);
      }
    });
    return () => {
      cancelled = true;
    };
  }, []);

  const itemsKey = items.map((i) => i.id).join(',');
  useEffect(() => {
    setIdx(0);
  }, [itemsKey]);

  if (items.length === 0) return null;

  return (
    <section className="container max-w-full overflow-x-hidden pb-4 pt-3 [overflow-anchor:none] sm:pb-6 sm:pt-4 md:py-6">
      <div>
        {items.length === 1 ? (
          <div className="max-w-7xl mx-auto">
            <FeaturedCard item={items[0]} />
          </div>
        ) : (
          <>
            <div className="max-w-7xl mx-auto">
              <GalleryCarousel items={items} idx={idx} setIdx={setIdx} />
            </div>
            <Dots count={items.length} active={idx} onSelect={setIdx} />
          </>
        )}
      </div>
    </section>
  );
}

export function LiveAchievementsGallery({
  initialItems,
  title,
  subtitle,
}: {
  initialItems: GalleryItem[];
  title?: string;
  subtitle?: string;
}) {
  const [items, setItems] = useState(initialItems);
  const [idx, setIdx] = useState(0);

  useEffect(() => {
    let cancelled = false;
    fetchSiteSettingsLive().then((s) => {
      if (cancelled || !s) return;
      const next = s.home_galleries?.achievers ?? [];
      if (next.length > 0) {
        setItems(next);
        setIdx(0);
      }
    });
    return () => {
      cancelled = true;
    };
  }, []);

  const itemsKey = items.map((i) => i.id).join(',');
  useEffect(() => {
    setIdx(0);
  }, [itemsKey]);

  if (items.length === 0) return null;

  return (
    <section className="container nex-lazy-section nex-section-tight max-w-full overflow-x-hidden [overflow-anchor:none]">
      <header className="text-center max-w-2xl mx-auto">
        <span className="nex-badge">Achievers</span>
        <h2 className="mt-3 font-display text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900">
          {title || 'Our Achievers'}
        </h2>
        {subtitle ? <p className="mt-2.5 text-sm sm:text-base text-slate-600">{subtitle}</p> : null}
      </header>

      <div className="mt-6 md:mt-8">
        <AchieverCarousel items={items} idx={idx} setIdx={setIdx} />
        {items.length > 4 ? <Dots count={items.length} active={idx} onSelect={setIdx} /> : null}
      </div>
    </section>
  );
}

function LifePhotoCard({ item }: { item: GalleryItem }) {
  const figure = (
    <figure className="group relative h-[220px] sm:h-[265px] lg:h-[300px] w-auto shrink-0 overflow-hidden rounded-2xl border border-nex-line bg-white shadow-sm transition-shadow duration-300 hover:shadow-md">
      {item.image_url ? (
        // eslint-disable-next-line @next/next/no-img-element
        <img
          src={item.image_url}
          alt={item.title || 'Life at our institute'}
          loading="lazy"
          decoding="async"
          draggable={false}
          className="block h-full w-auto max-w-[84vw] sm:max-w-[520px] object-contain transition-transform duration-500 ease-out group-hover:scale-[1.03]"
        />
      ) : null}
      {item.title || item.caption ? (
        <figcaption className="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/75 via-black/30 to-transparent px-3.5 pb-2.5 pt-8">
          {item.title ? (
            <p className="text-xs sm:text-sm font-semibold text-white line-clamp-1">{item.title}</p>
          ) : null}
          {item.caption ? (
            <p className="mt-0.5 text-[11px] text-white/85 line-clamp-1">{item.caption}</p>
          ) : null}
        </figcaption>
      ) : null}
    </figure>
  );

  if (item.link_url && item.link_url.trim() !== '') {
    return (
      <a
        href={item.link_url}
        target="_blank"
        rel="noopener noreferrer"
        className="block shrink-0 rounded-2xl focus:outline-none focus-visible:ring-2 focus-visible:ring-nex-brand"
      >
        {figure}
      </a>
    );
  }
  return figure;
}

function LifeGallerySmoothScroller({ items }: { items: GalleryItem[] }) {
  const stripRef = useRef<HTMLDivElement>(null);
  const pausedRef = useRef(false);
  const resumeTimerRef = useRef<number | null>(null);

  // Repeat items enough times for seamless infinite auto-scroll even with few images
  const repeatCount = items.length === 1 ? 1 : items.length <= 3 ? 4 : 2;
  const loopItems = Array.from({ length: repeatCount }, (_, r) =>
    items.map((item, i) => ({ item, key: `${item.id}-${r}-${i}` })),
  ).flat();

  useEffect(() => {
    if (items.length < 2) return;
    if (typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      return;
    }

    let rafId = 0;
    let lastTs = 0;
    const speedPxPerSec = 42;

    const tick = (ts: number) => {
      const strip = stripRef.current;
      if (strip && !pausedRef.current) {
        if (lastTs > 0) {
          const dt = Math.min(0.05, (ts - lastTs) / 1000);
          strip.scrollLeft += speedPxPerSec * dt;
          const resetPoint = strip.scrollWidth / repeatCount;
          if (resetPoint > 0 && strip.scrollLeft >= resetPoint) {
            strip.scrollLeft -= resetPoint;
          }
        }
        lastTs = ts;
      } else {
        lastTs = ts;
      }
      rafId = window.requestAnimationFrame(tick);
    };

    rafId = window.requestAnimationFrame(tick);
    return () => {
      window.cancelAnimationFrame(rafId);
      if (resumeTimerRef.current) window.clearTimeout(resumeTimerRef.current);
    };
  }, [items.length, repeatCount]);

  const pauseBriefly = () => {
    pausedRef.current = true;
    if (resumeTimerRef.current) window.clearTimeout(resumeTimerRef.current);
    resumeTimerRef.current = window.setTimeout(() => {
      pausedRef.current = false;
    }, 2400);
  };

  const nudge = (dir: -1 | 1) => {
    const strip = stripRef.current;
    if (!strip) return;
    pauseBriefly();
    const delta = Math.max(260, Math.round(strip.clientWidth * 0.55)) * dir;
    strip.scrollBy({ left: delta, behavior: 'smooth' });
  };

  if (items.length === 1) {
    return (
      <div className="mx-auto flex max-w-6xl justify-center px-4 py-3">
        <LifePhotoCard item={items[0]} />
      </div>
    );
  }

  return (
    <div
      className="relative mx-auto max-w-7xl [overflow-anchor:none]"
      onMouseEnter={() => { pausedRef.current = true; }}
      onMouseLeave={() => { pausedRef.current = false; }}
      onTouchStart={() => { pausedRef.current = true; }}
      onTouchEnd={pauseBriefly}
    >
      <div className="pointer-events-none absolute inset-x-0 top-1/2 z-10 flex -translate-y-1/2 justify-between px-2 sm:px-3">
        <button
          type="button"
          aria-label="Previous gallery image"
          className="pointer-events-auto grid h-10 w-10 sm:h-11 sm:w-11 place-items-center rounded-full border border-nex-line bg-white/95 text-2xl leading-none text-nex-ink shadow-md transition hover:border-nex-brand hover:text-nex-brand"
          onClick={() => nudge(-1)}
        >
          ‹
        </button>
        <button
          type="button"
          aria-label="Next gallery image"
          className="pointer-events-auto grid h-10 w-10 sm:h-11 sm:w-11 place-items-center rounded-full border border-nex-line bg-white/95 text-2xl leading-none text-nex-ink shadow-md transition hover:border-nex-brand hover:text-nex-brand"
          onClick={() => nudge(1)}
        >
          ›
        </button>
      </div>

      {/* Subtle edge fades for continuous marquee polish */}
      <div className="pointer-events-none absolute inset-y-0 left-0 z-[5] w-6 bg-gradient-to-r from-white/80 to-transparent sm:w-10" />
      <div className="pointer-events-none absolute inset-y-0 right-0 z-[5] w-6 bg-gradient-to-l from-white/80 to-transparent sm:w-10" />

      <div
        ref={stripRef}
        className="nex-hide-scrollbar flex items-center gap-4 overflow-x-auto overscroll-x-contain px-4 py-3 sm:gap-5 sm:px-8"
        aria-label="Institute photo gallery"
      >
        {loopItems.map(({ item, key }) => (
          <LifePhotoCard key={key} item={item} />
        ))}
      </div>
    </div>
  );
}

export function LiveInstituteGallery({ initialItems, title, subtitle }: { initialItems: GalleryItem[]; title?: string; subtitle?: string }) {
  const [items, setItems] = useState(initialItems);
  useEffect(() => {
    let cancelled = false;
    fetchSiteSettingsLive().then((s) => {
      if (cancelled || !s) return;
      const next = s.home_galleries?.achievements ?? [];
      if (next.length > 0) setItems(next);
    });
    return () => { cancelled = true; };
  }, []);
  if (!items.length) return null;
  return (
    <section className="container nex-lazy-section nex-section-tight max-w-full overflow-x-hidden [overflow-anchor:none]">
      <header className="mx-auto max-w-2xl text-center">
        <span className="nex-badge">Gallery</span>
        <h2 className="mt-3 font-display text-3xl font-bold md:text-4xl">{title || 'Life at our institute'}</h2>
        {subtitle ? <p className="mt-3 text-nex-muted">{subtitle}</p> : null}
      </header>
      <div className="mt-6 md:mt-8">
        <LifeGallerySmoothScroller items={items} />
      </div>
    </section>
  );
}
