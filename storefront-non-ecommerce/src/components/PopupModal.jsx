import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { X } from 'lucide-react';

const STORAGE_KEY = 'nex_std_popup_dismissed_v1';

const PopupModal = ({ popup }) => {
  const [open, setOpen] = useState(false);

  useEffect(() => {
    if (!popup?.enabled) {
      setOpen(false);
      return;
    }
    const hasContent = Boolean(popup.image_url || popup.title?.trim() || popup.body?.trim());
    if (!hasContent) return;

    if (popup.once_per_session) {
      try {
        if (window.sessionStorage.getItem(STORAGE_KEY) === '1') return;
      } catch {
        /* ignore */
      }
    }
    const t = window.setTimeout(() => setOpen(true), 600);
    return () => window.clearTimeout(t);
  }, [popup]);

  const close = () => {
    setOpen(false);
    if (popup?.once_per_session) {
      try {
        window.sessionStorage.setItem(STORAGE_KEY, '1');
      } catch {
        /* ignore */
      }
    }
  };

  useEffect(() => {
    if (!open) return;
    const onKey = (e) => {
      if (e.key === 'Escape') close();
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  });

  if (!open || !popup?.enabled) return null;

  const ctaHref = (popup.cta_href || '').trim();
  const ctaLabel = (popup.cta_label || '').trim();
  const isExternal = /^https?:\/\//i.test(ctaHref);

  return (
    <div
      className="fixed inset-0 z-[90] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
      role="dialog"
      aria-modal="true"
      aria-label={popup.title || 'Announcement'}
      onClick={close}
    >
      <div
        className="relative w-full max-w-md overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl"
        onClick={(e) => e.stopPropagation()}
      >
        <button
          type="button"
          onClick={close}
          aria-label="Close popup"
          className="absolute right-3 top-3 z-20 grid h-8 w-8 place-items-center rounded-full bg-slate-900/75 text-white shadow-md hover:bg-slate-900"
        >
          <X size={16} />
        </button>

        {popup.image_url ? (
          <img
            src={popup.image_url}
            alt={popup.title || 'Announcement'}
            className="block w-full h-auto max-h-72 object-cover"
          />
        ) : null}

        {(popup.title || popup.body || (ctaLabel && ctaHref)) ? (
          <div className="p-5 sm:p-6 text-center space-y-3">
            {popup.title ? (
              <h2 className="text-xl font-extrabold text-slate-900 leading-snug">{popup.title}</h2>
            ) : null}
            {popup.body ? (
              <p className="text-sm text-slate-600 leading-relaxed whitespace-pre-line">{popup.body}</p>
            ) : null}
            {ctaLabel && ctaHref ? (
              <div className="pt-1">
                {isExternal ? (
                  <a
                    href={ctaHref}
                    target="_blank"
                    rel="noopener noreferrer"
                    onClick={close}
                    className="inline-flex items-center justify-center rounded-xl bg-blue-600 px-6 py-2.5 text-sm font-bold text-white shadow-md hover:bg-blue-700"
                  >
                    {ctaLabel} →
                  </a>
                ) : (
                  <Link
                    to={ctaHref}
                    onClick={close}
                    className="inline-flex items-center justify-center rounded-xl bg-blue-600 px-6 py-2.5 text-sm font-bold text-white shadow-md hover:bg-blue-700"
                  >
                    {ctaLabel} →
                  </Link>
                )}
              </div>
            ) : null}
          </div>
        ) : null}
      </div>
    </div>
  );
};

export default PopupModal;
