<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * MCQ paper leaderboard: best percentage per student for a given paper (mock or practice table).
 */
if (!function_exists('nexedu_mcqp_leaderboard_for_paper')) {
    function nexedu_mcqp_leaderboard_for_paper($db_model, $paper_id, $exam_type, $limit = 10)
    {
        $paper_id = (int)$paper_id;
        $exam_type = (int)$exam_type;
        $limit = max(1, min(50, (int)$limit));
        if ($paper_id <= 0) {
            return array();
        }
        $table = ($exam_type === 1) ? 'mock_result' : 'practice_result';
        $sql = "SELECT s.name AS student_name, t.student_id AS student_id, t.best_pct AS percentage
                FROM (
                    SELECT student_id, MAX(CAST(percentage AS DECIMAL(12,4))) AS best_pct
                    FROM `" . $table . "`
                    WHERE paper_id = " . $paper_id . "
                    GROUP BY student_id
                ) AS t
                INNER JOIN students s ON s.id = t.student_id
                ORDER BY t.best_pct DESC, s.name ASC
                LIMIT " . $limit;
        $rows = $db_model->custom_slect_query($sql);
        return is_array($rows) ? $rows : array();
    }
}

if (!function_exists('nexedu_mcqp_leaderboard_with_user')) {
    /**
     * Returns top N scorers and the current student's rank/percentage (best attempt).
     */
    function nexedu_mcqp_leaderboard_with_user($db_model, $paper_id, $exam_type, $student_id, $top_limit = 5)
    {
        $paper_id = (int)$paper_id;
        $exam_type = (int)$exam_type;
        $student_id = (int)$student_id;
        $top_limit = max(1, min(50, (int)$top_limit));
        if ($paper_id <= 0) {
            return array('top_rows' => array(), 'your_rank' => null, 'your_percentage' => null);
        }
        $table = ($exam_type === 1) ? 'mock_result' : 'practice_result';
        $sql = "SELECT s.name AS student_name, t.student_id AS student_id, t.best_pct AS percentage
                FROM (
                    SELECT student_id, MAX(CAST(percentage AS DECIMAL(12,4))) AS best_pct
                    FROM `" . $table . "`
                    WHERE paper_id = " . $paper_id . "
                    GROUP BY student_id
                ) AS t
                INNER JOIN students s ON s.id = t.student_id
                ORDER BY t.best_pct DESC, s.name ASC";
        $rows = $db_model->custom_slect_query($sql);
        if (!is_array($rows)) {
            $rows = array();
        }

        $out_top = array();
        $your_rank = null;
        $your_percentage = null;
        foreach ($rows as $idx => $r) {
            $rank = $idx + 1;
            $sid = isset($r['student_id']) ? (int)$r['student_id'] : 0;
            $pct = isset($r['percentage']) ? (float)$r['percentage'] : 0.0;
            if ($rank <= $top_limit) {
                $out_top[] = $r;
            }
            if ($student_id > 0 && $sid === $student_id) {
                $your_rank = $rank;
                $your_percentage = $pct;
            }
        }

        return array(
            'top_rows' => $out_top,
            'your_rank' => $your_rank,
            'your_percentage' => $your_percentage,
        );
    }
}
