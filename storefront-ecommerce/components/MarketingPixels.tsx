'use client';

/**
 * MarketingPixels — injects every admin-configured analytics & ad pixel.
 *
 * Driven by `SiteSettings.marketing`, edited in the LMS at Admin → Marketing
 * & Pixels. Each section is rendered only when its ID is filled in, so
 * adding/removing a network is purely an admin-panel action — no redeploy.
 */
import { useEffect, useState } from 'react';
import Script from 'next/script';
import type { MarketingSettings } from '@/lib/types';
import { fetchSiteSettingsLive } from '@/lib/livePublicData';

interface Props {
  settings?: MarketingSettings | null;
  /** Where to render — `head` runs before paint, `body` runs at the end. */
  position?: 'head' | 'body';
}

function injectRawHTML(html: string, target: HTMLElement): () => void {
  if (!html) return () => {};

  // We use a temporary div to parse the HTML string into DOM nodes safely
  const div = document.createElement('div');
  div.innerHTML = html;
  
  const addedNodes: Node[] = [];

  // Process all child nodes
  Array.from(div.childNodes).forEach((node) => {
    if (node.nodeName === 'SCRIPT') {
      const originalScript = node as HTMLScriptElement;
      const s = document.createElement('script');
      
      // Copy all attributes
      Array.from(originalScript.attributes).forEach((attr) => {
        s.setAttribute(attr.name, attr.value);
      });
      
      // Copy script content
      s.textContent = originalScript.textContent;
      
      target.appendChild(s);
      addedNodes.push(s);
    } else {
      // For links, metas, styles, comments, etc.
      const clone = node.cloneNode(true);
      target.appendChild(clone);
      addedNodes.push(clone);
    }
  });

  return () => {
    addedNodes.forEach((n) => {
      if (n.parentNode) {
        n.parentNode.removeChild(n);
      }
    });
  };
}

export function MarketingPixels({ settings: initialSettings, position = 'head' }: Props) {
  const [settings, setSettings] = useState<MarketingSettings | null>(initialSettings ?? null);

  useEffect(() => {
    let cancelled = false;
    fetchSiteSettingsLive().then((s) => {
      if (cancelled) return;
      if (s?.marketing) {
        setSettings(s.marketing);
      }
    });
    return () => {
      cancelled = true;
    };
  }, []);

  useEffect(() => {
    if (!settings || !settings.enabled) return;

    if (position === 'head' && settings.custom_head_html) {
      const cleanup = injectRawHTML(settings.custom_head_html, document.head);
      return cleanup;
    }
    
    if (position === 'body' && settings.custom_body_html) {
      const cleanup = injectRawHTML(settings.custom_body_html, document.body);
      return cleanup;
    }
  }, [settings, position]);

  if (!settings || !settings.enabled) return null;

  const m = settings;

  if (position === 'body') {
    return (
      <>
        {/* GTM noscript fallback */}
        {m.gtm_container_id ? (
          <noscript>
            <iframe
              src={`https://www.googletagmanager.com/ns.html?id=${m.gtm_container_id}`}
              height="0"
              width="0"
              style={{ display: 'none', visibility: 'hidden' }}
              title="GTM"
            />
          </noscript>
        ) : null}
        {/* Meta Pixel noscript image fallback */}
        {m.meta_pixel_id ? (
          <noscript>
            <img
              alt=""
              height="1"
              width="1"
              style={{ display: 'none' }}
              src={`https://www.facebook.com/tr?id=${m.meta_pixel_id}&ev=PageView&noscript=1`}
            />
          </noscript>
        ) : null}
      </>
    );
  }

  return (
    <>
      {/* Google Tag Manager */}
      {m.gtm_container_id ? (
        <Script
          id="mk-gtm"
          strategy="afterInteractive"
          dangerouslySetInnerHTML={{
            __html: `(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','${m.gtm_container_id}');`,
          }}
        />
      ) : null}

      {/* Google gtag.js — used for both GA4 and Google Ads */}
      {(m.ga4_measurement_id || m.google_ads_id) ? (
        <>
          <Script
            id="mk-gtag-loader"
            strategy="afterInteractive"
            src={`https://www.googletagmanager.com/gtag/js?id=${m.ga4_measurement_id || m.google_ads_id}`}
          />
          <Script
            id="mk-gtag-init"
            strategy="afterInteractive"
            dangerouslySetInnerHTML={{
              __html: `window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}window.gtag=gtag;gtag('js',new Date());${
                m.ga4_measurement_id ? `gtag('config','${m.ga4_measurement_id}',{send_page_view:true});` : ''
              }${
                m.google_ads_id ? `gtag('config','${m.google_ads_id}'${
                  m.google_remarketing ? `,{allow_enhanced_conversions:true}` : ''
                });` : ''
              }`,
            }}
          />
        </>
      ) : null}

      {/* Meta (Facebook) Pixel */}
      {m.meta_pixel_id ? (
        <Script
          id="mk-meta"
          strategy="afterInteractive"
          dangerouslySetInnerHTML={{
            __html: `!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','${m.meta_pixel_id}');fbq('track','PageView');`,
          }}
        />
      ) : null}

      {/* TikTok Pixel */}
      {m.tiktok_pixel_id ? (
        <Script
          id="mk-tiktok"
          strategy="afterInteractive"
          dangerouslySetInnerHTML={{
            __html: `!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};ttq.load('${m.tiktok_pixel_id}');ttq.page();}(window,document,'ttq');`,
          }}
        />
      ) : null}

      {/* LinkedIn Insight Tag */}
      {m.linkedin_partner_id ? (
        <Script
          id="mk-linkedin"
          strategy="afterInteractive"
          dangerouslySetInnerHTML={{
            __html: `_linkedin_partner_id='${m.linkedin_partner_id}';window._linkedin_data_partner_ids=window._linkedin_data_partner_ids||[];window._linkedin_data_partner_ids.push(_linkedin_partner_id);(function(l){if(!l){window.lintrk=function(a,b){window.lintrk.q.push([a,b])};window.lintrk.q=[]}var s=document.getElementsByTagName('script')[0];var b=document.createElement('script');b.type='text/javascript';b.async=true;b.src='https://snap.licdn.com/li.lms-analytics/insight.min.js';s.parentNode.insertBefore(b,s);})(window.lintrk);`,
          }}
        />
      ) : null}

      {/* Snap Pixel */}
      {m.snap_pixel_id ? (
        <Script
          id="mk-snap"
          strategy="afterInteractive"
          dangerouslySetInnerHTML={{
            __html: `(function(e,t,n){if(e.snaptr)return;var a=e.snaptr=function(){a.handleRequest?a.handleRequest.apply(a,arguments):a.queue.push(arguments)};a.queue=[];var s='script';r=t.createElement(s);r.async=!0;r.src=n;var u=t.getElementsByTagName(s)[0];u.parentNode.insertBefore(r,u);})(window,document,'https://sc-static.net/scevent.min.js');snaptr('init','${m.snap_pixel_id}');snaptr('track','PAGE_VIEW');`,
          }}
        />
      ) : null}

      {/* Pinterest Tag */}
      {m.pinterest_tag_id ? (
        <Script
          id="mk-pinterest"
          strategy="afterInteractive"
          dangerouslySetInnerHTML={{
            __html: `!function(e){if(!window.pintrk){window.pintrk=function(){window.pintrk.queue.push(Array.prototype.slice.call(arguments))};var n=window.pintrk;n.queue=[],n.version='3.0';var t=document.createElement('script');t.async=!0,t.src=e;var r=document.getElementsByTagName('script')[0];r.parentNode.insertBefore(t,r)}}('https://s.pinimg.com/ct/core.js');pintrk('load','${m.pinterest_tag_id}');pintrk('page');`,
          }}
        />
      ) : null}

      {/* X (Twitter) Pixel */}
      {m.twitter_pixel_id ? (
        <Script
          id="mk-twitter"
          strategy="afterInteractive"
          dangerouslySetInnerHTML={{
            __html: `!function(e,t,n,s,u,a){e.twq||(s=e.twq=function(){s.exe?s.exe.apply(s,arguments):s.queue.push(arguments)},s.version='1.1',s.queue=[],u=t.createElement(n),u.async=!0,u.src='https://static.ads-twitter.com/uwt.js',a=t.getElementsByTagName(n)[0],a.parentNode.insertBefore(u,a))}(window,document,'script');twq('config','${m.twitter_pixel_id}');`,
          }}
        />
      ) : null}

      {/* Hotjar */}
      {m.hotjar_id ? (
        <Script
          id="mk-hotjar"
          strategy="afterInteractive"
          dangerouslySetInnerHTML={{
            __html: `(function(h,o,t,j,a,r){h.hj=h.hj||function(){(h.hj.q=h.hj.q||[]).push(arguments)};h._hjSettings={hjid:${m.hotjar_id},hjsv:6};a=o.getElementsByTagName('head')[0];r=o.createElement('script');r.async=1;r.src=t+h._hjSettings.hjid+j+h._hjSettings.hjsv;a.appendChild(r)})(window,document,'https://static.hotjar.com/c/hotjar-',".js?sv=");`,
          }}
        />
      ) : null}

      {/* Microsoft Clarity */}
      {m.clarity_id ? (
        <Script
          id="mk-clarity"
          strategy="afterInteractive"
          dangerouslySetInnerHTML={{
            __html: `(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,'clarity','script','${m.clarity_id}');`,
          }}
        />
      ) : null}
    </>
  );
}
