import Link from 'next/link';
import { decodeHtmlEntities } from '@/lib/htmlEntities';

export interface BlogCardProps {
  slug: string;
  title: string;
  excerpt?: string;
  cover_url?: string;
  category?: string;
  published_at?: string;
}

export function BlogCard({ slug, title, excerpt, cover_url, category, published_at }: BlogCardProps) {
  const cleanTitle = decodeHtmlEntities(title);
  const cleanExcerpt = excerpt ? decodeHtmlEntities(excerpt) : '';
  return (
    <Link
      href={`/blog/${slug}/`}
      className="group nex-card overflow-hidden flex flex-col transition-transform hover:-translate-y-0.5"
    >
      <div className="aspect-[16/9] bg-nex-bg relative overflow-hidden">
        {cover_url ? (
          // eslint-disable-next-line @next/next/no-img-element
          <img src={cover_url} alt={cleanTitle} className="absolute inset-0 w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-500" loading="lazy" decoding="async" />
        ) : (
          <div className="absolute inset-0 grid place-items-center text-nex-muted text-sm">{cleanTitle.slice(0, 28)}</div>
        )}
      </div>
      <div className="p-4 flex-1 flex flex-col">
        <div className="text-xs text-nex-muted flex flex-wrap items-center gap-2">
          {category ? <span className="nex-badge">{decodeHtmlEntities(category)}</span> : null}
          {published_at ? <span>{published_at}</span> : null}
        </div>
        <h3 className="mt-2 font-semibold text-nex-ink leading-tight line-clamp-2 group-hover:text-nex-brand">{cleanTitle}</h3>
        {cleanExcerpt ? <p className="mt-1.5 text-sm text-nex-muted line-clamp-3">{cleanExcerpt}</p> : null}
        <span className="mt-auto pt-3 text-sm font-semibold text-nex-brand">Read more →</span>
      </div>
    </Link>
  );
}
