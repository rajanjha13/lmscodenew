import { api } from './api';
import { SITE_URL } from './config';
import type {
  Achievements,
  BlogCategory,
  BlogList,
  BlogPostDetail,
  BlogTag,
  Category,
  CourseDetail,
  CourseSummary,
  LibraryCourseDetail,
  LibraryCourseSummary,
  SiteSettings,
} from './types';

/**
 * Build-time fetchers (used inside server components / generateStaticParams).
 * Each one returns a typed payload or a sensible fallback so the static
 * export continues to build even if the API is briefly unreachable.
 */

export async function getSiteSettings(): Promise<SiteSettings> {
  try {
    return await api.callBuild<SiteSettings>('/site/settings');
  } catch {
    return FALLBACK_SETTINGS;
  }
}

export async function getBanners(): Promise<CourseSummary[]> {
  try {
    return await api.callBuild<CourseSummary[]>('/catalog/banners');
  } catch {
    return [];
  }
}

export async function getCategories(): Promise<Category[]> {
  try {
    return await api.callBuild<Category[]>('/catalog/categories');
  } catch {
    return [];
  }
}

export async function getCourses(qs: string = ''): Promise<{
  items: CourseSummary[];
  meta: { page: number; per_page: number; total: number; total_pages: number };
}> {
  const path = `/catalog/courses${qs ? `?${qs.replace(/^\?/, '')}` : ''}`;
  try {
    return await api.callBuild(path);
  } catch {
    return { items: [], meta: { page: 1, per_page: 0, total: 0, total_pages: 1 } };
  }
}

export async function getCourse(slug: string): Promise<CourseDetail | null> {
  try {
    return await api.callBuild<CourseDetail>(`/catalog/courses/${encodeURIComponent(slug)}`);
  } catch {
    return null;
  }
}

export async function getBlogPosts(qs: string = ''): Promise<BlogList> {
  const path = `/blog/posts${qs ? `?${qs.replace(/^\?/, '')}` : ''}`;
  try {
    return await api.callBuild<BlogList>(path);
  } catch {
    return { items: [], page: 1, per_page: 0, total: 0 };
  }
}

export async function getBlogPost(slug: string): Promise<BlogPostDetail | null> {
  try {
    return await api.callBuild<BlogPostDetail>(`/blog/posts/${encodeURIComponent(slug)}`);
  } catch {
    return null;
  }
}

export async function getBlogCategories(): Promise<BlogCategory[]> {
  try {
    const r = await api.callBuild<{ items: BlogCategory[] }>(`/blog/categories`);
    return Array.isArray(r?.items) ? r.items : [];
  } catch {
    return [];
  }
}

export async function getBlogTags(): Promise<BlogTag[]> {
  try {
    const r = await api.callBuild<{ items: BlogTag[] }>(`/blog/tags`);
    return Array.isArray(r?.items) ? r.items : [];
  } catch {
    return [];
  }
}

export async function getLibraryCourses(): Promise<LibraryCourseSummary[]> {
  try {
    const r = await api.callBuild<{ items: LibraryCourseSummary[] }>('/library/courses');
    return Array.isArray(r?.items) ? r.items : [];
  } catch {
    return [];
  }
}

export async function getLibraryCourse(slug: string): Promise<LibraryCourseDetail | null> {
  try {
    return await api.callBuild<LibraryCourseDetail>(`/library/courses/${encodeURIComponent(slug)}`);
  } catch {
    return null;
  }
}

export async function getAchievements(): Promise<Achievements> {
  try {
    return await api.callBuild<Achievements>('/catalog/achievements');
  } catch {
    return {
      heading: 'What our students say',
      subheading: '',
      stats: [],
      avg_rating: null,
      testimonials: [],
    };
  }
}

/**
 * Canonical public origin for sitemaps, robots, OG URLs, JSON-LD.
 *
 * Order: `NEXT_PUBLIC_SITE_URL` → Website Builder “Public site URL” from API
 * → localhost in development → empty (caller should guard).
 */
export async function resolveSiteBaseUrl(): Promise<string> {
  if (SITE_URL) return SITE_URL;
  try {
    const s = await getSiteSettings();
    const pub = s.storefront?.public_url?.replace(/\/+$/, '').trim();
    if (pub) return pub;
  } catch {
    /* fall through */
  }
  return process.env.NODE_ENV === 'development' ? 'http://localhost:3000' : '';
}

const FALLBACK_SETTINGS: SiteSettings = {
  brand: {
    name: 'Your institute',
    tagline: 'Online and offline learning',
    author: '',
    keywords: '',
    copyright: '',
    logo_url: '',
    minilogo_url: '',
    favicon_url: '',
    loader_url: '',
    enrollment_word: '',
  },
  contact: {
    phone: '',
    email: '',
    address: '',
    whatsapp: '',
    social: {
      facebook: '',
      youtube: '',
      twitter: '',
      instagram: '',
      linkedin: '',
      telegram: '',
      playstore: '',
    },
  },
  storefront: {
    public_url: '',
    currency: 'INR',
    tax_percent: 0,
    order_prefix: '',
    pickup_location: '',
    invoice: {
      business_name: '',
      address: '',
      gstin: '',
    },
  },
  home_copy: {
    badge: '',
    headline_main: '',
    headline_accent: '',
    search_label: 'Popular searches',
    search_terms: [],
    cta_primary: { label: 'Explore courses', href: '/courses' },
    cta_secondary: { label: 'Free resources', href: '/free-books' },
    trust_pill: { rating: 0, label: '' },
    sections: {
      offers_title: 'Featured courses',
      offers_subtitle: '',
      offers_empty: '',
      catalog_title: 'Browse the catalog',
      catalog_subtitle: '',
    },
  },
  super_profile: {
    enabled: false,
    show_in_nav: false,
    nav_label: 'Super Profile',
    page_title: '',
    href: '/super-profile',
    legacy_href: '/super-profile-nex-edu-classes',
    hero: { title: '', subtitle: '', image_url: '' },
    footer_note: '',
    links: [],
  },
};
