<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Student_profile extends CI_Controller { 

	function __construct(){
		parent::__construct();		
		$this->load->model('Device_model');
		$role = $this->session->userdata('role');
		if(!empty($role)){
	        if($role=='1'){
	            redirect(base_url('admin/dashboard')); 
	        }else if($role==3){
	            redirect(base_url('teacher/dashboard')); 
	      
	        }
	        
	    }else{          
	       
	        redirect(base_url('login'));
	    }
	      
        $uid = $this->session->userdata('uid');
        $sessionBrewers = $this->session->userdata('brewers_check');
	    $studentData = $this->db_model->select_data('brewers_check, status','students  use index (id)',array('id'=>$uid),'1',array('id','desc'));
		if(!empty($studentData)){
		   $webValid = !empty($sessionBrewers) && method_exists($this->Device_model, 'validate_student_token')
		       ? $this->Device_model->validate_student_token((int)$uid, (string)$sessionBrewers, 1, '', (string)$studentData[0]['brewers_check'])
		       : (!empty($sessionBrewers) && ($studentData[0]['brewers_check'] == $sessionBrewers));
	   	   if(($studentData[0]['status'] !=1) || !$webValid){
        		if($this->session->all_userdata()){
	        		$this->Device_model->logout_device($uid, null, 1);
	        		$remaining = $this->Device_model->get_active_device_count($uid);
	        		$this->db_model->update_data_limit('students use index (id)',array('login_status'=>($remaining > 0 ? 1 : 0)),array('id'=>$uid),1);
                    $this->session->sess_destroy();
        			redirect(base_url('login'));
        		}
    	   }
		}
		$this->load->helper('language');
		$this->lang->load('english_lang', 'english');
	}
    
	function general_settings($key_text=''){
        $data = $this->db_model->select_data('*','general_settings',array('key_text'=>$key_text),1);
        return $data[0]['velue_text'];
    }

	private function get_student_batch_ids($student_id = 0){
		$student_id = (int)$student_id;
		if($student_id <= 0){
			$student_id = (int)$this->session->userdata('uid');
		}
		$rows = $this->db_model->select_data('batch_id','sudent_batchs',array('student_id'=>$student_id));
		$batch_ids = array();
		if(!empty($rows)){
			foreach($rows as $row){
				$batch_ids[] = (int)$row['batch_id'];
			}
		}
		if(empty($batch_ids) && !empty($this->session->userdata('batch_id'))){
			$batch_ids[] = (int)$this->session->userdata('batch_id');
		}
		$batch_ids = array_values(array_unique(array_filter($batch_ids)));
		return $batch_ids;
	}

	public function index()
	{
		$this->check_batch();
        $header['title'] = $this->lang->line('ltr_dashboard');
        $admin_id = $this->session->userdata('admin_id');
		$uid = $this->session->userdata('uid');
		$batch_id = $this->session->userdata('batch_id');
		$batch_id_like = '"'.$this->session->userdata('batch_id').'"';
		$data['batch_details'] = $this->db_model->custom_slect_query("SELECT sudent_batchs.student_id,batches.*  FROM `sudent_batchs` JOIN `batches` ON `batches`.`id`=`sudent_batchs`.`batch_id` WHERE `sudent_batchs`.`student_id` = '".$uid."' ");

        // Record daily login attendance for all enrolled batches
        if ((int)$uid > 0) {
            $this->load->helper('course_progress');
            course_progress_ensure_schema($this->db);
            $enrolled = $this->db_model->select_data('batch_id', 'sudent_batchs', array('student_id' => $uid));
            $bids = array();
            if (!empty($enrolled)) {
                foreach ($enrolled as $eb) { $bids[] = (int)$eb['batch_id']; }
            }
            if ((int)$batch_id > 0 && !in_array((int)$batch_id, $bids, true)) {
                $bids[] = (int)$batch_id;
            }
            course_progress_record_daily_attendance($this->db, $uid, $bids, 'web');
        }
		// $data['batch_details'] = $this->db_model->select_data('*', 'sudent_batchs',array('student_id' => $uid));
        $data['total_mock_test']=$this->db_model->countAll('exams use index (id)',array('admin_id'=>$admin_id,'status'=>1,'type'=>1,'mock_sheduled_date'=>date('Y-m-d'),'batch_id'=>$batch_id));
        $data['upcoming_mock_test']=$this->db_model->countAll('exams use index (id)',array('admin_id'=>$admin_id,'status'=>1,'type'=>1,'mock_sheduled_date >'=>date('Y-m-d'),'batch_id'=>$batch_id));
        
        $data['previous_mock_test']=$this->db_model->countAll('exams use index (id)',array('admin_id'=>$admin_id,'status'=>1,'type'=>1,'mock_sheduled_date <'=>date('Y-m-d'),'batch_id'=>$batch_id));
		$data['total_homework']=$this->db_model->countAll('homeworks use index (id)',array('admin_id'=>$admin_id,'batch_id'=>$batch_id));
		
		$data['today_homework']=$this->db_model->countAll('homeworks use index (id)',array('admin_id'=>$admin_id,'batch_id'=>$batch_id,'date'=>date('Y-m-d')));
		$data['previous_homework']=$this->db_model->countAll('homeworks use index (id)',array('admin_id'=>$admin_id,'batch_id'=>$batch_id,'date <'=>date('Y-m-d')));
		
		$data['total_extra_class']=$this->db_model->countAll('extra_classes use index(id)',array('admin_id'=>$admin_id,'date'=>date('Y-m-d')),'','',array('batch_id',$batch_id_like));
		$data['total_previous_class']=$this->db_model->countAll('extra_classes use index(id)',array('admin_id'=>$admin_id,'date <'=>date('Y-m-d')),'','',array('batch_id',$batch_id_like));
		$data['total_upcoming_class']=$this->db_model->countAll('extra_classes use index(id)',array('admin_id'=>$admin_id,'date >'=>date('Y-m-d')),'','',array('batch_id',$batch_id_like));
		
		$data['total_vacancy']=$this->db_model->countAll('vacancy use index(id)',array('admin_id'=>$admin_id,'last_date >= '=>date('Y-m-d')));
		$data['online_vacancy']=$this->db_model->countAll('vacancy use index(id)',array('admin_id'=>$admin_id,'last_date >= '=>date('Y-m-d'),'mode'=>'Online'));
		$data['offline_vacancy']=$this->db_model->countAll('vacancy use index(id)',array('admin_id'=>$admin_id,'last_date >= '=>date('Y-m-d'),'mode'=>'Offline'));
	    
	    $table_name = 'mock_result';
        $cond1=array("admin_id"=>$this->session->userdata('admin_id'),'type'=>1,'batch_id'=>$this->session->userdata('batch_id'));
        $exam_Data = $this->db_model->select_data('*', 'exams use index (id)',$cond1,'',array('id','asc'));
        
        $dataarray =array();
        if($exam_Data){
            
           foreach($exam_Data as $exams){
               
            $cond['paper_id'] = $exams['id'];  
            $cond['student_id'] =$uid;  
            $result_data = $this->db_model->select_data('*', $table_name.' use index (id)',$cond,'',array('id','desc'));
           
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
        $exam = $this->db_model->select_data('id,name','exams  use index (id)',array('batch_id'=>$batch_id,'type'=>1,'mock_sheduled_date <='=>date('Y-m-d')),'1',array('id','desc'));
        if(!empty($exam)){
            $data['top_three'] = $this->db_model->select_data('*','mock_result  use index (id)',array('paper_id'=>$exam[0]['id'],'mock_result.percentage >'=>0),'3',array('mock_result.percentage','desc'),'',array('students','students.id=mock_result.student_id'));
        }else{
            $data['top_three']='';
        }
       
			$month = date('m');
			$year = date('Y');
		
		$like = $year.'-'.$month.'-';
	    $data['month'] = $month;
		$data['year'] = $year;
		
		$student_id = (int)$this->session->userdata('uid');
		$batch_ids = $this->get_student_batch_ids($student_id);
		$data['paper_list'] = array();
		if(!empty($batch_ids)){
			$batch_list = implode(',', $batch_ids);
			$this->load->helper('exam_batch');
			exam_batch_ensure_schema($this->db);
			$vis = exam_sql_visible_for_batches('exams', $batch_list);
			$aid = (int)$this->session->userdata('admin_id');
			$pl_row = $this->db_model->custom_slect_query("SELECT id,name,time_duration,total_question,mock_sheduled_date,mock_sheduled_time FROM exams WHERE type=1 AND admin_id=".$aid." AND status=1 AND mock_sheduled_date >= '".date('Y-m-d')."' AND ".$vis." ORDER BY mock_sheduled_time DESC LIMIT 1");
			if(!empty($pl_row)){
				$data['paper_list'] = array($pl_row[0]);
			}
		}

		$data['dashboard_mcq_tests'] = array('mock'=>array(),'practice'=>array());
		if(!empty($batch_ids)){
			$prev_dbg = $this->db->db_debug; $this->db->db_debug = false;
			try {
				$bid_esc = (int)$this->session->userdata('batch_id');
				if($bid_esc > 0){
					$q = $this->db->query("SELECT id,title AS name,duration_seconds,type,batch_id FROM mcq_tests WHERE batch_id=? AND status='PUBLISHED' ORDER BY created_at DESC LIMIT 6", [$bid_esc]);
					if($q){ foreach($q->result_array() as $t){ if($t['type']==1) $data['dashboard_mcq_tests']['mock'][] = $t; else $data['dashboard_mcq_tests']['practice'][] = $t; } }
				}
			} catch(Exception $e){}
			$this->db->db_debug = $prev_dbg;
		}
		$data['course_progress_current'] = null;
		$data['course_progress_leaderboard'] = array();
		$student_id = (int)$this->session->userdata('uid');
		$dash_batch_id = (int)$this->session->userdata('batch_id');
		if ($student_id > 0 && $dash_batch_id > 0) {
			$this->load->helper('course_progress');
			course_progress_ensure_schema($this->db);
			$tr = $this->db_model->select_data('*', 'batch_course_tracking', array('batch_id' => $dash_batch_id), 1);
			$snap = course_progress_recompute_student_batch($this, $student_id, $dash_batch_id);
			if ($snap !== null) {
				$bn = $this->db_model->select_data('batch_name', 'batches', array('id' => $dash_batch_id), 1);
				$certIssued = $this->db_model->select_data('id', 'certificate', array('student_id' => $student_id, 'batch_id' => $dash_batch_id), 1);
				$data['course_progress_current'] = array(
					'batch_id' => $dash_batch_id,
					'batch_name' => !empty($bn) ? $bn[0]['batch_name'] : ('#'.$dash_batch_id),
					'settings' => !empty($tr) ? $tr[0] : array('attendance_enabled' => 0, 'certificate_progress_enabled' => 0),
					'progress' => $snap,
					'certificate_issued' => !empty($certIssued),
				);
				$data['course_progress_leaderboard'] = course_progress_leaderboard_batch($this, $dash_batch_id, 10, $student_id);
			}
		}
		$this->load->view('common/student_header',$header);
		$this->load->view('student/dashboard',$data);
		$this->load->view('common/student_footer');
    }


    function profile(){
		$header['title'] = $this->lang->line('ltr_profile');
		$this->load->view('common/student_header',$header);
		$this->load->view('teacher/profile');
		$this->load->view('common/student_footer');
    }

    /** Paid PDF history uses the existing student session; files remain outside the web root. */
    public function my_purchases()
    {
        $student_id = (int) $this->session->userdata('uid');
        $this->load->model('Soft_copy_model');
        $data['purchases'] = $this->Soft_copy_model->purchase_history_for_student($student_id);
        foreach ($data['purchases'] as &$purchase) {
            $purchase['download_url'] = null;
            if ($purchase['order_status'] === 'paid' && (int) $purchase['entitlement_id'] > 0) {
                $purchase['download_url'] = $this->Soft_copy_model->signed_download_url(
                    (int) $purchase['entitlement_id'], $student_id);
            }
        }
        unset($purchase);

        $this->load->view('common/student_header', array('title' => 'My Purchases'));
        $this->load->view('student/my_purchases', $data);
        $this->load->view('common/student_footer');
    }
    
    public function plan_expired(){
        print_r($_SESSION);
        
    }
    function extra_classes(){
		$header['title']=$this->lang->line('ltr_extra_classes');
		$admin_id = $this->session->userdata('admin_id');
		$student_id = $this->session->userdata('uid');
		
		// Get all batches this student is enrolled in
		$student_batches = $this->db_model->select_data('batch_id','sudent_batchs',array('student_id'=>$student_id));
		$batch_ids = array();
		foreach($student_batches as $batch){
			$batch_ids[] = $batch['batch_id'];
		}
		
		// Show live classes from all student's enrolled batches
		if(!empty($batch_ids)){
			$batch_list = implode(',', $batch_ids);
			$data['todayClass'] = $this->db_model->custom_slect_query("extra_classes.*,users.name,users.teach_gender FROM `extra_classes` 
			JOIN `users` ON `users`.`id` = `extra_classes`.`teacher_id` 
			WHERE `extra_classes`.`admin_id` = '".$admin_id."' 
			AND `extra_classes`.`date` >= '".date('Y-m-d')."'
			AND `extra_classes`.`batch_id` IN (".$batch_list.") 
			ORDER BY `extra_classes`.`date` ASC");
		} else {
			$data['todayClass'] = array();
		}
		
		// Get distinct batch info for classes
		$data['eclass_data'] = $this->db_model->select_data('DISTINCT batch_id','extra_classes use index (id)',array('admin_id'=>$admin_id),'',array('id','desc'));

		$this->load->view("common/student_header",$header);
		$this->load->view("student/extra_classes",$data); 
		$this->load->view("common/student_footer");
    }
    
    // New function: Get all live classes from student's batches as JSON (for header popup)
    function get_live_classes_json(){
		$uid = (int)$this->session->userdata('uid');
		if($uid <= 0){
			echo json_encode(array('status'=>'false','classes'=>array(),'msg'=>'Unauthorized'));
			return;
		}

		$rows = $this->db_model->select_data('batch_id','sudent_batchs',array('student_id'=>$uid));
		$batch_ids = array();
		if(!empty($rows)){
			foreach($rows as $r){
				$bid = (int)$r['batch_id'];
				if($bid > 0){ $batch_ids[] = $bid; }
			}
		}
		$batch_ids = array_values(array_unique($batch_ids));

		if(empty($batch_ids)){
			echo json_encode(array('status'=>'false','classes'=>array(),'msg'=>$this->lang->line('ltr_no_record_msg')));
			return;
		}

		$this->db->select('live_class_history.id,live_class_history.batch_id,live_class_history.subject_id,live_class_history.chapter_id,live_class_history.start_time,live_class_history.date,live_class_history.type_class,users.name,batches.batch_name,subjects.subject_name,chapters.chapter_name');
		$this->db->from('live_class_history');
		$this->db->join('users','users.id = live_class_history.uid','left');
		$this->db->join('batches','batches.id = live_class_history.batch_id','left');
		$this->db->join('subjects','subjects.id = live_class_history.subject_id','left');
		$this->db->join('chapters','chapters.id = live_class_history.chapter_id','left');
		$this->db->where_in('live_class_history.batch_id', $batch_ids);
		$this->db->where('live_class_history.type_class', 2);
		$this->db->group_start();
		$this->db->where('live_class_history.end_time', '');
		$this->db->or_where('live_class_history.end_time IS NULL', null, false);
		$this->db->or_where('live_class_history.end_time', '0000-00-00 00:00:00');
		$this->db->group_end();
		$this->db->order_by('live_class_history.id','desc');
		$rows_active = $this->db->get()->result_array();

		$classes = array();
		$seen_batches = array();
		if(!empty($rows_active)){
			foreach($rows_active as $row){
				$bid = (int)$row['batch_id'];
				if(isset($seen_batches[$bid])){ continue; }
				$seen_batches[$bid] = true;
				$subject = !empty($row['subject_name']) ? $row['subject_name'] : 'Live Class';
				$chapter = !empty($row['chapter_name']) ? $row['chapter_name'] : '';
				$row['description'] = trim($subject . (!empty($chapter) ? ' - '.$chapter : ''));
				$classes[] = $row;
			}
		}

		if(!empty($classes)){
			echo json_encode(array('status'=>'true','classes'=>$classes,'msg'=>$this->lang->line('ltr_fetch_successfully')));
		}else{
			echo json_encode(array('status'=>'false','classes'=>array(),'msg'=>$this->lang->line('ltr_no_record_msg')));
		}
    }
    public function JetsiMeeting($mid){

	    $this->db->select('*');
	    $this->db->from('live_class_history');
	    $this->db->where('batch_id', $mid);
	    $this->db->where('type_class', 2);
	    $this->db->group_start();
	    $this->db->where('end_time', '');
	    $this->db->or_where('end_time IS NULL', null, false);
	    $this->db->or_where('end_time', '0000-00-00 00:00:00');
	    $this->db->group_end();
	    $this->db->order_by('id', 'desc');
	    $this->db->limit(1);
	    $activeClass = $this->db->get()->row_array();

	    $meeting_number = '';
	    if(!empty($activeClass) && $this->db->field_exists('meeting_number', 'live_class_history') && !empty($activeClass['meeting_number'])){
	        $meeting_number = trim($activeClass['meeting_number']);
	    }

	    if($meeting_number === ''){
	        $livedata = $this->db_model->select_data('*','jetsi_setting',array('batch'=>$mid),1,array('id','desc'));
	        if(!empty($livedata) && !empty($livedata[0]['meeting_number'])){
	            $meeting_number = trim($livedata[0]['meeting_number']);
	        }
	    }
        
        // Platform – Zoom removed, always use Jitsi
        $platform = 'jitsi';

	    if($meeting_number === ''){
	        $batch_info = $this->db_model->select_data('id,batch_name','batches',array('id'=>$mid),1);
	        if(!empty($batch_info)){
	            $meeting_number = !empty($batch_info[0]['batch_name'])
	                ? preg_replace('/[^a-zA-Z0-9]/', '', $batch_info[0]['batch_name']) . $mid
	                : 'batch' . $mid;
	        }
	    }
	
	    // Allow join only when teacher has an active class session with meeting_number
	    if(empty($activeClass) || $meeting_number === ''){
	        $header['title']=$this->lang->line('ltr_live_class');
	        $this->load->view("common/student_header",$header);
	    	$this->load->view("student/no_live_class"); 
	    	$this->load->view("common/student_footer");
	    }else{
            // Always load Jitsi (Zoom removed)
                $data['inser_id']=$activeClass['id'];
                $data['batch_id']=$mid;
                $data['display_name']=$this->session->userdata('name');
                $data['meeting_number']=$meeting_number;
                $data['password']='';
                $data['title']="Jetsi Meet";
                $data['students_camera_allowed'] = 0;
                if ($this->db->field_exists('students_camera_allowed', 'live_class_history')
                    && isset($activeClass['students_camera_allowed'])
                    && (int)$activeClass['students_camera_allowed'] === 1) {
                    $data['students_camera_allowed'] = 1;
                }
                $this->load->helper('livekit');
                $lkCfg = nexedu_livekit_get_config($this);
                if ($lkCfg['effectiveProvider'] === 'livekit') {
                    $lkRoom = nexedu_livekit_room_name($mid, $meeting_number);
                    $studentUid = (int)$this->session->userdata('uid');
                    $lkToken = nexedu_livekit_create_token($lkCfg['apiKey'], $lkCfg['apiSecret'], array(
                        'identity'          => 'student_' . ($studentUid > 0 ? $studentUid : rand(10000, 99999)),
                        'name'              => (string)$this->session->userdata('name'),
                        'room'              => $lkRoom,
                        'canPublish'        => true,
                        'canPublishSources' => array('microphone'),
                        'canSubscribe'      => true,
                        'canPublishData'    => true,
                        'ttlSeconds'        => 7200,
                    ));
                    $data['roomName']            = !empty($batch_info[0]['batch_name']) ? $batch_info[0]['batch_name'] : 'Live Class';
                    $data['livekit_is_teacher']  = false;
                    $data['livekit_can_publish'] = true;
                    $data['livekit_batch_id']    = (int)$mid;
                    $data['livekit_ws_url']      = $lkCfg['wsUrl'];
                    $data['livekit_token']       = $lkToken;
                    $data['livekit_room']        = $lkRoom;
                    $data['livekit_leave_url']   = site_url('student/my-course');
                    $this->load->view("common/livekit_classroom", $data);
                } else {
                    $this->load->helper('jitsi_embed');
                    nexedu_send_jitsi_embed_headers();
                    $this->load->view("student/meeting",$data);
                }
	    }
	}
	function end_jetsi_metting($id){
	    if($id!=0){
    	    // $data=array('end_time'=>date('h:i:s a')); // REMOVED: Live class history disabled
            // $ins = $this->db_model->update_data_limit('live_class_history',$data,array('id'=>$id),1);
	    }
       redirect(site_url('student/my-course'));
	}
    function start_class($id){
		$student_id = $this->session->userdata('uid');
		$batch_id = (int)$id;
		$enrolled_batch = $this->db_model->select_data('id','sudent_batchs',array('student_id'=>$student_id,'batch_id'=>$batch_id),1);

		if(empty($enrolled_batch)){
			$header['title']=$this->lang->line('ltr_live_class');
			$this->load->view("common/student_header",$header);
			$this->load->view("student/no_live_class"); 
			$this->load->view("common/student_footer");
			return;
		}

		$this->session->set_userdata(array('batch_id' => $batch_id));

		$this->load->helper('live_class');
		$active = nexedu_live_active_history_row($this, $batch_id);
		if (empty($active)) {
			$header['title']=$this->lang->line('ltr_live_class');
			$this->load->view("common/student_header",$header);
			$this->load->view("student/no_live_class");
			$this->load->view("common/student_footer");
			return;
		}

		$type_class = isset($active['type_class']) ? (int)$active['type_class'] : 2;
		if ($type_class !== 2) {
			$header['title']=$this->lang->line('ltr_live_class');
			$this->load->view("common/student_header",$header);
			$this->load->view("student/no_live_class");
			$this->load->view("common/student_footer");
			return;
		}

		// Force a fresh fetch by appending a unique cache-buster timestamp parameter
		redirect('class-start/'.$batch_id.'?v='.time());
	}


    function video_lecture(){
		$header['title']=$this->lang->line('ltr_video_lecture');
	//	$this->session->userdata('batch_id')
        $data['subject'] = $this->db_model->select_data('subjects.id,subjects.subject_name','subjects use index (id)',array('subjects.admin_id'=>$this->session->userdata('admin_id'),'batch_subjects.batch_id'=>$this->session->userdata('batch_id')),'',array('subjects.id','desc'),'',array('batch_subjects','batch_subjects.subject_id=subjects.id'));
        $like = array('batch','"'.$this->session->userdata('batch_id').'"');
		$data['video_data'] = $this->db_model->select_data('batch','video_lectures  use index (id)','','',array('id','desc'));

		$data['course_progress_current'] = null;
		$data['course_progress_leaderboard'] = null;
		$student_id = (int)$this->session->userdata('uid');
		$batch_id = (int)$this->session->userdata('batch_id');
		if ($student_id > 0 && $batch_id > 0) {
			$this->load->helper('course_progress');
			course_progress_ensure_schema($this->db);
			$tr = $this->db_model->select_data('*', 'batch_course_tracking', array('batch_id' => $batch_id), 1);
			$snap = course_progress_recompute_student_batch($this, $student_id, $batch_id);
			if ($snap !== null) {
				$bn = $this->db_model->select_data('batch_name', 'batches', array('id' => $batch_id), 1);
				$certIssued = $this->db_model->select_data('id', 'certificate', array('student_id' => $student_id, 'batch_id' => $batch_id), 1);
				$data['course_progress_current'] = array(
					'batch_id' => $batch_id,
					'batch_name' => !empty($bn) ? $bn[0]['batch_name'] : ('#'.$batch_id),
					'settings' => !empty($tr) ? $tr[0] : array('attendance_enabled' => 0, 'certificate_progress_enabled' => 0),
					'progress' => $snap,
					'certificate_issued' => !empty($certIssued),
				);
				$data['course_progress_leaderboard'] = course_progress_leaderboard_batch($this, $batch_id, 10, $student_id);
			}
		}

		$this->load->view("common/student_header",$header);
		$this->load->view("student/video_lecture_student",$data); 
		$this->load->view("common/student_footer");
    }

    public function study_materials_json()
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($this->session->userdata('role') !== 'student') {
            echo json_encode(array('status' => false, 'msg' => 'Unauthorized'));
            return;
        }
        $student_id = (int)$this->session->userdata('uid');
        $session_batch_id = (int)$this->session->userdata('batch_id');
        if ($student_id <= 0 || $session_batch_id <= 0) {
            echo json_encode(array('status' => false, 'msg' => 'Missing student or batch'));
            return;
        }

        $batches = array();
        $allowedBatchIds = array($session_batch_id => true);
        $sbRows = $this->db->query(
            "SELECT DISTINCT b.id, b.batch_name
             FROM sudent_batchs sb
             INNER JOIN batches b ON b.id = sb.batch_id
             WHERE sb.student_id = ? AND sb.status = 1 AND b.status = 1
             ORDER BY b.id DESC",
            array($student_id)
        )->result_array();
        foreach ($sbRows as $sb) {
            $bid = (int)$sb['id'];
            if ($bid > 0) {
                $allowedBatchIds[$bid] = true;
                $batches[] = array(
                    'id' => (string)$bid,
                    'name' => (string)$sb['batch_name'],
                );
            }
        }
        if (empty($batches)) {
            $bRow = $this->db->select('id, batch_name')->from('batches')->where('id', $session_batch_id)->get()->row_array();
            $batches[] = array(
                'id' => (string)$session_batch_id,
                'name' => !empty($bRow['batch_name']) ? (string)$bRow['batch_name'] : ('Batch #' . $session_batch_id),
            );
        }

        $reqBatchId = (int)$this->input->get('batch_id');
        $batch_id = ($reqBatchId > 0 && isset($allowedBatchIds[$reqBatchId])) ? $reqBatchId : $session_batch_id;

        $bStr = (string)$batch_id;
        $matchBatch = function($field) use ($bStr) {
            $raw = trim((string)$field);
            if ($raw === $bStr) return true;
            $dec = json_decode($raw, true);
            if (is_array($dec)) {
                foreach ($dec as $x) { if ((string)(int)$x === $bStr) return true; }
                return false;
            }
            return in_array($bStr, array_map('trim', explode(',', $raw)), true);
        };

        $this->load->library('GoogleDriveCredentialManager', null, 'gdrive');

        $books = array();
        $bRows = $this->db->query(
            "SELECT b.id, b.admin_id, b.title, b.subject, b.batch, b.file_name, s.subject_name
             FROM book_pdf b LEFT JOIN subjects s ON s.id = b.subject
             WHERE b.status = 1 AND (b.batch = ? OR b.batch LIKE ? OR b.batch LIKE ? OR b.batch LIKE ?)
             ORDER BY b.id DESC",
            array($bStr, '%"'.$bStr.'"%', '%['.$bStr.',%', '%,'.$bStr.']%')
        )->result_array();
        foreach ($bRows as $r) {
            if (!$matchBatch($r['batch']) || empty($r['file_name'])) continue;
            $u = (strpos((string)$r['file_name'], 'gdrive:') === 0 || strpos((string)$r['file_name'], 'gdrive_enc:') === 0)
                ? $this->gdrive->buildSignedMaterialUrl((int)$r['admin_id'], 'book', (int)$r['id'], $student_id, 7200)
                : base_url('uploads/book/' . $r['file_name']);
            $books[] = array(
                'id' => (string)$r['id'],
                'title' => (string)$r['title'],
                'subject_id' => (string)$r['subject'],
                'subject_name' => (string)($r['subject_name'] ?: ''),
                'url' => $u,
                'type' => 'book',
            );
        }

        $notes = array();
        $nRows = $this->db->query(
            "SELECT n.id, n.admin_id, n.title, n.subject, n.topic, n.batch, n.file_name, s.subject_name, c.chapter_name AS topic_name
             FROM notes_pdf n
             LEFT JOIN subjects s ON s.id = n.subject
             LEFT JOIN chapters c ON c.id = n.topic
             WHERE n.status = 1 AND (n.batch = ? OR n.batch LIKE ? OR n.batch LIKE ? OR n.batch LIKE ?)
             ORDER BY n.id DESC",
            array($bStr, '%"'.$bStr.'"%', '%['.$bStr.',%', '%,'.$bStr.']%')
        )->result_array();
        foreach ($nRows as $r) {
            if (!$matchBatch($r['batch']) || empty($r['file_name'])) continue;
            $u = (strpos((string)$r['file_name'], 'gdrive:') === 0 || strpos((string)$r['file_name'], 'gdrive_enc:') === 0)
                ? $this->gdrive->buildSignedMaterialUrl((int)$r['admin_id'], 'notes', (int)$r['id'], $student_id, 7200)
                : base_url('uploads/notes/' . $r['file_name']);
            $rawTopic = trim((string)($r['topic'] ?? ''));
            $topicName = trim((string)($r['topic_name'] ?? ''));
            if ($topicName === '' && $rawTopic !== '' && !is_numeric($rawTopic)) {
                $topicName = $rawTopic;
            }
            $notes[] = array(
                'id' => (string)$r['id'],
                'title' => (string)$r['title'],
                'subject_id' => (string)$r['subject'],
                'subject_name' => (string)($r['subject_name'] ?: ''),
                'topic_id' => $rawTopic,
                'topic_name' => $topicName,
                'url' => $u,
                'type' => 'notes',
            );
        }

        $homeworks = array();
        if ($this->db->table_exists('homeworks')) {
            $hasTitle = $this->db->field_exists('title', 'homeworks');
            $hasFile  = $this->db->field_exists('file_name', 'homeworks');
            $hasTopic = $this->db->field_exists('topic', 'homeworks');
            if ($hasFile) {
                $tCol = $hasTitle ? "h.title" : "'' AS title";
                $topicSel = $hasTopic ? "h.topic, c.chapter_name AS topic_name" : "'' AS topic, '' AS topic_name";
                $topicJoin = $hasTopic ? "LEFT JOIN chapters c ON c.id = h.topic" : "";
                $hRows = $this->db->query(
                    "SELECT h.id, {$tCol}, h.date, h.subject_id, {$topicSel}, h.batch_id, h.file_name, s.subject_name
                     FROM homeworks h
                     LEFT JOIN subjects s ON s.id = h.subject_id
                     {$topicJoin}
                     WHERE h.status = 1 AND h.file_name IS NOT NULL AND h.file_name != ''
                       AND (h.batch_id = ? OR h.batch_id LIKE ? OR h.batch_id LIKE ? OR h.batch_id LIKE ?)
                     ORDER BY h.id DESC",
                    array($bStr, '%"'.$bStr.'"%', '%['.$bStr.',%', '%,'.$bStr.']%')
                )->result_array();
                foreach ($hRows as $r) {
                    if (!$matchBatch($r['batch_id'])) continue;
                    $ht = trim((string)$r['title']);
                    if ($ht === '') {
                        $ht = (!empty($r['subject_name']) ? $r['subject_name'] : 'Homework') . (!empty($r['date']) ? ' — ' . date('d M Y', strtotime($r['date'])) : '');
                    }
                    $rawTopic = trim((string)($r['topic'] ?? ''));
                    $topicName = trim((string)($r['topic_name'] ?? ''));
                    if ($topicName === '' && $rawTopic !== '' && !is_numeric($rawTopic)) {
                        $topicName = $rawTopic;
                    }
                    $homeworks[] = array(
                        'id' => (string)$r['id'],
                        'title' => $ht,
                        'subject_id' => (string)$r['subject_id'],
                        'subject_name' => (string)($r['subject_name'] ?: ''),
                        'topic_id' => $rawTopic,
                        'topic_name' => $topicName,
                        'url' => base_url('homework/file/' . (int)$r['id'] . '?student_id=' . $student_id . '&batch_id=' . $batch_id),
                        'type' => 'homework',
                    );
                }
            }
        }

        echo json_encode(array(
            'status' => true,
            'batches' => $batches,
            'active_batch_id' => (string)$batch_id,
            'books' => $books,
            'notes' => $notes,
            'homeworks' => $homeworks,
        ), JSON_UNESCAPED_SLASHES);
    }
    
    function vacancy(){
		$header['title']= $this->lang->line('ltr_upcoming_exams');
		$this->load->view("common/student_header",$header);
		$data['vacancy_data'] = $this->db_model->select_data('id','vacancy  use index (id)',array('admin_id'=>$this->session->userdata('admin_id')),'',array('id','desc'));
		$this->load->view("admin/vacancy_manage",$data); 
		$this->load->view("common/student_footer");
	}
    
    function notification(){
		$header['title']= $this->lang->line('ltr_notification');
		$this->load->view("common/student_header",$header);
		$student_id = trim((string)$this->session->userdata('uid'));
		$batch_id = trim((string)$this->session->userdata('batch_id'));
		$cond_parts = array();
		if($student_id !== ''){
			$cond_parts[] = 'student_id = '.$this->db->escape($student_id);
		}
		$cond_parts[] = 'student_id = 0';
		$cond_parts[] = "student_id = ''";
		$cond_parts[] = 'student_id IS NULL';
		if($batch_id !== ''){
			$escaped_batch = $this->db->escape($batch_id);
			$escaped_like = $this->db->escape_like_str($batch_id);
			$cond_parts[] = 'batch_id = '.$escaped_batch;
			$cond_parts[] = "batch_id LIKE '%\"".$escaped_like."\"%'";
			$cond_parts[] = "batch_id LIKE '".$escaped_like.",%'";
			$cond_parts[] = "batch_id LIKE '%,".$escaped_like."'";
			$cond_parts[] = "batch_id LIKE '%,".$escaped_like.",%'";
			$cond_parts[] = "batch_id = ''";
			$cond_parts[] = 'batch_id IS NULL';
		}
		$data['notification_data'] = $this->db_model->select_data('notification_type,msg,time,url,batch_id','notifications','('.implode(' OR ', array_unique($cond_parts)).')','',array('id','desc'));
		$this->load->view("student/all_notification",$data); 
		$this->load->view("common/student_footer");
	}
    
    function notice(){
		$header['title'] = $this->lang->line('ltr_notice');
		$admin_id = $this->session->userdata('admin_id');
		$uid = $this->session->userdata('uid');
		$this->db_model->update_data('notices use index(id)',array('read_status'=>1),array('student_id'=>$this->session->userdata('uid')));
        $subCon = "admin_id = '$admin_id' AND notice_for in ('Both','Student') || student_id ='$uid'";
		$data['notice_data'] =$this->db_model->select_data('*','notices',$subCon,1,array('id','desc'));
		$this->load->view('common/student_header',$header);
		$this->load->view('student/notice',$data);
		$this->load->view('common/student_footer');
	}

        function answer_sheet($paper_type='', $result_id='', $paper_id=''){
		$this->load->helper('test_platform');
		nexedu_test_platform_ensure_schema($this->db);
		$header['title']=$this->lang->line('ltr_answer_sheet');
		if($paper_type == 'mock'){
			$type = 1;
			$table = 'mock_result';
		}else{
			$type = 2;
			$table = 'practice_result';
		}
		if($result_id!=0){
		    $data['result_details'] = $this->db_model->select_data("$table.*,exams.question_ids,exams.passing_percent,exams.show_exam_review",$table.' use index (id)',array("$table.id"=>$result_id),1,'','',array('exams',"exams.id = $table.paper_id"));
		}else{
		    $data['result_details'] =$this->db_model->select_data("*",'exams use index (id)',array("id"=>$paper_id),1,'','');
		}
		
		$this->load->view("common/student_header",$header);
		$this->load->view("student/answer_sheet",$data); 
		$this->load->view("common/student_footer");
    }
    
    function practice_paper($batch_filter_id = 0){
       
        // print_r($_SESSION);
		$header['title']=$this->lang->line('ltr_practice_paper');
// 		$data['paper_list'] = $this->db_model->select_data('id,name,time_duration,total_question','exams use index (id)',array('type'=>2,'admin_id'=>$this->session->userdata('admin_id'),'status'=>1,'batch_id'=>$this->session->userdata('batch_id')),'',array('id','desc'));
		$batch_ids = $this->get_student_batch_ids();
        $batch_filter_id = (int)$batch_filter_id;
        if ($batch_filter_id > 0 && in_array($batch_filter_id, $batch_ids)) {
            $batch_ids = array($batch_filter_id);
        }
		if(!empty($batch_ids)){
			$batch_list = implode(',', $batch_ids);
			$this->load->helper('exam_batch');
			exam_batch_ensure_schema($this->db);
			$vis = exam_sql_visible_for_batches('exams', $batch_list);
			$data['paper_list'] = $this->db_model->custom_slect_query("SELECT id,name,time_duration,total_question,folder_id FROM exams WHERE type = 2 AND status = 1 AND ".$vis." ORDER BY id DESC");
			$data['practice_data'] = $data['paper_list'];
			$this->attach_test_folder_payload($data, $batch_ids, 2);
			if(!empty($data['paper_list'])){
				$data['paper_list'] = $this->sort_papers_by_folder_tree($data['paper_list'], isset($data['test_folders_list']) ? $data['test_folders_list'] : array());
				$data['practice_data'] = $data['paper_list'];
			}
		}else{
			$data['paper_list'] = array();
			$data['practice_data'] = array();
			$data['test_folders_list'] = array();
		}

		$data['paper_type'] = 'practice';
		$this->load->view("common/student_header",$header);
		$this->load->view("student/show_paper",$data); 
		$this->load->view("common/student_footer");
    } 
    
    function mock_paper($batch_filter_id = 0){
      
		$header['title']=$this->lang->line('ltr_mock_paper');
// 		$data['paper_list'] = $this->db_model->select_data('id,name,time_duration,total_question,mock_sheduled_date,mock_sheduled_time','exams use index (id)',array('type'=>1,'admin_id'=>$this->session->userdata('admin_id'),'status'=>1,'batch_id'=>$this->session->userdata('batch_id'),'mock_sheduled_date >='=>date('Y-m-d')),'',array('id','desc'));
// 		$data['mock_data'] = $this->db_model->select_data('id','exams  use index (id)',array('admin_id'=>$this->session->userdata('admin_id'),'batch_id'=>$this->session->userdata('batch_id'),'type'=>1),'',array('id','desc'));
		$batch_ids = $this->get_student_batch_ids();
        $batch_filter_id = (int)$batch_filter_id;
        if ($batch_filter_id > 0 && in_array($batch_filter_id, $batch_ids)) {
            $batch_ids = array($batch_filter_id);
        }
		if(!empty($batch_ids)){
			$batch_list = implode(',', $batch_ids);
			$this->load->helper('exam_batch');
			exam_batch_ensure_schema($this->db);
			$vis = exam_sql_visible_for_batches('exams', $batch_list);
			$data['paper_list'] = $this->db_model->custom_slect_query("SELECT id,name,time_duration,total_question,mock_sheduled_date,mock_sheduled_time,folder_id FROM exams WHERE type = 1 AND status = 1 AND mock_sheduled_date >= '".date('Y-m-d')."' AND ".$vis." ORDER BY mock_sheduled_date ASC, mock_sheduled_time ASC");
			$data['mock_data'] = $this->db_model->custom_slect_query("SELECT id FROM exams WHERE type = 1 AND ".$vis." ORDER BY id DESC");
			$this->attach_test_folder_payload($data, $batch_ids, 1);
			if(!empty($data['paper_list'])){
				$data['paper_list'] = $this->sort_papers_by_folder_tree($data['paper_list'], isset($data['test_folders_list']) ? $data['test_folders_list'] : array());
			}
		}else{
			$data['paper_list'] = array();
			$data['mock_data'] = array();
			$data['test_folders_list'] = array();
		}
		$data['paper_type'] = 'mock';
		$this->load->view("common/student_header",$header);
		$this->load->view("student/show_paper",$data); 
		$this->load->view("common/student_footer");
	}

	function subjective_test($id = 0){
		redirect(base_url('student/practice-paper'));
	}
 
	function practice_result(){
		$header['title']=$this->lang->line('ltr_practice_result');
		$data['paperList'] = $this->db_model->select_data('id,name','exams use index (id)',array('type'=>2,'admin_id'=>$this->session->userdata('admin_id'),'batch_id'=>$this->session->userdata('batch_id')),'',array('id','desc'));
		$data['papeResult'] = $this->db_model->select_data('id','practice_result use index (id)',array('student_id'=>$this->session->userdata('uid'),'admin_id'=>$this->session->userdata('admin_id')),1,array('id','desc'));
		$this->load->view("common/student_header",$header);
		$this->load->view("student/practice_result",$data); 
		$this->load->view("common/student_footer");
	}

	function mock_result(){
		$header['title']=$this->lang->line('ltr_mock_test_result');
		$data['paperList'] = $this->db_model->select_data('id,name','exams use index (id)',array('type'=>1,'admin_id'=>$this->session->userdata('admin_id'),'batch_id'=>$this->session->userdata('batch_id')),'',array('id','desc'));
		$this->load->view("common/student_header",$header);
		$this->load->view("student/mock_result",$data); 
		$this->load->view("common/student_footer");
	}
	
	function apply_leave(){
		$header['title']=$this->lang->line('ltr_apply_leave');
		$data = array();
		$data['leave_data'] = $this->db_model->select_data('id','leave_management use index (id)',array('admin_id'=>$this->session->userdata('admin_id'),'student_id'=>$this->session->userdata('uid')),1);
		$this->load->view("common/student_header",$header);
		$this->load->view("teacher/apply_leave",$data); 
		$this->load->view("common/student_footer");
	}

	function view_progress(){
		$uid = $this->session->userdata('uid');
		if(isset($_POST['filter_performance'])){
			$month = $_POST['month']; 
			$year = $_POST['year'];	
		}else{ 	
			$month = date('m');
			$year = date('Y');
		}
		$header['title']=$this->lang->line('ltr_progress');
		$like = $year.'-'.$month.'-';
		
	
		$table_name = 'practice_result';
		$cond1=array('type'=>2,'batch_id'=>$this->session->userdata('batch_id'));
		$exam_Datap = $this->db_model->select_data('*', 'exams use index (id)',$cond1,'',array('id','asc'));
		
		$dataarray_pre =array();
        if($exam_Datap){
            
           foreach($exam_Datap as $exams){
               
            $cond['paper_id'] = $exams['id'];  
            $cond['student_id'] =$uid;  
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
        $cond1=array("admin_id"=>$this->session->userdata('admin_id'),'type'=>1,'batch_id'=>$this->session->userdata('batch_id'));
        $exam_Data = $this->db_model->select_data('*', 'exams use index (id)',$cond1,'',array('id','asc'));
        
        $dataarray =array();
        if($exam_Data){
            
           foreach($exam_Data as $exams){
               
            $cond['paper_id'] = $exams['id'];  
            $cond['student_id'] =$uid;  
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
		$data['practice_result_d'] = $this->db_model->select_data('total_question,question_answer,date,paper_name,percentage','practice_result',array('student_id'=>$this->session->userdata('uid'),'admin_id'=>$this->session->userdata('admin_id')),1);
	    $data['mock_result_d'] = $this->db_model->select_data('total_question,question_answer,date,paper_name,percentage','mock_result',array('student_id'=>$this->session->userdata('uid'),'admin_id'=>$this->session->userdata('admin_id')),1);
		
		$data['month'] = $month;
		$data['year'] = $year;
	    
		$this->load->view("common/student_header",$header);
		$this->load->view("student/view_progress",$data); 
		$this->load->view("common/student_footer");
	}
	
	function academic_record(){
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
		
		$like_batch_id='"'.$this->session->userdata('batch_id').'"';
		$data['extra_class'] = $this->db_model->countAll('extra_class_attendance',array('student_id'=>$this->session->userdata('uid')),'','',array('date',$like));
		
		$data['homework'] = $this->db_model->countAll('homeworks',array('admin_id'=>$this->session->userdata('admin_id'),'batch_id'=>$this->session->userdata('batch_id')),'','',array('date',$like));
		
		$data['attendance'] = $this->db_model->countAll('attendance',array('student_id'=>$this->session->userdata('uid'),'batch_id'=>$this->session->userdata('batch_id')),'','',array('date',$like));
		$total_att_q = $this->db_model->custom_slect_query(
			"SELECT COUNT(DISTINCT date) as numrows FROM attendance WHERE admin_id = ? AND batch_id = ? AND date LIKE ? ESCAPE '!'",
			array((int) $this->session->userdata('admin_id'), (int) $this->session->userdata('batch_id'), '%' . $this->db->escape_like_str($like) . '%')
		);
		$data['total_attendance'] = isset($total_att_q[0]['numrows']) ? $total_att_q[0]['numrows'] : 0;
		
		$data['total_extra_class'] = $this->db_model->countAll('extra_classes','',array('batch_id'=>$like_batch_id),'',array('date',$like));
	    $pr_q = $this->db_model->custom_slect_query(
			"SELECT COUNT(*) AS `numrows` FROM ( SELECT practice_result.id FROM `practice_result` JOIN `exams` ON `exams`.`id`=`practice_result`.`paper_id` WHERE `practice_result`.`admin_id` = ? AND `student_id` = ? AND date(added_at) LIKE ? ESCAPE '!' GROUP BY `paper_id` ) a",
			array((int) $this->session->userdata('admin_id'), (int) $this->session->userdata('uid'), '%' . $this->db->escape_like_str($like) . '%')
		);
		$data['practice_result'] = isset($pr_q[0]['numrows']) ? $pr_q[0]['numrows'] : 0;
	
		$data['total_practice_test'] = $this->db_model->countAll('exams',array('admin_id'=>$this->session->userdata('admin_id'),'batch_id'=>$this->session->userdata('batch_id'),'type'=>2),'','',array('date(added_at)',$like));
		
		$data['mock_result'] = $this->db_model->countAll('mock_result',array('admin_id'=>$this->session->userdata('admin_id'),'student_id'=>$this->session->userdata('uid')),'','',array('date',$like));
		
		$data['total_mock_test'] = $this->db_model->countAll('exams',array('admin_id'=>$this->session->userdata('admin_id'),'batch_id'=>$this->session->userdata('batch_id'),'type'=>1),'','',array('date(added_at)',$like));
		
		$this->load->view("common/student_header",$header);
		$this->load->view("student/academic_record",$data); 
		$this->load->view("common/student_footer");
	}
	function student_attendance(){
		if(isset($_POST['filter_performance'])){
			$month = $_POST['month']; 
			$year = $_POST['year'];	
		}else{ 	
			$month = date('m');
			$year = date('Y');
		} 
			$header['title']="Attendance";	
		$id=$this->session->userdata('uid');
		$data['month'] = $month;
		$data['year'] = $year;
		$data['student_id'] = $id;
		$data['baseurl'] = base_url();
		$data['attendance'] = $this->db_model->select_data('id','attendance',array('student_id'=>$_SESSION['uid']),1);
	
		$this->load->view("common/student_header",$header);
		$this->load->view("student/student_attendance",$data); 
		$this->load->view("common/student_footer");
	}
	function certificate(){
		$header['title']=$this->lang->line('ltr_certificate');
		$id=$this->session->userdata('uid');
		$batch_id = $this->session->userdata('batch_id');
		$data['student_certificate']=$this->db_model->select_data('*','certificate',array('student_id'=>$id,'batch_id'=>$batch_id),1,array('id','desc'));
		$data['certificate_details']=$this->db_model->select_data('*','certificate_setting','',1,array('id','desc'));
		
		$data['batchdata']=$this->db_model->select_data('batch_name','batches',array('id'=>$batch_id),1,array('id','desc'));
		
		$data['baseurl'] = base_url();
// 		$data['uid'] = $id;
		$data['batch_id'] = $batch_id;
		$data['student_id'] = $id;

		$this->load->view("common/student_header",$header);
		$this->load->view("student/certificate_new",$data); 
		$this->load->view("common/student_footer");
		
	}
	
	function certificate_view($batch_id){
		$header['title']=$this->lang->line('ltr_certificate');
		$id=$this->session->userdata('uid');
		$batch_id = (int)$batch_id;
		$allowed = $this->get_student_batch_ids((int)$id);
		if($batch_id <= 0 || !in_array($batch_id, $allowed, true)){
			redirect(base_url('student/dashboard'));
		}
// 		$batch_id = $this->session->userdata('batch_id');
		$data['student_certificate']=$this->db_model->select_data('*','certificate',array('student_id'=>$id,'batch_id'=>$batch_id),1,array('id','desc'));
		$data['certificate_details']=$this->db_model->select_data('*','certificate_setting','',1,array('id','desc'));
		
		$data['batchdata']=$this->db_model->select_data('batch_name','batches',array('id'=>$batch_id),1,array('id','desc'));
		
		$data['baseurl'] = base_url();
 		$data['uid'] = $id;
		$data['batch_id'] = $batch_id;
		$data['student_id'] = $id;

		$this->load->view("common/student_header",$header);
		$this->load->view("student/certificate",$data); 
		$this->load->view("common/student_footer");
		
	}
	
	function doubts_ask($id=''){
	    $header['title']=$this->lang->line('ltr_doubts_ask');	
		$id=$this->session->userdata('uid');
		$data['doubts_class_data'] = $this->db_model->select_data('doubt_id','student_doubts_class',array('student_id'=>$id),1);
		$data['id'] = $id;
		$batch_id = $this->session->userdata('batch_id');
		$subBatch = $this->db_model->select_data('subject_id, chapter','batch_subjects use index (id)',array('batch_id '=>$this->session->userdata('batch_id')),'',array('id','desc'));
		$condd ='';
		if(!empty($subBatch)){
			$subId =array();
			foreach($subBatch as $value){
				array_push($subId, $value['subject_id']);
			}
			$sid = implode(',', $subId);
			$condd = "id in ($sid)";
		}
		
		$data['subject'] = $this->db_model->select_data('id,subject_name,no_of_questions','subjects use index (id)',$condd,'',array('id','desc'));
		$this->load->view("common/student_header",$header);
		$this->load->view("student/add_doubts_ask",$data); 
		$this->load->view("common/student_footer");
	}
	
	//new update
	
	function book(){
	  
		$header['title']=$this->lang->line('ltr_library');
	//	$this->session->userdata('batch_id')
        $data['subject'] = $this->db_model->select_data('subjects.id,subjects.subject_name','subjects use index (id)',array('subjects.admin_id'=>$this->session->userdata('admin_id'),'batch_subjects.batch_id'=>$this->session->userdata('batch_id')),'',array('subjects.id','desc'),'',array('batch_subjects','batch_subjects.subject_id=subjects.id'));
        $like = array('batch','"'.$this->session->userdata('batch_id').'"');
		//$data['book_data'] = $this->db_model->select_data('batch','book_pdf  use index (id)',array('admin_id'=>$this->session->userdata('admin_id')),'',array('id','desc'),$like);
		$data['book_data'] = $this->db_model->select_data('*','book_pdf  use index (id)',array('admin_id'=>$this->session->userdata('admin_id')),'',array('id','desc'),$like);
	    $this->load->view("common/student_header",$header);
		$this->load->view("admin/book_manage",$data); 
		$this->load->view("common/student_footer");
    }
     function notes(){
		$header['title']=$this->lang->line('ltr_notes');
	//	$this->session->userdata('batch_id')
	    if(!empty($this->session->userdata('batch_id'))){
			$data['subject'] = $this->db_model->select_data('subjects.id,subjects.subject_name','subjects use index (id)',array('subjects.admin_id'=>$this->session->userdata('admin_id'),'batch_subjects.batch_id'=>$this->session->userdata('batch_id')),'',array('subjects.id','desc'),'',array('batch_subjects','batch_subjects.subject_id=subjects.id'));
			$like = array('batch','"'.$this->session->userdata('batch_id').'"');
		}else{
			$like='';
		}
		$data['notes_data'] = $this->db_model->select_data('*','notes_pdf  use index (id)',array('admin_id'=>$this->session->userdata('admin_id')),'',array('id','desc'),$like);
		$this->load->view("common/student_header",$header);
		$this->load->view("admin/notes_manage",$data); 
		$this->load->view("common/student_footer");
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
	// 	$this->load->view("common/student_header",$header);
	// 	$this->load->view("admin/pdf_view_file",$data); 
	// 	$this->load->view("common/student_footer");

	// }
	function file_view($type='',$id=''){
		
		$header['title']=$this->lang->line('ltr_file_view');
		$data = array();
		$use_secure_pdf_viewer = false;
        if($type=="library"){
			$book_data =$this->db_model->select_data('*','library_books',array('id'=>$id,'status'=>1),'',array('id','desc'));
			if(!empty($book_data)){
			$data['file_name']= base_url('/uploads/library/').$book_data[0]['file_name'];
			}
		}elseif($type=="book"){
			$book_data = $this->db_model->select_data('*','book_pdf',array('id'=>$id,'status'=>1),'',array('id','desc'));
			if(!empty($book_data)){
				$rawFn = (string)$book_data[0]['file_name'];
				if (strpos($rawFn, 'gdrive:') === 0 || strpos($rawFn, 'gdrive_enc:') === 0) {
					$this->load->library('GoogleDriveCredentialManager', null, 'gdrive');
					$data['file_name'] = $this->gdrive->buildSignedMaterialUrl((int)$book_data[0]['admin_id'], 'book', (int)$book_data[0]['id'], (int)$this->session->userdata('uid'), 7200);
				} else {
					$data['file_name']= base_url('/uploads/book/').$rawFn;
				}
				$use_secure_pdf_viewer = true;
			}
		}elseif($type=="notes"){
			$book_data= $this->db_model->select_data('*','notes_pdf',array('id'=>$id,'status'=>1),'',array('id','desc'));
			if(!empty($book_data)){
				$rawFn = (string)$book_data[0]['file_name'];
				if (strpos($rawFn, 'gdrive:') === 0 || strpos($rawFn, 'gdrive_enc:') === 0) {
					$this->load->library('GoogleDriveCredentialManager', null, 'gdrive');
					$data['file_name'] = $this->gdrive->buildSignedMaterialUrl((int)$book_data[0]['admin_id'], 'notes', (int)$book_data[0]['id'], (int)$this->session->userdata('uid'), 7200);
				} else {
					$data['file_name']= base_url('/uploads/notes/').$rawFn;
				}
				$use_secure_pdf_viewer = true;
			}
		}elseif($type=="old_paper"){
			$book_data= $this->db_model->select_data('*','old_paper_pdf',array('id'=>$id,'status'=>1),'',array('id','desc'));
			if(!empty($book_data)){
			$data['file_name']= base_url('/uploads/oldpaper/').$book_data[0]['file_name'];
			}
		}else{
				$book_data =$this->db_model->select_data('*','vacancy',array('id'=>$this->uri->segment(3),'status'=>1),'',array('id','desc'));
				 //$book_data = $this->db_model->select_data('*','vacancy use index (id)',array('id'=>$id,'status'=>1),'',array('id','desc'));
				foreach($book_data as $vac){
					$files = json_decode($vac['files'],true);
					foreach($files as $file){
						$ext = pathinfo(base_url('uploads/vacancy/'.$file))['extension'];
						if($ext == 'jpg' || $ext == 'png' || $ext == 'jpeg'){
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
		$this->load->view("common/student_header",$header);
		if($use_secure_pdf_viewer){
			$student_data = $this->db_model->select_data('contact_no,name,enrollment_id','students',array('id'=>$this->session->userdata('uid')),1);
			$watermark_text = '';
			if(!empty($student_data)){
				if(!empty($student_data[0]['contact_no'])){
					$watermark_text = $student_data[0]['contact_no'];
				}else if(!empty($student_data[0]['enrollment_id'])){
					$watermark_text = $student_data[0]['enrollment_id'];
				}else if(!empty($student_data[0]['name'])){
					$watermark_text = $student_data[0]['name'];
				}
			}
			$data['watermark_text'] = $watermark_text;
			$this->load->view("admin/secure_pdf_viewer",$data);
		}else{
			$this->load->view("admin/pdf_view_file",$data);
		}
		$this->load->view("common/student_footer");

	}


public function check_batch(){
    if(empty($_SESSION['batch_id'])){
        $batches = $this->db_model->select_data('*','batches use index (id)',array('batches.status'=>'1','batches.admin_id'=>'1','student_id'=>$this->session->userdata('uid')),'','','',array('sudent_batchs','sudent_batchs.batch_id=batches.id'));
        if(!empty($batches)){
            redirect(base_url('student/my-course')); 
        }else{
            redirect(base_url('student/courses-data/All')); 
        }
    }else{
        // Check if the current batch has expired based on validity months
        $batch_id = $_SESSION['batch_id'];
        $student_id = $this->session->userdata('uid');
        
        if(!$this->check_batch_validity($student_id, $batch_id)){
            // Batch has expired, clear session and redirect
            $this->session->unset_userdata('batch_id');
            redirect(base_url('student/my-course'));
        }
    }
}

// Add this function in Student_profile.php after the check_batch() function

public function check_batch_validity($student_id, $batch_id){
    // Get the student's enrollment date in this batch
    $enrollment = $this->db_model->select_data('create_at', 'sudent_batchs', 
        array('student_id'=>$student_id, 'batch_id'=>$batch_id), 1);
    
    if(empty($enrollment)){
        return false;
    }
    
    // Get batch validity in months
    $batch = $this->db_model->select_data('validity_months', 'batches', 
        array('id'=>$batch_id), 1);
    
    if(empty($batch) || empty($batch[0]['validity_months'])){
        return true; // No validity set, batch is always valid
    }
    
    $enrollment_date = strtotime($enrollment[0]['create_at']);
    $validity_months = $batch[0]['validity_months'];
    $expiry_date = strtotime("+{$validity_months} months", $enrollment_date);
    
    return (time() < $expiry_date);
}
	public function select_course($id=''){
		if(empty($id)){
			redirect(base_url('student/courses-data')); 
		}
		 $this->session->set_userdata(array('batch_id' => $id));
		 redirect(base_url('student/dashboard')); 
	}
	
	function my_course(){
	    
		$header['title'] = $this->lang->line('ltr_my_course');
        // $batches = $this->db_model->select_data('*','batches use index (id)',array('batches.status'=>'1','admin_id'=>'1','student_id'=>$this->session->userdata('uid')),'','','',array('sudent_batchs','sudent_batchs.batch_id=batches.id'));
        $batches = $this->db_model->select_data('*','batches use index (id)',array('batches.status'=>'1','student_id'=>$this->session->userdata('uid')),'','','',array('sudent_batchs','sudent_batchs.batch_id=batches.id'));
	  if(!empty($batches)){
	  	
		  foreach($batches as $key =>$value){
			  $batches[$key]['description'] = $this->readMoreWord($value['description'], 150);
		  }
		  $data['batches']= $batches;
	  }else{
		  $data['batches'] =''; 
	  }
	 
	   $data['currency_decimal'] =$this->general_settings('currency_decimal_code');
	  $data['site_Details'] = $this->db_model->select_data('*','site_details',array('id'=>'1'),1);

	  $student_id = (int)$this->session->userdata('uid');
	  $batch_ids = $this->get_student_batch_ids($student_id);
	  $data['mycourse_tests'] = array('mock'=>array(),'practice'=>array());
	  $data['mycourse_test_counts'] = array('mock'=>0,'practice'=>0);
	  if(!empty($batch_ids)){
	      $student_id_mc = (int)$this->session->userdata('uid');
	      $prev_dbg = $this->db->db_debug; $this->db->db_debug = false;
	      try {
	          foreach($batch_ids as $bid_mc){
	              $bid_mc = (int)$bid_mc;
	              $q = $this->db->query(
	                  "SELECT t.id, t.title AS name, t.type, t.duration_seconds, t.total_marks, t.batch_id, b.batch_name,
	                   (SELECT COUNT(*) FROM mcq_questions mq WHERE mq.test_id=t.id) AS total_question
	                   FROM mcq_tests t LEFT JOIN batches b ON b.id=t.batch_id
	                   WHERE t.batch_id=? AND t.status='PUBLISHED' ORDER BY t.created_at DESC LIMIT 8", [$bid_mc]);
	              if(!$q) continue;
	              foreach($q->result_array() as $t){
	                  $att = $this->db->query("SELECT id, status FROM mcq_attempts WHERE test_id=? AND student_id=? ORDER BY id DESC LIMIT 1", [(int)$t['id'], $student_id_mc]);
	                  $t['attempt'] = ($att && $att->num_rows()>0) ? $att->row_array() : null;
	                  if($t['type']==1) $data['mycourse_tests']['mock'][] = $t;
	                  else $data['mycourse_tests']['practice'][] = $t;
	              }
	          }
	      } catch(Exception $e){}
	      $this->db->db_debug = $prev_dbg;
	      $data['mycourse_test_counts']['mock'] = count($data['mycourse_tests']['mock']);
	      $data['mycourse_test_counts']['practice'] = count($data['mycourse_tests']['practice']);
	  }

		$this->load->view('common/student_header',$header);
		$this->load->view('student/my_course',$data);
		$this->load->view('common/student_footer');
	}
	public function courses_data($type=""){
		if(empty($type)){
			$type="All";
		}
		$header['title'] = $this->lang->line('ltr_courses');
		if(!empty($this->session->userdata('uid'))){
    		$batchs_id =$this->db_model->select_data('batch_id','sudent_batchs',array('student_id'=>$this->session->userdata('uid')));
    		
    	    if(!empty($batchs_id)){
    	        $batchId=array();
    	        foreach($batchs_id as $key=>$value){
    	            $batchId[$key] =$value['batch_id'];
    	        }
    	    }else{
    	         $batchId[0] = 0;
    	    }
		}
	   
	    $batch_id =implode(', ',$batchId);
		
		if($type=="All"){
		    $cond=array('status'=>'1');
    	   // $cond="id NOT IN ($batch_id) AND status=1";
    	    $batches = $this->db_model->select_data('*','batches use index (id)',$cond,'',array('id','desc'));
		}
		if($type=="free"){
		    
            $cond="id NOT IN ($batch_id) AND status=1 AND batch_type=1";
    	    $batches = $this->db_model->select_data('*','batches use index (id)',$cond,'',array('id','desc'));
		}
		if($type=="paid"){
            $cond="id NOT IN ($batch_id) AND status=1 AND batch_type=2";
    	    $batches = $this->db_model->select_data('*','batches use index (id)',$cond,'',array('id','desc'));
		}
	  if(!empty($batches)){
		  foreach($batches as $key =>$value){
			  $batches[$key]['description'] = $this->readMoreWord($value['description'], 150);
		  }
		  $data['batches']= $batches;
	  }else{
		  $data['batches'] =''; 
	  }
	   $data['currency_decimal'] =$this->general_settings('currency_decimal_code');
	  $data['site_Details'] = $this->db_model->select_data('*','site_details',array('id'=>'1'),1);
	  $data['category_data'] = $this->db_model->select_data('id,name,slug','batch_category use index (id)',array('status'=>'1'));
      $data['trending_courses'] = $this->db_model->select_data('*','batches use index (id)',array('no_of_student = (SELECT MAX(no_of_student) FROM batches)','status'=>'1','admin_id'=>'1'));
	  $data['free_courses'] = $this->db_model->select_data('*','batches use index (id)',array('status'=>'1','batch_type'=>'1','admin_id'=>'1'));
	  $data['new_courses'] = $this->db_model->select_data('*','batches use index (id)',array('status'=>'1','admin_id'=>$_SESSION['uid']),'',array('id','desc'));
	   $data['video_lectures'] = $this->db_model->select_data('*','video_lectures use index (id)',array('status'=>1),'',array('id','desc'));
		$this->load->view('common/student_header',$header);
		$this->load->view('student/courses_data_new',$data);
		$this->load->view('common/student_footer');
	}
	
// 	function old_paper(){
		    
// 		    $header['title']=$this->lang->line('ltr_old_paper');
// 	        $data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
// 	        $data['batch'] = $this->db_model->select_data('id,batch_name','batches use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
// 	        $like = array('batch','"'.$this->session->userdata('batch_id').'"');
// 	        $data['notes_data'] = $this->db_model->select_data('*','old_paper_pdf use index (id)',array('status'=>1),'',array('id','desc'),$like);
// 			$this->load->view("common/admin_header",$header);
// 			$this->load->view("admin/old_paper_manage",$data); 
// 			$this->load->view("common/admin_footer");
// 		}
		
		
			function old_paper(){
		    
		    $header['title']=$this->lang->line('ltr_old_paper');
	        $data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
	        $data['batch'] = $this->db_model->select_data('id,batch_name','batches use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
	        $like = array('batch','"'.$this->session->userdata('batch_id').'"');
	        $data['notes_data'] = $this->db_model->select_data('*','old_paper_pdf use index (id)',array('status'=>1),'',array('id','desc'),$like);
			$this->load->view("common/student_header",$header);
			$this->load->view("admin/old_paper_manage",$data); 
			$this->load->view("common/student_footer");
		}
		
		
		function readMoreWord($story_desc,$C_word='') {
            $chars = 90;
            if(!empty($C_word)){
                $chars =$C_word;
            }
            
            $count_word = strlen($story_desc);
            if($count_word>$chars){
               
        	    $story_desc = substr($story_desc,0,$chars);  
        	    $story_desc = substr($story_desc,0,strrpos($story_desc,' '));  
        	    $story_desc = $story_desc ;
        	    return $story_desc ;  
        	    
            }else{
                return $story_desc ; 
            }
        }
        
        function all_syllabus($id){
           
	    $header['title']=$this->lang->line('ltr_syllabus');	
	    
	        $join = array('subjects',"subjects.id = batch_subjects.subject_id");
            $cond = array('batch_subjects.batch_id'=>$id);
           $batchData = array();
            $batchSubjects = $this->db_model->select_data('batch_subjects.*','batch_subjects use index (id)',$cond,'',array('id','desc'),'',$join,'');
     
            if(!empty($batchSubjects)){
                foreach($batchSubjects as $subkey=> $sub){
                    $completedchaptr = json_decode($sub['chapter_status'],true);
                    if(!empty($completedchaptr)){
                        $dataIndx = implode(',',$completedchaptr);
                    }else{
                        $dataIndx = '';
                    }
    
                    $batchdata = $this->db_model->select_data('batch_name,start_time,end_time,status','batches use index (id)',array('id'=>$sub['batch_id']));
                   
                    $subject_name = $this->db_model->select_data('subject_name','subjects use index (id)',array('id'=>$sub['subject_id']));
                   
                    if(!empty($subject_name)){
                         $batchData[$subkey]['subject_name'] =  $subject_name[0]['subject_name'];
                   
                    }
                    $chapter_ids = implode(',',json_decode($sub['chapter']));
                    $chapterdata = $this->db_model->select_data('id,chapter_name','chapters use index (id)',"id in ($chapter_ids)");
                    if(!empty($chapterdata)){
                        $batchData[$subkey]['chapterdata'] =  $chapterdata;
                   
                    }
                    $chapters = array();
                    
                    if(!empty($batchdata)){
                        if(!empty($chapterdata)){
                            $i = 0;
                            $completedDate = json_decode($sub['chapter_complt_date'],true);
                            foreach($chapterdata as $ckey=> $chapter){
                                $style = '';
                                $title = '';
                                if(!empty($completedchaptr) && in_array($chapter['id'],$completedchaptr)){
                                    $style = 'style="background-color:#d7ffe0;"';
                                }else{
                                     $style = 'style="background-color:#ffe5e5;"';
                                }
                                 $chapterdata[$ckey]['style'] =  $style;
                                 
                                if(!empty($completedDate) && array_key_exists($chapter['id'],$completedDate)){
                                    
                                    $title = 'Completed on '.$completedDate[$chapter['id']];
                                }
                                 $chapterdata[$ckey]['title'] =  $title;
                             
                                // $chapters = '<p class="chapter_wrap" data-id="'.$sub['id'].'" '.$style.' data-chapter="'.$chapter['id'].'" title="'.$title.'"><span>'.$chapter['chapter_name'].'</span></p>';
                                // if(!empty($chapterdata)){
                                //      $chapterdata[$ckey]['chapters'] =  $chapters;
                                // }
                                $i++;
                            }
                            $batchData[$subkey]['chapters'] =  $chapterdata;
                            
                            
                        }
                    }
                }
                $data['batchData'] = $batchData;
                
            }else{
                $data = array();
            }
            
            // $id = $this->session->userdata('batch_id');
		$this->load->view("common/student_header",$header);
		$this->load->view("student/syllabus",$data); 
		$this->load->view("common/student_footer");
	}
	
	private function attach_test_folder_payload(&$data, $batch_ids, $exam_type){
		if(empty($batch_ids)){
			$data['test_folders_list'] = array();
			return;
		}
		$this->load->helper('test_folder');
		test_folder_ensure_schema($this->db);
		$sanitized = array();
		foreach($batch_ids as $bid){
			$sanitized[] = (int)$bid;
		}
		$sanitized = array_values(array_filter(array_unique($sanitized)));
		if(empty($sanitized)){
			$data['test_folders_list'] = array();
			return;
		}
		$batch_list = implode(',', $sanitized);
		$data['test_folders_list'] = $this->db_model->custom_slect_query(
			"SELECT * FROM test_folders WHERE batch_id IN (".$batch_list.") AND exam_type = ".(int)$exam_type." ORDER BY (parent_id IS NULL) DESC, parent_id ASC, sort_order ASC, id ASC"
		);
		if(empty($data['test_folders_list'])){
			$data['test_folders_list'] = array();
		}
	}

	private function rank_folders_for_sort($folders_flat){
		$folder_rank = array();
		$rank = 0;
		$by_parent = array();
		foreach($folders_flat as $f){
			$pid = ($f['parent_id'] === null || $f['parent_id'] === '') ? 0 : (int)$f['parent_id'];
			if(!isset($by_parent[$pid])){
				$by_parent[$pid] = array();
			}
			$by_parent[$pid][] = $f;
		}
		$walk = function($pid) use (&$walk, &$folder_rank, &$rank, $by_parent){
			if(empty($by_parent[$pid])){
				return;
			}
			foreach($by_parent[$pid] as $f){
				$folder_rank[(int)$f['id']] = $rank++;
				$walk((int)$f['id']);
			}
		};
		$walk(0);
		return $folder_rank;
	}

	private function sort_papers_by_folder_tree($papers, $folders_flat){
		if(empty($papers)){
			return $papers;
		}
		$folder_rank = $this->rank_folders_for_sort($folders_flat);
		usort($papers, function($a,$b) use ($folder_rank){
			$fa = isset($a['folder_id']) ? (int)$a['folder_id'] : 0;
			$fb = isset($b['folder_id']) ? (int)$b['folder_id'] : 0;
			$ra = ($fa > 0 && isset($folder_rank[$fa])) ? $folder_rank[$fa] : 999999;
			$rb = ($fb > 0 && isset($folder_rank[$fb])) ? $folder_rank[$fb] : 999999;
			if($ra === $rb){
				return ((int)$b['id']) - ((int)$a['id']);
			}
			return ($ra < $rb) ? -1 : 1;
		});
		return $papers;
	}

	function check_batch_dashboard(){
	   
	  	    	if(empty($_SESSION['batch_id'])){
		    $batches = $this->db_model->select_data('*','batches use index (id)',array('batches.status'=>'1','admin_id'=>'1','student_id'=>$this->session->userdata('uid')),'','','',array('sudent_batchs','sudent_batchs.batch_id=batches.id'));
		  	if(is_array($batches)){
    		  redirect(base_url('student/select-dashboard')); 
        	  }else{
        		redirect(base_url('student/select-dashboard')); 
        	  }
	        
	    }
	}
	
	function select_dashboard(){
	    
	    $this->load->view("common/student_header",$header);
		$this->load->view("student/select_dashboard",$data); 
		$this->load->view("common/student_footer");
	}
	
        
	
}

