<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Teacher_profile extends CI_Controller { 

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
	        }else if($role==1){
	            redirect(base_url('admin/dashboard')); 
	        }
		}else{
	        redirect(base_url('login'));
	    }

		// Slim teacher portal: only live class flows (+ minimal profile). Legacy menus redirect home.
		$m = strtolower((string)$this->router->fetch_method());
		$allowed_teacher_methods = array('jetsimeeting', 'live_class', 'start_live_class', 'start_class', 'end_metting', 'end_jetsi_metting', 'profile');
		if (!in_array($m, $allowed_teacher_methods, true)) {
			redirect(base_url('teacher/dashboard'));
			exit;
		}
		
		$uid = $this->session->userdata('uid');
		$teacherData = $this->db_model->select_data('token, brewers_check, status','users',array('id'=>$uid),'1',array('id','desc'));
		if(!empty($teacherData)){
	   	   if(($teacherData[0]['token'] !=1) || ($teacherData[0]['status'] !=1)){
        		if($this->session->all_userdata()){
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
	/**
	 * Legacy entry point — teacher home is Teacher_dashboard only (dashboard_new).
	 */
	public function index()
	{
		redirect(base_url('teacher/dashboard'));
	}
	
	function profile(){
		$header['title'] =$this->lang->line('ltr_profile');
		
		$this->load->view('common/teacher_header',$header);
		$this->load->view('teacher/profile');
		$this->load->view('common/teacher_footer');
	}
    
    function video_manage(){
		$header['title']=$this->lang->line('ltr_video_lecture_lanager');
		$admin_id = $this->session->userdata('admin_id');
		
		$subject_ids = $this->session->userdata('subject_id');
		$subCon = "admin_id = $admin_id AND id in ($subject_ids)";
		$data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',$subCon,'',array('id','desc'));

		$batch_ids = $this->session->userdata('batch_id');
		if(!empty($batch_ids)){
			$batCon = "admin_id = $admin_id AND id in ($batch_ids)";
			$data['batch'] = $this->db_model->select_data('id,batch_name','batches  use index (id)',$batCon,'',array('id','desc'));
		}else{
			$data['batch'] = '';
		}
		$data['video_data'] = $this->db_model->select_data('id','video_lectures use index (id)',array('admin_id'=>$admin_id,'added_by'=>$this->session->userdata('uid')));
		$this->load->view("common/teacher_header",$header);
		$this->load->view("admin/video_manage",$data); 
		$this->load->view("common/teacher_footer");
	}

	function question_manage(){
		$header['title']=$this->lang->line('ltr_questions_manager');
		$admin_id = $this->session->userdata('admin_id');
		
		$subject_ids = $this->session->userdata('subject_id');
		$subCon = "admin_id = $admin_id AND id in ($subject_ids)";
		$data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',$subCon,'',array('id','desc'));
		$data['question_data'] = $this->db_model->countAll('questions','');
		$this->load->view("common/teacher_header",$header);
		$this->load->view("admin/question_manage",$data); 
		$this->load->view("common/teacher_footer");
	}

	function exam_manage(){
		redirect(base_url('teacher/create-exam#all-tests-section'));
	}

	function view_paper($id){
		$header['title']=$this->lang->line('ltr_view_paper');
		
		$data['paperData'] = $this->db_model->select_data('*','exams use index (id)',array('admin_id'=>$this->session->userdata('admin_id'),'id'=>$id),1);
		$this->load->view("common/teacher_header",$header);
		$this->load->view("admin/view_paper",$data); 
		$this->load->view("common/teacher_footer");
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
		$aid = $this->session->userdata('admin_id');
		$data['paperListMock'] = $this->db_model->select_data('id,name','exams use index (id)',array('type'=>1,'admin_id'=>$aid),'',array('id','desc'));
		$data['paperListPractice'] = $this->db_model->select_data('id,name','exams use index (id)',array('type'=>2,'admin_id'=>$aid),'',array('id','desc'));
		$data['paperList'] = ($tab === 'practice') ? $data['paperListPractice'] : $data['paperListMock'];
		$data['batch'] = $this->db_model->select_data('id,batch_name','batches use index (id)',array('admin_id'=>$aid),'',array('id','desc'));
		$this->load->view("common/teacher_header",$header);
		$this->load->view("admin/test_results_unified",$data);
		$this->load->view("common/teacher_footer");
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
		
		$this->load->view("common/teacher_header",$header);
		$this->load->view("student/answer_sheet",$data); 
		$this->load->view("common/teacher_footer");
    }

	function extra_classes(){
		$header['title']=$this->lang->line('ltr_extra_classes');
		$data['teacher_data'] = $this->db_model->select_data('batch_id','extra_classes  use index (id)',array('admin_id'=>$this->session->userdata('admin_id'), 'teacher_id'=>$this->session->userdata('uid')),1);
		$this->load->view("common/teacher_header",$header);
		$this->load->view("admin/extra_classes",$data); 
		$this->load->view("common/teacher_footer");
	}

	function homework_manage($date=''){
	 
		$header['title']= $this->lang->line('ltr_assignment_manager');
		$data['date'] = $date;
		$admin_id = $this->session->userdata('admin_id');
		$subject_ids = $this->session->userdata('subject_id');
		// print_r($this->session);
		$subCon = "admin_id = $admin_id AND id in ($subject_ids)";
		$data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',$subCon,'',array('id','desc'));
		$batch_ids = $this->session->userdata('batch_id');
		if(!empty($batch_ids)){
			$batCon = "admin_id = $admin_id AND id in ($batch_ids)";
			$data['batch'] = $this->db_model->select_data('id,batch_name','batches  use index (id)',$batCon,'',array('id','desc'));
		}else{
			$data['batch'] = '';
		}
// 		echo $this->db->last_query();
		$data['hwo_data'] = $this->db_model->select_data('*','homeworks use index (id)',array('teacher_id'=>$this->session->userdata('uid'),'admin_id'=>$admin_id));
		//print_r($data['hwo_data']);die;
		$this->load->view("common/teacher_header",$header);
		$this->load->view("teacher/homework_manage",$data); 
		$this->load->view("common/teacher_footer");
	}

	function notification(){
		$header['title'] = $this->lang->line('ltr_notification');
		$batch_ids = $this->session->userdata('batch_id');
		$data['notification_data'] = array();

		if(!empty($batch_ids)){
			$cond = "batch_id IN (".$batch_ids.")";
			$data['notification_data'] = $this->db_model->select_data(
				'id,notification_type,msg,time,url,batch_id',
				'notifications',
				$cond,
				'10',
				array('id','desc')
			);
		}

		$this->load->view('common/teacher_header',$header);
		$this->load->view('teacher/all_notification',$data);
		$this->load->view('common/teacher_footer');
	}
	
	function notice(){
		$header['title'] = $this->lang->line('ltr_notice');
		$admin_id = $this->session->userdata('admin_id');
		$uid = $this->session->userdata('uid');
		$this->db_model->update_data('notices use index(id)',array('read_status'=>1),array('teacher_id'=>$this->session->userdata('uid')));
		$subCon = "admin_id = '$admin_id' AND notice_for in ('Both','Teacher') || teacher_id ='$uid'";
		$data['notice_data'] =$this->db_model->select_data('*','notices',$subCon,1,array('id','desc'));
		$this->load->view('common/teacher_header',$header);
		$this->load->view('student/notice',$data);
		$this->load->view('common/teacher_footer');
	}

	function progress(){
		$header['title'] = $this->lang->line('ltr_progress');
		$admin_id = $this->session->userdata('admin_id');
		
		$subject_ids = $this->session->userdata('subject_id');
		$subCon = "admin_id = $admin_id AND id in ($subject_ids)";
		$data['subjects'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',$subCon,'',array('id','desc'));
		$batch_id = $this->session->userdata('batch_id');
		if(!empty($batch_id)){
			$batchCon = "admin_id = $admin_id AND id in ($batch_id)";
			$data['batches'] = $this->db_model->select_data('id,batch_name','batches use index (id)',$batchCon,'',array('id','desc'));
		}else{
			$data['batches'] = '';
		}
		
		$data['chapter_data'] = $this->db_model->select_data('chapter,chapter_status','batch_subjects use index (id)',array('teacher_id'=>$this->session->userdata('uid')));
		$this->load->view('common/teacher_header',$header);
		$this->load->view('teacher/progress',$data);
		$this->load->view('common/teacher_footer');
	}

	function student_details($id=""){
		$header['title']=$this->lang->line('ltr_student_details');
		$batch_id = $this->session->userdata('batch_id');
		$admin_id = $this->session->userdata('admin_id');

		if(!empty($batch_id)){
			$batchCon = "admin_id = $admin_id AND id in ($batch_id)";
			$data['batch_name'] = $this->db_model->select_data('id,batch_name','batches use index (id)',$batchCon,'',array('id','desc'));
			$cond = "admin_id = $admin_id AND batch_id in ($batch_id) AND status = 1";
	        $data1['student_data'] = $this->db_model->countAll('students',$cond);
		}else{
			$data['batch_name'] = '';
		}
        $data['bid']= $id;
		$this->load->view("common/teacher_header",$header);
		$this->load->view("teacher/student_details",$data); 
		$this->load->view("common/teacher_footer");
	}
	   function student_Details_table($id=""){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
            $get = $this->input->get(NULL,TRUE);
             $admin_id = $this->session->userdata('admin_id');
            if(isset($post['length']) && $post['length']>0){
                if(isset($post['start']) && !empty($post['start'])){
                    $limit = array($post['length'],$post['start']);
                    $count = $post['start']+1;
                }else{ 
                    $limit = array($post['length'],0);
                    $count = 1;
                }
            }else{
                $limit = '';
                $count = 1;
            }
            
            if($post['search']['value'] != ''){
                $like = array('name',$post['search']['value']);
            }else{
               $like = array('batch_id',$id);
            }
            if($get['user_batch']!=''){
                $like = array('batch_id',$get['user_batch']);
                    // $or_like = array(array('batch_id' ,$get['user_batch']));
            }
            $batch_ids = $this->session->userdata('batch_id');
           if(isset($id) && empty($id)){
                $cond=array('admin_id'=>$admin_id);
           }
            $student_dat = $this->db_model->select_data('students.admin_id as aid,students.id as s_id,students.payment_status as paymentStatus,students.status,students.admission_date,students.name,students.email,students.contact_no,students.enrollment_id','students',$cond,$limit,array('students.id','asc'),$like,'','','',$where_in);
      
        //   echo $this->db->last_query();die;
            $new = [];
           
            if(($this->session->userdata('role')==3) && empty($this->session->userdata('batch_id'))){
                $student_data = "";
            }
            if(!empty($student_dat)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }else if($role == '3'){
                    $profile = 'teacher';
                }
 
                $batch_array = $this->db_model->select_data('id,batch_name','batches use index (id)',array('id'=>$student_data[0]['batch_id']));
  
                foreach($student_dat as $student){
    
                    if (!empty($student['image'])){ 
                        $image = '<img src="'.nexedu_profile_avatar_url().'" title="'.html_escape($student['name']).'" class="view_large_image">';
                    }else{
                        $image = '<img src="'.base_url().'assets/images/student_img.png" title="'.$student['name'].'" class="view_large_image"></a>';
                    }
     
                    $batchData = '<span class="batchesGet" sis='.$student['s_id'].'><svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:svgjs="http://svgjs.com/svgjs" class="batches_icon" width="25" height="25" x="0" y="0" viewBox="0 0 486.31 486.31" style="enable-background:new 0 0 512 512" xml:space="preserve" class="hovered-paths"><g><path d="M.018 393.086a18.082 18.082 0 0 0 13.434 16.707l183.256 48.558a51.974 51.974 0 0 0 13.273 1.721c5.718 0 11.416-.936 16.878-2.818l247.238-85.063a18.095 18.095 0 0 0 12.185-18.109c-.446-8.084-6.211-14.882-14.107-16.66l-31.558-7.076-203.079 69.875a84.455 84.455 0 0 1-27.558 4.611 84.85 84.85 0 0 1-21.681-2.826L43.936 363.752l-31.974 11.52C4.518 377.955-.334 385.176.018 393.086z"  data-original="#000000" class="hovered-path"></path><path d="M.018 305.044c.335 7.91 5.797 14.677 13.449 16.709l183.24 48.556a51.802 51.802 0 0 0 30.151-1.096l247.238-85.064a18.097 18.097 0 0 0 12.185-18.108 18.105 18.105 0 0 0-14.107-16.662l-31.558-7.076-203.079 69.876a84.474 84.474 0 0 1-27.558 4.603 84.884 84.884 0 0 1-21.681-2.817L43.936 275.711l-31.974 11.521C4.518 289.913-.334 297.135.018 305.044z"  data-original="#000000" class="hovered-path"></path><path d="M237.538 224.128a84.475 84.475 0 0 1-27.558 4.604 84.885 84.885 0 0 1-21.681-2.818L43.936 187.669 11.962 199.19C4.518 201.872-.334 209.094.018 217.004c.335 7.908 5.797 14.674 13.449 16.707l183.24 48.557a51.931 51.931 0 0 0 13.273 1.722 51.82 51.82 0 0 0 16.878-2.817l247.238-85.065a18.099 18.099 0 0 0 12.185-18.109 18.102 18.102 0 0 0-14.107-16.66l-31.558-7.078-203.078 69.867z"  data-original="#000000" class="hovered-path"></path><path d="m13.452 145.662 183.256 48.557a51.93 51.93 0 0 0 13.273 1.721c5.718 0 11.416-.937 16.878-2.818l247.238-85.063a18.099 18.099 0 0 0 12.185-18.109 18.104 18.104 0 0 0-14.107-16.661L268.008 27.494a51.856 51.856 0 0 0-11.352-1.256 51.812 51.812 0 0 0-17.582 3.066L11.962 111.14C4.518 113.822-.334 121.044.018 128.954a18.084 18.084 0 0 0 13.434 16.708z"  data-original="#000000" class="hovered-path"></path></g></svg></span>';
                    if($student['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$student['s_id'].'" data-table ="students" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    }else{
                        $statusDrop = '<div class="admin_tbl_status_wrap">
                    <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$student['s_id'].'" data-table ="students" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    }
                    if($student['paymentStatus']==1){
                        $payment_status=$this->lang->line('ltr_paid'); 
                    }else{
                        $payment_status=$this->lang->line('ltr_unpaid'); 
                    }
        
                    $action = '<div class="actions_wrap_dot">
                        <span class="tbl_action_drop" >
                            <svg xmlns="https://www.w3.org/2000/svg" width="15px" height="4px">
            				<path fill-rule="evenodd" fill="rgb(77 74 129)" d="M13.031,4.000 C11.944,4.000 11.062,3.104 11.062,2.000 C11.062,0.895 11.944,-0.000 13.031,-0.000 C14.119,-0.000 15.000,0.895 15.000,2.000 C15.000,3.104 14.119,4.000 13.031,4.000 ZM7.500,4.000 C6.413,4.000 5.531,3.104 5.531,2.000 C5.531,0.895 6.413,-0.000 7.500,-0.000 C8.587,-0.000 9.469,0.895 9.469,2.000 C9.469,3.104 8.587,4.000 7.500,4.000 ZM1.969,4.000 C0.881,4.000 -0.000,3.104 -0.000,2.000 C-0.000,0.895 0.881,-0.000 1.969,-0.000 C3.056,-0.000 3.937,0.895 3.937,2.000 C3.937,3.104 3.056,4.000 1.969,4.000 Z"></path>
            				</svg>
            				<ul class="tbl_action_ul">
            				    <li>
            				        <a data-toggle="tooltip" data-placement="top" title="Attendance" href="'.base_url('teacher/student-attendance/').$student['s_id'].'">
            				            <span class="action_drop_icon">
            				                <i class="icofont-check-circled"></i>
            				            </span>
            				            '.$this->lang->line('ltr_attendance').'
            				        </a>
            				    </li>
            				    <li>
            				        <a href="'.base_url('teacher/student-progress/').$student['s_id'].'">
            				            <span class="action_drop_icon">
            				                <i class="icofont-paper"></i>
            				            </span>
            				             '.$this->lang->line('ltr_progress').'
            				        </a>
            				    </li>
            				    <li>
            				        <a href="'.base_url('teacher/student-academic-record/').$student['s_id'].'">
            				            <span class="action_drop_icon">
            				                <i class="icofont-bars"></i>
            				            </span>
            				            '.$this->lang->line('ltr_academic_record').'
            				        </a>
            				    </li>
            				    <li>
            				         <a href="'.base_url().$profile.'/student-notice/'.$student['s_id'].'">
            				            <span class="action_drop_icon">
            				                <i class="fas fa-bell"></i>
            				            </span>
            				            '.$this->lang->line('ltr_notice').'
            				        </a>
            				    </li>
            				    <li>
            				        <a href="javascript:void(0);" class="changePassModal" data-id="'.$student['s_id'].'">
            				            <span class="action_drop_icon">
            				                <i class="icofont-gear"></i>
            				            </span>
            				            '.$this->lang->line('ltr_change_password').'
            				        </a>
            				    </li>
            				</ul>
                        </span>
                     </div>';
                                  
					 $user_name =$this->readMoreWord($student['name'], 'Student Name',15);
                 
                    $dataarray[] = array(
                        '<input type="checkbox" class="checkOneRow" value="'.$student['s_id'].'">',
                            $count,
                            $image.$user_name,
                            '<p class="email">'.$student['email'].'</p>',
                            $student['contact_no'],
                            $student['enrollment_id'],
                            $batchData,
                            date('d-m-Y',strtotime($student['admission_date'])),
                            $action
                    ); 
                    
                    $count++;
                }
                 $recordsTotal = $this->db_model->countAll('students use',$cond,'','',$like,'','','');
            
                $output = array(
                    "draw" => $post['draw'],
                    "recordsTotal" => $recordsTotal,
                    "recordsFiltered" => $recordsTotal,
                    "data" => $dataarray,
                );
            }else{ 
                $output = array(
                    "draw" => $post['draw'],
                    "recordsTotal" => 0,
                    "recordsFiltered" => 0,
                    "data" => array(),
                );
            }
            echo json_encode($output,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
     function readMoreWord($story_desc, $title='',$C_word='') {
        $chars = 90;
        if(!empty($C_word)){
            $chars =$C_word;
        }
        
        $count_word = strlen($story_desc);
        if($count_word>$chars){
            $readMore = '<a class="charaViewPopupModel" data-title="'.$title.'" data-word="'.$story_desc.'"  href="javascript:;">  .... </a>';
    	    $story_desc = substr($story_desc,0,$chars);  
    	    $story_desc = substr($story_desc,0,strrpos($story_desc,' '));  
    	    $story_desc = $story_desc.' '.$readMore;  
    	    return $story_desc;  
    	    
        }else{
            return $story_desc; 
        }
    }
	function student_notice($id){
		$data['student_id'] = $id;
		$header['title']=$this->lang->line('ltr_student_notice');
		if(!empty($id)){
			$data['student_data'] = $this->db_model->select_data('name,image,email,contact_no,admission_date,batch_id','students use index (id)',array('admin_id'=>$this->session->userdata('admin_id'),'id'=>$id));
			$this->load->view("common/teacher_header",$header);
    		$this->load->view("admin/student_notice",$data); 
    		$this->load->view("common/teacher_footer");
		}else{
			redirect(base_url('teacher/student-details'));
		}
	}
	
	function apply_leave(){
		$header['title']=$this->lang->line('ltr_apply_leave');
		$data = array();
		$this->load->view("common/teacher_header",$header);
		$data['leave_data'] = $this->db_model->select_data('id','leave_management use index (id)',array('admin_id'=>$this->session->userdata('admin_id'),'teacher_id'=>$this->session->userdata('uid')),1);
		$this->load->view("teacher/apply_leave",$data); 
		$this->load->view("common/teacher_footer");
	} 

	function live_class($date=''){
		$header['title']=$this->lang->line('ltr_live_class');
		$admin_id = $this->session->userdata('admin_id');
		
		$subject_ids = $this->session->userdata('subject_id');
		$subCon = "admin_id = $admin_id AND id in ($subject_ids)";
		$data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',$subCon,'',array('id','desc'));
		
		$batch_ids =$this->session->userdata('batch_id');
		if(!empty($batch_ids)){
        $batCon = "batches.admin_id = $admin_id AND batches.id in ($batch_ids)";
        $data['jetsilive_data']  = $this->db_model->select_data('jetsi_setting.*,batches.batch_name','jetsi_setting',$batCon,1,array('id','desc'),'',array('batches','batches.id=jetsi_setting.batch'));
		}
		$this->load->view("common/teacher_header",$header);
		$this->load->view("teacher/live_class",$data); 
		$this->load->view("common/teacher_footer");
	}

    public function JetsiMeeting(){
	    $this->db->db_debug = FALSE;
	    $live_class_id    = (int)$this->input->post('live_class_id', true);
	    $posted_batch_id  = (int)$this->input->post('batch_id', true);
	    $subject_id       = (int)$this->input->post('subject_id', true);
	    $chapter_id       = (int)$this->input->post('chapter_id', true);

	    // Look up Jitsi config by live_class_id or batch_id
	    $livedata = array();
	    if($live_class_id > 0){
	        $livedata = $this->db_model->select_data('*','jetsi_setting',array('id'=>$live_class_id));
	    } elseif($posted_batch_id > 0){
	        $livedata = $this->db_model->select_data('*','jetsi_setting',array('batch'=>$posted_batch_id),1,array('id','desc'));
	    }

	    if(empty($livedata) && $posted_batch_id > 0){
	        $livedata = $this->db_model->select_data('*','jetsi_setting',array('batch'=>$posted_batch_id),1,array('id','desc'));
	    }

	    // Auto-generate room name from batch if no jetsi_setting row exists
	    if(empty($livedata) && $posted_batch_id > 0){
	        $batch_info = $this->db_model->select_data('id,batch_name','batches',array('id'=>$posted_batch_id));
	        $room = (!empty($batch_info[0]['batch_name']))
	            ? preg_replace('/[^a-zA-Z0-9]/', '', $batch_info[0]['batch_name']) . $posted_batch_id
	            : 'batch' . $posted_batch_id;
	        $livedata = array(array('id'=>0,'batch'=>$posted_batch_id,'meeting_number'=>$room,'password'=>''));
	    }

	    // Determine platform – Zoom removed, always use Jitsi
	    $platform = 'jitsi';

	    $meeting_number = !empty($livedata[0]['meeting_number']) ? trim($livedata[0]['meeting_number']) : '';

	    if(empty($meeting_number)){
	        $this->session->set_flashdata('error', 'No meeting configured for this batch. Ask admin to set up Jitsi settings.');
	        redirect('teacher/dashboard');
	        return;
	    }

	    $batch_id   = !empty($livedata[0]['batch']) ? $livedata[0]['batch'] : $posted_batch_id;
	    $batch_rows = $this->db_model->select_data('batch_name','batches',array('id'=>$batch_id));
	    $room_label = !empty($batch_rows[0]['batch_name']) ? $batch_rows[0]['batch_name'] : 'Live Class';

	    $recording_enabled = 0;
	    $rec_post = $this->input->post('class_recording');
	    if ($rec_post !== null && $rec_post !== '') {
	        $rv = strtolower(trim((string)$rec_post));
	        $recording_enabled = ($rv === '1' || $rv === 'on' || $rv === 'yes') ? 1 : 0;
	    }

	    // Record history (best-effort)
	    $ins = 0;
	    if($this->db->table_exists('live_class_history')){
	        $this->load->helper('live_class_recording');
	        live_class_recording_ensure_schema($this->db);
	        // End any active session on this batch (Zoom or Jitsi) before starting Jitsi.
	        $this->db->where('batch_id', $batch_id);
	        $this->db->group_start();
	        $this->db->where('end_time', '');
	        $this->db->or_where('end_time IS NULL', null, false);
	        $this->db->or_where('end_time', '0000-00-00 00:00:00');
	        $this->db->group_end();
	        $this->db->update('live_class_history', array('end_time' => date('h:i:s a')));

	        $h = array(
	            'uid'        => $this->session->userdata('uid'),
	            'batch_id'   => $batch_id,
	            'subject_id' => $subject_id,
	            'chapter_id' => $chapter_id,
	            'start_time' => date('h:i:s a'),
	            'date'       => date('Y-m-d'),
	            'admin_id'   => $this->session->userdata('uid'),
	            'type_class' => 2,
	        );
	        if($this->db->field_exists('meeting_number', 'live_class_history')){
	            $h['meeting_number'] = $meeting_number;
	        }
	        // Store platform so students/mobile API can join
	        if($this->db->field_exists('platform', 'live_class_history')){
	            $h['platform'] = 'jitsi';
	        }
	        if($this->db->field_exists('students_camera_allowed', 'live_class_history')){
	            $h['students_camera_allowed'] = 0;
	        }
	        if($this->db->field_exists('recording_enabled', 'live_class_history')){
	            $h['recording_enabled'] = $recording_enabled ? 1 : 0;
	        }

	        $result = $this->db_model->insert_data('live_class_history', $h);
	        if(!empty($result)){ $ins = (int)$result; }
	    }

	    // Ensure UI/API always get the active session row ID (insert_id can be 0 if DB/driver quirks).
	    if ($ins <= 0 && $this->db->table_exists('live_class_history')) {
	        $this->db->select('id');
	        $this->db->from('live_class_history');
	        $this->db->where('batch_id', $batch_id);
	        $this->db->where('type_class', 2);
	        $this->db->group_start();
	        $this->db->where('end_time', '');
	        $this->db->or_where('end_time IS NULL', null, false);
	        $this->db->or_where('end_time', '0000-00-00 00:00:00');
	        $this->db->group_end();
	        $this->db->order_by('id', 'desc');
	        $this->db->limit(1);
	        $activeRow = $this->db->get()->row_array();
	        if (!empty($activeRow['id'])) {
	            $ins = (int)$activeRow['id'];
	        }
	    }

	    $cam_allowed = 0;
	    if ($ins > 0 && $this->db->field_exists('students_camera_allowed', 'live_class_history')) {
	        $row_cam = current($this->db_model->select_data('students_camera_allowed', 'live_class_history', array('id' => $ins), 1));
	        if (!empty($row_cam) && isset($row_cam['students_camera_allowed'])) {
	            $cam_allowed = (int)$row_cam['students_camera_allowed'];
	        }
	    }

	    // Platform is already determined above

	    $data = array(
	        'inser_id'       => $ins,
	        'display_name'   => $this->session->userdata('name'),
	        'meeting_number' => $meeting_number,
	        'password'       => !empty($livedata[0]['password']) ? $livedata[0]['password'] : '',
	        'title'          => 'Jitsi Meet',
	        'roomName'       => $room_label,
	        'students_camera_allowed' => $cam_allowed,
	    );

	    // Send notifications in best-effort mode (must not block class start)
	    try {
	        $this->cleanup_old_notifications();
	        $batch_label_for_msg = !empty($room_label) ? $room_label : ('Batch '.$batch_id);
	        $notify_data = array(
	            'batch_id'           => $batch_id,
	            'notification_type'  => 'Live Class',
	            'msg'                => 'Live class started for '.$batch_label_for_msg.'. Join now.',
	            'url'                => 'student/start-class/'.$batch_id,
	            'time'               => date('Y-m-d H:i:s'),
	            'student_id'         => 0
	        );
	        $this->db_model->insert_data('notifications', $notify_data);

	        // Per-student notifications for students with exact/CSV batch mapping
	        $this->db->select('id');
	        $this->db->from('students');
	        $this->db->where('status', 1);
	        $this->db->group_start();
	            $this->db->where('batch_id', $batch_id);
	            $this->db->or_where("batch_id LIKE '%".$this->db->escape_like_str($batch_id)."%'", null, false);
	        $this->db->group_end();
	        $student_rows = $this->db->get()->result_array();
	        if(!empty($student_rows)){
	            foreach($student_rows as $s){
	                $notify_data['student_id'] = (int)$s['id'];
	                $this->db_model->insert_data('notifications', $notify_data);
	            }
	        }
	    } catch(Exception $e) {
	        error_log('Live class DB notification error: '.$e->getMessage());
	    }

	    try {
	        $this->push_notification_android($batch_id, 'Live Class Started - '.$room_label, 'live');
	    } catch(Exception $e) {
	        error_log('Live class FCM push error: '.$e->getMessage());
	    }

	    try {
	        $this->load->library('OneSignalHelper');
	        $this->onesignalhelper->sendLiveClassNotification(
	            $batch_id,
	            'Batch: '.$room_label,
	            $this->session->userdata('name'),
	            date('h:i A')
	        );
	    } catch(Exception $e) {
	        error_log('Live class OneSignal error: '.$e->getMessage());
	    }

	    $this->load->helper('livekit');
	    $lkCfg = nexedu_livekit_get_config($this);
	    if ($lkCfg['effectiveProvider'] === 'livekit') {
	        $lkRoom = nexedu_livekit_room_name($batch_id, $meeting_number);
	        $lkToken = nexedu_livekit_create_token($lkCfg['apiKey'], $lkCfg['apiSecret'], array(
	            'identity'       => 'teacher_' . (int)$this->session->userdata('uid') . '_' . substr(md5(uniqid('', true)), 0, 6),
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
	        $data['livekit_leave_url']   = site_url('teacher_profile/end_jetsi_metting/' . (int)$ins);
	        $this->load->view("common/livekit_classroom", $data);
	    } else {
	        $this->load->helper('jitsi_embed');
	        nexedu_send_jitsi_embed_headers();
	        $this->load->view("teacher/meeting", $data);
	    }
	}

	function end_jetsi_metting($id){
	    if($id==0){
	         redirect(site_url('teacher/live-class'));
	    }else{
	    	    // Mark this class as ended so students cannot continue/join it as active.
	    	    $data=array('end_time'=>date('h:i:s a'));
                $this->db_model->update_data_limit('live_class_history',$data,array('id'=>$id),1);
               redirect(site_url('teacher/live-class'));
    	}
    }

	public function livekit_moderate(){
		header('Content-Type: application/json');
		if (empty($this->session->userdata('uid'))) {
			echo json_encode(array('ok' => false, 'error' => 'Unauthorized'));
			return;
		}
		$this->load->helper('livekit');
		$room = trim((string)$this->input->post('room'));
		$action = trim((string)$this->input->post('action'));
		$identity = trim((string)$this->input->post('identity'));
		$micLocked = ((string)$this->input->post('mic_locked') === '1');
		$chatLocked = ((string)$this->input->post('chat_locked') === '1');

		if ($room === '' || $action === '') {
			echo json_encode(array('ok' => false, 'error' => 'Missing room or action'));
			return;
		}

		if ($action === 'kick' && $identity !== '') {
			$res = nexedu_livekit_room_service($this, 'RemoveParticipant', $room, array('identity' => $identity));
			echo json_encode($res);
			return;
		}

		$list = nexedu_livekit_room_service($this, 'ListParticipants', $room);
		$participants = (!empty($list['ok']) && !empty($list['data']['participants']) && is_array($list['data']['participants']))
			? $list['data']['participants'] : array();

		if ($action === 'mute_all') {
			$muted = 0;
			foreach ($participants as $p) {
				$pid = (string)($p['identity'] ?? '');
				if ($pid === '' || stripos($pid, 'teacher_') === 0 || stripos($pid, 'admin_') === 0) continue;
				$tracks = !empty($p['tracks']) && is_array($p['tracks']) ? $p['tracks'] : array();
				foreach ($tracks as $t) {
					if (strtoupper((string)($t['type'] ?? '')) === 'AUDIO' && !empty($t['sid'])) {
						nexedu_livekit_room_service($this, 'MutePublishedTrack', $room, array(
							'identity'  => $pid,
							'track_sid' => (string)$t['sid'],
							'muted'     => true,
						));
						$muted++;
					}
				}
			}
			echo json_encode(array('ok' => true, 'muted' => $muted));
			return;
		}

		if ($action === 'permissions') {
			$updated = 0;
			foreach ($participants as $p) {
				$pid = (string)($p['identity'] ?? '');
				if ($pid === '' || stripos($pid, 'teacher_') === 0 || stripos($pid, 'admin_') === 0) continue;
				if ($micLocked && !empty($p['tracks']) && is_array($p['tracks'])) {
					foreach ($p['tracks'] as $t) {
						if (strtoupper((string)($t['type'] ?? '')) === 'AUDIO' && !empty($t['sid'])) {
							nexedu_livekit_room_service($this, 'MutePublishedTrack', $room, array(
								'identity'  => $pid,
								'track_sid' => (string)$t['sid'],
								'muted'     => true,
							));
						}
					}
				}
				nexedu_livekit_room_service($this, 'UpdateParticipant', $room, array(
					'identity'   => $pid,
					'permission' => array(
						'canSubscribe'   => true,
						'canPublish'     => !$micLocked,
						'canPublishData' => !$chatLocked,
					),
				));
				$updated++;
			}
			echo json_encode(array('ok' => true, 'updated' => $updated));
			return;
		}

		echo json_encode(array('ok' => false, 'error' => 'Unknown action'));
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
            $batch_data = current($this->db_model->select_data('batch_name', 'batches', array('id' => $batch_id), ''));
            $data['batch_id'] = (string) $batch_id;
            $data['batch_name'] = !empty($batch_data['batch_name']) ? (string) $batch_data['batch_name'] : '';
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

	private function cleanup_old_notifications($days = 45){
		$days = (int)$days;
		if($days < 7){
			$days = 7;
		}

		$cutoff = date('Y-m-d H:i:s', strtotime('-'.$days.' days'));
		$this->db->where('time <', $cutoff);
		$this->db->delete('notifications');
	}

	// Backward-compatible aliases: legacy teacher start routes now use Jitsi flow.
	public function start_live_class(){
		return $this->JetsiMeeting();
	}

	public function start_class(){
		return $this->JetsiMeeting();
	}


	function student_progress($id){
		if(isset($_POST['filter_performance'])){
			$month = $_POST['month'];
			$year = $_POST['year'];
		}else{
			$month = date('m');
			$year = date('Y');
		}

		$header['title'] = $this->lang->line('ltr_student_progress');
		$like = $year.'-'.$month.'-';
		
        $table_name = 'practice_result';
		$cond1=array("admin_id"=>$this->session->userdata('admin_id'),'type'=>2);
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
        $cond1=array("admin_id"=>$this->session->userdata('admin_id'),'type'=>1);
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
		$data['student_data'] = $this->db_model->select_data('name,image,email,contact_no,admission_date,batch_id','students use index (id)',array('admin_id'=>$this->session->userdata('admin_id'),'id'=>$id));
		
		$data['practice_result_d'] = $this->db_model->select_data('total_question,question_answer,date,paper_name,percentage','practice_result',array('student_id'=>$id,'admin_id'=>$this->session->userdata('admin_id')),1);
	    $data['mock_result_d'] = $this->db_model->select_data('total_question,question_answer,date,paper_name,percentage','mock_result',array('student_id'=>$id,'admin_id'=>$this->session->userdata('admin_id')),1);
		$data['month'] = $month;
		$data['year'] = $year;

		$data['baseurl'] = base_url();
		$this->load->view("common/teacher_header",$header);
		$this->load->view("student/view_progress",$data); 
		$this->load->view("common/teacher_footer");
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
		
		$data['homework'] = $this->db_model->countAll('homeworks',array('admin_id'=>$this->session->userdata('admin_id'),'teacher_id'=>$this->session->userdata('uid')),'','',array('date',$like));
		
		$data['extra_class'] = $this->db_model->countAll('extra_classes',array('admin_id'=>$this->session->userdata('admin_id'),'status'=>'Complete','teacher_id'=>$this->session->userdata('uid')),'','',array('date',$like));
		
		$data['video_lecture'] = $this->db_model->countAll('video_lectures',array('admin_id'=>$this->session->userdata('admin_id'),'added_by'=>$this->session->userdata('uid')),'','',array('added_at',$like));
		
		$this->load->view("common/teacher_header",$header);
		$this->load->view("teacher/academic_record",$data); 
		$this->load->view("common/teacher_footer");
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
		
		$data['student_data'] = $this->db_model->select_data('name,image,email,contact_no,admission_date,batch_id','students use index (id)',array('admin_id'=>$this->session->userdata('admin_id'),'id'=>$id));
        if ($selected_batch_id === '') {
            $selected_batch_id = $data['student_data'][0]['batch_id'];
        }
        $data['selected_batch_id'] = $selected_batch_id;
        $like_batch_id='"'.$selected_batch_id.'"';
		$data['extra_class'] = $this->db_model->countAll('extra_class_attendance',array('student_id'=>$id),'','',array('date',$like));
		$data['total_extra_class'] = $this->db_model->countAll('extra_classes','',array('batch_id'=>$like_batch_id),'',array('date',$like));
		
		$data['homework'] = $this->db_model->countAll('homeworks',array('admin_id'=>$this->session->userdata('admin_id'),'batch_id'=>$selected_batch_id),'','',array('date',$like));
		
		$data['attendance'] = $this->db_model->countAll('attendance',array('student_id'=>$id,'batch_id'=>$selected_batch_id),'','',array('date',$like));
		$total_att_q = $this->db_model->custom_slect_query(
			"SELECT COUNT(DISTINCT date) as numrows FROM attendance WHERE admin_id = ? AND batch_id = ? AND date LIKE ? ESCAPE '!'",
			array((int) $this->session->userdata('admin_id'), (int) $selected_batch_id, '%' . $this->db->escape_like_str($like) . '%')
		);
		$data['total_attendance'] = isset($total_att_q[0]['numrows']) ? $total_att_q[0]['numrows'] : 0;
		
		$pr_q = $this->db_model->custom_slect_query(
			"SELECT COUNT(*) AS `numrows` FROM ( SELECT practice_result.id FROM `practice_result` JOIN `exams` ON `exams`.`id`=`practice_result`.`paper_id` WHERE `practice_result`.`admin_id` = ? AND `student_id` = ? AND date(added_at) LIKE ? ESCAPE '!' GROUP BY `paper_id` ) a",
			array((int) $this->session->userdata('admin_id'), (int) $id, '%' . $this->db->escape_like_str($like) . '%')
		);
		$data['practice_result'] = isset($pr_q[0]['numrows']) ? $pr_q[0]['numrows'] : 0;
		
		$data['total_practice_test'] = $this->db_model->countAll('exams',array('admin_id'=>$this->session->userdata('admin_id'),'batch_id'=>$selected_batch_id,'type'=>2),'','',array('date(added_at)',$like));
		
		$data['mock_result'] = $this->db_model->countAll('mock_result',array('admin_id'=>$this->session->userdata('admin_id'),'student_id'=>$id),'','',array('date',$like));
		
		$data['total_mock_test'] = $this->db_model->countAll('exams',array('admin_id'=>$this->session->userdata('admin_id'),'batch_id'=>$selected_batch_id,'type'=>1),'','',array('date(added_at)',$like));
		
		$this->load->view("common/teacher_header",$header);
		$this->load->view("student/academic_record",$data); 
		$this->load->view("common/teacher_footer");
	}

	function create_exam(){
		$header['title']= $this->lang->line('ltr_create_paper');
		$admin_id = $this->session->userdata('admin_id');
		$subject_ids = $this->session->userdata('subject_id');
		$subCon = "admin_id = $admin_id AND id in ($subject_ids)";
		$data['subject'] = $this->db_model->select_data('id,subject_name,no_of_questions','subjects use index (id)',$subCon,'',array('id','desc'));
		$batch_id = $this->session->userdata('batch_id');
		if(!empty($batch_id)){
			$batchCon = "admin_id = $admin_id AND id in ($batch_id)";
			$data['batch'] = $this->db_model->select_data('id,batch_name','batches use index (id)',$batchCon,'',array('id','desc'));
		}else{
			$data['batch'] = '';
		}
		$data['question_data'] = $this->db_model->countAll('questions',array('admin_id'=>$this->session->userdata('admin_id')));
		$data['all_user'] = $this->db_model->select_data('id,name,role,super_admin','users use index (id)');
		$data['Question'] = $this->db_model->select_data('id,question','questions',array('admin_id'=>$admin_id));
		$data['mcq_exam_row_count'] = $this->db_model->countAll('exams','');
		$this->load->view("common/teacher_header",$header);
		$this->load->view("admin/create_exam",$data); 
		$this->load->view("common/teacher_footer");
	}
    function student_attendance($id){
    // print_r($_SESSION);
    // die;
		if(isset($_POST['filter_performance'])){
			$month = $_POST['month']; 
			$year = $_POST['year'];	
		}else{ 	
			$month = date('m');
			$year = date('Y');
		}
		$header['title']=$this->lang->line('ltr_student_attendance');
		$data['month'] = $month;
		$data['year'] = $year;
		$data['student_id'] = $id;
		$data['attendance'] = $this->db_model->select_data('id','attendance',array('admin_id'=>$this->session->userdata('admin_id')),1);
	 
		$data['baseurl'] = base_url();
		$this->load->view("common/teacher_header",$header);
		$this->load->view("student/student_attendance",$data); 
		$this->load->view("common/teacher_footer");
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
		$this->load->view("common/teacher_header",$header);
		$this->load->view("student/student_attendance_extra_class",$data); 
		$this->load->view("common/teacher_footer");
	}
	
	function student_doubts_class(){
		
	
		$header['title']=$this->lang->line('ltr_doubts_class');
		$admin_id = $this->session->userdata('admin_id');
// 		print_r($_SESSION);
// 		die();
		$subject_ids = $this->session->userdata('subject_id');
		$subCon = "admin_id = $admin_id AND id in ($subject_ids)";
		$data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',$subCon,'',array('id','desc'));
		$data['doubts_class_data'] = $this->db_model->select_data('doubt_id','student_doubts_class',array('teacher_id'=>$this->session->userdata('uid')),1);
		$this->load->view("common/teacher_header",$header);
		$this->load->view("teacher/doubts_class",$data); 
		$this->load->view("common/teacher_footer");
	}
	function doubts_ask($id){
	    $header['title']=$this->lang->line('ltr_student_doubts_ask');
		$data['doubts_class_data'] = $this->db_model->select_data('doubt_id','student_doubts_class',array('student_id'=>$id),1);
		$data['id'] = $id;

		$this->load->view("common/teacher_header",$header);
		$this->load->view("student/doubts_ask",$data); 
		$this->load->view("common/teacher_footer");
	}
	function add_question($id=0){
		$header['title']=$this->lang->line('ltr_question_manager');
		$admin_id = $this->session->userdata('admin_id');
		
		$subject_ids = $this->session->userdata('subject_id');
		$subCon = "admin_id = $admin_id AND id in ($subject_ids)";
		$data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',$subCon,'',array('id','desc'));
		$data['question_data'] = $this->db_model->countAll('questions',array('added_by'=>$this->session->userdata('uid')));
		if($id>0){
			$data['single_question'] = $this->db_model->select_data('*','questions',array('added_by'=>$this->session->userdata('uid'),'id'=>$id))[0];
		}
		//print_r($data['single_question']);
		$this->load->view("common/teacher_header",$header);
		$this->load->view("admin/add_question",$data); 
		$this->load->view("common/teacher_footer");
	}
	
	//new update
	
	function book_manage(){
	    $header['title']=$this->lang->line('ltr_library_manager');
		$admin_id = $this->session->userdata('admin_id');
		
		$subject_ids = $this->session->userdata('subject_id');
		$subCon = "admin_id = $admin_id AND id in ($subject_ids)";
		$data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',$subCon,'',array('id','desc'));
    		$batch_ids = $this->session->userdata('batch_id');
		if(!empty($batch_ids)){
			$batCon = "admin_id = $admin_id AND id in ($batch_ids)";
			$data['batch'] = $this->db_model->select_data('id,batch_name','batches  use index (id)',$batCon,'',array('id','desc'));
		}else{
			$data['batch'] = '';
		}
     	$data['book_data'] = $this->db_model->select_data('id','book_pdf use index (id)',array('admin_id'=>$admin_id,'added_by'=>$this->session->userdata('uid')));
		$this->load->view("common/teacher_header",$header);
		$this->load->view("admin/book_manage",$data); 
		$this->load->view("common/teacher_footer");
	}
	function notes_manage(){
		$header['title']=$this->lang->line('ltr_notes_manage');
		$admin_id = $this->session->userdata('admin_id');
		
		$subject_ids = $this->session->userdata('subject_id');
		$subCon = "admin_id = $admin_id AND id in ($subject_ids)";
		$data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',$subCon,'',array('id','desc'));
		$batch_ids = $this->session->userdata('batch_id');
		if(!empty($batch_ids)){
			$batCon = "admin_id = $admin_id AND id in ($batch_ids)";
			$data['batch'] = $this->db_model->select_data('id,batch_name','batches  use index (id)',$batCon,'',array('id','desc'));
		}else{
			$data['batch'] = '';
		}
		$data['notes_data'] = $this->db_model->select_data('id','notes_pdf use index (id)',array('admin_id'=>$admin_id,'added_by'=>$this->session->userdata('uid')));
		$this->load->view("common/teacher_header",$header);
		$this->load->view("admin/notes_manage",$data); 
		$this->load->view("common/teacher_footer");
	}
	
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
		}
		
		$this->load->view("common/teacher_header",$header);
		$this->load->view("admin/pdf_view_file",$data); 
		$this->load->view("common/teacher_footer");

	}
	
	function old_paper(){
		    
	    $header['title']=$this->lang->line('ltr_old_paper');
        $data['subject'] = $this->db_model->select_data('id,subject_name','subjects use index (id)',array('admin_id'=>$this->session->userdata('uid')),'',array('id','desc'));
        // $batch_id = current($this->db_model->select_data('teach_batch','users use index (id)',array('status' => '1'),'',array('id','desc'),array('teach_batch', $this->session->userdata('batch_id'))));
        // $batch_data = implode(',',$batch_id);
        $batch_id = $this->session->userdata('batch_id');
        	$Con = "status = 1 AND id in ($batch_id)";
        $data['batch'] = $this->db_model->select_data('id,batch_name','batches use index (id)',$Con,'',array('id','desc'));
    //   echo $this->db->last_query();
        // $like = array('batch','"'.$this->session->userdata('batch_id').'"');
        $data['notes_data'] = $this->db_model->select_data('*','old_paper_pdf use index (id)',array('status'=>1 ),'',array('id','desc'));
		$this->load->view("common/teacher_header",$header);
		$this->load->view("admin/old_paper_manage",$data); 
		$this->load->view("common/teacher_footer");
	}
	
		function manage_student_leave(){
	    $header['title']=$this->lang->line('ltr_manage_student_leave');
	    $data['page'] = 'student';
	    $data['student_leave'] = $this->db_model->countAll('leave_management',array('student_id !='=>0));
	   // $data['student_leave_c']=1;
	  
	    $this->load->view("common/teacher_header",$header);
		$this->load->view("teacher/student_leave",$data); 
		$this->load->view("common/teacher_footer");
	}
}
