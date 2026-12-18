import { useState, useEffect } from "react";
import { BrowserRouter as Router, Routes, Route, useLocation } from "react-router-dom";

function ScrollToTop() {
  const { pathname } = useLocation();
  useEffect(() => {
    window.scrollTo({ top: 0, behavior: 'auto' });
  }, [pathname]);
  return null;
}
import { getSiteSettings } from "./services/api";
import TopBar from "./components/TopBar";
import Navbar from "./components/Navbar";
import Footer from "./components/Footer";
import PopupModal from "./components/PopupModal";
import Home from "./pages/Home";
import About from "./pages/About";
import Contact from "./pages/Contact";
import Blogs from "./pages/Blogs";
import BlogDetail from "./pages/BlogDetail";
import TermsConditions from "./pages/TermsConditions";
import PrivacyPolicy from "./pages/PrivacyPolicy";
import RefundPolicy from "./pages/RefundPolicy";

function App() {
  const [siteSettings, setSiteSettings] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    async function loadSettings() {
      try {
        const data = await getSiteSettings();
        if (data) {
          setSiteSettings(data);

          // Update document title dynamically
          if (data.brand?.name) {
            document.title = `${data.brand.name}${data.brand.tagline ? ` · ${data.brand.tagline}` : ''}`;
          }

          // Update favicon dynamically from admin panel
          if (data.brand?.favicon_url || data.brand?.favicon || data.brand?.logo_url) {
            const faviconUrl = data.brand.favicon_url || data.brand.favicon || data.brand.logo_url;
            let link = document.querySelector("link[rel~='icon']");
            if (!link) {
              link = document.createElement('link');
              link.rel = 'icon';
              document.head.appendChild(link);
            }
            link.href = faviconUrl;
          }

          // Update meta description, canonical & OpenGraph tags dynamically for SEO
          const descText = data.seo?.description || data.brand?.tagline || '';
          const setMeta = (attr, key, val) => {
            if (!val) return;
            let el = document.querySelector(`meta[${attr}='${key}']`);
            if (!el) {
              el = document.createElement('meta');
              el.setAttribute(attr, key);
              document.head.appendChild(el);
            }
            el.setAttribute('content', val);
          };
          setMeta('name', 'description', descText);
          setMeta('name', 'keywords', data.seo?.keywords || data.brand?.keywords);
          setMeta('name', 'google-site-verification', data.seo?.google_verification);
          setMeta('property', 'og:type', 'website');
          setMeta('property', 'og:site_name', data.brand?.name);
          setMeta('property', 'og:title', data.brand?.name);
          setMeta('property', 'og:description', descText);
          setMeta('property', 'og:image', data.brand?.og_image_url || data.brand?.logo_url);
          setMeta('name', 'twitter:card', 'summary_large_image');
          setMeta('name', 'twitter:title', data.brand?.name);
          setMeta('name', 'twitter:description', descText);

          // Inject EducationalOrganization JSON-LD for SEO
          if (data.brand?.name && !document.getElementById('org-jsonld')) {
            const ld = document.createElement('script');
            ld.id = 'org-jsonld';
            ld.type = 'application/ld+json';
            ld.text = JSON.stringify({
              '@context': 'https://schema.org',
              '@type': 'EducationalOrganization',
              name: data.brand.name,
              description: descText || undefined,
              logo: data.brand.logo_url || undefined,
              url: window.location.origin,
            });
            document.head.appendChild(ld);
          }

          // Inject theme colors dynamically from Admin Panel settings
          if (data.theme || data.brand) {
            const root = document.documentElement;
            const c = data.theme?.colors || {};
            const primaryColor = c.brand || data.theme?.color_brand || data.theme?.primary_color || '#1d4ed8';
            const accentColor = c.accent || data.theme?.color_accent || data.theme?.accent_color || '#2563eb';
            root.style.setProperty('--color-primary', primaryColor);
            root.style.setProperty('--color-accent', accentColor);
          }

          // Inject custom GA4 / GTM / Meta Pixel if present in marketing settings
          if (data.marketing) {
            const m = data.marketing;
            if (m.ga4_measurement_id && !document.getElementById('ga4-script')) {
              const gaScript = document.createElement('script');
              gaScript.id = 'ga4-script';
              gaScript.async = true;
              gaScript.src = `https://www.googletagmanager.com/gtag/js?id=${m.ga4_measurement_id}`;
              document.head.appendChild(gaScript);

              const gaConfig = document.createElement('script');
              gaConfig.text = `window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag('js', new Date()); gtag('config', '${m.ga4_measurement_id}');`;
              document.head.appendChild(gaConfig);
            }
          }
        }
      } catch (err) {
        console.warn('[App] Failed to load dynamic site settings:', err);
      } finally {
        setLoading(false);
      }
    }
    loadSettings();
  }, []);

  if (loading) {
    return (
      <div className="min-h-screen bg-slate-50/60 flex flex-col" aria-busy="true" aria-label="Loading">
        {/* TopBar & Navbar skeleton */}
        <div className="h-8 bg-slate-200/80 animate-pulse" />
        <div className="bg-white border-b border-slate-200/70">
          <div className="container mx-auto px-4 h-16 flex items-center justify-between gap-4">
            <div className="h-9 w-28 rounded-xl bg-slate-200/80 animate-pulse" />
            <div className="hidden md:flex items-center gap-5">
              <div className="h-4 w-14 rounded-lg bg-slate-200/80 animate-pulse" />
              <div className="h-4 w-16 rounded-lg bg-slate-200/80 animate-pulse" />
              <div className="h-4 w-14 rounded-lg bg-slate-200/80 animate-pulse" />
              <div className="h-9 w-24 rounded-xl bg-slate-200/80 animate-pulse" />
            </div>
            <div className="md:hidden h-9 w-24 rounded-xl bg-slate-200/80 animate-pulse" />
          </div>
        </div>

        {/* Hero banner skeleton */}
        <div className="mx-auto w-full max-w-[1360px] px-3 sm:px-6 pt-4 pb-2">
          <div className="w-full aspect-[16/8] sm:aspect-[16/6] rounded-xl sm:rounded-2xl bg-slate-200/80 animate-pulse" />
        </div>

        {/* Motto & Stats skeleton */}
        <div className="mx-auto w-full max-w-4xl px-4 py-6 space-y-6">
          <div className="h-32 rounded-3xl bg-white border border-slate-200/70 p-6 flex flex-col items-center justify-center gap-3">
            <div className="h-6 w-2/3 rounded-lg bg-slate-200/80 animate-pulse" />
            <div className="h-4 w-1/2 rounded-lg bg-slate-200/70 animate-pulse" />
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
            {[0, 1, 2].map((i) => (
              <div key={i} className="h-20 rounded-2xl bg-white border border-slate-200/70 p-4 flex flex-col items-center justify-center gap-2">
                <div className="h-6 w-16 rounded-lg bg-slate-200/80 animate-pulse" />
                <div className="h-3 w-24 rounded-lg bg-slate-200/70 animate-pulse" />
              </div>
            ))}
          </div>
        </div>

        {/* 4-column Achievers / Gallery skeleton */}
        <div className="mx-auto w-full max-w-6xl px-4 py-4">
          <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
            {[0, 1, 2, 3].map((i) => (
              <div key={i} className="aspect-[4/5] rounded-2xl bg-slate-200/80 animate-pulse" />
            ))}
          </div>
        </div>
      </div>
    );
  }

  const routerBase = (import.meta.env.BASE_URL || '/').replace(/\/+$/, '') || '/';

  return (
    <Router basename={routerBase}>
      <ScrollToTop />
      <div className="flex flex-col min-h-screen bg-slate-50/60 overflow-x-hidden">
        <TopBar contact={siteSettings?.contact} />
        <Navbar
          brand={siteSettings?.brand}
          contact={siteSettings?.contact}
        />
        <main className="flex-grow">
          <Routes>
            <Route path="/" element={<Home siteSettings={siteSettings} />} />
            <Route path="/about" element={<About pages={siteSettings?.pages} />} />
            <Route path="/contact" element={<Contact contact={siteSettings?.contact} pages={siteSettings?.pages} />} />
            <Route path="/blogs" element={<Blogs />} />
            <Route path="/blog/:id" element={<BlogDetail />} />
            <Route path="/terms" element={<TermsConditions pages={siteSettings?.pages} />} />
            <Route path="/privacy" element={<PrivacyPolicy pages={siteSettings?.pages} />} />
            <Route path="/refund" element={<RefundPolicy pages={siteSettings?.pages} />} />
            <Route path="*" element={<Home siteSettings={siteSettings} />} />
          </Routes>
        </main>
        <Footer
          brand={siteSettings?.brand}
          contact={siteSettings?.contact}
          footer={siteSettings?.footer}
          social={siteSettings?.social || siteSettings?.contact?.social}
        />
        <PopupModal popup={siteSettings?.popup} />
      </div>
    </Router>
  );
}

export default App;
