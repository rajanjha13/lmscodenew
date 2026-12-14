<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Batch-level attendance (videos + completed live sessions), learning progress
 * (video watch % vs mock test attempts — mock/type=1 only), and certificate readiness.
 */
if (!function_exists('course_progress_ensure_schema')) {
    function course_progress_ensure_schema($db)
    {
        static $done = false;
        if ($done || !$db) return;
        $done = true;
        $db->query("CREATE TABLE IF NOT EXISTS `batch_course_tracking` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `admin_id` INT(11) NOT NULL DEFAULT 0,
            `batch_id` INT(11) NOT NULL,
            `course_id` INT(11) DEFAULT NULL,
            `attendance_enabled` TINYINT(1) NOT NULL DEFAULT 0,
            `mandatory_attendance_pct` DECIMAL(5,2) NOT NULL DEFAULT 75.00,
            `certificate_progress_enabled` TINYINT(1) NOT NULL DEFAULT 0,
            `certificate_min_progress_pct` DECIMAL(5,2) NOT NULL DEFAULT 80.00,
            `video_weight_pct` DECIMAL(5,2) NOT NULL DEFAULT 50.00,
            `enforce_progress_for_certificate` TINYINT(1) NOT NULL DEFAULT 0,
            `auto_issue_certificate` TINYINT(1) NOT NULL DEFAULT 1,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_batch` (`batch_id`),
            KEY `idx_admin` (`admin_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        $db->query("CREATE TABLE IF NOT EXISTS `student_video_progress` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `student_id` INT(11) NOT NULL,
            `video_lecture_id` INT(11) NOT NULL,
            `batch_id` INT(11) NOT NULL,
            `progress_pct` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            `watch_seconds` INT(11) NOT NULL DEFAULT 0,
            `completed` TINYINT(1) NOT NULL DEFAULT 0,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_stud_vid_batch` (`student_id`,`video_lecture_id`,`batch_id`),
            KEY `idx_batch_student` (`batch_id`,`student_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        $db->query("CREATE TABLE IF NOT EXISTS `student_live_attendance` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `student_id` INT(11) NOT NULL,
            `live_history_id` INT(11) NOT NULL,
            `batch_id` INT(11) NOT NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_live` (`student_id`,`live_history_id`),
            KEY `idx_batch` (`batch_id`,`student_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        $db->query("CREATE TABLE IF NOT EXISTS `student_batch_progress` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `student_id` INT(11) NOT NULL,
            `batch_id` INT(11) NOT NULL,
            `video_pct` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            `mock_pct` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            `live_pct` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            `attendance_pct` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            `overall_progress_pct` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            `meets_attendance` TINYINT(1) NOT NULL DEFAULT 0,
            `certificate_ready` TINYINT(1) NOT NULL DEFAULT 0,
            `updated_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_sb` (`student_id`,`batch_id`),
            KEY `idx_batch` (`batch_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        $db->query("CREATE TABLE IF NOT EXISTS `student_daily_attendance` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `student_id` INT(11) NOT NULL,
            `batch_id` INT(11) NOT NULL DEFAULT 0,
            `attended_date` DATE NOT NULL,
            `source` VARCHAR(10) NOT NULL DEFAULT 'web',
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_stu_batch_date` (`student_id`,`batch_id`,`attended_date`),
            KEY `idx_batch_student` (`batch_id`,`student_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        if ($db->table_exists('batch_course_tracking') && !$db->field_exists('auto_issue_certificate', 'batch_course_tracking')) {
            @$db->query('ALTER TABLE `batch_course_tracking` ADD `auto_issue_certificate` TINYINT(1) NOT NULL DEFAULT 1 AFTER `enforce_progress_for_certificate`');
        }

        if ($db->table_exists('student_batch_progress') && !$db->field_exists('login_days', 'student_batch_progress')) {
            @$db->query('ALTER TABLE `student_batch_progress` ADD `login_days` INT(11) NOT NULL DEFAULT 0 AFTER `certificate_ready`');
        }
    }
}

if (!function_exists('course_progress_record_daily_attendance')) {
    /**
     * Mark a student as present today for each of their enrolled batches.
     * Safe to call on every page load — the UNIQUE KEY prevents duplicate rows.
     *
     * @param object $db        CI database instance
     * @param int    $student_id
     * @param array  $batch_ids  list of batch IDs; pass [] to record a generic (batch_id=0) row
     * @param string $source    'web' | 'app'
     */
    function course_progress_record_daily_attendance($db, $student_id, $batch_ids = array(), $source = 'web')
    {
        $student_id = (int)$student_id;
        if ($student_id <= 0) {
            return;
        }
        $today = date('Y-m-d');
        if (empty($batch_ids)) {
            @$db->query(
                "INSERT IGNORE INTO student_daily_attendance (student_id, batch_id, attended_date, source) VALUES (?,0,?,?)",
                array($student_id, $today, $source)
            );
            return;
        }
        foreach ($batch_ids as $bid) {
            $bid = (int)$bid;
            if ($bid <= 0) {
                continue;
            }
            @$db->query(
                "INSERT IGNORE INTO student_daily_attendance (student_id, batch_id, attended_date, source) VALUES (?,?,?,?)",
                array($student_id, $bid, $today, $source)
            );
        }
    }
}

if (!function_exists('course_progress_issue_certificate_if_eligible')) {
    /**
     * Inserts a certificate row when batch rules + snapshot say the student is ready.
     * Uses the same minimal row shape as Ajaxcall::generateCertificate.
     */
    function course_progress_issue_certificate_if_eligible($CI, $student_id, $batch_id, array $track, array $progress_snapshot)
    {
        $student_id = (int)$student_id;
        $batch_id = (int)$batch_id;
        if ($student_id <= 0 || $batch_id <= 0) {
            return false;
        }
        if (empty($track['certificate_progress_enabled']) || empty($progress_snapshot['certificate_ready'])) {
            return false;
        }
        if (isset($track['auto_issue_certificate']) && (int)$track['auto_issue_certificate'] === 0) {
            return false;
        }
        $exists = $CI->db_model->select_data('id', 'certificate', array('student_id' => $student_id, 'batch_id' => $batch_id), 1);
        if (!empty($exists)) {
            return false;
        }
        $stu = $CI->db_model->select_data('admin_id', 'students use index (id)', array('id' => $student_id), 1);
        if (empty($stu)) {
            return false;
        }
        $added_id = (int)$CI->session->userdata('uid');
        if ($added_id <= 0) {
            $added_id = (int)$stu[0]['admin_id'];
        }
        $ins = $CI->db_model->insert_data('certificate', array(
            'added_id' => $added_id,
            'student_id' => $student_id,
            'date' => date('Y-m-d'),
            'batch_id' => $batch_id,
        ));
        if ($ins) {
            $CI->db_model->insert_data('notifications', array(
                'student_id' => $student_id,
                'batch_id' => $batch_id,
                'notification_type' => 'Certificate',
                'msg' => 'Congratulations — your course certificate has been issued.',
                'url' => 'student/certificate',
                'time' => date('Y-m-d H:i:s'),
                'seen_by' => '',
            ));
        }
        return (bool)$ins;
    }
}

if (!function_exists('course_progress_video_belongs_to_batch')) {
    function course_progress_video_belongs_to_batch($batchField, $batchId)
    {
        $batchIdStr = (string)(int)$batchId;
        if ($batchIdStr === '0') return false;
        $raw = trim((string)$batchField);
        if ($raw === $batchIdStr) return true;
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            foreach ($decoded as $item) {
                if ((string)(int)$item === $batchIdStr) return true;
            }
            return false;
        }
        $parts = array_map('trim', explode(',', $raw));
        return in_array($batchIdStr, $parts, true);
    }
}

if (!function_exists('course_progress_count_videos_batch')) {
    function course_progress_count_videos_batch($db, $batch_id)
    {
        $batch_id = (int)$batch_id;
        $bStr = (string)$batch_id;
        $row = $db->query(
            "SELECT COUNT(*) AS c FROM video_lectures WHERE status = 1 AND (batch = ? OR batch LIKE ? OR batch LIKE ? OR batch LIKE ?)",
            array($bStr, '%"'.$bStr.'"%', '%['.$bStr.',%', '%,'.$bStr.']%')
        )->row_array();
        return $row ? (int)$row['c'] : 0;
    }
}

if (!function_exists('course_progress_count_live_sessions_batch')) {
    function course_progress_count_live_sessions_batch($db, $batch_id)
    {
        $batch_id = (int)$batch_id;
        if (!$db->table_exists('live_class_history')) {
            return 0;
        }
        $row = $db->query(
            "SELECT COUNT(*) AS c FROM live_class_history WHERE batch_id = ? AND type_class = 2
             AND end_time IS NOT NULL AND end_time != '' AND end_time != '0000-00-00 00:00:00'",
            array($batch_id)
        )->row_array();
        return $row ? (int)$row['c'] : 0;
    }
}

if (!function_exists('course_progress_mock_exam_ids_for_batch')) {
    function course_progress_mock_exam_ids_for_batch($db, $batch_id, $admin_id)
    {
        $CI =& get_instance();
        $CI->load->helper('exam_batch');
        exam_batch_ensure_schema($db);
        $batch_id = (int)$batch_id;
        $admin_id = (int)$admin_id;
        $ids = array();
        $r = $db->query(
            "SELECT DISTINCT e.id FROM exams e
             INNER JOIN exam_batches eb ON eb.exam_id = e.id AND eb.batch_id = ?
             WHERE e.type = 1 AND e.status = 1 AND e.admin_id = ?",
            array($batch_id, $admin_id)
        )->result_array();
        foreach ($r as $row) {
            $ids[(int)$row['id']] = true;
        }
        $r2 = $db->query(
            "SELECT id FROM exams WHERE batch_id = ? AND type = 1 AND status = 1 AND admin_id = ?",
            array($batch_id, $admin_id)
        )->result_array();
        foreach ($r2 as $row) {
            $ids[(int)$row['id']] = true;
        }
        return array_keys($ids);
    }
}

if (!function_exists('course_progress_recompute_student_batch')) {
    /**
     * @param object $CI Controller instance (has db, db_model)
     * @return array|null snapshot row or null if student/batch mismatch or no tracking row
     */
    function course_progress_recompute_student_batch($CI, $student_id, $batch_id, $force = false)
    {
        course_progress_ensure_schema($CI->db);

        $student_id = (int)$student_id;
        $batch_id   = (int)$batch_id;
        if ($student_id <= 0 || $batch_id <= 0) {
            return null;
        }

        // Throttle: skip a full recompute if one already ran within the last 60 seconds
        // for this student+batch. This prevents expensive recalculation on every
        // high-frequency video-progress ping. Pass $force=true to bypass.
        if (!$force) {
            $last_run = $CI->db->query(
                "SELECT updated_at FROM student_batch_progress
                 WHERE student_id = ? AND batch_id = ? LIMIT 1",
                [$student_id, $batch_id]
            )->row_array();
            if (!empty($last_run['updated_at'])) {
                $age = time() - strtotime($last_run['updated_at']);
                if ($age < 60) {
                    // Return the cached snapshot row instead.
                    $snap = $CI->db->query(
                        "SELECT * FROM student_batch_progress
                         WHERE student_id = ? AND batch_id = ? LIMIT 1",
                        [$student_id, $batch_id]
                    )->row_array();
                    return $snap ?: null;
                }
            }
        }

        $stu = $CI->db_model->select_data('id,batch_id,admin_id', 'students use index (id)', array('id' => $student_id), 1);
        if (empty($stu)) {
            return null;
        }
        $primary_batch = (int)$stu[0]['batch_id'];
        if ($primary_batch !== $batch_id) {
            $enr = $CI->db_model->select_data('id', 'sudent_batchs', array('student_id' => $student_id, 'batch_id' => $batch_id), 1);
            if (empty($enr)) {
                return null;
            }
        }

        $track_rows = $CI->db_model->select_data('*', 'batch_course_tracking', array('batch_id' => $batch_id), 1);
        $track = !empty($track_rows) ? $track_rows[0] : array(
            'batch_id' => $batch_id,
            'attendance_enabled' => 0,
            'mandatory_attendance_pct' => 75,
            'certificate_progress_enabled' => 0,
            'certificate_min_progress_pct' => 80,
            'video_weight_pct' => 50,
            'enforce_progress_for_certificate' => 0,
            'auto_issue_certificate' => 0,
        );

        $admin_id = (int)$stu[0]['admin_id'];

        $vid_total = course_progress_count_videos_batch($CI->db, $batch_id);
        $bStr = (string)$batch_id;
        $done_q = $CI->db->query(
            "SELECT COUNT(*) AS c FROM student_video_progress svp
             INNER JOIN video_lectures vl ON vl.id = svp.video_lecture_id AND vl.status = 1
               AND (vl.batch = ? OR vl.batch LIKE ? OR vl.batch LIKE ? OR vl.batch LIKE ?)
             WHERE svp.student_id = ? AND svp.batch_id = ? AND (svp.completed = 1 OR svp.progress_pct >= 90)",
            array($bStr, '%"'.$bStr.'"%', '%['.$bStr.',%', '%,'.$bStr.']%', $student_id, $batch_id)
        )->row_array();
        $done_videos = $done_q ? (int)$done_q['c'] : 0;
        $video_pct = $vid_total > 0 ? min(100, round(($done_videos / $vid_total) * 100, 2)) : 100;

        // Legacy mock exams (old exams table)
        $mock_ids = course_progress_mock_exam_ids_for_batch($CI->db, $batch_id, $admin_id);
        $mock_total = count($mock_ids);
        $mock_attempted = 0;
        if ($mock_total > 0) {
            $idlist = implode(',', array_map('intval', $mock_ids));
            $prev_dbg = $CI->db->db_debug; $CI->db->db_debug = false;
            $mq = $CI->db->query(
                "SELECT COUNT(DISTINCT paper_id) AS c FROM mock_result WHERE student_id = ? AND paper_id IN (".$idlist.")",
                array($student_id)
            );
            $CI->db->db_debug = $prev_dbg;
            if ($mq) { $mock_attempted = (int)$mq->row_array()['c']; }
        }

        // MCQ V2 mock tests (mcq_tests/mcq_attempts tables — new system)
        $prev_dbg = $CI->db->db_debug; $CI->db->db_debug = false;
        $v2_total_q = $CI->db->query(
            "SELECT COUNT(*) AS c FROM mcq_tests WHERE batch_id = ? AND type = 1 AND status = 'PUBLISHED'",
            array($batch_id)
        );
        $CI->db->db_debug = $prev_dbg;
        $v2_total = ($v2_total_q) ? (int)$v2_total_q->row_array()['c'] : 0;

        $v2_attempted = 0;
        if ($v2_total > 0) {
            $prev_dbg = $CI->db->db_debug; $CI->db->db_debug = false;
            $v2_att_q = $CI->db->query(
                "SELECT COUNT(DISTINCT a.test_id) AS c FROM mcq_attempts a
                 INNER JOIN mcq_tests t ON t.id = a.test_id AND t.batch_id = ? AND t.type = 1
                 WHERE a.student_id = ? AND a.status = 'SUBMITTED'",
                array($batch_id, $student_id)
            );
            $CI->db->db_debug = $prev_dbg;
            if ($v2_att_q) { $v2_attempted = (int)$v2_att_q->row_array()['c']; }
        }

        // Combine legacy + V2 for overall mock progress
        $combined_mock_total    = $mock_total + $v2_total;
        $combined_mock_attempted = $mock_attempted + $v2_attempted;
        $mock_pct = $combined_mock_total > 0
            ? min(100, round(($combined_mock_attempted / $combined_mock_total) * 100, 2))
            : 100; // no mocks configured = full credit

        $live_total = course_progress_count_live_sessions_batch($CI->db, $batch_id);
        $live_done = 0;
        if ($live_total > 0) {
            $lq = $CI->db->query(
                "SELECT COUNT(DISTINCT live_history_id) AS c FROM student_live_attendance WHERE student_id = ? AND batch_id = ?",
                array($student_id, $batch_id)
            )->row_array();
            $live_done = $lq ? (int)$lq['c'] : 0;
        }
        $live_pct = $live_total > 0 ? min(100, round(($live_done / $live_total) * 100, 2)) : 100;

        $act_total = $vid_total + $live_total;
        $act_done = $done_videos + $live_done;
        $attendance_pct = $act_total > 0 ? min(100, round(($act_done / $act_total) * 100, 2)) : 100;

        $vw = isset($track['video_weight_pct']) ? (float)$track['video_weight_pct'] : 50;
        if ($vw < 0) {
            $vw = 0;
        }
        if ($vw > 100) {
            $vw = 100;
        }
        $overall_progress_pct = round(($vw * $video_pct + (100 - $vw) * $mock_pct) / 100, 2);

        $meets_attendance = 1;
        if (!empty($track['attendance_enabled'])) {
            $minA = (float)$track['mandatory_attendance_pct'];
            $meets_attendance = (($attendance_pct + 0.0001) >= $minA) ? 1 : 0;
        }

        $certificate_ready = 0;
        if (!empty($track['certificate_progress_enabled'])) {
            $minP = (float)$track['certificate_min_progress_pct'];
            $certificate_ready = ($meets_attendance && (($overall_progress_pct + 0.0001) >= $minP)) ? 1 : 0;
        }

        // Count distinct days the student logged in for this batch
        $lda_q = $CI->db->query(
            "SELECT COUNT(DISTINCT attended_date) AS c FROM student_daily_attendance WHERE student_id = ? AND batch_id = ?",
            array($student_id, $batch_id)
        )->row_array();
        $login_days = $lda_q ? (int)$lda_q['c'] : 0;

        $row = array(
            'student_id' => $student_id,
            'batch_id' => $batch_id,
            'video_pct' => $video_pct,
            'mock_pct' => $mock_pct,
            'live_pct' => $live_pct,
            'attendance_pct' => $attendance_pct,
            'overall_progress_pct' => $overall_progress_pct,
            'meets_attendance' => $meets_attendance,
            'certificate_ready' => $certificate_ready,
            'login_days' => $login_days,
            'updated_at' => date('Y-m-d H:i:s'),
        );

        $exists = $CI->db_model->select_data('id', 'student_batch_progress', array('student_id' => $student_id, 'batch_id' => $batch_id), 1);
        if (!empty($exists)) {
            $CI->db->where(array('student_id' => $student_id, 'batch_id' => $batch_id))->update('student_batch_progress', $row);
        } else {
            $CI->db->insert('student_batch_progress', $row);
        }

        course_progress_issue_certificate_if_eligible($CI, $student_id, $batch_id, $track, $row);

        return $row;
    }
}

if (!function_exists('course_progress_leaderboard_batch')) {
    /**
     * Top students in a batch by stored overall_progress_pct (updated when each learner syncs).
     *
     * @param object $CI
     * @param int    $batch_id
     * @param int    $limit    1–50
     * @param int    $current_student_id highlight is_you when > 0
     * @return array<int, array{rank:int,student_id:int,name:string,overall_progress_pct:float,is_you:int}>
     */
    function course_progress_leaderboard_batch($CI, $batch_id, $limit = 10, $current_student_id = 0)
    {
        course_progress_ensure_schema($CI->db);
        $batch_id = (int)$batch_id;
        $limit = max(1, min(50, (int)$limit));
        $current_student_id = (int)$current_student_id;
        if ($batch_id <= 0) {
            return array();
        }

        $lim = (int)$limit;
        $sql = "SELECT sbp.student_id, sbp.overall_progress_pct, s.name AS student_name
            FROM student_batch_progress sbp
            INNER JOIN students s ON s.id = sbp.student_id
            WHERE sbp.batch_id = ?
            ORDER BY sbp.overall_progress_pct DESC, sbp.updated_at ASC, sbp.student_id ASC
            LIMIT ".$lim;

        $rows = $CI->db->query($sql, array($batch_id))->result_array();
        $out = array();
        $rank = 1;
        foreach ($rows as $r) {
            $sid = (int)$r['student_id'];
            $out[] = array(
                'rank' => $rank,
                'student_id' => $sid,
                'name' => isset($r['student_name']) ? $r['student_name'] : '',
                'overall_progress_pct' => isset($r['overall_progress_pct']) ? round((float)$r['overall_progress_pct'], 2) : 0.0,
                'is_you' => ($current_student_id > 0 && $sid === $current_student_id) ? 1 : 0,
            );
            $rank++;
        }
        return $out;
    }
}
