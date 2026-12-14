<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * MCQ V2 Admin page controller.
 * Serves the admin-facing HTML views for the test module.
 */
class Mcq_admin extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->helper('language');
        $this->lang->load('english_lang', 'english');
        $this->load->model('Mcq_model', 'mcq');
        $this->mcq->ensure_schema();

        $role = $this->session->userdata('role');
        if ($role != 1 && $role != 2) {
            redirect(base_url('login'));
        }
        $uid     = (int)$this->session->userdata('uid');
        $brewers = $this->session->userdata('brewers_check');
        $adData  = $this->db_model->select_data('token,brewers_check,status', 'users use index (id)', ['id' => $uid], 1);
        if (!empty($adData)) {
            if ($adData[0]['token'] != 1 || $adData[0]['status'] != 1
                || empty($brewers) || $adData[0]['brewers_check'] != $brewers) {
                $this->session->sess_destroy();
                redirect(base_url('login'));
            }
        }
    }

    private function admin_id() {
        return (int)$this->session->userdata('uid');
    }

    /* ------------------------------------------------------------------
       Test Manager (list + create wizard)
       ------------------------------------------------------------------ */
    public function index() {
        $admin_id = $this->admin_id();
        $header['title'] = 'MCQ Test Manager';
        $data['batches']  = $this->db_model->select_data('id,batch_name', 'batches use index (id)',
            ['admin_id' => $admin_id, 'status' => 1], '', ['id', 'desc']);
        $data['subjects'] = $this->db_model->select_data('id,subject_name', 'subjects use index (id)',
            ['admin_id' => $admin_id, 'status' => 1], '', ['id', 'desc']);
        $bsRows = $this->db->query(
            "SELECT DISTINCT bs.batch_id, s.id, s.subject_name
             FROM batch_subjects bs
             JOIN batches b ON b.id = bs.batch_id
             JOIN subjects s ON s.id = bs.subject_id
             WHERE b.admin_id = ? AND b.status = 1 AND s.status = 1
             ORDER BY s.subject_name ASC",
            [(int)$admin_id]
        )->result_array();
        $bsMap = [];
        foreach ($bsRows as $row) {
            $bid = (string)$row['batch_id'];
            if (!isset($bsMap[$bid])) {
                $bsMap[$bid] = [];
            }
            $bsMap[$bid][] = [
                'id'           => (int)$row['id'],
                'subject_name' => (string)$row['subject_name'],
            ];
        }
        $data['batch_subjects_map'] = $bsMap;
        $data['stats']    = $this->mcq->admin_dashboard_stats($admin_id);
        $this->load->view('common/admin_header', $header);
        $this->load->view('admin/mcq/manager', $data);
        $this->load->view('common/admin_footer');
    }

    /* ------------------------------------------------------------------
       Question Builder (for a specific test)
       ------------------------------------------------------------------ */
    public function builder($test_id = 0) {
        $admin_id = $this->admin_id();
        $test_id  = (int)$test_id;
        $test     = $this->mcq->get_test($test_id, $admin_id);
        if (!$test) { show_404(); }

        $header['title'] = 'Question Builder — ' . $test['title'];
        $data['test']     = $test;
        $data['sections'] = $this->mcq->get_sections($test_id);
        $data['questions']= $this->mcq->get_questions($test_id);
        $this->load->view('common/admin_header', $header);
        $this->load->view('admin/mcq/builder', $data);
        $this->load->view('common/admin_footer');
    }

    /* ------------------------------------------------------------------
       CSV Template download (no AJAX header required, plain GET)
       ------------------------------------------------------------------ */
    public function csv_template($test_id = 0) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="mcq_import_template.csv"');
        header('Pragma: no-cache');
        $out = fopen('php://output', 'w');
        // BOM for Excel UTF-8 compatibility
        fputs($out, "\xEF\xBB\xBF");
        fputcsv($out, ['question_text','option_a','option_b','option_c','option_d','correct_key','marks','negative_marks']);
        fputcsv($out, ['What is 2 + 2?','2','3','4','5','C','1','0.25']);
        fputcsv($out, ['Capital of India?','Mumbai','Delhi','Kolkata','Chennai','B','1','0.25']);
        fputcsv($out, ['Which planet is closest to the Sun?','Earth','Venus','Mars','Mercury','D','2','0.5']);
        fclose($out);
        exit;
    }

    /* ------------------------------------------------------------------
       Analytics (for a specific test)
       ------------------------------------------------------------------ */
    public function analytics($test_id = 0) {
        $admin_id = $this->admin_id();
        $test_id  = (int)$test_id;
        $test     = $this->mcq->get_test($test_id, $admin_id);
        if (!$test) { show_404(); }

        $header['title'] = 'Analytics — ' . $test['title'];
        $data['test']    = $test;
        $this->load->view('common/admin_header', $header);
        $this->load->view('admin/mcq/analytics', $data);
        $this->load->view('common/admin_footer');
    }
}
