<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * SEO helper.
 *
 * Centralised builders for everything the public storefront (Next.js SPA at
 * https://www.nexedu.org) needs to satisfy modern SEO + AI-discovery
 * guidelines:
 *
 *   • sitemap.xml — index + per-section URL sets (courses, free library,
 *     blog posts/categories/tags, static legal pages).
 *   • llms.txt    — short Markdown index per https://llmstxt.org/ so LLM
 *     crawlers (ChatGPT search, Perplexity, Claude, Google AI Overviews,
 *     Bing CoPilot) can pick the brand up cleanly.
 *   • llms-full.txt — expanded variant with descriptions for richer ingest.
 *   • robots.txt  — search-engine crawl rules + sitemap + llms pointers.
 *   • Per-page meta + JSON-LD (canonical, OpenGraph, Twitter, schema.org
 *     Course / Article / BreadcrumbList / Organization / WebSite).
 *
 * Every URL emitted points at the **public storefront domain**
 * (Website Builder → Storefront → Public site URL — `wb_storefront_public_url`)
 * — never at the LMS host — so the artefacts stay valid even when the LMS
 * lives on a sub-domain like app.nexedu.org.
 *
 * The Next.js storefront should rewrite (or proxy-fetch) these LMS endpoints
 * onto its own domain so robots see them as `https://www.nexedu.org/sitemap.xml`,
 * `https://www.nexedu.org/llms.txt`, `https://www.nexedu.org/robots.txt`.
 *
 *   // next.config.js
 *   async rewrites() {
 *     const lms = process.env.NEXT_PUBLIC_LMS_API_BASE; // e.g. https://app.nexedu.org
 *     return [
 *       { source: '/sitemap.xml',          destination: `${lms}/api/v1/seo/sitemap.xml` },
 *       { source: '/sitemap-pages.xml',    destination: `${lms}/api/v1/seo/sitemap-pages.xml` },
 *       { source: '/sitemap-courses.xml',  destination: `${lms}/api/v1/seo/sitemap-courses.xml` },
 *       { source: '/sitemap-library.xml',  destination: `${lms}/api/v1/seo/sitemap-library.xml` },
 *       { source: '/sitemap-blog.xml',     destination: `${lms}/api/v1/seo/sitemap-blog.xml` },
 *       { source: '/robots.txt',           destination: `${lms}/api/v1/seo/robots.txt` },
 *       { source: '/llms.txt',             destination: `${lms}/api/v1/seo/llms.txt` },
 *       { source: '/llms-full.txt',        destination: `${lms}/api/v1/seo/llms-full.txt` },
 *     ];
 *   }
 */

// =====================================================================
// Storefront URL helpers
// =====================================================================

if (!function_exists('seo_storefront_root')) {
    /**
     * Canonical, normalised storefront URL (no trailing slash).
     * Falls back to the LMS base_url() when the admin hasn't configured
     * the storefront URL yet.
     */
    function seo_storefront_root()
    {
        $CI =& get_instance();
        $CI->load->helper(array('url', 'website_builder', 'storefront'));

        $root = (string) storefront_resolved_public_url($CI, '');
        if ($root === '') {
            $root = rtrim((string) base_url(), '/');
        }
        // Lowercase the scheme only (https://, http://) — keep the host as-is.
        if (preg_match('~^(https?://)(.*)$~i', $root, $m)) {
            $root = strtolower($m[1]) . $m[2];
        }
        return rtrim($root, '/');
    }
}

if (!function_exists('seo_storefront_url')) {
    /**
     * Join the storefront root with a relative path.
     *
     *   seo_storefront_url('/courses')         → https://www.nexedu.org/courses
     *   seo_storefront_url('courses/foo-bar')  → https://www.nexedu.org/courses/foo-bar
     *   seo_storefront_url('https://x.com/y')  → returns input unchanged
     */
    function seo_storefront_url($path = '/')
    {
        $path = (string) $path;
        if (preg_match('~^https?://~i', $path)) {
            return $path;
        }
        if ($path === '' || $path === '/') {
            return seo_storefront_root() . '/';
        }
        return seo_storefront_root() . '/' . ltrim($path, '/');
    }
}

if (!function_exists('seo_image_url')) {
    /**
     * Resolve a stored image path (e.g. `uploads/courses/x.png`) to an
     * absolute URL. Local LMS uploads stay on the LMS domain because the
     * storefront SPA fetches them through the same CORS-friendly path.
     */
    function seo_image_url($rel_or_abs)
    {
        $rel_or_abs = (string) $rel_or_abs;
        if ($rel_or_abs === '') return '';
        if (preg_match('~^https?://~i', $rel_or_abs)) return $rel_or_abs;
        // Blog importer used to save only the basename; files live in uploads/blogs/.
        if (strpos($rel_or_abs, '/') === false && preg_match('/\.(jpe?g|png|gif|webp)$/i', $rel_or_abs)) {
            $rel_or_abs = 'uploads/blogs/' . $rel_or_abs;
        }
        return rtrim(base_url(), '/') . '/' . ltrim($rel_or_abs, '/');
    }
}

if (!function_exists('seo_w3c_datetime')) {
    /**
     * Format any timestamp / datetime as ISO-8601 W3C (sitemap-compatible).
     * Empty / invalid input → today.
     */
    function seo_w3c_datetime($value)
    {
        $ts = 0;
        if (is_numeric($value)) {
            $ts = (int) $value;
        } elseif (is_string($value) && $value !== '' && $value !== '0000-00-00 00:00:00') {
            $ts = strtotime($value);
        }
        if ($ts <= 0) {
            $ts = time();
        }
        return gmdate('Y-m-d\\TH:i:s+00:00', $ts);
    }
}

if (!function_exists('seo_xml_escape')) {
    function seo_xml_escape($v)
    {
        return htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('seo_clean_text')) {
    /**
     * HTML → safe single-line Markdown/text.
     * Decodes entities, strips tags, collapses whitespace and (optionally) trims.
     */
    function seo_clean_text($html, $maxLen = 0)
    {
        $t = (string) $html;
        $t = html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $t = strip_tags($t);
        $t = preg_replace('/\\s+/u', ' ', $t);
        $t = trim($t);
        if ($maxLen > 0 && function_exists('mb_strlen') && mb_strlen($t, 'UTF-8') > $maxLen) {
            $t = mb_substr($t, 0, $maxLen - 1, 'UTF-8') . '…';
        }
        return $t;
    }
}

// =====================================================================
// Static / brand pages
// =====================================================================

if (!function_exists('seo_static_pages')) {
    /**
     * Canonical static page list. Each entry:
     *   path, title, description, priority, changefreq.
     * Toggle via wb_feature_show_blog / wb_feature_show_books.
     */
    function seo_static_pages()
    {
        $CI =& get_instance();
        $CI->load->helper('website_builder');

        $pages = array(
            array('path' => '/',                'priority' => '1.0', 'changefreq' => 'daily',
                  'title' => 'Home',            'description' => wb_get('seo_default_desc', '')),
            array('path' => '/courses',         'priority' => '0.9', 'changefreq' => 'daily',
                  'title' => 'All courses',     'description' => 'Browse the full course catalog.'),
            array('path' => '/contact',         'priority' => '0.4', 'changefreq' => 'yearly',
                  'title' => 'Contact us',      'description' => 'Get in touch with the team.'),
            array('path' => '/order-tracking',  'priority' => '0.3', 'changefreq' => 'yearly',
                  'title' => 'Order tracking',  'description' => 'Track your order status.'),
            array('path' => '/refund-policy',   'priority' => '0.3', 'changefreq' => 'yearly',
                  'title' => 'Refund policy',   'description' => 'Read our refund policy.'),
            array('path' => '/terms',           'priority' => '0.3', 'changefreq' => 'yearly',
                  'title' => 'Terms & conditions', 'description' => 'Terms and conditions of service.'),
            array('path' => '/privacy',         'priority' => '0.3', 'changefreq' => 'yearly',
                  'title' => 'Privacy policy',  'description' => 'How we handle your personal data.'),
            array('path' => '/shipping-policy', 'priority' => '0.3', 'changefreq' => 'yearly',
                  'title' => 'Shipping policy', 'description' => 'Hardcopy shipping terms.'),
        );

        if ((string) wb_get('feature_show_blog', '1') === '1') {
            $pages[] = array('path' => '/blog', 'priority' => '0.7', 'changefreq' => 'daily',
                'title' => 'Blog', 'description' => 'Latest articles, study tips and updates.');
        }
        if ((string) wb_get('feature_show_books', '1') === '1') {
            $pages[] = array('path' => '/free-books', 'priority' => '0.7', 'changefreq' => 'weekly',
                'title' => 'Free book library', 'description' => 'Free notes, syllabus and previous-year papers.');
        }

        return $pages;
    }
}

// =====================================================================
// Course catalog
// =====================================================================

if (!function_exists('seo_courses')) {
    /**
     * Every published, public-facing course suitable for sitemap/llms.txt.
     * Returns rows with: id, slug, name, image_url, lastmod, priority,
     * description, price.
     *
     * @param int $limit Hard cap (0 = no limit, default 5000 — Google's
     *                   per-sitemap soft ceiling is 50k, but PHP would
     *                   timeout long before that on shared hosting).
     */
    function seo_courses($limit = 5000)
    {
        $CI =& get_instance();
        if (!$CI->db->table_exists('courses')) {
            return array();
        }
        $CI->load->helper('storefront_v2');
        $sql = "SELECT id, course_name, slug, image, short_description,
                       mrp, sale_price, online_sale_price, price_regular,
                       offer_delivery_online, offer_delivery_recording,
                       price_delivery_online, price_delivery_recording,
                       offer_hardcopy_books, price_hardcopy_books,
                       offer_extra_validity, price_extra_validity, extra_validity_days, extra_validity_label,
                       offer_extra_devices, price_extra_devices, extra_devices_count,
                       addon_groups_json,
                       updated_at, created_at, is_published
                FROM `courses`
                WHERE `is_published` = 1 AND (`status` IS NULL OR `status` = 1 OR `status` = '1')
                ORDER BY COALESCE(`updated_at`, `created_at`) DESC, `id` DESC";
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }
        $rows = $CI->db->query($sql)->result_array();

        $items = array();
        foreach ($rows as $r) {
            $slug = isset($r['slug']) && $r['slug'] !== '' ? (string) $r['slug'] : (string) $r['id'];
            $price = $r['sale_price'] !== null ? (float) $r['sale_price']
                   : ($r['online_sale_price'] !== null ? (float) $r['online_sale_price']
                   : ($r['price_regular'] !== null ? (float) $r['price_regular'] : 0.0));
            $mrp = isset($r['mrp']) && (float) $r['mrp'] > 0 ? (float) $r['mrp'] : $price;

            $addon_groups = array();
            if (!empty($r['addon_groups_json'])) {
                $ag = json_decode((string) $r['addon_groups_json'], true);
                if (is_array($ag)) {
                    $addon_groups = storefront_v2_sanitize_addon_groups($ag);
                }
            }

            $items[] = array(
                'id'                        => (int) $r['id'],
                'slug'                      => $slug,
                'name'                      => (string) $r['course_name'],
                'image_url'                 => !empty($r['image']) ? seo_image_url('uploads/courses/' . $r['image']) : '',
                'lastmod'                   => seo_w3c_datetime($r['updated_at'] !== null ? $r['updated_at'] : $r['created_at']),
                'priority'                  => '0.8',
                'changefreq'                => 'weekly',
                'path'                      => '/courses/' . $slug,
                'description'               => seo_clean_text(isset($r['short_description']) ? $r['short_description'] : '', 220),
                'price'                     => $price,
                'mrp'                       => $mrp,
                'offer_delivery_online'     => (int)$r['offer_delivery_online'],
                'offer_delivery_recording'  => (int)$r['offer_delivery_recording'],
                'price_delivery_online'     => (float)$r['price_delivery_online'],
                'price_delivery_recording'  => (float)$r['price_delivery_recording'],
                'offer_hardcopy_books'      => (int)$r['offer_hardcopy_books'],
                'price_hardcopy_books'      => (float)$r['price_hardcopy_books'],
                'offer_extra_validity'      => (int)$r['offer_extra_validity'],
                'price_extra_validity'      => (float)$r['price_extra_validity'],
                'extra_validity_days'       => (int)$r['extra_validity_days'],
                'extra_validity_label'      => (string)$r['extra_validity_label'],
                'offer_extra_devices'       => (int)$r['offer_extra_devices'],
                'price_extra_devices'       => (float)$r['price_extra_devices'],
                'extra_devices_count'       => (int)$r['extra_devices_count'],
                'addon_groups'              => $addon_groups,
            );
        }
        return $items;
    }
}

// =====================================================================
// Free Library
// =====================================================================

if (!function_exists('seo_library_courses')) {
    /**
     * Every visible Free-Library course. Includes section + resource counts
     * so llms.txt can hint scale.
     */
    function seo_library_courses($limit = 2000)
    {
        $CI =& get_instance();
        if (!$CI->db->table_exists('library_courses')) {
            return array();
        }
        $sql = "
            SELECT c.id, c.name, c.slug, c.description, c.cover_image, c.updated_at, c.created_at,
                   (SELECT COUNT(*) FROM `library_sections` s
                      WHERE s.course_id = c.id AND s.status = 1) AS section_count,
                   (SELECT COUNT(*) FROM `library_resources` r
                      INNER JOIN `library_sections` s2 ON s2.id = r.section_id
                      WHERE s2.course_id = c.id AND r.status = 1 AND s2.status = 1) AS resource_count
            FROM `library_courses` c
            WHERE c.status = 1
            ORDER BY c.sort_order ASC, c.name ASC
        ";
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }
        $rows = $CI->db->query($sql)->result_array();
        $items = array();
        foreach ($rows as $r) {
            $slug = (string) $r['slug'];
            if ($slug === '') continue;
            $items[] = array(
                'id'             => (int) $r['id'],
                'slug'           => $slug,
                'name'           => (string) $r['name'],
                'image_url'      => !empty($r['cover_image']) ? seo_image_url('uploads/library/' . $r['cover_image']) : '',
                'lastmod'        => seo_w3c_datetime(!empty($r['updated_at']) ? $r['updated_at'] : $r['created_at']),
                'priority'       => '0.6',
                'changefreq'     => 'weekly',
                'path'           => '/free-books/' . $slug,
                'description'    => seo_clean_text(isset($r['description']) ? $r['description'] : '', 220),
                'section_count'  => (int) $r['section_count'],
                'resource_count' => (int) $r['resource_count'],
            );
        }
        return $items;
    }
}

// =====================================================================
// Blog
// =====================================================================

if (!function_exists('seo_blog_posts')) {
    function seo_blog_posts($limit = 5000)
    {
        $CI =& get_instance();
        if (!$CI->db->table_exists('blog_posts')) {
            return array();
        }
        $sql = "
            SELECT p.id, p.slug, p.title, p.excerpt, p.cover_image,
                   p.published_at, p.updated_at, c.slug AS category_slug
            FROM `blog_posts` p
            LEFT JOIN `blog_categories` c ON c.id = p.blog_category_id
            WHERE p.status = 'published'
              AND p.published_at IS NOT NULL
              AND p.published_at <= NOW()
            ORDER BY COALESCE(p.updated_at, p.published_at) DESC, p.id DESC
        ";
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }
        $rows = $CI->db->query($sql)->result_array();
        $items = array();
        foreach ($rows as $r) {
            $slug = (string) $r['slug'];
            if ($slug === '') continue;
            $items[] = array(
                'id'            => (int) $r['id'],
                'slug'          => $slug,
                'title'         => (string) $r['title'],
                'image_url'     => !empty($r['cover_image']) ? seo_image_url($r['cover_image']) : '',
                'lastmod'       => seo_w3c_datetime(!empty($r['updated_at']) ? $r['updated_at'] : $r['published_at']),
                'priority'      => '0.7',
                'changefreq'    => 'monthly',
                'path'          => '/blog/' . $slug,
                'description'   => seo_clean_text(isset($r['excerpt']) ? $r['excerpt'] : '', 220),
                'category_slug' => isset($r['category_slug']) ? (string) $r['category_slug'] : '',
            );
        }
        return $items;
    }
}

if (!function_exists('seo_blog_categories')) {
    function seo_blog_categories()
    {
        $CI =& get_instance();
        if (!$CI->db->table_exists('blog_categories')) {
            return array();
        }
        $rows = $CI->db->query("
            SELECT c.id, c.slug, c.name, c.description,
                   (SELECT MAX(p.published_at) FROM `blog_posts` p
                      WHERE p.blog_category_id = c.id
                        AND p.status = 'published'
                        AND p.published_at <= NOW()) AS lastmod
            FROM `blog_categories` c
            WHERE c.status = 1
            ORDER BY c.name ASC
        ")->result_array();
        $items = array();
        foreach ($rows as $r) {
            $slug = (string) $r['slug'];
            if ($slug === '') continue;
            $items[] = array(
                'slug'        => $slug,
                'name'        => (string) $r['name'],
                'description' => seo_clean_text(isset($r['description']) ? $r['description'] : '', 200),
                'lastmod'     => seo_w3c_datetime($r['lastmod']),
                'path'        => '/blog/category/' . $slug,
                'priority'    => '0.5',
                'changefreq'  => 'weekly',
            );
        }
        return $items;
    }
}

if (!function_exists('seo_blog_tags')) {
    function seo_blog_tags()
    {
        $CI =& get_instance();
        if (!$CI->db->table_exists('blog_tags')) {
            return array();
        }
        $rows = $CI->db->query("
            SELECT t.id, t.slug, t.name,
                   (SELECT MAX(p.published_at) FROM `blog_post_tags` pt
                      INNER JOIN `blog_posts` p ON p.id = pt.post_id
                      WHERE pt.tag_id = t.id
                        AND p.status = 'published'
                        AND p.published_at <= NOW()) AS lastmod,
                   (SELECT COUNT(*) FROM `blog_post_tags` pt2 WHERE pt2.tag_id = t.id) AS post_count
            FROM `blog_tags` t
            HAVING post_count > 0
            ORDER BY t.name ASC
        ")->result_array();
        $items = array();
        foreach ($rows as $r) {
            $slug = (string) $r['slug'];
            if ($slug === '') continue;
            $items[] = array(
                'slug'       => $slug,
                'name'       => (string) $r['name'],
                'lastmod'    => seo_w3c_datetime($r['lastmod']),
                'path'       => '/blog/tag/' . $slug,
                'priority'   => '0.4',
                'changefreq' => 'weekly',
            );
        }
        return $items;
    }
}

// =====================================================================
// Sitemap XML builders
// =====================================================================

if (!function_exists('seo_emit_xml')) {
    /**
     * Send `Content-Type` + cache headers and echo an XML body.
     */
    function seo_emit_xml($body, $maxage = 3600)
    {
        if (!headers_sent()) {
            header('Content-Type: application/xml; charset=UTF-8');
            header('Cache-Control: public, max-age=' . (int) $maxage);
            header('X-Robots-Tag: noindex, follow');
        }
        echo $body;
    }
}

if (!function_exists('seo_emit_text')) {
    function seo_emit_text($body, $maxage = 3600)
    {
        if (!headers_sent()) {
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: public, max-age=' . (int) $maxage);
            header('X-Robots-Tag: noindex, follow');
        }
        echo $body;
    }
}

if (!function_exists('seo_build_sitemap_index')) {
    /**
     * Build a `<sitemapindex>` document referencing every sub-sitemap.
     * Pass an associative array: ['courses' => 'https://.../sitemap-courses.xml', ...].
     */
    function seo_build_sitemap_index(array $sub_sitemaps)
    {
        $now = seo_w3c_datetime(time());
        $xml  = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<sitemapindex xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($sub_sitemaps as $loc) {
            $xml .= "  <sitemap>\n";
            $xml .= "    <loc>" . seo_xml_escape($loc) . "</loc>\n";
            $xml .= "    <lastmod>" . $now . "</lastmod>\n";
            $xml .= "  </sitemap>\n";
        }
        $xml .= "</sitemapindex>\n";
        return $xml;
    }
}

if (!function_exists('seo_build_urlset')) {
    /**
     * Build a `<urlset>` from rows produced by seo_courses() / seo_blog_posts() / etc.
     * Each row may include `image_url` to emit `<image:image>`.
     */
    function seo_build_urlset(array $rows)
    {
        $xml  = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\""
              . " xmlns:image=\"http://www.google.com/schemas/sitemap-image/1.1\">\n";
        foreach ($rows as $r) {
            if (empty($r['path'])) continue;
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . seo_xml_escape(seo_storefront_url($r['path'])) . "</loc>\n";
            if (!empty($r['lastmod'])) {
                $xml .= "    <lastmod>" . seo_xml_escape($r['lastmod']) . "</lastmod>\n";
            }
            if (!empty($r['changefreq'])) {
                $xml .= "    <changefreq>" . seo_xml_escape($r['changefreq']) . "</changefreq>\n";
            }
            if (!empty($r['priority'])) {
                $xml .= "    <priority>" . seo_xml_escape($r['priority']) . "</priority>\n";
            }
            if (!empty($r['image_url'])) {
                $xml .= "    <image:image>\n";
                $xml .= "      <image:loc>" . seo_xml_escape($r['image_url']) . "</image:loc>\n";
                if (!empty($r['name']) || !empty($r['title'])) {
                    $xml .= "      <image:title>" . seo_xml_escape(isset($r['name']) ? $r['name'] : $r['title']) . "</image:title>\n";
                }
                $xml .= "    </image:image>\n";
            }
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";
        return $xml;
    }
}

// =====================================================================
// llms.txt builder (https://llmstxt.org/)
// =====================================================================

if (!function_exists('seo_build_llms_txt')) {
    /**
     * Compact llms.txt.
     *
     *   # Brand
     *   > One-line description
     *
     *   ## Section
     *   - [Title](https://.../path): one-liner
     *
     * @param bool $full If true, include every link (long form). Otherwise
     *                   cap each section to a sensible preview.
     */
    function seo_build_llms_txt($full = false)
    {
        $CI =& get_instance();
        $CI->load->helper(array('website_builder'));

        $brand   = (string) wb_get('brand_name', 'NEX Edu Classes');
        $tagline = (string) wb_get('brand_tagline', '');
        $about   = (string) wb_get('seo_default_desc', '');
        if ($tagline === '' && $about !== '') $tagline = $about;
        if ($about === '' && $tagline !== '') $about = $tagline;

        $contactPhone   = (string) wb_get('contact_phone',  '');
        $contactEmail   = (string) wb_get('contact_email',  '');
        $contactAddr    = (string) wb_get('contact_address','');
        $whatsapp       = (string) wb_get('contact_whatsapp','');

        $rootUrl = seo_storefront_root();

        $out  = "# " . $brand . "\n\n";
        if ($tagline !== '') {
            $out .= "> " . $tagline . "\n\n";
        }
        if ($about !== '' && $about !== $tagline) {
            $out .= $about . "\n\n";
        }

        // -- Optional metadata block ---------------------------------------
        $meta_lines = array();
        if ($contactPhone !== '') $meta_lines[] = "Phone: " . $contactPhone;
        if ($contactEmail !== '') $meta_lines[] = "Email: " . $contactEmail;
        if ($whatsapp !== '')     $meta_lines[] = "WhatsApp: " . $whatsapp;
        if ($contactAddr !== '')  $meta_lines[] = "Address: " . preg_replace('/\\s+/', ' ', $contactAddr);
        if (!empty($meta_lines)) {
            $out .= "## Contact\n\n";
            foreach ($meta_lines as $l) {
                $out .= "- " . $l . "\n";
            }
            $out .= "\n";
        }

        // -- Static pages --------------------------------------------------
        $static = seo_static_pages();
        if (!empty($static)) {
            $out .= "## Site\n\n";
            foreach ($static as $p) {
                $out .= "- [" . $p['title'] . "](" . seo_storefront_url($p['path']) . ")";
                if (!empty($p['description'])) {
                    $out .= ": " . $p['description'];
                }
                $out .= "\n";
            }
            $out .= "\n";
        }

        // -- Courses -------------------------------------------------------
        $courses = seo_courses($full ? 5000 : 200);
        if (!empty($courses)) {
            $count = count($courses);
            $out .= "## Courses\n\n";
            $out .= "Live, recorded and offline coaching programmes — currently " . $count . " published.\n\n";
            $cap = $full ? $count : min($count, 50);
            for ($i = 0; $i < $cap; $i++) {
                $c = $courses[$i];
                $line = "- [" . $c['name'] . "](" . seo_storefront_url($c['path']) . ")";
                if (!empty($c['description'])) {
                    $line .= ": " . $c['description'];
                }
                $out .= $line . "\n";
                // Detail pricing & options
                $out .= "  - Base Price: INR " . number_format($c['price'], 2) . " (MRP: INR " . number_format($c['mrp'], 2) . ")\n";
                if ($c['offer_delivery_online'] && $c['price_delivery_online'] > 0) {
                    $out .= "  - Live Online Class Option: INR " . number_format($c['price_delivery_online'], 2) . "\n";
                }
                if ($c['offer_delivery_recording'] && $c['price_delivery_recording'] > 0) {
                    $out .= "  - Recorded Class Option: INR " . number_format($c['price_delivery_recording'], 2) . "\n";
                }
                if ($c['offer_hardcopy_books'] && $c['price_hardcopy_books'] > 0) {
                    $out .= "  - Hardcopy Books Option: INR " . number_format($c['price_hardcopy_books'], 2) . "\n";
                }
                if ($c['offer_extra_validity'] && $c['price_extra_validity'] > 0) {
                    $val_label = !empty($c['extra_validity_label']) ? $c['extra_validity_label'] : ($c['extra_validity_days'] . " days");
                    $out .= "  - Extra Validity Option (" . $val_label . "): INR " . number_format($c['price_extra_validity'], 2) . "\n";
                }
                if ($c['offer_extra_devices'] && $c['price_extra_devices'] > 0) {
                    $out .= "  - Extra Devices Option (up to " . $c['extra_devices_count'] . "): INR " . number_format($c['price_extra_devices'], 2) . "\n";
                }
                // Custom addon groups
                if (!empty($c['addon_groups'])) {
                    foreach ($c['addon_groups'] as $g) {
                        $out .= "  - " . $g['label'] . ":\n";
                        foreach ($g['options'] as $o) {
                            $delta_str = $o['price_delta'] > 0 ? "+" . number_format($o['price_delta'], 2) : number_format($o['price_delta'], 2);
                            $out .= "    * " . $o['label'] . " (Price delta: INR " . $delta_str . ")\n";
                        }
                    }
                }
            }
            if (!$full && $count > $cap) {
                $out .= "- … and " . ($count - $cap) . " more — see [llms-full.txt](" . seo_storefront_url('/llms-full.txt') . ").\n";
            }
            $out .= "\n";
        }

        // -- Free Library --------------------------------------------------
        $library = seo_library_courses($full ? 2000 : 60);
        if (!empty($library)) {
            $out .= "## Free book library\n\n";
            $out .= "Free PDF notes, syllabus and previous-year question papers, organised by course and semester.\n\n";
            foreach ($library as $l) {
                $line = "- [" . $l['name'] . "](" . seo_storefront_url($l['path']) . ")";
                if ($l['resource_count'] > 0) {
                    $line .= ": " . (int) $l['resource_count'] . " resource"
                          . ($l['resource_count'] === 1 ? '' : 's');
                    if ($l['section_count'] > 0) {
                        $line .= " across " . (int) $l['section_count'] . " section"
                              . ($l['section_count'] === 1 ? '' : 's');
                    }
                }
                if (!empty($l['description'])) {
                    $line .= " — " . $l['description'];
                }
                $out .= $line . "\n";
            }
            $out .= "\n";
        }

        // -- Blog ----------------------------------------------------------
        $posts = seo_blog_posts($full ? 2000 : 40);
        if (!empty($posts)) {
            $count = count($posts);
            $out .= "## Blog\n\n";
            $cap = $full ? $count : min($count, 40);
            for ($i = 0; $i < $cap; $i++) {
                $p = $posts[$i];
                $line = "- [" . $p['title'] . "](" . seo_storefront_url($p['path']) . ")";
                if (!empty($p['description'])) {
                    $line .= ": " . $p['description'];
                }
                $out .= $line . "\n";
            }
            if (!$full && $count > $cap) {
                $out .= "- … see the full archive at [/blog](" . seo_storefront_url('/blog') . ").\n";
            }
            $out .= "\n";
        }

        // -- Optional category index --------------------------------------
        if ($full) {
            $cats = seo_blog_categories();
            if (!empty($cats)) {
                $out .= "## Blog categories\n\n";
                foreach ($cats as $c) {
                    $out .= "- [" . $c['name'] . "](" . seo_storefront_url($c['path']) . ")";
                    if (!empty($c['description'])) {
                        $out .= ": " . $c['description'];
                    }
                    $out .= "\n";
                }
                $out .= "\n";
            }
        }

        // -- Pointers ------------------------------------------------------
        $out .= "## Optional\n\n";
        $out .= "- [Sitemap](" . seo_storefront_url('/sitemap.xml') . "): full machine-readable URL index.\n";
        if (!$full) {
            $out .= "- [llms-full.txt](" . seo_storefront_url('/llms-full.txt') . "): expanded variant with every course and post.\n";
        }
        $out .= "- [Robots](" . seo_storefront_url('/robots.txt') . "): crawl rules.\n";
        $out .= "\n";

        $out .= "_Generated " . gmdate('Y-m-d H:i:s') . " UTC by NEX Edu LMS._\n";

        return $out;
    }
}

// =====================================================================
// robots.txt builder
// =====================================================================

if (!function_exists('seo_build_robots_txt')) {
    /**
     * Robots policy for the public storefront. Disallows the SPA's internal
     * cart/checkout/account pages but lets crawlers reach catalog, blog,
     * library and legal pages. References the sitemap and llms.txt so AI
     * crawlers find the index quickly.
     */
    function seo_build_robots_txt()
    {
        $root      = seo_storefront_root();
        $sitemap   = $root . '/sitemap.xml';
        $llms      = $root . '/llms.txt';
        $llms_full = $root . '/llms-full.txt';

        $lines  = array();
        $lines[] = "# robots.txt for " . $root;
        $lines[] = "# Generated by NEX Edu LMS — see Website Builder → SEO";
        $lines[] = "";
        $lines[] = "User-agent: *";
        $lines[] = "Allow: /";
        // Don't crawl personal-area pages.
        $lines[] = "Disallow: /cart";
        $lines[] = "Disallow: /checkout";
        $lines[] = "Disallow: /account";
        $lines[] = "Disallow: /order-tracking?";
        $lines[] = "Disallow: /search?";
        $lines[] = "Disallow: /api/";
        // Search-only query strings shouldn't get duplicated indexes.
        $lines[] = "Disallow: /*?utm_*";
        $lines[] = "Disallow: /*?ref=*";
        $lines[] = "Disallow: /*?gclid=*";
        $lines[] = "Disallow: /*?fbclid=*";
        $lines[] = "";

        // Be friendly to known AI crawlers — we explicitly allow them so the
        // brand shows up in ChatGPT search, Perplexity, Claude, Gemini etc.
        $ai_agents = array('GPTBot', 'OAI-SearchBot', 'ChatGPT-User',
            'PerplexityBot', 'Perplexity-User', 'ClaudeBot', 'Claude-User',
            'anthropic-ai', 'Google-Extended', 'Applebot-Extended',
            'Bytespider', 'Amazonbot', 'CCBot', 'cohere-ai', 'YouBot',
            'meta-externalagent', 'DuckAssistBot');
        foreach ($ai_agents as $ua) {
            $lines[] = "User-agent: " . $ua;
            $lines[] = "Allow: /";
            $lines[] = "Disallow: /cart";
            $lines[] = "Disallow: /checkout";
            $lines[] = "Disallow: /account";
            $lines[] = "Disallow: /api/";
            $lines[] = "";
        }

        $lines[] = "Sitemap: " . $sitemap;
        $lines[] = "# AI discovery (https://llmstxt.org/)";
        $lines[] = "# llms.txt: "      . $llms;
        $lines[] = "# llms-full.txt: " . $llms_full;
        $lines[] = "";

        return implode("\n", $lines);
    }
}

// =====================================================================
// Per-page meta + JSON-LD (for the SPA's <head>)
// =====================================================================

if (!function_exists('seo_meta_for_path')) {
    /**
     * Compute the SEO payload (canonical, OG, Twitter, JSON-LD) for a
     * specific storefront path. The Next.js SPA can call /api/v1/seo/meta?path=…
     * during SSR/ISR to render a fully-compliant <head>.
     */
    function seo_meta_for_path($path)
    {
        $CI =& get_instance();
        $CI->load->helper('website_builder');

        $path = '/' . ltrim((string) $path, '/');
        $brand_name   = (string) wb_get('brand_name',          'NEX Edu Classes');
        $tagline      = (string) wb_get('brand_tagline',       '');
        $title_tpl    = (string) wb_get('seo_title_template',  '%s · ' . $brand_name);
        $default_desc = (string) wb_get('seo_default_desc',    '');
        $default_kw   = (string) wb_get('seo_default_keywords','');
        $logo_url     = seo_image_url((string) wb_get('brand_logo',  ''));
        $og_default   = seo_image_url((string) wb_get('brand_og_image', ''));
        if ($og_default === '') $og_default = $logo_url;
        $twitter_handle = '';
        $twitter_url = (string) wb_get('social_twitter', '');
        if ($twitter_url !== '' && preg_match('~/(@?[A-Za-z0-9_]+)/?$~', $twitter_url, $m)) {
            $twitter_handle = '@' . ltrim($m[1], '@');
        }

        $title       = $brand_name;
        $description = $default_desc !== '' ? $default_desc : $tagline;
        $image       = $og_default;
        $type        = 'website';
        $extra_jsonld = array();
        $breadcrumb_segments = array(array('name' => 'Home', 'path' => '/'));

        // --- Course detail -------------------------------------------------
        if (preg_match('~^/courses/([^/]+)$~', $path, $m)) {
            $slug = $m[1];
            $row  = $CI->db_model->select_data('*', 'courses', array('slug' => $slug, 'is_published' => 1), 1);
            if (!empty($row)) {
                $c     = $row[0];
                $title = (string) $c['course_name'];
                $description = seo_clean_text(!empty($c['short_description']) ? $c['short_description']
                                          : (!empty($c['long_description']) ? $c['long_description'] : ''), 220);
                if ($description === '') $description = $title . ' — coaching by ' . $brand_name;
                if (!empty($c['image']))  $image = seo_image_url('uploads/courses/' . $c['image']);
                $type = 'product';
                $price = $c['sale_price'] !== null ? (float) $c['sale_price']
                       : ($c['online_sale_price'] !== null ? (float) $c['online_sale_price']
                       : ($c['price_regular'] !== null ? (float) $c['price_regular'] : 0.0));
                $currency = (string) wb_get('storefront_currency', 'INR');
                $extra_jsonld[] = array(
                    '@context'    => 'https://schema.org',
                    '@type'       => 'Course',
                    'name'        => $title,
                    'description' => $description,
                    'url'         => seo_storefront_url($path),
                    'image'       => $image,
                    'provider'    => array(
                        '@type' => 'Organization',
                        'name'  => $brand_name,
                        'sameAs'=> seo_storefront_root(),
                    ),
                    'offers'      => array(
                        '@type'         => 'Offer',
                        'price'         => number_format($price, 2, '.', ''),
                        'priceCurrency' => $currency,
                        'availability'  => 'https://schema.org/InStock',
                        'url'           => seo_storefront_url($path),
                    ),
                );
                $breadcrumb_segments[] = array('name' => 'Courses', 'path' => '/courses');
                $breadcrumb_segments[] = array('name' => $title,    'path' => $path);
            }
        }
        // --- Blog post detail ----------------------------------------------
        elseif (preg_match('~^/blog/([^/]+)$~', $path, $m) && $m[1] !== 'category' && $m[1] !== 'tag') {
            $slug = $m[1];
            $row = $CI->db->query("
                SELECT p.*, c.name AS category_name, c.slug AS category_slug
                FROM blog_posts p
                LEFT JOIN blog_categories c ON c.id = p.blog_category_id
                WHERE p.slug = " . $CI->db->escape($slug) . "
                  AND p.status='published' AND p.published_at <= NOW()
                LIMIT 1
            ")->row_array();
            if (!empty($row)) {
                $title = !empty($row['seo_title']) ? (string) $row['seo_title'] : (string) $row['title'];
                $description = !empty($row['seo_description'])
                    ? seo_clean_text($row['seo_description'], 220)
                    : seo_clean_text(!empty($row['excerpt']) ? $row['excerpt'] : (string) $row['content_html'], 220);
                if (!empty($row['cover_image'])) $image = seo_image_url($row['cover_image']);
                $type = 'article';
                $extra_jsonld[] = array(
                    '@context'      => 'https://schema.org',
                    '@type'         => 'Article',
                    'headline'      => $title,
                    'description'   => $description,
                    'image'         => $image,
                    'datePublished' => seo_w3c_datetime($row['published_at']),
                    'dateModified'  => seo_w3c_datetime(!empty($row['updated_at']) ? $row['updated_at'] : $row['published_at']),
                    'mainEntityOfPage' => seo_storefront_url($path),
                    'publisher'     => array(
                        '@type' => 'Organization',
                        'name'  => $brand_name,
                        'logo'  => array('@type' => 'ImageObject', 'url' => $logo_url),
                    ),
                );
                $breadcrumb_segments[] = array('name' => 'Blog', 'path' => '/blog');
                if (!empty($row['category_name']) && !empty($row['category_slug'])) {
                    $breadcrumb_segments[] = array('name' => (string) $row['category_name'],
                                                   'path' => '/blog/category/' . $row['category_slug']);
                }
                $breadcrumb_segments[] = array('name' => $title, 'path' => $path);
            }
        }
        // --- Library course ------------------------------------------------
        elseif (preg_match('~^/free-books/([^/]+)$~', $path, $m)) {
            $slug = $m[1];
            $row = $CI->db_model->select_data('*', 'library_courses', array('slug' => $slug, 'status' => 1), 1);
            if (!empty($row)) {
                $c = $row[0];
                $title = !empty($c['meta_title']) ? (string) $c['meta_title'] : (string) $c['name'];
                $description = !empty($c['meta_description'])
                    ? seo_clean_text($c['meta_description'], 220)
                    : seo_clean_text(!empty($c['description']) ? $c['description'] : '', 220);
                if (!empty($c['cover_image'])) $image = seo_image_url('uploads/library/' . $c['cover_image']);
                $type = 'website';
                $breadcrumb_segments[] = array('name' => 'Free books', 'path' => '/free-books');
                $breadcrumb_segments[] = array('name' => (string) $c['name'], 'path' => $path);
            }
        }
        // --- Static page ---------------------------------------------------
        else {
            foreach (seo_static_pages() as $p) {
                if ($p['path'] === $path) {
                    $title = (string) $p['title'];
                    $description = (string) $p['description'];
                    if ($path !== '/') {
                        $breadcrumb_segments[] = array('name' => $title, 'path' => $path);
                    }
                    break;
                }
            }
        }

        // ---- Fallbacks ---------------------------------------------------
        if ($description === '') $description = $brand_name . ' — ' . $tagline;
        $full_title = $path === '/' ? $brand_name : str_replace('%s', $title, $title_tpl);
        $canonical  = seo_storefront_url($path);

        // ---- Always-on JSON-LD blocks ------------------------------------
        $orgJsonld = array(
            '@context' => 'https://schema.org',
            '@type'    => 'Organization',
            'name'     => $brand_name,
            'url'      => seo_storefront_root(),
            'logo'     => $logo_url,
            'sameAs'   => array_values(array_filter(array(
                wb_get_stored('social_facebook'),
                wb_get_stored('social_youtube'),
                wb_get_stored('social_twitter'),
                wb_get_stored('social_instagram'),
                wb_get_stored('social_linkedin'),
            ))),
        );
        $contactPhone = (string) wb_get('contact_phone', '');
        if ($contactPhone !== '') {
            $orgJsonld['contactPoint'] = array(
                '@type'        => 'ContactPoint',
                'telephone'    => $contactPhone,
                'contactType'  => 'customer support',
                'email'        => (string) wb_get('contact_email', ''),
                'areaServed'   => 'IN',
            );
        }
        $siteJsonld = array(
            '@context'      => 'https://schema.org',
            '@type'         => 'WebSite',
            'name'          => $brand_name,
            'url'           => seo_storefront_root(),
            'potentialAction' => array(
                '@type'       => 'SearchAction',
                'target'      => seo_storefront_url('/courses') . '?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ),
        );
        $breadcrumbJsonld = array(
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => array(),
        );
        foreach ($breadcrumb_segments as $i => $seg) {
            $breadcrumbJsonld['itemListElement'][] = array(
                '@type'    => 'ListItem',
                'position' => $i + 1,
                'name'     => $seg['name'],
                'item'     => seo_storefront_url($seg['path']),
            );
        }

        $jsonld = array_merge(array($orgJsonld, $siteJsonld, $breadcrumbJsonld), $extra_jsonld);

        return array(
            'path'        => $path,
            'canonical'   => $canonical,
            'title'       => $full_title,
            'description' => $description,
            'keywords'    => $default_kw,
            'image'       => $image,
            'site_name'   => $brand_name,
            'locale'      => 'en_IN',
            'opengraph'   => array(
                'type'        => $type,
                'site_name'   => $brand_name,
                'title'       => $full_title,
                'description' => $description,
                'url'         => $canonical,
                'image'       => $image,
                'locale'      => 'en_IN',
            ),
            'twitter'     => array(
                'card'        => $image !== '' ? 'summary_large_image' : 'summary',
                'title'       => $full_title,
                'description' => $description,
                'image'       => $image,
                'site'        => $twitter_handle,
            ),
            'robots'      => 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1',
            'jsonld'      => $jsonld,
            'alternates'  => array(
                'canonical' => $canonical,
            ),
            'verification' => array(
                'google' => (string) wb_get('seo_google_verification', ''),
            ),
        );
    }
}
