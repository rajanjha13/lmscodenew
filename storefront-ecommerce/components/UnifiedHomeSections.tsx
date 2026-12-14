'use client';

import { FormEvent, useEffect, useState } from 'react';
import { api } from '@/lib/api';
import { fetchSiteSettingsLive } from '@/lib/livePublicData';
import type { SiteSettings } from '@/lib/types';
import { Illustration } from './Illustration';

const FALLBACK_ICONS = ['🎯', '💬', '📚', '📈', '🎓', '▶️'];

export function UnifiedHomeSections({ initialSettings }: { initialSettings: SiteSettings }) {
  const [settings, setSettings] = useState(initialSettings);
  useEffect(() => {
    let cancelled = false;
    fetchSiteSettingsLive().then((next) => { if (!cancelled && next) setSettings(next); });
    return () => { cancelled = true; };
  }, []);

  const benefits = settings.home_copy.benefits;
  const about = settings.home_copy.about;
  const contact = settings.home_copy.contact_section;

  return (
    <>
      {benefits?.enabled !== false && benefits?.items?.length ? (
        <section className="nex-section-tight bg-sky-50/80">
          <div className="container">
            {benefits.heading ? <h2 className="sr-only">{benefits.heading}</h2> : null}
            <div className="rounded-[2rem] border border-white bg-white px-5 py-7 shadow-[0_18px_45px_rgba(15,23,42,.12)] md:px-8">
              <div className="grid grid-cols-2 gap-y-8 sm:grid-cols-3 lg:grid-cols-6">
                {benefits.items.map((item, index) => (
                  <div key={`${item.title}-${index}`} className="flex min-w-0 flex-col items-center px-3 text-center lg:border-r lg:border-nex-line last:border-r-0">
                    <div className="mb-3 grid h-16 w-16 place-items-center rounded-full bg-blue-50 text-3xl">
                      {item.icon_url ? <img src={item.icon_url} alt="" className="h-12 w-12 object-contain" loading="lazy" decoding="async" /> : <span aria-hidden>{FALLBACK_ICONS[index % FALLBACK_ICONS.length]}</span>}
                    </div>
                    <p className="max-w-[11rem] text-sm font-semibold leading-snug text-nex-ink">{item.title}</p>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </section>
      ) : null}

      {about?.enabled !== false && (about?.heading || about?.body) ? (
        <section className="nex-section-tight bg-white">
          <div className="container grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
            <div>
              <h2 className="font-display text-4xl font-bold text-nex-ink md:text-5xl">{about.heading || 'About Us'}</h2>
              <p className="mt-5 whitespace-pre-line text-base leading-8 text-nex-muted md:text-lg">{about.body}</p>
            </div>
            <div className="mx-auto w-full max-w-xl">
              {about.image_url ? <img src={about.image_url} alt={about.heading || 'About our institute'} className="h-auto w-full rounded-3xl object-cover" loading="lazy" decoding="async" /> : <Illustration name="community" className="h-auto w-full" />}
            </div>
          </div>
        </section>
      ) : null}

      {contact?.enabled !== false ? <HomeEnquiry settings={settings} /> : null}
    </>
  );
}

function HomeEnquiry({ settings }: { settings: SiteSettings }) {
  const copy = settings.home_copy.contact_section;
  const [state, setState] = useState<'idle' | 'sending' | 'sent' | 'error'>('idle');
  const [message, setMessage] = useState('');

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = new FormData(form);
    setState('sending');
    setMessage('');
    try {
      const result = await api.call<{ message: string }>('/site/enquiry', {
        method: 'POST',
        body: JSON.stringify({
          name: data.get('name'), email: data.get('email'), phone: data.get('phone'),
          message: data.get('message'), website: data.get('website'),
        }),
      });
      setState('sent');
      setMessage(result.message || 'Thank you. Your enquiry was received.');
      form.reset();
    } catch (error) {
      setState('error');
      setMessage(error instanceof Error ? error.message : 'Could not submit your enquiry. Please try again.');
    }
  }

  return (
    <section className="nex-section-tight bg-sky-50/80" id="enquiry">
      <div className="container">
        <div className="mx-auto grid max-w-6xl overflow-hidden rounded-2xl sm:rounded-[2rem] bg-white shadow-[0_20px_50px_rgba(15,23,42,.12)] lg:grid-cols-2">
          <div className="hidden lg:flex lg:items-center lg:justify-center bg-gradient-to-br from-blue-100 to-indigo-50 p-10">
            {copy?.image_url ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img src={copy.image_url} alt="Student support" className="max-h-80 w-full object-contain" loading="lazy" decoding="async" />
            ) : (
              <Illustration name="support" className="max-h-80 w-full object-contain" />
            )}
          </div>
          <form onSubmit={submit} className="p-5 sm:p-7 md:p-10 space-y-4">
            <div>
              <span className="inline-flex items-center gap-1.5 rounded-full bg-blue-50 border border-blue-200 px-2.5 py-0.5 text-[11px] font-bold text-blue-800 mb-2">
                <i className="fa-solid fa-headset" aria-hidden="true" /> Quick Callback
              </span>
              <h2 className="font-display text-2xl sm:text-3xl font-bold text-slate-900">{copy?.heading || 'Get In Touch'}</h2>
              <p className="mt-1.5 text-sm text-slate-600">{copy?.subheading || 'Have questions? Leave a message and our team will reply shortly.'}</p>
            </div>
            <input name="website" tabIndex={-1} autoComplete="off" className="hidden" aria-hidden="true" />
            <div>
              <label className="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">Full Name *</label>
              <input required name="name" maxLength={120} className="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 outline-none focus:border-nex-brand" placeholder="Enter your name" />
            </div>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
              <div className="min-w-0">
                <label className="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">Email Address *</label>
                <input required type="email" name="email" className="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 outline-none focus:border-nex-brand" placeholder="name@example.com" />
              </div>
              <div className="min-w-0">
                <label className="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">Phone / Mobile Number *</label>
                <input required type="tel" name="phone" maxLength={40} className="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 outline-none focus:border-nex-brand" placeholder="Enter mobile number" />
              </div>
            </div>
            <div>
              <label className="block text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">Your Query / Message *</label>
              <textarea required name="message" maxLength={3000} rows={3} className="w-full resize-y rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base text-slate-900 outline-none focus:border-nex-brand" placeholder="How can we help you?" />
            </div>
            <button disabled={state === 'sending'} className="nex-btn-primary w-full justify-center min-h-[46px] !rounded-xl text-sm sm:text-base disabled:opacity-60">{state === 'sending' ? 'Submitting…' : 'Submit Query →'}</button>
            {message ? (
              <p role="status" className={`rounded-xl px-3.5 py-2.5 text-xs sm:text-sm font-medium ${state === 'error' ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'}`}>
                {message}
              </p>
            ) : null}
          </form>
        </div>
      </div>
    </section>
  );
}
