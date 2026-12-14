'use client';

import { useEffect, useMemo, useRef, useState } from 'react';
import Link from 'next/link';
import type { CourseSummary, GalleryItem } from '@/lib/types';
import { fetchSiteSettingsLive } from '@/lib/livePublicData';
import { Illustration } from './Illustration';

export interface HeroSlide {
  id: string;
  imageUrl: string;
  title?: string;
  badge?: string;
  href?: string;
  isHeroBanner?: boolean;
}

interface Props {
  heroGallery?: GalleryItem[];
  featured?: GalleryItem[];
  illustrationUrl?: string;
  trustLabel?: string;
  banners?: CourseSummary[];
}

export function HeroSlider({
  heroGallery: initialHero = [],
  featured: initialFeatured = [],
  illustrationUrl = '',
  trustLabel = 'Featured Program',
  banners = [],
}: Props) {
  const [heroGallery, setHeroGallery] = useState<GalleryItem[]>(initialHero);
  const [featured, setFeatured] = useState<GalleryItem[]>(initialFeatured);
  const [liveChecked, setLiveChecked] = useState(false);

  useEffect(() => {
    let cancelled = false;
    fetchSiteSettingsLive()
      .then((s) => {
        if (cancelled) return;
        if (s?.home_galleries) {
          if (Array.isArray(s.home_galleries.hero)) setHeroGallery(s.home_galleries.hero);
          if (Array.isArray(s.home_galleries.featured)) setFeatured(s.home_galleries.featured);
        }
        setLiveChecked(true);
      })
      .catch(() => {
        if (!cancelled) setLiveChecked(true);
      });
    return () => {
      cancelled = true;
    };
  }, []);

  const slides = useMemo<HeroSlide[]>(() => {
    const list: HeroSlide[] = [];
    const seen = new Set<string>();

    const push = (slide: HeroSlide) => {
      const url = (slide.imageUrl || '').trim();
      if (!url || seen.has(url)) return;
      seen.add(url);
      list.push({ ...slide, imageUrl: url });
    };

    for (const item of heroGallery) {
      push({
        id: `hero-${item.id}`,
        imageUrl: item.image_url || item.image || '',
        title: item.title || item.caption || '',
        href: item.link_url || undefined,
        isHeroBanner: true,
      });
    }

    if (list.length === 0) {
      for (const item of featured) {
        push({
          id: `feat-${item.id}`,
          imageUrl: item.image_url || item.image || '',
          title: item.title || item.caption || '',
          href: item.link_url || undefined,
        });
      }
      if (illustrationUrl) {
        push({
          id: 'hero-illus',
          imageUrl: illustrationUrl,
        });
      }
    }

    return list;
  }, [heroGallery, featured, illustrationUrl]);

  const [active, setActive] = useState(0);
  const [paused, setPaused] = useState(false);
  const pointerStart = useRef<number | null>(null);

  useEffect(() => {
    if (slides.length <= 1 || paused) return;
    const timer = window.setInterval(() => {
      setActive((prev) => (prev + 1) % slides.length);
    }, 4500);
    return () => window.clearInterval(timer);
  }, [slides.length, paused]);

  useEffect(() => {
    if (active >= slides.length) setActive(0);
  }, [active, slides.length]);

  if (!liveChecked) {
    return (
      <div
        aria-busy="true"
        aria-label="Loading homepage banner"
        className="relative mx-auto max-w-[1360px] overflow-hidden rounded-xl sm:rounded-2xl border border-slate-200/80 bg-slate-100 aspect-[16/7] sm:aspect-[2.7/1]"
      >
        <div className="h-full w-full animate-pulse bg-gradient-to-r from-slate-200/80 via-slate-100 to-slate-200/80 flex flex-col justify-between p-5 sm:p-10">
          <div className="h-5 w-36 rounded-full bg-slate-300/70" />
          <div className="space-y-3 max-w-md">
            <div className="h-7 sm:h-10 w-3/4 rounded-lg bg-slate-300/75" />
            <div className="h-4 sm:h-5 w-1/2 rounded-md bg-slate-300/60" />
          </div>
          <div className="flex gap-2">
            <div className="h-2.5 w-8 rounded-full bg-slate-300/80" />
            <div className="h-2.5 w-2.5 rounded-full bg-slate-300/60" />
            <div className="h-2.5 w-2.5 rounded-full bg-slate-300/60" />
          </div>
        </div>
      </div>
    );
  }

  if (slides.length === 0) {
    return (
      <div className="relative rounded-2xl sm:rounded-3xl border border-slate-200/80 bg-white/90 p-6 shadow-md">
        <Illustration
          name="online-class"
          className="relative mx-auto w-full max-w-md h-auto"
          label="Students attending an online class on a laptop"
        />
      </div>
    );
  }

  const go = (delta: number) => {
    if (slides.length < 2) return;
    setActive((prev) => (prev + delta + slides.length) % slides.length);
  };

  return (
    <div
      className="group relative mx-auto max-w-[1360px] overflow-hidden rounded-xl sm:rounded-2xl border border-slate-200/70 bg-white shadow-md"
      onMouseEnter={() => setPaused(true)}
      onMouseLeave={() => setPaused(false)}
      onPointerDown={(e) => { pointerStart.current = e.clientX; }}
      onPointerUp={(e) => {
        if (pointerStart.current === null) return;
        const diff = e.clientX - pointerStart.current;
        pointerStart.current = null;
        if (Math.abs(diff) > 40) go(diff > 0 ? -1 : 1);
      }}
    >
      <div
        className="flex items-center transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]"
        style={{ transform: `translate3d(-${active * 100}%, 0, 0)` }}
      >
        {slides.map((slide, idx) => {
          const media = (
            <div className="relative w-full shrink-0 overflow-hidden">
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src={slide.imageUrl}
                alt={slide.title || trustLabel}
                className="block w-full h-auto"
                loading={idx === 0 ? 'eager' : 'lazy'}
                decoding="async"
                fetchPriority={idx === 0 ? 'high' : 'auto'}
              />
            </div>
          );

          if (!slide.href) {
            return (
              <div key={slide.id} className="w-full shrink-0">
                {media}
              </div>
            );
          }

          const isExternal = /^https?:\/\//i.test(slide.href);
          return isExternal ? (
            <a
              key={slide.id}
              href={slide.href}
              target="_blank"
              rel="noopener noreferrer"
              className="block w-full shrink-0"
            >
              {media}
            </a>
          ) : (
            <Link key={slide.id} href={slide.href} className="block w-full shrink-0">
              {media}
            </Link>
          );
        })}
      </div>

      {slides.length > 1 ? (
        <>
          <button
            type="button"
            onClick={() => go(-1)}
            aria-label="Previous banner"
            className="absolute left-2.5 sm:left-4 top-1/2 -translate-y-1/2 z-30 grid h-8 w-8 sm:h-10 sm:w-10 place-items-center rounded-full bg-slate-900/55 text-white shadow-md backdrop-blur-xs transition-all hover:bg-slate-900/80"
          >
            <i className="fa-solid fa-chevron-left text-xs" aria-hidden />
          </button>
          <button
            type="button"
            onClick={() => go(1)}
            aria-label="Next banner"
            className="absolute right-2.5 sm:right-4 top-1/2 -translate-y-1/2 z-30 grid h-8 w-8 sm:h-10 sm:w-10 place-items-center rounded-full bg-slate-900/55 text-white shadow-md backdrop-blur-xs transition-all hover:bg-slate-900/80"
          >
            <i className="fa-solid fa-chevron-right text-xs" aria-hidden />
          </button>
        </>
      ) : null}
    </div>
  );
}
