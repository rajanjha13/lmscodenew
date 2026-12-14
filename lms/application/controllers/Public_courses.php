<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Read-only JSON for a separate React (or other) frontend: courses marked sell_online in admin.
 */
class Public_courses extends CI_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->load->helper('storefront');
		storefront_ensure_schema($this);
	}

	public function index()
	{
		header('Content-Type: application/json; charset=utf-8');
		header('Access-Control-Allow-Origin: *');
		header('Access-Control-Allow-Methods: GET, OPTIONS');
		if (strtoupper((string) $this->input->server('REQUEST_METHOD')) === 'OPTIONS') {
			exit('');
		}
		$rows = $this->db_model->select_data('*', 'courses use index (id)', array('status' => 1, 'sell_online' => 1), '', array('id', 'desc'));
		if (!is_array($rows)) {
			$rows = array();
		}
		echo json_encode(array(
			'ok' => true,
			'courses' => $rows,
		));
	}
}
