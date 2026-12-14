import type { Category, CourseSummary, SiteSettings } from '@/lib/types';
import { HeroButtons } from './HeroButtons';
import { HeroSlider } from './HeroSlider';

interface Props {
  settings: SiteSettings;
  categories: Category[];
  banners?: CourseSummary[];
}

export function Hero({ settings, banners = [] }: Props) {
  const c = settings.home_copy;
  const h1Text = settings.brand.tagline?.trim()
    ? `${settings.brand.name} — ${settings.brand.tagline.trim()}`
    : settings.brand.name;
  return (
    <section className="relative pt-2.5 sm:pt-4 pb-4 sm:pb-6">
      <div className="mx-auto max-w-[1360px] px-3 sm:px-6">
        <h1 className="sr-only">{h1Text}</h1>
        {/* Ultimate CA / SPC style proportional Hero Banner Slider (zero cropping, zero overlay clutter) */}
        <HeroSlider
          heroGallery={settings.home_galleries?.hero ?? []}
          featured={settings.home_galleries?.featured ?? []}
          illustrationUrl={c.illustration_url}
          trustLabel={c.trust_pill.label}
          banners={banners}
        />

        {/* Clean centered CTA buttons below the banner */}
        <div className="mt-4 sm:mt-5 flex justify-center">
          <HeroButtons
            primary={c.cta_primary}
            secondary={c.cta_secondary}
            lmsPortalUrl={settings.storefront.lms_portal_url}
          />
        </div>
      </div>
    </section>
  );
}
