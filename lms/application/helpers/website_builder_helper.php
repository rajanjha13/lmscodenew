<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Website Builder helper.
 *
 * The Nex EDU LMS doubles as a white-label product — every buyer (institute /
 * teacher) gets to brand their public storefront from the admin panel without
 * touching code. All tokens are persisted in the existing `general_settings`
 * key/value table under the `wb_*` namespace and surfaced through
 * `/api/v1/site/settings` so the Next.js storefront can render them.
 *
 * To add a new field:
 *   1. Append it to wb_field_groups() with sensible defaults.
 *   2. Reference it in /api/v1/site/settings (Site::settings).
 *   3. Read it from `wb_get('your_key', 'default')` anywhere on the LMS side.
 */

if (!function_exists('wb_table_check')) {
    function wb_table_check($CI)
    {
        // Reuse general_settings (key_text/velue_text). It's guaranteed to exist
        // because the LMS bootstraps it. No DDL needed.
        return $CI->db->table_exists('general_settings');
    }
}

if (!function_exists('wb_schema_default')) {
    /**
     * Look up a field's hard-coded default from wb_field_groups(). Memoised so
     * we don't rebuild the schema on every read. Returns null if the key isn't
     * declared in the schema.
     */
    function wb_schema_default($key)
    {
        static $defaults = null;
        if ($defaults === null) {
            $defaults = array();
            if (function_exists('wb_field_groups')) {
                foreach (wb_field_groups() as $k => $meta) {
                    $defaults[$k] = isset($meta['default']) ? $meta['default'] : '';
                }
            }
        }
        return array_key_exists($key, $defaults) ? $defaults[$key] : null;
    }
}

if (!function_exists('wb_get')) {
    /**
     * Read a single Website Builder value with a 3-tier fallback:
     *   1. The value saved in `general_settings.wb_<key>`.
     *   2. The schema default declared in wb_field_groups() (so brand-new
     *      installs render the curated copy without forcing the admin to
     *      open Website Builder and click Save first).
     *   3. The caller-supplied $default.
     */
    function wb_get($key, $default = '')
    {
        $CI =& get_instance();
        if (wb_table_check($CI)) {
            $row = $CI->db_model->select_data('velue_text', 'general_settings', array('key_text' => 'wb_' . $key), 1);
            if (!empty($row)) {
                $val = (string) $row[0]['velue_text'];
                if ($val !== '') return $val;
            }
        }
        if ((string) $default !== '') return $default;
        $schema = wb_schema_default($key);
        if ($schema !== null && $schema !== '') return $schema;
        return $default;
    }
}

if (!function_exists('wb_get_json')) {
    /**
     * Read a JSON-encoded value (array/object). Falls back to the schema
     * default (decoded) before the caller's $default — so admin-curated
     * arrays like the home page FAQs render out-of-the-box.
     */
    function wb_get_json($key, $default = array())
    {
        $raw = wb_get($key, '');
        if ($raw !== '') {
            $j = json_decode($raw, true);
            if (is_array($j)) return $j;
        }
        // Try the schema default explicitly (might be a JSON string we can
        // decode, or already an array).
        $schema = wb_schema_default($key);
        if (is_array($schema)) return $schema;
        if (is_string($schema) && $schema !== '') {
            $j = json_decode($schema, true);
            if (is_array($j)) return $j;
        }
        return $default;
    }
}

if (!function_exists('wb_storefront_mode')) {
    /**
     * Resolve the public-site mode from the Website Builder. This is additive:
     * older institutes keep the commerce behaviour until an admin chooses the
     * standard institute-site mode explicitly.
     */
    function wb_storefront_mode()
    {
        $mode = strtolower(trim((string) wb_get('storefront_mode', 'commerce')));
        return in_array($mode, array('standard', 'commerce'), true) ? $mode : 'commerce';
    }
}

if (!function_exists('wb_storefront_capabilities')) {
    /**
     * Single storefront capability contract for web clients. The public UI
     * decides what to display from this response; payment server routes remain
     * independently protected and are never enabled by a browser flag alone.
     */
    function wb_storefront_capabilities()
    {
        $mode = wb_storefront_mode();
        // Storefront mode is the tenant's master feature switch. Basic sites
        // never advertise commerce capabilities, even if their saved values
        // remain available for a future switch back to Course Selling.
        $catalog = $mode === 'commerce';
        $checkout = $mode === 'commerce';

        return array(
            'catalog'      => $catalog,
            'checkout'     => $checkout,
            'product_feed' => $mode === 'commerce',
            'filters'      => array(
                'search'       => $mode === 'commerce',
                'category'     => $mode === 'commerce',
                'subcategory'  => $mode === 'commerce',
                'price'        => $mode === 'commerce',
                'sort'         => $mode === 'commerce',
            ),
            'basic_site'    => array(
                'enquiry'      => $mode === 'standard',
                'student_login'=> true,
            ),
        );
    }
}

if (!function_exists('wb_super_profile_sanitize_links')) {
    /**
     * Normalise Super Profile link rows for API + storefront (and admin save).
     *
     * @param mixed $decoded Decoded JSON (array of associative rows).
     * @return array<int,array{label:string,href:string,icon:string,description:string,accent:string}>
     */
    function wb_super_profile_sanitize_links($decoded)
    {
        if (!is_array($decoded)) {
            return array();
        }
        $out = array();
        foreach ($decoded as $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = isset($row['label']) ? trim(html_entity_decode((string) $row['label'], ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
            $href  = isset($row['href'])  ? trim((string) $row['href'])  : '';
            if ($label === '' || $href === '') {
                continue;
            }
            $hl = strtolower($href);
            if (strpos($hl, 'javascript:') === 0 || strpos($hl, 'data:') === 0) {
                continue;
            }
            $ok = ($href !== '' && $href[0] === '/') || (bool) preg_match('#^https?://#i', $href);
            if (!$ok) {
                continue;
            }
            if (strlen($label) > 200) {
                $label = substr($label, 0, 200);
            }
            if (strlen($href) > 2000) {
                $href = substr($href, 0, 2000);
            }
            $icon = isset($row['icon']) ? trim((string) $row['icon']) : '';
            if (strlen($icon) > 120) {
                $icon = substr($icon, 0, 120);
            }
            if ($icon === '') {
                $icon = 'fa-solid fa-link';
            }
            $desc = isset($row['description']) ? trim(html_entity_decode((string) $row['description'], ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
            if (strlen($desc) > 280) {
                $desc = substr($desc, 0, 280);
            }
            $accent = isset($row['accent']) ? trim((string) $row['accent']) : '';
            if ($accent !== '' && !preg_match('/^#[0-9A-Fa-f]{3,8}$/', $accent)) {
                $accent = '';
            }
            $out[] = array(
                'label'       => $label,
                'href'        => $href,
                'icon'        => $icon,
                'description' => $desc,
                'accent'      => $accent,
            );
            if (count($out) >= 48) {
                break;
            }
        }
        return $out;
    }
}

if (!function_exists('wb_super_profile_sanitize_metrics')) {
    /**
     * Super Profile “stat” chips (e.g. WA members, TG members). Max two rows.
     *
     * @return array<int,array{value:string,label:string,icon:string,accent:string}>
     */
    function wb_super_profile_sanitize_metrics($decoded)
    {
        if (!is_array($decoded)) {
            return array();
        }
        $out = array();
        foreach ($decoded as $row) {
            if (!is_array($row)) {
                continue;
            }
            $value = isset($row['value']) ? trim((string) $row['value']) : '';
            $label = isset($row['label']) ? trim(html_entity_decode((string) $row['label'], ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
            if ($value === '' || $label === '') {
                continue;
            }
            if (strlen($value) > 32) {
                $value = substr($value, 0, 32);
            }
            if (strlen($label) > 80) {
                $label = substr($label, 0, 80);
            }
            $icon = isset($row['icon']) ? trim((string) $row['icon']) : '';
            if (strlen($icon) > 120) {
                $icon = substr($icon, 0, 120);
            }
            if ($icon === '') {
                $icon = 'fa-solid fa-chart-simple';
            }
            $accent = isset($row['accent']) ? trim((string) $row['accent']) : '';
            if ($accent !== '' && !preg_match('/^#[0-9A-Fa-f]{3,8}$/', $accent)) {
                $accent = '';
            }
            if ($accent === '') {
                $accent = '#38bdf8';
            }
            $out[] = array(
                'value' => $value,
                'label' => $label,
                'icon'  => $icon,
                'accent'=> $accent,
            );
            if (count($out) >= 2) {
                break;
            }
        }
        return $out;
    }
}

if (!function_exists('wb_super_profile_sanitize_feature')) {
    /**
     * Single featured highlight card (e.g. “30,000+ students helped”).
     *
     * @return array{value:string,label:string,icon:string,accent:string}|array{}
     */
    function wb_super_profile_sanitize_feature($decoded)
    {
        if (!is_array($decoded)) {
            return array();
        }
        $value = isset($decoded['value']) ? trim((string) $decoded['value']) : '';
        $label = isset($decoded['label']) ? trim(html_entity_decode((string) $decoded['label'], ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
        if ($value === '' || $label === '') {
            return array();
        }
        if (strlen($value) > 40) {
            $value = substr($value, 0, 40);
        }
        if (strlen($label) > 120) {
            $label = substr($label, 0, 120);
        }
        $icon = isset($decoded['icon']) ? trim((string) $decoded['icon']) : '';
        if (strlen($icon) > 120) {
            $icon = substr($icon, 0, 120);
        }
        if ($icon === '') {
            $icon = 'fa-solid fa-graduation-cap';
        }
        $accent = isset($decoded['accent']) ? trim((string) $decoded['accent']) : '';
        if ($accent !== '' && !preg_match('/^#[0-9A-Fa-f]{3,8}$/', $accent)) {
            $accent = '';
        }
        if ($accent === '') {
            $accent = '#3b82f6';
        }
        return array(
            'value' => $value,
            'label' => $label,
            'icon'  => $icon,
            'accent'=> $accent,
        );
    }
}

if (!function_exists('wb_get_stored')) {
    /**
     * Read a value **only** from `general_settings.wb_<key>` — no schema
     * default, no legacy `$contact` fallback. Used for storefront social
     * links so the footer shows icons only for URLs the admin actually saved
     * in Website Builder (empty / missing row = hidden).
     */
    function wb_get_stored($key)
    {
        $CI =& get_instance();
        if (!wb_table_check($CI)) return '';
        $row = $CI->db_model->select_data('velue_text', 'general_settings', array('key_text' => 'wb_' . $key), 1);
        if (empty($row)) return '';
        return trim((string) $row[0]['velue_text']);
    }
}

if (!function_exists('wb_set')) {
    function wb_set($key, $value)
    {
        $CI =& get_instance();
        if (!wb_table_check($CI)) return false;
        if (is_array($value) || is_object($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $value = (string) $value;
        $row = $CI->db_model->select_data('id', 'general_settings', array('key_text' => 'wb_' . $key), 1);
        if (empty($row)) {
            $CI->db->insert('general_settings', array('key_text' => 'wb_' . $key, 'velue_text' => $value));
        } else {
            $CI->db->where('key_text', 'wb_' . $key)->update('general_settings', array('velue_text' => $value));
        }
        return true;
    }
}

if (!function_exists('wb_set_many')) {
    function wb_set_many(array $kv)
    {
        foreach ($kv as $k => $v) {
            wb_set($k, $v);
        }
        return true;
    }
}

if (!function_exists('wb_uploads_dir')) {
    function wb_uploads_dir()
    {
        $dir = FCPATH . 'uploads/website_builder/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }
}

if (!function_exists('wb_upload_image')) {
    /**
     * Persist a single uploaded image into uploads/website_builder/ and return
     * the relative `uploads/...` path (or '' if nothing was uploaded).
     *
     * @param string $field_name Name of the $_FILES entry to inspect.
     * @param string $prefix Filename prefix (e.g. 'logo', 'favicon').
     */
    function wb_upload_image($field_name, $prefix = 'asset')
    {
        if (empty($_FILES[$field_name]['tmp_name']) || !is_uploaded_file($_FILES[$field_name]['tmp_name'])) {
            return '';
        }
        if (!empty($_FILES[$field_name]['error'])) {
            return '';
        }
        $tmp = $_FILES[$field_name]['tmp_name'];
        $original = (string) $_FILES[$field_name]['name'];
        $size = isset($_FILES[$field_name]['size']) ? (int) $_FILES[$field_name]['size'] : 0;
        if ($size <= 0 || $size > 5 * 1024 * 1024) {
            return '';
        }
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if ($ext === '') $ext = 'png';
        if (!in_array($ext, array('png', 'jpg', 'jpeg', 'webp', 'svg', 'gif', 'ico', 'avif'), true)) {
            return '';
        }
        if ($ext === 'svg') {
            $svg = (string) @file_get_contents($tmp);
            if ($svg === '' || stripos($svg, '<svg') === false
                || preg_match('~<(script|foreignObject)\b|\son[a-z]+\s*=|javascript:|data:text/html~i', $svg)) {
                return '';
            }
        } else {
            $info = @getimagesize($tmp);
            $mime = is_array($info) && isset($info['mime']) ? strtolower((string) $info['mime']) : '';
            $allowed_mimes = array('image/png', 'image/jpeg', 'image/webp', 'image/gif', 'image/x-icon', 'image/vnd.microsoft.icon', 'image/avif');
            if (!in_array($mime, $allowed_mimes, true)) {
                return '';
            }
        }
        $name = $prefix . '_' . time() . '_' . substr(md5(uniqid('', true)), 0, 6) . '.' . $ext;
        $dest = wb_uploads_dir() . $name;
        if (@move_uploaded_file($tmp, $dest)) {
            // Keep favicons in Google-Search-compliant formats (PNG / ICO / SVG) — never convert favicons to WebP.
            $is_favicon = (stripos((string) $prefix, 'favicon') !== false) || in_array($ext, array('ico', 'svg'), true);
            if (!$is_favicon) {
                $helper_path = APPPATH . 'helpers/webp_upload_helper.php';
                if (is_file($helper_path)) {
                    require_once $helper_path;
                }
                if (function_exists('webp_convert_file')) {
                    $converted = webp_convert_file($dest, 82, 1920);
                    if ($converted !== '' && is_file($converted)) {
                        $name = basename($converted);
                    }
                }
            }
            return 'uploads/website_builder/' . $name;
        }
        return '';
    }
}

if (!function_exists('wb_image_abs_url')) {
    function wb_image_abs_url($rel_path)
    {
        $rel = (string) $rel_path;
        if ($rel === '') return '';
        if (preg_match('~^https?://~i', $rel)) return $rel;
        return rtrim(base_url(), '/') . '/' . ltrim($rel, '/');
    }
}

if (!function_exists('wb_field_groups')) {
    /**
     * Canonical schema of all Website Builder fields.
     *
     * Each entry: array(
     *   'group'   => 'Brand', 'Colors', ...
     *   'label'   => 'Human label',
     *   'type'    => 'text' | 'textarea' | 'color' | 'number' | 'image' | 'json'
     *                | 'select' | 'switch' | 'csv' | 'url' | 'email'
     *   'default' => string,
     *   'help'    => optional helper text,
     *   'options' => for 'select' types,
     * )
     */
    function wb_field_groups()
    {
        return array(
            // ============================================================
            // 1) Brand identity
            // ============================================================
            'brand_name'           => array('group'=>'Brand', 'label'=>'Brand name',           'type'=>'text',     'default'=>'Your Institute', 'help'=>'Used in titles & SEO'),
            'brand_tagline'        => array('group'=>'Brand', 'label'=>'Tagline',              'type'=>'text',     'default'=>'Learn anywhere, grow every day'),
            'brand_wordmark_main'  => array('group'=>'Brand', 'label'=>'Wordmark — main',      'type'=>'text',     'default'=>'Your',      'help'=>'Shown in plain ink color'),
            'brand_wordmark_accent'=> array('group'=>'Brand', 'label'=>'Wordmark — accent',    'type'=>'text',     'default'=>'Classes',   'help'=>'Shown with the brand gradient'),
            'brand_logo'           => array('group'=>'Brand', 'label'=>'Logo (header / footer)','type'=>'image',   'default'=>''),
            'brand_minilogo'       => array('group'=>'Brand', 'label'=>'Mini logo (square)',   'type'=>'image',    'default'=>''),
            'brand_favicon'        => array('group'=>'Brand', 'label'=>'Favicon (browser tab icon)', 'type'=>'image', 'default'=>'', 'accept'=>'image/png,image/x-icon,image/svg+xml,.ico,.png,.svg', 'help'=>'PNG, ICO or SVG — square. 32×32 or 64×64 looks crispest. Same image is used on the LMS pages too.'),
            'brand_loader'         => array('group'=>'Brand', 'label'=>'Loader image',         'type'=>'image',    'default'=>''),
            'brand_og_image'       => array('group'=>'Brand', 'label'=>'OpenGraph share image','type'=>'image',    'default'=>''),

            // ============================================================
            // 2) Colors / theme
            // ============================================================
            'color_brand'          => array('group'=>'Colors','label'=>'Brand primary',        'type'=>'color',    'default'=>'#FACC15'),
            'color_brand_hover'    => array('group'=>'Colors','label'=>'Brand hover',          'type'=>'color',    'default'=>'#FDE047'),
            'color_brand_grad_to'  => array('group'=>'Colors','label'=>'Brand gradient end',   'type'=>'color',    'default'=>'#F59E0B'),
            'color_brand_glow'     => array('group'=>'Colors','label'=>'Brand glow (rgba)',    'type'=>'text',     'default'=>'rgba(250,204,21,0.4)'),
            'color_accent'         => array('group'=>'Colors','label'=>'Accent (secondary)',   'type'=>'color',    'default'=>'#34D399'),
            'color_dark_bg'        => array('group'=>'Colors','label'=>'Dark background',      'type'=>'color',    'default'=>'#030712', 'help'=>'Hero + footer'),
            'color_dark_surface'   => array('group'=>'Colors','label'=>'Dark surface (card)',  'type'=>'text',     'default'=>'rgba(255,255,255,0.03)'),
            'color_dark_border'    => array('group'=>'Colors','label'=>'Dark border',          'type'=>'text',     'default'=>'rgba(255,255,255,0.08)'),
            'color_dark_text'      => array('group'=>'Colors','label'=>'Dark mode text',       'type'=>'color',    'default'=>'#F9FAFB'),
            'color_dark_muted'     => array('group'=>'Colors','label'=>'Dark muted text',      'type'=>'color',    'default'=>'#9CA3AF'),
            'color_light_bg'       => array('group'=>'Colors','label'=>'Light background',     'type'=>'color',    'default'=>'#F8FAFC'),
            'color_light_surface'  => array('group'=>'Colors','label'=>'Light surface',        'type'=>'color',    'default'=>'#FFFFFF'),
            'color_light_border'   => array('group'=>'Colors','label'=>'Light border',         'type'=>'color',    'default'=>'#E2E8F0'),
            'color_light_text'     => array('group'=>'Colors','label'=>'Light text',           'type'=>'color',    'default'=>'#0F172A'),
            'color_light_muted'    => array('group'=>'Colors','label'=>'Light muted text',     'type'=>'color',    'default'=>'#475569'),
            'color_star'           => array('group'=>'Colors','label'=>'Star / highlight',     'type'=>'color',    'default'=>'#F59E0B'),

            // ============================================================
            // 3) Typography
            // ============================================================
            'font_body'            => array('group'=>'Typography','label'=>'Body font (Google Fonts name)','type'=>'text','default'=>'Plus Jakarta Sans'),
            'font_heading'         => array('group'=>'Typography','label'=>'Heading font',     'type'=>'text',     'default'=>'Plus Jakarta Sans'),
            'font_footer'          => array('group'=>'Typography','label'=>'Footer body font', 'type'=>'text',     'default'=>'Roboto'),
            'font_footer_heading'  => array('group'=>'Typography','label'=>'Footer heading font','type'=>'text',   'default'=>'Montserrat'),

            // ============================================================
            // 4) Hero copy
            // ============================================================
            'hero_badge'           => array('group'=>'Hero','label'=>'Badge text',             'type'=>'text',     'default'=>'LEARN. GROW. ACHIEVE.'),
            'hero_search_label'    => array('group'=>'Hero','label'=>'"Popular searches" label','type'=>'text',    'default'=>'Popular searches', 'help'=>'Heading shown above the chip row on the home page hero.'),
            'hero_search_prefix'   => array('group'=>'Hero','label'=>'Search prefix',          'type'=>'text',     'default'=>'Searching for'),
            'hero_search_terms'    => array('group'=>'Hero','label'=>'Popular search keywords (CSV)','type'=>'csv','default'=>'Courses, Live Classes, Recorded Classes, Mock Tests, Notes', 'help'=>'These chips appear in the hero. Comma-separated. Each opens /courses?q=&lt;keyword&gt;.'),
            'hero_cta_primary_enabled'=>array('group'=>'Hero','label'=>'Show primary button', 'type'=>'switch',   'default'=>'1'),
            'hero_cta_primary_label'=>array('group'=>'Hero','label'=>'Primary CTA label',     'type'=>'text',     'default'=>'Explore Programs'),
            'hero_cta_primary_href' =>array('group'=>'Hero','label'=>'Primary CTA URL',       'type'=>'url',      'default'=>'/courses'),
            'hero_cta_secondary_enabled'=>array('group'=>'Hero','label'=>'Show secondary button','type'=>'switch','default'=>'1'),
            'hero_cta_secondary_label'=>array('group'=>'Hero','label'=>'Secondary CTA label', 'type'=>'text',     'default'=>'Contact Us'),
            'hero_cta_secondary_href' =>array('group'=>'Hero','label'=>'Secondary CTA URL',   'type'=>'url',      'default'=>'/contact'),
            'hero_trust_rating'    => array('group'=>'Hero','label'=>'Trust pill rating',     'type'=>'number',   'default'=>'4.5'),
            'hero_trust_label'     => array('group'=>'Hero','label'=>'Trust pill label',      'type'=>'text',     'default'=>'Trusted by learners'),
            'hero_illustration_override' => array('group'=>'Hero','label'=>'Hero image override (optional)','type'=>'image','default'=>'', 'help'=>'If uploaded, this replaces the default educational illustration in the hero section.'),

            // ============================================================
            // 4a) Home page · section copy
            // ============================================================
            'home_offers_title'    => array('group'=>'Home','label'=>'Offers section title',    'type'=>'text',     'default'=>'Latest offers & featured courses'),
            'home_offers_subtitle' => array('group'=>'Home','label'=>'Offers section subtitle', 'type'=>'textarea', 'default'=>'Hand-picked programs with current discounts. Tap a card to see add-ons.'),
            'home_offers_empty'    => array('group'=>'Home','label'=>'Offers empty-state hint', 'type'=>'text',     'default'=>'No active offers right now — explore the full catalog below.'),
            'home_catalog_title'   => array('group'=>'Home','label'=>'Catalog section title',   'type'=>'text',     'default'=>'Browse the catalog'),
            'home_catalog_subtitle'=> array('group'=>'Home','label'=>'Catalog short description','type'=>'textarea','default'=>'Live, recorded and offline programs across BCom, BSc, CCF, Class 11/12 and more.', 'help'=>'Shown directly under the "Browse the catalog" heading on the home page.'),

            // ============================================================
            // 4b) Unified public-site sections (both website modes)
            // ============================================================
            'home_features_enabled' => array('group'=>'Home Sections','label'=>'Show benefits strip','type'=>'switch','default'=>'1'),
            'home_features_heading' => array('group'=>'Home Sections','label'=>'Benefits section heading','type'=>'text','default'=>'Why students choose us'),
            'home_feature_1_title' => array('group'=>'Home Sections','label'=>'Benefit 1','type'=>'text','default'=>'Small batch sizes for better focus'),
            'home_feature_1_icon' => array('group'=>'Home Sections','label'=>'Benefit 1 icon','type'=>'image','default'=>''),
            'home_feature_2_title' => array('group'=>'Home Sections','label'=>'Benefit 2','type'=>'text','default'=>'24/7 doubt solving support'),
            'home_feature_2_icon' => array('group'=>'Home Sections','label'=>'Benefit 2 icon','type'=>'image','default'=>''),
            'home_feature_3_title' => array('group'=>'Home Sections','label'=>'Benefit 3','type'=>'text','default'=>'Complete study material provided'),
            'home_feature_3_icon' => array('group'=>'Home Sections','label'=>'Benefit 3 icon','type'=>'image','default'=>''),
            'home_feature_4_title' => array('group'=>'Home Sections','label'=>'Benefit 4','type'=>'text','default'=>'Weekly practice tests & analysis'),
            'home_feature_4_icon' => array('group'=>'Home Sections','label'=>'Benefit 4 icon','type'=>'image','default'=>''),
            'home_feature_5_title' => array('group'=>'Home Sections','label'=>'Benefit 5','type'=>'text','default'=>'Scholarship programs available'),
            'home_feature_5_icon' => array('group'=>'Home Sections','label'=>'Benefit 5 icon','type'=>'image','default'=>''),
            'home_feature_6_title' => array('group'=>'Home Sections','label'=>'Benefit 6','type'=>'text','default'=>'Live & recorded online classes'),
            'home_feature_6_icon' => array('group'=>'Home Sections','label'=>'Benefit 6 icon','type'=>'image','default'=>''),
            'home_about_enabled' => array('group'=>'Home Sections','label'=>'Show About section','type'=>'switch','default'=>'1'),
            'home_about_heading' => array('group'=>'Home Sections','label'=>'About heading','type'=>'text','default'=>'About Us'),
            'home_about_body' => array('group'=>'Home Sections','label'=>'About description','type'=>'textarea','default'=>'Share your institute story, teaching approach and the outcomes students can expect.'),
            'home_about_image' => array('group'=>'Home Sections','label'=>'About illustration','type'=>'image','default'=>''),
            'home_achievers_heading' => array('group'=>'Home Sections','label'=>'Achievers heading','type'=>'text','default'=>'Our Achievers'),
            'home_achievers_subheading' => array('group'=>'Home Sections','label'=>'Achievers description','type'=>'textarea','default'=>''),
            'home_gallery_heading' => array('group'=>'Home Sections','label'=>'Gallery heading','type'=>'text','default'=>'Life at our institute'),
            'home_gallery_subheading' => array('group'=>'Home Sections','label'=>'Gallery description','type'=>'textarea','default'=>'Classes, student activities, results and memorable moments.'),
            'home_contact_enabled' => array('group'=>'Home Sections','label'=>'Show enquiry section','type'=>'switch','default'=>'1'),
            'home_contact_heading' => array('group'=>'Home Sections','label'=>'Enquiry heading','type'=>'text','default'=>'Get In Touch'),
            'home_contact_subheading' => array('group'=>'Home Sections','label'=>'Enquiry description','type'=>'textarea','default'=>'Have questions? Leave a message and our team will reply shortly.'),
            'home_contact_image' => array('group'=>'Home Sections','label'=>'Enquiry illustration','type'=>'image','default'=>''),

            // ============================================================
            // 4c) Achievements bar (numbers strip)
            // ============================================================
            'achievements_val_toppers'    => array('group'=>'Achievements','label'=>'Toppers — value',     'type'=>'number','default'=>'0','help'=>'Set to 0 to hide.'),
            'achievements_label_toppers'  => array('group'=>'Achievements','label'=>'Toppers — label',     'type'=>'text','default'=>'Toppers'),
            'achievements_val_students'   => array('group'=>'Achievements','label'=>'Students — value',    'type'=>'number','default'=>'0','help'=>'Set to 0 to hide.'),
            'achievements_label_students' => array('group'=>'Achievements','label'=>'Students — label',    'type'=>'text','default'=>'Students'),
            'achievements_val_years'      => array('group'=>'Achievements','label'=>'Years — value',       'type'=>'number','default'=>'0','help'=>'Set to 0 to hide.'),
            'achievements_label_years'    => array('group'=>'Achievements','label'=>'Years — label',       'type'=>'text','default'=>'Years'),
            'achievements_avg_rating'     => array('group'=>'Achievements','label'=>'Average rating value','type'=>'number','default'=>'4.9','help'=>'Shown as the 4th tile in the home stats bar. Set to 0 to hide.'),
            'achievements_avg_rating_label'=>array('group'=>'Achievements','label'=>'Average rating label','type'=>'text','default'=>'Average Rating'),
            'testi_heading'               => array('group'=>'Achievements','label'=>'Testimonials heading','type'=>'text','default'=>'What our students say'),
            'testi_subheading'            => array('group'=>'Achievements','label'=>'Testimonials subheading','type'=>'textarea','default'=>''),
            'achievements_testimonials_json'=>array('group'=>'Achievements','label'=>'Testimonials JSON','type'=>'json','default'=>'[]','help'=>'Array of objects: [{"name":"John","role":"Student","message":"Great!","image":""}]'),

            // ============================================================
            // 4b) Home page · Frequently Asked Questions
            // ============================================================
            'home_faq_heading'     => array('group'=>'FAQ','label'=>'Section heading',      'type'=>'text',     'default'=>'Frequently asked questions'),
            'home_faq_subheading'  => array('group'=>'FAQ','label'=>'Section subheading',   'type'=>'textarea', 'default'=>'Quick answers to the most common questions about our courses, classes and enrolment.'),
            'home_faqs_json'       => array('group'=>'FAQ','label'=>'FAQs',                 'type'=>'faqs',
                'default'=>'[{"question":"How do I enrol in a course?","answer":"Choose a course, complete the secure payment, and you will be enrolled in the matching batch on the LMS. Your institute can customize this message."},{"question":"Do you provide live or recorded classes?","answer":"Most premium courses can include live lectures and recorded backups. Your institute can customize this answer."},{"question":"Can I get a refund if the course is not for me?","answer":"Please see your institute refund policy for eligibility and timelines."},{"question":"Is there a mobile app?","answer":"If your institute offers an app, you can sign in with the same learning credentials and continue on the go."}]',
                'help'=>'Drag, edit or remove the question / answer rows. Each FAQ is also picked up by Google as structured data on the home page.'),

            // ============================================================
            // 4c) Team / teachers / founders
            // ============================================================
            'team_enabled'         => array('group'=>'Team','label'=>'Show team section',    'type'=>'switch',   'default'=>'1', 'help'=>'Hide the complete section without deleting saved profiles.'),
            'team_heading'         => array('group'=>'Team','label'=>'Section heading',      'type'=>'text',     'default'=>'Meet the people behind your learning'),
            'team_subheading'      => array('group'=>'Team','label'=>'Section subheading',   'type'=>'textarea', 'default'=>'Experienced teachers and mentors committed to helping every student progress.'),
            'team_members_json'    => array('group'=>'Team','label'=>'Team profiles',        'type'=>'team',     'default'=>'[]', 'help'=>'Add teachers, founders, mentors or other institute leaders. Changes appear on the storefront automatically.'),

            // ============================================================
            // 5) Footer
            // ============================================================
            'footer_about'         => array('group'=>'Footer','label'=>'About blurb',         'type'=>'textarea', 'default'=>'Shaping Minds, Building Futures. Your reliable partner for college and school coaching.'),
            'footer_col2_title'    => array('group'=>'Footer','label'=>'Column 2 title',      'type'=>'text',     'default'=>'Courses'),
            'footer_col2_links'    => array('group'=>'Footer','label'=>'Column 2 links (JSON)','type'=>'json',    'default'=>'[{"label":"Courses","href":"/courses"},{"label":"News & Updates","href":"/news-updates"},{"label":"Free Books","href":"/free-books"},{"label":"Super Profile","href":"/super-profile"}]'),
            'footer_col3_title'    => array('group'=>'Footer','label'=>'Column 3 title',      'type'=>'text',     'default'=>'Useful Links'),
            'footer_col3_links'    => array('group'=>'Footer','label'=>'Column 3 links (JSON)','type'=>'json',    'default'=>'[{"label":"Order Tracking","href":"/order-tracking"},{"label":"Refund Policy","href":"/refund-policy"},{"label":"Terms & Conditions","href":"/terms"},{"label":"Contact Us","href":"/contact"},{"label":"Privacy Policy","href":"/privacy"},{"label":"Shipping Policy","href":"/shipping-policy"}]'),
            'footer_copyright'     => array('group'=>'Footer','label'=>'Copyright text',      'type'=>'text',     'default'=>'© Your Institute. All rights reserved.'),

            // ============================================================
            // 6) Contact
            // ============================================================
            'contact_phone'        => array('group'=>'Contact','label'=>'Primary phone',      'type'=>'text',     'default'=>''),
            'contact_email'        => array('group'=>'Contact','label'=>'Primary email',      'type'=>'email',    'default'=>''),
            'order_owner_email'    => array('group'=>'Contact','label'=>'Receive a copy of every paid order at', 'type'=>'email', 'default'=>'', 'help'=>'Optional. When set, this address gets a BCC of every order receipt — useful for accounting / fulfilment.'),
            'contact_address'      => array('group'=>'Contact','label'=>'Address',            'type'=>'textarea', 'default'=>''),
            'contact_map_url'      => array('group'=>'Contact','label'=>'Google Maps URL',    'type'=>'url',      'default'=>''),
            'contact_google_reviews_url' => array('group'=>'Contact','label'=>'Google Reviews link', 'type'=>'url', 'default'=>'', 'help'=>'Paste the institute Google Maps business/reviews link. Visitors can open it to read every review.'),
            'contact_whatsapp'     => array('group'=>'Contact','label'=>'WhatsApp number (E.164)','type'=>'text', 'default'=>''),

            // ============================================================
            // 7) Social
            // ============================================================
            'social_youtube_enabled'=>array('group'=>'Social','label'=>'Show YouTube icon',   'type'=>'switch',   'default'=>'1'),
            'social_youtube'       => array('group'=>'Social','label'=>'YouTube URL',         'type'=>'url',      'default'=>''),
            'social_instagram_enabled'=>array('group'=>'Social','label'=>'Show Instagram icon','type'=>'switch',  'default'=>'1'),
            'social_instagram'     => array('group'=>'Social','label'=>'Instagram URL',       'type'=>'url',      'default'=>''),
            'social_facebook_enabled'=>array('group'=>'Social','label'=>'Show Facebook icon', 'type'=>'switch',   'default'=>'1'),
            'social_facebook'      => array('group'=>'Social','label'=>'Facebook URL',        'type'=>'url',      'default'=>''),
            'social_twitter_enabled'=>array('group'=>'Social','label'=>'Show X / Twitter icon','type'=>'switch',  'default'=>'1'),
            'social_twitter'       => array('group'=>'Social','label'=>'X / Twitter URL',     'type'=>'url',      'default'=>''),
            'social_linkedin_enabled'=>array('group'=>'Social','label'=>'Show LinkedIn icon', 'type'=>'switch',   'default'=>'1'),
            'social_linkedin'      => array('group'=>'Social','label'=>'LinkedIn URL',        'type'=>'url',      'default'=>''),
            'social_telegram_enabled'=>array('group'=>'Social','label'=>'Show Telegram icon', 'type'=>'switch',   'default'=>'1'),
            'social_telegram'      => array('group'=>'Social','label'=>'Telegram URL',        'type'=>'url',      'default'=>''),
            'social_whatsapp_chan_enabled'=>array('group'=>'Social','label'=>'Show WhatsApp icon','type'=>'switch','default'=>'1'),
            'social_whatsapp_chan' => array('group'=>'Social','label'=>'WhatsApp Channel URL','type'=>'url',      'default'=>''),
            'social_playstore'     => array('group'=>'Social','label'=>'Play Store URL',      'type'=>'url',      'default'=>''),
            'social_appstore'      => array('group'=>'Social','label'=>'App Store URL',       'type'=>'url',      'default'=>''),
            'social_laptop_app'    => array('group'=>'Social','label'=>'Laptop / desktop app URL','type'=>'url',  'default'=>'',
                'help'=>'Optional. Direct download URL for the Windows / macOS / Linux installer. Shown next to Android & iOS in the "Get the app" panel on /my-account.'),

            // ============================================================
            // 8) SEO defaults
            // ============================================================
            'seo_title_template'   => array('group'=>'SEO','label'=>'Title template',         'type'=>'text',     'default'=>'%s · Your Institute', 'help'=>'%s = page title'),
            'seo_default_desc'     => array('group'=>'SEO','label'=>'Default description',    'type'=>'textarea', 'default'=>'Live, recorded and offline coaching for commerce students.'),
            'seo_default_keywords' => array('group'=>'SEO','label'=>'Default keywords',       'type'=>'text',     'default'=>'online learning, education, courses'),
            'seo_google_verification'=>array('group'=>'SEO','label'=>'Google Site Verification','type'=>'text',  'default'=>''),

            // ============================================================
            // 8a) Marketing & Tracking
            // ============================================================
            'marketing_tracking_enabled'     => array('group'=>'Marketing','label'=>'Enable tracking pixels','type'=>'switch','default'=>'1'),
            'marketing_ga4_measurement_id'   => array('group'=>'Marketing','label'=>'GA4 Measurement ID',    'type'=>'text',  'default'=>''),
            'marketing_gtm_container_id'     => array('group'=>'Marketing','label'=>'GTM Container ID',      'type'=>'text',  'default'=>''),
            'marketing_google_ads_id'        => array('group'=>'Marketing','label'=>'Google Ads ID',         'type'=>'text',  'default'=>''),
            'marketing_google_ads_purchase_label' => array('group'=>'Marketing','label'=>'Ads Purchase Label','type'=>'text','default'=>''),
            'marketing_google_remarketing_enabled' => array('group'=>'Marketing','label'=>'Google Remarketing','type'=>'switch','default'=>'1'),
            'marketing_meta_pixel_id'        => array('group'=>'Marketing','label'=>'Meta Pixel ID',         'type'=>'text',  'default'=>''),
            'marketing_tiktok_pixel_id'      => array('group'=>'Marketing','label'=>'TikTok Pixel ID',       'type'=>'text',  'default'=>''),
            'marketing_linkedin_partner_id'  => array('group'=>'Marketing','label'=>'LinkedIn Partner ID',   'type'=>'text',  'default'=>''),
            'marketing_snap_pixel_id'        => array('group'=>'Marketing','label'=>'Snap Pixel ID',         'type'=>'text',  'default'=>''),
            'marketing_pinterest_tag_id'     => array('group'=>'Marketing','label'=>'Pinterest Tag ID',      'type'=>'text',  'default'=>''),
            'marketing_twitter_pixel_id'     => array('group'=>'Marketing','label'=>'Twitter Pixel ID',      'type'=>'text',  'default'=>''),
            'marketing_hotjar_id'            => array('group'=>'Marketing','label'=>'Hotjar ID',             'type'=>'text',  'default'=>''),
            'marketing_clarity_id'           => array('group'=>'Marketing','label'=>'Clarity ID',            'type'=>'text',  'default'=>''),
            'marketing_custom_head_html'     => array('group'=>'Marketing','label'=>'Custom HEAD HTML',      'type'=>'textarea','default'=>''),
            'marketing_custom_body_html'     => array('group'=>'Marketing','label'=>'Custom BODY HTML',      'type'=>'textarea','default'=>''),

            // ============================================================
            // 9) Storefront mode and commercial settings
            // ============================================================
            'storefront_mode' => array(
                'group'=>'Storefront mode', 'label'=>'Site type', 'type'=>'select', 'default'=>'commerce',
                'options'=>array(
                    'standard'=>'Basic institute site (no online selling)',
                    'commerce'=>'E-commerce course store (catalogue, filters and checkout)',
                ),
                'help'=>'Choose Basic Site for an enquiry-led institute website, or Ecommerce for a course catalogue with shopping and payments.',
            ),
            'storefront_catalog_enabled' => array(
                'group'=>'Storefront mode', 'label'=>'Show course catalogue', 'type'=>'switch', 'default'=>'1', 'modes'=>array('commerce'),
                'help'=>'Controls whether the public site should display catalogue content. Existing direct API access remains protected by LMS publication rules.',
            ),
            'storefront_checkout_enabled' => array(
                'group'=>'Storefront mode', 'label'=>'Enable online checkout', 'type'=>'switch', 'default'=>'1', 'modes'=>array('commerce'),
                'help'=>'Only takes effect in e-commerce mode. Turn this off to show courses without accepting online orders.',
            ),
            'storefront_product_feed_enabled' => array(
                'group'=>'Storefront mode', 'label'=>'Enable shopping product feed', 'type'=>'switch', 'default'=>'1', 'modes'=>array('commerce'),
                'help'=>'Only takes effect in e-commerce mode. Use this for Google Merchant Center and Meta Catalogues.',
            ),
            'storefront_filter_search_enabled' => array(
                'group'=>'Storefront mode', 'label'=>'Show course search', 'type'=>'switch', 'default'=>'1', 'modes'=>array('commerce'),
                'help'=>'Lets visitors search the ecommerce course catalogue by title or keyword.',
            ),
            'storefront_filter_category_enabled' => array(
                'group'=>'Storefront mode', 'label'=>'Show category filters', 'type'=>'switch', 'default'=>'1', 'modes'=>array('commerce'),
                'help'=>'Lets visitors filter catalogue courses by category.',
            ),
            'storefront_filter_subcategory_enabled' => array(
                'group'=>'Storefront mode', 'label'=>'Show sub-category filters', 'type'=>'switch', 'default'=>'1', 'modes'=>array('commerce'),
                'help'=>'Lets visitors refine catalogue courses by sub-category.',
            ),
            'storefront_filter_price_enabled' => array(
                'group'=>'Storefront mode', 'label'=>'Show price filters', 'type'=>'switch', 'default'=>'1', 'modes'=>array('commerce'),
                'help'=>'Lets visitors filter the catalogue by course price.',
            ),
            'storefront_filter_sort_enabled' => array(
                'group'=>'Storefront mode', 'label'=>'Show sorting controls', 'type'=>'switch', 'default'=>'1', 'modes'=>array('commerce'),
                'help'=>'Lets visitors sort courses by newest, price or popularity.',
            ),
            'storefront_standard_enquiry_enabled' => array(
                'group'=>'Storefront mode', 'label'=>'Show enquiry call-to-action', 'type'=>'switch', 'default'=>'1', 'modes'=>array('standard'),
                'help'=>'Shows an enquiry/contact action on the basic institute site.',
            ),
            'storefront_standard_login_enabled' => array(
                'group'=>'Storefront mode', 'label'=>'Show student login', 'type'=>'switch', 'default'=>'1', 'modes'=>array('standard'),
                'help'=>'Shows the link to the student learning portal on the basic institute site.',
            ),
            // These links are useful to both site types, so keep them beside
            // the master site type instead of in a commerce-looking tab.
            'storefront_public_url' => array('group'=>'Storefront mode','label'=>'Public website address','type'=>'url',     'default'=>'', 'help'=>'The public website domain for this institute.'),
            'storefront_lms_portal_url' => array('group'=>'Storefront mode','label'=>'Student portal address','type'=>'url','default'=>'','help'=>'Where students sign in for classes, recordings and tests.'),
            'storefront_currency'   => array('group'=>'Storefront mode','label'=>'Currency code',  'type'=>'text',     'default'=>'INR', 'modes'=>array('commerce')),
            'storefront_tax_percent'=> array('group'=>'Storefront mode','label'=>'Tax %',          'type'=>'number',   'default'=>'0', 'modes'=>array('commerce')),
            'storefront_order_prefix'=>array('group'=>'Storefront mode','label'=>'Order # prefix', 'type'=>'text',     'default'=>'ORD', 'modes'=>array('commerce')),
            'storefront_pickup_loc' => array('group'=>'Storefront mode','label'=>'Self-pickup address','type'=>'textarea','default'=>'', 'modes'=>array('commerce')),
            'storefront_home_delivery_enabled' => array('group'=>'Selling & Orders','label'=>'Allow home delivery checkout','type'=>'switch','default'=>'1', 'modes'=>array('commerce')),
            'storefront_shipping_charge_home_delivery' => array('group'=>'Selling & Orders','label'=>'Home delivery charge','type'=>'number','default'=>'0', 'modes'=>array('commerce')),
            'storefront_shipping_free_above' => array('group'=>'Selling & Orders','label'=>'Free delivery above amount (0 = always charge)','type'=>'number','default'=>'0', 'modes'=>array('commerce')),
            'storefront_invoice_business'=>array('group'=>'Storefront mode','label'=>'Invoice business name','type'=>'text','default'=>'Your Institute', 'modes'=>array('commerce')),
            'storefront_invoice_address'=>array('group'=>'Storefront mode','label'=>'Invoice business address','type'=>'textarea','default'=>'', 'modes'=>array('commerce')),
            'storefront_invoice_gstin'=>array('group'=>'Storefront mode','label'=>'GSTIN',         'type'=>'text',     'default'=>'', 'modes'=>array('commerce')),
            // Book/courier fees are configured per course (Course editor → Add-ons). Legacy keys below may still exist in the DB for old installs;
            // they are hidden here so admins are not confused by duplicate controls.
            'api_extra_origins'     => array('group'=>'Advanced','label'=>'Additional CORS origins (comma-separated)','type'=>'textarea','default'=>'',
                'help'=>'Optional. Browser hosts allowed to call /api/v1/* on top of the Public site URL. The apex + www + every subdomain of the Public site URL are auto-allowed; add staging/preview/whitelabel hosts here. Examples: "https://staging.example.com, app.example.com, *.preview.example.com". Leave blank for the default behaviour.'),

            // ============================================================
            // 9b) Google Business Profile (Reviews)
            // ============================================================
            'featurable_widget_id' => array('group'=>'Google Reviews','label'=>'Featurable Widget ID', 'type'=>'text', 'default'=>'', 'help'=>'Optional free integration: create a Google Reviews widget in Featurable and paste its Widget ID. Reviews then update without rebuilding the storefront.'),
            'google_reviews_enabled'  => array('group'=>'Google Reviews','label'=>'Show Google reviews on home page','type'=>'switch','default'=>'1'),
            'google_places_api_key'   => array('group'=>'Google Reviews','label'=>'Google Places API key','type'=>'text','default'=>'',
                'help'=>'Get one at https://console.cloud.google.com — enable the "Places API". Stored server-side only, never sent to the storefront.'),
            'google_place_id'         => array('group'=>'Google Reviews','label'=>'Google Place ID','type'=>'text','default'=>'',
                'help'=>'Find yours via https://developers.google.com/maps/documentation/places/web-service/place-id'),
            'google_reviews_min_stars'=> array('group'=>'Google Reviews','label'=>'Only show reviews with at least N stars','type'=>'number','default'=>'4'),
            'google_reviews_heading'  => array('group'=>'Google Reviews','label'=>'Section heading','type'=>'text','default'=>'What our students say on Google'),
            'google_reviews_subheading'=>array('group'=>'Google Reviews','label'=>'Section subheading','type'=>'textarea','default'=>'Real, verified reviews from students and parents on our Google Business Profile.'),

            // ============================================================
            // 9b.1) Manual storefront reviews (fallback / curated feedback)
            // ============================================================
            'manual_review_1_name'   => array('group'=>'Manual Reviews','label'=>'Review 1 — student name', 'type'=>'text', 'default'=>''),
            'manual_review_1_role'   => array('group'=>'Manual Reviews','label'=>'Review 1 — course / class', 'type'=>'text', 'default'=>''),
            'manual_review_1_rating' => array('group'=>'Manual Reviews','label'=>'Review 1 — star rating (1–5)', 'type'=>'number', 'default'=>'5'),
            'manual_review_1_text'   => array('group'=>'Manual Reviews','label'=>'Review 1 — feedback', 'type'=>'textarea', 'default'=>''),
            'manual_review_2_name'   => array('group'=>'Manual Reviews','label'=>'Review 2 — student name', 'type'=>'text', 'default'=>''),
            'manual_review_2_role'   => array('group'=>'Manual Reviews','label'=>'Review 2 — course / class', 'type'=>'text', 'default'=>''),
            'manual_review_2_rating' => array('group'=>'Manual Reviews','label'=>'Review 2 — star rating (1–5)', 'type'=>'number', 'default'=>'5'),
            'manual_review_2_text'   => array('group'=>'Manual Reviews','label'=>'Review 2 — feedback', 'type'=>'textarea', 'default'=>''),
            'manual_review_3_name'   => array('group'=>'Manual Reviews','label'=>'Review 3 — student name', 'type'=>'text', 'default'=>''),
            'manual_review_3_role'   => array('group'=>'Manual Reviews','label'=>'Review 3 — course / class', 'type'=>'text', 'default'=>''),
            'manual_review_3_rating' => array('group'=>'Manual Reviews','label'=>'Review 3 — star rating (1–5)', 'type'=>'number', 'default'=>'5'),
            'manual_review_3_text'   => array('group'=>'Manual Reviews','label'=>'Review 3 — feedback', 'type'=>'textarea', 'default'=>''),

            // ============================================================
            // 9c) Super Profile — public link hub (/super-profile)
            // ============================================================
            'super_profile_enabled' => array(
                'group'=>'Super Profile','label'=>'Enable Super Profile page','type'=>'switch','default'=>'0',
                'help'=>'When enabled, the storefront serves a responsive “link in bio” style page at /super-profile and /super-profile-nex-edu-classes.',
            ),
            'super_profile_show_in_nav' => array(
                'group'=>'Super Profile','label'=>'Show in header menu','type'=>'switch','default'=>'1',
            ),
            'super_profile_nav_label' => array(
                'group'=>'Super Profile','label'=>'Menu label','type'=>'text','default'=>'Super Profile',
            ),
            'super_profile_page_title' => array(
                'group'=>'Super Profile','label'=>'Browser page title (optional)','type'=>'text','default'=>'',
                'help'=>'Leave blank to use “Menu label · brand name”.',
            ),
            'super_profile_hero_title' => array(
                'group'=>'Super Profile','label'=>'Hero title','type'=>'text','default'=>'Important links',
            ),
            'super_profile_hero_subtitle' => array(
                'group'=>'Super Profile','label'=>'Hero subtitle','type'=>'textarea','default'=>'Tap a card to open YouTube, Telegram, WhatsApp, the course catalog and more — all in one place.',
            ),
            'super_profile_hero_image' => array(
                'group'=>'Super Profile','label'=>'Hero image (optional)','type'=>'image','default'=>'',
                'help'=>'Shown beside the hero on large screens. Square or wide JPEG/PNG works best.',
            ),
            'super_profile_footer_note' => array(
                'group'=>'Super Profile','label'=>'Note below the link grid','type'=>'textarea','default'=>'',
                'help'=>'Optional short line (e.g. office hours or a thank-you message). Plain text only.',
            ),
            'super_profile_links_json' => array(
                'group'=>'Super Profile','label'=>'Links (JSON)','type'=>'json',
                'default'=>'[{"label":"Explore courses","href":"/courses","icon":"fa-solid fa-graduation-cap","description":"Live, recorded & offline programs"},{"label":"Free book library","href":"/free-books","icon":"fa-solid fa-book-open","description":"Notes and resources"},{"label":"YouTube channel","href":"https://www.youtube.com","icon":"fab fa-youtube","description":"Video updates & free lessons"}]',
                'help'=>'Array of {label, href, icon?, description?, accent?}. Icons use Font Awesome classes (e.g. fab fa-youtube). For a visual editor use Admin → Super Profile.',
            ),
            'super_profile_layout' => array(
                'group'=>'Super Profile','label'=>'Page layout','type'=>'text','default'=>'hub',
                'help'=>'hub = centred “link in bio” (dark hub). promo = classic split hero + light link grid.',
            ),
            'super_profile_handle' => array(
                'group'=>'Super Profile','label'=>'Social handle (hub layout)','type'=>'text','default'=>'',
                'help'=>'e.g. @yourbrand — shown under the title in smaller type.',
            ),
            'super_profile_bio_line' => array(
                'group'=>'Super Profile','label'=>'Short tagline (hub layout)','type'=>'text','default'=>'',
                'help'=>'One line in small caps under the handle (e.g. course focus area).',
            ),
            'super_profile_metrics_json' => array(
                'group'=>'Super Profile','label'=>'Metric cards JSON (hub)','type'=>'json',
                'default'=>'[{"value":"8K+","label":"WA MEMBERS","icon":"fab fa-whatsapp","accent":"#22c55e"},{"value":"10K+","label":"TG MEMBERS","icon":"fab fa-telegram","accent":"#38bdf8"}]',
                'help'=>'Up to two objects: {value, label, icon, accent?}. accent is optional hex (e.g. #22c55e).',
            ),
            'super_profile_feature_json' => array(
                'group'=>'Super Profile','label'=>'Featured stat (hub)','type'=>'json',
                'default'=>'{"value":"30,000+","label":"STUDENTS HELPED TILL DATE","icon":"fa-solid fa-graduation-cap","accent":"#3b82f6"}',
                'help'=>'Single object: {value, label, icon, accent?} or {} to hide.',
            ),
            'super_profile_footer_badge' => array(
                'group'=>'Super Profile','label'=>'Footer pill text (hub)','type'=>'text','default'=>'OFFICIAL STUDENT HUB',
                'help'=>'Small centred pill under the links. Leave blank to hide.',
            ),
            'super_profile_allow_light_mode' => array(
                'group'=>'Super Profile','label'=>'Allow light theme toggle (hub)','type'=>'switch','default'=>'1',
                'help'=>'When on, visitors can switch dark/light. When off, the page stays on the default theme only.',
            ),
            'super_profile_theme_default' => array(
                'group'=>'Super Profile','label'=>'Default theme (hub)','type'=>'text','default'=>'dark',
                'help'=>'dark or light — first paint before the visitor toggles.',
            ),

            // ============================================================
            // 10) Misc
            // ============================================================
            
            // ============================================================
            //  Popup (optional promotional / announcement modal)
            // ============================================================
            'popup_enabled'          => array('group'=>'Popup','label'=>'Enable popup on site',     'type'=>'switch',   'default'=>'0', 'help'=>'Show a promotional or announcement popup when visitors open your website.'),
            'popup_once_per_session' => array('group'=>'Popup','label'=>'Show once per session',    'type'=>'switch',   'default'=>'1', 'help'=>'Prevents showing the popup again during the same browser session after closing.'),
            'popup_image'            => array('group'=>'Popup','label'=>'Popup image (optional)',   'type'=>'image',    'default'=>'',  'help'=>'Recommended: clean 16:9 or 4:3 banner image.'),
            'popup_title'            => array('group'=>'Popup','label'=>'Popup heading (optional)', 'type'=>'text',     'default'=>''),
            'popup_body'             => array('group'=>'Popup','label'=>'Popup message (optional)', 'type'=>'textarea', 'default'=>''),
            'popup_cta_label'        => array('group'=>'Popup','label'=>'Button label (optional)',  'type'=>'text',     'default'=>''),
            'popup_cta_href'         => array('group'=>'Popup','label'=>'Button link URL (optional)','type'=>'url',     'default'=>'/contact'),

            'feature_show_blog'    => array('group'=>'Toggles','label'=>'Show Blog menu',     'type'=>'switch',   'default'=>'1'),
            'feature_show_books'   => array('group'=>'Toggles','label'=>'Show Free Books',    'type'=>'switch',   'default'=>'1'),
            'feature_show_app_cta' => array('group'=>'Toggles','label'=>'Show App download CTA','type'=>'switch', 'default'=>'1'),

            // ── DEDICATED PAGES (About Us, Contact, Privacy, Terms, Refund) ──
            'page_about_badge'           => array('group'=>'Pages','label'=>'About page badge',           'type'=>'text',     'default'=>'About us'),
            'page_about_heading'         => array('group'=>'Pages','label'=>'About page main heading',    'type'=>'text',     'default'=>'', 'help'=>'Leave blank to use your brand name. Separate from Home page About Us.'),
            'page_about_subheading'      => array('group'=>'Pages','label'=>'About page intro subtitle',  'type'=>'textarea', 'default'=>'', 'help'=>'Shown under the About page heading. Leave blank to use your brand tagline.'),
            'page_about_story_heading'   => array('group'=>'Pages','label'=>'Story section heading',      'type'=>'text',     'default'=>'Our story'),
            'page_about_content'         => array('group'=>'Pages','label'=>'About page full content',    'type'=>'textarea', 'default'=>'', 'help'=>'Full About Us page story (plain text or HTML). Independent from the Home page About Us section.'),
            'page_about_image'           => array('group'=>'Pages','label'=>'About page image (optional)','type'=>'image',    'default'=>'', 'help'=>'Optional hero image for the About Us page.'),
            'page_about_mission_title'   => array('group'=>'Pages','label'=>'Mission heading',            'type'=>'text',     'default'=>'Our Mission'),
            'page_about_mission_content' => array('group'=>'Pages','label'=>'Mission content',            'type'=>'textarea', 'default'=>''),
            'page_about_vision_title'    => array('group'=>'Pages','label'=>'Vision heading',             'type'=>'text',     'default'=>'Our Vision'),
            'page_about_vision_content'  => array('group'=>'Pages','label'=>'Vision content',             'type'=>'textarea', 'default'=>''),

            'page_contact_badge'         => array('group'=>'Pages','label'=>'Contact page badge',         'type'=>'text',     'default'=>'Talk to us'),
            'page_contact_heading'       => array('group'=>'Pages','label'=>'Contact page heading',       'type'=>'text',     'default'=>"We're here to help"),
            'page_contact_subheading'    => array('group'=>'Pages','label'=>'Contact page subtitle',      'type'=>'textarea', 'default'=>'Have a question about a course, a bulk order or your existing account? Pick whichever channel works for you — our team replies during business hours.'),
            'page_contact_hours'         => array('group'=>'Pages','label'=>'Office / support hours',     'type'=>'text',     'default'=>'Mon–Sat · 10am – 7pm IST'),
            'page_contact_visit_heading' => array('group'=>'Pages','label'=>'Address section heading',    'type'=>'text',     'default'=>'Visit us'),

            'page_privacy_title'         => array('group'=>'Pages','label'=>'Privacy Policy title',       'type'=>'text',     'default'=>'Privacy Policy'),
            'page_privacy_updated'       => array('group'=>'Pages','label'=>'Last updated label',         'type'=>'text',     'default'=>'2026-05-09'),
            'page_privacy_content'       => array('group'=>'Pages','label'=>'Privacy Policy content',     'type'=>'textarea', 'default'=>'', 'help'=>'Supports plain text or HTML (<h2>, <p>, <ul><li>). Leave blank to show the default policy.'),

            'page_terms_title'           => array('group'=>'Pages','label'=>'Terms & Conditions title',   'type'=>'text',     'default'=>'Terms & Conditions'),
            'page_terms_updated'         => array('group'=>'Pages','label'=>'Last updated label',         'type'=>'text',     'default'=>'2026-05-09'),
            'page_terms_content'         => array('group'=>'Pages','label'=>'Terms & Conditions content', 'type'=>'textarea', 'default'=>'', 'help'=>'Supports plain text or HTML (<h2>, <p>, <ul><li>). Leave blank to show the default terms.'),

            'page_refund_title'          => array('group'=>'Pages','label'=>'Refund Policy title',        'type'=>'text',     'default'=>'Refund & Cancellation Policy'),
            'page_refund_updated'        => array('group'=>'Pages','label'=>'Last updated label',         'type'=>'text',     'default'=>'2026-05-09'),
            'page_refund_content'        => array('group'=>'Pages','label'=>'Refund Policy content',      'type'=>'textarea', 'default'=>'', 'help'=>'Supports plain text or HTML (<h2>, <p>, <ul><li>). Leave blank to show the default policy.'),
        );
    }
}

if (!function_exists('wb_all_values')) {
    /**
     * Returns a flat key=>value map for every Website Builder field, falling
     * back to defaults if the database row is missing.
     */
    function wb_all_values()
    {
        $out = array();
        foreach (wb_field_groups() as $key => $meta) {
            $out[$key] = wb_get($key, isset($meta['default']) ? $meta['default'] : '');
        }
        return $out;
    }
}

if (!function_exists('wb_grouped_fields')) {
    /**
     * Curated Website Builder schema grouped for the simplified admin UI.
     * Storage schema (`wb_field_groups`) keeps all legacy keys intact for
     * full backwards compatibility across existing storefronts & API endpoints.
     */
    function wb_grouped_fields()
    {
        $schema = wb_field_groups();
        $values = wb_all_values();
        $grouped = array();

        $layout = array(
            'Brand & Setup' => array(
                'storefront_mode', 'storefront_public_url', 'storefront_lms_portal_url',
                'brand_name', 'brand_tagline',
                'brand_logo', 'brand_favicon', 'brand_og_image',
                'color_brand', 'color_brand_hover', 'color_brand_grad_to', 'color_brand_glow',
                'color_accent', 'color_dark_bg', 'color_light_bg', 'color_star',
            ),
            'Home & Sections' => array(
                // E-Commerce hero & offers
                'hero_cta_primary_enabled', 'hero_cta_primary_label', 'hero_cta_primary_href',
                'hero_cta_secondary_enabled', 'hero_cta_secondary_label', 'hero_cta_secondary_href',
                'home_offers_title', 'home_offers_subtitle',
                // Shared stats bar & galleries
                'achievements_val_toppers', 'achievements_label_toppers',
                'achievements_val_students', 'achievements_label_students',
                'achievements_val_years', 'achievements_label_years',
                'home_achievers_heading', 'home_achievers_subheading',
                'home_gallery_heading', 'home_gallery_subheading',
                // E-Commerce benefits strip
                'home_features_enabled', 'home_features_heading',
                'home_feature_1_icon', 'home_feature_1_title', 'home_feature_2_icon', 'home_feature_2_title',
                'home_feature_3_icon', 'home_feature_3_title', 'home_feature_4_icon', 'home_feature_4_title',
                'home_feature_5_icon', 'home_feature_5_title', 'home_feature_6_icon', 'home_feature_6_title',
                // Shared About & FAQ
                'home_about_enabled', 'home_about_heading', 'home_about_body', 'home_about_image',
                'home_contact_enabled', 'home_contact_heading', 'home_contact_subheading', 'home_contact_image',
                'home_faq_heading', 'home_faq_subheading', 'home_faqs_json',
            ),
            'Team' => array(
                'team_enabled', 'team_heading', 'team_subheading', 'team_members_json',
            ),
            'Reviews & Popup' => array(
                'popup_enabled', 'popup_once_per_session', 'popup_image',
                'popup_title', 'popup_body', 'popup_cta_label', 'popup_cta_href',
                'google_reviews_enabled', 'featurable_widget_id',
                'google_places_api_key', 'google_place_id', 'google_reviews_min_stars',
                'google_reviews_heading', 'google_reviews_subheading', 'contact_google_reviews_url',
                'manual_review_1_name', 'manual_review_1_role', 'manual_review_1_rating', 'manual_review_1_text',
                'manual_review_2_name', 'manual_review_2_role', 'manual_review_2_rating', 'manual_review_2_text',
                'manual_review_3_name', 'manual_review_3_role', 'manual_review_3_rating', 'manual_review_3_text',
            ),
            'Contact & Footer' => array(
                'contact_phone', 'contact_email', 'contact_whatsapp', 'contact_address', 'contact_map_url',
                'social_youtube_enabled', 'social_youtube',
                'social_instagram_enabled', 'social_instagram',
                'social_facebook_enabled', 'social_facebook',
                'social_linkedin_enabled', 'social_linkedin',
                'social_telegram_enabled', 'social_telegram',
                'social_whatsapp_chan_enabled', 'social_whatsapp_chan',
                'social_playstore', 'social_appstore', 'social_laptop_app',
                'footer_about', 'footer_copyright',
            ),
            'Pages' => array(
                'page_about_badge', 'page_about_heading', 'page_about_subheading',
                'page_about_story_heading', 'page_about_content', 'page_about_image',
                'page_about_mission_title', 'page_about_mission_content',
                'page_about_vision_title', 'page_about_vision_content',
                'page_contact_badge', 'page_contact_heading', 'page_contact_subheading',
                'page_contact_hours', 'page_contact_visit_heading',
                'page_privacy_title', 'page_privacy_updated', 'page_privacy_content',
                'page_terms_title', 'page_terms_updated', 'page_terms_content',
                'page_refund_title', 'page_refund_updated', 'page_refund_content',
            ),
            'SEO & Tracking' => array(
                'feature_show_blog', 'feature_show_books', 'feature_show_app_cta',
                'seo_default_desc', 'seo_default_keywords', 'seo_google_verification',
                'marketing_tracking_enabled', 'marketing_ga4_measurement_id',
                'marketing_gtm_container_id', 'marketing_meta_pixel_id', 'marketing_clarity_id',
            ),
            'Selling & Orders' => array(
                'storefront_currency', 'storefront_tax_percent', 'storefront_order_prefix',
                'order_owner_email', 'storefront_pickup_loc',
                'storefront_home_delivery_enabled', 'storefront_shipping_charge_home_delivery', 'storefront_shipping_free_above',
                'storefront_invoice_business', 'storefront_invoice_address', 'storefront_invoice_gstin',
            ),
        );

        // Fields strictly belonging to E-Commerce mode (hidden cleanly in Basic Institute mode)
        $commerce_only_keys = array(
            'hero_cta_primary_enabled', 'hero_cta_primary_label', 'hero_cta_primary_href',
            'hero_cta_secondary_enabled', 'hero_cta_secondary_label', 'hero_cta_secondary_href',
            'home_offers_title', 'home_offers_subtitle',
            'home_features_enabled', 'home_features_heading',
            'home_feature_1_icon', 'home_feature_1_title', 'home_feature_2_icon', 'home_feature_2_title',
            'home_feature_3_icon', 'home_feature_3_title', 'home_feature_4_icon', 'home_feature_4_title',
            'home_feature_5_icon', 'home_feature_5_title', 'home_feature_6_icon', 'home_feature_6_title',
            'home_contact_enabled', 'home_contact_heading', 'home_contact_subheading', 'home_contact_image',
            'team_enabled', 'team_heading', 'team_subheading', 'team_members_json',
            'social_playstore', 'social_appstore', 'social_laptop_app',
            'feature_show_blog', 'feature_show_books', 'feature_show_app_cta',
            'marketing_gtm_container_id', 'marketing_meta_pixel_id', 'marketing_clarity_id',
        );

        // Ensure extra shipping keys exist in schema fallback cleanly if referenced
        if (!isset($schema['storefront_home_delivery_enabled'])) {
            $schema['storefront_home_delivery_enabled'] = array('group'=>'Selling & Orders','label'=>'Allow home delivery checkout','type'=>'switch','default'=>'1');
        }
        if (!isset($schema['storefront_shipping_charge_home_delivery'])) {
            $schema['storefront_shipping_charge_home_delivery'] = array('group'=>'Selling & Orders','label'=>'Home delivery charge','type'=>'number','default'=>'0');
        }
        if (!isset($schema['storefront_shipping_free_above'])) {
            $schema['storefront_shipping_free_above'] = array('group'=>'Selling & Orders','label'=>'Free delivery above amount (0 = always charge)','type'=>'number','default'=>'0');
        }

        foreach ($layout as $group => $keys) {
            $grouped[$group] = array();
            foreach ($keys as $key) {
                if (!isset($schema[$key])) continue;
                $meta = $schema[$key];
                $meta['group'] = $group;
                $meta['key'] = $key;
                $meta['value'] = isset($values[$key]) ? $values[$key] : (isset($meta['default']) ? $meta['default'] : '');
                if ($group === 'Selling & Orders' || $group === 'Team' || in_array($key, $commerce_only_keys, true)) {
                    $meta['modes'] = array('commerce');
                }
                $grouped[$group][] = $meta;
            }
        }
        return $grouped;
    }
}
