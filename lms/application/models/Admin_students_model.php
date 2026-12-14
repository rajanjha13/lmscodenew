<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Admin_students_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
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

    function student_table(){
            $is_ajax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest');
            if($is_ajax || isset($_POST['draw']) || isset($_GET['draw'])){
                if(ob_get_level() == 0){
                    ob_start();
                }
                $post = $this->input->post(NULL,TRUE);
                $get = $this->input->get(NULL,TRUE);
                $post = is_array($post) ? $post : array();
                $get = is_array($get) ? $get : array();
                $draw = isset($post['draw']) ? (int)$post['draw'] : 0;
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
             
                $search_value = isset($post['search']['value']) ? trim($post['search']['value']) : '';
                $filter_user_status = isset($get['user_status']) ? trim($get['user_status']) : '';
                $filter_lg_status = isset($get['lgStatus']) ? trim($get['lgStatus']) : '';
                $filter_user_batch = isset($get['user_batch']) ? trim($get['user_batch']) : '';
                log_message('error','student_table filters => search:'.$search_value.'|batch:'.$filter_user_batch.'|status:'.$filter_user_status.'|lg:'.$filter_lg_status);
                 $uid = (int)$this->session->userdata('uid');
                    $cond = '';
              if($this->session->userdata('role')==1){
                  $cond = "(students.admin_id = {$uid} OR b.admin_id = {$uid} OR students.admin_id = 0 OR students.added_by = 'student' OR EXISTS (SELECT 1 FROM sudent_batchs sb WHERE sb.student_id = students.id AND sb.admin_id = {$uid}) OR EXISTS (SELECT 1 FROM sudent_batchs sb JOIN batches b2 ON b2.id = sb.batch_id WHERE sb.student_id = students.id AND b2.admin_id = {$uid}))";
              }else{
                    $batch_ids = $this->session->userdata('batch_id');
                    $admin_id = $this->session->userdata('admin_id');
            		if(!empty($batch_ids)){
                		$cond1 = "`students`";
                        $cond2 = "`admin_id`";
                        // $cond3 = "`sudent_batchs`";
                        $cond4 = "`batch_id`";
                        $cond5 = "`status`";
    
                        $cond = ($cond4.' in ('.$batch_ids.') AND '.$cond1.'.'.$cond5.'= 1'); 
            		}else{
    			$cond = 'students.id = 0';
            		}
                }
    
                $this->db->select('students.admin_id as aid,students.id as s_id,students.payment_status as paymentStatus,students.status,students.admission_date,students.name,students.email,students.contact_no,students.enrollment_id,students.image');
                $this->db->from('students');
                $this->db->join('batches b', 'b.id = students.batch_id', 'left');
                if(!empty($cond)){
                    $this->db->where($cond);
                }
                if($filter_user_status !== ''){
                    $this->db->where('students.status',$filter_user_status);
                }
                if($filter_lg_status !== ''){
                    $this->db->where('students.login_status',$filter_lg_status);
                }
                if($filter_user_batch !== ''){
                    $batch_filter_arr = explode(',',$filter_user_batch);
                    $batch_filter_sql = array();
                    foreach($batch_filter_arr as $bfid){
                        $bfid = trim($bfid);
                        if($bfid !== ''){
                            $batch_eq = $this->db->escape($bfid);
                            $batch_like_json = $this->db->escape('%"'.$bfid.'"%');
                            $batch_like_raw_1 = $this->db->escape('%['.$bfid.',%');
                            $batch_like_raw_2 = $this->db->escape('%,'.$bfid.',%');
                            $batch_like_raw_3 = $this->db->escape('%,'.$bfid.']%');
                            $batch_like_raw_4 = $this->db->escape('%['.$bfid.']%');
                            $batch_filter_sql[] = '(students.batch_id = '.$batch_eq.' OR students.multi_batch LIKE '.$batch_like_json.' OR students.multi_batch LIKE '.$batch_like_raw_1.' OR students.multi_batch LIKE '.$batch_like_raw_2.' OR students.multi_batch LIKE '.$batch_like_raw_3.' OR students.multi_batch LIKE '.$batch_like_raw_4.' OR EXISTS (SELECT 1 FROM sudent_batchs sb WHERE sb.student_id = students.id AND sb.batch_id = '.$batch_eq.'))';
                        }
                    }
                    if(!empty($batch_filter_sql)){
                        $this->db->where('('.implode(' OR ',$batch_filter_sql).')',NULL,FALSE);
                    }
                }
                if($search_value !== ''){
                    $search_eq = $this->db->escape('%'.$search_value.'%');
                    $this->db->where('(students.name LIKE '.$search_eq.' OR students.email LIKE '.$search_eq.' OR students.contact_no LIKE '.$search_eq.')',NULL,FALSE);
                }
                $this->db->order_by('students.id','asc');
                if($limit != ''){
                    if(is_array($limit) && count($limit)>1){
                        $this->db->limit($limit['0'] , $limit['1']);
                    }else{
                        $this->db->limit($limit);
                    }
                }
                $student_dat = $this->db->get()->result_array();
                $student_query_error = $this->db->error();
                if(!empty($student_query_error['code'])){
                    log_message('error','student_table db error => '.json_encode($student_query_error));
                }
                $dataarray = array();
              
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
     
                    foreach($student_dat as $student){
           
                        $image = '<img src="'.nexedu_profile_avatar_url().'" title="'.html_escape($student['name']).'" class="view_large_image">';
        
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
                        if($role == '1'){
                           						
                           
                                $action = '<div class="actions_wrap_dot">
                                    <span class="tbl_action_drop" style="position: relative;" >
                                    <i class="fas fa-edit" style="font-size:16px; color:var(--Primary-Color, #4d4a81); padding: 8px 12px; cursor: pointer;" title="Actions"></i>
                    				<ul class="tbl_action_ul">
<li>
                                        <a href="'.base_url('admin/student-manage-certificate/').$student['s_id'].'">
                                            <span class="action_drop_icon">
                                                <i class="icofont-badge"></i>
                                            </span>
                                            '.$this->lang->line('ltr_manage_certificate').'
                                        </a>
                    				    </li>
    
                    				    <li>
                    				        <a href="'.base_url('admin/student-academic-record/').$student['s_id'].'">
                    				            <span class="action_drop_icon">
                    				                <i class="icofont-bars"></i>
                    				            </span>'.$this->lang->line('ltr_academic_record').'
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
                    				        <a href="'.base_url().$profile.'/add-student/'.$student['s_id'].'">
                    				            <span class="action_drop_icon">
                    				                <i class="fa fa-edit"></i>
                    				            </span>
                    				            '.$this->lang->line('ltr_edit').'
                    				        </a>
                    				    </li>
                    				    <li>
                    				        <a href="javascript:void(0);" class="deleteData" title="Delete" data-id="'.$student['s_id'].'" data-table="students">
                    				            <span class="action_drop_icon">
                    				                <i class="fa fa-trash"></i>
                    				            </span>
                    				            '.$this->lang->line('ltr_delete').'
                    				        </a>
                    				    </li>
                    				    <li>
                    				        <a href="javascript:void(0);" class="changePassModal" data-id="'.$student['s_id'].'">
                    				            <span class="action_drop_icon">
                    				                <i class="icofont-gear"></i>
                    				            </span>
                    				            '.$this->lang->line('ltr_change_password').'
                    				        </a>
                    				    </li>'.
                    		 
    								/*	<li>
                    				        <a href="javascript:void(0);" class="paymentStatus" data-id="'.$student['id'].'">
                    				            <span class="action_drop_icon">
                    				              <i class="icofont-mail"></i>
                    				            </span>
                    				            '.$payment_status.'
                    				        </a>
                    				    </li>*/
                    		  
                    				'</ul>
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
                                    $statusDrop,
                                    $action
                            ); 
                        }else if($role == '3'){
                            $action = '<div class="actions_wrap_dot">
                                <span class="tbl_action_drop" >
                                    <i class="fas fa-ellipsis-v" style="font-size:16px; color:var(--Primary-Color, #4d4a81); padding: 8px 12px; cursor: pointer;"></i>
                    				<ul class="tbl_action_ul">
<li>
                    				         <a  href="'.base_url('teacher/student-academic-record/').$student['s_id'].'">
                    				                <i class="icofont-bars"></i>
                    				            </span>'.$this->lang->line('ltr_academic_record').'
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
                        }
                        
                        $count++;
                    }
                    $this->db->from('students');
                    $this->db->join('batches b', 'b.id = students.batch_id', 'left');
                    if(!empty($cond)){
                        $this->db->where($cond);
                    }
                    if($filter_user_status !== ''){
                        $this->db->where('students.status',$filter_user_status);
                    }
                    if($filter_lg_status !== ''){
                        $this->db->where('students.login_status',$filter_lg_status);
                    }
                    if($filter_user_batch !== ''){
                        $batch_filter_arr = explode(',',$filter_user_batch);
                        $batch_filter_sql = array();
                        foreach($batch_filter_arr as $bfid){
                            $bfid = trim($bfid);
                            if($bfid !== ''){
                                $batch_eq = $this->db->escape($bfid);
                                $batch_like_json = $this->db->escape('%"'.$bfid.'"%');
                                $batch_like_raw_1 = $this->db->escape('%['.$bfid.',%');
                                $batch_like_raw_2 = $this->db->escape('%,'.$bfid.',%');
                                $batch_like_raw_3 = $this->db->escape('%,'.$bfid.']%');
                                $batch_like_raw_4 = $this->db->escape('%['.$bfid.']%');
                                $batch_filter_sql[] = '(students.batch_id = '.$batch_eq.' OR students.multi_batch LIKE '.$batch_like_json.' OR students.multi_batch LIKE '.$batch_like_raw_1.' OR students.multi_batch LIKE '.$batch_like_raw_2.' OR students.multi_batch LIKE '.$batch_like_raw_3.' OR students.multi_batch LIKE '.$batch_like_raw_4.' OR EXISTS (SELECT 1 FROM sudent_batchs sb WHERE sb.student_id = students.id AND sb.batch_id = '.$batch_eq.'))';
                            }
                        }
                        if(!empty($batch_filter_sql)){
                            $this->db->where('('.implode(' OR ',$batch_filter_sql).')',NULL,FALSE);
                        }
                    }
                    if($search_value !== ''){
                        $search_eq = $this->db->escape('%'.$search_value.'%');
                        $this->db->where('(students.name LIKE '.$search_eq.' OR students.email LIKE '.$search_eq.' OR students.contact_no LIKE '.$search_eq.')',NULL,FALSE);
                    }
                    $recordsTotal = $this->db->count_all_results();
                
                    $output = array(
                        "draw" => $draw,
                        "recordsTotal" => $recordsTotal,
                        "recordsFiltered" => $recordsTotal,
                        "data" => $dataarray,
                    );
                }else{
                    $output = array(
                        "draw" => $draw,
                        "recordsTotal" => 0,
                        "recordsFiltered" => 0,
                        "data" => array(),
                    );
                }
                if(ob_get_level() > 0){
                    ob_clean();
                }
                $json_flags = JSON_UNESCAPED_SLASHES;
                if(defined('JSON_INVALID_UTF8_SUBSTITUTE')){
                    $json_flags = $json_flags | JSON_INVALID_UTF8_SUBSTITUTE;
                }
                $json_output = json_encode($output,$json_flags);
                if($json_output === false){
                    $json_output = json_encode(array(
                        "draw" => $draw,
                        "recordsTotal" => 0,
                        "recordsFiltered" => 0,
                        "data" => array()
                    ),JSON_UNESCAPED_SLASHES);
                }
                echo $json_output;
            }else{
                echo json_encode(array(
                    "draw" => 0,
                    "recordsTotal" => 0,
                    "recordsFiltered" => 0,
                    "data" => array()
                ),JSON_UNESCAPED_SLASHES);
            } 
        }

    function student_Details(){
            if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
                $post = $this->input->post(NULL,TRUE);
                $get = $this->input->get(NULL,TRUE);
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
                    $or_like ="";
                }else{
                    $like = ''; 
                    $or_like = array(array('batch_id' ,$id));
                }
                if($get['user_batch']!=''){
                        $or_like = array(array('batch_id' ,$get['user_batch']));
                }
                $batch_ids = $this->session->userdata('batch_id');
                $admin_id = $this->session->userdata('admin_id');
                $cond =array('admin_id'=>$admin_id);
                $cond='';
                $student_dat = $this->db_model->select_data('students.admin_id as aid,students.id as s_id,students.payment_status as paymentStatus,students.status,students.admission_date,students.name,students.email,students.contact_no,students.enrollment_id','students',$cond,$limit,array('students.id','asc'),$like,'','',$or_like,$wherein);
              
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
           
                        $image = '<img src="'.nexedu_profile_avatar_url().'" title="'.html_escape($student['name']).'" class="view_large_image">';
        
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
                        if($role == '1'){
                           						
                           
                                $action = '<div class="actions_wrap_dot">
                                    <span class="tbl_action_drop" style="position: relative;" >
                                    <i class="fas fa-edit" style="font-size:16px; color:var(--Primary-Color, #4d4a81); padding: 8px 12px; cursor: pointer;" title="Actions"></i>
                    				<ul class="tbl_action_ul">
<li>
                                        <a href="'.base_url('admin/student-manage-certificate/').$student['s_id'].'">
                                            <span class="action_drop_icon">
                                                <i class="icofont-badge"></i>
                                            </span>
                                            '.$this->lang->line('ltr_manage_certificate').'
                                        </a>
                    				    </li>
                    				    <li>
                    				        <a href="'.base_url('admin/student-progress/').$student['s_id'].'">
                    				            <span class="action_drop_icon">
                    				                <i class="icofont-paper"></i>
                    				            </span>
                    				             '.$this->lang->line('ltr_progress').'
                    				        </a>
                    				    </li>
                    				    <li>
                    				        <a href="'.base_url('admin/student-academic-record/').$student['s_id'].'">
                    				            <span class="action_drop_icon">
                    				                <i class="icofont-bars"></i>
                    				            </span>'.$this->lang->line('ltr_academic_record').'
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
                    				        <a href="'.base_url().$profile.'/add-student/'.$student['s_id'].'">
                    				            <span class="action_drop_icon">
                    				                <i class="fa fa-edit"></i>
                    				            </span>
                    				            '.$this->lang->line('ltr_edit').'
                    				        </a>
                    				    </li>
                    				    <li>
                    				        <a href="javascript:void(0);" class="deleteData" title="Delete" data-id="'.$student['s_id'].'" data-table="students">
                    				            <span class="action_drop_icon">
                    				                <i class="fa fa-trash"></i>
                    				            </span>
                    				            '.$this->lang->line('ltr_delete').'
                    				        </a>
                    				    </li>
                    				    <li>
                    				        <a href="javascript:void(0);" class="changePassModal" data-id="'.$student['s_id'].'">
                    				            <span class="action_drop_icon">
                    				                <i class="icofont-gear"></i>
                    				            </span>
                    				            '.$this->lang->line('ltr_change_password').'
                    				        </a>
                    				    </li>'.
                    		 
    								/*	<li>
                    				        <a href="javascript:void(0);" class="paymentStatus" data-id="'.$student['id'].'">
                    				            <span class="action_drop_icon">
                    				              <i class="icofont-mail"></i>
                    				            </span>
                    				            '.$payment_status.'
                    				        </a>
                    				    </li>*/
                    		  
                    				'</ul>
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
                                    $statusDrop,
                                    $action
                            ); 
                        }else if($role == '3'){
                            $action = '<div class="actions_wrap_dot">
                                <span class="tbl_action_drop" >
                                    <i class="fas fa-ellipsis-v" style="font-size:16px; color:var(--Primary-Color, #4d4a81); padding: 8px 12px; cursor: pointer;"></i>
                    				<ul class="tbl_action_ul">
<li>
                    				        <a href="'.base_url('teacher/student-progress/').$student['s_id'].'">
                    				            <span class="action_drop_icon">
                    				                <i class="icofont-paper"></i>
                    				            </span>
                    				             '.$this->lang->line('ltr_progress').'
                    				        </a>
                    				    </li>
                    				    <li>
                    				         <a  href="'.base_url('teacher/student-academic-record/').$student['s_id'].'">
                    				                <i class="icofont-bars"></i>
                    				            </span>'.$this->lang->line('ltr_academic_record').'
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
                        }
                        
                        $count++;
                    }
                     $recordsTotal = $this->db_model->countAll('students use',$cond,'','',$like,'','',$or_like);
                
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

}
