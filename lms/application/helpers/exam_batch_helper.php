<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Many-to-many exams ↔ batches. exams.batch_id remains the “primary” batch (legacy + folder context).
 */
if (!function_exists('exam_batch_ensure_schema')) {
    function exam_batch_ensure_schema($db)
    {
        if (!$db) {
            return;
        }
        $db->query("CREATE TABLE IF NOT EXISTS `exam_batches` (
            `exam_id` INT(11) NOT NULL,
            `batch_id` INT(11) NOT NULL,
            PRIMARY KEY (`exam_id`,`batch_id`),
            KEY `idx_eb_batch` (`batch_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        $db->query("INSERT IGNORE INTO `exam_batches` (`exam_id`, `batch_id`) SELECT `id`, `batch_id` FROM `exams` WHERE `batch_id` IS NOT NULL AND `batch_id` > 0");
    }
}

if (!function_exists('exam_batch_normalize_ids_from_input')) {
    /**
     * Reads batch_ids[] or falls back to single batch_id.
     * @param object $CI CodeIgniter instance
     * @return int[] unique positive batch ids
     */
    function exam_batch_normalize_ids_from_input($CI)
    {
        $ids = array();
        $raw = $CI->input->post('batch_ids');
        if (is_array($raw)) {
            foreach ($raw as $r) {
                $id = (int)$r;
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        }
        $ids = array_values(array_unique($ids));
        if (empty($ids)) {
            $one = (int)$CI->input->post('batch_id', true);
            if ($one > 0) {
                $ids[] = $one;
            }
        }
        return $ids;
    }
}

if (!function_exists('exam_batch_sync')) {
    /**
     * Replaces exam_batches rows and sets exams.batch_id to the first id.
     */
    function exam_batch_sync($db, $db_model, $exam_id, $batch_ids)
    {
        exam_batch_ensure_schema($db);
        $exam_id = (int)$exam_id;
        if ($exam_id <= 0) {
            return;
        }
        $db_model->delete_data('exam_batches', array('exam_id' => $exam_id));
        $first = 0;
        foreach ((array)$batch_ids as $bid) {
            $bid = (int)$bid;
            if ($bid <= 0) {
                continue;
            }
            if ($first === 0) {
                $first = $bid;
            }
            $db_model->insert_data('exam_batches', array('exam_id' => $exam_id, 'batch_id' => $bid));
        }
        if ($first > 0) {
            $db_model->update_data_limit('exams', array('batch_id' => $first), array('id' => $exam_id), 1);
        }
    }
}

if (!function_exists('exam_sql_visible_for_batches')) {
    /**
     * SQL predicate: exam visible if primary batch OR junction matches list.
     * $batch_list_sql must be a safe comma-separated list of ints (no parens).
     */
    function exam_sql_visible_for_batches($exam_alias, $batch_list_sql)
    {
        return '('.$exam_alias.'.batch_id IN ('.$batch_list_sql.') OR EXISTS (SELECT 1 FROM exam_batches eb_vis WHERE eb_vis.exam_id = '.$exam_alias.'.id AND eb_vis.batch_id IN ('.$batch_list_sql.')))';
    }
}
