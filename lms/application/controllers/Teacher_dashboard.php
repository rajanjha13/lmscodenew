<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Teacher_dashboard extends CI_Controller {

	public function __construct(){
		parent::__construct();

		$role = $this->session->userdata('role');
		if(empty($role)){
			redirect(base_url('login'));
		}

		if($role == 'student'){
			redirect(base_url('student/dashboard'));
		}

		if($role == 1 || $role == '1'){
			redirect(base_url('admin/dashboard'));
		}

		if($role != 3 && $role != '3'){
			redirect(base_url('login'));
		}
	}

	public function index(){
		$admin_id = (int)$this->session->userdata('admin_id');
		$raw_batch_ids = (string)$this->session->userdata('batch_id');

		$data = array(
			'teacher_name' => $this->session->userdata('name') ? $this->session->userdata('name') : 'Teacher',
			'batches' => array()
		);

		$batch_ids = array();
		if($raw_batch_ids !== ''){
			$decoded = json_decode($raw_batch_ids, true);
			if(is_array($decoded)){
				$batch_ids = $decoded;
			}else if(strpos($raw_batch_ids, ',') !== false){
				$batch_ids = explode(',', $raw_batch_ids);
			}else{
				$batch_ids = array($raw_batch_ids);
			}
		}

		$clean_batch_ids = array();
		foreach($batch_ids as $batch_id){
			$batch_id = (int)trim((string)$batch_id);
			if($batch_id > 0){
				$clean_batch_ids[] = $batch_id;
			}
		}
		$clean_batch_ids = array_values(array_unique($clean_batch_ids));

		if($admin_id > 0 && !empty($clean_batch_ids)){
			$configured_batch_ids = array();
			if($this->db->table_exists('jetsi_setting')){
				$jetsi_rows = $this->db
					->select('batch')
					->from('jetsi_setting')
					->where_in('batch', $clean_batch_ids)
					->get()
					->result_array();

				foreach($jetsi_rows as $row){
					$batch_id = isset($row['batch']) ? (int)$row['batch'] : 0;
					if($batch_id > 0){
						$configured_batch_ids[] = $batch_id;
					}
				}
				$configured_batch_ids = array_values(array_unique($configured_batch_ids));
			}

			if(!empty($configured_batch_ids)){
				$data['batches'] = $this->db
					->select('id, batch_name')
					->from('batches')
					->where('admin_id', $admin_id)
					->where('status', 1)
					->where_in('id', $configured_batch_ids)
					->order_by('id', 'DESC')
					->get()
					->result_array();
			}
		}

		$this->load->view('teacher/dashboard_new', $data);
	}
}