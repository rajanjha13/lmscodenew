<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Video_view_admin extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('VideoViewRestrictionService', null, 'video_views');
        $role = $this->session->userdata('role');
        if ($role != 1 && $role != 2) redirect(base_url('login'));
    }

    private function admin_id()
    {
        return (int) $this->session->userdata('uid');
    }

    private function json(array $payload, $status = 200)
    {
        return $this->output->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function owned_batch($batch_id)
    {
        return $this->db->select('id,batch_name')->get_where('batches', array(
            'id' => (int) $batch_id,
            'admin_id' => $this->admin_id(),
        ), 1)->row_array();
    }

    public function index()
    {
        if (!$this->video_views->schema_ready()) show_error('Video view policy migration is pending.', 503);
        $header['title'] = 'Video View Policies';
        $data['batches'] = $this->db->query(
            "SELECT b.id,b.batch_name,COALESCE(p.enabled,0) enabled,
                    COALESCE(p.max_views_per_video,0) max_views_per_video,
                    COALESCE(p.resume_minutes,30) resume_minutes
               FROM batches b
          LEFT JOIN video_view_policies p ON p.batch_id=b.id
              WHERE b.admin_id=? AND b.status=1
           ORDER BY b.id DESC",
            array($this->admin_id())
        )->result_array();
        $this->load->view('common/admin_header', $header);
        $this->load->view('admin/video_view_policies', $data);
        $this->load->view('common/admin_footer');
    }

    public function policy_save()
    {
        if (!$this->input->is_ajax_request()) show_404();
        $batch_id = (int) $this->input->post('batch_id', true);
        if (!$this->owned_batch($batch_id)) return $this->json(array('success' => false, 'message' => 'Batch not found.'), 404);
        $enabled = $this->input->post('enabled') ? 1 : 0;
        $max = max(0, min(1000, (int) $this->input->post('max_views_per_video', true)));
        if ($enabled && $max < 1) return $this->json(array('success' => false, 'message' => 'Enter at least one view.'), 422);
        $now = date('Y-m-d H:i:s');
        $this->db->query(
            "INSERT INTO video_view_policies
                (batch_id,enabled,max_views_per_video,resume_minutes,updated_by,created_at,updated_at)
             VALUES (?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),
                max_views_per_video=VALUES(max_views_per_video),resume_minutes=VALUES(resume_minutes),
                updated_by=VALUES(updated_by),updated_at=VALUES(updated_at)",
            array($batch_id, $enabled, $max, 30, $this->admin_id(), $now, $now)
        );
        $this->video_views->audit('POLICY_CHANGE', $batch_id, null, null, $this->admin_id(), array(
            'enabled' => $enabled, 'max_views_per_video' => $max, 'resume_minutes' => 30,
        ));
        return $this->json(array('success' => true, 'message' => $enabled ? 'Restriction enabled.' : 'Restriction disabled.'));
    }

    public function students()
    {
        if (!$this->input->is_ajax_request()) show_404();
        $batch_id = (int) $this->input->post('batch_id', true);
        if (!$this->owned_batch($batch_id)) return $this->json(array('success' => false, 'message' => 'Batch not found.'), 404);
        $q = trim((string) $this->input->post('q', true));
        $like = '%' . $this->db->escape_like_str($q) . '%';
        $rows = $this->db->query(
            "SELECT DISTINCT s.id,s.name,s.email,s.enrollment_id,
                    COALESCE(sp.mode,'inherit') policy_mode,
                    COALESCE(sp.max_views_per_video,0) custom_limit,
                    COALESCE(u.lectures_used,0) lectures_used,
                    COALESCE(u.views_used,0) views_used
               FROM students s
          LEFT JOIN sudent_batchs sb ON sb.student_id=s.id AND sb.batch_id=?
          LEFT JOIN video_view_student_policies sp ON sp.student_id=s.id AND sp.batch_id=?
          LEFT JOIN (
                SELECT student_id,batch_id,COUNT(*) lectures_used,SUM(views_used) views_used
                  FROM video_view_usage WHERE batch_id=? GROUP BY student_id,batch_id
          ) u ON u.student_id=s.id AND u.batch_id=?
              WHERE (s.batch_id=? OR sb.batch_id=?)
                AND (s.name LIKE ? OR s.email LIKE ? OR s.enrollment_id LIKE ?)
           ORDER BY s.name ASC LIMIT 50",
            array($batch_id, $batch_id, $batch_id, $batch_id, $batch_id, $batch_id, $like, $like, $like)
        )->result_array();
        return $this->json(array('success' => true, 'students' => $rows));
    }

    public function student_policy_save()
    {
        if (!$this->input->is_ajax_request()) show_404();
        $batch_id = (int) $this->input->post('batch_id', true);
        $student_id = (int) $this->input->post('student_id', true);
        $mode = strtolower((string) $this->input->post('mode', true));
        $max = max(0, min(1000, (int) $this->input->post('max_views_per_video', true)));
        if (!$this->owned_batch($batch_id) || !$this->video_views->is_enrolled($student_id, $batch_id)) {
            return $this->json(array('success' => false, 'message' => 'Student is not active in this batch.'), 422);
        }
        if (!in_array($mode, array('inherit', 'custom', 'unlimited'), true)) $mode = 'inherit';
        if ($mode === 'custom' && $max < 1) return $this->json(array('success' => false, 'message' => 'Enter at least one view.'), 422);
        if ($mode === 'inherit') {
            $this->db->delete('video_view_student_policies', array('student_id' => $student_id, 'batch_id' => $batch_id));
        } else {
            $now = date('Y-m-d H:i:s');
            $this->db->query(
                "INSERT INTO video_view_student_policies
                    (student_id,batch_id,mode,max_views_per_video,updated_by,created_at,updated_at)
                 VALUES (?,?,?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE mode=VALUES(mode),max_views_per_video=VALUES(max_views_per_video),
                    updated_by=VALUES(updated_by),updated_at=VALUES(updated_at)",
                array($student_id, $batch_id, $mode, $mode === 'custom' ? $max : 0, $this->admin_id(), $now, $now)
            );
        }
        $this->video_views->audit('STUDENT_POLICY', $batch_id, $student_id, null, $this->admin_id(), array('mode' => $mode, 'max' => $max));
        return $this->json(array('success' => true, 'message' => 'Student policy saved.'));
    }

    public function reset()
    {
        if (!$this->input->is_ajax_request()) show_404();
        $batch_id = (int) $this->input->post('batch_id', true);
        $student_id = (int) $this->input->post('student_id', true);
        $video_id = (int) $this->input->post('video_id', true);
        $reason = trim((string) $this->input->post('reason', true));
        if (!$this->owned_batch($batch_id) || !$this->video_views->is_enrolled($student_id, $batch_id)) {
            return $this->json(array('success' => false, 'message' => 'Student is not active in this batch.'), 422);
        }
        if (strlen($reason) < 3) return $this->json(array('success' => false, 'message' => 'A reset reason is required.'), 422);

        $this->db->where(array('student_id' => $student_id, 'batch_id' => $batch_id));
        if ($video_id) $this->db->where('video_id', $video_id);
        $this->db->set('views_used', 0)->set('session_started_at', null)->set('session_expires_at', null)
            ->set('session_key_hash', null)->set('reset_generation', 'reset_generation+1', false)
            ->set('updated_at', date('Y-m-d H:i:s'))->update('video_view_usage');
        $affected = $this->db->affected_rows();
        $this->video_views->audit('USAGE_RESET', $batch_id, $student_id, $video_id ?: null, $this->admin_id(), array(
            'reason' => $reason, 'rows_reset' => $affected,
        ));
        return $this->json(array('success' => true, 'message' => 'Usage reset completed.', 'rows_reset' => $affected));
    }
}
