<?php
defined('BASEPATH') OR exit('No direct access allowed');

if (!function_exists('nexedu_live_active_history_row')) {
    /** Latest active live_class_history row for batch (any provider). */
    function nexedu_live_active_history_row($ci, $batch_id)
    {
        $batch_id = (int)$batch_id;
        if ($batch_id <= 0) {
            return null;
        }
        $ci->db->from('live_class_history');
        $ci->db->where('batch_id', $batch_id);
        $ci->db->group_start();
        $ci->db->where('end_time', '');
        $ci->db->or_where('end_time IS NULL', null, false);
        $ci->db->or_where('end_time', '0000-00-00 00:00:00');
        $ci->db->group_end();
        $ci->db->order_by('id', 'desc');
        $ci->db->limit(1);
        $q = $ci->db->get();
        if (!$q || $q->num_rows() === 0) {
            return null;
        }
        return $q->row_array();
    }
}
