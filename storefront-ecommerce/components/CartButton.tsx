'use client';

import Link from 'next/link';
import { useCart } from '@/lib/cart';

interface Props {
  /** When true, renders icon-only (used in mobile/floating spots). */
  compact?: boolean;
  className?: string;
}

/**
 * Header cart shortcut. Shows a live item-count badge sourced from the same
 * `useCart()` hook the cart page uses, so it updates instantly when the buyer
 * adds or removes a course from anywhere on the storefront.
 */
export function CartButton({ compact = false, className = '' }: Props) {
  const { lines, hydrated } = useCart();
  const count = hydrated ? lines.length : 0;

  return (
    <Link
      href="/cart"
      aria-label={`Cart${count ? ` (${count} item${count === 1 ? '' : 's'})` : ''}`}
      className={[
        'relative inline-flex items-center justify-center rounded-full border border-nex-line text-nex-ink hover:text-nex-brand hover:border-nex-brand transition-colors',
        compact ? 'w-10 h-10' : 'gap-1.5 px-3 py-1.5 text-xs font-semibold',
        className,
      ].join(' ')}
    >
      <CartIcon className={compact ? 'w-5 h-5' : 'w-4 h-4'} />
      {!compact ? <span className="hidden sm:inline">Cart</span> : null}
      {count > 0 ? (
        <span
          className="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-nex-brand text-white text-[10px] font-bold leading-[18px] text-center shadow"
          aria-hidden="true"
        >
          {count > 9 ? '9+' : count}
        </span>
      ) : null}
    </Link>
  );
}

function CartIcon({ className = 'w-4 h-4' }: { className?: string }) {
  return (
    <svg className={className} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
      <path d="M3 4h2l2.4 12.5a2 2 0 0 0 2 1.5h8.2a2 2 0 0 0 2-1.6L21 8H6" strokeLinecap="round" strokeLinejoin="round"/>
      <circle cx="10" cy="20" r="1.5" />
      <circle cx="17" cy="20" r="1.5" />
    </svg>
  );
}
