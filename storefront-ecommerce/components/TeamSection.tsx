'use client';

import { useEffect, useRef, useState } from 'react';
import { fetchSiteSettingsLive } from '@/lib/livePublicData';
import type { TeamBlock, TeamMember } from '@/lib/types';

function LinkedInIcon({ className = 'h-4 w-4' }: { className?: string }) {
  return (
    <svg className={className} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
      <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z" />
    </svg>
  );
}

function InstagramIcon({ className = 'h-4 w-4' }: { className?: string }) {
  return (
    <svg className={className} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
      <path d="M7.8 2h8.4C19.4 2 22 4.6 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8C4.6 22 2 19.4 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2m-.2 2A3.6 3.6 0 0 0 4 7.6v8.8C4 18.39 5.61 20 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6C20 5.61 18.39 4 16.4 4H7.6m9.65 1.5a1.25 1.25 0 0 1 1.25 1.25A1.25 1.25 0 0 1 17.25 8 1.25 1.25 0 0 1 16 6.75a1.25 1.25 0 0 1 1.25-1.25M12 7a5 5 0 0 1 5 5 5 5 0 0 1-5 5 5 5 0 0 1-5-5 5 5 0 0 1 5-5m0 2a3 3 0 0 0-3 3 3 3 0 0 0 3 3 3 3 0 0 0 3-3 3 3 0 0 0-3-3z" />
    </svg>
  );
}

function YouTubeIcon({ className = 'h-4 w-4' }: { className?: string }) {
  return (
    <svg className={className} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
      <path d="M23.5 6.19a3.02 3.02 0 0 0-2.12-2.14C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.38.55A3.02 3.02 0 0 0 .5 6.19 31.6 31.6 0 0 0 0 12a31.6 31.6 0 0 0 .5 5.81 3.02 3.02 0 0 0 2.12 2.14c1.88.55 9.38.55 9.38.55s7.5 0 9.38-.55a3.02 3.02 0 0 0 2.12-2.14A31.6 31.6 0 0 0 24 12a31.6 31.6 0 0 0-.5-5.81zM9.55 15.57V8.43L15.82 12l-6.27 3.57z" />
    </svg>
  );
}

function SocialLink({ href, label, children }: { href?: string; label: string; children: React.ReactNode }) {
  if (!href) return null;
  return (
    <a
      href={href}
      target="_blank"
      rel="noopener noreferrer"
      aria-label={label}
      onClick={(e) => e.stopPropagation()}
      className="grid h-8 w-8 place-items-center rounded-full border border-slate-200 bg-white text-slate-700 transition hover:-translate-y-0.5 hover:border-nex-brand hover:text-nex-brand hover:shadow-sm"
    >
      {children}
    </a>
  );
}

function MemberCard({
  member,
  index,
  onSelect,
}: {
  member: TeamMember;
  index: number;
  onSelect: (m: TeamMember) => void;
}) {
  return (
    <article
      role="button"
      tabIndex={0}
      onClick={() => onSelect(member)}
      onKeyDown={(e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          onSelect(member);
        }
      }}
      className="group h-full w-full cursor-pointer flex flex-col bg-white border border-slate-200/90 rounded-2xl p-3 sm:p-4 shadow-sm hover:shadow-xl hover:border-nex-brand/40 hover:-translate-y-1 transition-all duration-300 focus:outline-none focus:ring-2 focus:ring-nex-brand/50"
      style={{ animationDelay: `${Math.min(index, 8) * 70}ms` }}
    >
      <div className="relative aspect-[4/4.2] overflow-hidden rounded-xl bg-gradient-to-br from-slate-100 via-white to-blue-50">
        {member.image_url ? (
          // eslint-disable-next-line @next/next/no-img-element
          <img
            src={member.image_url}
            alt={`${member.name}, ${member.role}`}
            width={480}
            height={504}
            loading="lazy"
            decoding="async"
            className="h-full w-full object-cover object-top transition duration-500 group-hover:scale-[1.04]"
          />
        ) : (
          <div className="grid h-full place-items-center" aria-hidden="true">
            <span className="grid h-20 w-20 place-items-center rounded-full bg-white text-3xl font-extrabold text-nex-brand shadow-soft">
              {member.name.slice(0, 1).toUpperCase()}
            </span>
          </div>
        )}
        <div className="pointer-events-none absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-slate-950/35 to-transparent" />
        <span className="pointer-events-none absolute right-2.5 bottom-2.5 rounded-full bg-white/95 px-2.5 py-1 text-[10.5px] font-bold text-slate-800 shadow-sm opacity-90 group-hover:opacity-100 transition">
          View profile →
        </span>
      </div>

      <div className="pt-3.5 flex-1 flex flex-col">
        <span className="inline-flex self-start rounded-full bg-nex-brand/10 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-nex-brand">
          {member.role}
        </span>
        <h3 className="mt-2 font-display text-base sm:text-lg font-bold leading-snug text-slate-900 line-clamp-1">
          {member.name}
        </h3>
        <p className="mt-1.5 line-clamp-3 min-h-[3.5rem] text-xs sm:text-sm leading-5 text-slate-600">
          {member.bio || 'Tap to view full educator profile.'}
        </p>
        <div className="mt-auto pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
          <div className="flex gap-1.5">
            <SocialLink href={member.linkedin} label={`${member.name} on LinkedIn`}>
              <LinkedInIcon className="h-3.5 w-3.5" />
            </SocialLink>
            <SocialLink href={member.instagram} label={`${member.name} on Instagram`}>
              <InstagramIcon className="h-3.5 w-3.5" />
            </SocialLink>
            <SocialLink href={member.youtube} label={`${member.name} on YouTube`}>
              <YouTubeIcon className="h-3.5 w-3.5" />
            </SocialLink>
          </div>
          <span className="text-xs font-semibold text-nex-brand group-hover:underline">
            Details →
          </span>
        </div>
      </div>
    </article>
  );
}

function TeacherModal({ member, onClose }: { member: TeamMember; onClose: () => void }) {
  useEffect(() => {
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') onClose();
    };
    const prevOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    window.addEventListener('keydown', onKey);
    return () => {
      document.body.style.overflow = prevOverflow;
      window.removeEventListener('keydown', onKey);
    };
  }, [onClose]);

  const hasSocials = Boolean(member.linkedin || member.instagram || member.youtube);

  return (
    <div
      role="dialog"
      aria-modal="true"
      aria-labelledby="teacher-modal-name"
      onClick={onClose}
      className="fixed inset-0 z-[100] flex items-end sm:items-center justify-center bg-slate-950/65 backdrop-blur-sm p-2.5 sm:p-5 animate-[fadeIn_.18s_ease-out]"
    >
      <div
        onClick={(e) => e.stopPropagation()}
        className="relative w-full max-w-[calc(100vw-1.25rem)] sm:max-w-lg max-h-[88dvh] sm:max-h-[85vh] overflow-y-auto overscroll-contain rounded-2xl bg-white shadow-2xl border border-slate-200/80"
      >
        <button
          type="button"
          onClick={onClose}
          aria-label="Close teacher profile"
          className="absolute right-3 top-3 z-10 grid h-8 w-8 sm:h-9 sm:w-9 place-items-center rounded-full bg-white/95 text-slate-700 shadow-md border border-slate-200/80 transition hover:bg-slate-900 hover:text-white"
        >
          ✕
        </button>

        {/* Top Header Banner + Avatar */}
        <div className="bg-gradient-to-br from-slate-900 via-[#0f3a6b] to-[#1f6fbf] px-4 pt-5 pb-4 sm:px-6 sm:pt-7 sm:pb-6 text-white">
          <div className="flex flex-col sm:flex-row items-center sm:items-end gap-3 sm:gap-4 pr-0 sm:pr-8">
            <div className="h-20 w-20 sm:h-28 sm:w-28 shrink-0 overflow-hidden rounded-2xl border-2 border-white/80 bg-white shadow-lg">
              {member.image_url ? (
                // eslint-disable-next-line @next/next/no-img-element
                <img
                  src={member.image_url}
                  alt={member.name}
                  className="h-full w-full object-cover object-top"
                />
              ) : (
                <div className="grid h-full w-full place-items-center bg-slate-100 text-2xl sm:text-3xl font-extrabold text-nex-brand">
                  {member.name.slice(0, 1).toUpperCase()}
                </div>
              )}
            </div>
            <div className="text-center sm:text-left min-w-0 w-full flex-1">
              <span className="inline-flex max-w-full truncate rounded-full bg-white/20 px-2.5 sm:px-3 py-0.5 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-blue-100">
                {member.role}
              </span>
              <h3 id="teacher-modal-name" className="mt-1.5 sm:mt-2 font-display text-lg sm:text-2xl font-bold leading-snug text-white break-words">
                {member.name}
              </h3>
            </div>
          </div>
        </div>

        {/* Full Bio & Social Media Links */}
        <div className="p-4 sm:p-6 space-y-4 sm:space-y-5">
          <div>
            <h4 className="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-400">About Educator</h4>
            <p className="mt-1.5 sm:mt-2 text-xs sm:text-[15px] leading-relaxed text-slate-700 whitespace-pre-line break-words">
              {member.bio || 'Dedicated educator committed to helping students master concepts and achieve top results.'}
            </p>
          </div>

          {hasSocials ? (
            <div className="pt-3.5 sm:pt-4 border-t border-slate-100">
              <h4 className="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-400 mb-2.5 sm:mb-3">Connect on Social Media</h4>
              <div className="flex flex-wrap gap-2 sm:gap-2.5">
                {member.linkedin ? (
                  <a
                    href={member.linkedin}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1.5 sm:gap-2 rounded-xl bg-[#0A66C2] px-3.5 sm:px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:opacity-90"
                  >
                    <LinkedInIcon className="h-3.5 w-3.5 sm:h-4 sm:w-4" />
                    LinkedIn
                  </a>
                ) : null}
                {member.instagram ? (
                  <a
                    href={member.instagram}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1.5 sm:gap-2 rounded-xl bg-gradient-to-r from-[#E1306C] to-[#833AB4] px-3.5 sm:px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:opacity-90"
                  >
                    <InstagramIcon className="h-3.5 w-3.5 sm:h-4 sm:w-4" />
                    Instagram
                  </a>
                ) : null}
                {member.youtube ? (
                  <a
                    href={member.youtube}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1.5 sm:gap-2 rounded-xl bg-[#FF0000] px-3.5 sm:px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:opacity-90"
                  >
                    <YouTubeIcon className="h-3.5 w-3.5 sm:h-4 sm:w-4" />
                    YouTube
                  </a>
                ) : null}
              </div>
            </div>
          ) : null}
        </div>
      </div>
    </div>
  );
}

export function TeamSection({ initialTeam }: { initialTeam?: TeamBlock }) {
  const [team, setTeam] = useState<TeamBlock | undefined>(initialTeam);
  const [selected, setSelected] = useState<TeamMember | null>(null);
  const sliderRef = useRef<HTMLDivElement>(null);
  const pausedRef = useRef(false);
  const resumeTimerRef = useRef<number | null>(null);

  const members = team?.members ?? [];
  const repeatCount = members.length <= 1 ? 1 : members.length <= 3 ? 4 : 2;
  const loopMembers = Array.from({ length: repeatCount }, (_, r) =>
    members.map((member, i) => ({ member, key: `${member.name}-${member.role}-${r}-${i}`, index: i })),
  ).flat();

  const pauseBriefly = () => {
    pausedRef.current = true;
    if (resumeTimerRef.current) window.clearTimeout(resumeTimerRef.current);
    resumeTimerRef.current = window.setTimeout(() => {
      pausedRef.current = false;
    }, 2400);
  };

  const move = (direction: -1 | 1) => {
    pauseBriefly();
    sliderRef.current?.scrollBy({
      left: direction * Math.max(280, sliderRef.current.clientWidth * 0.72),
      behavior: 'smooth',
    });
  };

  useEffect(() => {
    let cancelled = false;
    fetchSiteSettingsLive().then((settings) => {
      if (!cancelled && settings?.team) setTeam(settings.team);
    });
    return () => {
      cancelled = true;
    };
  }, []);

  useEffect(() => {
    if (members.length < 2) return;
    if (typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      return;
    }

    let rafId = 0;
    let lastTs = 0;
    const speedPxPerSec = 38;

    const tick = (ts: number) => {
      const strip = sliderRef.current;
      if (strip && !pausedRef.current && !selected) {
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
  }, [members.length, repeatCount, selected]);

  if (!team?.enabled || !members.length) return null;

  return (
    <section className="nex-lazy-section nex-section-tight relative overflow-hidden bg-white" aria-labelledby="team-heading">
      <div className="pointer-events-none absolute -left-24 top-14 h-56 w-56 rounded-full bg-nex-brand/10 blur-3xl" aria-hidden="true" />
      <div className="pointer-events-none absolute -right-20 bottom-0 h-64 w-64 rounded-full bg-nex-mint/70 blur-3xl" aria-hidden="true" />
      <div className="container relative">
        <div className="mx-auto max-w-3xl text-center">
          <span className="nex-pill">Our educators</span>
          <h2 id="team-heading" className="nex-section-title mt-4">{team.heading}</h2>
          {team.subheading ? <p className="nex-section-subtitle text-balance">{team.subheading}</p> : null}
        </div>
        <div
          className="relative mt-9"
          onMouseEnter={() => { pausedRef.current = true; }}
          onMouseLeave={() => { pausedRef.current = false; }}
          onTouchStart={() => { pausedRef.current = true; }}
          onTouchEnd={pauseBriefly}
        >
          {members.length > 1 ? (
            <div className="mb-4 hidden justify-end gap-2 sm:flex">
              <button type="button" onClick={() => move(-1)} aria-label="Previous educator" className="grid h-10 w-10 place-items-center rounded-full border border-nex-line bg-white text-xl text-nex-ink shadow-sm transition hover:border-nex-brand hover:text-nex-brand">‹</button>
              <button type="button" onClick={() => move(1)} aria-label="Next educator" className="grid h-10 w-10 place-items-center rounded-full border border-nex-line bg-white text-xl text-nex-ink shadow-sm transition hover:border-nex-brand hover:text-nex-brand">›</button>
            </div>
          ) : null}
          {members.length > 1 ? (
            <div className="pointer-events-none absolute inset-x-0 top-1/2 z-10 flex -translate-y-1/2 justify-between sm:hidden">
              <button type="button" onClick={() => move(-1)} aria-label="Previous educator" className="pointer-events-auto grid h-11 w-11 place-items-center rounded-full border border-nex-line bg-white/95 text-2xl text-nex-ink shadow-md">‹</button>
              <button type="button" onClick={() => move(1)} aria-label="Next educator" className="pointer-events-auto grid h-11 w-11 place-items-center rounded-full border border-nex-line bg-white/95 text-2xl text-nex-ink shadow-md">›</button>
            </div>
          ) : null}
          <div
            ref={sliderRef}
            className="nex-hide-scrollbar flex items-stretch gap-4 sm:gap-5 overflow-x-auto overscroll-x-contain px-1 pb-3 sm:px-0"
            aria-label="Teachers and institute team"
          >
            {loopMembers.map(({ member, key, index }) => (
              <div key={key} className="w-[76vw] max-w-[290px] shrink-0 sm:w-[295px] flex">
                <MemberCard member={member} index={index} onSelect={setSelected} />
              </div>
            ))}
          </div>
        </div>
      </div>

      {selected ? <TeacherModal member={selected} onClose={() => setSelected(null)} /> : null}
    </section>
  );
}
