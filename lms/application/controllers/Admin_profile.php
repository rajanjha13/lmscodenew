<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin_profile extends CI_Controller {
 
	function __construct(){
		parent::__construct();	
		 $timezoneDB = $this->db_model->select_data('timezone','site_details',array('id'=>1));
		if(isset($timezoneDB[0]['timezone']) && !empty($timezoneDB[0]['timezone'])){
            date_default_timezone_set($timezoneDB[0]['timezone']);
        }
		$role = $this->session->userdata('role');
		if(!empty($role)){
	        if($role=='student'){
	            redirect(base_url('student/dashboard')); 
	        }else if($role==3){
	            redirect(base_url('teacher/dashboard')); 
	        }
	    }else{
	        redirect(base_url('login'));
	    }

		$uid = $this->session->userdata('uid');
		$adminData = $this->db_model->select_data('token, brewers_check, status','users  use index (id)',array('id'=>$uid),'1',array('id','desc'));
		if(!empty($adminData)){
			if(($adminData[0]['token'] !=1) || ($adminData[0]['status'] !=1)){
				if($this->session->all_userdata()){
					$this->session->sess_destroy();
					redirect(base_url('login'));
				}
			}
		}
		
		$this->load->helper('language');
			$this->lang->load('english_lang', 'english');
	}
	public function index()
	{
		$this->load->helper(array('storefront_v2'));
		storefront_v2_ensure_schema($this);

		$header['title'] = $this->lang->line('ltr_dashboard');
		$uid = $this->session->userdata('uid');
		
		// Handle date range filtering
		$start_date = $this->input->get('start_date');
		$end_date = $this->input->get('end_date');
		
		// Validate and sanitize dates
		$valid_start = false;
		$valid_end = false;
		
		if (!empty($start_date)) {
			if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) {
				$start_ts = strtotime($start_date);
				if ($start_ts !== false) {
					$valid_start = true;
				}
			}
		}
		
		if (!empty($end_date)) {
			if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
				$end_ts = strtotime($end_date);
				if ($end_ts !== false) {
					$valid_end = true;
				}
			}
		}
		
		// If both dates are valid, verify start_date <= end_date
		if ($valid_start && $valid_end) {
			if (strtotime($start_date) > strtotime($end_date)) {
				// Swap them
				$temp = $start_date;
				$start_date = $end_date;
				$end_date = $temp;
			}
		} else if (!$valid_start || !$valid_end) {
			// Default to last 30 days
			$end_date = date('Y-m-d');
			$start_date = date('Y-m-d', strtotime('-29 days'));
		}
		
		$data['start_date'] = $start_date;
		$data['end_date'] = $end_date;
		
		$data['exam'] = $this->db_model->select_data('id,name','exams  use index (id)',array('admin_id'=>$this->session->userdata('uid'),'type'=>1,'mock_sheduled_date <='=>date('Y-m-d')),'1',array('id','desc'));
		$data['all_batches'] = $this->db_model->select_data('id,batch_name','batches  use index (id)',array('status'=>'1'),'',array('id','desc'));
		if(!empty($data['exam'])){
		$data['top_three'] = $this->db_model->select_data('*','mock_result  use index (id)',array('paper_id'=>$data['exam'][0]['id'],'mock_result.percentage >'=>0),'3',array('mock_result.percentage','desc'),'',array('students','students.id=mock_result.student_id'));

	   $data['good'] = $this->db_model->countAll('mock_result',array('paper_id'=>$data['exam'][0]['id'],'mock_result.percentage >='=>80));
	   
	   $data['poor'] = $this->db_model->countAll('mock_result',array('paper_id'=>$data['exam'][0]['id'],'mock_result.percentage <'=>60));
	   
	   $data['avarage'] = $this->db_model->countAll('mock_result',array('paper_id'=>$data['exam'][0]['id'],'mock_result.percentage <'=>80,'mock_result.percentage >='=>60));
		}
		$data['doubts_data'] = $this->db_model->countAll('student_doubts_class');
		$data['doubts_data_aprove'] = $this->db_model->countAll('student_doubts_class',array('status'=>1));
		$data['doubts_data_pending'] = $this->db_model->countAll('student_doubts_class',array('status'=>0));
		if($this->session->userdata('super_admin')==1 && $this->session->userdata('role')==1){
		   $condd = array('admin_id'=>$this->session->userdata('uid'));
		   $cnd = array('admin_id'=>$this->session->userdata('uid'),'mode'=>'offline');
		   $cnd1 = array('admin_id'=>$this->session->userdata('uid'),'mode'.'!='=>'offline');
		   $or_like = array(array('students.admin_id',0));
		}else if($this->session->userdata('super_admin')==0 && $this->session->userdata('admin_id')==1){
		   $condd = array('admin_id'=>$this->session->userdata('uid'));
		   $cnd = array('admin_id'=>$this->session->userdata('uid'),'mode'=>'offline');
		   $cnd1 = array('admin_id'=>$this->session->userdata('uid'),'mode'.'!='=>'offline');
		   $or_like = array(array('students.admin_id',0));
		}	

		$data['currSin'] = $this->db_model->select_data('*','general_settings');
		$data['Amount'] = 0;
		$data['offline'] = 0;
		$data['online'] = 0;
		$data['all_user'] = $this->db_model->select_data('id,name,role','users use index (id)',array('super_admin'=>0 , 'role'=>1));
		$this->load->library('admincommon');
		$data['dashboard_count']=$this->admincommon->admin_dashboard($uid,$_SESSION['super_admin'],$_SESSION['role']);

		// Sales metrics with date filtering
		$sales = array(
			'total_sales' => 0.0,
			'mtd_sales' => 0.0,
			'total_orders' => 0,
			'conversion_rate' => 0.0
		);
		$chart_labels = array();
		$chart_data = array();
		
		if ($this->db->table_exists('orders')) {
			// Total sales within date range
			$sales['total_sales'] = (float) $this->db->query("SELECT COALESCE(SUM(total), 0) AS s FROM orders WHERE status='paid' AND created_at >= '{$start_date}' AND created_at <= '{$end_date} 23:59:59'")->row('s');
			
			// MTD sales within date range
			$mtd_start = date('Y-m-01');
			$mtd_query_start = max($mtd_start, $start_date);
			$sales['mtd_sales'] = (float) $this->db->query("SELECT COALESCE(SUM(total), 0) AS s FROM orders WHERE status='paid' AND created_at >= '{$mtd_query_start}' AND created_at <= '{$end_date} 23:59:59'")->row('s');
			
			// Total SUCCESSFUL (paid) orders within date range
			$sales['total_orders'] = (int) $this->db->query("SELECT COUNT(*) AS n FROM orders WHERE status='paid' AND created_at >= '{$start_date}' AND created_at <= '{$end_date} 23:59:59'")->row('n');
			
			// All orders (for conversion rate denominator)
			$all_orders = (int) $this->db->query("SELECT COUNT(*) AS n FROM orders WHERE created_at >= '{$start_date}' AND created_at <= '{$end_date} 23:59:59'")->row('n');
			if ($all_orders > 0) {
				$sales['conversion_rate'] = round(($sales['total_orders'] / $all_orders) * 100, 1);
			}
			// Fetch sales data for the date range for Chart.js
			$chart_start = date('Y-m-d', strtotime($start_date));
			$chart_end = date('Y-m-d', strtotime($end_date));
			$range_days = (int)round((strtotime($chart_end) - strtotime($chart_start)) / 86400) + 1;
			$chart_days = min($range_days, 180);
			
			$series = $this->db->query("
				SELECT DATE(created_at) AS d,
				       COALESCE(SUM(CASE WHEN status='paid' THEN total ELSE 0 END), 0) AS revenue
				FROM orders
				WHERE created_at >= '{$chart_start} 00:00:00' AND created_at <= '{$chart_end} 23:59:59'
				GROUP BY DATE(created_at)
				ORDER BY DATE(created_at) ASC
			")->result_array();
			
			$by_date = array();
			foreach ($series as $r) {
				$by_date[$r['d']] = (float)$r['revenue'];
			}
			
			for ($i = 0; $i < $chart_days; $i++) {
				$d = date('Y-m-d', strtotime($chart_start . " +{$i} days"));
				$chart_labels[] = date('d M', strtotime($d));
				$chart_data[] = isset($by_date[$d]) ? $by_date[$d] : 0.0;
			}
		} else {
			$chart_labels = array('Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun');
			$chart_data = array(0, 0, 0, 0, 0, 0, 0);
		}
		
		$data['sales_chart'] = array(
			'labels' => $chart_labels,
			'data' => $chart_data
		);

		// Month-on-Month Revenue (Last 12 Months)
		$mom_labels = array();
		$mom_data = array();
		if ($this->db->table_exists('orders')) {
			$twelve_months_ago = date('Y-m-01', strtotime('-11 months'));
			$mom_series = $this->db->query("
				SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym,
				       COALESCE(SUM(total), 0) AS revenue
				FROM orders
				WHERE status='paid' AND created_at >= '{$twelve_months_ago} 00:00:00'
				GROUP BY DATE_FORMAT(created_at, '%Y-%m')
				ORDER BY ym ASC
			")->result_array();
			
			$mom_by_month = array();
			foreach ($mom_series as $r) {
				$mom_by_month[$r['ym']] = (float)$r['revenue'];
			}
			
			for ($i = 11; $i >= 0; $i--) {
				$ym = date('Y-m', strtotime("-{$i} months"));
				$label = date('M y', strtotime("-{$i} months"));
				$mom_labels[] = $label;
				$mom_data[] = isset($mom_by_month[$ym]) ? $mom_by_month[$ym] : 0.0;
			}
		} else {
			for ($i = 11; $i >= 0; $i--) {
				$mom_labels[] = date('M y', strtotime("-{$i} months"));
				$mom_data[] = 0.0;
			}
		}
		$data['mom_chart'] = array(
			'labels' => $mom_labels,
			'data' => $mom_data
		);

		$data['sales_analytics'] = $sales;		// Engagement metrics with date filtering
		$engagement = array(
			'total_study_hours' => 0.0,
			'avg_study_time_student' => 0.0,
			'active_students_today' => 0,
			'video_completion_rate' => 0.0
		);
		if ($this->db->table_exists('student_video_progress')) {
			$total_watch_seconds = (float) $this->db->query("SELECT COALESCE(SUM(watch_seconds), 0) AS s FROM student_video_progress WHERE updated_at >= '{$start_date}' AND updated_at <= '{$end_date} 23:59:59'")->row('s');
			$engagement['total_study_hours'] = round($total_watch_seconds / 3600, 1);
			
			$total_students_tracked = (int) $this->db->query("SELECT COUNT(DISTINCT student_id) AS n FROM student_video_progress WHERE updated_at >= '{$start_date}' AND updated_at <= '{$end_date} 23:59:59'")->row('n');
			if ($total_students_tracked > 0) {
				$engagement['avg_study_time_student'] = round(($total_watch_seconds / $total_students_tracked) / 60, 1); // in minutes
			}
			
			$engagement['active_students_today'] = (int) $this->db->query("SELECT COUNT(DISTINCT student_id) AS n FROM student_video_progress WHERE DATE(updated_at) = CURDATE()")->row('n');
			
			$engagement['video_completion_rate'] = round((float) $this->db->query("SELECT COALESCE(AVG(progress_pct), 0) AS a FROM student_video_progress WHERE updated_at >= '{$start_date}' AND updated_at <= '{$end_date} 23:59:59'")->row('a'), 1);
		}
		$data['engagement_analytics'] = $engagement;

		// Device login metrics
		$device_metrics = array(
			'app_users' => 0,
			'web_users' => 0,
			'total_batches' => 0,
			'registered_users' => 0,
			'students_in_batches' => 0
		);

		if ($this->db->table_exists('devices')) {
			// Count distinct app users (is_web = 0)
			$device_metrics['app_users'] = (int) $this->db->query("SELECT COUNT(DISTINCT student_id) AS n FROM devices WHERE is_web=0")->row('n');
			
			// Count distinct web users (is_web = 1)
			$device_metrics['web_users'] = (int) $this->db->query("SELECT COUNT(DISTINCT student_id) AS n FROM devices WHERE is_web=1")->row('n');
		}

		if ($this->db->table_exists('batches')) {
			// Count total active batches
			$device_metrics['total_batches'] = (int) $this->db->query("SELECT COUNT(*) AS n FROM batches WHERE status=1")->row('n');
		}

		if ($this->db->table_exists('users')) {
			// Count total registered users
			$device_metrics['registered_users'] = (int) $this->db->query("SELECT COUNT(*) AS n FROM users WHERE role='student' AND status=1")->row('n');
		}

		if ($this->db->table_exists('students')) {
			// Count students enrolled in batches
			$device_metrics['students_in_batches'] = (int) $this->db->query("SELECT COUNT(DISTINCT id) AS n FROM students WHERE batch_id > 0 AND status=1")->row('n');
		}

		$data['device_metrics'] = $device_metrics;

		// Populate variables for the dashboard cards and lists
		$data['active_courses'] = 0;
		if ($this->db->table_exists('batches')) {
			$data['active_courses'] = (int) $this->db->query("SELECT COUNT(*) AS n FROM batches WHERE status=1")->row('n');
		}

		$data['pending_doubts'] = 0;
		if ($this->db->table_exists('student_doubts_class')) {
			$data['pending_doubts'] = (int) $this->db->query("SELECT COUNT(*) AS n FROM student_doubts_class WHERE status=0")->row('n');
		}

		$this->load->view('common/admin_header',$header);
		$this->load->view('admin/dashboard',$data);
		$this->load->view('common/admin_footer');
	}
	function student_doubts_class(){
		$header['title']=$this->lang->line('ltr_doubts_class');
		$admin_id = $this->session->userdata('uid');
		$subCon = "admin_id = $admin_id ";
		$data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',$subCon,'',array('id','desc'));
		$data['doubts_class_data'] = $this->db_model->select_data('doubt_id','student_doubts_class','',1);
		$this->load->view("common/admin_header",$header);
		$this->load->view("teacher/doubts_class",$data); 
		$this->load->view("common/admin_footer");
	}
	function general_settings($key_text=''){
		$data = $this->db_model->select_data('*','general_settings',array('key_text'=>$key_text),1);
		return $data[0]['velue_text'];
	}

	private function general_setting_value($key, $default = '')
	{
		$row = $this->db_model->select_data('*', 'general_settings', array('key_text' => $key), 1);
		if (empty($row)) {
			return $default;
		}
		return $row[0]['velue_text'];
	}
	function profile(){
		$header['title'] = $this->lang->line('ltr_change_password');
		$this->load->view('common/admin_header',$header);
		$this->load->view('admin/profile');
		$this->load->view('common/admin_footer');
	}

	function course_manage(){
		$header['title'] = $this->lang->line('ltr_manage_course');
		$this->load->helper('storefront');
		storefront_ensure_schema($this);
		$data['batches_list'] = $this->db_model->select_data('id,batch_name', 'batches use index (id)', array('status' => 1, 'admin_id' => $this->session->userdata('uid')), '', array('id', 'desc'));
		$this->load->view('common/admin_header',$header);
		$this->load->view('admin/course_manage', $data);
		$this->load->view('common/admin_footer');
	}

	/**
	 * Modern full-page course editor — replaces the legacy monolithic modal.
	 *
	 * URL: /admin/course-edit          → new course
	 *      /admin/course-edit/{id}     → edit existing course
	 *
	 * Brings together the course-selling fields the admin actually wants
	 * (basics, pricing, dynamic add-on groups, curriculum link, SEO) on a
	 * single, scrollable page with sticky save controls.
	 */
	function course_edit($course_id = null) {
		/* Use `uid` (always set on admin login) instead of `admin_id` — that
		 * key is the *parent_id* of sub-users and is empty/0 for the top-level
		 * super-admin, which would otherwise bounce them straight back to the
		 * login page. The full constructor in this controller already enforces
		 * "must be logged in & not a student/teacher", so this is a belt-and-
		 * suspenders check that the editor is admin-only. */
		if (!$this->session->userdata('uid') || (int) $this->session->userdata('role') !== 1) {
			redirect(base_url('login'));
			return;
		}
		$this->load->helper('storefront');
		$this->load->helper('storefront_v2');
		storefront_ensure_schema($this);
		storefront_v2_ensure_schema($this);

		$course = null;
		if ($course_id !== null && (int) $course_id > 0) {
			$rows = $this->db_model->select_data('*', 'courses', array('id' => (int) $course_id), 1);
			if (!empty($rows)) {
				$course = $rows[0];
			}
		}

		$variants = array();
		if ($course && $this->db->table_exists('course_variants')) {
			$variants = $this->db_model->select_data('*', 'course_variants', array('course_id' => (int) $course['id']), '', array('id', 'asc'));
		}

		$course_media = array();
		if ($course && $this->db->table_exists('course_media')) {
			$course_media = $this->db_model->select_data('*', 'course_media', array('course_id' => (int) $course['id']), '', array('sort_order', 'asc'));
		}

		// Pre-load helpers + dropdown data the view needs.
		$data = array(
			'course'         => $course,
			'addon_groups'   => $course ? storefront_v2_addon_groups_for_course($this, $course) : array(),
			'variants'       => $variants,
			'course_media'   => $course_media,
			'batches_list'   => $this->db_model->select_data('id,batch_name', 'batches use index (id)', array('status' => 1, 'admin_id' => $this->session->userdata('uid')), '', array('id', 'desc')),
			'categories'     => $this->db_model->select_data('id,name', 'batch_category', array('status' => 1), '', array('name', 'asc')),
			'subcategories'  => $this->db->table_exists('batch_subcategory') ? $this->db_model->select_data('id,name,cat_id', 'batch_subcategory', array('status' => 1), '', array('name', 'asc')) : array(),
		);

		$header['title'] = $course ? 'Edit course · ' . $course['course_name'] : 'New course';
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/course/edit', $data);
		$this->load->view('common/admin_footer');
	}
	function blog_manage(){
		$header['title'] = $this->lang->line('ltr_blog_manage');
		$this->load->view('common/admin_header',$header);
		$this->load->view('admin/blog_manage');
		$this->load->view('common/admin_footer');
	}

// 	function batch_manage(){
// 		$header['title']= $this->lang->line('ltr_batch_manager');
// 		$this->load->view("common/admin_header",$header); 
// 		$dateToDay = date('Y-m-d');
// 		$batches = $this->db_model->select_data('*','batches  use index (id)',array('status'=>1,'end_date <='=>$dateToDay),'',array('id','desc'));
// 		$toDateTime = strtotime(date('Y-m-d H:i:s'));
// 		foreach($batches as $key){
		    
// 		    $endDateTime = strtotime($key['end_date'].' '.$key['end_time']);
// 		    if($toDateTime>=$endDateTime){
// 		        $data_arr=array('status'=>0);
// 		        $this->db_model->update_data_limit('batches',$data_arr,array('id'=>$key['id']),1);
// 		    }
		    
// 		}
// 		$data['batch_data'] = $this->db_model->select_data('*','batches use index (id)',array('admin_id'=>$this->session->userdata('uid')),1);
// 		$this->load->view("admin/batch_manage",$data);
// 		$this->load->view("common/admin_footer");
// 	}
	
	function batch_manage(){
		$header['title']= $this->lang->line('ltr_batch_manager');
		$this->load->view("common/admin_header",$header); 
		$dateToDay = date('Y-m-d');
		$batches = $this->db_model->select_data('*','batches  use index (id)',array('status'=>1,'end_date <='=>$dateToDay),'',array('id','desc'));
		$toDateTime = strtotime(date('Y-m-d H:i:s'));
		foreach($batches as $key){
		    
		    $endDateTime = strtotime($key['end_date'].' '.$key['end_time']);
		    if($toDateTime>=$endDateTime){
		        $data_arr=array('status'=>0);
		        $this->db_model->update_data_limit('batches',$data_arr,array('id'=>$key['id']),1);
		    }
		    
		}
        $cat_id = $this->input->get('category_id');
        $sub_cat_id = $this->input->get('sub_category_id');
            if($cat_id != null){

                $this->session->set_userdata(['cat_id'=>$cat_id]);
                $this->session->set_userdata(['sub_cat_id'=>$sub_cat_id]);

            }
            if($sub_cat_id != null){

                $this->session->set_userdata(['sub_cat_id'=>$sub_cat_id]);

            }

        if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){
            $cond = array('admin_id'=>$this->session->userdata('uid'));
        }else{
            $cond = array('admin_id'=>$this->session->userdata('uid'));
            //  $cond = "";
        }

        $data['batch_data'] = $this->db_model->select_data('*','batches use index (id)',$cond,1);
		$data['category'] = $this->db_model->select_data('id,name','batch_category',array('status'=>1));
        $data['selected_cat_id'] = $this->session->userdata('cat_id');
        $data['selected_sub_cat_id'] = $this->session->userdata('sub_cat_id');
        $data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)',array('super_admin'=>0 , 'role'=>1));
        // $data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)',array('admin_id'=>1 , 'role'=>1)); 
//        $data['selected_data'] = $this->db_model->select_data('*');
		if( $this->session->userdata('cat_id') != NULL ) {
            $data['sub_category'] = $this->db_model->select_data('id,name','batch_subcategory',array('status'=>1,'cat_id'=> $this->session->userdata('cat_id')));
        }

		$this->load->view("admin/batch_manage",$data);
		$this->load->view("common/admin_footer");
	}
	
	function batch_cat_manage(){
		$header['title']= $this->lang->line('ltr_batch_cat_manager');
	    $data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)',array('super_admin'=>0 , 'role'=>1));
// 		$data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)',array('admin_id'=>1 , 'role'=>1));
		$this->load->view("common/admin_header",$header); 
		$data['cat_data'] = $this->db_model->countAll('batch_category use index (id)');
		$this->load->view("admin/batch_cat_manage",$data);
		$this->load->view("common/admin_footer");
	}
	
	function batch_subcat_manage(){
		$header['title']= $this->lang->line('ltr_batch_subcat_manager');
	    if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){
           $cond = array('admin_id'=>$this->session->userdata('uid'),'status'=>'1');
        }else{
            $cond = array('admin_id'=>$this->session->userdata('uid'),'status'=>'1');
        }
		$this->load->view("common/admin_header",$header); 
		$data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)',$cond);
		$data['category_data'] = $this->db_model->select_data('*','batch_category use index (id)',$cond,'',array('id','desc'));
		$data['subcat_data'] = $this->db_model->countAll('batch_subcategory use index (id)',$cond);
		$this->load->view("admin/batch_subcat_manage",$data);
		$this->load->view("common/admin_footer");
	}
	 
    function live_class(){
        redirect(site_url('admin_profile/jetsi'));
    }
    


    function live_class_history(){
        $this->load->helper('live_class_recording');
        live_class_recording_ensure_schema($this->db);
        $header['title']=$this->lang->line('ltr_live_class_history');
         if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){
            $cond = array('admin_id'=>$this->session->userdata('uid'),'status'=>'1');
             $cond1 = array('admin_id'=>1 , 'role'=>1);
        }else{
            $cond = array('admin_id'=>$this->session->userdata('uid'),'status'=>'1');
            $cond1 = array('admin_id'=>1 , 'role'=>1);
        }
        $data['batch'] = $this->db_model->select_data('id,batch_name','batches  use index (id)',$cond,'',array('id','desc'));
        $data['live_data'] = $this->db_model->countAll('live_class_history');
         $data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)',$cond1);
		$this->load->view("common/admin_header",$header); 
		$this->load->view("admin/live_class_history",$data);
		$this->load->view("common/admin_footer");
    }
	/* ── Student Progress Report ── */
	function progress_report($batch_id = 0) {
	    $admin_id = (int)$this->session->userdata('uid');
	    $batch_id = (int)$batch_id;
	    $this->load->helper('course_progress');
	    course_progress_ensure_schema($this->db);

	    $batches = $this->db_model->select_data('id,batch_name','batches use index (id)',
	        array('admin_id'=>$admin_id,'status'=>1),'',array('batch_name','asc'));

	    $students  = array();
	    $batch_row = null;

	    if ($batch_id > 0) {
	        $batch_rows = $this->db_model->select_data('*','batches use index (id)',array('id'=>$batch_id,'admin_id'=>$admin_id),1);
	        if (!empty($batch_rows)) { $batch_row = $batch_rows[0]; }

	        // Get all students enrolled in this batch
	        $raw = $this->db->query(
	            "SELECT s.id, s.name, s.email,
	                COALESCE(sbp.video_pct,0) AS video_pct,
	                COALESCE(sbp.mock_pct,0) AS mock_pct,
	                COALESCE(sbp.live_pct,0) AS live_pct,
	                COALESCE(sbp.overall_progress_pct,0) AS overall_pct,
	                COALESCE(sbp.meets_attendance,0) AS meets_attendance,
	                COALESCE(sbp.certificate_ready,0) AS certificate_ready,
	                COALESCE(sbp.login_days,0) AS login_days,
	                (SELECT COUNT(DISTINCT sda.attended_date) FROM student_daily_attendance sda
	                 WHERE sda.student_id = s.id AND sda.batch_id = ?) AS live_login_days,
	                sbp.updated_at AS progress_updated
	             FROM students s
	             LEFT JOIN student_batch_progress sbp ON sbp.student_id = s.id AND sbp.batch_id = ?
	             WHERE (s.batch_id = ? OR EXISTS(SELECT 1 FROM sudent_batchs sb WHERE sb.student_id=s.id AND sb.batch_id=?))
	             AND s.admin_id = ? AND s.status = 1
	             ORDER BY sbp.overall_progress_pct DESC, s.name ASC",
	            array($batch_id, $batch_id, $batch_id, $batch_id, $admin_id));
	        $students = $raw ? $raw->result_array() : array();
	    }

	    $header['title'] = 'Student Progress Report';
	    $data['batches']  = $batches;
	    $data['students'] = $students;
	    $data['selected_batch_id'] = $batch_id;
	    $data['batch_row'] = $batch_row;
	    $this->load->view('common/admin_header', $header);
	    $this->load->view('admin/progress_report', $data);
	    $this->load->view('common/admin_footer');
	}

	function add_batch($id=''){ 
	    
		$data['batch_id'] = $id;
		if(!empty($id)){
			$data['batch_data'] = $this->db_model->select_data('*','batches use index (id)',array('admin_id'=>$this->session->userdata('uid'),'id'=>$id));
			$data['batch_fecherd'] = $this->db_model->select_data('*','batch_fecherd',array('batch_id'=>$id));
			$header['title']=$this->lang->line('ltr_edit_batch');
			$this->load->helper('course_progress');
			course_progress_ensure_schema($this->db);
			$data['courses_list'] = $this->db_model->select_data('id,course_name','courses use index (id)',array('admin_id'=>$this->session->userdata('uid'),'status'=>1),'',array('id','desc'));
			$btrack = $this->db_model->select_data('*','batch_course_tracking',array('batch_id'=>(int)$id),1);
			$data['batch_tracking'] = !empty($btrack) ? $btrack[0] : null;
		}else{
			$header['title']=$this->lang->line('ltr_add_batch');
			$this->load->helper('course_progress');
			course_progress_ensure_schema($this->db);
			$data['courses_list'] = $this->db_model->select_data('id,course_name','courses use index (id)',array('admin_id'=>$this->session->userdata('uid'),'status'=>1),'',array('id','desc'));
			$data['batch_tracking'] = null;
		}
		if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){
             $cond = array('admin_id'=>$this->session->userdata('uid'),'status'=>'1');
        }else{
            $cond = array('admin_id'=>$this->session->userdata('uid'),'status'=>'1');
        }
		$currency_row = $this->db_model->select_data('*','general_settings',array('key_text'=>'currency_decimal_code'),1);
		$data['currency_code'] = !empty($currency_row) ? $currency_row[0]['velue_text'] : 'INR';
		$data['subject'] = $this->db_model->select_data('id,subject_name,no_of_questions','subjects use index (id)',$cond,'',array('id','desc'));
	    $data['category_data'] = $this->db_model->select_data('*','batch_category use index (id)',$cond,'',array('id','desc'));
		$data['subcat_data'] = $this->db_model->select_data('*','batch_subcategory use index (id)',$cond,'',array('id','desc'));

		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/add_batch",$data); 
		$this->load->view("common/admin_footer");
	}

	function create_batch_wizard(){
		$header['title'] = "Batch Creator Wizard";
		$uid = $this->session->userdata('uid');
		if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){
             $cond = array('admin_id'=>$uid,'status'=>'1');
             $tcond = array('parent_id'=>$uid,'role'=>3,'status'=>1);
        }else{
             $cond = array('admin_id'=>$uid,'status'=>'1');
             $tcond = array('parent_id'=>$uid,'role'=>3,'status'=>1);
        }
		$currency_row = $this->db_model->select_data('*','general_settings',array('key_text'=>'currency_decimal_code'),1);
		$data['currency_code'] = !empty($currency_row) ? $currency_row[0]['velue_text'] : 'INR';
		$data['subject'] = $this->db_model->select_data('id,subject_name,no_of_questions','subjects use index (id)',$cond,'',array('id','desc'));
		$data['category_data'] = $this->db_model->select_data('*','batch_category use index (id)',$cond,'',array('id','desc'));
		$data['subcat_data'] = $this->db_model->select_data('*','batch_subcategory use index (id)',$cond,'',array('id','desc'));
		$data['teacher'] = $this->db_model->select_data('id,name','users use index (id)',$tcond,'',array('id','desc'));
		$data['courses_list'] = $this->db_model->select_data('id,course_name','courses use index (id)',array('admin_id'=>$uid,'status'=>1),'',array('id','desc'));

		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/batch_wizard",$data); 
		$this->load->view("common/admin_footer");
	}

	function student_manage(){
		$header['title']=$this->lang->line('ltr_student_manager');
		        
		if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){
            $cond = array('admin_id'=>$this->session->userdata('uid'));
            $or_like = "";
        }else{
            $cond = array('admin_id'=>$this->session->userdata('uid'));
             if($student_data[0][id] == $_SESSION['uid']){
                $or_like = "";
            }else{
                $or_like = array(array('students.multi_batch',implode(",",json_decode($student_data[0]['multi_batch']))));
            }
        }
		$data['batch_name'] = $this->db_model->select_data('id,batch_name','batches  use index (id)',array('admin_id'=>$this->session->userdata('uid'),'status'=>1),'',array('id','desc'));
		$data['student_data'] = $this->db_model->countAll('students',$cond,'','','','','',$or_like);
		$data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)',array('admin_id'=>1 , 'role'=>1));
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/student_manage",$data); 
		$this->load->view("common/admin_footer");
	}
	
	function attendance_manage(){
		if($this->session->userdata('role') != 1 && $this->session->userdata('role') != 3){
			redirect(base_url('login'));
		}
		$header['title'] = "Attendance Tracker";
		$admin_id = $this->session->userdata('uid');
		
		$data['batch_name'] = $this->db_model->select_data('id,batch_name','batches  use index (id)',array('admin_id'=>$admin_id,'status'=>1),'',array('id','desc'));
		
		if($this->input->post('batch_id')){
			$batch_id = (int)$this->input->post('batch_id');
			$date = $this->input->post('attendance_date');
			$data['selected_batch'] = $batch_id;
			$data['selected_date'] = $date;
			
			$this->db->select('s.id, s.name, s.enrollment_id');
			$this->db->from('students s');
			$this->db->where("(s.batch_id = $batch_id OR EXISTS(SELECT 1 FROM sudent_batchs sb WHERE sb.student_id=s.id AND sb.batch_id=$batch_id))");
			$this->db->where('s.admin_id', $admin_id);
			$this->db->where('s.status', 1);
			$query = $this->db->get();
			$students = $query->result_array();
			
			$att_records = $this->db_model->select_data('*', 'student_daily_attendance', array('batch_id'=>$batch_id, 'attended_date'=>$date));
			$att_map = array();
			if(!empty($att_records)){
			    foreach($att_records as $ar){
				    $att_map[$ar['student_id']] = true;
			    }
			}
			
			foreach($students as &$st){
				$st['is_present'] = isset($att_map[$st['id']]) ? 1 : 0;
			}
			
			$data['students'] = $students;
		}
		
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/attendance_manage",$data); 
		$this->load->view("common/admin_footer");
	}
	
	function export_students(){
		if($this->session->userdata('role') != 1 && $this->session->userdata('role') != 3){
			redirect(base_url('login'));
		}
		$admin_id = $this->session->userdata('uid');
		$batches = $this->input->post('user_batch');
		
		$this->db->select('s.id, s.name, s.email, s.contact_no, s.enrollment_id, b.batch_name');
		$this->db->from('students s');
		$this->db->join('batches b', 'b.id = s.batch_id', 'left');
		$this->db->where('s.admin_id', $admin_id);
		
		if(!empty($batches)){
			$batch_ids = implode(',', array_map('intval', $batches));
			$this->db->where("(s.batch_id IN ($batch_ids) OR EXISTS(SELECT 1 FROM sudent_batchs sb WHERE sb.student_id=s.id AND sb.batch_id IN ($batch_ids)))");
		}
		$this->db->order_by('s.id', 'DESC');
		$query = $this->db->get();
		$students = $query->result_array();

		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename=students_export_'.date('Ymd').'.csv');
		$output = fopen('php://output', 'w');
		fputcsv($output, array('ID', 'Name', 'Email', 'Contact No', 'Enrollment ID', 'Primary Batch'));
		foreach($students as $row){
			fputcsv($output, $row);
		}
		fclose($output);
		exit;
	}

	function add_student($id=''){
		$header['title']=$this->lang->line('ltr_add_student');
		$data['student_id'] = $id;

		if(!empty($id)){
// 			$data['student_data'] = $this->db_model->select_data('*','students use index (id)',array('admin_id'=>$this->session->userdata('uid'),'id'=>$id));
			$data['student_data'] = $this->db_model->select_data('*','students use index (id)',array('id'=>$id));
			$header['title']=$this->lang->line('ltr_edit_student');
		}else{
			$header['title']=$this->lang->line('ltr_add_student');
		}
		if($_SESSION['super_admin']==1){
		    $condon = "(admin_id = '".$_SESSION['uid']."' AND status = 1 AND (pay_mode = 'Online' OR pay_mode IS NULL OR pay_mode = ''))";
		    $condof = "(admin_id = '".$_SESSION['uid']."' AND status = 1 AND (pay_mode = 'offline' OR pay_mode IS NULL OR pay_mode = ''))";
		}else{
		    $condon = "(admin_id = '".$this->session->userdata('uid')."' AND status = 1 AND (pay_mode = 'Online' OR pay_mode IS NULL OR pay_mode = ''))";
		    $condof = "(admin_id = '".$this->session->userdata('uid')."' AND status = 1 AND (pay_mode = 'offline' OR pay_mode IS NULL OR pay_mode = ''))";
		}
		$data['batch_name_online'] = $this->db_model->select_data('id,batch_name','batches  use index (id)',$condon,'',array('id','desc'));
		$data['batch_name_offline'] = $this->db_model->select_data('id,batch_name','batches  use index (id)',$condof,'',array('id','desc'));
// 		print_r($data);
// 		die();
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/add_student",$data); 
		$this->load->view("common/admin_footer");
	}

	function subject_manage(){
		
		$header['title']=$this->lang->line('ltr_subject_manager');
		if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){
            $cond = array('admin_id'=>$this->session->userdata('uid'),'status'=>'1');       
        }else if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 0){
            $cond = array('admin_id'=>$this->session->userdata('uid'),'status'=>'1');           
        }else{
			$cond = array('admin_id'=>$this->session->userdata('uid'),'status'=>'1');
		}
		$data['subject_data'] = $this->db_model->countAll('subjects',$cond);
		// print_r($data1);
		$data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)',array('admin_id'=>1 , 'role'=>1));
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/subject_manage",$data); 
		$this->load->view("common/admin_footer");
	}

	function question_manage(){
		$header['title']=$this->lang->line('ltr_question_manager');
		if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){
            $cond = array('added_by'=>$this->session->userdata('uid'),'status'=>'1');
            $cond1 = array('admin_id'=>$this->session->userdata('uid'),'status'=>1);
            $cond2 = array('admin_id'=>1 , 'role'=>1);
        }else{
            $cond = array('added_by'=>$this->session->userdata('uid'),'status'=>'1');
            $cond1 = array('admin_id'=>$this->session->userdata('uid'),'status'=>1);
            $cond2 = array('admin_id'=>1 , 'role'=>1);
        }
		$data['subject'] = $this->db_model->select_data('id,subject_name,no_of_questions','subjects use index (id)',$cond1,'',array('id','desc'));
// 		$data['question_data'] = $this->db_model->countAll('questions',array('added_by'=>$this->session->userdata('uid')));
		$data['question_data'] = $this->db_model->countAll('questions',$cond);
		$data['all_user'] = $this->db_model->select_data('id,name,role','users use index (id)',array('super_admin'=>0 , 'role'=>1));
// 		$data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)',$cond2);
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/question_manage",$data); 
		$this->load->view("common/admin_footer");
	}
	function add_question($id=0){
		$header['title']=$this->lang->line('ltr_question_manager');
		$data['subject'] = $this->db_model->select_data('id,subject_name,no_of_questions','subjects use index (id)',array('admin_id'=>$this->session->userdata('uid'),'status'=>1),'',array('id','desc'));
		$data['question_data'] = $this->db_model->countAll('questions',array('added_by'=>$this->session->userdata('uid')));
		if($id>0){
			$data['single_question'] = $this->db_model->select_data('*','questions',array('added_by'=>$this->session->userdata('uid'),'id'=>$id))[0];
		}
		//print_r($data['single_question']);
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/add_question",$data); 
		$this->load->view("common/admin_footer");
	}
	function notice_manage(){
		$header['title']=$this->lang->line('ltr_notice_manager');
		$data = array();
		// $data['notice_data'] = $this->db_model->countAll('notices',array('notice_for!='=>'','admin_id'=>$this->session->userdata('uid')));
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/notice_manage",$data); 
		$this->load->view("common/admin_footer");
	}
	
	function student_notice($id){
		$data['student_id'] = $id;
		$header['title']=$this->lang->line('ltr_student_notice');
		if(!empty($id)){
			$data['student_data'] = $this->db_model->select_data('name,image,email,contact_no,admission_date,batch_id','students use index (id)',array('admin_id'=>$this->session->userdata('uid'),'id'=>$id));
			$this->load->view("common/admin_header",$header);
			$this->load->view("admin/student_notice",$data); 
			$this->load->view("common/admin_footer");
		}else{
			redirect(base_url('admin/student-manage'));
		}
	}
	
	function teacher_notice($id){
		$data['teacher_id'] = $id;
		$header['title']=$this->lang->line('ltr_teacher_notice');
		if(!empty($id)){
			$data['teacher_data'] = $this->db_model->select_data('name,teach_image,email,teach_education,teach_batch,teach_subject','users use index (id)',array('parent_id'=>$this->session->userdata('uid'),'id'=>$id));
			$this->load->view("common/admin_header",$header);
			$this->load->view("admin/teacher_notice",$data); 
			$this->load->view("common/admin_footer");
		}else{
			redirect(base_url('admin/teacher-manage'));
		}
	}

	function vacancy_manage(){
		$header['title']=$this->lang->line('ltr_upcoming_exams_manager');
		if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){
            $cond = array('admin_id'=>$this->session->userdata('uid'),'status'=>'1');
        }else{
            $cond = array('admin_id'=>$this->session->userdata('uid'),'status'=>'1');
        }
		$data['vacancy_data'] = $this->db_model->countAll('vacancy',$cond);
		$data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)',array('admin_id'=>1 , 'role'=>1));
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/vacancy_manage",$data); 
		$this->load->view("common/admin_footer");
	}

	function video_manage(){
		$header['title']=$this->lang->line('ltr_video_lecture_manager');
// 		print_r($_SESSION);
// 		die();
		if($_SESSION['super_admin']==1){
		    $cond = array('admin_id'=>$this->session->userdata('uid'));
		}else{
	        $cond = array('admin_id'=>$this->session->userdata('uid'));
		}
        $data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
        $data['batch'] = $this->db_model->select_data('id,batch_name','batches use index (id)',$cond,'',array('id','desc'));
        $data['video_data'] = $this->db_model->select_data('id','video_lectures use index (id)');
        $data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)');
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/video_manage",$data); 
		$this->load->view("common/admin_footer");
	}
	
		function device_settings(){
			// Backward-compatible route
			return $this->device_lock();
		}

		function device_lock(){
			$this->load->model('Device_model');
			$data['settings'] = $this->Device_model->get_device_settings();
			$header['title'] = 'Device Lock';
			$this->load->view("common/admin_header",$header);
			$this->load->view("admin/device_lock",$data);
			$this->load->view("common/admin_footer");
		}

		function device_manage(){
			$header['title'] = 'Device Manage';
			$this->load->view("common/admin_header",$header);
			$this->load->view("admin/device_manage");
			$this->load->view("common/admin_footer");
		}


	function timezone(){
		$header['title']=$this->lang->line('ltr_time_zone');
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/timezone"); 
		$this->load->view("common/admin_footer");
	}

	function teacher_manage(){
		$header['title']=$this->lang->line('ltr_teacher_manager');
		$data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
		
		$data['batch'] = $this->db_model->select_data('id,batch_name','batches  use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
		$data['teacher_data'] = $this->db_model->countAll('users',array('role'=>3));
		$data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)',array('admin_id'=>1 , 'role'=>1));
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/teacher_manage",$data); 
		$this->load->view("common/admin_footer");
	}

	function teacher_progress($id){
		if(!empty($id)){
		    
			$header['title'] =$this->lang->line('ltr_teacher_progress');
			$prevData = $this->db_model->select_data('id,name,teach_subject,teach_batch,teach_image,email,teach_education,','users use index (id)',array('id'=>$id),1);
			$admin_id = $this->session->userdata('uid');
			if(!empty($prevData)){
				
				$subject_ids = json_decode($prevData[0]['teach_subject']);
			
				if(!empty($subject_ids)){
				    $array_subject=array();
				    foreach($subject_ids as $key){
					$subCon = "admin_id = $admin_id AND id  = $key";
					 $array_subject[]= current($this->db_model->select_data('id,subject_name','subjects use index (id)',$subCon,'',array('id','desc'))); 
				    }
				    $data['subjects']= $array_subject;
				}else{
					$data['subjects'] = '';
				}
						
				$batch_id = $prevData[0]['teach_batch'];
				if(!empty($batch_id)){
					$batchCon = "admin_id = $admin_id AND id in ($batch_id)";
					$data['batches'] = $this->db_model->select_data('id,batch_name','batches use index (id)',$batchCon,'',array('id','desc'));
				}else{
					$data['batches'] = '';
				}

				$data['teacher_data'] = $prevData;
				
				$data['chapter_data'] = $this->db_model->select_data('chapter,chapter_status','batch_subjects use index (id)',array('teacher_id'=>$prevData[0]['id']));
				
			}
			$data['id'] = $id;
			$this->load->view('common/admin_header',$header);
			$this->load->view('admin/teacher_progress',$data);
			$this->load->view('common/admin_footer');
		}else{
			redirect(base_url('admin/dashboard'));
		}
	}

	function extra_classes(){
		$header['title']=$this->lang->line('ltr_extra_classes');
		$data['teacher'] = $this->db_model->select_data('id,name','users use index (id)',array('parent_id'=>$this->session->userdata('uid'),'role'=>3),'',array('id','desc'));
		$data['batches'] = $this->db_model->select_data('id,batch_name','batches use index (id)',array('admin_id'=>$this->session->userdata('uid'),'status'=>1),'',array('id','desc'));
		$data['teacher_data'] = $this->db_model->countAll('extra_classes',array('teacher_id !='=>0));
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/extra_classes",$data); 
		$this->load->view("common/admin_footer");
	}

	function create_exam(){
		$header['title']=$this->lang->line('ltr_create_paper');
		$data['subject'] = $this->db_model->select_data('id,subject_name,no_of_questions','subjects use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
		$data['batch'] = $this->db_model->select_data('id,batch_name','batches  use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
		$data['question_data'] = $this->db_model->countAll('questions',array('admin_id'=>$this->session->userdata('uid')));
		$data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)');
		$data['Question'] = $this->db_model->select_data('id,question','questions');
		$data['mcq_exam_row_count'] = $this->db_model->countAll('exams','');
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/create_exam",$data); 
		$this->load->view("common/admin_footer");
	}
	function edit_paper_manage($id=0){
		$header['title']=$this->lang->line('ltr_edit_manage_paper');
		$data['subject'] = $this->db_model->select_data('id,subject_name,no_of_questions','subjects use index (id)',array('admin_id'=>$this->session->userdata('uid'),'status'=>1),'',array('id','desc'));
    		$data['question_data'] = $this->db_model->countAll('questions',array('added_by'=>$this->session->userdata('uid')));
		$data['batch'] = $this->db_model->select_data('id,batch_name','batches  use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
		$data['exam_paper'] = $this->db_model->select_data('*','exams  use index (id)',array('id'=>$id),'',array('id','desc'));
		if($id>0){
			$data['single_question'] = $this->db_model->select_data('*','questions',array('added_by'=>$this->session->userdata('uid'),'id'=>$id))[0];
		}
		
		echo json_encode(array($data));
		//print_r($data['single_question']);
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/edit_paper_manage",$data); 
		$this->load->view("common/admin_footer");
	}
	function exam_manage(){
		redirect(base_url('admin/create-paper#all-tests-section'));
	}

	function practice_result(){
		$this->test_results_unified('practice');
	}

	function mock_result(){
		$this->test_results_unified('mock');
	}

	function test_results_unified($tab = 'mock'){
		$tab = strtolower((string)$tab) === 'practice' ? 'practice' : 'mock';
		$header['title'] = 'Test results & analysis';
		$data['active_tab'] = $tab;
		$data['paperListMock'] = $this->db_model->select_data('id,name','exams use index (id)',array('type'=>1,'admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
		$data['paperListPractice'] = $this->db_model->select_data('id,name','exams use index (id)',array('type'=>2,'admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
		$data['paperList'] = ($tab === 'practice') ? $data['paperListPractice'] : $data['paperListMock'];
		$data['batch'] = $this->db_model->select_data('id,batch_name','batches use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/test_results_unified",$data);
		$this->load->view("common/admin_footer");
	}

	function view_paper($id){
		$header['title']=$this->lang->line('ltr_view_paper');
		$data['paperData'] = $this->db_model->select_data('*','exams use index (id)',array('admin_id'=>$this->session->userdata('uid'),'id'=>$id),1);
		//print_r($data['paperData']);
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/view_paper",$data); 
		$this->load->view("common/admin_footer");
	}

	function answer_sheet($paper_type='',$result_id=''){
		$header['title']=$this->lang->line('ltr_answer_sheet');
		if($paper_type == 'mock'){
			$type = 1;
			$table = 'mock_result';
		}else{
			$type = 2;
			$table = 'practice_result';
		}
		$data['result_details'] = $this->db_model->select_data("$table.*,exams.question_ids,students.name",$table.' use index (id)',array("$table.id"=>$result_id),1,'','',array('multiple',array(array('students',"students.id = $table.student_id"),array('exams',"exams.id = $table.paper_id"))));
		$this->load->view("common/admin_header",$header);
		$this->load->view("student/answer_sheet",$data); 
		$this->load->view("common/admin_footer");
    }

	function facility_manage(){
		$header['title']=$this->lang->line('ltr_facility_manage');
		$data['facility_Details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/facility_manage",$data); 
		$this->load->view("common/admin_footer");
	}

	function gallery_manage(){
		$header['title']=$this->lang->line('ltr_gallery');
		$data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)',array('admin_id'=>1 , 'role'=>1));
		$this->load->view("common/admin_header",$header);
		$data['gallery'] = $this->db_model->select_data('id','gallery use index (id)');
		$this->load->view("admin/gallery_manage",$data); 
		$this->load->view("common/admin_footer");
	}

	function site_settings(){
		$header['title']=$this->lang->line('ltr_site_settings');
		$data['site_Details'] = $this->db_model->select_data('*','site_details',array('id'=>'1'),1);
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/front/site_settings",$data); 
		$this->load->view("common/admin_footer");
	}

	function contact_page(){
		$header['title']=$this->lang->line('ltr_contact_settings');
		$data['contact_Details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/front/contact_page",$data); 
		$this->load->view("common/admin_footer");
	}

	function course_page(){
		$header['title']=$this->lang->line('ltr_course_page');
		$data['course_Details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/front/course_page",$data); 
		$this->load->view("common/admin_footer");
	}

	function about_page(){
		$header['title']=$this->lang->line('ltr_about_page');
		$data['about_Details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/front/about_page",$data); 
		$this->load->view("common/admin_footer");
	}

	function home_page(){
		$header['title']=$this->lang->line('ltr_home_page');
		$data['home_Details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
		$data['student_Data'] = $this->db_model->select_data('name,image,id','students',array('admin_id'=>$this->session->userdata('uid'),'status'=>1));
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/front/home_page",$data); 
		$this->load->view("common/admin_footer");
	}


	function student_progress($id){
		
		if(isset($_POST['filter_performance'])){
			$month = $_POST['month']; 
			$year = $_POST['year'];	
		}else{ 	
			$month = date('m');
			$year = date('Y');
		}
		$header['title']=$this->lang->line('ltr_student_progress');
		$like = $year.'-'.$month.'-';
		
		$table_name = 'practice_result';
		$cond1=array("admin_id"=>$this->session->userdata('uid'),'type'=>2);
		$exam_Data = $this->db_model->select_data('*', 'exams use index (id)',$cond1,'',array('id','asc'));
		$dataarray_pre =array();
        if($exam_Data){
            
           foreach($exam_Data as $exams){
               
            $cond['paper_id'] = $exams['id'];  
            $cond['student_id'] =$id;  
            $result_data = $this->db_model->select_data('*', $table_name.' use index (id)',$cond,'',array('id','asc'),array('date',$like));
            if(!empty($result_data)){
                $count = "";
                foreach($result_data as $rkey=>$result){
    
                    $attemptedQuestion = json_decode($result['question_answer'],true);
                    if(!empty($result['question_answer'])){
                        $question_ids = implode(',',array_keys($attemptedQuestion));
                        if(!empty($question_ids)){
                            $right_ansrs = $this->db_model->select_data('id,answer', 'questions use index (id)','id in ('.$question_ids.')');
                        }else{
                            $right_ansrs = array();
                        }
                        
                        $rightCount = 0;
                        $wrongCount = 0;
                        $c = 0;
                        foreach($attemptedQuestion as $key=>$value){
                            $right_ansrs = $this->db_model->select_data('id,answer', 'questions use index (id)',array('id'=>$key));
                            if(($key == $right_ansrs[0]['id']) && ($value == $right_ansrs[0]['answer'])){
                                $rightCount++;
                            }else{
                                $wrongCount++;
                            }
                          
                        }
        
                        $percentage = (($rightCount - ($wrongCount*0.25))*100)/$result['total_question'];
        
                        $time_taken = '';
                        if($result['start_time']!="" || $result['submit_time']!=""){
                            $stime=strtotime($result['start_time']);
                            $etime=strtotime($result['submit_time']);
                            $elapsed = $etime - $stime;
                            $time_taken = gmdate("H:i", $elapsed);
                        }
                     
                        $dataarray_pre[] = array(
                            'id'=>$result['id'],
                            'paper_id'=>$exams['id'],
                            'paper_name'=>$result['paper_name'],
                            'date'=>date('d-m-Y',strtotime($result['date'])),
                            'start_time'=>date('h:i A',strtotime($result['start_time'])),
                            'submit_time'=>date('h:i A',strtotime($result['submit_time'])),
                            'total_question'=>$result['total_question'],
                            'time_duration'=>gmdate("H:i", $result['time_duration']*60),
                            'attempted_question'=>$result['attempted_question'],
                            'question_answer'=>json_encode($attemptedQuestion),
                            'percentage'=>number_format((float)$percentage, 2, '.', ''),
                            'added_on'=>$result['added_on']
                           
                        ); 
                        
                        $count++;
                    }
                }
            }
           }
           }
        $data['practice_result'] =$dataarray_pre;
        
        $table_name = 'mock_result';
        $cond1=array("admin_id"=>$this->session->userdata('uid'),'type'=>1);
        $exam_Data = $this->db_model->select_data('*', 'exams use index (id)',$cond1,'',array('id','asc'));
        
        $dataarray =array();
        if($exam_Data){
            
           foreach($exam_Data as $exams){
               
            $cond['paper_id'] = $exams['id'];  
            $cond['student_id'] =$id;  
            $result_data = $this->db_model->select_data('*', $table_name.' use index (id)',$cond,'',array('id','desc'),array('date',$like));
           
            if(!empty($result_data)){
                $count = "";
                foreach($result_data as $rkey=>$result){
    
                    $attemptedQuestion = json_decode($result['question_answer'],true);
                    if(!empty($result['question_answer'])){
                        $question_ids = implode(',',array_keys($attemptedQuestion));
                        if(!empty($question_ids)){
                            $right_ansrs = $this->db_model->select_data('id,answer', 'questions use index (id)','id in ('.$question_ids.')');
                        }else{
                            $right_ansrs = array();
                        }
                        
                        $rightCount = 0;
                        $wrongCount = 0;
                        $c = 0;
                        foreach($attemptedQuestion as $key=>$value){
                            $right_ansrs = $this->db_model->select_data('id,answer', 'questions use index (id)',array('id'=>$key));
                            if(($key == $right_ansrs[0]['id']) && ($value == $right_ansrs[0]['answer'])){
                                $rightCount++;
                            }else{
                                $wrongCount++;
                            }
                          
                        }
        
                        $percentage = (($rightCount - ($wrongCount*0.25))*100)/$result['total_question'];
        
                        $time_taken = '';
                        if($result['start_time']!="" || $result['submit_time']!=""){
                            $stime=strtotime($result['start_time']);
                            $etime=strtotime($result['submit_time']);
                            $elapsed = $etime - $stime;
                            $time_taken = gmdate("H:i", $elapsed);
                        }
                     
                        $dataarray[] = array(
                            'id'=>$result['id'],
                            'paper_id'=>$exams['id'],
                            'paper_name'=>$result['paper_name'],
                            'date'=>date('d-m-Y',strtotime($result['date'])),
                            'start_time'=>date('h:i A',strtotime($result['start_time'])),
                            'submit_time'=>date('h:i A',strtotime($result['submit_time'])),
                            'total_question'=>$result['total_question'],
                            'time_duration'=>gmdate("H:i", $result['time_duration']*60),
                            'attempted_question'=>$result['attempted_question'],
                            'question_answer'=>json_encode($attemptedQuestion),
                            'percentage'=>number_format((float)$percentage, 2, '.', ''),
                            'added_on'=>$result['added_on']
                           
                        ); 
                        
                        $count++;
                    }
                }
            }
           }
           }
        $data['mock_result'] =$dataarray;
        
		$data['student_data'] = $this->db_model->select_data('name,image,email,contact_no,admission_date,batch_id','students use index (id)',array('admin_id'=>$this->session->userdata('uid'),'id'=>$id));
		
        $data['practice_result_d'] = $this->db_model->select_data('total_question,question_answer,date,paper_name,percentage','practice_result',array('student_id'=>$id,'admin_id'=>$this->session->userdata('uid')),1);
	    $data['mock_result_d'] = $this->db_model->select_data('total_question,question_answer,date,paper_name,percentage','mock_result',array('student_id'=>$id,'admin_id'=>$this->session->userdata('uid')),1);
		$data['month'] = $month;
		$data['year'] = $year;
		$data['baseurl'] = base_url();
		$this->load->view("common/admin_header",$header);
		$this->load->view("student/view_progress",$data); 
		$this->load->view("common/admin_footer");
	} 
    function student_attendance($id){
		
		if(isset($_POST['filter_performance'])){
			$month = $_POST['month']; 
			$year = $_POST['year'];	
		}else{ 	
			$month = date('m');
			$year = date('Y');
		}
		$header['title']=$this->lang->line('ltr_attendance');
		$data['month'] = $month;
		$data['year'] = $year;
		$data['student_id'] = $id;
		$data['baseurl'] = base_url();
		$data['attendance'] = $this->db_model->select_data('id','attendance',array('admin_id'=>$_SESSION['uid']),1);
		$this->load->view("common/admin_header",$header);
		$this->load->view("student/student_attendance",$data); 
		$this->load->view("common/admin_footer");
	}
	
	function student_attendance_extra_class($id){
		
		if(isset($_POST['filter_performance'])){
			$month = $_POST['month']; 
			$year = $_POST['year'];	
		}else{ 	
			$month = date('m');
			$year = date('Y');
		}
		$header['title']=$this->lang->line('ltr_extra_class_attendance');
		$data['month'] = $month;
		$data['year'] = $year;
		$data['student_id'] = $id;
		$data['baseurl'] = base_url();
		$this->load->view("common/admin_header",$header);
		$this->load->view("student/student_attendance_extra_class",$data); 
		$this->load->view("common/admin_footer");
	}
	function teacher_academic_record($id){
		$header['title']=$this->lang->line('ltr_academic_record');
		if(isset($_POST['filter_performance'])){
			$month = $_POST['month']; 
			$year = $_POST['year'];	
		}else{ 	
			$month = date('m');
			$year = date('Y');
		}
		$data['month'] = $month;
		$data['year'] = $year;
	
		$like = $year.'-'.$month.'-';
		
		$data['teacher_data'] = $this->db_model->select_data('name,teach_image,email,teach_education,teach_batch,teach_subject','users use index (id)',array('parent_id'=>$this->session->userdata('uid'),'id'=>$id));
		
		$data['homework'] = $this->db_model->countAll('homeworks',array('admin_id'=>$this->session->userdata('uid'),'teacher_id'=>$id),'','',array('date',$like));
		
		$data['extra_class'] = $this->db_model->countAll('extra_classes',array('admin_id'=>$this->session->userdata('uid'),'status'=>'Complete','teacher_id'=>$id),'','',array('date',$like));
		
		$data['video_lecture'] = $this->db_model->countAll('video_lectures',array('admin_id'=>$this->session->userdata('uid'),'added_by'=>$id),'','',array('added_at',$like));
		
		$this->load->view("common/admin_header",$header);
		$this->load->view("teacher/academic_record",$data); 
		$this->load->view("common/admin_footer");
	}

	function student_academic_record($id){
		$header['title']=$this->lang->line('ltr_student_academic_record');
		if(isset($_POST['filter_performance'])){
			$month = $_POST['month']; 
			$year = $_POST['year'];	
			$selected_batch_id = isset($_POST['batch_id']) ? $_POST['batch_id'] : '';
		}else{ 	
			$month = date('m');
			$year = date('Y');
			$selected_batch_id = '';
		}
		$data['month'] = $month;
		$data['year'] = $year;
	
		$like = $year.'-'.$month.'-';
		$data['student_id'] = $id;
		$data['student_data'] = $this->db_model->select_data('name,image,email,contact_no,admission_date,batch_id','students use index (id)',array('admin_id'=>$this->session->userdata('uid'),'id'=>$id));
        if (!empty($data['student_data'])) {
			if ($selected_batch_id === '') {
				$selected_batch_id = $data['student_data'][0]['batch_id'];
			}
		}
        $data['selected_batch_id'] = $selected_batch_id;
        $like_batch_id='"'.$selected_batch_id.'"';
		$data['extra_class'] = $this->db_model->countAll('extra_class_attendance',array('student_id'=>$id),'','',array('date',$like));
		$data['total_extra_class'] = $this->db_model->countAll('extra_classes','',array('batch_id'=>$like_batch_id),'',array('date',$like));
		
		$data['homework'] = $this->db_model->countAll('homeworks',array('admin_id'=>$this->session->userdata('uid'),'batch_id'=>$selected_batch_id),'','',array('date',$like));
		
		$data['attendance'] = $this->db_model->countAll('attendance',array('student_id'=>$id,'batch_id'=>$selected_batch_id),'','',array('date',$like));
		$total_att_q = $this->db_model->custom_slect_query(
			"SELECT COUNT(DISTINCT date) as numrows FROM attendance WHERE admin_id = ? AND batch_id = ? AND date LIKE ? ESCAPE '!'",
			array((int) $this->session->userdata('uid'), (int) $selected_batch_id, '%' . $this->db->escape_like_str($like) . '%')
		);
		$data['total_attendance'] = isset($total_att_q[0]['numrows']) ? $total_att_q[0]['numrows'] : 0;
		
		$pr_q = $this->db_model->custom_slect_query(
			"SELECT COUNT(*) AS `numrows` FROM ( SELECT practice_result.id FROM `practice_result` JOIN `exams` ON `exams`.`id`=`practice_result`.`paper_id` WHERE `practice_result`.`admin_id` = ? AND `student_id` = ? AND date(added_at) LIKE ? ESCAPE '!' GROUP BY `paper_id` ) a",
			array((int) $this->session->userdata('uid'), (int) $id, '%' . $this->db->escape_like_str($like) . '%')
		);
		$data['practice_result'] = isset($pr_q[0]['numrows']) ? $pr_q[0]['numrows'] : 0;
	
		$data['total_practice_test'] = $this->db_model->countAll('exams',array('admin_id'=>$this->session->userdata('uid'),'batch_id'=>$selected_batch_id,'type'=>2),'','',array('date(added_at)',$like));
		
		$data['mock_result'] = $this->db_model->countAll('mock_result',array('admin_id'=>$this->session->userdata('uid'),'student_id'=>$id),'','',array('date',$like));
		$data['total_mock_test'] = $this->db_model->countAll('exams',array('admin_id'=>$this->session->userdata('uid'),'batch_id'=>$selected_batch_id,'type'=>1),'','',array('date(added_at)',$like));

		$data['video_progress'] = array();
		if ($this->db->table_exists('student_video_progress')) {
			$data['video_progress'] = $this->db->query("
				SELECT svp.*, vl.title AS video_title, s.subject_name
				FROM student_video_progress svp
				LEFT JOIN video_lectures vl ON vl.id = svp.video_lecture_id
				LEFT JOIN subjects s ON s.id = vl.subject
				WHERE svp.student_id = ?
				ORDER BY svp.updated_at DESC
			", array($id))->result_array();
		}
		$data['mock_results_detailed'] = array();
		if ($this->db->table_exists('mock_result')) {
			$data['mock_results_detailed'] = $this->db->query("
				SELECT mr.*, e.name AS exam_name, e.total_question AS no_of_questions
				FROM mock_result mr
				LEFT JOIN exams e ON e.id = mr.paper_id
				WHERE mr.student_id = ?
				ORDER BY mr.id DESC
			", array($id))->result_array();
		}
		$data['practice_results_detailed'] = array();
		if ($this->db->table_exists('practice_result')) {
			$data['practice_results_detailed'] = $this->db->query("
				SELECT pr.*, e.name AS exam_name
				FROM practice_result pr
				LEFT JOIN exams e ON e.id = pr.paper_id
				WHERE pr.student_id = ?
				ORDER BY pr.id DESC
			", array($id))->result_array();
		}

		$this->load->view("common/admin_header",$header);
		$this->load->view("student/academic_record",$data); 
		$this->load->view("common/admin_footer");
	}
	public function JetsiMeeting(){
	    $livedata =$this->db_model->select_data('*','jetsi_setting',array('id' =>$_POST['live_class_id']));
	    if(empty($livedata)){
	        redirect('admin_profile/jetsi');
	    }else{
	        
    		$data=array(
    			'uid'=>$this->session->userdata('uid'),
    			'batch_id'=>$livedata[0]['batch'],
    			'subject_id'=>$_POST['subject_id'],
    			'chapter_id'=>$_POST['chapter_id'],
    			'start_time'=>date('h:i:s a'),
    			'date'=>date('Y-m-d'),
    			'admin_id'=>$this->session->userdata('uid'),
    			'type_class'=>2,
    			);

            // Zoom removed – always use Jitsi
            if (isset($livedata[0]['platform'])) {
                $data['platform'] = 'jitsi';
            }
    			
    		$recording_enabled = 0;
    		$rec_post = $this->input->post('class_recording');
    		if ($rec_post !== null && $rec_post !== '') {
    		    $rv = strtolower(trim((string)$rec_post));
    		    $recording_enabled = ($rv === '1' || $rv === 'on' || $rv === 'yes') ? 1 : 0;
    		}
    		$this->load->helper('live_class_recording');
    		live_class_recording_ensure_schema($this->db);
    		if ($this->db->field_exists('students_camera_allowed', 'live_class_history')) {
    		    $data['students_camera_allowed'] = 0;
    		}
    		if ($this->db->field_exists('recording_enabled', 'live_class_history')) {
    		    $data['recording_enabled'] = $recording_enabled ? 1 : 0;
    		}

    		$batch_id = $livedata[0]['batch'];
    		$student_data = $this->db_model->select_data('id','students', array('batch_id'=> $batch_id,'status'=>'1'));
    			$title = 'Live Class';
    			$where = 'live';
                for($i=0;$i<count($student_data);$i++){
                        $student_id = $student_data[$i]['id'];
                }
                
    		$this->push_notification_android($batch_id,$title,$where,$student_id);
            $ins = $this->db_model->insert_data('live_class_history',$data);
            $batch_name =$this->db_model->select_data('id,batch_name','batches',array('id' =>$livedata[0]['batch']));
        	$data['inser_id']=$ins;
    		$data['display_name']=$this->session->userdata('name');
    		$data['meeting_number']=$livedata[0]['meeting_number'];
    		$data['password']=$livedata[0]['password'];
            $data['title']="Jitsi Meet";
            $data['roomName']=$batch_name[0]['batch_name'];

    		$cam_allowed = 0;
    		if ($ins && $this->db->field_exists('students_camera_allowed', 'live_class_history')) {
    		    $row_cam = current($this->db_model->select_data('students_camera_allowed', 'live_class_history', array('id' => $ins), 1));
    		    if (!empty($row_cam) && isset($row_cam['students_camera_allowed'])) {
    		        $cam_allowed = (int)$row_cam['students_camera_allowed'];
    		    }
    		}
    		$data['students_camera_allowed'] = $cam_allowed;
            
            $platform = isset($livedata[0]['platform']) ? $livedata[0]['platform'] : 'jitsi';

    		if($ins){
                $this->load->helper('livekit');
                $lkCfg = nexedu_livekit_get_config($this);
                if ($lkCfg['effectiveProvider'] === 'livekit') {
                    $lkRoom = nexedu_livekit_room_name($batch_id, $livedata[0]['meeting_number']);
                    $lkToken = nexedu_livekit_create_token($lkCfg['apiKey'], $lkCfg['apiSecret'], array(
                        'identity'       => 'teacher_' . (int)$this->session->userdata('uid'),
                        'name'           => (string)$this->session->userdata('name'),
                        'room'           => $lkRoom,
                        'canPublish'     => true,
                        'canSubscribe'   => true,
                        'canPublishData' => true,
                        'roomAdmin'      => true,
                        'ttlSeconds'     => 14400,
                    ));
                    $data['livekit_is_teacher']  = true;
                    $data['livekit_can_publish'] = true;
                    $data['livekit_ws_url']      = $lkCfg['wsUrl'];
                    $data['livekit_token']       = $lkToken;
                    $data['livekit_room']        = $lkRoom;
                    $data['livekit_leave_url']   = site_url('admin_profile/end_jetsi_metting/' . (int)$ins);
                    $this->load->view("common/livekit_classroom", $data);
                } else {
                    $this->load->helper('jitsi_embed');
                    nexedu_send_jitsi_embed_headers();
                    $this->load->view("admin/meeting",$data);
                }
    		}else{
    		     redirect('admin_profile/jetsi');
    		    
    		}
	    }
	}
	function end_jetsi_metting($id){
	    if($id==0){
	         redirect('student/dashboard');
	    }else{
    	    $data=array(
        			'end_time'=>date('h:i:s a')
        			);
                $ins = $this->db_model->update_data_limit('live_class_history',$data,array('id'=>$id),1);
                redirect('admin_profile/jetsi');
    	}
    }
	function startMeetJetsi(){
		 $this->load->helper('jitsi_embed');
		 nexedu_send_jitsi_embed_headers();
	     $this->load->view("admin/meeting"); 
	}
	
	
	function start_class(){
		redirect(site_url('admin_profile/jetsi'));
	}
	function end_metting($id){
	   
	    $data=array(
			'end_time'=>date('h:i:s a')
			);
		 $ins = $this->db_model->update_data_limit('live_class_history',$data,array('id'=>$id),1);
		redirect(base_url().'admin/live-class');
	}
	
	function demotable(){
	   
	   $header['title']=$this->lang->line('ltr_student_manager');
		$data['batch_name'] = $this->db_model->select_data('id,batch_name','batches  use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
	
		$this->load->view("admin/demotable",$data); 
		
	}
	function certificate(){
		$header['title']=$this->lang->line('ltr_certificate_settings');
		$data['certi_setting'] = $this->db_model->select_data('*','certificate_setting',array('id'=>'1'),1);
		if(empty($data['certi_setting'])){
		    	$data=array(
			        'heading'=>""
			       );
		    $ins = $this->db_model->insert_data('certificate_setting',$data);
		}
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/certificate",$data); 
		$this->load->view("common/admin_footer");
	}
	
	function privacy_policy(){
		$header['title']=$this->lang->line('ltr_privacy_policy');
		$data['privacypolicy'] = $this->db_model->select_data('*','privacy_policy_data',array('id'=>'1'),1);
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/privacy_policy",$data); 
		$this->load->view("common/admin_footer");
	}
	function terms_conditions(){
		$header['title']=$this->lang->line('ltr_terms_conditions');
		$data['terms_condition'] = $this->db_model->select_data('*','term_condition_data',array('id'=>'1'),1);
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/terms_condition",$data); 
		$this->load->view("common/admin_footer");   
	}
	
	function view_certificate_demo(){
	    $header['title']=$this->lang->line('ltr_view_certificate');	
		$data['certificate_details']=$this->db_model->select_data('*','certificate_setting','',1,array('id','desc'));
		$data['baseurl'] = base_url();
		$this->load->view("admin/view_certificate_demo",$data);
	}
	
	function view_certificate($id,$batch_id){
	    $header['title']=$this->lang->line('ltr_view_certificate');
	    $data['student_certificate']=$this->db_model->select_data('*','certificate',array('student_id'=>$id),1,array('id','desc'));
	    $data['student_name'] = current($this->db_model->select_data('*','students',array('id'=>$id),1,array('id','desc')));
	    $data['batchdata']=$this->db_model->select_data('batch_name','batches',array('id'=>$batch_id),1,array('id','desc'));
		$data['certificate_details']=$this->db_model->select_data('*','certificate_setting','',1,array('id','desc'));
		$data['baseurl'] = base_url();
		$data['uid'] = $id;
		$data['batch_id'] = $batch_id;
		$this->load->view("admin/view_certificate",$data);
	}
	
	public function push_notification_android($batch_id='',$title='',$where='',$student_id=''){
		$this->load->library('FirebaseMessagingService');
		$data = array('where' => (string) $where);

		if (!empty($student_id)) {
			return $this->firebasemessagingservice->sendToStudents(
				array((int) $student_id),
				(string) $title,
				(string) $title,
				$data
			);
		}

		if (!empty($batch_id)) {
			$data['batch_id'] = (string) $batch_id;
			return $this->firebasemessagingservice->sendToBatch(
				$batch_id,
				(string) $title,
				(string) $title,
				$data
			);
		}

		return $this->firebasemessagingservice->sendToAllStudents(
			(string) $title,
			(string) $title,
			$data
		);
	}
	
	
	function doubts_class($id){
	    $header['title']=$this->lang->line('ltr_doubts_class');	
		$data['doubts_class_data'] = $this->db_model->select_data('doubt_id','student_doubts_class',array('teacher_id'=>$id),1);
		$data['id'] = $id;
		$this->load->view("common/admin_header",$header);
		$this->load->view("teacher/doubts_class",$data); 
		$this->load->view("common/admin_footer");
	}
	
	function doubts_ask($id){
	    $header['title']=$this->lang->line('ltr_student_doubts_ask');	
		$data['doubts_class_data'] = $this->db_model->select_data('doubt_id','student_doubts_class',array('student_id'=>$id),1);
		$data['id'] = $id;
		$this->load->view("common/admin_header",$header);
		$this->load->view("student/doubts_ask",$data); 
		$this->load->view("common/admin_footer");
	}
	
	function payment_history(){
	    $header['title']=$this->lang->line('ltr_payment_history');	
		// Guard: table may not exist on all installs
		$data['payment_history'] = $this->db->table_exists('student_payment_history')
		    ? $this->db_model->select_data('id','student_payment_history')
		    : array();
		
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/payment_history",$data); 
		$this->load->view("common/admin_footer");
	}
	
	function payment_settings(){
		redirect(base_url('admin/zoho-payments'));
	}
	
	function language_settings(){
		//echo $this->lang->line('hello');
	    $header['title']=$this->lang->line('ltr_language_settings');	
		$data['language_name'] = $this->general_settings('language_name');
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/language",$data); 
		$this->load->view("common/admin_footer");
		
		
	}
	function blog_reply($id){
		$header['title'] = $this->lang->line('ltr_blog_manage');
		// $data['blog_data'] = $this->db_model->select_data('*','blog_comments',array('blog_id'=>$id));
		$data['blog']=$this->db_model->select_data('*','blog',array('status'=>1,'id'=>$id));
		  $data['comments'] = $this->db_model->select_data('*','blog_comments',array('blog_id'=>$id));	
		$this->load->view('common/admin_header',$header);
		$this->load->view('admin/blog_reply',$data);
		$this->load->view('common/admin_footer');
	}
	function email_settings(){
		$data['server_type'] = $this->general_settings('server_type');
        $data['smtp_host'] = $this->general_settings('smtp_host');
        $data['smtp_port'] = $this->general_settings('smtp_port');
        $data['smtp_mail'] =$this->general_settings('smtp_mail');
        $data['smtp_pwd'] =$this->general_settings('smtp_pwd');
        $data['smtp_encryption'] = $this->general_settings('smtp_encryption');
	    $header['title']=$this->lang->line('ltr_email_settings');	
		$data['email_settings'] = $this->general_settings('language_name');
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/front/email_settings",$data); 
		$this->load->view("common/admin_footer");
		
	}

	function welcome_email_settings(){
		$header['title'] = $this->lang->line('ltr_welcome_email_settings');
		$stored_brand = $this->general_setting_value('welcome_email_brand_name', '');
		$data['welcome_email_brand_name'] = $stored_brand;
		$title_row = $this->db_model->select_data('site_title', 'site_details', '', 1, array('id', 'desc'));
		$fallback_brand = !empty($title_row[0]['site_title']) ? $title_row[0]['site_title'] : $this->common->siteTitle;
		$data['welcome_email_brand_effective'] = ($stored_brand !== '') ? $stored_brand : $fallback_brand;
		$data['welcome_email_logo'] = $this->general_setting_value('welcome_email_logo', '');
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/front/welcome_email_settings', $data);
		$this->load->view('common/admin_footer');
	}
	
	function firebase_settings(){
		$this->load->library('FirebaseCredentialManager');
		$data['firebase_status'] = $this->firebasecredentialmanager->status();
	    $header['title']=$this->lang->line('ltr_firebase_settings');	
		$this->load->view("common/admin_header",$header);
		$this->load->view("admin/front/firebase_settings",$data); 
		$this->load->view("common/admin_footer");
		
	}
	
	public function SendMail($tomail='', $subject='', $msg=''){
            $frommail =$this->general_settings('smtp_mail');
            $frompwd =$this->general_settings('smtp_pwd');
            $title = $this->db_model->select_data('site_title','site_details','',1,array('id','desc'))[0]['site_title'];

            $this->load->library('email');
            $config = array();
            $config['protocol'] = $this->general_settings('server_type');
            $config['smtp_host'] = $this->general_settings('smtp_host');
            $config['smtp_port'] = $this->general_settings('smtp_port');
            $config['smtp_user'] = $frommail;
            $config['smtp_pass'] = $frompwd;
            $config['charset'] = "utf-8";
            $config['mailtype'] = "html";
            $config['smtp_crypto'] = $this->general_settings('smtp_encryption');
            $config['newline'] = "\r\n";
            
            $this->email->initialize($config);
            
            $this->email->from($frommail, $title);
            //$ci->email->bcc('example@gmail.com');
            $this->email->to($tomail);
            $this->email->subject($subject);
            $this->email->message($msg);
            @$this->email->send();
            return true;

        }
        
        //new update 
        
        function book_manage(){
			$header['title']=$this->lang->line('ltr_book_manage');
	        $data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
	        $data['batch'] = $this->db_model->select_data('id,batch_name','batches use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
	        $data['book_data'] = $this->db_model->select_data('id','book_pdf use index (id)');
	         $data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)');
			$this->load->view("common/admin_header",$header);
			$this->load->view("admin/book_manage",$data); 
			$this->load->view("common/admin_footer");
		}
		function notes_manage(){
			$header['title']=$this->lang->line('ltr_notes_manage');
	        $data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
	        $data['batch'] = $this->db_model->select_data('id,batch_name','batches use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
	        $data['notes_data'] = $this->db_model->select_data('id','notes_pdf use index (id)');
	        $data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)');
			$this->load->view("common/admin_header",$header);
			$this->load->view("admin/notes_manage",$data); 
			$this->load->view("common/admin_footer");
		}

		
		// function file_view($type='',$id=''){
			
		// 	$header['title']=$this->lang->line('ltr_file_view');
	 //        if($type=="library"){
		// 		$book_data =$this->db_model->select_data('*','library_books',array('id'=>$id,'status'=>1),'',array('id','desc'));
		// 		if(!empty($book_data)){
		// 		$data['file_name']= base_url('/uploads/library/').$book_data[0]['file_name'];
		// 		}
		// 	}elseif($type=="book"){
		// 		$book_data = $this->db_model->select_data('*','book_pdf',array('id'=>$id,'status'=>1),'',array('id','desc'));
		// 		if(!empty($book_data)){
		// 		$data['file_name']= base_url('/uploads/book/').$book_data[0]['file_name'];
		// 		}
		// 	}elseif($type=="notes"){
		// 		$book_data= $this->db_model->select_data('*','notes_pdf',array('id'=>$id,'status'=>1),'',array('id','desc'));
		// 		if(!empty($book_data)){
		// 		$data['file_name']= base_url('/uploads/notes/').$book_data[0]['file_name'];
		// 		}
		// 	}elseif($type=="old_paper"){
		// 		$book_data= $this->db_model->select_data('*','old_paper_pdf',array('id'=>$id,'status'=>1),'',array('id','desc'));
		// 		if(!empty($book_data)){
		// 		$data['file_name']= base_url('/uploads/oldpaper/').$book_data[0]['file_name'];
		// 		}
		// 	}
			
		// 	$this->load->view("common/admin_header",$header);
		// 	$this->load->view("admin/pdf_view_file",$data); 
		// 	$this->load->view("common/admin_footer");

		// }
		function file_view($type='',$id=''){	
			
			$header['title']=$this->lang->line('ltr_file_view');
	        if($type=="library"){
				$book_data =$this->db_model->select_data('*','library_books',array('id'=>$id,'status'=>1),'',array('id','desc'));
				if(!empty($book_data)){
				$data['file_name']= base_url('/uploads/library/').$book_data[0]['file_name'];
				}
			}elseif($type=="book"){
				$book_data = $this->db_model->select_data('*','book_pdf',array('id'=>$id,'status'=>1),'',array('id','desc'));
				if(!empty($book_data)){
				$data['file_name']= base_url('/uploads/book/').$book_data[0]['file_name'];
				}
			}elseif($type=="notes"){
				$book_data= $this->db_model->select_data('*','notes_pdf',array('id'=>$id,'status'=>1),'',array('id','desc'));
				if(!empty($book_data)){
				$data['file_name']= base_url('/uploads/notes/').$book_data[0]['file_name'];
				}
			}elseif($type=="old_paper"){
				$book_data= $this->db_model->select_data('*','old_paper_pdf',array('id'=>$id,'status'=>1),'',array('id','desc'));
				if(!empty($book_data)){
				$data['file_name']= base_url('/uploads/oldpaper/').$book_data[0]['file_name'];
				}
			}else{
				$book_data =$this->db_model->select_data('*','vacancy',array('id'=>$this->uri->segment(3),'status'=>1),'',array('id','desc'));
				 //$book_data = $this->db_model->select_data('*','vacancy use index (id)',array('id'=>$id,'status'=>1),'',array('id','desc'));
// 			print_r($book_data);
// 		die();
				foreach($book_data as $vac){
					$files = json_decode($vac['files'],true);
					foreach($files as $file){
						$ext = pathinfo(base_url('uploads/vacancy/'.$file))['extension'];
						if($ext == 'jpg' || $ext == 'png' || $ext == 'jpeg'){
				// 			$html = base_url('uploads/images/'.$file);
							$html = base_url('uploads/vacancy/'.$file);
						}else if($ext == 'pdf'){
							$html = base_url('uploads/vacancy/'.$file);
						}else{
							$html = base_url('uploads/vacancy/'.$file);
						}
					}
				}
				if(!empty($book_data)){
					$data['file_name']= $html;				
				}
			}		
				
			$this->load->view("common/admin_header",$header);
			$this->load->view("admin/pdf_view_file",$data); 
			$this->load->view("common/admin_footer");

		}
		
		function old_paper(){
		    
		    $header['title']=$this->lang->line('ltr_old_paper');
	        $data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
	        $data['batch'] = $this->db_model->select_data('id,batch_name','batches use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
	        $data['notes_data'] = $this->db_model->select_data('*','old_paper_pdf use index (id)');
	        $data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)');
			$this->load->view("common/admin_header",$header);
			$this->load->view("admin/old_paper_manage",$data); 
			$this->load->view("common/admin_footer");
		}

		function manage_certificate($id){
			$header['title']=$this->lang->line('ltr_manage_certificate');
// 			$data['month'] = $month;
// 			$data['year'] = $year;
			$data['student_id'] = $id;
			$data['baseurl'] = base_url();
			$this->load->view("common/admin_header",$header);
			$this->load->view("admin/manage_certificate",$data); 
			$this->load->view("common/admin_footer");
		}
		
		function manage_revanue(){
			$header['title']=$this->lang->line('ltr_revanue');
			$data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)');
			$this->load->view("common/admin_header",$header);
			$this->load->view("admin/revenue_manage",$data); 
			$this->load->view("common/admin_footer");
		}
		function  jetsi(){
			$header['title']="Live Class Settings";
			$this->load->helper('livekit');
		    if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){
                $cond = array('admin_id'=>$this->session->userdata('uid'),'status'=>'1');
            }else{
                $cond = array('admin_id'=>$this->session->userdata('uid'),'status'=>'1');
            }
		   $data['batch'] = $this->db_model->select_data('id,batch_name','batches  use index (id)',$cond,'',array('id','desc'),'','');
			$data['teacher_data'] = $this->db_model->countAll('users',array('role'=>1,'super_admin'=>0));
			$data['live_data'] = $this->db_model->countAll('jetsi_setting',$cond);
			$data['live_provider_settings'] = nexedu_livekit_get_config($this);

			$this->load->view("common/admin_header",$header);
			$this->load->view("admin/jetsi",$data); 
			$this->load->view("common/admin_footer");
		}

		function save_live_provider_settings(){
			if ((string)$this->session->userdata('role') !== '1') {
				redirect('admin/dashboard');
				return;
			}
			$this->load->helper('livekit');
			$provider = strtolower(trim((string)$this->input->post('live_class_provider', TRUE)));
			if (!in_array($provider, array('jitsi', 'livekit'), true)) {
				$provider = 'jitsi';
			}
			$wsUrl = trim((string)$this->input->post('livekit_ws_url', TRUE));
			$apiKey = trim((string)$this->input->post('livekit_api_key', TRUE));
			$apiSecret = trim((string)$this->input->post('livekit_api_secret', FALSE));

			if ($wsUrl !== '' && !preg_match('/^wss:\/\/[^\/\s]+/i', $wsUrl)) {
				$this->session->set_flashdata('live_provider_error', 'LiveKit URL must start with wss:// (for example: wss://live.classbackupapp.in).');
				redirect('admin_profile/jetsi');
				return;
			}

			nexedu_livekit_upsert_setting($this, 'live_class_provider', $provider);
			if ($wsUrl !== '') {
				nexedu_livekit_upsert_setting($this, 'livekit_ws_url', rtrim($wsUrl, '/'));
			}
			if ($apiKey !== '') {
				nexedu_livekit_upsert_setting($this, 'livekit_api_key', $apiKey);
			}
			if ($apiSecret !== '') {
				nexedu_livekit_upsert_setting($this, 'livekit_api_secret', $apiSecret);
			}

			$cfg = nexedu_livekit_get_config($this);
			if ($provider === 'livekit' && !$cfg['isConfigured']) {
				$this->session->set_flashdata('live_provider_error', 'LiveKit was selected, but URL, API Key, or API Secret (16+ chars) is missing. Jitsi remains active until LiveKit credentials are saved.');
			} else {
				$this->session->set_flashdata('live_provider_success', 'Live class provider updated. Active provider: ' . strtoupper($cfg['effectiveProvider']) . '.');
			}
			redirect('admin_profile/jetsi');
		}
        function  manage_admin(){

			$header['title']=$this->lang->line('ltr_manager_admin');
			$data['teacher_data'] = $this->db_model->countAll('users',array('role'=>1,'super_admin'=>0));
			
			$this->load->view("common/admin_header",$header);
			if($this->session->userdata('super_admin') == 1){
			    $this->load->view("admin/admin_manage",$data); 
			}else{
			   redirect("admin/dashboard");
			}
		    $this->load->view("common/admin_footer");
		}
    
	/**
	 * Stream a class recording file stored under uploads/live_class_recordings/ (admin only).
	 */
	public function download_live_recording($id = 0)
	{
		$id = (int)$id;
		if ($id < 1 || (string)$this->session->userdata('role') !== '1') {
			show_404();
			return;
		}
		$this->load->helper('live_class_recording');
		live_class_recording_ensure_schema($this->db);
		if (!$this->db->field_exists('recording_file', 'live_class_history')) {
			show_404();
			return;
		}
		$this->db->select('live_class_history.recording_file');
		$this->db->from('live_class_history');
		$this->db->join('batches', 'batches.id = live_class_history.batch_id', 'left');
		$this->db->where('live_class_history.id', $id);
		$this->db->where('batches.admin_id', (int)$this->session->userdata('uid'));
		$row = $this->db->get()->row_array();
		if (empty($row['recording_file'])) {
			show_404();
			return;
		}
		$rel = str_replace(array('/', '\\'), '/', trim($row['recording_file']));
		if (strpos($rel, '..') !== false || strpos($rel, 'uploads/live_class_recordings/') !== 0) {
			show_404();
			return;
		}
		$full = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $rel);
		if (!is_file($full)) {
			show_404();
			return;
		}
		$name = basename($full);
		header('Content-Type: application/octet-stream');
		header('Content-Disposition: attachment; filename="' . str_replace('"', '', $name) . '"');
		header('Content-Length: ' . (string)filesize($full));
		readfile($full);
		exit;
	}

	// =====================================================================
	//  Storefront sales (orders / dashboard / deliveries / invoice)
	// =====================================================================

	function sales_dashboard()
	{
		$this->load->helper(array('storefront_v2'));
		storefront_v2_ensure_schema($this);

		$header['title'] = 'Sales dashboard';
		$today = date('Y-m-d');
		$start_30 = date('Y-m-d', strtotime('-29 days'));

		$kpi = array();
		if ($this->db->table_exists('orders')) {
			$kpi['today_count']   = (int) $this->db->query("SELECT COUNT(*) AS n FROM orders WHERE DATE(created_at)=" . $this->db->escape($today))->row('n');
			$kpi['today_revenue'] = (float) $this->db->query("SELECT COALESCE(SUM(total),0) AS s FROM orders WHERE status='paid' AND DATE(created_at)=" . $this->db->escape($today))->row('s');
			$kpi['mtd_count']     = (int) $this->db->query("SELECT COUNT(*) AS n FROM orders WHERE created_at >= " . $this->db->escape(date('Y-m-01')))->row('n');
			$kpi['mtd_revenue']   = (float) $this->db->query("SELECT COALESCE(SUM(total),0) AS s FROM orders WHERE status='paid' AND created_at >= " . $this->db->escape(date('Y-m-01')))->row('s');
			$kpi['pending_count'] = (int) $this->db->query("SELECT COUNT(*) AS n FROM orders WHERE status='pending'")->row('n');
			$kpi['paid_count']    = (int) $this->db->query("SELECT COUNT(*) AS n FROM orders WHERE status='paid'")->row('n');

			$series = $this->db->query("
				SELECT DATE(created_at) AS d,
				       COALESCE(SUM(CASE WHEN status='paid' THEN total ELSE 0 END), 0) AS revenue,
				       COUNT(*) AS orders
				FROM orders
				WHERE created_at >= " . $this->db->escape($start_30) . "
				GROUP BY DATE(created_at)
				ORDER BY DATE(created_at) ASC
			")->result_array();
			$by_date = array();
			foreach ($series as $r) {
				$by_date[$r['d']] = $r;
			}
			$labels = array(); $rev = array(); $cnt = array();
			for ($i = 0; $i < 30; $i++) {
				$d = date('Y-m-d', strtotime($start_30 . " +{$i} days"));
				$labels[] = date('d M', strtotime($d));
				$rev[]    = isset($by_date[$d]) ? (float) $by_date[$d]['revenue'] : 0;
				$cnt[]    = isset($by_date[$d]) ? (int)   $by_date[$d]['orders']  : 0;
			}
			$data['chart'] = array('labels' => $labels, 'revenue' => $rev, 'orders' => $cnt);
		} else {
			$kpi = array(
				'today_count' => 0, 'today_revenue' => 0,
				'mtd_count'   => 0, 'mtd_revenue'   => 0,
				'pending_count' => 0, 'paid_count' => 0,
			);
			$data['chart'] = array('labels' => array(), 'revenue' => array(), 'orders' => array());
		}
		$data['kpi'] = $kpi;

		$prodRange = strtolower(trim((string) $this->input->get('range', TRUE)));
		if (!in_array($prodRange, array('all', '30d', 'mtd', 'today'), true)) {
			$prodRange = 'all';
		}
		$data['product_range'] = $prodRange;
		$data['product_revenue'] = array();
		if ($this->db->table_exists('orders') && $this->db->table_exists('order_items')) {
			$whereDate = '';
			if ($prodRange === 'today') {
				$whereDate = " AND DATE(o.created_at) = " . $this->db->escape($today);
			} elseif ($prodRange === 'mtd') {
				$whereDate = " AND o.created_at >= " . $this->db->escape(date('Y-m-01'));
			} elseif ($prodRange === '30d') {
				$whereDate = " AND o.created_at >= " . $this->db->escape($start_30);
			}
			$data['product_revenue'] = $this->db->query("
				SELECT oi.course_id,
				       COALESCE(NULLIF(MAX(oi.course_name), ''), CONCAT('Product #', oi.course_id)) AS product_name,
				       COUNT(DISTINCT oi.order_id) AS orders_count,
				       COALESCE(SUM(oi.qty), 0) AS units_sold,
				       COALESCE(SUM(oi.line_total), 0) AS revenue
				FROM order_items oi
				INNER JOIN orders o ON o.id = oi.order_id
				WHERE o.status = 'paid' {$whereDate}
				GROUP BY oi.course_id
				ORDER BY revenue DESC, units_sold DESC
			")->result_array();
		}

		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/sales/dashboard', $data);
		$this->load->view('common/admin_footer');
	}

	function sales_orders()
	{
		$this->load->helper(array('storefront_v2'));
		storefront_v2_ensure_schema($this);
		$header['title'] = 'Storefront orders';
		$data = array(
			'counts' => array('total' => 0, 'pending' => 0, 'paid' => 0, 'failed' => 0, 'cancelled' => 0, 'refunded' => 0),
		);
		// Header chips so the admin can see at a glance how many orders sit
		// in each state — even if the DataTable below has trouble rendering.
		if ($this->db->table_exists('orders')) {
			$row = $this->db->query("
				SELECT
					COUNT(*) AS total,
					SUM(CASE WHEN status='pending'   THEN 1 ELSE 0 END) AS pending,
					SUM(CASE WHEN status='paid'      THEN 1 ELSE 0 END) AS paid,
					SUM(CASE WHEN status='failed'    THEN 1 ELSE 0 END) AS failed,
					SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) AS cancelled,
					SUM(CASE WHEN status='refunded'  THEN 1 ELSE 0 END) AS refunded
				FROM orders
			")->row_array();
			foreach ($data['counts'] as $k => $_v) {
				$data['counts'][$k] = (int) ($row[$k] ?? 0);
			}
		}
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/sales/orders', $data);
		$this->load->view('common/admin_footer');
	}

	function sales_deliveries()
	{
		$this->load->helper(array('storefront_v2'));
		storefront_v2_ensure_schema($this);
		$header['title'] = 'Home-delivery orders';
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/sales/deliveries');
		$this->load->view('common/admin_footer');
	}

	function sales_order_detail($order_no = null)
	{
		$this->load->helper(array('storefront_v2'));
		$this->load->model('Order_model');
		$order_no = (string) $order_no;
		$order = $this->Order_model->find_by_order_no($order_no);
		if (empty($order)) { show_404(); return; }
		$data = array(
			'order'   => $order,
			'items'   => $this->Order_model->items_for($order['id']),
			'addons'  => $this->Order_model->addons_for($order['id']),
			'shipping'=> $this->Order_model->shipping_for($order['id']),
		);
		$header['title'] = 'Order ' . $order_no;
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/sales/order_detail', $data);
		$this->load->view('common/admin_footer');
	}

	function update_order_status()
	{
		if (!$this->session->userdata('uid') || (int) $this->session->userdata('role') !== 1) {
			redirect(base_url('login'));
			return;
		}
		$this->load->helper(array('storefront_v2'));
		storefront_v2_ensure_schema($this);
		
		$this->load->model('Order_model');
		$order_id = (int) $this->input->post('order_id');
		$new_status = trim((string) $this->input->post('status'));
		
		$valid_statuses = array('pending', 'paid', 'failed', 'cancelled', 'refunded');
		if (!in_array($new_status, $valid_statuses, true)) {
			$this->session->set_flashdata('error', 'Invalid status selected.');
			redirect($_SERVER['HTTP_REFERER'] ?? base_url('admin/sales-orders'));
			return;
		}

		$order = $this->db_model->select_data('*', 'orders', array('id' => $order_id), 1);
		if (empty($order)) {
			$this->session->set_flashdata('error', 'Order not found.');
			redirect($_SERVER['HTTP_REFERER'] ?? base_url('admin/sales-orders'));
			return;
		}
		$order = $order[0];

		$old_status = (string) $order['status'];
		if ($old_status === $new_status) {
			$this->session->set_flashdata('info', 'Status is already ' . $new_status);
			redirect($_SERVER['HTTP_REFERER'] ?? base_url('admin/sales-order/' . $order['order_no']));
			return;
		}

		// Update order status
		$this->db_model->update_data_limit('orders', array(
			'status' => $new_status,
			'updated_at' => date('Y-m-d H:i:s')
		), array('id' => $order_id), 1);

		// If transitioning to 'paid', run fulfilment logic
		if ($new_status === 'paid') {
			try {
				// Mark paid in Order_model
				$this->Order_model->mark_paid($order_id, array(
					'gateway' => $order['gateway'] ?: 'manual',
					'payment_id' => $order['gateway_payment_id'] ?: ('MANUAL_' . strtoupper(uniqid())),
					'amount' => (float) $order['total'],
					'currency' => $order['currency'] ?: 'INR',
					'event' => 'admin_manual_update'
				));
				// Apply post payment
				$this->Order_model->apply_post_payment($order_id);
				$this->session->set_flashdata('success', 'Order status updated to PAID and student enrolled successfully.');
			} catch (Throwable $e) {
				log_message('error', 'Admin manual paid update failed: ' . $e->getMessage());
				$this->session->set_flashdata('error', 'Order status updated, but student enrollment failed: ' . $e->getMessage());
			}
		} else {
			$this->session->set_flashdata('success', 'Order status updated to ' . strtoupper($new_status) . ' successfully.');
		}

		redirect(base_url('admin/sales-order/' . $order['order_no']));
	}

	function sales_order_invoice($order_no = null)
	{
		$this->load->helper(array('storefront_v2', 'storefront'));
		$this->load->model('Order_model');
		$order = $this->Order_model->find_by_order_no((string) $order_no);
		if (empty($order)) { show_404(); return; }
		$items   = $this->Order_model->items_for($order['id']);
		$shipping = $this->Order_model->shipping_for($order['id']);
		$data = array(
			'order'    => $order,
			'items'    => $items,
			'shipping' => $shipping,
			'business' => array(
				'name'    => storefront_gs($this, 'storefront_invoice_business_name', !empty($this->common->siteTitle) ? $this->common->siteTitle : 'Your Institute'),
				'address' => storefront_gs($this, 'storefront_invoice_address', ''),
				'gstin'   => storefront_gs($this, 'storefront_invoice_gstin', ''),
			),
		);
		$html = $this->load->view('admin/sales/invoice_html', $data, true);
		// Try mPDF if installed; otherwise, deliver a printable HTML response.
		$mpdf_lib = APPPATH . 'third_party/mpdf/vendor/autoload.php';
		if (is_file($mpdf_lib)) {
			require_once $mpdf_lib;
			try {
				$mpdf = new \Mpdf\Mpdf(array('mode' => 'utf-8', 'format' => 'A4'));
				$mpdf->WriteHTML($html);
				$mpdf->Output('invoice-' . $order['order_no'] . '.pdf', 'I');
				return;
			} catch (Throwable $e) {
				log_message('error', 'mPDF failed: ' . $e->getMessage());
			}
		}
		header('Content-Type: text/html; charset=utf-8');
		echo $html;
	}

	// =====================================================================
	//  Blog admin (categories / tags / posts)
	// =====================================================================

	function blog_posts()
	{
		$this->load->helper(array('storefront_v2'));
		storefront_v2_ensure_schema($this);
		$header['title'] = 'Blog posts';
		$data = array(
			'categories'   => array(),
			'total_posts'  => 0,
			'pub_posts'    => 0,
			'draft_posts'  => 0,
		);
		if ($this->db->table_exists('blog_categories')) {
			$data['categories'] = $this->db->query("SELECT id, name, slug FROM blog_categories ORDER BY name ASC")->result_array();
		}
		// Show a live total in the header so the admin can tell at a glance
		// whether the DataTable matches what's actually in the DB.
		if ($this->db->table_exists('blog_posts')) {
			$row = $this->db->query("
				SELECT COUNT(*) AS total,
				       SUM(CASE WHEN status='published' THEN 1 ELSE 0 END) AS pub,
				       SUM(CASE WHEN status='draft'     THEN 1 ELSE 0 END) AS dft
				FROM blog_posts
			")->row_array();
			$data['total_posts'] = (int) ($row['total'] ?? 0);
			$data['pub_posts']   = (int) ($row['pub']   ?? 0);
			$data['draft_posts'] = (int) ($row['dft']   ?? 0);
		}
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/blog/posts', $data);
		$this->load->view('common/admin_footer');
	}

	function blog_edit($id = 0)
	{
		$this->load->helper(array('storefront_v2'));
		storefront_v2_ensure_schema($this);
		$header['title'] = ((int) $id > 0) ? 'Edit blog post' : 'New blog post';
		$data = array('post' => null, 'tags' => array(), 'categories' => array());
		if ($this->db->table_exists('blog_categories')) {
			$data['categories'] = $this->db->query("SELECT id, name FROM blog_categories WHERE status=1 ORDER BY name ASC")->result_array();
		}
		if ((int) $id > 0 && $this->db->table_exists('blog_posts')) {
			$row = $this->db->query("SELECT * FROM blog_posts WHERE id = " . (int) $id)->row_array();
			$tags = array();
			if ($this->db->table_exists('blog_post_tags')) {
				$tags = $this->db->query("
					SELECT t.id, t.name FROM blog_post_tags pt
					INNER JOIN blog_tags t ON t.id = pt.tag_id
					WHERE pt.post_id = " . (int) $id)->result_array();
			}
			$data['post'] = $row;
			$data['tags'] = $tags;
		}
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/blog/edit', $data);
		$this->load->view('common/admin_footer');
	}

	function blog_categories()
	{
		$this->load->helper(array('storefront_v2'));
		storefront_v2_ensure_schema($this);
		$header['title'] = 'Blog categories';
		$data['rows'] = array();
		if ($this->db->table_exists('blog_categories')) {
			$data['rows'] = $this->db->query("SELECT * FROM blog_categories ORDER BY name ASC")->result_array();
		}
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/blog/categories', $data);
		$this->load->view('common/admin_footer');
	}

	// =====================================================================
	//  Zoho Payments — dedicated credentials page (Public storefront checkout)
	// =====================================================================

	/**
	 * /admin/zoho-payments
	 *
	 * One-stop page for the Zoho Pay (hosted checkout) credentials used by
	 * the public storefront. Same `general_settings` keys the legacy
	 * Settings → Payment Settings screen uses, so the existing Zoho_payments
	 * library and webhook controller pick up the changes automatically.
	 */
	function zoho_payments() {
		if (!$this->session->userdata('uid') || (int) $this->session->userdata('role') !== 1) {
			redirect(base_url('login'));
			return;
		}
		$this->load->helper(array('storefront', 'storefront_v2'));
		storefront_v2_ensure_schema($this);
		$keys = array(
			'storefront_payment_gateway',
			'razorpay_key_id',
			'razorpay_secret_key',
			'zoho_account_id',
			'zoho_client_id',
			'zoho_client_secret',
			'zoho_refresh_token',
			'zoho_accounts_domain',
			'zoho_payments_host',
			'zoho_api_domain',
			'zoho_payments_webhook_secret',
			'zoho_signing_key',
			'zoho_api_key',
		);
		$values = array();
		foreach ($keys as $k) {
			$values[$k] = (string) storefront_gs($this, $k, '');
		}
		// Sensible defaults for the dropdown / placeholders.
		if ($values['storefront_payment_gateway'] === '') $values['storefront_payment_gateway'] = 'razorpay';
		if ($values['zoho_accounts_domain'] === '')        $values['zoho_accounts_domain']        = 'https://accounts.zoho.in';
		if ($values['zoho_payments_host'] === '')          $values['zoho_payments_host']          = 'https://payments.zoho.in';
		if ($values['zoho_api_domain'] === '')             $values['zoho_api_domain']             = 'https://payments.zoho.in';

		$data = array(
			'values'      => $values,
			'webhook_url' => rtrim(base_url(), '/') . '/api/v1/zoho/webhook',
		);
		$header['title'] = 'Payments';
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/zoho_payments/index', $data);
		$this->load->view('common/admin_footer');
	}

	// =====================================================================
	//  Coupons — promotional discount codes for the storefront checkout
	// =====================================================================

	function coupons() {
		// ----------------------------------------------------------------
		// DIAGNOSTIC FAST-PATH: visit /admin/coupons?diag=1 to get a plain
		// text dump of what the server can/can't do, completely bypassing
		// the admin layout. Surfaces fatal errors that would otherwise
		// 500 the whole page.
		// ----------------------------------------------------------------
		if ($this->input->get('diag') === '1') {
			$this->_coupons_diag();
			return;
		}

		if (!$this->session->userdata('uid') || (int) $this->session->userdata('role') !== 1) {
			redirect(base_url('login'));
			return;
		}

		// Load helpers safely — a missing helper file used to fatal here
		// before any of our try/catch could see it.
		try { $this->load->helper(array('storefront', 'storefront_v2', 'website_builder')); }
		catch (Throwable $e) { log_message('error', '[admin/coupons] helper load: ' . $e->getMessage()); }
		catch (Exception $e) { log_message('error', '[admin/coupons] helper load: ' . $e->getMessage()); }

		// Make the page bulletproof: a single bad ALTER or SELECT on a legacy
		// `coupons` table used to white-screen the whole tab. Surface real
		// errors here so the admin can see what actually went wrong.
		$schema_error = '';
		$db_debug_was = (bool) $this->db->db_debug;
		$this->db->db_debug = FALSE;
		// Tell hCDN / proxies never to cache this admin response, including
		// any 5xx that might leak through during a deploy window.
		header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
		try {
			if (function_exists('storefront_v2_ensure_schema')) {
				storefront_v2_ensure_schema($this);
			}
			// Belt-and-braces: even if ensure_schema short-circuited, run the
			// targeted coupons upgrader so old installs (type ENUM('flat',...),
			// missing description/max_per_user, etc.) get healed in-place.
			if (function_exists('storefront_v2_upgrade_coupons_schema')) {
				storefront_v2_upgrade_coupons_schema($this->db);
			} else {
				// Inline fallback for installs whose helper file is stale.
				$this->_coupons_inline_upgrade();
			}
		} catch (Throwable $e) {
			$schema_error = 'Schema heal failed: ' . $e->getMessage();
			log_message('error', '[admin/coupons] ' . $schema_error);
		} catch (Exception $e) {
			$schema_error = 'Schema heal failed: ' . $e->getMessage();
			log_message('error', '[admin/coupons] ' . $schema_error);
		}

		$rows = array();
		$rows_error = '';
		try {
			if (!$this->db->table_exists('coupons')) {
				$rows_error = 'The `coupons` table is missing. Schema heal will create it on the next page load.';
			} else {
				// Defensive SELECT — if the legacy schema is missing some columns
				// the view depends on, project explicit defaults so PHP notices
				// don't blank the page.
				$q = $this->db->query("
					SELECT
						`id`,
						`code`,
						COALESCE(`type`, 'percent')          AS `type`,
						COALESCE(`value`, 0)                 AS `value`,
						COALESCE(`max_discount`, 0)          AS `max_discount`,
						COALESCE(`min_subtotal`, 0)          AS `min_subtotal`,
						COALESCE(`max_redemptions`, 0)       AS `max_redemptions`,
						COALESCE(`max_per_user`, 0)          AS `max_per_user`,
						COALESCE(`redeemed_count`, 0)        AS `redeemed_count`,
						`valid_from`,
						`valid_to`,
						COALESCE(`status`, 0)                AS `status`,
						COALESCE(`description`, '')          AS `description`
					FROM `coupons`
					ORDER BY `status` DESC, `id` DESC
				");
				$rows = $q ? $q->result_array() : array();
			}
		} catch (Throwable $e) {
			$rows_error = 'Could not load coupons: ' . $e->getMessage();
			log_message('error', '[admin/coupons] ' . $rows_error);
		} catch (Exception $e) {
			$rows_error = 'Could not load coupons: ' . $e->getMessage();
			log_message('error', '[admin/coupons] ' . $rows_error);
		}

		// Decorate each row with up-to-date redemption counts.
		if (!empty($rows) && $this->db->table_exists('coupon_redemptions')) {
			try {
				$ids = array();
				foreach ($rows as $r) $ids[] = (int) $r['id'];
				$counts = array();
				$q = $this->db->query("SELECT `coupon_id`, COUNT(*) AS c FROM `coupon_redemptions` WHERE `coupon_id` IN (" . implode(',', $ids) . ") GROUP BY `coupon_id`")->result_array();
				foreach ($q as $c) $counts[(int) $c['coupon_id']] = (int) $c['c'];
				foreach ($rows as &$r) {
					$r['actual_uses'] = isset($counts[(int) $r['id']]) ? (int) $counts[(int) $r['id']] : 0;
				}
				unset($r);
			} catch (Throwable $e) {
				log_message('error', '[admin/coupons] redemption count failed: ' . $e->getMessage());
			} catch (Exception $e) {
				log_message('error', '[admin/coupons] redemption count failed: ' . $e->getMessage());
			}
		}
		$this->db->db_debug = $db_debug_was;

		$data = array(
			'rows'         => $rows,
			'currency'     => (string) storefront_gs($this, 'storefront_currency', 'INR'),
			'schema_error' => $schema_error,
			'rows_error'   => $rows_error,
		);
		$header['title'] = 'Coupons';
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/coupons/index', $data);
		$this->load->view('common/admin_footer');
	}

	/**
	 * Plain-text diagnostic dump for /admin/coupons?diag=1. Used to find out
	 * exactly which sub-step is failing on installs that report HTTP 500 with
	 * no other context (Hostinger swallows the error log unless you grant
	 * SSH access). Bypasses all admin chrome so even a fatal layout view
	 * cannot mask the answer.
	 */
	private function _coupons_diag()
	{
		// Do NOT redirect on auth failure — we want the diagnostic to be
		// usable when the session is broken too. We just refuse to dump
		// anything sensitive.
		header('Content-Type: text/plain; charset=utf-8');
		header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
		echo "=== /admin/coupons diagnostic ===\n";
		echo "PHP version              : " . PHP_VERSION . "\n";
		echo "CodeIgniter version      : " . (defined('CI_VERSION') ? CI_VERSION : 'unknown') . "\n";
		echo "Throwable available      : " . (interface_exists('Throwable') ? 'yes' : 'NO') . "\n";
		echo "Session uid              : " . (string) $this->session->userdata('uid') . "\n";
		echo "Session role             : " . (string) $this->session->userdata('role') . "\n";
		echo "DB connected             : " . ($this->db && $this->db->conn_id ? 'yes' : 'NO') . "\n";
		echo "DB debug flag            : " . (!empty($this->db->db_debug) ? 'TRUE (will halt on errors)' : 'FALSE') . "\n";
		echo "Helper storefront        : " . (function_exists('storefront_gs') ? 'loaded' : 'NOT loaded') . "\n";
		echo "Helper storefront_v2     : " . (function_exists('storefront_v2_ensure_schema') ? 'loaded' : 'NOT loaded') . "\n";
		echo "Coupons schema upgrader  : " . (function_exists('storefront_v2_upgrade_coupons_schema') ? 'available' : 'MISSING (will use inline fallback)') . "\n";
		echo "coupons table exists     : " . ($this->db->table_exists('coupons') ? 'yes' : 'NO') . "\n";
		if ($this->db->table_exists('coupons')) {
			echo "coupons columns          : " . implode(', ', (array) $this->db->list_fields('coupons')) . "\n";
		}
		echo "redemptions table exists : " . ($this->db->table_exists('coupon_redemptions') ? 'yes' : 'no') . "\n";

		echo "\n--- Trying inline schema heal -----------------------------\n";
		$this->db->db_debug = FALSE;
		try {
			$this->load->helper(array('storefront', 'storefront_v2'));
			$this->_coupons_inline_upgrade();
			echo "OK — inline upgrade ran without throwing.\n";
		} catch (Throwable $e) {
			echo "FAILED: " . $e->getMessage() . "\n";
		} catch (Exception $e) {
			echo "FAILED: " . $e->getMessage() . "\n";
		}

		echo "\n--- Trying defensive SELECT -------------------------------\n";
		try {
			$q = $this->db->query("SELECT COUNT(*) AS n FROM `coupons`");
			$row = $q ? $q->row_array() : null;
			echo "OK — " . (int) ($row['n'] ?? 0) . " coupon row(s) in the table.\n";
			$q2 = $this->db->query("SELECT `id`, `code`, COALESCE(`type`,'percent') AS type FROM `coupons` LIMIT 3");
			$rows = $q2 ? $q2->result_array() : array();
			foreach ($rows as $r) {
				echo "  - #" . (int) $r['id'] . " " . (string) $r['code'] . " (" . (string) $r['type'] . ")\n";
			}
		} catch (Throwable $e) {
			echo "FAILED: " . $e->getMessage() . "\n";
		} catch (Exception $e) {
			echo "FAILED: " . $e->getMessage() . "\n";
		}
		echo "\n=== end diagnostic ===\n";
	}

	/**
	 * Inline coupons-table healer used when storefront_v2_helper.php on the
	 * server is older than the controller and lacks the dedicated upgrader.
	 * Adds any missing v2 columns and normalises the legacy `type` ENUM.
	 */
	private function _coupons_inline_upgrade() {
		if (!$this->db->table_exists('coupons')) {
			$this->db->query("CREATE TABLE IF NOT EXISTS `coupons` (
				`id`              INT(11) NOT NULL AUTO_INCREMENT,
				`code`            VARCHAR(40) NOT NULL,
				`description`     VARCHAR(200) NULL,
				`type`            ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
				`value`           DECIMAL(10,2) NOT NULL DEFAULT 0,
				`max_discount`    DECIMAL(10,2) NOT NULL DEFAULT 0,
				`min_subtotal`    DECIMAL(10,2) NOT NULL DEFAULT 0,
				`max_redemptions` INT(11) NOT NULL DEFAULT 0,
				`max_per_user`    INT(11) NOT NULL DEFAULT 0,
				`redeemed_count`  INT(11) NOT NULL DEFAULT 0,
				`valid_from`      DATE NULL,
				`valid_to`        DATE NULL,
				`status`          TINYINT(1) NOT NULL DEFAULT 1,
				`created_at`      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
				`updated_at`      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (`id`),
				UNIQUE KEY `uniq_code` (`code`),
				KEY `idx_status` (`status`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8");
			return;
		}
		$adds = array(
			'description'     => "ADD COLUMN `description` VARCHAR(200) NULL",
			'value'           => "ADD COLUMN `value` DECIMAL(10,2) NOT NULL DEFAULT 0",
			'max_discount'    => "ADD COLUMN `max_discount` DECIMAL(10,2) NOT NULL DEFAULT 0",
			'min_subtotal'    => "ADD COLUMN `min_subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0",
			'max_redemptions' => "ADD COLUMN `max_redemptions` INT(11) NOT NULL DEFAULT 0",
			'max_per_user'    => "ADD COLUMN `max_per_user` INT(11) NOT NULL DEFAULT 0",
			'redeemed_count'  => "ADD COLUMN `redeemed_count` INT(11) NOT NULL DEFAULT 0",
			'valid_from'      => "ADD COLUMN `valid_from` DATE NULL",
			'valid_to'        => "ADD COLUMN `valid_to` DATE NULL",
			'status'          => "ADD COLUMN `status` TINYINT(1) NOT NULL DEFAULT 1",
			'created_at'      => "ADD COLUMN `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP",
			'updated_at'      => "ADD COLUMN `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
		);
		foreach ($adds as $col => $fragment) {
			$fields = array_flip($this->db->list_fields('coupons'));
			if (!isset($fields[$col])) {
				$this->db->query('ALTER TABLE `coupons` ' . $fragment);
			}
		}
		$fields = array_flip($this->db->list_fields('coupons'));
		if (!isset($fields['type'])) {
			$this->db->query("ALTER TABLE `coupons` ADD COLUMN `type` ENUM('percent','fixed') NOT NULL DEFAULT 'percent'");
		} else {
			$this->db->query("ALTER TABLE `coupons` MODIFY `type` VARCHAR(32) NOT NULL DEFAULT 'percent'");
			$this->db->query("UPDATE `coupons` SET `type` = 'fixed' WHERE LOWER(TRIM(`type`)) IN ('flat','amount','rupee','inr','rs','fixed_amount')");
			$this->db->query("UPDATE `coupons` SET `type` = 'percent' WHERE `type` NOT IN ('percent','fixed') OR `type` IS NULL OR TRIM(`type`) = ''");
			$this->db->query("ALTER TABLE `coupons` MODIFY `type` ENUM('percent','fixed') NOT NULL DEFAULT 'percent'");
		}
	}

	// =====================================================================
	//  Marketing — ad-network pixels, analytics tags, product feed switches
	// =====================================================================

	/**
	 * /admin/marketing
	 *
	 * One page for every external marketing tag the storefront needs.
	 * Every value lives in `general_settings` keyed by `marketing_*` and is
	 * fetched by the public Next.js site through /api/v1/site/settings, so
	 * changes go live instantly without redeploying the frontend.
	 */
	function marketing() {
		if (!$this->session->userdata('uid') || (int) $this->session->userdata('role') !== 1) {
			redirect(base_url('login'));
			return;
		}
		$this->load->helper(array('storefront', 'storefront_v2'));
		storefront_v2_ensure_schema($this);

		$keys = array(
			// Google
			'marketing_ga4_measurement_id',
			'marketing_gtm_container_id',
			'marketing_google_ads_id',
			'marketing_google_ads_purchase_label',
			'marketing_google_merchant_id',
			'marketing_google_remarketing_enabled',
			// Meta / Facebook
			'marketing_meta_pixel_id',
			'marketing_meta_capi_token',
			'marketing_meta_test_event_code',
			'marketing_meta_catalog_id',
			// Other networks
			'marketing_tiktok_pixel_id',
			'marketing_linkedin_partner_id',
			'marketing_snap_pixel_id',
			'marketing_pinterest_tag_id',
			'marketing_twitter_pixel_id',
			'marketing_hotjar_id',
			'marketing_clarity_id',
			// Free-form
			'marketing_custom_head_html',
			'marketing_custom_body_html',
			// Master switch
			'marketing_tracking_enabled',
		);

		$this->load->helper('website_builder');
		$values = array();
		foreach ($keys as $k) {
			$values[$k] = (string) wb_get($k, '');
		}
		if ($values['marketing_tracking_enabled'] === '') $values['marketing_tracking_enabled'] = '1';
		if ($values['marketing_google_remarketing_enabled'] === '') $values['marketing_google_remarketing_enabled'] = '1';

		$data = array(
			'values'      => $values,
			'product_feed_url' => rtrim(base_url(), '/') . '/api/v1/marketing/product-feed',
		);
		$header['title'] = 'Marketing & Pixels';
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/marketing/index', $data);
		$this->load->view('common/admin_footer');
	}

	// =====================================================================
	//  Home Gallery — admin-curated image rows for the storefront home page
	// =====================================================================

	/**
	 * /admin/home-gallery
	 *
	 * Three galleries on one page:
	 *   - Featured     (16:9 thumbnails, YouTube-style)
	 *   - Gallery      (4:5 class/student/event photos)
	 *   - Achievers    (4:5 student/result cards)
	 *
	 * Storage lives in `home_gallery_items` (created by storefront_v2_ensure_schema)
	 * and uploads land in /uploads/home_gallery/<key>/.
	 */
	function home_gallery() {
		if (!$this->session->userdata('uid') || (int) $this->session->userdata('role') !== 1) {
			redirect(base_url('login'));
			return;
		}
		$this->load->helper(array('home_gallery', 'storefront_v2'));
		storefront_v2_ensure_schema($this);
		$data = array(
			'galleries' => home_gallery_keys(),
			'items'     => array(
				'hero'         => home_gallery_items('hero'),
				'featured'     => home_gallery_items('featured'),
				'achievements' => home_gallery_items('achievements'),
				'achievers'    => home_gallery_items('achievers'),
			),
		);
		$header['title'] = 'Home Gallery';
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/home_gallery/index', $data);
		$this->load->view('common/admin_footer');
	}

	// =====================================================================
	//  Website Builder — white-label storefront theme manager
	// =====================================================================

	function website_builder()
	{
		$this->load->helper(array('website_builder', 'storefront'));
		$header['title'] = 'Website Builder';
		$data = array(
			'groups' => wb_grouped_fields(),
			'rebuild_token' => storefront_gs($this, 'storefront_rebuild_token', ''),
			'site_Details' => $this->db_model->select_data('*','site_details',array('id'=>'1'),1),
		);
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/website_builder/index', $data);
		$this->load->view('common/admin_footer');
	}

	/** Admin inbox for enquiries submitted from the public website. */
	function website_enquiries()
	{
		if (!$this->session->userdata('uid') || (int) $this->session->userdata('role') !== 1) {
			redirect(base_url('login'));
			return;
		}
		$this->db->query("CREATE TABLE IF NOT EXISTS `website_enquiries` (
			`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			`name` VARCHAR(120) NOT NULL,
			`email` VARCHAR(190) NOT NULL,
			`phone` VARCHAR(40) NOT NULL,
			`message` TEXT NOT NULL,
			`ip_hash` CHAR(64) NOT NULL,
			`created_at` DATETIME NOT NULL,
			PRIMARY KEY (`id`), KEY `idx_enquiry_created` (`created_at`), KEY `idx_enquiry_ip` (`ip_hash`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		$data = array(
			'enquiries' => $this->db->order_by('created_at', 'DESC')->limit(500)->get('website_enquiries')->result_array(),
		);
		$header['title'] = 'Website Enquiries';
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/website_enquiries/index', $data);
		$this->load->view('common/admin_footer');
	}

	/**
	 * Admin → Super Profile — visual editor for the public /super-profile page.
	 * Values are the same `wb_*` keys as Website Builder → Super Profile.
	 */
	function super_profile()
	{
		$this->load->helper('website_builder');
		$header['title'] = 'Super Profile';
		$data = array(
			'enabled'            => (string) wb_get('super_profile_enabled', '0') === '1',
			'show_in_nav'        => (string) wb_get('super_profile_show_in_nav', '1') === '1',
			'nav_label'          => wb_get('super_profile_nav_label', 'Super Profile'),
			'page_title'         => wb_get('super_profile_page_title', ''),
			'layout'             => wb_get('super_profile_layout', 'hub'),
			'handle'             => wb_get('super_profile_handle', ''),
			'bio_line'           => wb_get('super_profile_bio_line', ''),
			'footer_badge'       => wb_get('super_profile_footer_badge', ''),
			'theme_default'      => wb_get('super_profile_theme_default', 'dark'),
			'allow_light_mode'   => (string) wb_get('super_profile_allow_light_mode', '1') === '1',
			'metrics'            => wb_super_profile_sanitize_metrics(wb_get_json('super_profile_metrics_json', array())),
			'feature'            => wb_super_profile_sanitize_feature(wb_get_json('super_profile_feature_json', array())),
			'hero_title'         => wb_get('super_profile_hero_title', 'Important links'),
			'hero_subtitle'      => wb_get('super_profile_hero_subtitle', ''),
			'footer_note'        => wb_get('super_profile_footer_note', ''),
			'hero_image_rel'     => wb_get('super_profile_hero_image', ''),
			'hero_image_url'     => wb_image_abs_url(wb_get('super_profile_hero_image', '')),
			'links'              => wb_super_profile_sanitize_links(wb_get_json('super_profile_links_json', array())),
			'links_json_pretty'  => json_encode(
				wb_super_profile_sanitize_links(wb_get_json('super_profile_links_json', array())),
				JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			),
		);
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/super_profile', $data);
		$this->load->view('common/admin_footer');
	}

	/**
	 * GET /admin/storefront/trigger_rebuild?token=...
	 *
	 * Flips a "rebuild needed" flag in general_settings so the deploy
	 * machine / cron picks it up on the next pass and runs build-and-upload.ps1.
	 */
	function storefront_trigger_rebuild()
	{
		$expected = '';
		$row = $this->db_model->select_data('velue_text', 'general_settings', array('key_text' => 'storefront_rebuild_token'), 1);
		if (!empty($row)) $expected = trim((string) $row[0]['velue_text']);
		$got = trim((string) $this->input->get('token'));

		if ($expected === '' || $got === '' || !hash_equals($expected, $got)) {
			show_error('forbidden', 403);
			return;
		}

		$payload = array(
			'requested_at' => date('c'),
			'reason'       => (string) ($this->input->get('reason') ?: 'manual'),
			'status'       => 'queued',
		);
		$existing = $this->db_model->select_data('id', 'general_settings', array('key_text' => 'storefront_rebuild_queue'), 1);
		if (!empty($existing)) {
			$this->db->where('key_text', 'storefront_rebuild_queue')->update('general_settings', array('velue_text' => json_encode($payload)));
		} else {
			$this->db->insert('general_settings', array('key_text' => 'storefront_rebuild_queue', 'velue_text' => json_encode($payload)));
		}
		header('Content-Type: application/json');
		echo json_encode(array('ok' => true, 'queued_at' => $payload['requested_at']));
	}

	function blog_tags()
	{
		$this->load->helper(array('storefront_v2'));
		storefront_v2_ensure_schema($this);
		$header['title'] = 'Blog tags';
		$data['rows'] = array();
		if ($this->db->table_exists('blog_tags')) {
			$data['rows'] = $this->db->query("SELECT * FROM blog_tags ORDER BY name ASC")->result_array();
		}
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/blog/tags', $data);
		$this->load->view('common/admin_footer');
	}

	// =====================================================================
	//  Free Library — public storefront's "Free Books / E-Library" manager
	//  Three-level CRUD: courses → sections (semesters) → resources (links)
	// =====================================================================

	function library_courses()
	{
		$this->load->helper('library');
		library_ensure_schema($this);
		$header['title'] = 'E - Library';
		$data = array();
		$data['rows'] = $this->db->query("
			SELECT c.*,
			       (SELECT COUNT(*) FROM library_sections  s WHERE s.course_id = c.id) AS section_count,
			       (SELECT COUNT(*) FROM library_resources r
			          INNER JOIN library_sections s2 ON s2.id = r.section_id
			          WHERE s2.course_id = c.id) AS resource_count
			FROM library_courses c
			ORDER BY c.sort_order ASC, c.name ASC
		")->result_array();
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/library/courses', $data);
		$this->load->view('common/admin_footer');
	}

	function library_course_edit($id = 0)
	{
		$this->load->helper('library');
		library_ensure_schema($this);
		$id = (int) $id;
		$course = null;
		if ($id > 0) {
			$course = library_get_course_tree($this, $id, false);
		}
		$header['title'] = $id > 0 ? ('Edit course · ' . ($course['name'] ?? '')) : 'New library course';
		$data = array('course' => $course);
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/library/edit', $data);
		$this->load->view('common/admin_footer');
	}

	/** Paid PDF catalogue. Files themselves stay outside FCPATH and are never public URLs. */
	function soft_copy_products()
	{
		$this->load->helper('website_builder');
		if (wb_storefront_mode() !== 'commerce') {
			show_error('Soft Copy Selling is available only when Website Builder is set to Course Selling.', 403);
			return;
		}
		$header['title'] = 'Soft Copy Products';
                $has_taxonomy = $this->db->table_exists('soft_copy_products')
                        && $this->db->field_exists('cat_id', 'soft_copy_products')
                        && $this->db->field_exists('sub_cat_id', 'soft_copy_products');
                if ($has_taxonomy) {
                        $data['rows'] = $this->db->query("SELECT p.id,p.title,p.slug,p.description,p.category,p.cat_id,p.sub_cat_id,p.cover_image,p.price,p.currency,p.status,p.original_name,p.size_bytes,p.external_url,p.created_at,c.name AS category_name,s.name AS subcategory_name FROM soft_copy_products p LEFT JOIN batch_category c ON c.id=p.cat_id LEFT JOIN batch_subcategory s ON s.id=p.sub_cat_id WHERE p.deleted_at IS NULL ORDER BY p.id DESC")->result_array();
                } else {
                        $data['rows'] = $this->db->table_exists('soft_copy_products')
                                ? $this->db->query("SELECT id,title,slug,description,category,NULL AS cat_id,NULL AS sub_cat_id,cover_image,price,currency,status,original_name,size_bytes,external_url,created_at,NULL AS category_name,NULL AS subcategory_name FROM soft_copy_products WHERE deleted_at IS NULL ORDER BY id DESC")->result_array()
                                : array();
                }
                $data['categories'] = $this->db->select('id,name')->from('batch_category')->where('status', 1)->order_by('name', 'ASC')->get()->result_array();
                $data['subcategories'] = $this->db->select('id,name,cat_id')->from('batch_subcategory')->where('status', 1)->order_by('name', 'ASC')->get()->result_array();
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/soft_copy/products', $data);
		$this->load->view('common/admin_footer');
	}

	/** Admin -> General Settings -> Auto-Enroll Batch on Registration. */
	function default_batch_settings()
	{
		if ((int) $this->session->userdata('role') !== 1) {
			redirect('admin/dashboard');
			return;
		}
		$this->load->helper('default_batch');
		$admin_id = (int) $this->session->userdata('uid');
		$current_batch_id = nex_default_register_batch_id($this);

		$batchesQ = $this->db->select('id, batch_name, batch_type, batch_price, status')
			->from('batches')
			->where('status', 1)
			->order_by('batch_type', 'ASC')
			->order_by('id', 'ASC')
			->get();
		$batches = $batchesQ ? $batchesQ->result_array() : array();

		$countsQ = $this->db->query('SELECT batch_id, COUNT(DISTINCT student_id) AS c FROM sudent_batchs GROUP BY batch_id');
		$enrolled_counts = array();
		if ($countsQ) {
			foreach ($countsQ->result_array() as $cr) {
				$enrolled_counts[(int) $cr['batch_id']] = (int) $cr['c'];
			}
		}

		$total_students = (int) $this->db->count_all_results('students');
		$already_enrolled = ($current_batch_id > 0 && isset($enrolled_counts[$current_batch_id])) ? (int) $enrolled_counts[$current_batch_id] : 0;

		$header['title'] = 'Auto-Enroll Batch';
		$data = array(
			'current_batch_id' => $current_batch_id,
			'batches'          => $batches,
			'enrolled_counts'  => $enrolled_counts,
			'total_students'   => $total_students,
			'already_enrolled' => $already_enrolled,
		);
		$this->load->view('common/admin_header', $header);
		$this->load->view('admin/front/default_batch_settings', $data);
		$this->load->view('common/admin_footer');
	}

	function save_default_batch_settings()
	{
		if ((int) $this->session->userdata('role') !== 1) {
			show_error('Unauthorized', 403);
			return;
		}
		$bid = max(0, (int) $this->input->post('default_register_batch_id'));
		if ($bid > 0) {
			$exists = $this->db->select('id')->from('batches')->where('id', $bid)->where('status', 1)->limit(1)->get();
			if (!$exists || $exists->num_rows() === 0) {
				$this->session->set_flashdata('db_err', 'Selected batch does not exist or is inactive.');
				redirect('admin/default-batch-settings');
				return;
			}
		}
		$row = $this->db->select('id')->from('general_settings')->where('key_text', 'default_register_batch_id')->limit(1)->get();
		if ($row && $row->num_rows() > 0) {
			$this->db->where('key_text', 'default_register_batch_id')->update('general_settings', array('velue_text' => (string) $bid));
		} else {
			$this->db->insert('general_settings', array('key_text' => 'default_register_batch_id', 'velue_text' => (string) $bid));
		}
		$this->session->set_flashdata('db_msg', $bid > 0 ? 'Auto-enroll batch saved (Batch #' . $bid . '). New registrations will be added automatically.' : 'Auto-enroll batch disabled.');
		redirect('admin/default-batch-settings');
	}

	function backfill_default_batch()
	{
		if ((int) $this->session->userdata('role') !== 1) {
			show_error('Unauthorized', 403);
			return;
		}
		$this->load->helper('default_batch');
		$bid = (int) $this->input->post('batch_id');
		if ($bid <= 0) {
			$bid = nex_default_register_batch_id($this);
		}
		if ($bid <= 0) {
			$this->session->set_flashdata('db_err', 'Please select and save a batch first.');
			redirect('admin/default-batch-settings');
			return;
		}
		$res = nex_backfill_students_to_batch($this, $bid, 0);
		$this->session->set_flashdata('db_msg', 'Done! Added ' . (int) $res['added'] . ' missing student(s) out of ' . (int) $res['total'] . ' total students into Batch #' . $bid . '.');
		redirect('admin/default-batch-settings');
	}
    
	
}
