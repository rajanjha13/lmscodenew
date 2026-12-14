'use client';

import { useEffect } from 'react';
import { trackViewItem } from '@/lib/track';
import { pushRecentViewedId } from '@/lib/recentViewed';

interface Props {
  id: number;
  name: string;
  price: number;
  category?: string;
  currency?: string;
}

/**
 * Client-only side-effect component that fires a single `view_item` /
 * `ViewContent` event when a course detail page mounts. Drop into a server
 * component to attach pixel tracking without converting the parent to a
 * client component.
 */
export function TrackViewItem({ id, name, price, category, currency }: Props) {
  useEffect(() => {
    trackViewItem({ id, name, price, category }, currency);
    pushRecentViewedId(id);
  }, [id, name, price, category, currency]);
  return null;
}
