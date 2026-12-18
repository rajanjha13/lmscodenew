<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Api_v1_Controller.php';

/**
 * GET /api/v1/site/settings — site / brand / contact / theme tokens.
 * GET /api/v1/site/banners  — homepage carousel banners (Latest Offers).
 *
 * Public. No auth required. Cached for 5 minutes.
 *
 * Powered by the Website Builder (`wb_*` keys in `general_settings`) so the
 * storefront can be re-skinned per buyer without re-deploying any code.
 * Falls back to `site_details` / `frontend_details` for backward compat.
 */
class Site extends Api_v1_Controller
{
    public function settings()
    {
        $this->load->helper(array('website_builder', 'storefront', 'home_gallery', 'google_reviews'));

        $site_row    = $this->db_model->select_data('*', 'site_details', array('id' => 1), 1);
        $contact_row = $this->db_model->select_data('*', 'frontend_details', array('id' => 1), 1);
        $site    = !empty($site_row)    ? $site_row[0]    : array();
        $contact = !empty($contact_row) ? $contact_row[0] : array();

        $sf_pay_gw = strtolower(trim(storefront_gs($this, 'storefront_payment_gateway', 'razorpay')));
        if ($sf_pay_gw !== 'zoho') {
            $sf_pay_gw = 'razorpay';
        }
        $sf_rp_key = trim(storefront_gs($this, 'razorpay_key_id', ''));
        $storefront_mode = wb_storefront_mode();
        $storefront_capabilities = wb_storefront_capabilities();

        // Resolve images: Website Builder upload wins; otherwise fall back to
        // the legacy site_details files in /uploads/site_data/.
        $logo     = wb_image_abs_url(wb_get('brand_logo',     ''));
        $minilogo = wb_image_abs_url(wb_get('brand_minilogo', ''));
        $favicon  = wb_image_abs_url(wb_get('brand_favicon',  ''));
        $loader   = wb_image_abs_url(wb_get('brand_loader',   ''));
        $og_image = wb_image_abs_url(wb_get('brand_og_image', ''));
        if ($logo === '' && !empty($site['site_logo']))         $logo     = base_url('uploads/site_data/' . $site['site_logo']);
        if ($minilogo === '' && !empty($site['site_minilogo'])) $minilogo = base_url('uploads/site_data/' . $site['site_minilogo']);
        if ($favicon === '' && !empty($site['site_favicon']))   $favicon  = base_url('uploads/site_data/' . $site['site_favicon']);
        if ($loader === '' && !empty($site['site_loader']))     $loader   = base_url('uploads/site_data/' . $site['site_loader']);

        $brand_name = wb_get('brand_name', isset($site['site_title']) ? (string) $site['site_title'] : 'Your Institute');
        $tagline    = wb_get('brand_tagline', isset($site['site_description']) ? (string) $site['site_description'] : '');

        /* Decode legacy entities so older rows that were saved through the
         * double-html_escape path (`R&amp;D`, `&mdash;`, `&#8211;` …) appear
         * as plain text on the storefront. */
        $brand_name = html_entity_decode((string) $brand_name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $tagline    = html_entity_decode((string) $tagline,    ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $manual_reviews = array();
        for ($review_index = 1; $review_index <= 3; $review_index++) {
            $review_name = trim((string) wb_get('manual_review_' . $review_index . '_name', ''));
            $review_text = trim((string) wb_get('manual_review_' . $review_index . '_text', ''));
            if ($review_name === '' || $review_text === '') continue;
            $manual_reviews[] = array(
                'name'   => html_entity_decode($review_name, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'role'   => html_entity_decode((string) wb_get('manual_review_' . $review_index . '_role', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'rating' => max(1, min(5, (int) wb_get('manual_review_' . $review_index . '_rating', '5'))),
                'text'   => html_entity_decode($review_text, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            );
        }

        $home_feature_items = array();
        for ($feature_index = 1; $feature_index <= 6; $feature_index++) {
            $feature_title = trim((string) wb_get('home_feature_' . $feature_index . '_title', ''));
            if ($feature_title === '') continue;
            $home_feature_items[] = array(
                'title' => html_entity_decode($feature_title, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'icon_url' => wb_image_abs_url(wb_get('home_feature_' . $feature_index . '_icon', '')),
            );
        }

        $data = array(
            'brand' => array(
                'name'             => $brand_name,
                'tagline'          => $tagline,
                'wordmark_main'    => wb_get('brand_wordmark_main',   'Your'),
                'wordmark_accent'  => wb_get('brand_wordmark_accent', 'Institute'),
                'author'           => isset($site['site_author']) ? (string) $site['site_author'] : '',
                'keywords'         => wb_get('seo_default_keywords', isset($site['site_keywords']) ? (string) $site['site_keywords'] : ''),
                'copyright'        => wb_get('footer_copyright', isset($site['copyright_text']) ? (string) $site['copyright_text'] : ''),
                'logo_url'         => $logo,
                'minilogo_url'     => $minilogo,
                'favicon_url'      => $favicon,
                'loader_url'       => $loader,
                'og_image_url'     => $og_image,
                'enrollment_word'  => isset($site['enrollment_word']) ? (string) $site['enrollment_word'] : 'LEARN',
            ),

            'theme' => array(
                'colors' => array(
                    'brand'         => wb_get('color_brand',         '#FACC15'),
                    'brand_hover'   => wb_get('color_brand_hover',   '#FDE047'),
                    'brand_grad_to' => wb_get('color_brand_grad_to', '#F59E0B'),
                    'brand_glow'    => wb_get('color_brand_glow',    'rgba(250,204,21,0.4)'),
                    'accent'        => wb_get('color_accent',        '#34D399'),
                    'dark_bg'       => wb_get('color_dark_bg',       '#030712'),
                    'dark_surface'  => wb_get('color_dark_surface',  'rgba(255,255,255,0.03)'),
                    'dark_border'   => wb_get('color_dark_border',   'rgba(255,255,255,0.08)'),
                    'dark_text'     => wb_get('color_dark_text',     '#F9FAFB'),
                    'dark_muted'    => wb_get('color_dark_muted',    '#9CA3AF'),
                    'light_bg'      => wb_get('color_light_bg',      '#F8FAFC'),
                    'light_surface' => wb_get('color_light_surface', '#FFFFFF'),
                    'light_border'  => wb_get('color_light_border',  '#E2E8F0'),
                    'light_text'    => wb_get('color_light_text',    '#0F172A'),
                    'light_muted'   => wb_get('color_light_muted',   '#475569'),
                    'star'          => wb_get('color_star',          '#F59E0B'),
                ),
                'fonts' => array(
                    'body'           => wb_get('font_body',           'Plus Jakarta Sans'),
                    'heading'        => wb_get('font_heading',        'Plus Jakarta Sans'),
                    'footer'         => wb_get('font_footer',         'Roboto'),
                    'footer_heading' => wb_get('font_footer_heading', 'Montserrat'),
                ),
            ),

            'contact' => array(
                'phone'    => wb_get('contact_phone',    isset($contact['mobile'])    ? (string) $contact['mobile']    : ''),
                'email'    => wb_get('contact_email',    isset($contact['email'])     ? (string) $contact['email']     : ''),
                'address'  => wb_get('contact_address',  isset($contact['address'])   ? (string) $contact['address']   : ''),
                'map_url'  => wb_get('contact_map_url',  ''),
                'google_reviews_url' => wb_get('contact_google_reviews_url', ''),
                'whatsapp' => wb_get('contact_whatsapp', isset($contact['mobile'])    ? (string) $contact['mobile']    : ''),
                'hours'    => html_entity_decode((string) wb_get('page_contact_hours', 'Mon–Sat · 10am – 7pm IST'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                /* Social URLs: Website Builder only. Do not fall back to legacy
                 * `frontend_details` columns — those often ship demo links for
                 * every network, which makes the footer show icons the admin
                 * never configured. Missing / empty `wb_social_*` row = no icon. */
                'social' => array(
                    'facebook'         => (string) wb_get('social_facebook_enabled', '1') === '1' ? wb_get_stored('social_facebook') : '',
                    'youtube'          => (string) wb_get('social_youtube_enabled', '1') === '1' ? wb_get_stored('social_youtube') : '',
                    'twitter'          => (string) wb_get('social_twitter_enabled', '1') === '1' ? wb_get_stored('social_twitter') : '',
                    'instagram'        => (string) wb_get('social_instagram_enabled', '1') === '1' ? wb_get_stored('social_instagram') : '',
                    'linkedin'         => (string) wb_get('social_linkedin_enabled', '1') === '1' ? wb_get_stored('social_linkedin') : '',
                    'telegram'         => (string) wb_get('social_telegram_enabled', '1') === '1' ? wb_get_stored('social_telegram') : '',
                    'whatsapp_channel' => (string) wb_get('social_whatsapp_chan_enabled', '1') === '1' ? wb_get_stored('social_whatsapp_chan') : '',
                    'playstore'        => wb_get_stored('social_playstore'),
                    'appstore'         => wb_get_stored('social_appstore'),
                    'laptop_app'       => wb_get_stored('social_laptop_app'),
                ),
            ),

            'storefront' => array(
                'mode'            => $storefront_mode,
                'capabilities'    => $storefront_capabilities,
                'public_url'      => storefront_resolved_public_url($this, ''),
                'lms_portal_url'  => wb_get('storefront_lms_portal_url', rtrim(base_url(), '/')),
                'currency'        => wb_get('storefront_currency',    storefront_gs($this, 'storefront_currency',    'INR')),
                'tax_percent'     => (float) wb_get('storefront_tax_percent', storefront_gs($this, 'storefront_tax_percent', '0')),
                'order_prefix'    => wb_get('storefront_order_prefix', storefront_gs($this, 'storefront_order_prefix', 'ORD')),
                'pickup_location' => wb_get('storefront_pickup_loc',   storefront_gs($this, 'book_pickup_location',   '')),
                /* Delivery / shipping config. Drives the "Delivery method"
                 * radio + address form on the storefront checkout page so the
                 * buyer can opt into home delivery even when their cart was
                 * built without the legacy hard-copy book add-on. */
                'shipping' => array(
                    'home_delivery_enabled' => (string) wb_get('storefront_home_delivery_enabled',
                        storefront_gs($this, 'storefront_home_delivery_enabled', '1')) !== '0',
                    'home_delivery_charge'  => (float) wb_get('storefront_shipping_charge_home_delivery',
                        storefront_gs($this, 'storefront_shipping_charge_home_delivery', '0')),
                    'free_above'            => (float) wb_get('storefront_shipping_free_above',
                        storefront_gs($this, 'storefront_shipping_free_above', '0')),
                    'label'                 => (string) wb_get('storefront_shipping_charge_label',
                        storefront_gs($this, 'storefront_shipping_charge_label', 'Shipping')),
                ),
                'invoice' => array(
                    'business_name' => wb_get('storefront_invoice_business', storefront_gs($this, 'storefront_invoice_business_name', 'Your Institute')),
                    'address'       => wb_get('storefront_invoice_address',  storefront_gs($this, 'storefront_invoice_address',      '')),
                    'gstin'         => wb_get('storefront_invoice_gstin',    storefront_gs($this, 'storefront_invoice_gstin',        '')),
                ),
                'payment' => array(
                    'gateway'         => $storefront_capabilities['checkout'] ? $sf_pay_gw : '',
                    'razorpay_key_id' => $storefront_capabilities['checkout'] ? $sf_rp_key : '',
                ),
            ),

            'home_copy' => array(
                'badge'           => wb_get('hero_badge',           'LEARN. GROW. ACHIEVE.'),
                'headline_main'   => wb_get('brand_wordmark_main',  'Your'),
                'headline_accent' => wb_get('brand_wordmark_accent','Institute'),
                'search_label'    => wb_get('hero_search_label',    'Popular searches'),
                'search_prefix'   => wb_get('hero_search_prefix',   'Searching for'),
                'search_terms'    => array_values(array_filter(array_map('trim', explode(',', (string) wb_get('hero_search_terms', 'Courses, Live classes, Recorded lessons, Mock tests, Study material'))))),
                'cta_primary'     => array(
                    'enabled' => (string) wb_get('hero_cta_primary_enabled', '1') === '1',
                    'label' => wb_get('hero_cta_primary_label', 'Explore Programs'),
                    'href'  => wb_get('hero_cta_primary_href',  '/courses'),
                ),
                'cta_secondary'   => array(
                    'enabled' => (string) wb_get('hero_cta_secondary_enabled', '1') === '1',
                    'label' => wb_get('hero_cta_secondary_label', 'Contact Us'),
                    'href'  => wb_get('hero_cta_secondary_href',  '/contact'),
                ),
                'trust_pill'      => array(
                    'rating' => (float) wb_get('hero_trust_rating', '4.5'),
                    'label'  => wb_get('hero_trust_label', 'Trusted by learners'),
                ),
                'illustration_url' => wb_image_abs_url(wb_get('hero_illustration_override', '')),
                'achievements' => array(
                    'toppers_val'    => wb_get('achievements_val_toppers', '0'),
                    'toppers_label'  => wb_get('achievements_label_toppers', 'Toppers'),
                    'students_val'   => wb_get('achievements_val_students', '0'),
                    'students_label' => wb_get('achievements_label_students', 'Students'),
                    'years_val'      => wb_get('achievements_val_years', '0'),
                    'years_label'    => wb_get('achievements_label_years', 'Years'),
                ),
                'benefits' => array(
                    'enabled' => (string) wb_get('home_features_enabled', '1') === '1',
                    'heading' => html_entity_decode((string) wb_get('home_features_heading', 'Why students choose us'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'items' => $home_feature_items,
                ),
                'about' => array(
                    'enabled' => (string) wb_get('home_about_enabled', '1') === '1',
                    'heading' => html_entity_decode((string) wb_get('home_about_heading', 'About Us'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'body' => html_entity_decode((string) wb_get('home_about_body', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'image_url' => wb_image_abs_url(wb_get('home_about_image', '')),
                ),
                'contact_section' => array(
                    'enabled' => (string) wb_get('home_contact_enabled', '1') === '1',
                    'heading' => html_entity_decode((string) wb_get('home_contact_heading', 'Get In Touch'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'subheading' => html_entity_decode((string) wb_get('home_contact_subheading', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'image_url' => wb_image_abs_url(wb_get('home_contact_image', '')),
                ),
                'sections' => array(
                    'offers_title'    => wb_get('home_offers_title',    'Latest offers & featured courses'),
                    'offers_subtitle' => wb_get('home_offers_subtitle', 'Hand-picked programs with current discounts. Tap a card to see add-ons.'),
                    'offers_empty'    => wb_get('home_offers_empty',    'No active offers right now — explore the full catalog below.'),
                    'catalog_title'    => wb_get('home_catalog_title',    'Browse the catalog'),
                    'catalog_subtitle' => wb_get('home_catalog_subtitle', 'Explore live, recorded and classroom programs created for your goals.'),
                    'recommendations_title'    => wb_get('home_recommendations_title',    'Recommended for you'),
                    'recommendations_subtitle' => wb_get('home_recommendations_subtitle', 'Based on courses you viewed recently on this device.'),
                    'recommendations_enabled'  => (string) wb_get('home_recommendations_enabled', '1') === '1',
                    'achievers_title' => wb_get('home_achievers_heading', 'Our Achievers'),
                    'achievers_subtitle' => wb_get('home_achievers_subheading', ''),
                    'gallery_title' => wb_get('home_gallery_heading', 'Life at our institute'),
                    'gallery_subtitle' => wb_get('home_gallery_subheading', 'Classes, student activities, results and memorable moments.'),
                ),
                'faq' => array(
                    'heading'    => html_entity_decode((string) wb_get('home_faq_heading',    'Frequently asked questions'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'subheading' => html_entity_decode((string) wb_get('home_faq_subheading', ''),                            ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    /* Each item: {question:string, answer:string}. Sanitised in
                     * Ajaxcall::website_builder_save so the SPA can render the
                     * answer as plain text without re-escaping. */
                    'items'      => array_values(array_filter(
                        wb_get_json('home_faqs_json', array()),
                        function ($it) {
                            return is_array($it)
                                && isset($it['question'], $it['answer'])
                                && trim((string) $it['question']) !== ''
                                && trim((string) $it['answer'])   !== '';
                        }
                    )),
                ),
            ),

            'footer' => array(
                'about'      => wb_get('footer_about',      'Shaping Minds, Building Futures.'),
                'col2_title' => wb_get('footer_col2_title', 'Courses'),
                'col2_links' => wb_get_json('footer_col2_links', array()),
                'col3_title' => wb_get('footer_col3_title', 'Useful Links'),
                'col3_links' => wb_get_json('footer_col3_links', array()),
                'copyright'  => wb_get('footer_copyright',  '© Your Institute. All rights reserved.'),
            ),

            'seo' => array(
                'title_template' => wb_get('seo_title_template', '%s · Your Institute'),
                'description'    => wb_get('seo_default_desc',   ''),
                'keywords'       => wb_get('seo_default_keywords',''),
                'google_verification' => wb_get('seo_google_verification', ''),
            ),

            'features' => array(
                'show_blog'    => (string) wb_get('feature_show_blog',    '1') === '1',
                'show_books'   => (string) wb_get('feature_show_books',   '1') === '1',
                'show_app_cta' => (string) wb_get('feature_show_app_cta', '1') === '1',
            ),

            /* Admin-curated image rows for the home page (managed at
             * /admin/home-gallery). Items already include resolved absolute
             * `image_url`s so the storefront doesn't need to know how the
             * LMS stores files. */
                        'popup' => array(
                'enabled'          => (string) wb_get('popup_enabled', '0') === '1',
                'once_per_session' => (string) wb_get('popup_once_per_session', '1') === '1',
                'image_url'        => wb_image_abs_url(wb_get('popup_image', '')),
                'title'            => wb_get('popup_title', ''),
                'body'             => wb_get('popup_body', ''),
                'cta_label'        => wb_get('popup_cta_label', ''),
                'cta_href'         => wb_get('popup_cta_href', ''),
            ),

            'home_galleries' => array(
                'hero'         => home_gallery_items('hero'),
                'featured'     => home_gallery_items('featured'),
                'achievements' => home_gallery_items('achievements'),
                'achievers'    => home_gallery_items('achievers'),
            ),

            /* Google Business Profile reviews — cached server-side for 24 h
             * and stripped of the API key before going on the wire. The
             * frontend just renders what's here; an `enabled=false` result
             * means the admin hasn't switched the feature on. */
            'google_reviews' => $this->_safe_google_reviews(array(
                'heading'    => html_entity_decode((string) wb_get('google_reviews_heading',    'What our students say on Google'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'subheading' => html_entity_decode((string) wb_get('google_reviews_subheading', ''),                                  ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'featurable_widget_id' => trim((string) wb_get('featurable_widget_id', '')),
            )),

            'manual_reviews' => $manual_reviews,

            /* Teachers, founders and mentors managed in Website Builder.
             * This stays in site/settings so static storefront builds can
             * refresh it at runtime without a rebuild. */
            'team' => $this->_team_payload(),

            /* Marketing pixels and analytics IDs. Server-side secrets such as
             * the Meta CAPI access token are deliberately NOT exposed here —
             * Conversions API events are sent from the LMS server itself. */
            'marketing' => $this->_marketing_payload(),

            'super_profile' => $this->_super_profile_payload(),

            'pages' => array(
                'about' => array(
                    'badge'         => html_entity_decode((string) wb_get('page_about_badge', 'About us'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'heading'       => html_entity_decode((string) wb_get('page_about_heading', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'title'         => html_entity_decode((string) wb_get('page_about_heading', 'About Us'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'subheading'    => html_entity_decode((string) wb_get('page_about_subheading', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'story_heading' => html_entity_decode((string) wb_get('page_about_story_heading', 'Our story'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'content'       => html_entity_decode((string) wb_get('page_about_content', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'image_url'     => wb_image_abs_url(wb_get('page_about_image', '')),
                ),
                'mission' => array(
                    'title'   => html_entity_decode((string) wb_get('page_about_mission_title', 'Our Mission'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'content' => html_entity_decode((string) wb_get('page_about_mission_content', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                ),
                'vision' => array(
                    'title'   => html_entity_decode((string) wb_get('page_about_vision_title', 'Our Vision'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'content' => html_entity_decode((string) wb_get('page_about_vision_content', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                ),
                'contact' => array(
                    'badge'         => html_entity_decode((string) wb_get('page_contact_badge', 'Talk to us'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'heading'       => html_entity_decode((string) wb_get('page_contact_heading', "We're here to help"), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'subheading'    => html_entity_decode((string) wb_get('page_contact_subheading', 'Have a question about a course, a bulk order or your existing account? Pick whichever channel works for you — our team replies during business hours.'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'hours'         => html_entity_decode((string) wb_get('page_contact_hours', 'Mon–Sat · 10am – 7pm IST'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'visit_heading' => html_entity_decode((string) wb_get('page_contact_visit_heading', 'Visit us'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                ),
                'privacy' => array(
                    'title'   => html_entity_decode((string) wb_get('page_privacy_title', 'Privacy Policy'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'updated' => html_entity_decode((string) wb_get('page_privacy_updated', '2026-05-09'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'content' => html_entity_decode((string) wb_get('page_privacy_content', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                ),
                'terms' => array(
                    'title'   => html_entity_decode((string) wb_get('page_terms_title', 'Terms & Conditions'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'updated' => html_entity_decode((string) wb_get('page_terms_updated', '2026-05-09'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'content' => html_entity_decode((string) wb_get('page_terms_content', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                ),
                'refund' => array(
                    'title'   => html_entity_decode((string) wb_get('page_refund_title', 'Refund & Cancellation Policy'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'updated' => html_entity_decode((string) wb_get('page_refund_updated', '2026-05-09'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'content' => html_entity_decode((string) wb_get('page_refund_content', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                ),
            ),
        );

        // Site settings are edited in the admin panel; keep cache tiny so
        // changes (logo, colors, Super Profile, etc.) reflect quickly.
        header('Cache-Control: public, max-age=10, s-maxage=10');
        $this->ok($data);
    }

    public function banners()
    {
        // Use sale_price+offer presence to surface "Latest Offers" cards.
        $rows = $this->db->query("
            SELECT id, course_name, slug, image, short_description, mrp, sale_price, online_sale_price, price_regular
            FROM `courses`
            WHERE `is_published` = 1
              AND (`sell_online` = 1 OR `sale_price` IS NOT NULL)
            ORDER BY `created_at` DESC, `id` DESC
            LIMIT 12
        ")->result_array();

        $items = array();
        foreach ($rows as $r) {
            $img = !empty($r['image']) ? base_url('uploads/courses/' . $r['image']) : '';
            $items[] = array(
                'id'    => (int) $r['id'],
                'name'  => (string) $r['course_name'],
                'slug'  => isset($r['slug']) ? (string) $r['slug'] : '',
                'image' => $img,
                'short' => (string) $r['short_description'],
                'mrp'   => $r['mrp'] !== null ? (float) $r['mrp'] : null,
                'price' => $r['sale_price'] !== null ? (float) $r['sale_price']
                          : ($r['online_sale_price'] !== null ? (float) $r['online_sale_price']
                          : ($r['price_regular'] !== null ? (float) $r['price_regular'] : null)),
                'href'  => '/courses/' . (isset($r['slug']) && $r['slug'] !== '' ? $r['slug'] : (string) $r['id']),
            );
        }
        header('Cache-Control: public, max-age=10, s-maxage=10');
        $this->ok($items);
    }

    /** Public home-page enquiry form. Stores a small, rate-limited record so
     * submissions survive deployments and can later be exported by admins. */
    public function enquiry()
    {
        if (strtoupper((string) $this->input->method(true)) !== 'POST') {
            $this->fail('method_not_allowed', 'Please submit the enquiry form.', 405);
            return;
        }
        $honeypot = trim((string) $this->input_param('website', ''));
        if ($honeypot !== '') {
            $this->ok(array('message' => 'Thank you. Your enquiry was received.'));
            return;
        }
        $name = trim(strip_tags((string) $this->input_param('name', '')));
        $email = trim((string) $this->input_param('email', ''));
        $phone = trim(strip_tags((string) $this->input_param('phone', '')));
        $message = trim(strip_tags((string) $this->input_param('message', '')));
        if ($name === '' || strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || $phone === '' || strlen($phone) > 40 || $message === '' || strlen($message) > 3000) {
            $this->fail('validation', 'Please enter a valid name, email, phone number and message.', 422);
            return;
        }

        $this->db->query("CREATE TABLE IF NOT EXISTS `website_enquiries` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(120) NOT NULL,
            `email` VARCHAR(190) NOT NULL,
            `phone` VARCHAR(40) NOT NULL,
            `message` TEXT NOT NULL,
            `ip_hash` CHAR(64) NOT NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`), KEY `idx_enquiry_created` (`created_at`), KEY `idx_enquiry_ip` (`ip_hash`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $ip_hash = hash('sha256', (string) $this->input->ip_address());
        $recent = $this->db->where('ip_hash', $ip_hash)
            ->where('created_at >=', date('Y-m-d H:i:s', time() - 3600))
            ->count_all_results('website_enquiries');
        if ((int) $recent >= 5) {
            $this->fail('rate_limited', 'Too many enquiries were submitted. Please try again later.', 429);
            return;
        }
        $this->db->insert('website_enquiries', array(
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'message' => $message,
            'ip_hash' => $ip_hash,
            'created_at' => date('Y-m-d H:i:s'),
        ));
        $this->ok(array('message' => 'Thank you. Your enquiry was received.'), 201);
    }

    private function _team_payload()
    {
        $members = array();
        foreach (array_slice(wb_get_json('team_members_json', array()), 0, 24) as $row) {
            if (!is_array($row)) continue;
            $name = trim((string) (isset($row['name']) ? $row['name'] : ''));
            $role = trim((string) (isset($row['role']) ? $row['role'] : ''));
            if ($name === '' || $role === '') continue;
            $members[] = array(
                'name'      => html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'role'      => html_entity_decode($role, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'bio'       => html_entity_decode((string) (isset($row['bio']) ? $row['bio'] : ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'image_url' => wb_image_abs_url(isset($row['image_url']) ? $row['image_url'] : ''),
                'linkedin'  => isset($row['linkedin']) ? (string) $row['linkedin'] : '',
                'instagram' => isset($row['instagram']) ? (string) $row['instagram'] : '',
                'youtube'   => isset($row['youtube']) ? (string) $row['youtube'] : '',
            );
        }
        return array(
            'enabled'    => (string) wb_get('team_enabled', '1') === '1',
            'heading'    => html_entity_decode((string) wb_get('team_heading', 'Meet the people behind your learning'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'subheading' => html_entity_decode((string) wb_get('team_subheading', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'members'    => $members,
        );
    }

    /**
     * Public-safe marketing payload. Any server-side secrets (CAPI token,
     * test event code, etc.) stay on the server — the storefront only
     * receives the IDs that browser pixels need.
     */
    private function _marketing_payload()
    {
        $enabled = (string) wb_get('marketing_tracking_enabled', '1') === '1';
        return array(
            'enabled'              => $enabled,
            'ga4_measurement_id'   => (string) wb_get('marketing_ga4_measurement_id', ''),
            'gtm_container_id'     => (string) wb_get('marketing_gtm_container_id', ''),
            'google_ads_id'        => (string) wb_get('marketing_google_ads_id', ''),
            'google_ads_purchase_label' => (string) wb_get('marketing_google_ads_purchase_label', ''),
            'google_remarketing'   => (string) wb_get('marketing_google_remarketing_enabled', '1') === '1',
            'meta_pixel_id'        => (string) wb_get('marketing_meta_pixel_id', ''),
            'tiktok_pixel_id'      => (string) wb_get('marketing_tiktok_pixel_id', ''),
            'linkedin_partner_id'  => (string) wb_get('marketing_linkedin_partner_id', ''),
            'snap_pixel_id'        => (string) wb_get('marketing_snap_pixel_id', ''),
            'pinterest_tag_id'     => (string) wb_get('marketing_pinterest_tag_id', ''),
            'twitter_pixel_id'     => (string) wb_get('marketing_twitter_pixel_id', ''),
            'hotjar_id'            => (string) wb_get('marketing_hotjar_id', ''),
            'clarity_id'           => (string) wb_get('marketing_clarity_id', ''),
            'custom_head_html'     => (string) wb_get('marketing_custom_head_html', ''),
            'custom_body_html'     => (string) wb_get('marketing_custom_body_html', ''),
        );
    }

    /**
     * Super Profile — curated links page for the public storefront.
     */
    private function _super_profile_payload()
    {
        $enabled = (string) wb_get('super_profile_enabled', '0') === '1';
        $links   = wb_super_profile_sanitize_links(wb_get_json('super_profile_links_json', array()));
        $hero_img = wb_image_abs_url(wb_get('super_profile_hero_image', ''));

        $lay = strtolower(trim((string) wb_get('super_profile_layout', 'hub')));
        if ($lay !== 'promo') {
            $lay = 'hub';
        }

        $metrics = wb_super_profile_sanitize_metrics(wb_get_json('super_profile_metrics_json', array()));
        $feature = wb_super_profile_sanitize_feature(wb_get_json('super_profile_feature_json', array()));

        return array(
            'enabled'      => $enabled,
            'show_in_nav'  => (string) wb_get('super_profile_show_in_nav', '1') === '1',
            'nav_label'    => html_entity_decode((string) wb_get('super_profile_nav_label', 'Super Profile'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'page_title'   => html_entity_decode((string) wb_get('super_profile_page_title', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'href'         => '/super-profile',
            'legacy_href'  => '/super-profile-nex-edu-classes',
            'layout'       => $lay,
            'handle'       => html_entity_decode((string) wb_get('super_profile_handle', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'bio_line'     => html_entity_decode((string) wb_get('super_profile_bio_line', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'metrics'      => $metrics,
            'feature'      => empty($feature) ? null : $feature,
            'footer_badge' => html_entity_decode((string) wb_get('super_profile_footer_badge', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'allow_light_mode' => (string) wb_get('super_profile_allow_light_mode', '1') === '1',
            'theme_default' => ((string) wb_get('super_profile_theme_default', 'dark') === 'light') ? 'light' : 'dark',
            'hero'         => array(
                'title'    => html_entity_decode((string) wb_get('super_profile_hero_title', 'Important links'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'subtitle' => html_entity_decode((string) wb_get('super_profile_hero_subtitle', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'image_url'=> $hero_img,
            ),
            'footer_note'  => html_entity_decode((string) wb_get('super_profile_footer_note', ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'links'        => $links,
        );
    }

    /**
     * Resolve cached Google reviews + merge in admin-managed copy fields,
     * with the API key + any internal `error` strings stripped before the
     * payload goes on the wire to the public storefront.
     */
    private function _safe_google_reviews(array $copy)
    {
        $r = google_reviews_resolve(false);
        $public = array(
            'enabled'    => !empty($r['enabled']),
            'heading'    => $copy['heading'],
            'subheading' => $copy['subheading'],
            'featurable_widget_id' => isset($copy['featurable_widget_id']) ? (string) $copy['featurable_widget_id'] : '',
            'rating'     => isset($r['rating']) ? (float) $r['rating'] : 0.0,
            'total'      => isset($r['total'])  ? (int) $r['total']    : 0,
            'place_url'  => isset($r['place_url'])  ? (string) $r['place_url']  : '',
            'place_name' => isset($r['place_name']) ? (string) $r['place_name'] : '',
            'reviews'    => array(),
            'cached_at'  => isset($r['cached_at']) ? (string) $r['cached_at'] : '',
        );
        if (!empty($r['reviews']) && is_array($r['reviews'])) {
            foreach ($r['reviews'] as $rv) {
                if (!is_array($rv)) continue;
                /* Defensive: drop reviews without text on the read path too,
                 * in case an old cache was written before the helper started
                 * filtering at fetch time. */
                $text = trim((string) (isset($rv['text']) ? $rv['text'] : ''));
                if ($text === '') continue;
                $public['reviews'][] = array(
                    'author_name'       => (string) (isset($rv['author_name']) ? $rv['author_name'] : ''),
                    'author_url'        => (string) (isset($rv['author_url'])  ? $rv['author_url']  : ''),
                    'profile_photo_url' => (string) (isset($rv['profile_photo_url']) ? $rv['profile_photo_url'] : ''),
                    'rating'            => (int)    (isset($rv['rating']) ? $rv['rating'] : 0),
                    'text'              => $text,
                    'relative_time'     => (string) (isset($rv['relative_time']) ? $rv['relative_time'] : ''),
                    'time_iso'          => (string) (isset($rv['time_iso']) ? $rv['time_iso'] : ''),
                );
            }
        }
        return $public;
    }
}
