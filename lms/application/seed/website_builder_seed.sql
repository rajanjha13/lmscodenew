-- =====================================================================
--  Website Builder defaults — captured from nexedu.org (DESIGN_SPEC.md)
--  Pre-fills the Website Builder so the storefront ships with the real
--  Nex EDU brand on day one. Safe to re-run: each row is INSERTed only
--  if the key doesn't already exist (preserves admin customizations).
--
--  Apply via phpMyAdmin → Import, or via mysql CLI:
--    mysql -u root -p your_db < website_builder_seed.sql
--
--  Equivalent one-click action: in the LMS admin, open
--    Sidebar → Website Builder → "Seed brand defaults"
-- =====================================================================

INSERT INTO `general_settings` (`key_text`, `velue_text`)
SELECT * FROM (
  SELECT 'wb_brand_name'                AS k, 'NEX Edu Classes' AS v UNION ALL
  SELECT 'wb_brand_tagline',             'One-Stop Destination For Commerce Students' UNION ALL
  SELECT 'wb_brand_wordmark_main',       'NEX Edu' UNION ALL
  SELECT 'wb_brand_wordmark_accent',     'Classes' UNION ALL

  -- Colors (verbatim from DESIGN_SPEC.md)
  SELECT 'wb_color_brand',               '#FACC15' UNION ALL
  SELECT 'wb_color_brand_hover',         '#FDE047' UNION ALL
  SELECT 'wb_color_brand_grad_to',       '#F59E0B' UNION ALL
  SELECT 'wb_color_brand_glow',          'rgba(250,204,21,0.4)' UNION ALL
  SELECT 'wb_color_accent',              '#34D399' UNION ALL
  SELECT 'wb_color_dark_bg',             '#030712' UNION ALL
  SELECT 'wb_color_dark_surface',        'rgba(255,255,255,0.03)' UNION ALL
  SELECT 'wb_color_dark_border',         'rgba(255,255,255,0.08)' UNION ALL
  SELECT 'wb_color_dark_text',           '#F9FAFB' UNION ALL
  SELECT 'wb_color_dark_muted',          '#9CA3AF' UNION ALL
  SELECT 'wb_color_light_bg',            '#F8FAFC' UNION ALL
  SELECT 'wb_color_light_surface',       '#FFFFFF' UNION ALL
  SELECT 'wb_color_light_border',        '#E2E8F0' UNION ALL
  SELECT 'wb_color_light_text',          '#0F172A' UNION ALL
  SELECT 'wb_color_light_muted',         '#475569' UNION ALL
  SELECT 'wb_color_star',                '#F59E0B' UNION ALL

  -- Typography
  SELECT 'wb_font_body',                 'Plus Jakarta Sans' UNION ALL
  SELECT 'wb_font_heading',              'Plus Jakarta Sans' UNION ALL
  SELECT 'wb_font_footer',               'Roboto' UNION ALL
  SELECT 'wb_font_footer_heading',       'Montserrat' UNION ALL

  -- Hero
  SELECT 'wb_hero_badge',                'ONE-STOP DESTINATION FOR COMMERCE STUDENTS' UNION ALL
  SELECT 'wb_hero_search_prefix',        'Searching for' UNION ALL
  SELECT 'wb_hero_search_terms',         'BCom, CA CMA, XI & XII Commerce, BSc' UNION ALL
  SELECT 'wb_hero_cta_primary_label',    'Explore Courses' UNION ALL
  SELECT 'wb_hero_cta_primary_href',     '/courses' UNION ALL
  SELECT 'wb_hero_cta_secondary_label',  'Free Book Library' UNION ALL
  SELECT 'wb_hero_cta_secondary_href',   '/free-books' UNION ALL
  SELECT 'wb_hero_trust_rating',         '4.5' UNION ALL
  SELECT 'wb_hero_trust_label',          'Trusted by Commerce Students' UNION ALL

  -- Footer
  SELECT 'wb_footer_about',              'Shaping Minds, Building Futures. Your reliable partner for college and school coaching in Kolkata.' UNION ALL
  SELECT 'wb_footer_col2_title',         'Courses' UNION ALL
  SELECT 'wb_footer_col2_links',         '[{"label":"Courses","href":"/courses"},{"label":"News & Updates","href":"/blog"},{"label":"Class Schedules","href":"/courses"},{"label":"Super Profile","href":"/my-account"}]' UNION ALL
  SELECT 'wb_footer_col3_title',         'Useful Links' UNION ALL
  SELECT 'wb_footer_col3_links',         '[{"label":"Order Tracking","href":"/order-tracking"},{"label":"Refund Policy","href":"/refund-policy"},{"label":"Terms & Conditions","href":"/terms"},{"label":"Contact Us","href":"/contact"},{"label":"Privacy Policy","href":"/privacy"},{"label":"Shipping Policy","href":"/shipping-policy"}]' UNION ALL
  SELECT 'wb_footer_copyright',          CONCAT('© ', YEAR(NOW()), ' NEX Edu Classes. | All Rights Reserved.') UNION ALL

  -- Contact
  SELECT 'wb_contact_phone',             '+91 6290303823' UNION ALL
  SELECT 'wb_contact_email',             'support@nexedu.org' UNION ALL
  SELECT 'wb_contact_address',           'Girish Park, Kolkata, West Bengal' UNION ALL
  SELECT 'wb_contact_map_url',           'https://maps.app.goo.gl/2qMXjc9gqHNDk6Fm6' UNION ALL
  SELECT 'wb_contact_whatsapp',          '+916290303823' UNION ALL

  -- Social
  SELECT 'wb_social_youtube',            'https://www.youtube.com/@Nexedu_classes' UNION ALL
  SELECT 'wb_social_instagram',          'https://www.instagram.com/nexedu_classes/' UNION ALL
  SELECT 'wb_social_telegram',           'https://t.me/nex_edu' UNION ALL
  SELECT 'wb_social_whatsapp_chan',      'https://whatsapp.com/channel/0029Vb8FQthC6Zvj82kFQH47' UNION ALL
  SELECT 'wb_social_playstore',          'https://play.google.com/store/apps/details?id=com.nexedu.classes' UNION ALL

  -- SEO
  SELECT 'wb_seo_title_template',        '%s · NEX Edu Classes' UNION ALL
  SELECT 'wb_seo_default_desc',          'A one-stop destination for commerce students — live, recorded and offline coaching for BCom, CA, CMA, BSc and Class XI/XII.' UNION ALL
  SELECT 'wb_seo_default_keywords',      'NEX Edu, NEX Edu Classes, commerce coaching, BCom, CA, CMA, Class 12 Commerce, Kolkata coaching' UNION ALL

  -- Storefront
  SELECT 'wb_storefront_public_url',     'https://www.nexedu.org' UNION ALL
  SELECT 'wb_storefront_currency',       'INR' UNION ALL
  SELECT 'wb_storefront_order_prefix',   'NEX' UNION ALL
  SELECT 'wb_storefront_pickup_loc',     'Girish Park, Kolkata, West Bengal' UNION ALL
  SELECT 'wb_storefront_invoice_business','NEX Edu Classes' UNION ALL
  SELECT 'wb_storefront_invoice_address', 'Girish Park, Kolkata, West Bengal' UNION ALL

  -- Toggles
  SELECT 'wb_feature_show_blog',         '1' UNION ALL
  SELECT 'wb_feature_show_books',        '1' UNION ALL
  SELECT 'wb_feature_show_app_cta',      '1'
) AS seed
LEFT JOIN `general_settings` g ON g.`key_text` = seed.k
WHERE g.`id` IS NULL;
