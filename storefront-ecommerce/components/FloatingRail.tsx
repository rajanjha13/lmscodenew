import type { SiteSettings } from '@/lib/types';

interface Props { settings: SiteSettings }

export function FloatingRail({ settings }: Props) {
  const wa = settings.contact.whatsapp || settings.contact.phone;
  const phone = settings.contact.phone;
  if (!wa && !phone) return null;
  return (
    <div className="fixed right-3 bottom-3 sm:right-4 sm:bottom-4 z-40 flex flex-col items-end gap-2">
      {wa ? (
        <a
          href={`https://wa.me/${wa.replace(/[^0-9]/g, '')}`}
          target="_blank"
          rel="noopener noreferrer"
          aria-label="Chat on WhatsApp"
          title="Chat on WhatsApp"
          className="group inline-flex items-center gap-2 h-11 sm:h-12 px-3 sm:px-3.5 rounded-full bg-[#25D366] text-white shadow-lg hover:scale-105 transition-all"
        >
          <svg viewBox="0 0 24 24" className="w-5 h-5 sm:w-6 sm:h-6 fill-current shrink-0">
            <path d="M20.52 3.48A11.93 11.93 0 0 0 12.05 0C5.5 0 .19 5.31.19 11.86c0 2.09.55 4.14 1.6 5.94L0 24l6.34-1.66a11.83 11.83 0 0 0 5.7 1.46h.01c6.55 0 11.86-5.31 11.86-11.86 0-3.17-1.23-6.16-3.39-8.46Zm-8.47 18.2h-.01a9.84 9.84 0 0 1-5.02-1.37l-.36-.21-3.76.99 1-3.66-.23-.38a9.83 9.83 0 0 1-1.51-5.18c0-5.43 4.42-9.86 9.86-9.86 2.63 0 5.1 1.03 6.96 2.89a9.78 9.78 0 0 1 2.89 6.97c0 5.43-4.42 9.81-9.82 9.81Zm5.39-7.36c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.66.15-.2.3-.76.97-.93 1.17-.17.2-.34.22-.64.07-.3-.15-1.27-.47-2.43-1.5-.9-.8-1.5-1.79-1.67-2.09-.17-.3-.02-.46.13-.6.14-.13.3-.34.45-.51.15-.17.2-.3.3-.49.1-.2.05-.37-.02-.52-.07-.15-.66-1.6-.91-2.19-.24-.58-.49-.5-.66-.51-.17-.01-.36-.01-.56-.01-.2 0-.51.07-.78.37-.27.3-1.02 1-1.02 2.43 0 1.43 1.05 2.81 1.2 3.01.15.2 2.07 3.16 5.02 4.43.7.3 1.25.48 1.68.61.7.22 1.34.19 1.85.12.56-.08 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35Z"/>
          </svg>
          <span className="hidden lg:inline text-xs font-bold pr-1">WhatsApp</span>
        </a>
      ) : null}
      {phone ? (
        <a
          href={`tel:${phone}`}
          aria-label="Call us"
          title="Call us"
          className="w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-nex-brand text-white flex items-center justify-center shadow-lg hover:scale-105 transition-transform"
        >
          <svg viewBox="0 0 24 24" className="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" strokeWidth="1.8">
            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.86 19.86 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.86 19.86 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92Z" strokeLinecap="round" strokeLinejoin="round"/>
          </svg>
        </a>
      ) : null}
    </div>
  );
}
