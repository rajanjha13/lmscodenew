import type { ReactElement } from 'react';
import type { SiteSettings } from '@/lib/types';

/* Inline brand-accurate SVGs for the storefront footer / contact widgets.
 *
 * Why inline (not Font Awesome / next/image):
 *   - works even when the CDN is blocked (China, ad-blockers, low signal)
 *   - colorable via `currentColor` so the WB theme accent applies cleanly
 *   - no extra network round-trip on the critical render path
 *
 * Each entry pulls its href from `settings.contact.social.<key>`. The API
 * only includes URLs saved in Website Builder (no legacy DB fallbacks), and
 * this component hides anything that is not a valid `http:` / `https:` URL.
 */

type SocialKey =
  | 'facebook'
  | 'instagram'
  | 'youtube'
  | 'twitter'
  | 'linkedin'
  | 'telegram'
  | 'whatsapp_channel';

interface SocialItem {
  key: SocialKey;
  label: string;
  /** Optional brand color (used when `colored` prop is true). */
  brandColor: string;
  Icon: () => ReactElement;
}

const ITEMS: SocialItem[] = [
  {
    key: 'facebook',
    label: 'Facebook',
    brandColor: '#1877F2',
    Icon: () => (
      <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden focusable="false" fill="currentColor">
        <path d="M22 12.06C22 6.5 17.52 2 12 2S2 6.5 2 12.06c0 5 3.66 9.14 8.44 9.94v-7.03H7.9v-2.91h2.54V9.85c0-2.5 1.49-3.89 3.77-3.89 1.09 0 2.24.2 2.24.2v2.46H15.2c-1.24 0-1.63.77-1.63 1.56v1.88h2.78l-.45 2.91h-2.33V22c4.78-.8 8.43-4.94 8.43-9.94Z" />
      </svg>
    ),
  },
  {
    key: 'instagram',
    label: 'Instagram',
    brandColor: '#E4405F',
    Icon: () => (
      <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden focusable="false" fill="currentColor">
        <path d="M12 2.16c3.2 0 3.58.01 4.85.07 1.17.05 1.8.25 2.23.41.56.22.96.48 1.38.9.42.42.68.82.9 1.38.16.42.36 1.06.41 2.23.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.05 1.17-.25 1.8-.41 2.23-.22.56-.48.96-.9 1.38-.42.42-.82.68-1.38.9-.42.16-1.06.36-2.23.41-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-1.17-.05-1.8-.25-2.23-.41a3.7 3.7 0 0 1-1.38-.9 3.7 3.7 0 0 1-.9-1.38c-.16-.42-.36-1.06-.41-2.23-.06-1.27-.07-1.65-.07-4.85s.01-3.58.07-4.85c.05-1.17.25-1.8.41-2.23.22-.56.48-.96.9-1.38.42-.42.82-.68 1.38-.9.42-.16 1.06-.36 2.23-.41C8.42 2.17 8.8 2.16 12 2.16M12 0C8.74 0 8.33.01 7.05.07 5.78.13 4.91.33 4.15.63a5.86 5.86 0 0 0-2.13 1.39A5.86 5.86 0 0 0 .63 4.15C.33 4.91.13 5.78.07 7.05.01 8.33 0 8.74 0 12s.01 3.67.07 4.95c.06 1.27.26 2.14.56 2.9.31.79.73 1.46 1.39 2.13.67.66 1.34 1.08 2.13 1.39.76.3 1.63.5 2.9.56C8.33 23.99 8.74 24 12 24s3.67-.01 4.95-.07c1.27-.06 2.14-.26 2.9-.56.79-.31 1.46-.73 2.13-1.39.66-.67 1.08-1.34 1.39-2.13.3-.76.5-1.63.56-2.9.06-1.28.07-1.69.07-4.95s-.01-3.67-.07-4.95c-.06-1.27-.26-2.14-.56-2.9a5.86 5.86 0 0 0-1.39-2.13A5.86 5.86 0 0 0 19.85.63C19.09.33 18.22.13 16.95.07 15.67.01 15.26 0 12 0Zm0 5.84a6.16 6.16 0 1 0 0 12.32 6.16 6.16 0 0 0 0-12.32Zm0 10.16a4 4 0 1 1 0-8 4 4 0 0 1 0 8Zm6.4-11.84a1.44 1.44 0 1 0 0 2.88 1.44 1.44 0 0 0 0-2.88Z" />
      </svg>
    ),
  },
  {
    key: 'youtube',
    label: 'YouTube',
    brandColor: '#FF0000',
    Icon: () => (
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden focusable="false" fill="currentColor">
        <path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.6 3.6 12 3.6 12 3.6s-7.6 0-9.4.5A3 3 0 0 0 .5 6.2C0 8 0 12 0 12s0 4 .5 5.8a3 3 0 0 0 2.1 2.1c1.8.5 9.4.5 9.4.5s7.6 0 9.4-.5a3 3 0 0 0 2.1-2.1C24 16 24 12 24 12s0-4-.5-5.8ZM9.6 15.6V8.4l6.3 3.6-6.3 3.6Z" />
      </svg>
    ),
  },
  {
    key: 'twitter',
    label: 'X (Twitter)',
    brandColor: '#000000',
    Icon: () => (
      <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden focusable="false" fill="currentColor">
        <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
      </svg>
    ),
  },
  {
    key: 'linkedin',
    label: 'LinkedIn',
    brandColor: '#0A66C2',
    Icon: () => (
      <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden focusable="false" fill="currentColor">
        <path d="M20.45 20.45h-3.56v-5.57c0-1.33-.02-3.04-1.85-3.04-1.85 0-2.13 1.45-2.13 2.94v5.67H9.36V9h3.41v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.46v6.28ZM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 0 1 0 4.12ZM7.12 20.45H3.56V9h3.56v11.45ZM22.22 0H1.77C.79 0 0 .77 0 1.72v20.56C0 23.23.79 24 1.77 24h20.45c.98 0 1.78-.77 1.78-1.72V1.72C24 .77 23.2 0 22.22 0Z" />
      </svg>
    ),
  },
  {
    key: 'telegram',
    label: 'Telegram',
    brandColor: '#26A5E4',
    Icon: () => (
      <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden focusable="false" fill="currentColor">
        <path d="M9.04 15.32 8.7 20.1c.5 0 .72-.21.97-.47l2.34-2.23 4.86 3.55c.89.49 1.52.23 1.76-.82L21.93 4.6h.01c.27-1.32-.48-1.84-1.36-1.5L1.46 10.5c-1.3.5-1.28 1.23-.22 1.56l4.96 1.55L17.7 6.36c.54-.36 1.04-.16.63.2L9.04 15.33Z" />
      </svg>
    ),
  },
  {
    key: 'whatsapp_channel',
    label: 'WhatsApp',
    brandColor: '#25D366',
    Icon: () => (
      <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden focusable="false" fill="currentColor">
        <path d="M19.05 4.91A10 10 0 0 0 12.04 2C6.5 2 2 6.5 2 12.04c0 1.77.46 3.5 1.34 5.02L2 22l5.07-1.33a10 10 0 0 0 4.96 1.27h.01c5.54 0 10.04-4.5 10.04-10.04a9.95 9.95 0 0 0-3.03-7.04ZM12.04 20.27a8.27 8.27 0 0 1-4.21-1.16l-.3-.18-3.01.79.8-2.94-.2-.31a8.25 8.25 0 0 1 12.86-10.2 8.21 8.21 0 0 1 2.42 5.85c0 4.59-3.74 8.32-8.36 8.32Zm4.55-6.18c-.25-.13-1.48-.73-1.71-.81-.23-.08-.4-.13-.56.13-.17.25-.65.81-.8.98-.15.17-.29.18-.54.06-.25-.13-1.06-.39-2.02-1.24a7.6 7.6 0 0 1-1.4-1.74c-.15-.25-.02-.39.11-.51.11-.11.25-.29.38-.43.13-.15.17-.25.25-.42.08-.17.04-.31-.02-.43-.06-.13-.56-1.36-.77-1.86-.2-.49-.41-.42-.56-.43h-.48a.93.93 0 0 0-.67.31c-.23.25-.88.86-.88 2.1 0 1.24.9 2.43 1.03 2.6.13.17 1.78 2.71 4.31 3.8.6.26 1.07.41 1.43.53.6.19 1.15.16 1.58.1.48-.07 1.48-.6 1.69-1.18.21-.58.21-1.07.15-1.18-.06-.1-.23-.16-.48-.29Z" />
      </svg>
    ),
  },
];

interface Props {
  social: SiteSettings['contact']['social'];
  /** When true, render with brand colors instead of currentColor. */
  colored?: boolean;
  /** Extra wrapper class names. */
  className?: string;
  /** Per-icon class names (button look + hover). */
  itemClassName?: string;
}

function isPublicHttpUrl(s: string): boolean {
  try {
    const u = new URL(s);
    return u.protocol === 'http:' || u.protocol === 'https:';
  } catch {
    return false;
  }
}

export function SocialIcons({
  social,
  colored = false,
  className = '',
  itemClassName = 'inline-flex h-9 w-9 items-center justify-center rounded-full border border-nex-line text-nex-muted transition-colors hover:text-white hover:bg-nex-brand hover:border-nex-brand',
}: Props) {
  const visible = ITEMS.filter((it) => {
    const v = social?.[it.key];
    if (typeof v !== 'string') return false;
    const href = v.trim();
    return href !== '' && isPublicHttpUrl(href);
  });
  if (visible.length === 0) return null;

  return (
    <div className={`flex flex-wrap items-center gap-2 ${className}`}>
      {visible.map(({ key, label, brandColor, Icon }) => {
        const href = (social[key] as string).trim();
        return (
          <a
            key={key}
            href={href}
            target="_blank"
            rel="noopener noreferrer"
            aria-label={label}
            title={label}
            className={itemClassName}
            style={colored ? { color: brandColor } : undefined}
          >
            <Icon />
          </a>
        );
      })}
    </div>
  );
}
