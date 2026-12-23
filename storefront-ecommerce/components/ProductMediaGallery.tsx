'use client';

import { useEffect, useMemo, useRef, useState } from 'react';
import type { ProductMedia } from '@/lib/types';
import { getYouTubeId } from '@/components/FeaturedShowcase';

interface Props {
  name: string;
  image?: string;
  promoVideoUrl?: string;
  media?: ProductMedia[];
}

export function ProductMediaGallery({ name, image, promoVideoUrl, media }: Props) {
  const items = useMemo(() => {
    const source: ProductMedia[] = Array.isArray(media) ? media.filter((m) => m?.url) : [];
    if (!source.length) {
      if (image) source.push({ id: 'legacy-cover', type: 'image', url: image });
      if (promoVideoUrl) source.push({ id: 'legacy-video', type: 'youtube', url: promoVideoUrl });
    }
    const seen = new Set<string>();
    return source.filter((item) => {
      const key = `${item.type}:${item.url}`;
      if (seen.has(key)) return false;
      seen.add(key);
      return true;
    });
  }, [image, media, promoVideoUrl]);

  const [active, setActive] = useState(0);
  const [open, setOpen] = useState(false);
  const pointerStart = useRef<number | null>(null);
  const current = items[Math.min(active, Math.max(0, items.length - 1))];

  const go = (delta: number) => {
    if (items.length < 2) return;
    setActive((index) => (index + delta + items.length) % items.length);
  };

  useEffect(() => {
    if (!open) return;
    const old = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    const keydown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setOpen(false);
      if (event.key === 'ArrowLeft') go(-1);
      if (event.key === 'ArrowRight') go(1);
    };
    window.addEventListener('keydown', keydown);
    return () => {
      document.body.style.overflow = old;
      window.removeEventListener('keydown', keydown);
    };
  }, [open, items.length]);

  if (!current) {
    return <div className="mx-auto grid aspect-[4/5] max-w-[540px] place-items-center rounded-2xl border border-nex-line bg-white text-nex-muted">{name}</div>;
  }

  const youtubeId = current.type === 'youtube' ? getYouTubeId(current.url) : '';
  const isVideo = current.type === 'youtube' && Boolean(youtubeId);
  const onPointerUp = (event: React.PointerEvent) => {
    if (pointerStart.current === null) return;
    const distance = event.clientX - pointerStart.current;
    pointerStart.current = null;
    if (Math.abs(distance) > 45) go(distance > 0 ? -1 : 1);
  };

  const viewer = (fullscreen = false) => (
    <div
      className={`relative flex items-center justify-center overflow-hidden bg-white ${fullscreen ? 'h-full w-full max-w-6xl rounded-xl' : isVideo ? 'aspect-video w-full rounded-2xl border border-nex-line' : 'mx-auto w-full max-w-[680px] rounded-2xl border border-nex-line'}`}
      onPointerDown={(event) => { pointerStart.current = event.clientX; }}
      onPointerUp={onPointerUp}
    >
      {current.type === 'youtube' && youtubeId ? (
        <iframe
          src={`https://www.youtube-nocookie.com/embed/${youtubeId}?rel=0&playsinline=1`}
          title={`${name} product video`}
          className="h-full w-full bg-black"
          loading="lazy"
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
          referrerPolicy="strict-origin-when-cross-origin"
          allowFullScreen
        />
      ) : (
        <button type="button" onClick={() => setOpen(true)} className="group h-full w-full cursor-zoom-in overflow-hidden" aria-label={`Open ${name} image viewer`}>
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src={current.url} alt={name} className={`block w-full object-contain transition-transform duration-300 group-hover:scale-105 ${fullscreen ? 'h-full' : 'h-auto max-h-[580px]'}`} loading="eager" decoding="async" fetchPriority="high" />
        </button>
      )}
      {items.length > 1 ? <>
        <button type="button" onClick={() => go(-1)} aria-label="Previous media" className="absolute left-3 top-1/2 z-10 grid h-10 w-10 -translate-y-1/2 place-items-center rounded-full bg-white/95 text-2xl text-nex-ink shadow-lg">‹</button>
        <button type="button" onClick={() => go(1)} aria-label="Next media" className="absolute right-3 top-1/2 z-10 grid h-10 w-10 -translate-y-1/2 place-items-center rounded-full bg-white/95 text-2xl text-nex-ink shadow-lg">›</button>
      </> : null}
    </div>
  );

  return <>
    <div className="grid gap-3 md:grid-cols-[5.5rem_minmax(0,1fr)]">
      <div className="nex-hide-scrollbar order-2 flex gap-2 overflow-x-auto md:order-1 md:max-h-[32rem] md:flex-col md:overflow-y-auto">
        {items.map((item, index) => {
          const videoId = item.type === 'youtube' ? getYouTubeId(item.url) : '';
          const thumb = item.thumbnail_url || (videoId ? `https://i.ytimg.com/vi/${videoId}/hqdefault.jpg` : item.url);
          return <button key={`${item.id}-${index}`} type="button" onClick={() => setActive(index)} aria-label={`View media ${index + 1}`} className={`relative h-20 w-16 shrink-0 overflow-hidden rounded-xl border-2 bg-white md:aspect-[4/5] md:h-auto md:w-full ${active === index ? 'border-nex-brand' : 'border-nex-line'}`}>
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src={thumb} alt="" className="h-full w-full object-cover object-top" loading="lazy" decoding="async" />
            {item.type === 'youtube' ? <span className="absolute inset-0 grid place-items-center"><span className="grid h-7 w-7 place-items-center rounded-full bg-red-600 text-xs text-white">▶</span></span> : null}
          </button>;
        })}
      </div>
      <div className="order-1 md:order-2">{viewer()}</div>
    </div>

    {open && current.type === 'image' ? <div className="fixed inset-0 z-[100] bg-slate-950/95 p-3 md:p-8" role="dialog" aria-modal="true" aria-label={`${name} image viewer`} onClick={() => setOpen(false)}>
      <button type="button" onClick={() => setOpen(false)} className="absolute right-4 top-4 z-20 grid h-11 w-11 place-items-center rounded-full bg-white text-2xl text-slate-950 shadow-lg" aria-label="Close image viewer">×</button>
      <div className="h-full" onClick={(event) => event.stopPropagation()}>{viewer(true)}</div>
    </div> : null}
  </>;
}
