<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Auto-enroll batch helper.
 *
 * Lets admins pick a Free / Demo batch in Admin Panel -> General Settings -> Auto-Enroll Batch.
 * Persisted in `general_settings` under key `default_register_batch_id`.
 * All student self-registration paths (Web, Storefront API v1, Android, iOS) call
 * nex_default_register_batch_row() / nex_enroll_student_in_batch() so every new student
 * automatically receives access to that batch.
 */

if (!function_exists('nex_default_register_batch_id')) {
    function nex_default_register_batch_id($CI)
    {
        if ($CI && isset($CI->db) && $CI->db->table_exists('general_settings')) {
            $row = $CI->db->select('velue_text')
                ->from('general_settings')
                ->where('key_text', 'default_register_batch_id')
                ->limit(1)
                ->get();
            if ($row && $row->num_rows() > 0) {
                $r = $row->row_array();
                $val = trim((string) (isset($r['velue_text']) ? $r['velue_text'] : ''));
                if ($val !== '') {
                    return max(0, (int) $val);
                }
            }
        }
        if (defined('NEX_DEFAULT_SELF_REGISTRATION_BATCH_ID') && (int) NEX_DEFAULT_SELF_REGISTRATION_BATCH_ID > 0) {
            return (int) NEX_DEFAULT_SELF_REGISTRATION_BATCH_ID;
        }
        return 0;
    }
}

if (!function_exists('nex_default_register_batch_row')) {
    function nex_default_register_batch_row($CI, $admin_id = 0)
    {
        $bid = nex_default_register_batch_id($CI);
        if ($bid <= 0) return null;

        $CI->db->select('*')->from('batches')->where('id', $bid)->where('status', 1);
        if ((int) $admin_id > 0) {
            $CI->db->where('admin_id', (int) $admin_id);
        }
        $q = $CI->db->limit(1)->get();
        if (!$q || $q->num_rows() === 0) return null;
        return array($q->row_array());
    }
}

if (!function_exists('nex_enroll_student_in_batch')) {
    /**
     * Idempotently enrolls a student into a batch (`sudent_batchs` + `students.batch_id` / `multi_batch`).
     * Never duplicates rows and never overwrites an existing primary batch.
     *
     * @return bool true if newly inserted into sudent_batchs, false if already enrolled or invalid
     */
    function nex_enroll_student_in_batch($CI, $student_id, $batch_id, $admin_id = 0, $added_by = 'auto')
    {
        $student_id = (int) $student_id;
        $batch_id   = (int) $batch_id;
        $admin_id   = (int) $admin_id;
        if ($student_id <= 0 || $batch_id <= 0) return false;

        $existsQ = $CI->db->select('id')
            ->from('sudent_batchs')
            ->where('student_id', $student_id)
            ->where('batch_id', $batch_id)
            ->limit(1)
            ->get();
        $inserted = false;
        if (!$existsQ || $existsQ->num_rows() === 0) {
            if ($admin_id <= 0) {
                $bRow = $CI->db->select('admin_id')->from('batches')->where('id', $batch_id)->limit(1)->get();
                if ($bRow && $bRow->num_rows() > 0) {
                    $admin_id = (int) $bRow->row()->admin_id;
                }
            }
            $CI->db->insert('sudent_batchs', array(
                'student_id' => $student_id,
                'batch_id'   => $batch_id,
                'added_by'   => (string) $added_by,
                'admin_id'   => $admin_id > 0 ? $admin_id : 1,
            ));
            $inserted = true;
        }

        // Keep students.batch_id & multi_batch in sync without overwriting an existing primary batch.
        $sQ = $CI->db->select('batch_id, multi_batch')->from('students')->where('id', $student_id)->limit(1)->get();
        if ($sQ && $sQ->num_rows() > 0) {
            $sRow = $sQ->row_array();
            $upd = array();
            $curBatch = trim((string) (isset($sRow['batch_id']) ? $sRow['batch_id'] : ''));
            if ($curBatch === '' || $curBatch === '0') {
                $upd['batch_id'] = (string) $batch_id;
            }
            $multiRaw = isset($sRow['multi_batch']) ? (string) $sRow['multi_batch'] : '';
            $multiArr = json_decode($multiRaw, true);
            if (!is_array($multiArr)) $multiArr = array();
            $multiStr = array_values(array_filter(array_map('strval', $multiArr), function($v) {
                return trim($v) !== '' && trim($v) !== '0';
            }));
            $bidStr = (string) $batch_id;
            if (!in_array($bidStr, $multiStr, true)) {
                $multiStr[] = $bidStr;
                $upd['multi_batch'] = json_encode(array_values(array_unique($multiStr)));
            }
            if (!empty($upd)) {
                $CI->db->where('id', $student_id)->update('students', $upd);
            }
        }

        return $inserted;
    }
}

if (!function_exists('nex_backfill_students_to_batch')) {
    /**
     * Enrolls every existing student not yet in $batch_id (idempotent & safe to re-run).
     */
    function nex_backfill_students_to_batch($CI, $batch_id, $admin_id = 0)
    {
        $batch_id = (int) $batch_id;
        $admin_id = (int) $admin_id;
        if ($batch_id <= 0) {
            return array('added' => 0, 'total' => 0);
        }

        $bQ = $CI->db->select('id, admin_id')->from('batches')->where('id', $batch_id)->limit(1)->get();
        if (!$bQ || $bQ->num_rows() === 0) {
            return array('added' => 0, 'total' => 0);
        }
        $batchAdminId = $admin_id > 0 ? $admin_id : (int) $bQ->row()->admin_id;

        $CI->db->select('id')->from('students');
        if ($admin_id > 0) {
            $CI->db->where('admin_id', $admin_id);
        }
        $sQ = $CI->db->get();
        $students = $sQ ? $sQ->result_array() : array();

        $added = 0;
        foreach ($students as $s) {
            if (nex_enroll_student_in_batch($CI, (int) $s['id'], $batch_id, $batchAdminId, 'admin_backfill')) {
                $added++;
            }
        }

        return array(
            'added' => $added,
            'total' => count($students),
        );
    }
}
