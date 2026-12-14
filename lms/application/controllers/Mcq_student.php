<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Mcq_student extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->helper('language');
        $this->lang->load('english_lang', 'english');
        $this->load->model('Mcq_model', 'mcq');
        $this->mcq->ensure_schema();

        $role = $this->session->userdata('role');
        if ($role !== 'student' && $role !== 4) {
            redirect(base_url('login'));
        }
        $uid = (int)$this->session->userdata('uid');
        $brewers = $this->session->userdata('brewers_check');
        $sData = $this->db_model->select_data('brewers_check,status', 'students use index (id)', ['id'=>$uid], 1);
        if (!empty($sData)) {
            if ($sData[0]['status'] != 1 || empty($brewers) || $sData[0]['brewers_check'] != $brewers) {
                $this->session->sess_destroy();
                redirect(base_url('login'));
            }
        }
    }

    private function student_id() { return (int)$this->session->userdata('uid'); }

    /* Test listing page */
    public function index() {
        $header['title'] = 'MCQ Tests';
        $this->load->view('common/student_header', $header);
        $this->load->view('student/mcq/test_list');
        $this->load->view('common/student_footer');
    }

    /* Exam shell — fullscreen secure interface */
    public function take($test_id = 0) {
        $test_id = (int)$test_id;
        $test    = $this->mcq->get_test($test_id);
        if (!$test || $test['status'] !== 'PUBLISHED') { show_404(); }

        $header['title'] = $test['title'] . ' — Exam';
        $data['test']    = $test;
        /* No admin header/footer — fullscreen shell */
        $this->load->view('student/mcq/test_shell', array_merge($data, $header));
    }

    /* Result page */
    public function result($attempt_id = 0) {
        $header['title'] = 'Test Result';
        $data['attempt_id'] = (int)$attempt_id;
        $this->load->view('common/student_header', $header);
        $this->load->view('student/mcq/result', $data);
        $this->load->view('common/student_footer');
    }
}
