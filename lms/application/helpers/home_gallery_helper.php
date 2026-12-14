<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Home page image-galleries helper.
 *
 * The storefront home page renders two admin-curated image rows:
 *
 *   - 'featured'     → Home banners (16:9 images or YouTube videos).
 *   - 'achievements' → Institute gallery for classes, students and events.
 *   - 'achievers'    → Student/result cards in the dedicated Achievers carousel.
 *
 * Persistence lives in `home_gallery_items` (created lazily by
 * storefront_v2_ensure_schema). Files land in `uploads/home_gallery/<key>/`
 * so a buyer-machine deploy can rsync them like the rest of the assets.
 */

if (!function_exists('home_gallery_keys')) {
    function home_gallery_keys()
    {
        return array(
            'hero'         => array('label' => 'Hero Slider Banners (1920x700px wide)', 'ratio' => '16:9'),
            'featured'     => array('label' => 'Home banners (image or YouTube)', 'ratio' => '16:9'),
            'achievements' => array('label' => 'Gallery (classes and students)', 'ratio' => '4:5'),
            'achievers'    => array('label' => 'Our Achievers (results and students)', 'ratio' => '4:5'),
        );
    }
}

if (!function_exists('home_gallery_youtube_id')) {
    /** Return a validated YouTube video id, or an empty string. */
    function home_gallery_youtube_id($value)
    {
        $value = trim((string) $value);
        if ($value === '') return '';
        $parts = @parse_url($value);
        if (!is_array($parts) || empty($parts['host'])) return '';
        $host = strtolower(preg_replace('/^www\./i', '', $parts['host']));
        $id = '';
        if ($host === 'youtu.be') {
            $id = isset($parts['path']) ? trim($parts['path'], '/') : '';
            $id = explode('/', $id)[0];
        } elseif (in_array($host, array('youtube.com', 'm.youtube.com', 'youtube-nocookie.com'), true)) {
            $path = isset($parts['path']) ? trim($parts['path'], '/') : '';
            if ($path === 'watch' && !empty($parts['query'])) {
                parse_str($parts['query'], $query);
                $id = isset($query['v']) ? $query['v'] : '';
            } else {
                $segments = array_values(array_filter(explode('/', $path)));
                if (count($segments) >= 2 && in_array($segments[0], array('embed', 'shorts', 'live'), true)) {
                    $id = $segments[1];
                }
            }
        }
        return preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id) ? $id : '';
    }
}

if (!function_exists('home_gallery_is_valid_key')) {
    function home_gallery_is_valid_key($key)
    {
        $k = is_string($key) ? trim(strtolower($key)) : '';
        return $k !== '' && array_key_exists($k, home_gallery_keys());
    }
}

if (!function_exists('home_gallery_upload_dir')) {
    /**
     * Absolute filesystem path for a gallery's uploads. Auto-creates the
     * directory tree on demand.
     */
    function home_gallery_upload_dir($key)
    {
        if (!home_gallery_is_valid_key($key)) {
            return '';
        }
        $dir = FCPATH . 'uploads/home_gallery/' . $key . '/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }
}

if (!function_exists('home_gallery_image_url')) {
    /**
     * Public URL for a stored gallery image. Stored values are relative paths
     * like `home_gallery/featured/1715260981-launch.jpg`.
     */
    function home_gallery_image_url($rel)
    {
        $rel = trim((string) $rel);
        if ($rel === '') return '';
        if (preg_match('~^https?://~i', $rel)) return $rel;
        return rtrim(base_url(), '/') . '/uploads/' . ltrim($rel, '/');
    }
}

if (!function_exists('home_gallery_items')) {
    /**
     * Return active items for one gallery, ordered by sort_order then id.
     * Each row includes the resolved absolute image URL so the API layer
     * doesn't need to think about it.
     *
     * @param string $key
     * @param int    $limit  0 = no limit
     * @return array<int, array<string, mixed>>
     */
    function home_gallery_items($key, $limit = 0)
    {
        $CI =& get_instance();
        if (!home_gallery_is_valid_key($key)) return array();
        if (!$CI->db->table_exists('home_gallery_items')) return array();
        $CI->db->where('gallery_key', $key)
              ->where('is_active', 1)
              ->order_by('sort_order', 'asc')
              ->order_by('id', 'asc');
        if ((int) $limit > 0) $CI->db->limit((int) $limit);
        $rows = $CI->db->get('home_gallery_items')->result_array();
        $out = array();
        foreach ($rows as $r) {
            $out[] = array(
                'id'        => (int) $r['id'],
                'title'     => (string) $r['title'],
                'caption'   => (string) $r['caption'],
                'image'     => (string) $r['image'],
                'image_url' => home_gallery_image_url($r['image']),
                'link_url'  => (string) $r['link_url'],
                'sort_order'=> (int) $r['sort_order'],
            );
        }
        return $out;
    }
}

if (!function_exists('home_gallery_save_upload')) {
    /**
     * Persist an uploaded image into uploads/home_gallery/<key>/ and return
     * the relative storage path (or '' if no file / validation failed).
     *
     * Validates extension + maximum file size (5 MB) and gives the file a
     * timestamped name so a re-upload of "result.jpg" never silently
     * overwrites the previous one.
     */
    function home_gallery_save_upload($input_field_name, $key)
    {
        if (!home_gallery_is_valid_key($key)) return '';
        if (empty($_FILES[$input_field_name]['tmp_name']) || empty($_FILES[$input_field_name]['name'])) {
            return '';
        }
        $size = (int) $_FILES[$input_field_name]['size'];
        if ($size <= 0 || $size > 5 * 1024 * 1024) return '';

        $orig = $_FILES[$input_field_name]['name'];
        $ext  = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!in_array($ext, array('jpg','jpeg','png','webp','gif'), true)) return '';

        $dir = home_gallery_upload_dir($key);
        if ($dir === '' || !is_dir($dir)) return '';

        // Strip non-portable chars from the filename so URLs stay clean.
        $base = preg_replace('/[^a-z0-9_\-]+/i', '-', pathinfo($orig, PATHINFO_FILENAME));
        $base = trim($base, '-');
        if ($base === '') $base = 'image';
        $base = substr($base, 0, 60);
        $name = time() . '-' . $base . '.' . $ext;

        if (!@move_uploaded_file($_FILES[$input_field_name]['tmp_name'], $dir . $name)) {
            return '';
        }
        $helper_path = APPPATH . 'helpers/webp_upload_helper.php';
        if (is_file($helper_path)) {
            require_once $helper_path;
        }
        if (function_exists('webp_convert_file')) {
            $converted = webp_convert_file($dir . $name, 82, 1920);
            if ($converted !== '' && is_file($converted)) {
                $name = basename($converted);
            }
        }
        return 'home_gallery/' . $key . '/' . $name;
    }
}

if (!function_exists('home_gallery_delete_image_file')) {
    /**
     * Best-effort delete of a stored image from disk. Never throws.
     */
    function home_gallery_delete_image_file($rel)
    {
        $rel = trim((string) $rel);
        if ($rel === '' || preg_match('~^https?://~i', $rel)) return;
        $abs = FCPATH . 'uploads/' . ltrim($rel, '/');
        if (is_file($abs)) @unlink($abs);
    }
}
