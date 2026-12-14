<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Api_v1_Controller.php';

/**
 * Public read-only catalog endpoints used by the Next.js storefront.
 *
 * - GET /api/v1/catalog/courses              — paginated list with filters
 * - GET /api/v1/catalog/courses/<slug>     — single course detail (slug or id)
 * - GET /api/v1/catalog/recommendations    — “for you” rows from recent view ids
 * - GET /api/v1/catalog/categories         — top-level + subcategory tree
 * - GET /api/v1/catalog/banners            — homepage carousel cards
 * - GET /api/v1/catalog/achievements       — KPI counts + testimonials
 *
 * List query params (courses): cat, sub, q, sort, page, per_page,
 *   price_min, price_max, mode (live|recorded), sell_online (1),
 *   has_books (1).
 *
 * Recommendations: recent (comma-separated course ids from client localStorage),
 *   limit (default 8, max 24).
 *
 * All responses use Cache-Control: public, max-age=300 + ETag for cheap
 * revalidation by the SPA build.
 */
class Catalog extends Api_v1_Controller
{
    // Catalog drives pricing & availability; keep cache tiny so admin edits
    // reflect quickly on the static-export storefront.
    private $public_cache_seconds = 10;

    /**
     * Courses marked inactive in the LMS (`courses.status = 0`) should not
     * appear on the public storefront. Legacy rows may have NULL status —
     * treat those as active.
     *
     * @param string $alias SQL table alias (e.g. "c")
     */
    private function storefront_course_active_sql($alias = 'c')
    {
        $a = preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', (string) $alias) ? $alias : 'c';
        return " AND ({$a}.`status` IS NULL OR {$a}.`status` = 1 OR {$a}.`status` = '1')";
    }

    // ------------------------------------------------------------------ list

    public function courses()
    {
        $p   = $this->pagination(20, 60);
        $cat = (int) $this->query_param('cat', 0);
        $sub = (int) $this->query_param('sub', 0);
        $q   = trim((string) $this->query_param('q', ''));
        $sort = (string) $this->query_param('sort', 'newest');
        $price_min = (float) $this->query_param('price_min', 0);
        $price_max = (float) $this->query_param('price_max', 0);
        $mode = strtolower(trim((string) $this->query_param('mode', '')));
        $sell_online_only = trim((string) $this->query_param('sell_online', '')) === '1';
        $has_books = trim((string) $this->query_param('has_books', '')) === '1';

        $where = "c.is_published = 1" . $this->storefront_course_active_sql('c');
        if ($cat > 0) {
            $where .= " AND c.cat_id = " . (int) $cat;
        }
        if ($sub > 0) {
            $where .= " AND c.sub_cat_id = " . (int) $sub;
        }
        if ($q !== '') {
            $like = $this->db->escape_like_str($q);
            $where .= " AND (c.course_name LIKE '%{$like}%' OR c.short_description LIKE '%{$like}%')";
        }
        if ($sell_online_only) {
            $where .= " AND c.sell_online = 1";
        }
        if ($has_books) {
            $where .= " AND c.offer_hardcopy_books = 1";
        }
        if ($mode === 'live') {
            $where .= " AND c.offer_delivery_online = 1";
        } elseif ($mode === 'recorded') {
            $where .= " AND c.offer_delivery_recording = 1";
        }
        $eff_price = "COALESCE(NULLIF(c.sale_price,0), NULLIF(c.online_sale_price,0), 0)";
        if ($price_min > 0) {
            $where .= " AND {$eff_price} >= " . (float) $price_min;
        }
        if ($price_max > 0) {
            $where .= " AND {$eff_price} <= " . (float) $price_max;
        }

        $order = "c.created_at DESC, c.id DESC";
        if ($sort === 'price-asc') {
            $order = "COALESCE(NULLIF(c.sale_price,0), c.online_sale_price) ASC, c.id DESC";
        }
        if ($sort === 'price-desc') {
            $order = "COALESCE(NULLIF(c.sale_price,0), c.online_sale_price) DESC, c.id DESC";
        }
        if ($sort === 'name') {
            $order = "c.course_name ASC";
        }

        $count_row = $this->db->query("SELECT COUNT(*) AS n FROM `courses` c WHERE {$where}")->row_array();
        $total = isset($count_row['n']) ? (int) $count_row['n'] : 0;

        $join_bc = ' LEFT JOIN `batch_category` bc ON bc.id = c.cat_id ';
        $join_bs = '';
        $extra_cols = ', bc.name AS cat_name';
        if ($this->db->table_exists('batch_subcategory')) {
            $join_bs = ' LEFT JOIN `batch_subcategory` bs ON bs.id = c.sub_cat_id ';
            $extra_cols .= ', bs.name AS sub_cat_name';
        } else {
            $extra_cols .= ', NULL AS sub_cat_name';
        }

        $rows = $this->db->query("
            SELECT c.id, c.course_name, c.slug, c.image, c.short_description,
                   c.mrp, c.sale_price, c.online_sale_price, c.price_regular,
                   c.cat_id, c.sub_cat_id, c.created_at,
                   c.offer_delivery_online, c.offer_delivery_recording,
                   c.offer_hardcopy_books, c.offer_extra_validity, c.offer_extra_devices
                   {$extra_cols}
            FROM `courses` c
            {$join_bc}
            {$join_bs}
            WHERE {$where}
            ORDER BY {$order}
            LIMIT " . (int) $p['offset'] . ", " . (int) $p['per_page'] . "
        ")->result_array();

        $items = array();
        foreach ($rows as $r) {
            $items[] = $this->shape_course_summary($r);
        }
        $payload = array(
            'items' => $items,
            'meta'  => array(
                'page'        => $p['page'],
                'per_page'    => $p['per_page'],
                'total'       => $total,
                'total_pages' => $p['per_page'] > 0 ? (int) ceil($total / $p['per_page']) : 1,
            ),
        );
        $this->emit_with_etag($payload);
    }

    /**
     * Personalized picks: same category / subcategory as recently viewed courses.
     * Pass ids the SPA stored (e.g. localStorage) as `recent=1,2,3`.
     */
    public function recommendations()
    {
        $raw = trim((string) $this->query_param('recent', ''));
        $limit = (int) $this->query_param('limit', 8);
        $limit = max(1, min(24, $limit));

        $ids = preg_split('~[\s,]+~', $raw, -1, PREG_SPLIT_NO_EMPTY);
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $ids = array_slice($ids, 0, 24);

        $exclude = $ids;
        $cat_ids = array();
        $sub_ids = array();
        if (!empty($ids)) {
            $in = implode(',', $ids);
            $meta = $this->db->query(
                "SELECT DISTINCT cat_id, sub_cat_id FROM `courses` WHERE `id` IN ({$in}) AND `is_published` = 1"
                . " AND (`status` IS NULL OR `status` = 1 OR `status` = '1')"
            )->result_array();
            foreach ((array) $meta as $row) {
                if (!empty($row['cat_id'])) {
                    $cat_ids[] = (int) $row['cat_id'];
                }
                if (!empty($row['sub_cat_id'])) {
                    $sub_ids[] = (int) $row['sub_cat_id'];
                }
            }
            $cat_ids = array_values(array_unique($cat_ids));
            $sub_ids = array_values(array_unique($sub_ids));
        }

        $join_bc = ' LEFT JOIN `batch_category` bc ON bc.id = c.cat_id ';
        $join_bs = '';
        $extra_cols = ', bc.name AS cat_name';
        if ($this->db->table_exists('batch_subcategory')) {
            $join_bs = ' LEFT JOIN `batch_subcategory` bs ON bs.id = c.sub_cat_id ';
            $extra_cols .= ', bs.name AS sub_cat_name';
        } else {
            $extra_cols .= ', NULL AS sub_cat_name';
        }

        $base_select = "
            SELECT c.id, c.course_name, c.slug, c.image, c.short_description,
                   c.mrp, c.sale_price, c.online_sale_price, c.price_regular,
                   c.cat_id, c.sub_cat_id, c.created_at,
                   c.offer_delivery_online, c.offer_delivery_recording,
                   c.offer_hardcopy_books, c.offer_extra_validity, c.offer_extra_devices
                   {$extra_cols}
            FROM `courses` c
            {$join_bc}
            {$join_bs}
        ";

        $picked = array();
        $picked_ids = array();

        $exclude_sql = '';
        if (!empty($exclude)) {
            $exclude_sql = ' AND c.id NOT IN (' . implode(',', $exclude) . ')';
        }

        if (!empty($cat_ids) || !empty($sub_ids)) {
            $tax = array();
            if (!empty($cat_ids)) {
                $tax[] = 'c.cat_id IN (' . implode(',', $cat_ids) . ')';
            }
            if (!empty($sub_ids)) {
                $tax[] = 'c.sub_cat_id IN (' . implode(',', $sub_ids) . ')';
            }
            $tax_sql = '(' . implode(' OR ', $tax) . ')';
            $rows = $this->db->query(
                $base_select . " WHERE c.is_published = 1" . $this->storefront_course_active_sql('c') . " {$exclude_sql} AND {$tax_sql} ORDER BY c.created_at DESC, c.id DESC LIMIT " . ($limit * 3)
            )->result_array();
            foreach ($rows as $r) {
                $cid = (int) $r['id'];
                if (isset($picked_ids[$cid])) {
                    continue;
                }
                $picked_ids[$cid] = true;
                $picked[] = $this->shape_course_summary($r);
                if (count($picked) >= $limit) {
                    break;
                }
            }
        }

        if (count($picked) < $limit) {
            $already = array_merge($exclude, array_keys($picked_ids));
            $already = array_values(array_unique(array_filter(array_map('intval', $already))));
            $fill_exclude = '';
            if (!empty($already)) {
                $fill_exclude = ' AND c.id NOT IN (' . implode(',', $already) . ')';
            }
            $need = $limit - count($picked);
            $rows = $this->db->query(
                $base_select . " WHERE c.is_published = 1" . $this->storefront_course_active_sql('c') . " {$fill_exclude} ORDER BY c.created_at DESC, c.id DESC LIMIT " . ($need * 2)
            )->result_array();
            foreach ($rows as $r) {
                $cid = (int) $r['id'];
                if (isset($picked_ids[$cid])) {
                    continue;
                }
                $picked_ids[$cid] = true;
                $picked[] = $this->shape_course_summary($r);
                if (count($picked) >= $limit) {
                    break;
                }
            }
        }

        $payload = array(
            'items' => $picked,
            'meta'  => array(
                'based_on_recent_count' => count($ids),
                'strategy'            => (count($picked) > 0 && (!empty($cat_ids) || !empty($sub_ids)))
                    ? 'category_match'
                    : 'newest',
            ),
        );
        $this->emit_with_etag($payload);
    }

    // ------------------------------------------------------------------ detail

    public function course($slug_or_id = null)
    {
        $slug_or_id = trim((string) $slug_or_id);
        if ($slug_or_id === '') {
            $this->fail('not_found', 'Course not found.', 404);
        }

        if (ctype_digit($slug_or_id)) {
            $rows = $this->db_model->select_data('*', 'courses', array('id' => (int) $slug_or_id), 1);
        } else {
            $raw_slug = trim((string) $slug_or_id);
            $clean_slug = urldecode($raw_slug);
            $rows = $this->db_model->select_data('*', 'courses', array('slug' => $raw_slug), 1);
            if (empty($rows) && $clean_slug !== $raw_slug) {
                $rows = $this->db_model->select_data('*', 'courses', array('slug' => $clean_slug), 1);
            }
            if (empty($rows)) {
                $rows = $this->db->query("SELECT * FROM `courses` WHERE `slug` = " . $this->db->escape($raw_slug) . " OR `slug` = " . $this->db->escape($clean_slug) . " LIMIT 1")->result_array();
            }
        }

        if (empty($rows)) {
            // Fallback: Check if item belongs to Free E-Library (library_courses)
            $this->load->helper('library');
            if (function_exists('library_get_course_tree')) {
                $lib_course = library_get_course_tree($this, $slug_or_id, true);
                if (!empty($lib_course)) {
                    $detail = array(
                        'id'               => (int) $lib_course['id'],
                        'name'             => (string) $lib_course['name'],
                        'slug'             => (string) $lib_course['slug'],
                        'href'             => '/free-books/' . $lib_course['slug'] . '/',
                        'image'            => !empty($lib_course['cover_image']) ? base_url('uploads/library/' . $lib_course['cover_image']) : '',
                        'short'            => isset($lib_course['description']) ? (string) $lib_course['description'] : '',
                        'long_description' => isset($lib_course['description']) ? (string) $lib_course['description'] : '',
                        'mrp'              => null,
                        'price'            => null,
                        'discount_pct'     => 0,
                        'badges'           => array('Free Library'),
                        'is_free_library'  => true,
                        'options'          => array('modes' => array('live' => false, 'recorded' => false)),
                        'addons'           => array(),
                        'addon_groups'     => array(),
                        'variants'         => array(),
                        'highlights'       => array(),
                        'curriculum'       => array(),
                    );
                    $this->emit_with_etag($detail);
                }
            }
            $this->fail('not_found', 'Course not found.', 404);
        }
        $c = $rows[0];

        // Ordered product media. Keep the legacy cover first so old products
        // automatically receive the richer gallery without data migration.
        $media = array();
        $seen_media = array();
        if (!empty($c['image'])) {
            $cover_name = basename((string) $c['image']);
            $cover_url = base_url('uploads/courses/' . $cover_name);
            $media[] = array('id' => 'cover', 'type' => 'image', 'url' => $cover_url, 'thumbnail_url' => $cover_url);
            $seen_media['image:' . $cover_name] = true;
        }
        if (!empty($c['promo_video_url'])) {
            $video_url = (string) $c['promo_video_url'];
            $media[] = array('id' => 'primary-video', 'type' => 'youtube', 'url' => $video_url);
            $seen_media['video:' . $video_url] = true;
        }
        if ($this->db->table_exists('course_media')) {
            $mrows = $this->db_model->select_data('id,media_type,file_name,video_url,sort_order', 'course_media', array('course_id' => (int) $c['id']), '', array('sort_order', 'asc'));
            foreach ((array) $mrows as $m) {
                $type = strtolower((string) $m['media_type']);
                if ($type === 'image' && !empty($m['file_name'])) {
                    $name = basename((string) $m['file_name']);
                    if (isset($seen_media['image:' . $name])) continue;
                    $url = base_url('uploads/courses/' . $name);
                    $media[] = array('id' => 'media-' . (int) $m['id'], 'type' => 'image', 'url' => $url, 'thumbnail_url' => $url);
                    $seen_media['image:' . $name] = true;
                } elseif ($type === 'youtube' && !empty($m['video_url'])) {
                    $url = (string) $m['video_url'];
                    if (isset($seen_media['video:' . $url])) continue;
                    $media[] = array('id' => 'media-' . (int) $m['id'], 'type' => 'youtube', 'url' => $url);
                    $seen_media['video:' . $url] = true;
                }
            }
        }

        $addons = array();
        if ($this->db->table_exists('course_addons')) {
            $arows = $this->db_model->select_data(
                'id,type,sku,label,price,quantity,meta_json,is_published',
                'course_addons',
                array('course_id' => (int) $c['id'], 'is_published' => 1),
                '',
                array('id', 'asc')
            );
            foreach ((array) $arows as $a) {
                $addons[] = array(
                    'id'       => (int) $a['id'],
                    'type'     => (string) $a['type'],
                    'sku'      => (string) $a['sku'],
                    'label'    => (string) $a['label'],
                    'price'    => (float) $a['price'],
                    'quantity' => (int) $a['quantity'],
                    'meta'     => $a['meta_json'] ? json_decode($a['meta_json'], true) : null,
                );
            }
        }

        $variants = array();
        if ($this->db->table_exists('course_variants')) {
            $vrows = $this->db_model->select_data(
                '*',
                'course_variants',
                array('course_id' => (int) $c['id']),
                '',
                array('id', 'asc')
            );
            foreach ((array) $vrows as $v) {
                $variants[] = array(
                    'id'               => (int) $v['id'],
                    'title'            => (string) $v['title'],
                    'price'            => (float) $v['price'],
                    'discount'         => (float) $v['discount'],
                    'enroll_batch_ids' => json_decode((string) $v['enroll_batch_ids'], true) ?: array()
                );
            }
        }

        $cat = null; $sub = null;
        if (!empty($c['cat_id'])) {
            $r = $this->db_model->select_data('id,name', 'batch_category', array('id' => (int) $c['cat_id']), 1);
            if (!empty($r)) {
                $cat = array('id' => (int) $r[0]['id'], 'name' => (string) $r[0]['name']);
            }
        }
        if (!empty($c['sub_cat_id']) && $this->db->table_exists('batch_subcategory')) {
            $r = $this->db_model->select_data('id,name', 'batch_subcategory', array('id' => (int) $c['sub_cat_id']), 1);
            if (!empty($r)) {
                $sub = array('id' => (int) $r[0]['id'], 'name' => (string) $r[0]['name']);
            }
        }

        $book_modes = isset($c['book_shipping_modes']) && $c['book_shipping_modes'] !== ''
            ? storefront_v2_csv_to_array((string) $c['book_shipping_modes'])
            : array('self_pickup', 'home_delivery');

        // Modern dynamic add-on groups (admin-authored). Falls back to the
        // legacy `offer_*` flags so courses created before the new editor
        // still expose their pricing options to the storefront.
        $addon_groups = storefront_v2_addon_groups_for_course($this, $c);

        $rawJson = isset($c['addon_groups_json']) ? (string) $c['addon_groups_json'] : '';
        $jgroups = $rawJson !== '' ? json_decode($rawJson, true) : null;
        $booksFromJson = is_array($jgroups) && !empty($jgroups)
            && storefront_v2_course_has_physical_book_in_groups(storefront_v2_sanitize_addon_groups($jgroups));
        $ft = storefront_v2_course_row_effective_fulfillment_type($c);
        $booksEnabled = ($ft !== 'digital') && (!empty($c['offer_hardcopy_books']) || $booksFromJson);
        $bookPrice = isset($c['price_hardcopy_books']) ? (float) $c['price_hardcopy_books'] : 0.0;
        if ($booksEnabled && $bookPrice <= 0 && is_array($jgroups) && !empty($jgroups)) {
            $d = storefront_v2_derive_offer_columns_from_addon_groups(storefront_v2_sanitize_addon_groups($jgroups));
            if (!empty($d['price_hardcopy_books'])) {
                $bookPrice = (float) $d['price_hardcopy_books'];
            }
        }

        // Curriculum + highlights JSON (modern editor).
        $highlights = array();
        if (!empty($c['highlights_json'])) {
            $h = json_decode((string) $c['highlights_json'], true);
            if (is_array($h)) {
                foreach ($h as $hh) {
                    $hh = trim((string) $hh);
                    if ($hh !== '') $highlights[] = $hh;
                }
            }
        }
        $curriculum = array();
        if (!empty($c['curriculum_json'])) {
            $cu = json_decode((string) $c['curriculum_json'], true);
            if (is_array($cu)) {
                foreach ($cu as $sec) {
                    if (!is_array($sec)) continue;
                    $title = trim((string) (isset($sec['title']) ? $sec['title'] : ''));
                    $items = array();
                    if (isset($sec['items']) && is_array($sec['items'])) {
                        foreach ($sec['items'] as $it) {
                            $it = trim((string) $it);
                            if ($it !== '') $items[] = $it;
                        }
                    }
                    if ($title !== '' || !empty($items)) {
                        $curriculum[] = array('title' => $title, 'items' => $items);
                    }
                }
            }
        }

        $detail = array_merge($this->shape_course_summary($c), array(
            'media'               => $media,
            'promo_video_url'     => isset($c['promo_video_url']) ? (string) $c['promo_video_url'] : '',
            'long_description'    => isset($c['long_description']) ? (string) $c['long_description'] : '',
            'description'         => isset($c['description']) ? (string) $c['description'] : '',
            'class_size'          => isset($c['class_size']) ? (string) $c['class_size'] : '',
            'time_duration'       => isset($c['time_duration']) ? (string) $c['time_duration'] : '',
            'course_duration'     => isset($c['course_duration']) ? (string) $c['course_duration'] : '',
            'fulfillment_type'    => $ft === 'digital' ? 'digital' : 'shippable',
            'requires_delivery_address' => (int) (isset($c['requires_delivery_address']) ? $c['requires_delivery_address'] : 0) === 1,
            'category'            => $cat,
            'subcategory'         => $sub,
            'seo' => array(
                'title'       => isset($c['seo_title']) ? (string) $c['seo_title'] : (string) $c['course_name'],
                'description' => isset($c['seo_description']) ? (string) $c['seo_description'] : (string) $c['short_description'],
                'keywords'    => isset($c['seo_keywords']) ? (string) $c['seo_keywords'] : '',
            ),
            'options' => array(
                'modes'       => array(
                    'live'      => !empty($c['offer_delivery_online']),
                    'recorded'  => !empty($c['offer_delivery_recording']),
                ),
                'mode_prices' => array(
                    'live'      => isset($c['price_delivery_online']) ? (float) $c['price_delivery_online'] : 0,
                    'recorded'  => isset($c['price_delivery_recording']) ? (float) $c['price_delivery_recording'] : 0,
                ),
                'books'       => array(
                    'enabled'        => $booksEnabled,
                    'price'          => $bookPrice,
                    'shipping_modes' => $book_modes,
                    'required'       => !empty($c['requires_delivery_address']),
                    'home_delivery_fee' => max(0.0, (float) (isset($c['physical_home_delivery_fee']) ? $c['physical_home_delivery_fee'] : 0)),
                ),
                'validity'    => array(
                    'enabled'  => !empty($c['offer_extra_validity']),
                    'price'    => isset($c['price_extra_validity']) ? (float) $c['price_extra_validity'] : 0,
                    'days'     => isset($c['extra_validity_days']) ? (int) $c['extra_validity_days'] : 0,
                    'label'    => isset($c['extra_validity_label']) ? (string) $c['extra_validity_label'] : '',
                ),
                'devices'     => array(
                    'enabled'  => !empty($c['offer_extra_devices']),
                    'price'    => isset($c['price_extra_devices']) ? (float) $c['price_extra_devices'] : 0,
                    'max'      => isset($c['extra_devices_count']) ? (int) $c['extra_devices_count'] : 0,
                ),
            ),
            'addons'       => $addons,
            'addon_groups' => $addon_groups,
            'variants'     => $variants,
            'highlights'   => $highlights,
            'curriculum'   => $curriculum,
            'instructor'   => array(
                'name'     => isset($c['instructor_name']) ? (string) $c['instructor_name'] : '',
                'bio'      => isset($c['instructor_bio'])  ? (string) $c['instructor_bio']  : '',
                'photo'    => isset($c['instructor_photo']) && $c['instructor_photo'] !== '' ? base_url('uploads/courses/' . $c['instructor_photo']) : '',
            ),
            'meta_extra' => array(
                'language' => isset($c['language']) ? (string) $c['language'] : '',
                'level'    => isset($c['level']) ? (string) $c['level'] : '',
            ),
            'convenience_fee' => isset($c['convenience_fee']) ? (float) $c['convenience_fee'] : 0.0,
        ));

        $this->emit_with_etag($detail);
    }

    // ------------------------------------------------------------------ taxonomy

    public function categories()
    {
        // Only show categories/subcategories that have at least one public course,
        // so the storefront filters don't show empty buckets.
        $active = $this->storefront_course_active_sql('c');
        $cats = $this->db->query("
            SELECT bc.id, bc.name
            FROM `batch_category` bc
            WHERE bc.status = 1
              AND EXISTS (
                SELECT 1 FROM `courses` c
                WHERE c.is_published = 1 {$active}
                  AND c.cat_id = bc.id
              )
            ORDER BY bc.id ASC
        ")->result_array();

        $sub_by_cat = array();
        if ($this->db->table_exists('batch_subcategory')) {
            $subs = $this->db->query("
                SELECT bs.id, bs.name, bs.cat_id
                FROM `batch_subcategory` bs
                WHERE bs.status = 1
                  AND EXISTS (
                    SELECT 1 FROM `courses` c
                    WHERE c.is_published = 1 {$active}
                      AND c.sub_cat_id = bs.id
                  )
                ORDER BY bs.id ASC
            ")->result_array();
            foreach ((array) $subs as $s) {
                $cid = (int) $s['cat_id'];
                if (!isset($sub_by_cat[$cid])) {
                    $sub_by_cat[$cid] = array();
                }
                $sub_by_cat[$cid][] = array(
                    'id'   => (int) $s['id'],
                    'name' => (string) $s['name'],
                );
            }
        }

        $tree = array();
        foreach ((array) $cats as $c) {
            $cid = (int) $c['id'];
            $tree[] = array(
                'id'            => $cid,
                'name'          => (string) $c['name'],
                'subcategories' => isset($sub_by_cat[$cid]) ? $sub_by_cat[$cid] : array(),
            );
        }
        $this->emit_with_etag($tree);
    }

    // ------------------------------------------------------------------ banners

    public function banners()
    {
        $rows = $this->db->query("
            SELECT id, course_name, slug, image, short_description, mrp, sale_price, online_sale_price, price_regular, is_contact_only, contact_url, contact_button_label
            FROM `courses`
            WHERE `is_published` = 1
              AND (`status` IS NULL OR `status` = 1 OR `status` = '1')
              AND (`sell_online` = 1 OR `sale_price` IS NOT NULL)
            ORDER BY `created_at` DESC, `id` DESC
            LIMIT 12
        ")->result_array();

        $items = array();
        foreach ($rows as $r) {
            $items[] = $this->shape_course_summary($r);
        }
        $this->emit_with_etag($items);
    }

    // ------------------------------------------------------------------ achievements

    public function achievements()
    {
        $this->load->helper('website_builder');
        $r = $this->db_model->select_data('total_toppers,trusted_students,years_of_histry,testimonial,testi_heading,testi_subheading', 'frontend_details', array('id' => 1), 1);
        $row = !empty($r) ? $r[0] : array();
        $stats = array();
        $toppers = (int) wb_get('achievements_val_toppers', isset($row['total_toppers']) ? $row['total_toppers'] : 0);
        if ($toppers > 0) {
            $stats[] = array('label' => wb_get('achievements_label_toppers', 'Toppers'), 'value' => $toppers);
        }
        $students = (int) wb_get('achievements_val_students', isset($row['trusted_students']) ? $row['trusted_students'] : 0);
        if ($students > 0) {
            $stats[] = array('label' => wb_get('achievements_label_students', 'Students'), 'value' => $students);
        }
        $years = (int) wb_get('achievements_val_years', isset($row['years_of_histry']) ? $row['years_of_histry'] : 0);
        if ($years > 0) {
            $stats[] = array('label' => wb_get('achievements_label_years', 'Years'), 'value' => $years);
        }
        $avg_rating = (float) wb_get('achievements_avg_rating', '0');
        $rating_meta = $avg_rating > 0
            ? array(
                'value' => $avg_rating,
                'label' => (string) wb_get('achievements_avg_rating_label', 'Average Rating'),
            )
            : null;
        $testimonials = array();
        
        $testi_json = wb_get('achievements_testimonials_json', '');
        if ($testi_json !== '') {
            $row['testimonial'] = $testi_json;
        }

        if (!empty($row['testimonial'])) {
            $arr = json_decode($row['testimonial'], true);
            if (is_array($arr)) {
                foreach ($arr as $t) {
                    if (!is_array($t)) continue;
                    $img = !empty($t['image']) ? base_url('uploads/site_data/' . $t['image']) : '';
                    $testimonials[] = array(
                        'name'    => isset($t['name']) ? (string) $t['name'] : '',
                        'role'    => isset($t['role']) ? (string) $t['role'] : (isset($t['designation']) ? (string) $t['designation'] : ''),
                        'message' => isset($t['message']) ? (string) $t['message'] : (isset($t['text']) ? (string) $t['text'] : ''),
                        'image'   => $img,
                    );
                }
            }
        }
        $payload = array(
            'heading'    => wb_get('testi_heading', isset($row['testi_heading']) ? (string) $row['testi_heading'] : 'What our students say'),
            'subheading' => wb_get('testi_subheading', isset($row['testi_subheading']) ? (string) $row['testi_subheading'] : ''),
            'stats'         => $stats,
            'avg_rating'    => $rating_meta,
            'testimonials'  => $testimonials,
        );
        $this->emit_with_etag($payload);
    }

    // ------------------------------------------------------------------ shaping

    private function shape_course_summary($c)
    {
        $img = !empty($c['image']) ? base_url('uploads/courses/' . $c['image']) : '';
        $mrp   = isset($c['mrp']) && (float) $c['mrp'] > 0 ? (float) $c['mrp']
                : (isset($c['price_regular']) ? (float) $c['price_regular'] : 0);
        $price = isset($c['sale_price']) && (float) $c['sale_price'] > 0 ? (float) $c['sale_price']
                : (isset($c['online_sale_price']) ? (float) $c['online_sale_price'] : 0);
        if ($price <= 0 && $mrp > 0) {
            $price = $mrp;
        }
        $slug = isset($c['slug']) && $c['slug'] !== '' ? (string) $c['slug'] : (string) $c['id'];

        $cat = null;
        if (!empty($c['cat_id'])) {
            $cn = isset($c['cat_name']) && $c['cat_name'] !== null && (string) $c['cat_name'] !== ''
                ? (string) $c['cat_name'] : '';
            $cat = array('id' => (int) $c['cat_id']);
            if ($cn !== '') {
                $cat['name'] = $cn;
            }
        }
        $sub = null;
        if (!empty($c['sub_cat_id'])) {
            $sn = isset($c['sub_cat_name']) && $c['sub_cat_name'] !== null && (string) $c['sub_cat_name'] !== ''
                ? (string) $c['sub_cat_name'] : '';
            $sub = array('id' => (int) $c['sub_cat_id']);
            if ($sn !== '') {
                $sub['name'] = $sn;
            }
        }

        $row = array(
            'id'    => (int) $c['id'],
            'name'  => (string) $c['course_name'],
            'slug'  => $slug,
            // The storefront uses `trailingSlash: true` + static export.
            // Without the trailing slash, some shared hosts return 404 for
            // non-existing folders (e.g. /courses/new-course) before the
            // SPA fallback rewrite runs.
            'href'  => '/courses/' . $slug . '/',
            'image' => $img,
            'short' => isset($c['short_description']) ? (string) $c['short_description'] : '',
            'mrp'   => $mrp > 0 ? $mrp : null,
            'price' => $price > 0 ? $price : null,
            'discount_pct' => ($mrp > 0 && $price > 0 && $price < $mrp)
                              ? (int) round((($mrp - $price) / $mrp) * 100)
                              : 0,
            'badges' => $this->course_badges($c),
        );
        if ($cat !== null) {
            $row['category'] = $cat;
        }
        if ($sub !== null) {
            $row['subcategory'] = $sub;
        }
        $cf = isset($c['convenience_fee']) ? (float) $c['convenience_fee'] : 0.0;
        if ($cf > 0) {
            $row['convenience_fee'] = $cf;
        }
        $isContact = !empty($c['is_contact_only']);
        $row['is_contact_only'] = $isContact;
        if ($isContact) {
            $row['contact_url'] = isset($c['contact_url']) ? trim((string) $c['contact_url']) : '';
            $row['contact_button_label'] = isset($c['contact_button_label']) ? trim((string) $c['contact_button_label']) : '';
        }
        return $row;
    }

    private function course_badges($c)
    {
        $b = array();
        if (!empty($c['offer_delivery_online']))   $b[] = 'Live';
        if (!empty($c['offer_delivery_recording'])) $b[] = 'Recorded';
        if (storefront_v2_course_row_effective_fulfillment_type($c) !== 'digital') {
            if (!empty($c['offer_hardcopy_books'])) {
                $b[] = 'Books';
            } else {
                $rawJson = isset($c['addon_groups_json']) ? (string) $c['addon_groups_json'] : '';
                $jg = $rawJson !== '' ? json_decode($rawJson, true) : null;
                if (is_array($jg) && !empty($jg)
                    && storefront_v2_course_has_physical_book_in_groups(storefront_v2_sanitize_addon_groups($jg))) {
                    $b[] = 'Books';
                }
            }
        }
        if (!empty($c['offer_extra_validity']))    $b[] = 'Extended';
        if (!empty($c['offer_extra_devices']))     $b[] = 'Multi-device';
        return $b;
    }

    // ------------------------------------------------------------------ etag

    private function emit_with_etag($payload)
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $etag = '"v1-' . md5($body) . '"';
        if (!headers_sent()) {
            header('Cache-Control: public, max-age=' . (int) $this->public_cache_seconds . ', s-maxage=' . (int) $this->public_cache_seconds);
            header('ETag: ' . $etag);
            header('Content-Type: application/json; charset=utf-8');
        }
        $inm = isset($_SERVER['HTTP_IF_NONE_MATCH']) ? trim($_SERVER['HTTP_IF_NONE_MATCH']) : '';
        if ($inm !== '' && $inm === $etag) {
            http_response_code(304);
            exit;
        }
        echo '{"ok":true,"data":' . $body . '}';
        exit;
    }
}
