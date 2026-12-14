<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Api_v1_Controller.php';

/**
 * SEO + AI-discovery endpoints for the public storefront.
 *
 * Public, read-only. Returns SEO artefacts that the Next.js SPA at the
 * Website Builder → "Public site URL" should expose at its own root paths
 * via Next.js rewrites:
 *
 *   /sitemap.xml                ←  GET  api/v1/seo/sitemap.xml
 *   /sitemap-pages.xml          ←  GET  api/v1/seo/sitemap-pages.xml
 *   /sitemap-courses.xml        ←  GET  api/v1/seo/sitemap-courses.xml
 *   /sitemap-library.xml        ←  GET  api/v1/seo/sitemap-library.xml
 *   /sitemap-blog.xml           ←  GET  api/v1/seo/sitemap-blog.xml
 *   /robots.txt                 ←  GET  api/v1/seo/robots.txt
 *   /llms.txt                   ←  GET  api/v1/seo/llms.txt
 *   /llms-full.txt              ←  GET  api/v1/seo/llms-full.txt
 *
 *   GET /api/v1/seo/meta?path=/blog/foo   → JSON blob with the fully resolved
 *                                           <head> payload (canonical, OG,
 *                                           Twitter, JSON-LD…) for the SPA.
 *
 * All XML/text responses cache for 1 hour by default. The Next.js build can
 * also fetch and emit them at build time via ISR for bonus speed.
 */
class Seo extends Api_v1_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper(array('seo', 'website_builder', 'storefront', 'url'));
    }

    /* ---------------------------------------------------------------- */
    /* Sitemap                                                          */
    /* ---------------------------------------------------------------- */

    /**
     * Sitemap *index* — points to every per-section urlset.
     * Search engines follow this to discover the rest.
     *
     * Routes: /api/v1/seo/sitemap.xml  (and /api/v1/seo/sitemap)
     */
    public function sitemap_xml()
    {
        $base = rtrim(seo_storefront_root(), '/') . '/';
        $children = array(
            $base . 'sitemap-pages.xml',
            $base . 'sitemap-courses.xml',
            $base . 'sitemap-library.xml',
            $base . 'sitemap-blog.xml',
        );
        seo_emit_xml(seo_build_sitemap_index($children));
    }

    /** Static / brand pages. */
    public function sitemap_pages()
    {
        $rows = seo_static_pages();
        $now  = seo_w3c_datetime(time());
        foreach ($rows as &$r) { if (empty($r['lastmod'])) $r['lastmod'] = $now; }
        unset($r);
        seo_emit_xml(seo_build_urlset($rows));
    }

    /** Every published course (storefront /courses/<slug>). */
    public function sitemap_courses()
    {
        seo_emit_xml(seo_build_urlset(seo_courses(5000)));
    }

    /** Every visible Free-Library course (storefront /free-books/<slug>). */
    public function sitemap_library()
    {
        seo_emit_xml(seo_build_urlset(seo_library_courses(2000)));
    }

    /** Blog posts + categories + tags. Combined to keep the URL count tidy. */
    public function sitemap_blog()
    {
        $rows = array();
        foreach (seo_blog_posts(5000) as $p) {
            $rows[] = array(
                'path'       => $p['path'],
                'lastmod'    => $p['lastmod'],
                'changefreq' => $p['changefreq'],
                'priority'   => $p['priority'],
                'image_url'  => $p['image_url'],
                'title'      => $p['title'],
            );
        }
        foreach (seo_blog_categories() as $c) {
            $rows[] = $c;
        }
        foreach (seo_blog_tags() as $t) {
            $rows[] = $t;
        }
        seo_emit_xml(seo_build_urlset($rows));
    }

    /* ---------------------------------------------------------------- */
    /* robots.txt + llms.txt                                            */
    /* ---------------------------------------------------------------- */

    public function robots_txt()
    {
        seo_emit_text(seo_build_robots_txt());
    }

    /** Compact llms.txt — fits on one screen, links to llms-full.txt. */
    public function llms_txt()
    {
        seo_emit_text(seo_build_llms_txt(false));
    }

    /** Long llms-full.txt — every course / blog post / library entry. */
    public function llms_full_txt()
    {
        // Slightly longer cache: this can be heavy on big catalogs.
        seo_emit_text(seo_build_llms_txt(true), 21600);
    }

    /* ---------------------------------------------------------------- */
    /* Per-page meta JSON (consumed by the SPA's <head> renderer)       */
    /* ---------------------------------------------------------------- */

    /**
     * GET /api/v1/seo/meta?path=/courses/foo
     *
     * Returns:
     *   {
     *     ok: true,
     *     data: {
     *       canonical, title, description, image, robots, locale, …,
     *       opengraph: { type, title, description, image, … },
     *       twitter:   { card, title, description, image, site },
     *       jsonld:    [ { @context: 'https://schema.org', @type: 'Organization', … } ]
     *     }
     *   }
     */
    public function meta()
    {
        $path = (string) $this->query_param('path', '/');
        $path = '/' . ltrim($path, '/');
        // Strip any querystring the SPA sent in.
        $q = strpos($path, '?');
        if ($q !== false) $path = substr($path, 0, $q);
        $payload = seo_meta_for_path($path);
        if (!headers_sent()) {
            header('Cache-Control: public, max-age=300');
        }
        $this->ok($payload);
    }

    /**
     * GET /api/v1/seo/courses-feed
     *
     * Serves a clean structured JSON listing of all published courses with all
     * their prices, delivery formats, and add-on choices.
     */
    public function courses_feed()
    {
        $courses = seo_courses(5000);
        $feed = array();

        foreach ($courses as $c) {
            $feed[] = array(
                'id'          => $c['id'],
                'name'        => $c['name'],
                'slug'        => $c['slug'],
                'path'        => $c['path'],
                'url'         => seo_storefront_url($c['path']),
                'image_url'   => $c['image_url'],
                'description' => $c['description'],
                'pricing'     => array(
                    'base_price' => $c['price'],
                    'mrp'        => $c['mrp'],
                    'live_class' => array(
                        'available' => (bool)$c['offer_delivery_online'],
                        'price'     => $c['price_delivery_online'],
                    ),
                    'recorded_class' => array(
                        'available' => (bool)$c['offer_delivery_recording'],
                        'price'     => $c['price_delivery_recording'],
                    ),
                    'hardcopy_books' => array(
                        'available' => (bool)$c['offer_hardcopy_books'],
                        'price'     => $c['price_hardcopy_books'],
                    ),
                    'extra_validity' => array(
                        'available' => (bool)$c['offer_extra_validity'],
                        'price'     => $c['price_extra_validity'],
                        'days'      => $c['extra_validity_days'],
                        'label'     => $c['extra_validity_label'],
                    ),
                    'extra_devices' => array(
                        'available' => (bool)$c['offer_extra_devices'],
                        'price'     => $c['price_extra_devices'],
                        'max_count' => $c['extra_devices_count'],
                    ),
                ),
                'addon_groups' => $c['addon_groups'],
            );
        }

        if (!headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: public, max-age=300');
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: GET, OPTIONS');
        }
        $this->ok(array(
            'count'   => count($feed),
            'courses' => $feed,
        ));
    }
}
