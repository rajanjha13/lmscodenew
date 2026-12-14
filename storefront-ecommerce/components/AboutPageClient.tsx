'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { fetchAchievementsLive, fetchSiteSettingsLive } from '@/lib/livePublicData';
import { abbrCount } from '@/lib/format';
import { Illustration } from '@/components/Illustration';
import { TeamSection } from '@/components/TeamSection';
import type { Achievements, SiteSettings } from '@/lib/types';

const FALLBACK_STORY = (
  <>
    <p className="nex-section-subtitle">
      We started with a simple mission: make structured, mentor-led education accessible to every student through live
      classes, recorded backups, curated notes, and regular mock tests — all in one unified learning platform.
    </p>
    <p className="mt-3 text-slate-600">
      Today, students learn seamlessly across web, Android, and desktop apps with transparent pricing and dedicated
      faculty support at every step.
    </p>
  </>
);

export function AboutPageClient({
  initialSettings,
  initialAchievements,
}: {
  initialSettings: SiteSettings;
  initialAchievements: Achievements;
}) {
  const [settings, setSettings] = useState(initialSettings);
  const [achievements, setAchievements] = useState(initialAchievements);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      const [s, a] = await Promise.all([fetchSiteSettingsLive(), fetchAchievementsLive()]);
      if (cancelled) return;
      if (s) setSettings(s);
      if (a) setAchievements(a);
    })();
    return () => {
      cancelled = true;
    };
  }, []);

  const aboutSection = settings.home_copy?.about;
  const aboutHtml = settings.footer?.about?.trim();
  const stats = Array.isArray(achievements.stats) ? achievements.stats : [];

  return (
    <>
      <section className="bg-nex-hero border-b border-slate-200/70">
        <div className="container py-10 sm:py-14 md:py-18 grid lg:grid-cols-12 gap-8 items-center">
          <div className="lg:col-span-7 max-w-2xl">
            <span className="nex-badge">About us</span>
            <h1 className="mt-3 font-display text-3xl sm:text-4xl md:text-5xl font-extrabold text-slate-900 leading-tight">
              {aboutSection?.heading?.trim() || settings.brand.name}
            </h1>
            <p className="mt-3 text-base sm:text-lg text-slate-600 leading-relaxed">
              {settings.brand.tagline?.trim() ||
                'Mentor-led learning, structured study resources, and a seamless digital classroom.'}
            </p>
            <div className="mt-6 flex flex-wrap gap-3">
              <Link href="/courses" data-commerce-only className="nex-btn-primary">
                Explore Courses →
              </Link>
              <Link href="/contact" className="nex-btn-ghost">
                Contact Us
              </Link>
            </div>
          </div>
          <div className="hidden sm:block lg:col-span-5">
            {aboutSection?.image_url ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img
                src={aboutSection.image_url}
                alt={settings.brand.name}
                className="w-full max-w-md mx-auto rounded-3xl object-cover shadow-soft"
              />
            ) : (
              <Illustration name="study" className="w-full max-w-sm md:max-w-md mx-auto h-auto" />
            )}
          </div>
        </div>
      </section>

      <section className="container nex-section-tight grid lg:grid-cols-12 gap-8 items-start">
        <div className="lg:col-span-7">
          <h2 className="nex-section-title">Our story</h2>
          {aboutSection?.body?.trim() ? (
            <p className="mt-3 whitespace-pre-line text-base leading-7 text-slate-600">{aboutSection.body}</p>
          ) : aboutHtml ? (
            <div
              className="nex-prose mt-3 text-slate-600 max-w-2xl"
              dangerouslySetInnerHTML={{ __html: aboutHtml }}
            />
          ) : (
            FALLBACK_STORY
          )}
        </div>
        {stats.length > 0 ? (
          <div className="lg:col-span-5 grid grid-cols-2 gap-3 sm:gap-4">
            {stats.map((stat) => (
              <div key={stat.label} className="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-5 text-center shadow-sm">
                <div className="text-2xl sm:text-3xl font-extrabold text-nex-brand">{abbrCount(stat.value)}</div>
                <div className="text-xs sm:text-sm text-slate-600 mt-1 font-medium">{stat.label}</div>
              </div>
            ))}
          </div>
        ) : null}
      </section>

      <section className="bg-white border-y border-slate-200/80">
        <div className="container py-10 sm:py-14 grid md:grid-cols-3 gap-5">
          <Card icon="fa-solid fa-chalkboard-user" title="Mentor-led" body="Live interactive classes with two-way doubt clearing and personal guidance." />
          <Card icon="fa-solid fa-layer-group" title="Structured & Accessible" body="Clear chapter-wise lectures, notes, and flexible plans built for students." />
          <Card icon="fa-solid fa-mobile-screen-button" title="Learn Anywhere" body="Access lectures, mocks, and study materials across web, Android, and desktop." />
        </div>
      </section>

      <TeamSection initialTeam={settings.team} />

      <section className="container nex-section-tight grid lg:grid-cols-2 gap-8 items-center">
        <Illustration name="community" className="hidden sm:block w-full max-w-sm md:max-w-md mx-auto h-auto order-last lg:order-first" />
        <div>
          <h2 className="nex-section-title">A community, not just a classroom</h2>
          <p className="nex-section-subtitle">
            Every batch comes with peer support, mentor channels, and revision drives before exams — so you never study alone.
          </p>
        </div>
      </section>
    </>
  );
}

function Card({ icon, title, body }: { icon: string; title: string; body: string }) {
  return (
    <div className="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-5 sm:p-6 h-full flex flex-col">
      <span className="w-10 h-10 rounded-xl bg-nex-brand/10 text-nex-brand grid place-items-center text-base mb-3">
        <i className={icon} aria-hidden="true" />
      </span>
      <h3 className="font-bold text-base sm:text-lg text-slate-900">{title}</h3>
      <p className="mt-1.5 text-sm text-slate-600 leading-relaxed">{body}</p>
    </div>
  );
}
