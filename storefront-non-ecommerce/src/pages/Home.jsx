import BannerCarousel from '../components/BannerCarousel';
import QuoteSection from '../components/QuoteSection';
import StatsBar from '../components/StatsBar';
import OurAchievers from '../components/OurAchievers';
import InstituteGallery from '../components/InstituteGallery';
import KeyFeatures from '../components/KeyFeatures';
import InstituteInfo from '../components/InstituteInfo';
import ContactForm from '../components/ContactForm';
import FAQ from '../components/FAQ';
import WhatsAppButton from '../components/WhatsAppButton';
import GoogleReviewsLink from '../components/GoogleReviewsLink';
import ManualReviews from '../components/ManualReviews';
import GoogleReviews from '../components/GoogleReviews';

const Home = ({ siteSettings }) => {
  if (!siteSettings) {
    return (
      <div className="w-full space-y-6 animate-pulse p-4 md:p-8">
        <div className="w-full h-64 md:h-96 bg-gray-200 rounded-2xl"></div>
        <div className="w-3/4 h-8 bg-gray-200 rounded mx-auto mt-6"></div>
        <div className="w-1/2 h-4 bg-gray-200 rounded mx-auto mt-2"></div>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mt-8">
          <div className="h-40 bg-gray-200 rounded-xl"></div>
          <div className="h-40 bg-gray-200 rounded-xl"></div>
          <div className="h-40 bg-gray-200 rounded-xl"></div>
        </div>
      </div>
    );
  }

  const heroBanners = siteSettings?.home_galleries?.hero?.length
    ? siteSettings.home_galleries.hero
    : siteSettings?.home_galleries?.featured;
  const quoteData = siteSettings?.quote || {
    title: 'Empowering Excellence, Shaping Futures',
    description: siteSettings?.brand?.tagline || '',
  };
  const achieversData = siteSettings?.home_galleries?.achievers || [];
  const galleryData = siteSettings?.home_galleries?.achievements || [];
  const sections = siteSettings?.home_copy?.sections || {};
  const faqData = siteSettings?.home_copy?.faq;
  const googleReviewsUrl = siteSettings?.contact?.google_reviews_url;

  return (
    <div className="divide-y divide-slate-200/50">
      <BannerCarousel banners={heroBanners} />
      <QuoteSection quote={quoteData} brandName={siteSettings?.brand?.name} />
      <StatsBar achievements={siteSettings?.home_copy?.achievements} />
      <OurAchievers
        achievers={achieversData}
        heading={sections.achievers_title}
        subheading={sections.achievers_subtitle}
      />
      <InstituteGallery
        items={galleryData}
        heading={sections.gallery_title}
        subheading={sections.gallery_subtitle}
      />
      <KeyFeatures />
      <GoogleReviews config={siteSettings?.google_reviews} fallbackUrl={googleReviewsUrl} />
      <ManualReviews reviews={siteSettings?.manual_reviews} />
      <GoogleReviewsLink url={googleReviewsUrl} />
      <InstituteInfo
        brand={siteSettings?.brand}
        pages={siteSettings?.pages}
        aboutCopy={siteSettings?.home_copy?.about}
      />
      <ContactForm />
      <FAQ faq={faqData} />
      <WhatsAppButton contact={siteSettings?.contact} />
    </div>
  );
};

export default Home;
