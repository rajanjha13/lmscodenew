<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Api_v1_Controller.php';

/**
 * Public Free-Library API for the storefront SPA.
 *
 *   GET /api/v1/library/courses              list of visible courses (cards)
 *   GET /api/v1/library/courses/{slug}       full tree for one course
 *
 * Cached for 5 minutes via ETag for cheap revalidation by the SPA build.
 */
class Library extends Api_v1_Controller
{
    public function courses()
    {
        $this->load->helper('library');
        library_ensure_schema($this);

        $rows = $this->db->query("
            SELECT c.id, c.name, c.slug, c.description, c.icon, c.accent_color, c.cover_image,
                   (SELECT COUNT(*) FROM library_sections s WHERE s.course_id = c.id AND s.status = 1) AS section_count,
                   (SELECT COUNT(*) FROM library_resources r
                      INNER JOIN library_sections s2 ON s2.id = r.section_id
                      WHERE s2.course_id = c.id AND r.status = 1 AND s2.status = 1) AS resource_count
            FROM library_courses c
            WHERE c.status = 1
            ORDER BY c.sort_order ASC, c.name ASC
        ")->result_array();

        $items = array_map('library_shape_course_summary', $rows);
        $this->_emit_with_etag(array('items' => $items), 300);
    }

    public function course($slug = null)
    {
        $this->load->helper('library');
        library_ensure_schema($this);
        $slug = (string) $slug;
        if ($slug === '') $this->fail('NOT_FOUND', 'Course not found', 404);

        $course = library_get_course_tree($this, $slug, true);
        if (empty($course)) $this->fail('NOT_FOUND', 'Course not found', 404);

        $this->_emit_with_etag(library_shape_course_detail($course), 300);
    }

    private function _emit_with_etag(array $payload, $max_age = 300)
    {
        $body = json_encode(array('ok' => true, 'data' => $payload), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $etag = '"' . md5($body) . '"';
        header('Cache-Control: public, max-age=' . (int) $max_age);
        header('ETag: ' . $etag);
        if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
            $this->output->set_status_header(304);
            return;
        }
        $this->output->set_content_type('application/json; charset=utf-8')->set_output($body);
    }
}
