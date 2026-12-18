<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Free Library helper.
 *
 * Three-level taxonomy used by the public storefront's "Free Books / E-Library":
 *
 *   library_courses   →  e.g. "B.Com (Calcutta University)"
 *     library_sections →  e.g. "Semester 1"  (numbered/short label drives the
 *                         dashboard buttons)
 *       library_resources → e.g. "Micro Economics — PDF Notes" (link)
 *
 * The schema heals itself on first use, and seeds the B.Com tree from the
 * captured HTML so the page works the moment a buyer installs the LMS.
 */

if (!function_exists('library_ensure_schema')) {
    function library_ensure_schema($CI)
    {
        $db = $CI->db;
        if (!$db->table_exists('library_courses')) {
            $db->query("CREATE TABLE IF NOT EXISTS `library_courses` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(160) NOT NULL,
                `slug` VARCHAR(180) NOT NULL,
                `description` TEXT NULL,
                `icon` VARCHAR(80) NOT NULL DEFAULT 'fa-graduation-cap',
                `accent_color` VARCHAR(20) NOT NULL DEFAULT '#facc15',
                `cover_image` VARCHAR(255) NOT NULL DEFAULT '',
                `meta_title` VARCHAR(255) NOT NULL DEFAULT '',
                `meta_description` VARCHAR(500) NOT NULL DEFAULT '',
                `dashboard_title` VARCHAR(255) NOT NULL DEFAULT '',
                `dashboard_subtitle` VARCHAR(255) NOT NULL DEFAULT '',
                `footer_note` VARCHAR(255) NOT NULL DEFAULT '',
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `status` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `slug` (`slug`),
                KEY `status` (`status`),
                KEY `sort_order` (`sort_order`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (!$db->table_exists('library_sections')) {
            $db->query("CREATE TABLE IF NOT EXISTS `library_sections` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `course_id` INT(11) NOT NULL,
                `label` VARCHAR(160) NOT NULL COMMENT 'e.g. Semester 1',
                `short_label` VARCHAR(20) NOT NULL DEFAULT '' COMMENT 'e.g. 1 — shown on dashboard buttons',
                `slug` VARCHAR(180) NOT NULL,
                `description` VARCHAR(500) NOT NULL DEFAULT '',
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `status` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `course_slug` (`course_id`,`slug`),
                KEY `course_id` (`course_id`),
                KEY `status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (!$db->table_exists('library_resources')) {
            $db->query("CREATE TABLE IF NOT EXISTS `library_resources` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `section_id` INT(11) NOT NULL,
                `title` VARCHAR(255) NOT NULL,
                `tag` VARCHAR(80) NOT NULL DEFAULT 'PDF Notes',
                `url` VARCHAR(1000) NOT NULL,
                `tooltip` VARCHAR(255) NOT NULL DEFAULT '',
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `status` TINYINT(1) NOT NULL DEFAULT 1,
                `download_count` INT(11) NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `section_id` (`section_id`),
                KEY `status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        // Seed the captured B.Com tree once ever (never re-seed after admin deletes all courses).
        $already_seeded = false;
        if ($db->table_exists('general_settings')) {
            $seed_row = $db->select('velue_text')->from('general_settings')->where('key_text', 'library_bcom_seeded')->limit(1)->get()->row_array();
            $already_seeded = !empty($seed_row) && (string) $seed_row['velue_text'] === '1';
        }
        $course_count = library_count_rows($CI, 'library_courses');
        if ($course_count === 0 && !$already_seeded) {
            library_seed_bcom($CI);
            $course_count = library_count_rows($CI, 'library_courses');
        }
        if (!$already_seeded && $course_count > 0 && $db->table_exists('general_settings')) {
            $exists_row = $db->select('id')->from('general_settings')->where('key_text', 'library_bcom_seeded')->limit(1)->get()->row_array();
            if (!empty($exists_row)) {
                $db->where('key_text', 'library_bcom_seeded')->update('general_settings', array('velue_text' => '1'));
            } else {
                $db->insert('general_settings', array('key_text' => 'library_bcom_seeded', 'velue_text' => '1'));
            }
        }
    }
}

if (!function_exists('library_count_rows')) {
    function library_count_rows($CI, $table)
    {
        if (!$CI->db->table_exists($table)) return 0;
        return (int) $CI->db->count_all_results($table);
    }
}

if (!function_exists('library_make_slug')) {
    function library_make_slug($text, $maxLen = 160)
    {
        $CI =& get_instance();
        $CI->load->helper('storefront_v2');
        return storefront_v2_make_slug($text, $maxLen);
    }
}

if (!function_exists('library_unique_slug')) {
    function library_unique_slug($CI, $base, $table, $excludeId = 0, $where = '')
    {
        $base = library_make_slug($base);
        if ($base === '') $base = 'item';
        $slug = $base;
        $i = 2;
        while (true) {
            $sql = "SELECT id FROM `{$table}` WHERE slug=" . $CI->db->escape($slug);
            if ($excludeId > 0) $sql .= " AND id <> " . (int) $excludeId;
            if ($where !== '') $sql .= " AND " . $where;
            $row = $CI->db->query($sql . " LIMIT 1")->row_array();
            if (empty($row)) return $slug;
            $slug = $base . '-' . $i++;
            if ($i > 999) return $base . '-' . substr(md5(uniqid('', true)), 0, 6);
        }
        return $base;
    }
}

if (!function_exists('library_seed_bcom')) {
    /**
     * Seed the captured B.Com Calcutta University library so the
     * /free-books page is fully populated on day one.
     */
    function library_seed_bcom($CI)
    {
        $now = date('Y-m-d H:i:s');
        $CI->db->insert('library_courses', array(
            'name'        => 'B.Com (Calcutta University)',
            'slug'        => 'bcom-calcutta-university',
            'description' => 'Calcutta University B.Com CCF — syllabus, PDF notes and previous year questions for Semesters 1 to 6.',
            'icon'        => 'fa-chart-line',
            'accent_color'=> '#facc15',
            'meta_title'  => 'B.Com Notes & Syllabus | Calcutta University',
            'meta_description' => 'Download Free PDF Notes, Books & CCF Syllabus for B.Com Sem 1-6 (Calcutta University).',
            'dashboard_title'    => 'B.Com Notes & Syllabus | Calcutta University',
            'dashboard_subtitle' => 'Download Free PDF Notes, Books & CCF Syllabus for Sem 1-6',
            'footer_note'        => 'You can download these notes from our NEX Edu Classes Telegram Channel',
            'sort_order' => 1,
            'status'     => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $course_id = (int) $CI->db->insert_id();

        $tree = array(
            '1' => array(
                'label' => 'Semester 1 Resources',
                'items' => array(
                    array('Complete Syllabus (CCF)',     'Core Document', 'https://nexedu.org/calcutta-university-bcom-semester-1-ccf-syllabus/'),
                    array('Entrepreneurship Dev.',       'PDF Notes',     'https://drive.google.com/file/d/1cVQUzwQ8Z5XyElHcXWlqmVbVdOyMNPBK/view?usp=drive_link'),
                    array('Micro Economics',             'PDF Notes',     'https://drive.google.com/file/d/1_OMKdjudp38asiTgffJGaFu2hX5vmwOT/view?usp=sharing'),
                    array('Principles of Management',    'PDF Notes',     'https://drive.google.com/file/d/1udwHcsYYFKYl_f3j9VolD09FqfXM1Kga/view?usp=sharing'),
                    array('Financial Accounting I',      'PDF Notes',     'https://drive.google.com/file/d/182LER3fQMiq6NK4Lg0Ud89s4wQeTJvmm/view?usp=sharing'),
                    array('Env. Studies (ENVS)',         'PDF Notes',     'https://drive.google.com/file/d/1An-YcD-shyM9yfMUB8IpsUoa1gKq5KN7/view?usp=sharing'),
                    array('English AEC',                 'PDF Notes',     'https://drive.google.com/file/d/11hJC63OrYJLphEWhOVIUnfrb5GozToFU/view?usp=sharing'),
                    array('CVAC',                        'PDF Notes',     'https://drive.google.com/file/d/13w0ZtbZZ3YrHBDNc5DZmWAGFP3iuAj6E/view?usp=sharing'),
                ),
            ),
            '2' => array(
                'label' => 'Semester 2 Resources',
                'items' => array(
                    array('Official Syllabus',     'PDF',   'https://drive.google.com/file/d/1tlu4k4Ei0xicGoc3gsoeyWg9pqNoWmSc/view?usp=sharing'),
                    array('Cost & Management',     'Notes', 'https://drive.google.com/file/d/1ASLgBUSQVlkPPbMQEJmwF04W5sjJhoyk/view?usp=drive_link'),
                    array('Macro Economics',       'Notes', 'https://drive.google.com/file/d/1hKviZg51Xxm4bCqhweK-H5JZ7LwOnWey/view?usp=drive_link'),
                    array('MMHRM',                 'Notes', 'https://drive.google.com/file/d/1M9iit_oTMx5H5qDLyQi-JGM5efd8tLUF/view?usp=drive_link'),
                    array('Info Technology (IT)',  'Notes', 'https://drive.google.com/file/d/1RexIT733Bhwqdme_sDsIQgKNDyqzejK6/view?usp=drive_link'),
                    array('ENVS',                  'Notes', 'https://drive.google.com/file/d/11Ol-t0HNw1Djmv58q4iJI6sTdTfPygev/view?usp=drive_link'),
                    array('English AEC',           'PDF Notes', 'https://drive.google.com/file/d/1U3VCintASrWISfLSepYMCRogrwo1TCxq/view?usp=sharing'),
                    array('Value Oriented',        'PDF Notes', 'https://drive.google.com/file/d/1qs8lHIHcWwSVSlqb1SSjw5kuMfzm0wmR/view?usp=sharing'),
                    array('Lifestyle Diseases',    'PDF Notes', 'https://drive.google.com/file/d/1EbY68DUiRfZ7DijeoQe9nTR1LM-oqZCp/view?usp=sharing'),
                ),
            ),
            '3' => array(
                'label' => 'Semester 3 Resources',
                'items' => array(
                    array('NEX Edu Syllabus',       'Recommended',   'https://drive.google.com/file/d/1EMY9vlVLRDUQa7tAZ96C0KD2nKoC1_K8/view?usp=sharing'),
                    array('Official CU Syllabus',   'PDF',           'https://drive.google.com/file/d/1qJrb7l96DjNSVY00wiUeYtzJ7lAh00yP/view?usp=drive_link'),
                    array('Indian Economic Env.',   'Subject Book',  'https://drive.google.com/file/d/1AryHDje0PWI2ZDJR1Sk8ZWHGA7XgUsSo/view?usp=sharing'),
                    array('Direct Tax',             'Subject Book',  'https://drive.google.com/file/d/13QDFSJz8KWBecS6AkCNAscW3BB9qCNNV/view?usp=sharing'),
                    array('Cost Accounting',        'Subject Book',  'https://drive.google.com/file/d/1OkdwN_fYH00rMgHARVaymTIEbgoKYoaI/view?usp=sharing'),
                    array('Consumer Behaviour',     'Subject Book',  'https://drive.google.com/file/d/1bSY7uiTR1-Kozx7D3Qt8s88cIlU6-j7l/view?usp=sharing'),
                    array('English AEC',            'PDF Notes',     'https://drive.google.com/file/d/137VZjMeWYQce_CjwT4FHiQ9lV-taNiux/view?usp=sharing'),
                ),
            ),
            '4' => array(
                'label' => 'Semester 4 Resources',
                'items' => array(
                    array('Official Syllabus',          'PDF',   'https://drive.google.com/file/d/1__cj7luhv0yYindbiUedzcT9EjcdoeUw/view?usp=drive_link'),
                    array('Financial Accounting',       'Notes', 'https://drive.google.com/file/d/1Ldv0aV9JULg0TtTca98et3IOKOBJaWu8/view?usp=drive_link'),
                    array('Direct Tax',                 'Notes', 'https://drive.google.com/file/d/1cpUUw_-oitc6VQkf0lglGfa3oX8GDmpv/view?usp=drive_link'),
                    array('Business Reg. (BRF)',        'Notes', 'https://drive.google.com/file/d/1To_i8DZvm3KIl-_G5Et4W_3PN8FmKHUR/view?usp=drive_link'),
                    array('E-commerce & Comm.',         'Notes', 'https://drive.google.com/file/d/1B2c-PZEM7ntncfoyRrfUMHR42J-gLEEN/view?usp=drive_link'),
                    array('Sales Management',           'Notes', 'https://drive.google.com/file/d/17UNbOBweeV2HUb4Vbqipag836JvrJadw/view?usp=drive_link'),
                ),
            ),
            '5' => array(
                'label' => 'Semester 5 Resources',
                'items' => array(
                    array('Official Syllabus',     'PDF',   'https://drive.google.com/file/d/1AOjXGhiINPGrfiWsKXEVDgHLc-nOpcYV/view?usp=sharing'),
                    array('Corporate Accounting',  'Notes', 'https://drive.google.com/file/d/1NK3AbwjtF7-ONdrsTThEXgR2sNbMVTop/view?usp=sharing'),
                    array('Maths & Stats',         'Notes', 'https://drive.google.com/file/d/1ftJ9o6i2MGjLYdtD-LW21WXLJapH-gLP/view?usp=drive_link'),
                    array('Company Law',           'Notes', 'https://drive.google.com/file/d/1uJLKmBtFAoN4tX4Y_McBjaw06ZdZdZB1/view?usp=sharing'),
                    array('Pricing Management',    'Notes', 'https://drive.google.com/file/d/1DSbXUt1csHkwXc56kExzZx3gLNBDgJTV/view?usp=sharing'),
                    array('Accounting Theories',   'Notes', 'https://drive.google.com/file/d/1r0UEYg_sV0pyQ0Y0CvTuYcXWqcSm3kdy/view?usp=sharing'),
                ),
            ),
            '6' => array(
                'label' => 'Semester 6 Resources',
                'items' => array(
                    array('Official Syllabus',         'PDF',   'https://drive.google.com/file/d/12LWnBuLxHBPbGegoG3wFq6i2QFfvL752/view?usp=drive_link'),
                    array('Financial Management',      'Notes', 'https://drive.google.com/file/d/1-MFkzkZwEtXVAE-2Qn49Z9PQtEX402Es/view?usp=sharing'),
                    array('Indirect Tax',              'Notes', 'https://drive.google.com/file/d/1KDZi4sarjE33UsqUO4D5ENa6VBlKru8H/view?usp=sharing'),
                    array('Audit',                     'Notes', 'https://drive.google.com/file/d/1X1yfpnmJtl6Cots5OxLNBqN_5fHLH6Ei/view?usp=sharing'),
                    array('Indian Financial System',   'Notes', 'https://drive.google.com/file/d/1qATSHi3fc6tmFuyG5sbcw-TMdeB4nkC2/view?usp=sharing'),
                    array('Marketing Both',            'Notes', 'https://drive.google.com/file/d/1jh4HsvrIFf1wRFoHkFmJPTDpKyPGaWlC/view?usp=sharing'),
                ),
            ),
        );

        $sort = 1;
        foreach ($tree as $short => $sec) {
            $CI->db->insert('library_sections', array(
                'course_id'   => $course_id,
                'label'       => $sec['label'],
                'short_label' => $short,
                'slug'        => 'semester-' . $short,
                'sort_order'  => $sort++,
                'status'      => 1,
                'created_at'  => $now,
            ));
            $sec_id = (int) $CI->db->insert_id();
            $rsort = 1;
            foreach ($sec['items'] as $item) {
                $CI->db->insert('library_resources', array(
                    'section_id' => $sec_id,
                    'title'      => $item[0],
                    'tag'        => $item[1],
                    'url'        => $item[2],
                    'sort_order' => $rsort++,
                    'status'     => 1,
                    'created_at' => $now,
                ));
            }
        }
    }
}

if (!function_exists('library_get_courses')) {
    /**
     * @param bool $publicOnly  filter to status=1
     * @return array
     */
    function library_get_courses($CI, $publicOnly = true)
    {
        if (!$CI->db->table_exists('library_courses')) return array();
        $where = $publicOnly ? "WHERE status = 1" : "";
        return $CI->db->query("SELECT * FROM library_courses {$where} ORDER BY sort_order ASC, name ASC")->result_array();
    }
}

if (!function_exists('library_get_course_tree')) {
    /**
     * Loads a course with its sections and resources nested in one shot.
     *
     * @param string|int $idOrSlug
     * @param bool       $publicOnly
     */
    function library_get_course_tree($CI, $idOrSlug, $publicOnly = true)
    {
        if (!$CI->db->table_exists('library_courses')) return null;
        $where = is_numeric($idOrSlug)
            ? "id = " . (int) $idOrSlug
            : "slug = " . $CI->db->escape((string) $idOrSlug);
        if ($publicOnly) $where .= " AND status = 1";
        $course = $CI->db->query("SELECT * FROM library_courses WHERE {$where} LIMIT 1")->row_array();
        if (empty($course)) return null;

        $course_id = (int) $course['id'];
        $statusFilter = $publicOnly ? "AND status = 1" : "";
        $sections = $CI->db->query("SELECT * FROM library_sections WHERE course_id = {$course_id} {$statusFilter} ORDER BY sort_order ASC, id ASC")->result_array();

        $section_ids = array();
        foreach ($sections as $s) $section_ids[] = (int) $s['id'];
        $resources_by_section = array();
        if (!empty($section_ids)) {
            $idsCsv = implode(',', $section_ids);
            $rows = $CI->db->query("SELECT * FROM library_resources WHERE section_id IN ({$idsCsv}) {$statusFilter} ORDER BY section_id ASC, sort_order ASC, id ASC")->result_array();
            foreach ($rows as $r) {
                $sid = (int) $r['section_id'];
                if (!isset($resources_by_section[$sid])) $resources_by_section[$sid] = array();
                $resources_by_section[$sid][] = $r;
            }
        }
        foreach ($sections as &$s) {
            $sid = (int) $s['id'];
            $s['resources'] = isset($resources_by_section[$sid]) ? $resources_by_section[$sid] : array();
        }
        unset($s);
        $course['sections'] = $sections;
        return $course;
    }
}

if (!function_exists('library_shape_course_summary')) {
    function library_shape_course_summary(array $row)
    {
        return array(
            'id'             => (int) $row['id'],
            'name'           => (string) $row['name'],
            'slug'           => (string) $row['slug'],
            'description'    => (string) ($row['description'] ?? ''),
            'icon'           => (string) ($row['icon'] ?? 'fa-graduation-cap'),
            'accent_color'   => (string) ($row['accent_color'] ?? '#facc15'),
            'cover_image'    => empty($row['cover_image']) ? '' : (preg_match('~^https?://~i', $row['cover_image']) ? $row['cover_image'] : rtrim(base_url(), '/') . '/' . ltrim($row['cover_image'], '/')),
            'section_count'  => isset($row['section_count']) ? (int) $row['section_count'] : 0,
            'resource_count' => isset($row['resource_count']) ? (int) $row['resource_count'] : 0,
        );
    }
}

if (!function_exists('library_shape_course_detail')) {
    function library_shape_course_detail(array $course)
    {
        $sections = array();
        foreach (($course['sections'] ?? array()) as $s) {
            $resources = array();
            foreach (($s['resources'] ?? array()) as $r) {
                $resources[] = array(
                    'id'    => (int) $r['id'],
                    'title' => (string) $r['title'],
                    'tag'   => (string) ($r['tag'] ?? ''),
                    'url'   => (string) $r['url'],
                    'tooltip' => (string) ($r['tooltip'] ?? ''),
                );
            }
            $sections[] = array(
                'id'           => (int) $s['id'],
                'label'        => (string) $s['label'],
                'short_label'  => (string) ($s['short_label'] ?? ''),
                'slug'         => (string) $s['slug'],
                'description'  => (string) ($s['description'] ?? ''),
                'resources'    => $resources,
            );
        }
        return array(
            'id'                  => (int) $course['id'],
            'name'                => (string) $course['name'],
            'slug'                => (string) $course['slug'],
            'description'         => (string) ($course['description'] ?? ''),
            'icon'                => (string) ($course['icon'] ?? 'fa-graduation-cap'),
            'accent_color'        => (string) ($course['accent_color'] ?? '#facc15'),
            'cover_image'         => empty($course['cover_image']) ? '' : (preg_match('~^https?://~i', $course['cover_image']) ? $course['cover_image'] : rtrim(base_url(), '/') . '/' . ltrim($course['cover_image'], '/')),
            'meta_title'          => (string) ($course['meta_title'] ?? ''),
            'meta_description'    => (string) ($course['meta_description'] ?? ''),
            'dashboard_title'     => (string) ($course['dashboard_title'] ?? $course['name']),
            'dashboard_subtitle'  => (string) ($course['dashboard_subtitle'] ?? ''),
            'footer_note'         => (string) ($course['footer_note'] ?? ''),
            'sections'            => $sections,
        );
    }
}
