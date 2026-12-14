import type { Metadata } from 'next';
import { Hero } from '@/components/Hero';
import { CategoryQuickStrip } from '@/components/CategoryQuickStrip';
import { LiveHomeBannersGrid } from '@/components/LiveHomeCourseGrids';
import { AchievementsBar } from '@/components/AchievementsBar';
import { Testimonials } from '@/components/Testimonials';
import { LiveHomeFAQ } from '@/components/LiveHomeFAQ';
import { LiveAchievementsGallery, LiveFeaturedGallery, LiveInstituteGallery } from '@/components/LiveHomeGalleries';
import { GoogleReviews } from '@/components/GoogleReviews';
import { ManualReviews } from '@/components/ManualReviews';
import { HowItWorks } from '@/components/HowItWorks';
import { HomeBlog } from '@/components/HomeBlog';
import { RecentlyViewedRecommendations } from '@/components/RecentlyViewedRecommendations';
import { TeamSection } from '@/components/TeamSection';
import { UnifiedHomeSections } from '@/components/UnifiedHomeSections';
import { getAchievements, getBanners, getBlogPosts, getCategories, getCourses, getSiteSettings, resolveSiteBaseUrl } from '@/lib/fetchers';

export const revalidate = 300;

export const metadata: Metadata = {
  alternates: { canonical: '/' },
};

function jsonLd(value: unknown): string {
  return JSON.stringify(value).replace(/</g, '\\u003c').replace(/>/g, '\\u003e').replace(/&/g, '\\u0026');
}

export default async function HomePage() {
  const [settings, banners, courses, achievements, blogList, categories, siteBase] = await Promise.all([
    getSiteSettings(),
    getBanners(),
    getCourses('per_page=8&sort=newest'),
    getAchievements(),
    getBlogPosts('per_page=3'),
    getCategories(),
    resolveSiteBaseUrl(),
  ]);

  const orgJsonLd = {
    '@context': 'https://schema.org',
    '@type': 'EducationalOrganization',
    name: settings.brand.name,
    ...(siteBase ? { url: siteBase.replace(/\/$/, '') } : {}),
    logo: settings.brand.logo_url || undefined,
    description: settings.brand.tagline,
    address: settings.contact.address ? {
      '@type': 'PostalAddress',
      streetAddress: settings.contact.address,
    } : undefined,
    sameAs: [
      settings.contact.social?.facebook,
      settings.contact.social?.youtube,
      settings.contact.social?.instagram,
      settings.contact.social?.linkedin,
      settings.contact.social?.telegram,
    ].filter(Boolean),
  };

  const websiteJsonLd = siteBase
    ? {
        '@context': 'https://schema.org',
        '@type': 'WebSite',
        name: settings.brand.name,
        url: siteBase.replace(/\/$/, ''),
        potentialAction: {
          '@type': 'SearchAction',
          target: `${siteBase.replace(/\/$/, '')}/courses/?q={search_term_string}`,
          'query-input': 'required name=search_term_string',
        },
      }
    : null;

  /* If the admin has filled in any FAQs, also emit them as FAQPage rich
   * results so they can show up directly in Google. The same array drives
   * the on-page accordion below. */
  const faq = settings.home_copy.faq;
  const faqJsonLd = faq && faq.items.length > 0
    ? {
        '@context': 'https://schema.org',
        '@type': 'FAQPage',
        mainEntity: faq.items.map((it) => ({
          '@type': 'Question',
          name: it.question,
          acceptedAnswer: { '@type': 'Answer', text: it.answer },
        })),
      }
    : null;

  const teamJsonLd = settings.team?.enabled && settings.team.members?.length
    ? {
        '@context': 'https://schema.org',
        '@graph': settings.team.members.map((member) => ({
          '@type': 'Person',
          name: member.name,
          jobTitle: member.role,
          description: member.bio || undefined,
          image: member.image_url || undefined,
          worksFor: { '@type': 'EducationalOrganization', name: settings.brand.name },
          sameAs: [member.linkedin, member.instagram, member.youtube].filter(Boolean),
        })),
      }
    : null;

  return (
    <>
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: jsonLd(orgJsonLd) }} />
      {websiteJsonLd ? (
        <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: jsonLd(websiteJsonLd) }} />
      ) : null}
      {faqJsonLd ? (
        <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: jsonLd(faqJsonLd) }} />
      ) : null}
      {teamJsonLd ? <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: jsonLd(teamJsonLd) }} /> : null}
      <Hero settings={settings} categories={categories} banners={banners} />

      <CategoryQuickStrip categories={categories} />

      <LiveFeaturedGallery initialItems={settings.home_galleries?.featured ?? []} />

      <div data-commerce-only><RecentlyViewedRecommendations /></div>

      <div data-commerce-only><LiveHomeBannersGrid
        title={settings.home_copy.sections?.offers_title || 'Latest offers & featured courses'}
        subtitle={settings.home_copy.sections?.offers_subtitle || ''}
        initialCourses={banners}
        emptyHint={settings.home_copy.sections?.offers_empty || ''}
      /></div>

      <AchievementsBar initialData={achievements} />

      <LiveAchievementsGallery
        initialItems={settings.home_galleries?.achievers ?? []}
        title={settings.home_copy.sections?.achievers_title}
        subtitle={settings.home_copy.sections?.achievers_subtitle}
      />

      <LiveInstituteGallery
        initialItems={settings.home_galleries?.achievements ?? []}
        title={settings.home_copy.sections?.gallery_title}
        subtitle={settings.home_copy.sections?.gallery_subtitle}
      />
      <TeamSection initialTeam={settings.team} />
      <Testimonials initialData={achievements} />
      {/* Google Business Profile reviews — only renders when admin enabled it. */}
      <GoogleReviews block={settings.google_reviews} reviewLink={settings.contact.google_reviews_url} />
      <ManualReviews reviews={settings.manual_reviews} />

      <UnifiedHomeSections initialSettings={settings} />

      {/* Closing-section blog teaser. Hidden automatically when there are
       * no published posts yet, so the homepage stays clean on fresh installs. */}
      <div data-commerce-only><HowItWorks /></div>
      <HomeBlog posts={blogList.items} />

      <LiveHomeFAQ initialFaq={settings.home_copy.faq} />
    </>
  );
}
