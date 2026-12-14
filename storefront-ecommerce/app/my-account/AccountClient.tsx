'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { useRouter, useSearchParams } from 'next/navigation';
import { api, ApiError } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatINR } from '@/lib/format';
import { AccountSkeleton } from '@/components/Skeletons';
import type { SiteSettings } from '@/lib/types';

interface MeResp {
  student: {
    id: number;
    name: string;
    email: string;
    phone: string;
    enrollment_id: string;
    avatar_url?: string;
  };
}

interface OrderRow {
  order_no: string;
  created_at: string;
  status: string;
  amount: number;
  items_count: number;
}

interface OrdersListResp {
  items: OrderRow[];
}

interface AppLinks {
  android: string;
  laptop: string;
  ios: string;
}

interface Props {
  brandName: string;
  /** Build-time snapshot; AppPortal merges with live GET /site/settings. */
  apps: AppLinks;
}

function socialToAppLinks(social: SiteSettings['contact']['social']): AppLinks {
  return {
    android: String(social.playstore || '').trim(),
    laptop: String(social.laptop_app || '').trim(),
    ios: String(social.appstore || '').trim(),
  };
}

function mergeAppLinks(live: AppLinks, initial: AppLinks): AppLinks {
  return {
    android: live.android || initial.android,
    laptop: live.laptop || initial.laptop,
    ios: live.ios || initial.ios,
  };
}

export function MyAccountInner({ brandName, apps: initialApps }: Props) {
  const { auth, hydrated, signOut } = useAuth();
  const router = useRouter();
  const search = useSearchParams();
  const showWelcome = search.get('welcome') === '1';
  const [me, setMe] = useState<MeResp | null>(null);
  const [orders, setOrders] = useState<OrderRow[]>([]);
  const [err, setErr] = useState('');
  const [loading, setLoading] = useState(true);
  const [copiedId, setCopiedId] = useState(false);

  useEffect(() => {
    if (!hydrated) return;
    if (!auth) {
      router.push('/login?next=/my-account');
      return;
    }
    (async () => {
      try {
        const data = await api.call<MeResp>('/me', { bearer: auth.token });
        setMe(data);
        try {
          const ord = await api.call<OrdersListResp>('/orders', { bearer: auth.token });
          setOrders(ord.items || []);
        } catch {
          setOrders([]);
        }
      } catch (e: unknown) {
        if (e instanceof ApiError && e.status === 401) {
          signOut();
          router.push('/login?next=/my-account');
          return;
        }
        setErr(e instanceof Error ? e.message : 'Failed to load profile.');
      } finally {
        setLoading(false);
      }
    })();
  }, [hydrated, auth, router, signOut]);

  useEffect(() => {
    if (!hydrated || !auth?.token) return;
    const loadOrders = async () => {
      try {
        const ord = await api.call<OrdersListResp>('/orders', { bearer: auth.token });
        setOrders(ord.items || []);
      } catch {
        /* leave existing rows */
      }
    };
    const onVis = () => {
      if (document.visibilityState === 'visible') void loadOrders();
    };
    window.addEventListener('focus', onVis);
    document.addEventListener('visibilitychange', onVis);
    return () => {
      window.removeEventListener('focus', onVis);
      document.removeEventListener('visibilitychange', onVis);
    };
  }, [hydrated, auth?.token]);

  if (!hydrated || loading) {
    return <AccountSkeleton />;
  }
  if (err) {
    return <div className="container nex-section text-center text-nex-danger">{err}</div>;
  }
  if (!me) return null;

  const firstName = me.student.name.split(' ')[0] || me.student.name;
  const paidOrders = orders.filter((o) =>
    ['paid', 'completed', 'success', 'captured'].includes(String(o.status || '').toLowerCase()),
  );
  const totalSpent = paidOrders.reduce((sum, o) => sum + (Number(o.amount) || 0), 0);

  const copyEnrollmentId = async () => {
    if (!me.student.enrollment_id || typeof navigator === 'undefined' || !navigator.clipboard) return;
    try {
      await navigator.clipboard.writeText(me.student.enrollment_id);
      setCopiedId(true);
      window.setTimeout(() => setCopiedId(false), 1800);
    } catch {
      /* ignore clipboard error */
    }
  };

  const statusBadge = (status: string) => {
    const s = String(status || '').toLowerCase();
    if (['paid', 'completed', 'success', 'captured'].includes(s)) {
      return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    }
    if (['pending', 'created', 'processing'].includes(s)) {
      return 'bg-amber-50 text-amber-700 border-amber-200';
    }
    return 'bg-rose-50 text-rose-700 border-rose-200';
  };

  return (
    <section className="container py-8 sm:py-12 max-w-5xl space-y-8">
      {showWelcome ? (
        <div className="rounded-2xl border border-emerald-200 bg-emerald-50/90 p-4 text-emerald-900 text-sm flex items-start gap-3 shadow-xs">
          <span className="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-emerald-500 text-white">
            <i className="fa-solid fa-check text-xs" aria-hidden />
          </span>
          <div>
            Welcome aboard, <strong>{me.student.name}</strong>! Your enrolment ID is{' '}
            <strong>{me.student.enrollment_id}</strong> — use it with the same email and password
            in the app or learning platform links below.
          </div>
        </div>
      ) : null}

      {/* Student Profile Card */}
      <div className="overflow-hidden rounded-3xl border border-slate-200/90 bg-white/95 shadow-sm">
        <div
          className="h-20 sm:h-24 w-full relative"
          style={{
            background: 'linear-gradient(135deg, var(--brand, #5b4ee8) 0%, var(--brand-grad-to, #7c5cff) 100%)',
          }}
        >
          <div className="absolute inset-0 opacity-20 nex-dot-grid" aria-hidden />
        </div>

        <div className="px-5 pb-6 sm:px-8 sm:pb-8">
          <div className="relative z-10 -mt-10 sm:-mt-12 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div className="flex items-end gap-4">
              {me.student.avatar_url ? (
                // eslint-disable-next-line @next/next/no-img-element
                <img
                  src={me.student.avatar_url}
                  alt={me.student.name}
                  className="relative z-10 w-20 h-20 sm:w-24 sm:h-24 rounded-2xl object-cover ring-4 ring-white shadow-md bg-white shrink-0"
                />
              ) : (
                <span className="relative z-10 w-20 h-20 sm:w-24 sm:h-24 rounded-2xl bg-nex-mint ring-4 ring-white shadow-md grid place-items-center text-2xl sm:text-3xl font-extrabold text-nex-mintInk shrink-0">
                  {firstName.slice(0, 1).toUpperCase()}
                </span>
              )}
              <div className="pt-12 sm:pt-14 pb-0.5">
                <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                  <span className="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden />
                  Student Account
                </span>
                <h1 className="mt-1 font-display text-2xl sm:text-3xl font-extrabold text-slate-900">
                  {me.student.name}
                </h1>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2.5">
              <Link href="/courses" className="nex-btn-primary px-4 py-2 text-xs sm:text-sm font-bold">
                Browse Courses
              </Link>
              <button
                type="button"
                onClick={() => {
                  signOut();
                  router.push('/');
                }}
                className="nex-btn-ghost px-4 py-2 text-xs sm:text-sm font-semibold"
              >
                <i className="fa-solid fa-arrow-right-from-bracket mr-1.5" aria-hidden />
                Sign Out
              </button>
            </div>
          </div>

          {/* Info Grid */}
          <div className="mt-6 grid gap-3 sm:grid-cols-3">
            <div className="rounded-2xl border border-slate-100 bg-slate-50/80 p-3.5">
              <span className="text-[11px] font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                <i className="fa-regular fa-envelope text-nex-brand" aria-hidden />
                Email Address
              </span>
              <p className="mt-1 text-sm font-semibold text-slate-800 break-all">
                {me.student.email || '—'}
              </p>
            </div>

            <div className="rounded-2xl border border-slate-100 bg-slate-50/80 p-3.5">
              <span className="text-[11px] font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                <i className="fa-solid fa-phone text-nex-brand" aria-hidden />
                Phone Number
              </span>
              <p className="mt-1 text-sm font-semibold text-slate-800">
                {me.student.phone || 'Not added'}
              </p>
            </div>

            <div className="rounded-2xl border border-slate-100 bg-slate-50/80 p-3.5 flex items-center justify-between gap-2">
              <div className="min-w-0">
                <span className="text-[11px] font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                  <i className="fa-regular fa-id-badge text-nex-brand" aria-hidden />
                  Enrollment ID
                </span>
                <p className="mt-1 text-sm font-bold text-slate-900 truncate">
                  {me.student.enrollment_id || '—'}
                </p>
              </div>
              {me.student.enrollment_id ? (
                <button
                  type="button"
                  onClick={copyEnrollmentId}
                  className="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:border-nex-brand hover:text-nex-brand transition-colors"
                >
                  {copiedId ? 'Copied!' : 'Copy'}
                </button>
              ) : null}
            </div>
          </div>

          {/* Quick Stats */}
          <div className="mt-4 grid grid-cols-3 gap-3 pt-4 border-t border-slate-100 text-center sm:text-left">
            <div className="rounded-xl bg-white px-3 py-2 border border-slate-100">
              <span className="text-[11px] text-slate-500 block">Total Orders</span>
              <strong className="font-display text-lg sm:text-xl font-extrabold text-slate-900">
                {orders.length}
              </strong>
            </div>
            <div className="rounded-xl bg-white px-3 py-2 border border-slate-100">
              <span className="text-[11px] text-slate-500 block">Completed</span>
              <strong className="font-display text-lg sm:text-xl font-extrabold text-emerald-600">
                {paidOrders.length}
              </strong>
            </div>
            <div className="rounded-xl bg-white px-3 py-2 border border-slate-100">
              <span className="text-[11px] text-slate-500 block">Total Invested</span>
              <strong className="font-display text-lg sm:text-xl font-extrabold text-nex-brand tabular-nums">
                {formatINR(totalSpent)}
              </strong>
            </div>
          </div>
        </div>
      </div>

      {/* Orders Section */}
      <div className="rounded-3xl border border-slate-200/90 bg-white/95 p-5 sm:p-7 shadow-sm">
        <div className="flex items-center justify-between gap-3 mb-5">
          <div>
            <h2 className="font-display text-xl font-bold text-slate-900">Recent Orders</h2>
            <p className="text-xs text-slate-500 mt-0.5">Track your course enrollments and download receipts</p>
          </div>
          {orders.length > 0 ? (
            <Link href="/my-orders" className="text-xs sm:text-sm font-semibold text-nex-brand hover:underline shrink-0">
              View All →
            </Link>
          ) : null}
        </div>

        {orders.length === 0 ? (
          <div className="rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 p-8 text-center">
            <p className="font-semibold text-slate-800 text-sm">No enrollments yet</p>
            <p className="text-xs text-slate-500 mt-1">Explore our courses to start learning today.</p>
            <Link href="/courses" className="nex-btn-primary mt-4 inline-flex text-xs font-bold">
              Explore Courses →
            </Link>
          </div>
        ) : (
          <ul className="space-y-3">
            {orders.slice(0, 8).map((o) => (
              <li
                key={o.order_no}
                className="rounded-2xl border border-slate-200/80 bg-white px-4 py-3.5 flex flex-wrap items-center justify-between gap-3 text-sm hover:border-nex-brand/30 transition-colors"
              >
                <div className="min-w-0">
                  <div className="flex items-center gap-2 flex-wrap">
                    <span className="font-bold text-slate-900">#{o.order_no}</span>
                    <span className={`inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase ${statusBadge(o.status)}`}>
                      {o.status}
                    </span>
                  </div>
                  <p className="text-xs text-slate-500 mt-0.5">
                    {o.created_at} · {o.items_count} {o.items_count === 1 ? 'item' : 'items'}
                  </p>
                </div>
                <div className="flex items-center gap-3">
                  <span className="font-bold text-slate-900 tabular-nums">{formatINR(o.amount)}</span>
                  <Link
                    href={`/my-orders/view?order=${encodeURIComponent(o.order_no)}`}
                    className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-nex-brand hover:border-nex-brand hover:bg-white transition-colors"
                  >
                    Details →
                  </Link>
                </div>
              </li>
            ))}
          </ul>
        )}
      </div>

      <AppPortal brandName={brandName} initialApps={initialApps} />
    </section>
  );
}

function AppPortal({ brandName, initialApps }: { brandName: string; initialApps: AppLinks }) {
  const [apps, setApps] = useState<AppLinks>(initialApps);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      try {
        const s = await api.call<SiteSettings>('/site/settings');
        if (cancelled) return;
        const live = socialToAppLinks(s.contact.social);
        setApps(mergeAppLinks(live, initialApps));
      } catch {
        /* keep build-time / SSR snapshot (e.g. API_BASE unset or CORS) */
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [initialApps]);

  // Only render tiles for platforms that the institute has actually
  // configured a download link for in the admin panel
  // (Website Builder → Social). Mobile App Store / Android / Windows can be
  // added or removed anytime — the tile shows up the moment a URL is set.
  const tiles = (
    [
      {
        key: 'android',
        label: 'Android',
        href: apps.android,
        icon: <AndroidIcon />,
        iconBg: 'bg-emerald-50 text-emerald-600',
      },
      {
        key: 'laptop',
        label: 'Windows / Laptop',
        href: apps.laptop,
        icon: <DesktopIcon />,
        iconBg: 'bg-sky-50 text-sky-600',
      },
      {
        key: 'ios',
        label: 'iOS',
        href: apps.ios,
        icon: <AppleIcon />,
        iconBg: 'bg-slate-100 text-slate-800',
      },
    ] as const
  ).filter((t) => Boolean(t.href && t.href.trim()));

  // Nothing configured — hide the whole panel; surfacing empty placeholders
  // would just confuse buyers.
  if (tiles.length === 0) return null;

  return (
    <section
      aria-labelledby="get-the-app-heading"
      className="mt-10 rounded-3xl border border-nex-line/70 bg-white px-5 py-8 text-center shadow-sm sm:px-8 sm:py-10"
    >
      <p className="text-xs font-semibold uppercase tracking-[0.2em] text-nex-muted">
        {brandName.toUpperCase()} ACCESS PORTAL
      </p>
      <h2
        id="get-the-app-heading"
        className="mt-2 font-display text-2xl font-bold text-nex-ink sm:text-3xl md:text-4xl"
      >
        Get the App
      </h2>
      <p className="mx-auto mt-2 max-w-md text-sm text-nex-muted">
        Select your device to download our app and start learning — same login as this site.
      </p>

      <div className="mt-8 flex flex-wrap items-stretch justify-center gap-4 sm:gap-5">
        {tiles.map((t) => (
          <PlatformTile
            key={t.key}
            href={t.href}
            label={t.label}
            icon={t.icon}
            iconBg={t.iconBg}
          />
        ))}
      </div>
    </section>
  );
}

function PlatformTile({
  href,
  label,
  icon,
  iconBg,
}: {
  href: string;
  label: string;
  icon: React.ReactNode;
  iconBg: string;
}) {
  return (
    <a
      href={href}
      target="_blank"
      rel="noopener noreferrer"
      className="group flex w-[7.5rem] flex-col items-center gap-2 rounded-2xl border border-nex-line bg-white px-4 py-5 transition hover:-translate-y-0.5 hover:border-nex-brand/40 hover:shadow-md sm:w-36"
    >
      <span
        className={`grid h-14 w-14 place-items-center rounded-2xl ${iconBg}`}
        aria-hidden="true"
      >
        {icon}
      </span>
      <span className="text-sm font-semibold text-nex-ink group-hover:text-nex-brand">{label}</span>
    </a>
  );
}

function AndroidIcon() {
  return (
    <svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor" aria-hidden>
      <path d="M17.523 15.341a1.069 1.069 0 1 1 .001-2.137 1.069 1.069 0 0 1-.001 2.137Zm-11.046 0a1.069 1.069 0 1 1 .001-2.137 1.069 1.069 0 0 1-.001 2.137Zm11.43-6.193 1.747-3.026a.36.36 0 0 0-.624-.36l-1.769 3.063A11.36 11.36 0 0 0 12 7.99c-1.853 0-3.6.394-5.261 1.834l-1.77-3.063a.36.36 0 0 0-.624.36l1.747 3.026C2.998 11.65.6 14.95 0 18.86h24c-.6-3.91-2.998-7.21-6.093-9.712Z" />
    </svg>
  );
}
function DesktopIcon() {
  return (
    <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" aria-hidden>
      <rect x="3" y="4" width="18" height="12" rx="2" />
      <path d="M2 20h20" />
      <path d="M9 16v4" />
      <path d="M15 16v4" />
    </svg>
  );
}
function AppleIcon() {
  return (
    <svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor" aria-hidden>
      <path d="M16.365 1.43c0 1.14-.39 2.225-1.16 3.08-.844.96-1.99 1.572-3.13 1.42-.13-1.116.42-2.27 1.18-3.143.81-.93 2.16-1.594 3.11-1.357ZM21 17.18c-.583 1.286-.86 1.86-1.61 3-1.06 1.566-2.55 3.51-4.41 3.527-1.65.014-2.075-1.082-4.31-1.07-2.235.014-2.7 1.09-4.348 1.076-1.86-.014-3.27-1.77-4.33-3.336-2.96-4.36-3.27-9.475-1.44-12.197 1.286-1.92 3.32-3.04 5.236-3.04 1.95 0 3.18 1.083 4.79 1.083 1.564 0 2.51-1.084 4.768-1.084 1.71 0 3.522.93 4.81 2.55-4.226 2.31-3.54 8.346.844 9.49Z" />
    </svg>
  );
}

