'use client';

import { useEffect, useState, useCallback } from 'react';
import { CART_STORAGE_KEY, BOOK_DELIVERY_STORAGE_KEY } from './config';
import { trackAddToCart } from './track';

export interface CartLine {
  id: string;             /** stable client-side line id */
  course_id: number;
  course_slug: string;
  name: string;
  image: string;
  base_price: number;
  selections: Record<string, unknown> & {
    mode?: 'live' | 'recorded';
    add_books?: boolean;
    add_validity?: boolean;
    extra_devices?: number;
    book_shipping?: 'self_pickup' | 'home_delivery';
  };
  computed_price: number;
}

interface PersistedCart {
  lines: CartLine[];
}

export function readCart(): CartLine[] {
  if (typeof window === 'undefined') return [];
  try {
    const raw = window.localStorage.getItem(CART_STORAGE_KEY);
    if (!raw) return [];
    const parsed = JSON.parse(raw) as PersistedCart;
    return Array.isArray(parsed.lines) ? parsed.lines : [];
  } catch {
    return [];
  }
}

export function writeCart(lines: CartLine[]): void {
  if (typeof window === 'undefined') return;
  window.localStorage.setItem(CART_STORAGE_KEY, JSON.stringify({ lines }));
  window.dispatchEvent(new Event('nexedu:cart-changed'));
}

export function clearCart(): void {
  if (typeof window === 'undefined') return;
  window.localStorage.removeItem(CART_STORAGE_KEY);
  window.dispatchEvent(new Event('nexedu:cart-changed'));
}

/** Persists book delivery choice for quote/checkout (sessionStorage). */
export function readBookDeliveryPref(): 'self_pickup' | 'home_delivery' {
  if (typeof window === 'undefined') return 'self_pickup';
  try {
    const v = window.sessionStorage.getItem(BOOK_DELIVERY_STORAGE_KEY);
    return v === 'home_delivery' ? 'home_delivery' : 'self_pickup';
  } catch {
    return 'self_pickup';
  }
}

export function writeBookDeliveryPref(mode: 'self_pickup' | 'home_delivery'): void {
  if (typeof window === 'undefined') return;
  try {
    window.sessionStorage.setItem(BOOK_DELIVERY_STORAGE_KEY, mode);
  } catch {
    /* ignore quota / private mode */
  }
}

export function useCart() {
  const [lines, setLines] = useState<CartLine[]>([]);
  const [hydrated, setHydrated] = useState(false);

  useEffect(() => {
    setLines(readCart());
    setHydrated(true);
    const h = () => setLines(readCart());
    window.addEventListener('storage', h);
    window.addEventListener('nexedu:cart-changed', h);
    return () => {
      window.removeEventListener('storage', h);
      window.removeEventListener('nexedu:cart-changed', h);
    };
  }, []);

  const addLine = useCallback((line: CartLine) => {
    const next = [...readCart(), line];
    writeCart(next);
    trackAddToCart({
      id: line.course_id,
      name: line.name,
      price: line.computed_price || line.base_price,
      quantity: 1,
    });
  }, []);
  const removeLine = useCallback((id: string) => {
    writeCart(readCart().filter((l) => l.id !== id));
  }, []);
  const empty = useCallback(() => clearCart(), []);

  return { lines, hydrated, addLine, removeLine, empty };
}

export function quoteSubtotal(lines: CartLine[]): number {
  return lines.reduce((sum, l) => sum + (Number.isFinite(l.computed_price) ? l.computed_price : 0), 0);
}
