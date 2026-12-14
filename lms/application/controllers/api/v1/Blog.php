<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Api_v1_Controller.php';

/**
 * Blog API for the public storefront SPA.
 *
 * GET /api/v1/blog/posts                   list (paginated)
 * GET /api/v1/blog/posts/{slug}            single
 * GET /api/v1/blog/categories              list
 * GET /api/v1/blog/categories/{slug}       posts in category
 * GET /api/v1/blog/tags                    list
 * GET /api/v1/blog/tags/{slug}             posts with tag
 */
class Blog extends Api_v1_Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    /* ------------------------------------------------------------------ */
    /* Posts                                                              */
    /* ------------------------------------------------------------------ */

    public function posts()
    {
        if (!$this->db->table_exists('blog_posts')) { $this->ok(array('items' => array(), 'page' => 1, 'per_page' => 0, 'total' => 0)); }
        // pagination() returns an associative array — extract by key, since
        // PHP's list() destructuring does NOT work on associative arrays
        // (the previous "list($page, $per_page, $offset)" gave us NULLs and
        // produced "LIMIT , " SQL, killing the entire blog index endpoint).
        $pg       = $this->pagination(12, 48);
        $page     = (int) $pg['page'];
        $per_page = (int) $pg['per_page'];
        $offset   = (int) $pg['offset'];
        $cat = trim((string) $this->query_param('category'));
        $tag = trim((string) $this->query_param('tag'));
        $q   = trim((string) $this->query_param('q'));

        // We only check if status='published'. We DO NOT check published_at <= NOW()
        // because the admin PHP runs in IST while MySQL runs in UTC, causing 5.5 hours
        // of skew which hides newly published posts. If it's published, it's live!
        $where = "p.status='published'";
        if ($cat !== '') {
            $row = $this->db->query("SELECT id FROM blog_categories WHERE slug=" . $this->db->escape($cat))->row_array();
            if (!empty($row)) $where .= " AND p.blog_category_id = " . (int) $row['id'];
            else              $this->ok(array('items' => array(), 'page' => $page, 'per_page' => $per_page, 'total' => 0));
        }
        if ($tag !== '') {
            $row = $this->db->query("SELECT id FROM blog_tags WHERE slug=" . $this->db->escape($tag))->row_array();
            if (!empty($row)) $where .= " AND p.id IN (SELECT post_id FROM blog_post_tags WHERE tag_id = " . (int) $row['id'] . ")";
            else              $this->ok(array('items' => array(), 'page' => $page, 'per_page' => $per_page, 'total' => 0));
        }
        if ($q !== '') {
            $qe = $this->db->escape_like_str($q);
            $where .= " AND (p.title LIKE '%{$qe}%' OR p.excerpt LIKE '%{$qe}%' OR p.content_html LIKE '%{$qe}%')";
        }

        $total = (int) $this->db->query("SELECT COUNT(*) AS n FROM blog_posts p WHERE $where")->row('n');
        // Force-cast to int so LIMIT can never receive empty/string values.
        $limit_offset = max(0, (int) $offset);
        $limit_count  = max(1, (int) $per_page);
        $rows  = $this->db->query("
            SELECT p.id, p.title, p.slug, p.excerpt, p.cover_image, p.published_at, p.view_count,
                   p.blog_category_id, c.name AS category_name, c.slug AS category_slug,
                   SUBSTRING(p.content_html, 1, 24576) AS _content_probe
            FROM blog_posts p
            LEFT JOIN blog_categories c ON c.id = p.blog_category_id
            WHERE $where
            ORDER BY p.published_at DESC
            LIMIT $limit_offset, $limit_count
        ")->result_array();

        $items = array_map(array($this, 'shape_post_summary'), $rows);
        $this->emit_with_etag(array('items' => $items, 'page' => $page, 'per_page' => $per_page, 'total' => $total), 0);
    }

    public function post($slug = null)
    {
        $slug = (string) $slug;
        if ($slug === '') $this->fail(404, 'NOT_FOUND', 'Post not found');
        if (!$this->db->table_exists('blog_posts')) $this->fail(404, 'NOT_FOUND', 'Post not found');

        $row = $this->db->query("
            SELECT p.*, c.name AS category_name, c.slug AS category_slug
            FROM blog_posts p
            LEFT JOIN blog_categories c ON c.id = p.blog_category_id
            WHERE p.slug = " . $this->db->escape($slug) . "
              AND p.status='published'
            LIMIT 1
        ")->row_array();
        if (empty($row)) $this->fail(404, 'NOT_FOUND', 'Post not found');

        // Best-effort view counter
        $this->db->query("UPDATE blog_posts SET view_count = view_count + 1 WHERE id = " . (int) $row['id']);

        $tags = $this->db->query("
            SELECT t.id, t.name, t.slug
            FROM blog_post_tags pt
            INNER JOIN blog_tags t ON t.id = pt.tag_id
            WHERE pt.post_id = " . (int) $row['id'] . "
        ")->result_array();

        $contentHtml = (string) ($row['content_html'] ?? '');
        $contentHtml = $this->absolutize_content_html_images($contentHtml);
        $cover = $this->resolve_cover_url($row['cover_image'] ?? '', $contentHtml);

        $this->ok(array(
            'id'           => (int) $row['id'],
            'title'        => (string) $row['title'],
            'slug'         => (string) $row['slug'],
            'excerpt'      => (string) ($row['excerpt'] ?? ''),
            'content_html' => $contentHtml,
            'cover_image'  => $cover,
            'published_at' => $row['published_at'],
            'view_count'   => (int) $row['view_count'],
            'category'     => empty($row['category_slug']) ? null : array(
                'id'   => (int) $row['blog_category_id'],
                'name' => (string) $row['category_name'],
                'slug' => (string) $row['category_slug'],
            ),
            'tags'         => $tags,
            'seo'          => array(
                'title'       => $row['seo_title'] ?: $row['title'],
                'description' => $row['seo_description'] ?: $row['excerpt'],
                'keywords'    => $row['seo_keywords'] ?: '',
            ),
        ));
    }

    /* ------------------------------------------------------------------ */
    /* Taxonomies                                                          */
    /* ------------------------------------------------------------------ */

    public function categories()
    {
        if (!$this->db->table_exists('blog_categories')) { $this->ok(array('items' => array())); }
        $rows = $this->db->query("
            SELECT c.id, c.name, c.slug, c.description,
                   (SELECT COUNT(*) FROM blog_posts p WHERE p.blog_category_id = c.id AND p.status='published') AS post_count
            FROM blog_categories c
            WHERE c.status = 1
            ORDER BY c.name ASC
        ")->result_array();
        $this->emit_with_etag(array('items' => $rows), 600);
    }

    public function category($slug = null)
    {
        $this->_redirect_to_posts('category', (string) $slug);
    }

    public function tags()
    {
        if (!$this->db->table_exists('blog_tags')) { $this->ok(array('items' => array())); }
        $rows = $this->db->query("
            SELECT t.id, t.name, t.slug,
                   (SELECT COUNT(*) FROM blog_post_tags pt WHERE pt.tag_id = t.id) AS post_count
            FROM blog_tags t
            ORDER BY t.name ASC
        ")->result_array();
        $this->emit_with_etag(array('items' => $rows), 600);
    }

    public function tag($slug = null)
    {
        $this->_redirect_to_posts('tag', (string) $slug);
    }

    /* ------------------------------------------------------------------ */
    /* Helpers                                                             */
    /* ------------------------------------------------------------------ */

    private function _redirect_to_posts($key, $slug)
    {
        // Re-use posts() with the appropriate filter.
        $_GET[$key] = $slug;
        return $this->posts();
    }

    private function shape_post_summary(array $r)
    {
        $probe = isset($r['_content_probe']) ? (string) $r['_content_probe'] : '';
        unset($r['_content_probe']);

        return array(
            'id'           => (int) $r['id'],
            'title'        => (string) $r['title'],
            'slug'         => (string) $r['slug'],
            'excerpt'      => (string) ($r['excerpt'] ?? ''),
            'cover_image'  => $this->resolve_cover_url($r['cover_image'] ?? '', $probe),
            'published_at' => $r['published_at'],
            'view_count'   => (int) ($r['view_count'] ?? 0),
            'category'     => empty($r['category_slug']) ? null : array(
                'id'   => (int) ($r['blog_category_id'] ?? 0),
                'name' => (string) $r['category_name'],
                'slug' => (string) $r['category_slug'],
            ),
        );
    }

    /**
     * Featured image URL, or first <img> in HTML when cover_image is empty.
     */
    private function resolve_cover_url($stored_cover, $html_probe = '')
    {
        $url = $this->absolute_image_url($stored_cover);
        if ($url !== null) {
            return $url;
        }
        $first = $this->first_img_src_from_html($html_probe);
        return $first !== null ? $first : null;
    }

    private function first_img_src_from_html($html)
    {
        $html = (string) $html;
        if ($html === '' || !preg_match_all('/<img[^>]+src\s*=\s*["\']([^"\']+)["\']/i', $html, $matches)) {
            return null;
        }
        foreach ($matches[1] as $raw) {
            $src = html_entity_decode(trim($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($src === '' || stripos($src, 'data:') === 0) {
                continue;
            }
            $u = $this->absolute_image_url($src);
            if ($u !== null) {
                return $u;
            }
        }
        return null;
    }

    /**
     * Turn stored paths into absolute URLs the browser can load cross-origin
     * from the storefront.
     */
    private function absolute_image_url($path)
    {
        $path = trim((string) $path);
        if ($path === '') {
            return null;
        }
        if (stripos($path, 'data:') === 0) {
            return null;
        }
        if (preg_match('~^https?://~i', $path)) {
            return $this->upgrade_http_to_https_for_our_host($path);
        }
        // Protocol-relative //cdn.example.com/...
        if (strpos($path, '//') === 0) {
            $b = parse_url(rtrim(base_url(), '/'));
            $path = ($b['scheme'] ?? 'https') . ':' . $path;
            return $this->upgrade_http_to_https_for_our_host($path);
        }
        // Legacy importer bug: only the basename was saved; file lives under uploads/blogs/.
        if (strpos($path, '/') === false && preg_match('/\.(jpe?g|png|gif|webp)$/i', $path)) {
            $path = 'uploads/blogs/' . $path;
        }
        return rtrim(base_url(), '/') . '/' . ltrim($path, '/');
    }

    private function upgrade_http_to_https_for_our_host($url)
    {
        $base = parse_url(rtrim(base_url(), '/'));
        $ourHost = isset($base['host']) ? strtolower((string) $base['host']) : '';
        if ($ourHost === '') {
            return $url;
        }
        $host = parse_url($url, PHP_URL_HOST);
        if ($host && strtolower((string) $host) === $ourHost && preg_match('~^http:~i', $url)) {
            return preg_replace('~^http:~i', 'https:', $url);
        }
        return $url;
    }

    /**
     * Fix <img src> in post bodies: protocol-relative URLs, site-relative
     * /uploads/... paths, and http→https for images served from this LMS host
     * (avoids mixed-content blocks on https storefronts).
     */
    private function absolutize_content_html_images($html)
    {
        $html = (string) $html;
        if ($html === '') {
            return $html;
        }
        $base = rtrim(base_url(), '/');
        $parts = parse_url($base);
        $ourHost = isset($parts['host']) ? strtolower((string) $parts['host']) : '';
        $ourScheme = isset($parts['scheme']) ? (string) $parts['scheme'] : 'https';

        return (string) preg_replace_callback(
            '/<img([^>]*?)\ssrc\s*=\s*(["\'])([^"\']*)\2/i',
            function ($m) use ($base, $ourHost, $ourScheme) {
                $before = $m[1];
                $q = $m[2];
                $src = trim(html_entity_decode($m[3], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($src === '') {
                    return $m[0];
                }
                if (strpos($src, '//') === 0) {
                    $src = $ourScheme . ':' . $src;
                } elseif (!preg_match('~^https?://~i', $src)) {
                    if ($src[0] === '/') {
                        $src = $base . $src;
                    } elseif (preg_match('~^uploads/~i', $src)) {
                        $src = $base . '/' . ltrim($src, '/');
                    } elseif (strpos($src, '/') === false && preg_match('/\.(jpe?g|png|gif|webp)$/i', $src)) {
                        $src = $base . '/uploads/blogs/' . $src;
                    }
                }
                if ($ourHost !== '' && preg_match('~^https?://~i', $src)) {
                    $h = parse_url($src, PHP_URL_HOST);
                    if ($h && strtolower((string) $h) === $ourHost && preg_match('~^http:~i', $src)) {
                        $src = preg_replace('~^http:~i', 'https:', $src);
                    }
                }
                return '<img' . $before . ' src=' . $q . htmlspecialchars($src, ENT_QUOTES | ENT_HTML5, 'UTF-8') . $q;
            },
            $html
        );
    }

    private function emit_with_etag(array $payload, $max_age = 300)
    {
        $body = json_encode(array('ok' => true, 'data' => $payload), JSON_UNESCAPED_SLASHES);
        $etag = '"' . md5($body) . '"';
        if ((int) $max_age <= 0) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        } else {
            header('Cache-Control: public, max-age=' . (int) $max_age);
            header('ETag: ' . $etag);
            if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
                $this->output->set_status_header(304);
                return;
            }
        }
        $this->output->set_content_type('application/json; charset=utf-8')->set_output($body);
    }
}
