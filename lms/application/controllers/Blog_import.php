<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Universal blog importer.
 *
 * Replaces the older one-shot Cli_migrate-based importer with a small set of
 * focused, admin-only AJAX endpoints. Each endpoint is short-lived and always
 * returns JSON, so it survives slow networks and shared-hosting time limits.
 *
 * Modes (all gated by the same admin session check):
 *
 *   POST /blog_import/wp_probe       { url }              -> totals + sanity check
 *   POST /blog_import/wp_batch       { url, page, per }   -> import one page
 *   POST /blog_import/wxr            (multipart: file)    -> WordPress XML export
 *   POST /blog_import/json           { json: "[...]" }    -> JSON paste
 *   POST /blog_import/reset                               -> wipe blog tables
 *
 * Idempotent everywhere — posts are upserted by `slug`.
 */
class Blog_import extends CI_Controller
{
    /** @var bool original db_debug flag, restored on shutdown */
    private $_orig_db_debug = false;

    public function __construct()
    {
        parent::__construct();
        $this->load->helper(array('storefront_v2', 'url'));

        // The importer's contract with the admin UI is "always return JSON".
        // The default `db_debug = TRUE` in application/config/database.php
        // makes CodeIgniter dump a styled HTML error page on the first SQL
        // failure, which the front-end then surfaces as
        //   "Server did not return JSON (HTTP 500): ::selection { background-color: #E13300; ... }"
        // (i.e. the importer looks dead even when the underlying problem is
        // a single column / table mismatch we could surface clearly).
        // Disable it for the lifetime of this request so we can intercept
        // SQL errors via $this->db->error() and return them as JSON.
        $this->_orig_db_debug = isset($this->db->db_debug) ? (bool) $this->db->db_debug : true;
        $this->db->db_debug = false;

        try {
            storefront_v2_ensure_schema($this);
        } catch (Throwable $e) {
            // Defer the failure to the action so we still produce JSON.
            log_message('error', 'Blog_import: schema ensure failed: ' . $e->getMessage());
        } catch (Exception $e) {
            log_message('error', 'Blog_import: schema ensure failed: ' . $e->getMessage());
        }

        @header('Content-Type: application/json; charset=utf-8');
        // The importer can spend a few seconds per page — but we cap it well
        // below typical PHP defaults so a single hung request never blocks
        // the next batch from making progress.
        @set_time_limit(45);
        @ini_set('memory_limit', '512M');
    }

    /**
     * Inspect the last DB error and, if any, throw so the caller can either
     * count it against the per-post error counter or bubble it out as a JSON
     * "batch failed" response. Throwing (rather than `exit`-ing) keeps a
     * single malformed post from killing the whole batch — the per-post
     * try/catch will catch this and the first message lands in $batch.
     */
    private function _abort_on_db_error($context)
    {
        $err = $this->db->error();
        if (!empty($err) && !empty($err['code'])) {
            $msg = trim((string) ($err['message'] ?? '')) ?: 'Database error';
            throw new RuntimeException($context . ': ' . $msg . ' (code ' . (int) $err['code'] . ')');
        }
    }

    /**
     * Capture the first error message seen in a batch so the UI can show
     * the actual cause when "0 new, 0 updated, N errors" comes back.
     */
    private function _record_first_error(array &$batch, $msg)
    {
        if (!isset($batch['last_error']) || $batch['last_error'] === '') {
            $batch['last_error'] = (string) $msg;
        }
    }

    // --------------------------------------------------------------- guards

    private function _gate()
    {
        $uid  = $this->session->userdata('uid');
        $role = $this->session->userdata('role');
        if (empty($uid) || (int) $role !== 1) {
            $this->_fail('Unauthorized', 401);
        }
    }

    private function _ok(array $data = array(), $msg = 'OK')
    {
        echo json_encode(array_merge(array('status' => '1', 'msg' => $msg), $data));
        exit;
    }

    private function _fail($msg, $http = 400, array $extra = array())
    {
        if ($http >= 400) http_response_code($http);
        echo json_encode(array_merge(array('status' => '0', 'msg' => (string) $msg), $extra));
        exit;
    }

    // --------------------------------------------------------------- WP REST

    /**
     * POST /blog_import/wp_probe { url }
     *
     * Fetches `/wp-json/wp/v2/posts?per_page=1` against the given site so the
     * UI can show "found N posts on nexedu.org" before the admin commits to a
     * full import. Also verifies REST is reachable (some installs disable it).
     */
    public function wp_probe()
    {
        try {
            $this->_gate();
            $url = $this->_normalize_wp_url((string) $this->input->post('url', TRUE));
            if ($url === '') {
                $this->_fail('Please enter a valid WordPress site URL.', 422);
            }
            $api = $url . '/wp-json/wp/v2';

            list($body, $headers, $code) = $this->_http_get_full($api . '/posts?per_page=1&_fields=id');
            if ($code !== 200) {
                $this->_fail("Could not reach the WordPress REST API at {$api} (HTTP {$code}). Make sure the site is public and the WP REST API is not disabled.", 502);
            }
            $total = isset($headers['x-wp-total']) ? (int) $headers['x-wp-total'] : 0;
            $totalPages = isset($headers['x-wp-totalpages']) ? (int) $headers['x-wp-totalpages'] : 0;

            $this->_ok(array(
                'site'        => $url,
                'api'         => $api,
                'total_posts' => $total,
                'total_pages' => $totalPages,
            ), $total > 0
                ? "Found {$total} posts on this WordPress site."
                : 'Reached the API, but it has no published posts.');
        } catch (Throwable $e) {
            $this->_fail('Probe failed: ' . $e->getMessage(), 500);
        } catch (Exception $e) {
            $this->_fail('Probe failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /blog_import/wp_batch { url, page, per_page, copy_images }
     *
     * Imports ONE page at a time so the browser can show progress and we
     * never get stuck on a request that times out. The first batch also
     * imports the categories & tags maps and stashes them in the session
     * for later batches.
     *
     * Response:
     *   { status, msg, page, total_pages, done, imported_total,
     *     batch:{new, updated, images_copied} }
     */
    public function wp_batch()
    {
        try {
            $this->_wp_batch_inner();
        } catch (Throwable $e) {
            $this->_fail('Batch failed: ' . $e->getMessage(), 500);
        } catch (Exception $e) {
            $this->_fail('Batch failed: ' . $e->getMessage(), 500);
        }
    }

    private function _wp_batch_inner()
    {
        $this->_gate();
        $url = $this->_normalize_wp_url((string) $this->input->post('url', TRUE));
        if ($url === '') {
            $this->_fail('Missing WordPress URL.', 422);
        }
        $page    = max(1, (int) $this->input->post('page', TRUE));
        $per     = (int) $this->input->post('per_page', TRUE);
        if ($per <= 0 || $per > 50) $per = 10;
        $copy_images = (string) $this->input->post('copy_images', TRUE) !== '0';
        $api = $url . '/wp-json/wp/v2';

        // First page bootstraps the cat / tag maps.
        $sk = 'blog_import_wp:' . md5($url);
        $maps = $this->session->userdata($sk);
        if ($page === 1 || !is_array($maps)) {
            $maps = array(
                'cat' => $this->_wp_pull_terms($api . '/categories', /*as_category*/ true),
                'tag' => $this->_wp_pull_terms($api . '/tags',       /*as_category*/ false),
            );
            $this->session->set_userdata($sk, $maps);
        }

        list($body, $headers, $code) = $this->_http_get_full($api . '/posts?per_page=' . $per . '&page=' . $page . '&_embed=wp:featuredmedia');
        if ($code === 400 && $page > 1) {
            // WP returns 400 once the page is past the end — treat as done.
            $this->session->unset_userdata($sk);
            $this->_ok(array(
                'page'        => $page,
                'total_pages' => $page - 1,
                'done'        => true,
                'batch'       => array('new' => 0, 'updated' => 0, 'images_copied' => 0),
            ), 'Done.');
        }
        if ($code !== 200) {
            $this->_fail("WP REST returned HTTP {$code} for page {$page}.", 502);
        }
        $posts = json_decode($body, true);
        if (!is_array($posts)) {
            $this->_fail('Invalid JSON returned for posts page ' . $page . '.', 502);
        }
        $totalPages = isset($headers['x-wp-totalpages']) ? (int) $headers['x-wp-totalpages'] : $page;

        $batch = array('new' => 0, 'updated' => 0, 'images_copied' => 0, 'errors' => 0);
        foreach ($posts as $p) {
            try {
                $cover = '';
                if ($copy_images) {
                    $cover_url = $this->_wp_extract_cover_url($p);
                    if ($cover_url !== '') {
                        $saved = $this->_download_image($cover_url);
                        if ($saved !== '') {
                            $cover = $saved;
                            $batch['images_copied']++;
                        }
                    }
                }
                $cat_id = null;
                if (!empty($p['categories']) && is_array($p['categories'])) {
                    foreach ($p['categories'] as $wpc) {
                        if (isset($maps['cat'][(int) $wpc])) { $cat_id = (int) $maps['cat'][(int) $wpc]; break; }
                    }
                }
                $tag_ids = array();
                if (!empty($p['tags']) && is_array($p['tags'])) {
                    foreach ($p['tags'] as $wpt) {
                        if (isset($maps['tag'][(int) $wpt])) $tag_ids[] = (int) $maps['tag'][(int) $wpt];
                    }
                }

                $row = array(
                    'title'        => trim((string) ($p['title']['rendered'] ?? '')),
                    'slug'         => trim((string) ($p['slug'] ?? '')),
                    'excerpt'      => trim(strip_tags((string) ($p['excerpt']['rendered'] ?? ''))),
                    'content_html' => $this->_clean_html((string) ($p['content']['rendered'] ?? '')),
                    'cover_image'  => $cover,
                    'category_id'  => $cat_id,
                    'published_at' => !empty($p['date_gmt']) ? gmdate('Y-m-d H:i:s', strtotime($p['date_gmt'] . ' UTC')) : date('Y-m-d H:i:s'),
                );
                $r = $this->_upsert_post($row, $tag_ids);
                if ($r === 'new') $batch['new']++;
                elseif ($r === 'updated') $batch['updated']++;
                elseif ($r === 'skipped_empty') {
                    if (!isset($batch['skipped_empty'])) $batch['skipped_empty'] = 0;
                    $batch['skipped_empty']++;
                }
            } catch (Throwable $e) {
                $batch['errors']++;
                $this->_record_first_error($batch, $e->getMessage());
            } catch (Exception $e) {
                $batch['errors']++;
                $this->_record_first_error($batch, $e->getMessage());
            }
        }

        $done = $page >= $totalPages;
        if ($done) $this->session->unset_userdata($sk);

        $totals = array(
            'categories' => (int) $this->db->count_all_results('blog_categories'),
            'tags'       => (int) $this->db->count_all_results('blog_tags'),
            'posts'      => (int) $this->db->count_all_results('blog_posts'),
        );
        $this->_remember_last_import('wp:' . $url, $totals);

        // If every post in this page failed, surface the underlying SQL/etc
        // error in the top-level message so the admin doesn't have to dig.
        $msg = 'Page ' . $page . ' of ' . $totalPages . ' imported.';
        if (count($posts) > 0 && $batch['new'] === 0 && $batch['updated'] === 0
            && $batch['errors'] === count($posts) && !empty($batch['last_error'])) {
            $msg = 'No posts imported on page ' . $page . '. First error: ' . $batch['last_error'];
        }
        $this->_ok(array(
            'page'        => $page,
            'total_pages' => $totalPages,
            'done'        => $done,
            'batch'       => $batch,
            'totals'      => $totals,
        ), $msg);
    }

    // ------------------------------------------------------------------ WXR

    /**
     * POST /blog_import/wxr  (multipart upload field name: file)
     *
     * Parses a standard "Tools → Export → All content / Posts" WordPress XML
     * file. No network required.
     */
    public function wxr()
    {
        try {
            $this->_wxr_inner();
        } catch (Throwable $e) {
            $this->_fail('XML import failed: ' . $e->getMessage(), 500);
        } catch (Exception $e) {
            $this->_fail('XML import failed: ' . $e->getMessage(), 500);
        }
    }

    private function _wxr_inner()
    {
        $this->_gate();
        if (empty($_FILES['file']) || empty($_FILES['file']['tmp_name'])) {
            $this->_fail('Please attach a WordPress export (.xml) file.', 422);
        }
        if (!class_exists('SimpleXMLElement')) {
            $this->_fail('SimpleXML is not installed on this PHP — use the WP URL importer instead.', 500);
        }
        $tmp = (string) $_FILES['file']['tmp_name'];
        libxml_use_internal_errors(true);
        $xml = simplexml_load_file($tmp, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_BIGLINES);
        if ($xml === false) {
            $this->_fail('Could not parse the XML file. Re-export it from WordPress and try again.', 422);
        }
        $ns = $xml->getNamespaces(true);
        $items = $xml->channel->item;

        $batch = array(
            'new' => 0, 'updated' => 0, 'images_copied' => 0,
            'errors' => 0, 'skipped' => 0, 'skipped_empty' => 0,
        );
        // Capture the first item we couldn't parse so we can surface a useful
        // diagnostic to the admin instead of just "0 new, 41 updated".
        $first_empty_dump = null;
        foreach ($items as $it) {
            $wp = $it->children($ns['wp'] ?? 'http://wordpress.org/export/1.2/');
            $content_ns = $it->children($ns['content'] ?? 'http://purl.org/rss/1.0/modules/content/');
            $excerpt_ns = $it->children($ns['excerpt'] ?? 'http://wordpress.org/export/1.2/excerpt/');
            $type = isset($wp->post_type) ? (string) $wp->post_type : '';
            $status = isset($wp->status) ? (string) $wp->status : '';
            if ($type !== 'post' || ($status !== 'publish' && $status !== 'draft')) {
                $batch['skipped']++; continue;
            }
            try {
                // ── Title ──────────────────────────────────────────────────
                // 1) Default-namespace <title> (the standard WXR location).
                // 2) <wp:post_title> (some legacy / 3rd-party exporters).
                // 3) <dc:title> (Dublin Core fallback used by a few plugins).
                // 4) <wp:post_name> deslugified as the last resort.
                $title = trim((string) $it->title);
                if ($title === '' && isset($wp->post_title)) {
                    $title = trim((string) $wp->post_title);
                }
                if ($title === '' && isset($ns['dc'])) {
                    $dc = $it->children($ns['dc']);
                    if (isset($dc->title)) $title = trim((string) $dc->title);
                }

                // ── Slug ───────────────────────────────────────────────────
                // <wp:post_name> first, then derive from title, then from
                // post_id so we still produce a valid identifier for posts
                // exported without a permalink (rare but happens with
                // Auto-Drafts / scheduled posts).
                $slug = trim((string) ($wp->post_name ?? ''));
                if ($slug === '' && $title !== '') {
                    $slug = storefront_v2_make_slug($title);
                }
                if ($slug === '' && isset($wp->post_id)) {
                    $slug = 'post-' . (int) $wp->post_id;
                }
                if ($title === '' && $slug !== '') {
                    $title = ucwords(str_replace(array('-', '_'), ' ', $slug));
                }

                $content = $this->_clean_html((string) ($content_ns->encoded ?? ''));
                $excerpt = trim(strip_tags((string) ($excerpt_ns->encoded ?? '')));
                if ($excerpt === '' && $content !== '') $excerpt = mb_substr(trim(strip_tags($content)), 0, 280);
                $pub = isset($wp->post_date_gmt) && (string) $wp->post_date_gmt !== '0000-00-00 00:00:00'
                    ? (string) $wp->post_date_gmt
                    : (string) ($wp->post_date ?? date('Y-m-d H:i:s'));

                // Categories + tags from <category domain="category|post_tag" nicename="...">label</category>
                $cat_id = null; $tag_ids = array();
                foreach ($it->category as $c) {
                    $domain   = (string) $c['domain'];
                    $nicename = trim((string) $c['nicename']);
                    $label    = trim((string) $c);
                    if ($label === '') continue;
                    $sl = $nicename !== '' ? $nicename : storefront_v2_make_slug($label);
                    if ($domain === 'category' && $cat_id === null) {
                        $cat_id = $this->_get_or_create_category($label, $sl);
                    } elseif ($domain === 'post_tag') {
                        $tag_ids[] = $this->_get_or_create_tag($label, $sl);
                    }
                }

                $cover = '';
                $cover_url = $this->_wxr_thumb_url($it, $ns);
                if ($cover_url !== '') {
                    $saved = $this->_download_image($cover_url);
                    if ($saved !== '') { $cover = $saved; $batch['images_copied']++; }
                }

                $row = array(
                    'title'        => $title,
                    'slug'         => $slug,
                    'excerpt'      => $excerpt,
                    'content_html' => $content,
                    'cover_image'  => $cover,
                    'category_id'  => $cat_id,
                    'published_at' => date('Y-m-d H:i:s', strtotime($pub)),
                );
                $r = $this->_upsert_post($row, $tag_ids);
                if ($r === 'new') $batch['new']++;
                elseif ($r === 'updated') $batch['updated']++;
                elseif ($r === 'skipped_empty') {
                    $batch['skipped_empty']++;
                    if ($first_empty_dump === null) {
                        $first_empty_dump = array(
                            'reason'    => 'title and slug both blank after parsing',
                            'wp_status' => $status,
                            'wp_type'   => $type,
                            'post_id'   => isset($wp->post_id) ? (int) $wp->post_id : null,
                            'raw_title' => substr((string) $it->title, 0, 120),
                            'raw_slug'  => substr((string) ($wp->post_name ?? ''), 0, 120),
                        );
                    }
                }
            } catch (Throwable $e) {
                $batch['errors']++;
                $this->_record_first_error($batch, $e->getMessage());
            } catch (Exception $e) {
                $batch['errors']++;
                $this->_record_first_error($batch, $e->getMessage());
            }
        }

        $totals = array(
            'categories' => (int) $this->db->count_all_results('blog_categories'),
            'tags'       => (int) $this->db->count_all_results('blog_tags'),
            'posts'      => (int) $this->db->count_all_results('blog_posts'),
        );
        $this->_remember_last_import('wxr:' . basename((string) ($_FILES['file']['name'] ?? 'upload.xml')), $totals);

        $msg = 'XML import finished: ' . $batch['new'] . ' new, ' . $batch['updated'] . ' updated.';
        if ($batch['skipped_empty'] > 0) {
            $msg .= ' ' . $batch['skipped_empty'] . ' skipped (empty title/slug — your WXR may be missing <title> or <wp:post_name> tags).';
        }
        if ($batch['new'] === 0 && $batch['updated'] === 0 && $batch['errors'] > 0
            && !empty($batch['last_error'])) {
            $msg = 'XML import found ' . $batch['errors'] . ' errors. First error: ' . $batch['last_error'];
        }
        if ($first_empty_dump !== null) {
            $batch['first_empty_sample'] = $first_empty_dump;
        }
        $this->_ok(array('done' => true, 'batch' => $batch, 'totals' => $totals), $msg);
    }

    // ----------------------------------------------------------------- JSON

    /**
     * POST /blog_import/json { json: "[ {title, slug?, content, excerpt?, image_url?, category?, tags?, published_at?}, ... ]" }
     *
     * Accepts either a JSON array or a JSON object with `posts: [...]`.
     */
    public function json()
    {
        try {
            $this->_json_inner();
        } catch (Throwable $e) {
            $this->_fail('JSON import failed: ' . $e->getMessage(), 500);
        } catch (Exception $e) {
            $this->_fail('JSON import failed: ' . $e->getMessage(), 500);
        }
    }

    private function _json_inner()
    {
        $this->_gate();
        $raw = (string) $this->input->post('json', FALSE);
        if ($raw === '' && !empty($_FILES['file']['tmp_name'])) {
            $raw = (string) @file_get_contents($_FILES['file']['tmp_name']);
        }
        if (trim($raw) === '') $this->_fail('Paste a JSON array of posts, or upload a .json file.', 422);
        $data = json_decode($raw, true);
        if (!is_array($data)) $this->_fail('Invalid JSON.', 422);
        if (isset($data['posts']) && is_array($data['posts'])) $data = $data['posts'];

        $batch = array('new' => 0, 'updated' => 0, 'images_copied' => 0, 'errors' => 0);
        foreach ($data as $p) {
            if (!is_array($p)) { $batch['errors']++; continue; }
            try {
                $title = trim((string) ($p['title'] ?? ''));
                if ($title === '') { $batch['errors']++; continue; }
                $slug  = trim((string) ($p['slug'] ?? '')) ?: storefront_v2_make_slug($title);
                $content = $this->_clean_html((string) ($p['content'] ?? ($p['content_html'] ?? '')));
                $excerpt = trim((string) ($p['excerpt'] ?? ''));
                if ($excerpt === '' && $content !== '') $excerpt = mb_substr(trim(strip_tags($content)), 0, 280);

                $cover = '';
                $img = trim((string) ($p['image_url'] ?? ($p['cover_image'] ?? '')));
                if ($img !== '' && preg_match('#^https?://#i', $img)) {
                    $saved = $this->_download_image($img);
                    if ($saved !== '') { $cover = $saved; $batch['images_copied']++; }
                }

                $cat_id = null;
                if (!empty($p['category'])) {
                    $cat_id = $this->_get_or_create_category((string) $p['category'], storefront_v2_make_slug((string) $p['category']));
                }
                $tag_ids = array();
                if (!empty($p['tags']) && is_array($p['tags'])) {
                    foreach ($p['tags'] as $t) {
                        $t = trim((string) $t);
                        if ($t !== '') $tag_ids[] = $this->_get_or_create_tag($t, storefront_v2_make_slug($t));
                    }
                }
                $pub = trim((string) ($p['published_at'] ?? ''));
                $row = array(
                    'title'        => $title,
                    'slug'         => $slug,
                    'excerpt'      => $excerpt,
                    'content_html' => $content,
                    'cover_image'  => $cover,
                    'category_id'  => $cat_id,
                    'published_at' => $pub !== '' ? date('Y-m-d H:i:s', strtotime($pub)) : date('Y-m-d H:i:s'),
                );
                $r = $this->_upsert_post($row, $tag_ids);
                if ($r === 'new') $batch['new']++;
                elseif ($r === 'updated') $batch['updated']++;
                elseif ($r === 'skipped_empty') {
                    if (!isset($batch['skipped_empty'])) $batch['skipped_empty'] = 0;
                    $batch['skipped_empty']++;
                }
            } catch (Throwable $e) {
                $batch['errors']++;
                $this->_record_first_error($batch, $e->getMessage());
            } catch (Exception $e) {
                $batch['errors']++;
                $this->_record_first_error($batch, $e->getMessage());
            }
        }
        $totals = array(
            'categories' => (int) $this->db->count_all_results('blog_categories'),
            'tags'       => (int) $this->db->count_all_results('blog_tags'),
            'posts'      => (int) $this->db->count_all_results('blog_posts'),
        );
        $this->_remember_last_import('json', $totals);
        $msg = 'JSON import finished.';
        if ($batch['new'] === 0 && $batch['updated'] === 0 && $batch['errors'] > 0
            && !empty($batch['last_error'])) {
            $msg = 'JSON import had ' . $batch['errors'] . ' errors. First error: ' . $batch['last_error'];
        }
        $this->_ok(array('done' => true, 'batch' => $batch, 'totals' => $totals), $msg);
    }

    /**
     * POST /blog_import/reset  — wipes blog tables (admin escape hatch).
     */
    public function reset()
    {
        try {
            $this->_gate();
            if ((string) $this->input->post('confirm', TRUE) !== 'YES') {
                $this->_fail('Type YES in the confirm field to proceed.', 422);
            }
            $this->db->query('DELETE FROM blog_post_tags');
            $this->db->query('DELETE FROM blog_posts');
            $this->db->query('DELETE FROM blog_tags');
            $this->db->query('DELETE FROM blog_categories');
            $this->_ok(array('totals' => array('categories' => 0, 'tags' => 0, 'posts' => 0)),
                'All blog tables cleared.');
        } catch (Throwable $e) {
            $this->_fail('Reset failed: ' . $e->getMessage(), 500);
        } catch (Exception $e) {
            $this->_fail('Reset failed: ' . $e->getMessage(), 500);
        }
    }

    // -------------------------------------------------------------- helpers

    private function _normalize_wp_url($url)
    {
        $url = trim((string) $url);
        if ($url === '') return '';
        if (!preg_match('#^https?://#i', $url)) $url = 'https://' . $url;
        $url = rtrim(preg_replace('#/wp-json.*$#i', '', $url), '/');
        return preg_match('#^https?://[^/]+#i', $url) ? $url : '';
    }

    private function _wp_pull_terms($endpoint, $as_category)
    {
        $map = array();
        for ($page = 1; $page <= 20; $page++) {
            list($body, $headers, $code) = $this->_http_get_full($endpoint . '?per_page=100&page=' . $page);
            if ($code !== 200) break;
            $rows = json_decode($body, true);
            if (!is_array($rows) || empty($rows)) break;
            foreach ($rows as $r) {
                $wp_id = (int) ($r['id'] ?? 0);
                $name  = trim((string) ($r['name'] ?? ''));
                $slug  = trim((string) ($r['slug'] ?? ''));
                if ($wp_id === 0 || $name === '') continue;
                if ($slug === '') $slug = storefront_v2_make_slug($name);
                $local = $as_category
                    ? $this->_get_or_create_category($name, $slug)
                    : $this->_get_or_create_tag($name, $slug);
                $map[$wp_id] = $local;
            }
            $totalPages = isset($headers['x-wp-totalpages']) ? (int) $headers['x-wp-totalpages'] : 1;
            if ($page >= $totalPages) break;
        }
        return $map;
    }

    private function _get_or_create_category($name, $slug)
    {
        return $this->_get_or_create_term('blog_categories', $name, $slug, 120, 160, true);
    }

    private function _get_or_create_tag($name, $slug)
    {
        return $this->_get_or_create_term('blog_tags', $name, $slug, 80, 120, false);
    }

    /**
     * Get-or-create a taxonomy term row, fixing the long-slug collision that
     * used to crash imports. The previous code SELECTed by the full untruncated
     * slug but INSERTed the slug truncated to the column width, so two source
     * strings whose first N chars matched both:
     *   – missed the SELECT (different full-length slugs)
     *   – tried to INSERT the SAME truncated slug → unique-index violation
     *
     * Now the slug is truncated *first*, so SELECT and INSERT see the same
     * value. If the row exists we reuse it (acceptable for taxonomy terms).
     */
    private function _get_or_create_term($table, $name, $slug, $name_max, $slug_max, $with_status)
    {
        $name = trim((string) $name);
        $slug = trim((string) $slug);
        if ($slug === '') $slug = storefront_v2_make_slug($name !== '' ? $name : 'item');
        // Truncate to fit the schema before any DB lookup.
        $slug = mb_substr($slug, 0, $slug_max);
        if ($slug === '') $slug = 'item';

        $row = $this->db->query('SELECT id FROM `' . $table . '` WHERE slug=' . $this->db->escape($slug))->row_array();
        if ($row) return (int) $row['id'];

        $payload = array(
            'name' => mb_substr($name !== '' ? $name : $slug, 0, $name_max),
            'slug' => $slug,
        );
        if ($with_status) $payload['status'] = 1;
        $this->db->insert($table, $payload);

        // Race: another row landed between our SELECT and INSERT. Re-look-up
        // before bailing so we still succeed on duplicate-key collisions.
        if ((int) $this->db->affected_rows() < 1) {
            $row2 = $this->db->query('SELECT id FROM `' . $table . '` WHERE slug=' . $this->db->escape($slug))->row_array();
            if ($row2) return (int) $row2['id'];
            $this->_abort_on_db_error('Could not create taxonomy term "' . $name . '" in ' . $table);
        }
        return (int) $this->db->insert_id();
    }

    /** @return 'new'|'updated'|'skipped_empty' */
    private function _upsert_post(array $row, array $tag_ids)
    {
        $title = trim((string) $row['title']);
        $slug  = trim((string) $row['slug']);
        // Last-chance recovery: if the importer somehow lost the slug but
        // still has a title (or vice-versa), derive the missing one. Only
        // skip when BOTH are blank — that's a genuinely empty source row.
        if ($title === '' && $slug !== '') {
            $title = ucwords(str_replace(array('-', '_'), ' ', $slug));
        }
        if ($slug === '' && $title !== '') {
            $slug = storefront_v2_make_slug($title);
        }
        if ($title === '' || $slug === '') {
            // Genuine empty — do NOT count as 'updated' (the previous behaviour
            // hid this silently and made imports appear successful when they
            // had actually skipped every post).
            return 'skipped_empty';
        }

        // MySQL strict mode rejects '0000-00-00 00:00:00' and other bogus
        // dates that occasionally appear in WP exports. Coerce anything
        // unparseable to "now" instead of letting it trip a SQL error.
        $pub_raw = (string) ($row['published_at'] ?? '');
        $pub_ts  = $pub_raw !== '' ? @strtotime($pub_raw) : false;
        $pub_at  = ($pub_ts && $pub_ts > 0) ? date('Y-m-d H:i:s', $pub_ts) : date('Y-m-d H:i:s');

        $payload = array(
            'title'            => mb_substr($title, 0, 200),
            'slug'             => mb_substr($slug, 0, 220),
            'excerpt'          => mb_substr((string) $row['excerpt'], 0, 500),
            'content_html'     => (string) $row['content_html'],
            'cover_image'      => (string) ($row['cover_image'] ?? ''),
            'blog_category_id' => $row['category_id'] !== null ? (int) $row['category_id'] : null,
            'status'           => 'published',
            'published_at'     => $pub_at,
            'seo_title'        => mb_substr($title, 0, 180),
            'seo_description'  => mb_substr((string) $row['excerpt'], 0, 280),
        );
        $existing = $this->db->query('SELECT id FROM blog_posts WHERE slug=' . $this->db->escape($payload['slug']))->row_array();
        if ($existing) {
            $post_id = (int) $existing['id'];
            if ($payload['cover_image'] === '') unset($payload['cover_image']);
            $this->db->where('id', $post_id)->update('blog_posts', $payload);
            $this->_abort_on_db_error('Could not update post "' . $payload['slug'] . '"');
            $kind = 'updated';
        } else {
            $this->db->insert('blog_posts', $payload);
            $this->_abort_on_db_error('Could not insert post "' . $payload['slug'] . '"');
            $post_id = (int) $this->db->insert_id();
            $kind = 'new';
        }
        $this->db->where('post_id', $post_id)->delete('blog_post_tags');
        foreach (array_unique($tag_ids) as $tid) {
            $tid = (int) $tid;
            if ($tid <= 0) continue;
            // PRIMARY KEY (post_id, tag_id) — duplicates would error out;
            // INSERT IGNORE is safer for legacy data with repeated tag refs.
            $this->db->query(
                'INSERT IGNORE INTO blog_post_tags (post_id, tag_id) VALUES ('
                . (int) $post_id . ', ' . $tid . ')'
            );
        }
        return $kind;
    }

    private function _wp_extract_cover_url(array $p)
    {
        if (!empty($p['_embedded']['wp:featuredmedia'][0])) {
            $m = $p['_embedded']['wp:featuredmedia'][0];
            if (!empty($m['source_url'])) return (string) $m['source_url'];
        }
        if (!empty($p['jetpack_featured_media_url'])) return (string) $p['jetpack_featured_media_url'];
        return '';
    }

    private function _wxr_thumb_url($item, $ns)
    {
        $wp = $item->children($ns['wp'] ?? 'http://wordpress.org/export/1.2/');
        $thumb_attach_id = null;
        if (isset($wp->postmeta)) {
            foreach ($wp->postmeta as $pm) {
                if ((string) $pm->meta_key === '_thumbnail_id') {
                    $thumb_attach_id = (int) $pm->meta_value;
                    break;
                }
            }
        }
        if (!$thumb_attach_id) return '';
        // The XML lists attachments as separate <item> rows; cheapest path is
        // to just look in the same document.
        $root = $item->xpath('/rss/channel/item');
        foreach ((array) $root as $sib) {
            $sw = $sib->children($ns['wp'] ?? 'http://wordpress.org/export/1.2/');
            if (isset($sw->post_id) && (int) $sw->post_id === $thumb_attach_id && (string) ($sw->post_type ?? '') === 'attachment') {
                return (string) ($sw->attachment_url ?? '');
            }
        }
        return '';
    }

    private function _download_image($url)
    {
        $url = trim((string) $url);
        if ($url === '' || !preg_match('#^https?://#i', $url)) return '';
        $bin = $this->_http_get($url, /*expect_image*/ true);
        if ($bin === null || strlen($bin) < 64) return '';

        $ext = strtolower((string) pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
        $ext = preg_replace('/[^a-z0-9]/i', '', $ext);
        if (!in_array($ext, array('jpg','jpeg','png','webp','gif'), true)) {
            // Sniff content type from magic bytes.
            if (substr($bin, 0, 3) === "\xFF\xD8\xFF") $ext = 'jpg';
            elseif (substr($bin, 0, 8) === "\x89PNG\r\n\x1A\n") $ext = 'png';
            elseif (substr($bin, 0, 6) === 'GIF87a' || substr($bin, 0, 6) === 'GIF89a') $ext = 'gif';
            elseif (substr($bin, 0, 4) === 'RIFF' && substr($bin, 8, 4) === 'WEBP') $ext = 'webp';
            else $ext = 'jpg';
        }

        $dir = FCPATH . 'uploads/blogs/';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $name = 'blog_' . date('Ymd_His') . '_' . substr(md5($url . microtime(true)), 0, 8) . '.' . $ext;
        if (@file_put_contents($dir . $name, $bin) === false) return '';
        // Store the web path (not just the basename) so API consumers build
        // correct URLs: base_url + uploads/blogs/file.jpg — never base_url + file.jpg.
        return 'uploads/blogs/' . $name;
    }

    private function _clean_html($html)
    {
        $html = (string) $html;
        $html = preg_replace('/\[caption[^\]]*\]/i', '', $html);
        $html = str_ireplace('[/caption]', '', $html);
        return trim($html);
    }

    private function _http_get($url, $expect_image = false)
    {
        list($body, , $code) = $this->_http_get_full($url, $expect_image);
        if ($body === false || $code >= 400) return null;
        return $body;
    }

    private function _http_get_full($url, $expect_image = false)
    {
        $headers = array();
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => $expect_image ? 30 : 25,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; NexEdu-BlogImporter/2.0)',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HEADERFUNCTION => function ($_ch, $line) use (&$headers) {
                $p = strpos($line, ':');
                if ($p !== false) {
                    $k = strtolower(trim(substr($line, 0, $p)));
                    $v = trim(substr($line, $p + 1));
                    $headers[$k] = $v;
                }
                return strlen($line);
            },
        ));
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return array($body === false ? '' : (string) $body, $headers, $code);
    }

    private function _remember_last_import($source, array $totals)
    {
        try {
            $this->load->helper('website_builder');
            wb_set('last_blog_import_at',     date('Y-m-d H:i:s'));
            wb_set('last_blog_import_source', (string) $source);
            wb_set('last_blog_import_counts', json_encode($totals));
        } catch (Throwable $e) {
            log_message('error', 'Blog_import _remember_last_import failed: ' . $e->getMessage());
        } catch (Exception $e) {
            log_message('error', 'Blog_import _remember_last_import failed: ' . $e->getMessage());
        }
    }
}
