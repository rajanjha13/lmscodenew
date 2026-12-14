<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * NexEDU test platform: batch-scoped papers, folder tree, optional sections, results tables.
 * Calls idempotent schema helpers used across admin / student / API.
 */
if (!function_exists('nexedu_test_platform_ensure_schema')) {
    function nexedu_test_platform_ensure_schema($db)
    {
        if (!$db) {
            return;
        }
        $CI =& get_instance();
        if ($CI) {
            $CI->load->helper(array('test_folder', 'exam_batch', 'exam_sections', 'exam_advanced'));
        } else {
            $ci2 =& get_instance();
            if ($ci2) {
                $ci2->load->helper('exam_advanced');
            }
        }
        test_folder_ensure_schema($db);
        exam_batch_ensure_schema($db);
        exam_sections_ensure_schema($db);
        nexedu_exam_advanced_ensure_schema($db);
    }
}

if (!function_exists('nexedu_exam_sections_summary')) {
    /**
     * Short label for exam list (e.g. "3 sections" or "—").
     */
    function nexedu_exam_sections_summary($sections_json_raw)
    {
        if (!function_exists('exam_sections_decode_list')) {
            $ci =& get_instance();
            if ($ci) {
                $ci->load->helper('exam_sections');
            }
        }
        $list = exam_sections_decode_list($sections_json_raw);
        $n = count($list);
        if ($n < 1) {
            return '—';
        }
        return (string) $n . ' sec.';
    }
}

if (!function_exists('nexedu_exam_attempt_counts')) {
    /**
     * @param object $db CI_DB
     * @param int[] $mock_ids exam ids with type mock (1)
     * @param int[] $practice_ids exam ids with type practice (2)
     * @return array<int,int> paper_id => count of distinct students with at least one attempt row
     */
    function nexedu_exam_attempt_counts($db, array $mock_ids, array $practice_ids)
    {
        $out = array();
        $mock_ids = array_values(array_unique(array_filter(array_map('intval', $mock_ids))));
        $practice_ids = array_values(array_unique(array_filter(array_map('intval', $practice_ids))));
        if (!empty($mock_ids)) {
            $in = implode(',', $mock_ids);
            $q = $db->query('SELECT paper_id, COUNT(DISTINCT student_id) AS c FROM mock_result WHERE paper_id IN ('.$in.') GROUP BY paper_id');
            if ($q) {
                foreach ($q->result_array() as $r) {
                    $out[(int) $r['paper_id']] = (int) $r['c'];
                }
            }
        }
        if (!empty($practice_ids)) {
            $in = implode(',', $practice_ids);
            $q = $db->query('SELECT paper_id, COUNT(DISTINCT student_id) AS c FROM practice_result WHERE paper_id IN ('.$in.') GROUP BY paper_id');
            if ($q) {
                foreach ($q->result_array() as $r) {
                    $out[(int) $r['paper_id']] = (int) $r['c'];
                }
            }
        }
        return $out;
    }
}
