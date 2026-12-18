/**
 * Shared types for the storefront.
 *
 * These mirror the JSON envelopes returned by /api/v1/* endpoints.
 * Keep in sync with the PHP controllers in
 * `D:\lms web app nex edu\application\controllers\api\v1\*.php`.
 */

export type ApiOk<T> = { ok: true; data: T; meta?: Record<string, unknown> };
export type ApiErr = { ok: false; error: { code: string; message: string } };
export type ApiResp<T> = ApiOk<T> | ApiErr;

export interface ThemeColors {
  brand: string;
  brand_hover: string;
  brand_grad_to: string;
  brand_glow: string;
  accent: string;
  dark_bg: string;
  dark_surface: string;
  dark_border: string;
  dark_text: string;
  dark_muted: string;
  light_bg: string;
  light_surface: string;
  light_border: string;
  light_text: string;
  light_muted: string;
  star: string;
}

export interface ThemeFonts {
  body: string;
  heading: string;
  footer: string;
  footer_heading: string;
}

export interface FooterLink {
  label: string;
  href: string;
}

export interface PopupConfig {
  enabled: boolean;
  once_per_session: boolean;
  image_url?: string;
  title?: string;
  body?: string;
  cta_label?: string;
  cta_href?: string;
}

export interface SiteSettings {
  brand: {
    name: string;
    tagline: string;
    wordmark_main?: string;
    wordmark_accent?: string;
    author: string;
    keywords: string;
    copyright: string;
    logo_url: string;
    minilogo_url: string;
    favicon_url: string;
    loader_url: string;
    og_image_url?: string;
    enrollment_word: string;
  };
  theme?: {
    colors: ThemeColors;
    fonts: ThemeFonts;
  };
  contact: {
    phone: string;
    email: string;
    address: string;
    map_url?: string;
    google_reviews_url?: string;
    whatsapp: string;
    hours?: string;
    social: {
      facebook: string;
      youtube: string;
      twitter: string;
      instagram: string;
      linkedin: string;
      telegram: string;
      playstore: string;
      whatsapp_channel?: string;
      appstore?: string;
      laptop_app?: string;
    };
  };
  storefront: {
    mode?: 'standard' | 'commerce';
    capabilities?: {
      catalog: boolean;
      checkout: boolean;
      product_feed: boolean;
      filters: {
        search: boolean;
        category: boolean;
        subcategory: boolean;
        price: boolean;
        sort: boolean;
      };
      basic_site: {
        enquiry: boolean;
        student_login: boolean;
      };
    };
    public_url: string;
    /** Where signed-in students continue learning (live classes, recordings,
     *  mock tests). Defaults to the LMS install backing this storefront. */
    lms_portal_url?: string;
    currency: string;
    tax_percent: number;
    order_prefix: string;
    pickup_location: string;
    /** Delivery / shipping configuration for hard-copy items (books,
     *  merchandise). Drives the "Delivery method" picker on the checkout
     *  page. All fields optional so older builds keep compiling. */
    shipping?: {
      home_delivery_enabled: boolean;
      home_delivery_charge: number;
      free_above: number;
      label: string;
    };
    invoice: { business_name: string; address: string; gstin: string };
  };
  home_copy: {
    badge: string;
    headline_main: string;
    headline_accent: string;
    search_label?: string;
    search_prefix?: string;
    search_terms: string[];
    cta_primary: { enabled?: boolean; label: string; href: string };
    cta_secondary: { enabled?: boolean; label: string; href: string };
    trust_pill: { rating: number; label: string };
    illustration_url?: string;
    /** Section copy for the home page. Edited from Website Builder → Home. */
    sections?: {
      offers_title: string;
      offers_subtitle: string;
      offers_empty: string;
      catalog_title: string;
      catalog_subtitle: string;
      achievers_title?: string;
      achievers_subtitle?: string;
      gallery_title?: string;
      gallery_subtitle?: string;
    };
    benefits?: {
      enabled: boolean;
      heading: string;
      items: { title: string; icon_url: string }[];
    };
    about?: {
      enabled: boolean;
      heading: string;
      body: string;
      image_url: string;
    };
    contact_section?: {
      enabled: boolean;
      heading: string;
      subheading: string;
      image_url: string;
    };
    /** Optional — Frequently Asked Questions block on the home page.
     *  Edited from Admin → Website Builder → FAQ. */
    faq?: {
      heading: string;
      subheading: string;
      items: { question: string; answer: string }[];
    };
  };
  footer?: {
    about: string;
    col2_title: string;
    col2_links: FooterLink[];
    col3_title: string;
    col3_links: FooterLink[];
    copyright: string;
  };
  seo?: {
    title_template: string;
    description: string;
    keywords: string;
    google_verification?: string;
  };
  features?: {
    show_blog: boolean;
    show_books: boolean;
    show_app_cta: boolean;
  };
  /** Admin-curated image rows on the storefront home page. Edited at
   *  Admin → Home Gallery in the LMS. */
  home_galleries?: {
    hero?: GalleryItem[];
    featured: GalleryItem[];
    achievements: GalleryItem[];
    achievers?: GalleryItem[];
  };
  popup?: PopupConfig;
  /** Cached Google Business Profile reviews (fetched server-side from the
   *  Places API; the API key never leaves the LMS). */
  google_reviews?: GoogleReviewsBlock;
  /** Up to three admin-curated reviews, useful before a Google widget is connected. */
  manual_reviews?: ManualReview[];
  /** Runtime-managed teachers, founders and mentors shown on the home page. */
  team?: TeamBlock;
  /** Admin-managed marketing pixel and ad-network IDs. The CAPI access
   *  token, test event code and other server-only secrets live in the LMS
   *  and are never sent here. */
  marketing?: MarketingSettings;
  /** Curated link hub at /super-profile (Website Builder → Super Profile). */
  super_profile?: SuperProfileBlock;
  /** Dedicated editable page contents (About Us, Contact, Privacy, Terms, Refund). */
  pages?: {
    about?: {
      badge?: string;
      heading?: string;
      title?: string;
      subheading?: string;
      story_heading?: string;
      content?: string;
      image_url?: string;
    };
    mission?: { title?: string; content?: string };
    vision?: { title?: string; content?: string };
    contact?: {
      badge?: string;
      heading?: string;
      subheading?: string;
      hours?: string;
      visit_heading?: string;
    };
    privacy?: { title?: string; updated?: string; content?: string };
    terms?: { title?: string; updated?: string; content?: string };
    refund?: { title?: string; updated?: string; content?: string };
  };
}

export interface TeamMember {
  name: string;
  role: string;
  bio: string;
  image_url: string;
  linkedin?: string;
  instagram?: string;
  youtube?: string;
}

export interface TeamBlock {
  enabled: boolean;
  heading: string;
  subheading: string;
  members: TeamMember[];
}

export interface SuperProfileLink {
  label: string;
  href: string;
  icon: string;
  description: string;
  accent: string;
}

export interface SuperProfileMetric {
  value: string;
  label: string;
  icon: string;
  accent: string;
}

export interface SuperProfileFeature {
  value: string;
  label: string;
  icon: string;
  accent: string;
}

export interface SuperProfileBlock {
  enabled: boolean;
  show_in_nav: boolean;
  nav_label: string;
  page_title: string;
  href: string;
  legacy_href: string;
  /** `hub` = centred link-in-bio; `promo` = classic split hero + light grid */
  layout?: 'hub' | 'promo';
  handle?: string;
  bio_line?: string;
  metrics?: SuperProfileMetric[];
  feature?: SuperProfileFeature | null;
  footer_badge?: string;
  allow_light_mode?: boolean;
  theme_default?: 'dark' | 'light';
  hero: {
    title: string;
    subtitle: string;
    image_url: string;
  };
  footer_note: string;
  links: SuperProfileLink[];
}

export interface MarketingSettings {
  enabled: boolean;
  ga4_measurement_id: string;
  gtm_container_id: string;
  google_ads_id: string;
  google_ads_purchase_label: string;
  google_remarketing: boolean;
  meta_pixel_id: string;
  tiktok_pixel_id: string;
  linkedin_partner_id: string;
  snap_pixel_id: string;
  pinterest_tag_id: string;
  twitter_pixel_id: string;
  hotjar_id: string;
  clarity_id: string;
  custom_head_html: string;
  custom_body_html: string;
}

export interface GoogleReview {
  author_name: string;
  author_url: string;
  profile_photo_url: string;
  rating: number;
  text: string;
  relative_time: string;
  time_iso: string;
}

export interface GoogleReviewsBlock {
  enabled: boolean;
  heading: string;
  subheading: string;
  featurable_widget_id?: string;
  rating: number;
  total: number;
  place_url: string;
  place_name: string;
  reviews: GoogleReview[];
  cached_at: string;
}

export interface ManualReview {
  name: string;
  role: string;
  rating: number;
  text: string;
}

export interface GalleryItem {
  id: number;
  title: string;
  caption: string;
  image: string;
  image_url: string;
  link_url: string;
  sort_order: number;
}

export interface CourseSummary {
  id: number;
  name: string;
  slug: string;
  href: string;
  image: string;
  short: string;
  mrp: number | null;
  price: number | null;
  discount_pct: number;
  badges: string[];
  /** Present on catalog list responses when the course has a category. */
  category?: { id: number; name?: string } | null;
  subcategory?: { id: number; name?: string } | null;
  /** When set, a flat per-enrollment fee added at checkout (e.g. gateway fee). */
  convenience_fee?: number;
  /** When true, online checkout is disabled and the CTA redirects to contact_url. */
  is_contact_only?: boolean;
  contact_url?: string;
  contact_button_label?: string;
}

/** Paginated envelope from `GET /catalog/courses`. */
export interface CatalogCoursesResult {
  items: CourseSummary[];
  meta: { page: number; per_page: number; total: number; total_pages: number };
}

export type AddonType = 'mode' | 'book' | 'validity' | 'device';

export interface AddonRow {
  id: number;
  type: AddonType;
  sku: string;
  label: string;
  price: number;
  quantity: number;
  meta: Record<string, unknown> | null;
}

/**
 * Modern dynamic add-on group authored from the new admin course editor.
 * Each group is a "question" the buyer answers; each option carries its own
 * price delta. The frontend renders single-choice groups as radios/dropdowns
 * and multi-choice groups as checkboxes, then live-recomputes the cart price.
 */
export type AddonGroupType = 'single' | 'multi';

export interface AddonOption {
  id: string;
  label: string;
  price_delta: number;
  sku: string;
  default_selected: 0 | 1 | boolean;
  sort_order: number;
}

export interface AddonGroup {
  id: string;
  label: string;
  help: string;
  type: AddonGroupType;
  required: 0 | 1 | boolean;
  sort_order: number;
  options: AddonOption[];
  /** If set, this group is shown only when the given option is selected in an earlier single-choice group. */
  depends_on_group_id?: string;
  depends_on_option_id?: string;
}

export interface CourseVariant {
  id: number;
  title: string;
  price: number;
  discount: number;
  enroll_batch_ids: number[];
}

export interface ProductMedia {
  id: string | number;
  type: 'image' | 'youtube';
  url: string;
  thumbnail_url?: string;
}

export interface CourseDetail extends CourseSummary {
  /** Optional canonical YouTube URL for the product's public promo video. */
  promo_video_url?: string;
  /** Ordered product gallery (legacy cover/video remain available as fallbacks). */
  media?: ProductMedia[];
  long_description: string;
  description: string;
  class_size: string;
  time_duration: string;
  course_duration: string;
  /** `digital` = online-only (no physical fulfilment). `shippable` may include hard-copy books. */
  fulfillment_type?: 'digital' | 'shippable';
  /** When true with hard-copy home delivery, checkout collects a shipping address. */
  requires_delivery_address?: boolean;
  category: { id: number; name: string } | null;
  subcategory: { id: number; name: string } | null;
  seo: { title: string; description: string; keywords: string };
  /** Legacy boolean flag-derived options. Kept for backwards compatibility. */
  options: {
    modes: { live: boolean; recorded: boolean };
    mode_prices: { live: number; recorded: number };
    books: { enabled: boolean; price: number; shipping_modes: string[] };
    validity: { enabled: boolean; price: number; days: number; label: string };
    devices: { enabled: boolean; price: number; max: number };
  };
  addons: AddonRow[];
  /** New custom add-on system — checkbox / dropdown groups authored in admin. */
  addon_groups?: AddonGroup[];
  variants?: CourseVariant[];
  highlights?: string[];
  curriculum?: { title: string; items: string[] }[];
  instructor?: { name: string; bio: string; photo: string };
  meta_extra?: { language: string; level: string };
}

export interface Category {
  id: number;
  name: string;
  subcategories: { id: number; name: string }[];
}

export interface Achievements {
  heading: string;
  subheading: string;
  stats: { label: string; value: number }[];
  /** Optional 4th tile (e.g. "4.9★ Average Rating"). null/missing = hide. */
  avg_rating?: { value: number; label: string } | null;
  testimonials: { name: string; role: string; message: string; image: string }[];
}

export interface Student {
  id: number;
  name: string;
  email: string;
  phone: string;
  enrollment_id: string;
  avatar_url?: string;
}

export interface AuthResp {
  token: string;
  student: Student;
}

export interface BlogCategory {
  id: number;
  name: string;
  slug: string;
  description?: string | null;
  post_count?: number;
}

export interface BlogTag {
  id: number;
  name: string;
  slug: string;
  post_count?: number;
}

export interface BlogPostSummary {
  id: number;
  title: string;
  slug: string;
  excerpt: string;
  cover_image: string | null;
  published_at: string | null;
  view_count: number;
  category: { id: number; name: string; slug: string } | null;
}

export interface BlogPostDetail extends BlogPostSummary {
  content_html: string;
  tags: BlogTag[];
  seo: { title: string; description: string; keywords: string };
}

export interface BlogList {
  items: BlogPostSummary[];
  page: number;
  per_page: number;
  total: number;
}

export interface LibraryCourseSummary {
  id: number;
  name: string;
  slug: string;
  description: string;
  icon: string;
  accent_color: string;
  cover_image: string;
  section_count: number;
  resource_count: number;
}

export interface LibraryResource {
  id: number;
  title: string;
  tag: string;
  url: string;
  tooltip?: string;
}

export interface LibrarySection {
  id: number;
  label: string;
  short_label: string;
  slug: string;
  description?: string;
  resources: LibraryResource[];
}

export interface LibraryCourseDetail extends LibraryCourseSummary {
  meta_title: string;
  meta_description: string;
  dashboard_title: string;
  dashboard_subtitle: string;
  footer_note: string;
  sections: LibrarySection[];
}
