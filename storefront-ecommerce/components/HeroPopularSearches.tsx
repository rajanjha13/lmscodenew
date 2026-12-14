'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { fetchSiteSettingsLive } from '@/lib/livePublicData';
import { api } from '@/lib/api';
import { decodeHtmlEntities } from '@/lib/htmlEntities';
import type { Category } from '@/lib/types';

const MAX_HERO_CATEGORIES = 8;

export function HeroPopularSearches({
  initialCategories,
  initialLabel,
}: {
  initialCategories: Category[];
  initialLabel?: string;
}) {
  const [categories, setCategories] = useState(initialCategories.slice(0, MAX_HERO_CATEGORIES));
  const [label, setLabel] = useState(initialLabel || 'Popular searches');

  useEffect(() => {
    let cancelled = false;
    Promise.all([
      api.call<Category[]>('/catalog/categories').catch(() => null),
      fetchSiteSettingsLive(),
    ]).then(([nextCategories, settings]) => {
      if (cancelled) return;
      if (Array.isArray(nextCategories)) {
        setCategories(nextCategories.slice(0, MAX_HERO_CATEGORIES));
      }
      if (settings?.home_copy?.search_label) {
        setLabel(settings.home_copy.search_label);
      }
    });
    return () => {
      cancelled = true;
    };
  }, []);

  if (categories.length === 0) return null;

  return (
    <div className="mt-6">
      <p className="text-xs uppercase tracking-wide text-nex-muted mb-2">{label}</p>
      <ul className="nex-hide-scrollbar -mx-1 flex gap-2 overflow-x-auto px-1 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0">
        {categories.map((category) => (
          <li key={category.id} className="shrink-0">
            <Link
              href={`/courses/?cat=${category.id}`}
              className="inline-flex rounded-full border border-nex-line bg-white px-3 py-1 text-xs font-medium text-nex-ink hover:border-nex-brand hover:text-nex-brand transition-colors"
            >
              {decodeHtmlEntities(category.name)}
            </Link>
          </li>
        ))}
      </ul>
    </div>
  );
}
