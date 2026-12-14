'use client';

import { useEffect, useRef, useState } from 'react';
import Link from 'next/link';
import Script from 'next/script';
import type { BlogPostDetail } from '@/lib/types';
import { decodeHtmlEntities } from '@/lib/htmlEntities';
import { PrismLoader } from '@/components/PrismLoader';

function fmtDate(iso: string | null) {
  if (!iso) return '';
  try {
    return new Date(iso).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
  } catch {
    return '';
  }
}

function calcReadingTime(html: string) {
  const text = html.replace(/<[^>]*>/g, '');
  const words = text.split(/\s+/).filter(Boolean).length;
  return Math.max(1, Math.round(words / 225));
}

export function BlogPostArticle({ post }: { post: BlogPostDetail }) {
  const [headings, setHeadings] = useState<{ id: string; text: string; level: number }[]>([]);
  const [shareUrl, setShareUrl] = useState('');
  const [copied, setCopied] = useState(false);
  const contentRef = useRef<HTMLDivElement | null>(null);
  const progressRef = useRef<HTMLDivElement | null>(null);

  useEffect(() => {
    if (typeof window !== 'undefined') {
      setShareUrl(window.location.href);
      
      const handleScroll = () => {
        const totalHeight = document.documentElement.scrollHeight - window.innerHeight;
        const progress = totalHeight > 0 ? (window.scrollY / totalHeight) * 100 : 0;
        if (progressRef.current) progressRef.current.style.width = `${progress}%`;
      };
      handleScroll();
      window.addEventListener('scroll', handleScroll, { passive: true });
      return () => window.removeEventListener('scroll', handleScroll);
    }
  }, []);

  useEffect(() => {
    const container = contentRef.current;
    if (!container) return;
    const elements = container.querySelectorAll('h2, h3');
    const list: { id: string; text: string; level: number }[] = [];
    elements.forEach((el, index) => {
      const text = el.textContent || '';
      const id = el.id || `heading-${index}`;
      el.id = id;
      list.push({ id, text, level: parseInt(el.tagName.substring(1)) });
    });
    setHeadings(list);
  }, [post.content_html]);

  const copyToClipboard = () => {
    navigator.clipboard.writeText(shareUrl);
    setCopied(true);
    setTimeout(() => setCopied(false), 2000);
  };

  const readingTime = calcReadingTime(post.content_html || '');
  const basePath = (process.env.NEXT_PUBLIC_BASE_PATH || '').replace(/\/$/, '');
  const cleanTitle = decodeHtmlEntities(post.title);
  const cleanExcerpt = post.excerpt ? decodeHtmlEntities(post.excerpt) : '';

  return (
    <>
      {/* Scroll Progress Bar */}
      <div 
        ref={progressRef}
        className="fixed top-0 left-0 h-1 bg-nex-brand z-50 transition-all duration-75" 
        style={{ width: '0%' }}
      />

      <article className="nex-section py-10 md:py-16">
        <div className="nex-container max-w-[1480px]">
          {/* Breadcrumb Navigation */}
          <nav className="text-sm text-nex-muted mb-6 flex items-center gap-2">
            <Link href="/blog" className="hover:text-nex-brand font-medium transition-colors">
              ← Back to blog
            </Link>
            {post.category ? (
              <span className="flex items-center gap-2">
                <span>·</span>
                <Link href={`/blog?category=${encodeURIComponent(post.category.slug)}`} className="hover:text-nex-brand font-medium transition-colors">
                  {decodeHtmlEntities(post.category.name)}
                </Link>
              </span>
            ) : null}
          </nav>

          {/* Main Grid Layout */}
          <div className="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_300px] xl:grid-cols-[minmax(0,1fr)_340px] gap-8 xl:gap-12 items-start">
            
            {/* Left: Article Body */}
            <div className="min-w-0">
              <h1 className="text-3xl md:text-4xl lg:text-5xl font-extrabold text-nex-ink leading-tight tracking-tight">
                {cleanTitle}
              </h1>

              {/* Author & Meta Details */}
              <div className="mt-6 flex flex-wrap items-center gap-4 py-4 border-y border-nex-line/60">
                <div className="flex items-center gap-2.5">
                  <div className="w-9 h-9 rounded-full bg-nex-brand/10 flex items-center justify-center font-bold text-nex-brand text-sm">
                    <i className="fa-solid fa-pen-nib text-xs" aria-hidden />
                  </div>
                  <div>
                    <p className="text-sm font-semibold text-nex-ink">Editorial Team</p>
                    <p className="text-xs text-nex-muted">{fmtDate(post.published_at)}</p>
                  </div>
                </div>
                <div className="ml-auto flex items-center gap-2 text-xs text-nex-muted">
                  <span>•</span>
                  <span>{readingTime} min read</span>
                  {post.view_count ? (
                    <>
                      <span>•</span>
                      <span>{post.view_count} views</span>
                    </>
                  ) : null}
                </div>
              </div>

              {/* Cover Image */}
              {post.cover_image ? (
                <div className="mt-8 overflow-hidden rounded-2xl bg-nex-bg shadow-sm border border-nex-line/40">
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img src={post.cover_image} alt={cleanTitle} className="w-full h-auto object-cover max-h-[460px]" loading="eager" decoding="async" fetchPriority="high" />
                </div>
              ) : null}

              {/* Excerpt */}
              {cleanExcerpt ? (
                <p className="mt-8 text-lg font-medium text-nex-ink/80 leading-relaxed border-l-4 border-nex-brand/40 pl-4 italic">
                  {cleanExcerpt}
                </p>
              ) : null}

              {/* HTML Content (Vanilla CSS Typography styled via .nex-prose) */}
              <div
                ref={contentRef}
                className="nex-prose nex-blog-content mt-8"
                dangerouslySetInnerHTML={{ __html: post.content_html || '' }}
              />

              {/* Tag / Category filed under */}
              {post.category ? (
                <div className="mt-12 rounded-2xl border border-nex-line/70 bg-nex-bg/30 p-5">
                  <p className="text-xs uppercase tracking-wider text-nex-muted font-bold">Filed under</p>
                  <Link
                    href={`/blog?category=${encodeURIComponent(post.category.slug)}`}
                    className="mt-1.5 inline-flex items-center gap-2 text-base font-semibold text-nex-ink hover:text-nex-brand"
                  >
                    {decodeHtmlEntities(post.category.name)}
                    <span aria-hidden="true">→</span>
                  </Link>
                </div>
              ) : null}
            </div>

            {/* Right Side: Sticky TOC & Social Actions */}
            <div className="lg:sticky lg:top-24 space-y-6">
              
              {/* Dynamic Table of Contents */}
              {headings.length > 0 ? (
                <nav className="nex-card p-5 bg-white border border-nex-line/60">
                  <h3 className="text-sm font-bold uppercase tracking-wider text-nex-ink mb-3">
                    Table of Contents
                  </h3>
                  <ul className="space-y-2.5">
                    {headings.map((h) => (
                      <li 
                        key={h.id} 
                        style={{ paddingLeft: h.level === 3 ? '12px' : '0px' }}
                      >
                        <a 
                          href={`#${h.id}`}
                          className="text-xs leading-relaxed text-nex-muted hover:text-nex-brand transition-colors block font-medium line-clamp-2"
                        >
                          {h.text}
                        </a>
                      </li>
                    ))}
                  </ul>
                </nav>
              ) : null}

              {/* Social Share Card */}
              <div className="nex-card p-5 bg-white border border-nex-line/60 text-center">
                <h3 className="text-sm font-bold uppercase tracking-wider text-nex-ink mb-4">
                  Share this article
                </h3>
                <div className="flex items-center justify-center gap-3">
                  {/* WhatsApp */}
                  <a
                    href={`https://api.whatsapp.com/send?text=${encodeURIComponent(cleanTitle + ' ' + shareUrl)}`}
                    target="_blank"
                    rel="noreferrer"
                    className="w-10 h-10 rounded-full border border-nex-line/70 flex items-center justify-center text-[#25D366] hover:bg-slate-50 transition-colors"
                    title="Share on WhatsApp"
                  >
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
                      <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L0 24l6.335-1.662c1.746.953 3.71 1.455 5.703 1.456h.008c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
                    </svg>
                  </a>
                  {/* Twitter / X */}
                  <a
                    href={`https://twitter.com/intent/tweet?text=${encodeURIComponent(cleanTitle)}&url=${encodeURIComponent(shareUrl)}`}
                    target="_blank"
                    rel="noreferrer"
                    className="w-10 h-10 rounded-full border border-nex-line/70 flex items-center justify-center text-slate-800 hover:bg-slate-50 transition-colors"
                    title="Share on Twitter / X"
                  >
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
                      <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
                    </svg>
                  </a>
                  {/* Facebook */}
                  <a
                    href={`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(shareUrl)}`}
                    target="_blank"
                    rel="noreferrer"
                    className="w-10 h-10 rounded-full border border-nex-line/70 flex items-center justify-center text-[#1877F2] hover:bg-slate-50 transition-colors"
                    title="Share on Facebook"
                  >
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
                      <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
                    </svg>
                  </a>
                  {/* Copy Link */}
                  <button
                    onClick={copyToClipboard}
                    className="w-10 h-10 rounded-full border border-nex-line/70 flex items-center justify-center text-slate-600 hover:bg-slate-50 transition-colors"
                    title="Copy Link"
                  >
                    {copied ? (
                      <span className="text-[10px] font-bold text-nex-brand">Copied</span>
                    ) : (
                      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                        <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" />
                        <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" />
                      </svg>
                    )}
                  </button>
                </div>
              </div>
            </div>

          </div>
        </div>
      </article>

      <link href="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/themes/prism-tomorrow.min.css" rel="stylesheet" />
      <Script src={`${basePath}/nex-blog-runtime.js`} strategy="afterInteractive" />
      <PrismLoader />
    </>
  );
}
