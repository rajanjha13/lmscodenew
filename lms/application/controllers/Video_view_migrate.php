<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** CLI-only forward migration through the compact video-view usage constraint. */
class Video_view_migrate extends CI_Controller
{
    public function up()
    {
        if (!$this->input->is_cli_request()) show_404();
        $this->load->database();
        $row = $this->db->select('version')->get('migrations')->row_array();
        $current = isset($row['version']) ? (int) $row['version'] : 0;
        if ($current === 14 && $this->db->table_exists('video_view_student_policies')) {
            echo "Video view restriction schema is already at version 14.\n";
            return;
        }
        if ($current !== 10 && $current !== 13) {
            fwrite(STDERR, "Expected migration version 10 or 13; found {$current}. No changes made.\n");
            exit(1);
        }
        // CI 3's legacy is_callable(class, method) check rejects non-static
        // migration methods on PHP 8. Run the numbered classes explicitly and
        // advance the ledger only after each verified step succeeds.
        require_once BASEPATH . 'libraries/Migration.php';
        $steps = array(
            11 => array('011_add_course_product_video.php', 'Migration_Add_course_product_video'),
            12 => array('012_add_course_media_gallery.php', 'Migration_Add_course_media_gallery'),
            13 => array('013_add_video_view_student_policies.php', 'Migration_Add_video_view_student_policies'),
            14 => array('014_make_video_view_usage_unique.php', 'Migration_Make_video_view_usage_unique'),
        );
        if ($current === 13) {
            $steps = array(14 => $steps[14]);
        }
        try {
            foreach ($steps as $version => $step) {
                require_once APPPATH . 'migrations/' . $step[0];
                $migration = new $step[1]();
                $migration->up();
                if (!$this->db->update('migrations', array('version' => $version))) {
                    throw new RuntimeException('Could not advance migration ledger to ' . $version);
                }
            }
        } catch (Throwable $e) {
            fwrite(STDERR, "Migration failed: " . $e->getMessage() . "\n");
            exit(1);
        }
        $unique = $this->db->query(
            "SELECT NON_UNIQUE FROM information_schema.STATISTICS
              WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='video_view_usage'
                AND INDEX_NAME='uq_video_view_usage' LIMIT 1"
        )->row_array();
        if (!$this->db->table_exists('video_view_student_policies') || !$unique || (int)$unique['NON_UNIQUE'] !== 0) {
            fwrite(STDERR, "Migration verification failed.\n");
            exit(1);
        }
        echo "Schema advanced to version 14. All video view policies remain disabled by default.\n";
    }

    /** Rollback-only concurrency/idempotency contract check. */
    public function smoke()
    {
        if (!$this->input->is_cli_request()) show_404();
        $this->load->database();
        $this->load->library('VideoViewRestrictionService', null, 'video_views');
        $enrolments = $this->db->query(
            "SELECT sb.student_id,sb.batch_id
               FROM sudent_batchs sb JOIN students s ON s.id=sb.student_id
              WHERE s.status=1 ORDER BY sb.id DESC LIMIT 100"
        )->result_array();
        $candidate = null;
        foreach ($enrolments as $enrolment) {
            $videos = $this->db->select('id,batch')->where('status', 1)->order_by('id', 'DESC')->limit(500)->get('video_lectures')->result_array();
            foreach ($videos as $video) {
                if ($this->video_views->video_in_batch($video['batch'], (int)$enrolment['batch_id'])) {
                    $candidate = array(
                        'student_id' => (int)$enrolment['student_id'],
                        'batch_id' => (int)$enrolment['batch_id'],
                        'video_id' => (int)$video['id'],
                    );
                    break 2;
                }
            }
        }
        if (!$candidate) {
            fwrite(STDERR, "No active enrolled video candidate was available.\n");
            exit(1);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->trans_begin();
        $this->db->query(
            "INSERT INTO video_view_policies
                (batch_id,enabled,max_views_per_video,resume_minutes,updated_by,created_at,updated_at)
             VALUES (?,1,1,30,NULL,?,?)
             ON DUPLICATE KEY UPDATE enabled=1,max_views_per_video=1,resume_minutes=30,updated_at=VALUES(updated_at)",
            array($candidate['batch_id'], $now, $now)
        );
        $first = $this->video_views->grant($candidate['student_id'], $candidate['batch_id'], $candidate['video_id']);
        $second = $this->video_views->grant($candidate['student_id'], $candidate['batch_id'], $candidate['video_id']);
        $this->db->where($candidate)->update('video_view_usage', array('session_expires_at' => date('Y-m-d H:i:s', time() - 60)));
        $third = $this->video_views->grant($candidate['student_id'], $candidate['batch_id'], $candidate['video_id']);
        $row = $this->db->get_where('video_view_usage', $candidate, 1)->row_array();
        $ok = !empty($first['success']) && empty($first['reused'])
            && !empty($second['success']) && !empty($second['reused'])
            && empty($third['success']) && isset($third['code']) && $third['code'] === 'VIEW_LIMIT_REACHED'
            && $row && (int)$row['views_used'] === 1;
        $this->db->trans_rollback();
        if (!$ok) {
            fwrite(STDERR, "Video view grant smoke test failed. No rows retained.\n");
            exit(1);
        }
        echo "Video view grant smoke test passed: one view, reused session, then exhausted. No rows retained.\n";
    }
}
