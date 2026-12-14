'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import { useSearchParams } from 'next/navigation';
import { api } from '@/lib/api';
import { BlogPostArticle } from '@/components/BlogPostArticle';
import type { BlogPostDetail } from '@/lib/types';
import { ArticleSkeleton } from '@/components/Skeletons';

export function BlogPostViewClient() {
  const searchParams = useSearchParams();
  let slug = searchParams.get('slug')?.trim() || '';
  if (!slug && typeof window !== 'undefined') {
    const pathParts = window.location.pathname.split('/').filter(Boolean);
    const blogIndex = pathParts.indexOf('blog');
    const candidate = blogIndex >= 0 ? pathParts[blogIndex + 1] : '';
    if (candidate && candidate !== 'view' && candidate !== 'post' && candidate !== 'category' && candidate !== 'tag') {
      slug = candidate;
    }
  }
  const [post, setPost] = useState<BlogPostDetail | null>(null);
  const [err, setErr] = useState('');
  const [loading, setLoading] = useState(true);

  // Redirect legacy URLs like /blog/post/?slug=xxx to /blog/xxx/
  useEffect(() => {
    if (slug && typeof window !== 'undefined') {
      const pathname = window.location.pathname;
      if (pathname.includes('/blog/post') || pathname.includes('/blog/view')) {
        const basePath = pathname.slice(0, pathname.indexOf('/blog'));
        window.location.replace(`${basePath}/blog/${encodeURIComponent(slug)}/`);
      }
    }
  }, [slug]);

  useEffect(() => {
    if (!slug) {
      setLoading(false);
      setErr('Missing article link.');
      return;
    }
    let cancelled = false;
    setLoading(true);
    setErr('');
    api
      .call<BlogPostDetail>(`/blog/posts/${encodeURIComponent(slug)}`)
      .then((p) => {
        if (!cancelled) setPost(p);
      })
      .catch((e: unknown) => {
        if (!cancelled) setErr(e instanceof Error ? e.message : 'Could not load this post.');
      })
      .finally(() => {
        if (!cancelled) setLoading(false);
      });
    return () => {
      cancelled = true;
    };
  }, [slug]);

  if (!slug) {
    return (
      <div className="nex-container py-20 text-center">
        <p className="text-nex-muted">No article selected.</p>
        <Link href="/blog" className="nex-btn-primary mt-4 inline-flex">
          Back to blog
        </Link>
      </div>
    );
  }

  if (loading) {
    return <ArticleSkeleton />;
  }

  if (err || !post) {
    return (
      <div className="nex-container py-20 text-center max-w-md mx-auto">
        <p className="text-nex-muted">{err || 'This post could not be found.'}</p>
        <Link href="/blog" className="nex-btn-primary mt-4 inline-flex">
          Back to blog
        </Link>
      </div>
    );
  }

  return <BlogPostArticle post={post} />;
}
