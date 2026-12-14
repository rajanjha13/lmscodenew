<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * WordPress -> NEX Edu storefront migration utility.
 *
 * Usage (CodeIgniter CLI on the live server):
 *   php index.php cli_migrate wp                              # pull from live WP REST
 *   php index.php cli_migrate wp https://nexedu.org           # explicit base URL
 *   php index.php cli_migrate wp_redirects                    # rewrite map only
 *
 *   php index.php cli_migrate scrape_import /path/to/scrape   # import LOCAL scraped JSON
 *   php index.php cli_migrate seed_wb                         # seed Website Builder w/ Nex EDU defaults
 *
 * Web-runner (when you can't get a CLI on shared hosting):
 *   GET  /admin/migrate/web_run?token=YOUR_TOKEN&op=wp
 *   GET  /admin/migrate/web_run?token=YOUR_TOKEN&op=scrape_import&path=/abs/path
 *   GET  /admin/migrate/web_run?token=YOUR_TOKEN&op=seed_wb
 *
 * The token must match the `migrate_web_token` row in `general_settings`.
 *
 * All sub-commands are idempotent — running twice updates instead of duplicating.
 */
class Cli_migrate extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!is_cli() && !defined('STDIN')) {
            // Allow web invocation only from localhost OR via the web_run gateway,
            // OR when another admin-gated controller flags itself as the caller
            // (e.g. Ajaxcall::website_builder_import_blogs). Without this last
            // escape hatch the AJAX importer dies inside the constructor and
            // returns HTML to the browser, which surfaces as
            // "SyntaxError: Unexpected end of JSON input" in the admin UI.
            $allow = in_array($this->input->ip_address(), array('127.0.0.1', '::1'), true);
            $allow = $allow || ($this->router->method === 'web_run');
            $allow = $allow || (defined('CLI_MIGRATE_INTERNAL') && CLI_MIGRATE_INTERNAL === true);
            if (!$allow) show_error('CLI only', 403);
        }
        $this->load->helper(array('storefront_v2', 'url'));
        storefront_v2_ensure_schema($this);
    }

    public function index()
    {
        $this->_log("Subcommands:");
        $this->_log("  php index.php cli_migrate wp [base_url]");
        $this->_log("  php index.php cli_migrate wp_redirects");
        $this->_log("  php index.php cli_migrate scrape_import [/abs/path/to/scrape]");
        $this->_log("  php index.php cli_migrate seed_wb");
    }

    /* ===================================================================
     *  Live WordPress importer (network)
     * =================================================================== */

    public function wp($base = 'https://nexedu.org')
    {
        $base = rtrim((string) $base, '/');
        $api  = $base . '/wp-json/wp/v2';
        $this->_log("Migrating from {$base} ...");

        $cat_map = $this->_import_categories_remote($api);
        $tag_map = $this->_import_tags_remote($api);
        $stats   = $this->_import_posts_remote($api, $cat_map, $tag_map);
        $pstats  = $this->_import_pages_remote($api);

        $this->_log("Posts imported / updated: {$stats['imported']}, skipped: {$stats['skipped']}");
        $this->_log("Pages collected to application/cache/wp_pages.json: {$pstats}");
    }

    /* ===================================================================
     *  Local scraped-files importer (offline) — preferred
     * =================================================================== */

    public function scrape_import($path = '')
    {
        $path = $this->_resolve_scrape_dir($path);
        if ($path === '' || !is_dir($path)) {
            $this->_log("ERROR: scrape directory not found.");
            $this->_log("Pass the absolute path: php index.php cli_migrate scrape_import /tmp/scrape");
            return;
        }
        $this->_log("Importing from local scrape folder: {$path}");

        // 1) Categories
        $cat_map = $this->_import_categories_local($path);

        // 2) Tags (paged)
        $tag_map = $this->_import_tags_local($path);

        // 3) Build a media id -> url + local-file map (paged)
        $media_map = $this->_build_media_map($path);

        // 4) Posts
        $stats = $this->_import_posts_local($path, $cat_map, $tag_map, $media_map);

        // 5) Pages dump
        $pstats = $this->_import_pages_local($path);

        $this->_log("");
        $this->_log("=== Summary ===");
        $this->_log("Categories:  " . count($cat_map));
        $this->_log("Tags:        " . count($tag_map));
        $this->_log("Posts:       new={$stats['new']}, updated={$stats['updated']}, skipped={$stats['skipped']}");
        $this->_log("Cover imgs:  copied={$stats['imgs_copied']}, missing={$stats['imgs_missing']}");
        $this->_log("Pages dump:  {$pstats} pages -> application/cache/wp_pages.json");
    }

    /* ===================================================================
     *  Seed Website Builder with Nex EDU defaults (DESIGN_SPEC.md)
     * =================================================================== */

    public function seed_wb()
    {
        $this->load->helper('website_builder');
        $defaults = array(
            // Brand
            'brand_name'              => 'NEX Edu Classes',
            'brand_tagline'           => 'One-Stop Destination For Commerce Students',
            'brand_wordmark_main'     => 'NEX Edu',
            'brand_wordmark_accent'   => 'Classes',

            // Colors (verbatim from scraped DESIGN_SPEC.md)
            'color_brand'             => '#FACC15',
            'color_brand_hover'       => '#FDE047',
            'color_brand_grad_to'     => '#F59E0B',
            'color_brand_glow'        => 'rgba(250,204,21,0.4)',
            'color_accent'            => '#34D399',
            'color_dark_bg'           => '#030712',
            'color_dark_surface'      => 'rgba(255,255,255,0.03)',
            'color_dark_border'       => 'rgba(255,255,255,0.08)',
            'color_dark_text'         => '#F9FAFB',
            'color_dark_muted'        => '#9CA3AF',
            'color_light_bg'          => '#F8FAFC',
            'color_light_surface'     => '#FFFFFF',
            'color_light_border'      => '#E2E8F0',
            'color_light_text'        => '#0F172A',
            'color_light_muted'       => '#475569',
            'color_star'              => '#F59E0B',

            // Typography
            'font_body'               => 'Plus Jakarta Sans',
            'font_heading'            => 'Plus Jakarta Sans',
            'font_footer'             => 'Roboto',
            'font_footer_heading'     => 'Montserrat',

            // Hero
            'hero_badge'              => 'ONE-STOP DESTINATION FOR COMMERCE STUDENTS',
            'hero_search_prefix'      => 'Searching for',
            'hero_search_terms'       => 'BCom, CA CMA, XI & XII Commerce, BSc',
            'hero_cta_primary_label'  => 'Explore Courses',
            'hero_cta_primary_href'   => '/courses',
            'hero_cta_secondary_label'=> 'Free Book Library',
            'hero_cta_secondary_href' => '/free-books',
            'hero_trust_rating'       => '4.5',
            'hero_trust_label'        => 'Trusted by Commerce Students',

            // Footer
            'footer_about'            => 'Shaping Minds, Building Futures. Your reliable partner for college and school coaching in Kolkata.',
            'footer_col2_title'       => 'Courses',
            'footer_col2_links'       => json_encode(array(
                array('label' => 'Courses',          'href' => '/courses'),
                array('label' => 'News & Updates',   'href' => '/blog'),
                array('label' => 'Class Schedules',  'href' => '/courses'),
                array('label' => 'Super Profile',    'href' => '/my-account'),
            ), JSON_UNESCAPED_SLASHES),
            'footer_col3_title'       => 'Useful Links',
            'footer_col3_links'       => json_encode(array(
                array('label' => 'Order Tracking',     'href' => '/order-tracking'),
                array('label' => 'Refund Policy',      'href' => '/refund-policy'),
                array('label' => 'Terms & Conditions', 'href' => '/terms'),
                array('label' => 'Contact Us',         'href' => '/contact'),
                array('label' => 'Privacy Policy',     'href' => '/privacy'),
                array('label' => 'Shipping Policy',    'href' => '/shipping-policy'),
            ), JSON_UNESCAPED_SLASHES),
            'footer_copyright'        => '© ' . date('Y') . ' NEX Edu Classes. | All Rights Reserved.',

            // Contact
            'contact_phone'           => '+91 6290303823',
            'contact_email'           => 'support@nexedu.org',
            'contact_address'         => 'Girish Park, Kolkata, West Bengal',
            'contact_map_url'         => 'https://maps.app.goo.gl/2qMXjc9gqHNDk6Fm6',
            'contact_whatsapp'        => '+916290303823',

            // Social
            'social_youtube'          => 'https://www.youtube.com/@Nexedu_classes',
            'social_instagram'        => 'https://www.instagram.com/nexedu_classes/',
            'social_telegram'         => 'https://t.me/nex_edu',
            'social_whatsapp_chan'    => 'https://whatsapp.com/channel/0029Vb8FQthC6Zvj82kFQH47',
            'social_playstore'        => 'https://play.google.com/store/apps/details?id=com.nexedu.classes',

            // SEO
            'seo_title_template'      => '%s · NEX Edu Classes',
            'seo_default_desc'        => 'A one-stop destination for commerce students — live, recorded and offline coaching for BCom, CA, CMA, BSc and Class XI/XII.',
            'seo_default_keywords'    => 'NEX Edu, NEX Edu Classes, commerce coaching, BCom, CA, CMA, Class 12 Commerce, Kolkata coaching',

            // Storefront
            'storefront_public_url'   => 'https://www.nexedu.org',
            'storefront_currency'     => 'INR',
            'storefront_order_prefix' => 'NEX',
            'storefront_pickup_loc'   => 'Girish Park, Kolkata, West Bengal',
            'storefront_invoice_business'=> 'NEX Edu Classes',
            'storefront_invoice_address' => 'Girish Park, Kolkata, West Bengal',

            // Toggles
            'feature_show_blog'       => '1',
            'feature_show_books'      => '1',
            'feature_show_app_cta'    => '1',
        );

        $written = 0;
        foreach ($defaults as $k => $v) {
            // Only write if currently empty/unset, so admins don't lose customizations.
            $cur = wb_get($k, '');
            if ($cur === '') { wb_set($k, $v); $written++; }
        }
        $this->_log("Website Builder seeded — {$written} fields written (existing values preserved).");
    }

    /* ===================================================================
     *  Web-runner (token-protected) for shared hosting w/o SSH
     * =================================================================== */

    public function web_run()
    {
        $token_in = trim((string) ($this->input->get('token') ?: $this->input->post('token')));
        $row = $this->db_model->select_data('velue_text', 'general_settings', array('key_text' => 'migrate_web_token'), 1);
        $expected = !empty($row) ? trim((string) $row[0]['velue_text']) : '';
        if ($expected === '' || strlen($expected) < 8 || !hash_equals($expected, $token_in)) {
            show_error('Invalid migrate token. Set `migrate_web_token` in general_settings (min 8 chars).', 403);
        }
        $op = trim((string) ($this->input->get('op') ?: 'help'));
        header('Content-Type: text/plain; charset=utf-8');
        echo "[migrate web_run] op={$op}\n\n";
        switch ($op) {
            case 'wp':
                $this->wp($this->input->get('base') ?: 'https://nexedu.org');
                break;
            case 'wp_redirects':
                $this->wp_redirects();
                break;
            case 'scrape_import':
                $this->scrape_import((string) $this->input->get('path'));
                break;
            case 'seed_wb':
                $this->seed_wb();
                break;
            default:
                $this->index();
        }
    }

    /* ===================================================================
     *  Redirect-map only
     * =================================================================== */

    public function wp_redirects()
    {
        $rows = array();
        if ($this->db->table_exists('blog_posts')) {
            $rows = $this->db->query("SELECT slug FROM blog_posts ORDER BY id ASC")->result_array();
        }
        $lines = array(
            "# Generated by Cli_migrate::wp_redirects on " . date('c'),
            "# Use this with mod_rewrite / .htaccess to 301 old WP URLs to the new Next.js SPA.",
        );
        foreach ($rows as $r) $lines[] = "/{$r['slug']}/  /blog/{$r['slug']}/  301";
        $path = APPPATH . 'cache/wp_redirects.map';
        if (!is_dir(dirname($path))) @mkdir(dirname($path), 0775, true);
        file_put_contents($path, implode(PHP_EOL, $lines) . PHP_EOL);

        $hta = array('<IfModule mod_rewrite.c>', '  RewriteEngine On');
        foreach ($rows as $r) {
            $slug = preg_quote((string) $r['slug'], '/');
            $hta[] = "  RewriteRule ^{$slug}/?$ /blog/{$r['slug']}/ [R=301,L]";
        }
        $hta[] = '</IfModule>';
        file_put_contents(APPPATH . 'cache/wp_redirects.htaccess', implode(PHP_EOL, $hta) . PHP_EOL);
        $this->_log("Wrote " . count($rows) . " redirects to application/cache/wp_redirects.{map,htaccess}");
    }

    /* ===================================================================
     *  --- Internals: REMOTE (live WP) variants
     * =================================================================== */

    private function _import_categories_remote($api)
    {
        $map = array();
        $page = 1;
        do {
            $rows = $this->_get_json("{$api}/categories?per_page=100&page={$page}");
            if (!is_array($rows) || count($rows) === 0) break;
            foreach ($rows as $c) $this->_apply_category($c, $map);
            $page++;
        } while (count($rows) === 100);
        $this->_log("Categories mapped: " . count($map));
        return $map;
    }

    private function _import_tags_remote($api)
    {
        $map = array();
        $page = 1;
        do {
            $rows = $this->_get_json("{$api}/tags?per_page=100&page={$page}");
            if (!is_array($rows) || count($rows) === 0) break;
            foreach ($rows as $t) $this->_apply_tag($t, $map);
            $page++;
        } while (count($rows) === 100);
        $this->_log("Tags mapped: " . count($map));
        return $map;
    }

    private function _import_posts_remote($api, array $cat_map, array $tag_map)
    {
        $imported = 0; $skipped = 0; $page = 1;
        do {
            $url  = "{$api}/posts?per_page=50&page={$page}&_embed=wp:term,wp:featuredmedia&context=view&status=publish";
            $rows = $this->_get_json($url);
            if (!is_array($rows) || count($rows) === 0) break;
            foreach ($rows as $p) {
                $cover_url = !empty($p['_embedded']['wp:featuredmedia'][0]['source_url'])
                    ? (string) $p['_embedded']['wp:featuredmedia'][0]['source_url'] : '';
                $cover = $cover_url !== '' ? $this->_download_cover($cover_url) : '';
                $r = $this->_persist_post($p, $cat_map, $tag_map, $cover);
                if ($r['ok']) $imported++; else $skipped++;
            }
            $page++;
        } while (count($rows) === 50);
        return array('imported' => $imported, 'skipped' => $skipped);
    }

    private function _import_pages_remote($api)
    {
        $page = 1; $pages = array();
        do {
            $rows = $this->_get_json("{$api}/pages?per_page=50&page={$page}&context=view&status=publish");
            if (!is_array($rows) || count($rows) === 0) break;
            foreach ($rows as $p) $pages[] = $this->_shape_page($p);
            $page++;
        } while (count($rows) === 50);
        return $this->_write_pages_dump($pages);
    }

    /* ===================================================================
     *  --- Internals: LOCAL (scraped JSON) variants
     * =================================================================== */

    private function _resolve_scrape_dir($path)
    {
        $path = trim((string) $path);
        if ($path !== '' && is_dir($path)) return rtrim($path, "/\\");
        // Try common bundled locations
        $candidates = array(
            APPPATH . 'seed/scrape',
            FCPATH  . 'application/seed/scrape',
            FCPATH  . 'scrape',
            FCPATH  . '../scrape',
            FCPATH  . '../nexedu_public_site/scrape',
            FCPATH  . '../nexedu public site/scrape',
        );
        foreach ($candidates as $c) if (is_dir($c)) return rtrim($c, "/\\");
        return '';
    }

    private function _import_categories_local($base)
    {
        $map  = array();
        $file = $base . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'categories.json';
        if (!file_exists($file)) { $this->_log("- categories.json missing"); return $map; }
        $rows = json_decode((string) file_get_contents($file), true);
        if (!is_array($rows)) return $map;
        foreach ($rows as $c) $this->_apply_category($c, $map);
        $this->_log("Categories mapped: " . count($map));
        return $map;
    }

    private function _import_tags_local($base)
    {
        $map  = array();
        $dir  = $base . DIRECTORY_SEPARATOR . 'api';
        // tags.json (page 1) + tags_p2..p6.json
        $files = array($dir . DIRECTORY_SEPARATOR . 'tags.json');
        for ($i = 2; $i <= 20; $i++) {
            $f = $dir . DIRECTORY_SEPARATOR . "tags_p{$i}.json";
            if (file_exists($f)) $files[] = $f;
        }
        foreach ($files as $f) {
            if (!file_exists($f)) continue;
            $rows = json_decode((string) file_get_contents($f), true);
            if (!is_array($rows)) continue;
            foreach ($rows as $t) $this->_apply_tag($t, $map);
        }
        $this->_log("Tags mapped: " . count($map));
        return $map;
    }

    /**
     * @return array  wp_media_id => array('source_url'=>..., 'local_basename'=>...)
     */
    private function _build_media_map($base)
    {
        $map  = array();
        $dir  = $base . DIRECTORY_SEPARATOR . 'api';
        for ($i = 1; $i <= 20; $i++) {
            $f = $dir . DIRECTORY_SEPARATOR . "media_p{$i}.json";
            if (!file_exists($f)) continue;
            $rows = json_decode((string) file_get_contents($f), true);
            if (!is_array($rows)) continue;
            foreach ($rows as $m) {
                $id = (int) ($m['id'] ?? 0);
                $url = (string) ($m['source_url'] ?? '');
                if ($id > 0 && $url !== '') {
                    $map[$id] = array('source_url' => $url, 'local_basename' => basename(parse_url($url, PHP_URL_PATH) ?: ''));
                }
            }
        }
        $this->_log("Media indexed: " . count($map));
        return $map;
    }

    private function _import_posts_local($base, array $cat_map, array $tag_map, array $media_map)
    {
        $stats = array('new' => 0, 'updated' => 0, 'skipped' => 0, 'imgs_copied' => 0, 'imgs_missing' => 0);
        $dir  = $base . DIRECTORY_SEPARATOR . 'api';
        $img_src_dir = $base . DIRECTORY_SEPARATOR . 'images';

        for ($i = 1; $i <= 20; $i++) {
            $f = $dir . DIRECTORY_SEPARATOR . "posts_p{$i}.json";
            if (!file_exists($f)) continue;
            $rows = json_decode((string) file_get_contents($f), true);
            if (!is_array($rows)) continue;

            foreach ($rows as $p) {
                $cover = '';
                $fm = (int) ($p['featured_media'] ?? 0);
                if ($fm > 0 && isset($media_map[$fm])) {
                    $local = $this->_copy_local_image($img_src_dir, $media_map[$fm]['local_basename'], $media_map[$fm]['source_url']);
                    if ($local !== '') { $cover = $local; $stats['imgs_copied']++; }
                    else { $stats['imgs_missing']++; }
                }
                $r = $this->_persist_post($p, $cat_map, $tag_map, $cover);
                if ($r['ok']) {
                    if ($r['existing']) $stats['updated']++; else $stats['new']++;
                } else {
                    $stats['skipped']++;
                }
            }
        }
        return $stats;
    }

    private function _import_pages_local($base)
    {
        $dir   = $base . DIRECTORY_SEPARATOR . 'api';
        $pages = array();
        for ($i = 1; $i <= 20; $i++) {
            $f = $dir . DIRECTORY_SEPARATOR . "pages_p{$i}.json";
            if (!file_exists($f)) continue;
            $rows = json_decode((string) file_get_contents($f), true);
            if (!is_array($rows)) continue;
            foreach ($rows as $p) $pages[] = $this->_shape_page($p);
        }
        return $this->_write_pages_dump($pages);
    }

    /**
     * Copy from <scrape>/images/<basename> to /uploads/blog/wp/. Falls back to
     * downloading from $url if the file isn't in the local images folder.
     */
    private function _copy_local_image($src_dir, $basename, $remote_url = '')
    {
        if ($basename === '') return '';
        $dest_dir = FCPATH . 'uploads/blog/wp/';
        if (!is_dir($dest_dir)) @mkdir($dest_dir, 0775, true);
        $dest = $dest_dir . $basename;
        if (file_exists($dest)) return 'uploads/blog/wp/' . $basename;

        $src = rtrim($src_dir, "/\\") . DIRECTORY_SEPARATOR . $basename;
        if (file_exists($src)) {
            if (@copy($src, $dest)) return 'uploads/blog/wp/' . $basename;
        }
        if ($remote_url !== '') {
            $bin = $this->_get_binary($remote_url);
            if ($bin !== null && @file_put_contents($dest, $bin) !== false) {
                return 'uploads/blog/wp/' . $basename;
            }
        }
        return '';
    }

    private function _download_cover($url)
    {
        $dir = FCPATH . 'uploads/blog/wp/';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $name = basename(parse_url($url, PHP_URL_PATH) ?: 'cover.jpg');
        if ($name === '') $name = 'cover_' . md5($url) . '.jpg';
        $local = $dir . $name;
        if (!file_exists($local)) {
            $bin = $this->_get_binary($url);
            if ($bin === null) return '';
            file_put_contents($local, $bin);
        }
        return 'uploads/blog/wp/' . $name;
    }

    /* ===================================================================
     *  --- Internals: shared persisters
     * =================================================================== */

    private function _apply_category($c, array &$map)
    {
        $name = trim((string) ($c['name'] ?? ''));
        $slug = trim((string) ($c['slug'] ?? storefront_v2_make_slug($name)));
        if ($name === '' || $slug === '' || strtolower($slug) === 'uncategorized') return;
        $existing = $this->db->query("SELECT id FROM blog_categories WHERE slug=" . $this->db->escape($slug))->row_array();
        if ($existing) { $map[(int) $c['id']] = (int) $existing['id']; return; }
        $this->db->insert('blog_categories', array(
            'name'        => $name,
            'slug'        => $slug,
            'description' => trim(strip_tags((string) ($c['description'] ?? ''))),
            'status'      => 1,
        ));
        $map[(int) $c['id']] = (int) $this->db->insert_id();
    }

    private function _apply_tag($t, array &$map)
    {
        $name = trim((string) ($t['name'] ?? ''));
        $slug = trim((string) ($t['slug'] ?? storefront_v2_make_slug($name)));
        if ($name === '' || $slug === '') return;
        $existing = $this->db->query("SELECT id FROM blog_tags WHERE slug=" . $this->db->escape($slug))->row_array();
        if ($existing) { $map[(int) $t['id']] = (int) $existing['id']; return; }
        $this->db->insert('blog_tags', array('name' => $name, 'slug' => $slug));
        $map[(int) $t['id']] = (int) $this->db->insert_id();
    }

    /**
     * @return array{ok:bool, existing:bool, post_id:int}
     */
    private function _persist_post(array $p, array $cat_map, array $tag_map, $cover)
    {
        $title = trim((string) ($p['title']['rendered'] ?? ''));
        $slug  = trim((string) ($p['slug'] ?? storefront_v2_make_slug($title)));
        if ($title === '' || $slug === '') return array('ok' => false, 'existing' => false, 'post_id' => 0);

        $content = $this->_clean_html((string) ($p['content']['rendered'] ?? ''));
        $excerpt = trim(strip_tags((string) ($p['excerpt']['rendered'] ?? '')));
        if ($excerpt === '' && $content !== '') {
            $excerpt = mb_substr(trim(strip_tags($content)), 0, 280);
        }

        $cat_id = null;
        if (!empty($p['categories']) && is_array($p['categories'])) {
            foreach ($p['categories'] as $wp_cid) {
                if (isset($cat_map[(int) $wp_cid])) { $cat_id = (int) $cat_map[(int) $wp_cid]; break; }
            }
        }
        $pub_at = !empty($p['date_gmt']) ? gmdate('Y-m-d H:i:s', strtotime($p['date_gmt'] . ' UTC')) : date('Y-m-d H:i:s');

        $row = array(
            'title'            => $title,
            'slug'             => $slug,
            'excerpt'          => $excerpt,
            'content_html'     => $content,
            'cover_image'      => $cover,
            'blog_category_id' => $cat_id,
            'status'           => 'published',
            'published_at'     => $pub_at,
            'seo_title'        => $title,
            'seo_description'  => mb_substr($excerpt, 0, 280),
        );

        $existing = $this->db->query("SELECT id FROM blog_posts WHERE slug=" . $this->db->escape($slug))->row_array();
        if ($existing) {
            $post_id = (int) $existing['id'];
            // Don't blank an existing cover with an empty new one.
            if ($cover === '') unset($row['cover_image']);
            $this->db->where('id', $post_id)->update('blog_posts', $row);
            $was_existing = true;
        } else {
            $this->db->insert('blog_posts', $row);
            $post_id = (int) $this->db->insert_id();
            $was_existing = false;
        }

        $this->db->where('post_id', $post_id)->delete('blog_post_tags');
        if (!empty($p['tags']) && is_array($p['tags'])) {
            foreach ($p['tags'] as $wp_tid) {
                if (isset($tag_map[(int) $wp_tid])) {
                    $this->db->insert('blog_post_tags', array('post_id' => $post_id, 'tag_id' => (int) $tag_map[(int) $wp_tid]));
                }
            }
        }
        $this->_log(' ' . ($was_existing ? '~' : '+') . " {$slug}");
        return array('ok' => true, 'existing' => $was_existing, 'post_id' => $post_id);
    }

    private function _shape_page(array $p)
    {
        return array(
            'id'      => (int) ($p['id'] ?? 0),
            'title'   => (string) ($p['title']['rendered']   ?? ''),
            'slug'    => (string) ($p['slug'] ?? ''),
            'content' => $this->_clean_html((string) ($p['content']['rendered'] ?? '')),
            'date'    => (string) ($p['date'] ?? ''),
            'link'    => (string) ($p['link'] ?? ''),
        );
    }

    private function _write_pages_dump(array $pages)
    {
        if (!is_dir(APPPATH . 'cache')) @mkdir(APPPATH . 'cache', 0775, true);
        file_put_contents(
            APPPATH . 'cache/wp_pages.json',
            json_encode($pages, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );
        return count($pages);
    }

    private function _clean_html($html)
    {
        $html = (string) $html;
        // Strip caption shortcodes WP injects in REST output.
        $html = preg_replace('/\[caption[^\]]*\]/i', '', $html);
        $html = str_ireplace('[/caption]', '', $html);
        return trim($html);
    }

    private function _get_json($url)
    {
        $body = $this->_http_get($url);
        if ($body === null) return array();
        $j = json_decode($body, true);
        return is_array($j) ? $j : array();
    }

    private function _get_binary($url) { return $this->_http_get($url); }

    private function _http_get($url)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; NexEdu-Migrator/1.1)',
            CURLOPT_SSL_VERIFYPEER => true,
        ));
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
        if ($body === false || $code >= 400) {
            $this->_log("HTTP {$code} for {$url} :: {$err}");
            return null;
        }
        return $body;
    }

    private function _log($msg)
    {
        if (php_sapi_name() === 'cli') fwrite(STDOUT, $msg . PHP_EOL);
        else echo htmlspecialchars($msg, ENT_QUOTES) . "<br>\n";
    }
}
