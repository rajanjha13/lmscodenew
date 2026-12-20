<?php
if (!defined('BASEPATH')) exit('No Direct Script Access Allowed');

require_once APPPATH . 'controllers/Ajaxcall.php';

class BatchAjax extends Ajaxcall {
    public function __construct() { parent::__construct(); }

    protected function resolve_owner_admin_id_for_current_user(){
        $uid = (int)$this->session->userdata('uid');
        if($uid <= 0){
            return 0;
        }
        $u = $this->db->select('id,admin_id,parent_id,role,super_admin')
                      ->from('users')
                      ->where('id',$uid)
                      ->limit(1)
                      ->get()
                      ->row_array();
        if(empty($u)){
            return $uid;
        }
        $role_u = isset($u['role']) ? (int)$u['role'] : 0;
        $parent_id = isset($u['parent_id']) ? (int)$u['parent_id'] : 0;
        $admin_id = isset($u['admin_id']) ? (int)$u['admin_id'] : 0;
        $sess_admin_id = (int)$this->session->userdata('admin_id');
        if($role_u === 1){
            if($parent_id > 0){
                return $parent_id;
            }
            if($admin_id > 0 && $admin_id !== $uid){
                return $admin_id;
            }
            if($sess_admin_id > 0 && $sess_admin_id !== $uid){
                return $sess_admin_id;
            }
        }else{
            if($admin_id > 0){
                return $admin_id;
            }
            if($parent_id > 0){
                return $parent_id;
            }
        }
        if($sess_admin_id > 0){
            return $sess_admin_id;
        }
        return $uid;
    }

    // =========================================================================
    //  Function: get_batch_student_ids (extracted from line 294)
    // =========================================================================
    protected function get_batch_student_ids($batch_id){
        $batch_id = (int)$batch_id;
        if($batch_id <= 0){
            return array();
        }
        $student_data = $this->db_model->select_data('id','students',array('batch_id'=>$batch_id,'status'=>'1'));
        $ids = array();
        if(!empty($student_data)){
            foreach($student_data as $row){
                $ids[] = (int)$row['id'];
            }
        }
        return $ids;
    }

    // =========================================================================
    //  Function: persist_batch_course_tracking_from_post (extracted from line 312)
    // =========================================================================
    protected function persist_batch_course_tracking_from_post($batch_id){
        $batch_id = (int)$batch_id;
        if($batch_id <= 0){
            return;
        }
        if((int)$this->session->userdata('role') !== 1){
            return;
        }
        if((int)$this->input->post('nex_apply_tracking_with_batch', TRUE) !== 1){
            return;
        }
        $this->load->helper('course_progress');
        course_progress_ensure_schema($this->db);
        $admin_uid = (int)$this->resolve_owner_admin_id_for_current_user();
        $bchk = $this->db_model->select_data('id','batches use index (id)',array('id'=>$batch_id,'admin_id'=>$admin_uid),1);
        if(empty($bchk)){
            return;
        }
        $course_id = (int)$this->input->post('nex_course_id', TRUE);
        $attendance_enabled = (int)$this->input->post('nex_attendance_enabled', TRUE) === 1 ? 1 : 0;
        $mandatory_attendance_pct = (float)$this->input->post('nex_mandatory_attendance_pct', TRUE);
        $certificate_progress_enabled = (int)$this->input->post('nex_certificate_progress_enabled', TRUE) === 1 ? 1 : 0;
        $certificate_min_progress_pct = (float)$this->input->post('nex_certificate_min_progress_pct', TRUE);
        $video_weight_pct = (float)$this->input->post('nex_video_weight_pct', TRUE);
        $enforce_progress_for_certificate = (int)$this->input->post('nex_enforce_progress_for_certificate', TRUE) === 1 ? 1 : 0;
        $auto_raw = $this->input->post('nex_auto_issue_certificate', TRUE);
        $auto_issue_certificate = ($auto_raw === null || $auto_raw === '') ? 1 : ((int)$auto_raw === 1 ? 1 : 0);
        if($mandatory_attendance_pct < 0){ $mandatory_attendance_pct = 0; }
        if($mandatory_attendance_pct > 100){ $mandatory_attendance_pct = 100; }
        if($certificate_min_progress_pct < 0){ $certificate_min_progress_pct = 0; }
        if($certificate_min_progress_pct > 100){ $certificate_min_progress_pct = 100; }
        if($video_weight_pct < 0){ $video_weight_pct = 0; }
        if($video_weight_pct > 100){ $video_weight_pct = 100; }
        $course_id_save = ($course_id > 0) ? $course_id : null;
        if($course_id_save !== null){
            $cchk = $this->db_model->select_data('id','courses use index (id)',array('id'=>$course_id_save,'admin_id'=>$admin_uid),1);
            if(empty($cchk)){
                $course_id_save = null;
            }
        }
        $row = array(
            'admin_id'=>$admin_uid,
            'batch_id'=>$batch_id,
            'course_id'=>$course_id_save,
            'attendance_enabled'=>$attendance_enabled,
            'mandatory_attendance_pct'=>$mandatory_attendance_pct,
            'certificate_progress_enabled'=>$certificate_progress_enabled,
            'certificate_min_progress_pct'=>$certificate_min_progress_pct,
            'video_weight_pct'=>$video_weight_pct,
            'enforce_progress_for_certificate'=>$enforce_progress_for_certificate,
            'auto_issue_certificate'=>$auto_issue_certificate,
            'updated_at'=>date('Y-m-d H:i:s'),
        );
        $exist = $this->db_model->select_data('id','batch_course_tracking',array('batch_id'=>$batch_id),1);
        if(!empty($exist)){
            unset($row['batch_id']);
            $this->db->where('batch_id',$batch_id)->update('batch_course_tracking',$row);
        }else{
            $this->db->insert('batch_course_tracking',$row);
        }
    }

    // =========================================================================
    //  Function: resolve_batch_schedule_for_form (extracted from line 378)
    // =========================================================================
    protected function resolve_batch_schedule_for_form()
    {
        $mode = trim((string)$this->input->post('batch_end_mode', TRUE));
        if ($mode !== 'fixed') {
            $mode = 'months';
        }
        
        $validity_out = null;
        if ($mode === 'fixed') {
            $start_raw = $this->input->post('start_date', TRUE);
            if ($start_raw === null || $start_raw === '') {
                return 'Start date is required.';
            }
            $start_ts = strtotime($start_raw);
            if ($start_ts === false) {
                return 'Invalid start date.';
            }
            $start_ymd = date('Y-m-d', $start_ts);
            
            $end_raw = $this->input->post('end_date', TRUE);
            if ($end_raw === null || $end_raw === '') {
                return 'End date is required.';
            }
            $end_ts = strtotime($end_raw);
            if ($end_ts === false) {
                return 'Invalid end date.';
            }
            if ($end_ts <= $start_ts) {
                return $this->lang->line('ltr_end_date_msg');
            }
            $end_ymd = date('Y-m-d', $end_ts);
        } else {
            $vm = (int)$this->input->post('validity_months', TRUE);
            if ($vm < 1) {
                return 'Enter validity in months (minimum 1).';
            }
            $start_raw = $this->input->post('start_date', TRUE);
            $start_ts = strtotime($start_raw);
            if ($start_ts === false) {
                $start_ts = time();
            }
            $start_ymd = date('Y-m-d', $start_ts);
            $end_ymd = date('Y-m-d', strtotime('+'.$vm.' months', $start_ts));
            $validity_out = $vm;
        }
        return array(
            'start_ymd' => $start_ymd,
            'end_ymd' => $end_ymd,
            'validity_months' => $validity_out,
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
        );
    }

    // =========================================================================
    //  Function: batch_table (extracted from line 1460)
    // =========================================================================
    function batch_table(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
            $get = $this->input->get(NULL,TRUE);
            $cond = array();
            $or_like = '';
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
                $like = array('batch_name',$post['search']['value']);
            }else{
               $like = ''; 
            }
    
            if(isset($get['admin'])){
                if($get['admin']!=''){   
                    $like = array('admin_id',$get['admin']); 
                }
            }
                                                if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 1){  
                                                                                $cond = array('admin_id'=>(int)$this->resolve_owner_admin_id_for_current_user());
                                    $or_like = "";
                //   $cond = '';
              }else if($this->session->userdata('role') == 1 && $this->session->userdata('super_admin') == 0){
                //   $cond = '';
                //   $or_like = array(array('batches.admin_id',1));
                                                                        $cond = array('admin_id'=>(int)$this->resolve_owner_admin_id_for_current_user());
                                    $or_like = "";
              }else if($this->session->userdata('role') == 3){
                //   $cond = '';
                  $or_like = "";
                  $cond = array('admin_id'=>$this->session->userdata('admin_id'));
              }else if($this->session->userdata('role') == 'student'){
                  $or_like = "";
                  $cond = array('admin_id'=>$this->session->userdata('admin_id'),'status'=>1);
              }
            if(empty($cond)){
                $cond = array('admin_id'=>(int)$this->resolve_owner_admin_id_for_current_user());
            }
            // $batch_data = $this->db_model->select_data('*','batches use index (id)',array('admin_id'=>$this->session->userdata('uid')),$limit,array('id','desc'),$like);
             
            $batch_data = $this->db_model->select_data('*','batches use index (id)',$cond,$limit,array('id','desc'),$like,'','',$or_like);
            if(!empty($batch_data)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }
    
                foreach($batch_data as $batch){
                   $s_count = $this->db_model->countAll('sudent_batchs',array('batch_id'=>$batch['id']));
                    if($batch['batch_type']==2){
                            $price =$batch['batch_price'].' '.$this->general_settings('currency_decimal_code');
                        if(!empty($batch['batch_offer_price'])){
                            $price ='<s>'.$batch['batch_price'].' '.$this->general_settings('currency_decimal_code').'</s>'.' / '.$batch['batch_offer_price'].' '.$this->general_settings('currency_decimal_code');
                        }
                    }else{
                        $price =$this->lang->line('ltr_free');
                    }
                    // if($batch['status'] == 1){
                    //     $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$batch['id'].'" data-table ="batches" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                    // }else{
                    //     $statusDrop = '<div class="admin_tbl_status_wrap">
                    // <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$batch['id'].'" data-table ="batches" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                    // }
                    if($_SESSION['admin_id']!=$batch['admin_id']){
                         if($batch['status'] == 1){
                                $statusDrop = '<div class="admin_tbl_status_wrap"><a class="tbl_status_btn light_sky_bg changeStatusButton" data-id="'.$batch['id'].'" data-table ="batches" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                            }else{
                                $statusDrop = '<div class="admin_tbl_status_wrap">
                            <a class="tbl_status_btn light_red_bg changeStatusButton" data-id="'.$batch['id'].'" data-table ="batches" data-status ="1" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                            }
                    }else{
                       if($batch['status'] == 1){
                        $statusDrop = '<div class="admin_tbl_status_wrap disabled button_disbled_cursor"><a class="tbl_status_btn light_sky_bg" data-id="'.$batch['id'].'" data-table ="batches" data-status ="0" href="javascript:;">'.$this->lang->line('ltr_active').'</a></div>';
                        }else{
                            $statusDrop = '<div class="admin_tbl_status_wrap disabled button_disbled_cursor">
                        <a class="tbl_status_btn light_red_bg " data-id="'.$batch['id'].'" href="javascript:;">'.$this->lang->line('ltr_inactive').'</a></div>';
                        }
                    }
                    // $action = '<p class="actions_wrap"><a class="btn_edit" data-catId="'.$batch['cat_id'].'" data-sub-catId="'.$batch['sub_cat_id'].'" title="Edit" href="'.base_url('admin/add-batch/').$batch['id'].'"><i class="fa fa-edit"></i></a>
                    //     <a class="deleteData btn_delete" title="Delete" data-id="'.$batch['id'].'" data-table="batches"><i class="fa fa-trash"></i></a></p>';
                    // print_r($statusDrop);
                    // die();
                    if($_SESSION['admin_id']!=$batch['admin_id']){
                         $action = '<p class="actions_wrap"><a class="btn_edit" data-catId="'.$batch['cat_id'].'" data-sub-catId="'.$batch['sub_cat_id'].'" title="Edit" href="'.base_url('admin/add-batch/').$batch['id'].'"><i class="fa fa-edit"></i></a>
                                        <a class="deleteData btn_delete" title="Delete" data-id="'.$batch['id'].'" data-table="batches"><i class="fa fa-trash"></i></a></p>';
                        // if($batch['admin_id']!=$_SESSION['uid']){
                        //     //  $action = '<p class="actions_wrap"><a class="btn_edit" data-catId="'.$batch['cat_id'].'" data-sub-catId="'.$batch['sub_cat_id'].'" title="Edit" href="'.base_url('admin/add-batch/').$batch['id'].'"><i class="fa fa-edit"></i></a>
                        //     //             <a class="deleteData btn_delete" title="Delete" data-id="'.$batch['id'].'" data-table="batches"><i class="fa fa-trash"></i></a></p>';
                        // }else{
                        //     $action = '<p class="actions_wrap"><a class="btn_edit" title="Edit"><i class="fa fa-edit disabled"></i></a>
                        //               <a class=" btn_delete button_disbled_cursor"><i class="fa fa-trash disabled"></i></a></p>';
                        // }
                    }else{
                       $action = '<p class="actions_wrap"><a class="btn_edit" title="Edit"><i class="fa fa-edit disabled"></i></a>
                                  <a class=" btn_delete button_disbled_cursor"><i class="fa fa-trash disabled"></i></a></p>';
                    }
                   $name = $this->db_model->select_data('*','users use index (id)',array('id'=>$batch['admin_id']),1);
                    // print_r($name);
                     if($name){
                         if($name[0]['admin_id']==1 && $name[0]['super_admin'] == 1)
                         {
                             $added_by= $name[0]['name']."  (Super Admin) ";
                         }else{
                             $added_by = $name[0]['name']."  (Sub-Admin)";
                         }
                     // $added_by = $name[0]['name'];
                     }else{
                         $added_by = '';
                     }
                     if($batch['pay_mode']!='offline' &&  $batch['pay_mode']!='Online'){
                        $pay_mode = "";
                     }else{
                         $pay_mode =$batch['pay_mode'];
                     }
                    $dataarray[] = array(
                                '<input type="checkbox" class="checkOneRow" value="'.$batch['id'].'">',
                                $count,
                                $batch['batch_name'],
                                date('d-m-Y',strtotime($batch['start_date'])),
                                date('d-m-Y',strtotime($batch['end_date'])),
                                date('h:i A',strtotime($batch['start_time'])).' - '. date('h:i A',strtotime($batch['end_time'])),
                                $price,
                                $pay_mode,
                                $s_count,
                                $statusDrop,
                                $action,
                                $added_by
                    ); 
                    // $dataarray[] = array(
                    //             '<input type="checkbox" class="checkOneRow" value="'.$batch['id'].'">',
                    //             $count,
                    //             $batch['batch_name'],
                    //             date('d-m-Y',strtotime($batch['start_date'])),
                    //             date('d-m-Y',strtotime($batch['end_date'])),
                    //             date('h:i A',strtotime($batch['start_time'])).' - '. date('h:i A',strtotime($batch['end_time'])),
                    //             $price,
                    //             $s_count,
                    //             $statusDrop,
                    //             $action,
                    //             $added_by
                    // ); 
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('batches use index (id)',$cond,'','',$like,'','',$or_like);
    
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

    // =========================================================================
    //  Function: addbatch (extracted from line 1633)
    // =========================================================================
    function addbatch(){
    //  print_r($_FILES);
    //  die;
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('batch_name',TRUE))){
                $sched = $this->resolve_batch_schedule_for_form();
                if (!is_array($sched)) {
                    echo json_encode(array('status' => '2', 'msg' => $sched), JSON_UNESCAPED_SLASHES);
                    return;
                }
                $prevdata =  $this->db_model->select_data('id','batches use index (id)',array('batch_name'=>$this->input->post('batch_name',TRUE)),1);
                if($this->input->post('type',TRUE) == 'edit'){
                    if(empty($prevdata) || ($prevdata[0]['id'] == $this->input->post('batch_id',TRUE))){
                        $data_arr = array(
                            'batch_name'	=>	$this->input->post('batch_name',TRUE),
                            'start_date'	=>	$sched['start_ymd'],
                            'end_date'	=>	$sched['end_ymd'],
                            'start_time'	=>	$sched['start_time'],
                            'end_time'	=>	$sched['end_time'],
                        );
                        if ($sched['validity_months'] !== null) {
                            $data_arr['validity_months'] = $sched['validity_months'];
                        } else {
                            $data_arr['validity_months'] = 0;
                        }
                        //  print_r($_POST['batch_subject']);
                        // die();
						if(!empty($this->input->post('batchType',TRUE))){
							$data_arr['batch_type']=$this->input->post('batchType',TRUE);
						}
						if(!empty($this->input->post('batchPrice',TRUE))){
							$data_arr['batch_price']=$this->input->post('batchPrice',TRUE);
						}
						
						if(!empty($this->input->post('batchOfferPrice',TRUE))){
							$data_arr['batch_offer_price']=$this->input->post('batchOfferPrice',TRUE);
						}
                        if(!empty($this->input->post('batch_description',TRUE))){
							$data_arr['description']=$this->input->post('batch_description',TRUE);
						}
						if(!empty($this->input->post('category',TRUE))){
							$data_arr['cat_id']=$this->input->post('category',TRUE);
						}
						if(!empty($this->input->post('subcategory',TRUE))){
							$data_arr['sub_cat_id']=$this->input->post('subcategory',TRUE);
						}
						$data_arr['pay_mode'] = !empty($this->input->post('payMode', TRUE)) ? $this->input->post('payMode', TRUE) : 'Online';
						
						 //batch image upload
						if(isset($_FILES['batch_image']) && !empty($_FILES['batch_image']['name'])){
							$config['upload_path'] ='./uploads/batch_image/';
							$config['allowed_types'] = '*';
							$config['max_size']    = '0';		
				// 			$config['min_width'] = 450;
    //                         $config['min_height'] = 400;
				// 			$config['max_width'] = 520;
    //                         $config['max_height'] = 430;
							$this->load->library('upload', $config); 
							if ($this->upload->do_upload('batch_image')){
								$uploaddata = $this->upload->data();
								$pic = $uploaddata['raw_name'];
								$pic_ext = $uploaddata['file_ext'];
								$image_name = $pic.'_'.date('ymdHis').$pic_ext;
								rename('./uploads/batch_image/'.$pic.$pic_ext,'./uploads/batch_image/'.$image_name);
								$data_arr['batch_image'] = $image_name;
							}else{
								$resp = array('status'=>'0', 'msg' => $this->upload->display_errors());
								echo json_encode($resp,JSON_UNESCAPED_SLASHES);
								die();
							}
						}
                       
						
                        $data_arr['admin_id'] = (int)$this->resolve_owner_admin_id_for_current_user();
                        $data_arr = $this->security->xss_clean($data_arr);
                      
                        $ins = $this->db_model->update_data_limit('batches',$data_arr,array('id'=>$this->input->post('batch_id',TRUE)),1);

                        if($ins==true){

                            $batch_id = $this->input->post('batch_id');
                            $this->db_model->delete_data('batch_subjects',array('batch_id'=>$batch_id));
                            $data = $this->input->post();
                        
                            $default_teacher = $this->db_model->select_data('id','users',array('role'=>3),1,array('id','asc'));
                            if(!empty($default_teacher)){
                                $default_teacher_id = $default_teacher[0]['id'];
                                $all_subjects = $this->db_model->select_data('id','subjects');
                                $subject_ids = array();
                                if(!empty($all_subjects)){
                                    foreach($all_subjects as $sub){
                                        $subject_ids[] = (string)$sub['id'];
                                    }
                                }
                                $this->db_model->update_data_limit('users',array('teach_subject'=>json_encode($subject_ids)),array('id'=>$default_teacher_id),1);
                            }

                            for($i=0; $i < count($data['batch_subject']); $i++){      
                                $teacher_id = !empty($data['batch_teacher'][$i]) ? $data['batch_teacher'][$i] : (!empty($default_teacher) ? $default_teacher[0]['id'] : 0);
                                $bs = $data_arr['start_date'];
                                $be = $data_arr['end_date'];
                                $ssd = (isset($data['sub_start_date'][$i]) && $data['sub_start_date'][$i] !== '') ? date('Y-m-d', strtotime($data['sub_start_date'][$i])) : $bs;
                                $sed = (isset($data['sub_end_date'][$i]) && $data['sub_end_date'][$i] !== '') ? date('Y-m-d', strtotime($data['sub_end_date'][$i])) : $be;
                                $sst = (isset($data['sub_start_time'][$i]) && $data['sub_start_time'][$i] !== '') ? date('H:i:s', strtotime($data['sub_start_time'][$i])) : '00:00:00';
                                $set = (isset($data['sub_end_time'][$i]) && $data['sub_end_time'][$i] !== '') ? date('H:i:s', strtotime($data['sub_end_time'][$i])) : '23:59:59';
                                $subjectData = array(
                                    'batch_id'	=> $batch_id,
                                    'teacher_id' => $teacher_id,
                                    'subject_id' => $data['batch_subject'][$i],
                                    'chapter' => json_encode(json_decode($data['batch_chapter'],true)[$i]),
                                    'sub_start_date' => $ssd,
                                    'sub_end_date'	=> $sed,
                                    'sub_start_time'	=> $sst,
                                    'sub_end_time'	=> $set,
                                ); 
                               
                                $this->db_model->insert_data('batch_subjects',$subjectData);

                                $teacherData = $this->db_model->select_data('id,teach_batch,teach_subject','users use index (id)',array('id'=>$teacher_id),1);
                               
                                if(!empty($teacherData)){
                                    if(!empty($teacherData[0]['teach_batch'])){
                                        $newBatch = array_unique(array_merge(explode(',',$teacherData[0]['teach_batch']), array($batch_id)));
                                    }else{
                                        $newBatch = array($batch_id);
                                    }
                                   
                                    $ts_raw = isset($teacherData[0]['teach_subject']) ? $teacherData[0]['teach_subject'] : '';
                                    $ts_arr = !empty($ts_raw) ? json_decode((string)$ts_raw, true) : array();
                                    if (!is_array($ts_arr)) { $ts_arr = array(); }
                                    $ts_arr = array_map('strval', $ts_arr);
                                    $sub_id_str = (string)$data['batch_subject'][$i];
                                    if (!in_array($sub_id_str, $ts_arr, true)) {
                                        $ts_arr[] = $sub_id_str;
                                    }

                                    $this->db_model->update_data_limit('users',array('teach_batch'=>implode(',',$newBatch), 'teach_subject'=>json_encode(array_values($ts_arr))),array('id'=>$teacherData[0]['id']),1);
                                   
                                }
                            }
							
							// batch fecherd add
							if(!empty($data['batch_speci_heading'])){
								for($i=0; $i < count($data['batch_speci_heading']); $i++){     
								// 	$speci_heading = array(
								// 		'batch_id'	=> $batch_id,
								// 		'batch_specification_heading' => $data['batch_speci_heading'][$i],
								// 		'batch_fecherd' => '['.json_encode($data['batch_sub_fecherd'][$i]).']',
								// 	); 
								$speci_heading = array(
        								'batch_id'	=> $batch_id,
        								'batch_specification_heading' => $data['batch_speci_heading'][$i],
        								'batch_fecherd' => json_encode(json_decode($data['batch_sub_fecherd'],true)[$i]),
        							); 
                                   if(!empty($data['batch_speci_id'][$i])){
                                       $this->db_model->update_data_limit('batch_fecherd',$speci_heading,array('id'=>$data['batch_speci_id'][$i]));
                                   }else{
									$this->db_model->insert_data('batch_fecherd',$speci_heading);
							        }
								}
                            }
                            $this->persist_batch_course_tracking_from_post((int)$batch_id);
							
                            $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_batch_updated_msg'),'url' => base_url('admin/batch-manage'));
                        }else{
                            $resp = array('status'=>'0');
                        }
                    }else{
                        $resp = array('status'=>'2', 'msg' => $this->lang->line('ltr_batch_name_already_msg'));
                    }
                }else{
                    if(empty($prevdata)){
                        $data_arr = array(
                            'batch_name'	=>	$this->input->post('batch_name',TRUE),
                            'start_date'	=>	$sched['start_ymd'],
                            'end_date'	=>	$sched['end_ymd'],
                            'start_time'	=>	$sched['start_time'],
                            'end_time'	=>	$sched['end_time'],
                            'status'	=>	1,
                            'admin_id' => (int)$this->resolve_owner_admin_id_for_current_user()
                        );
                        if ($sched['validity_months'] !== null) {
                            $data_arr['validity_months'] = $sched['validity_months'];
                        } else {
                            $data_arr['validity_months'] = 0;
                        }
						if(!empty($this->input->post('batchType',TRUE))){
							$data_arr['batch_type']=$this->input->post('batchType',TRUE);
						}
						
						if(!empty($this->input->post('batchPrice',TRUE))){
							$data_arr['batch_price']=$this->input->post('batchPrice',TRUE);
						}
						
						if(!empty($this->input->post('batchOfferPrice',TRUE))){
							$data_arr['batch_offer_price']=$this->input->post('batchOfferPrice',TRUE);
						}
						
						if(!empty($this->input->post('batch_description',TRUE))){
							$data_arr['description']=$this->input->post('batch_description',TRUE);
						}
						if(!empty($this->input->post('category',TRUE))){
							$data_arr['cat_id']=$this->input->post('category',TRUE);
						}
						if(!empty($this->input->post('subcategory',TRUE))){
							$data_arr['sub_cat_id']=$this->input->post('subcategory',TRUE);
						}
						$data_arr['pay_mode'] = !empty($this->input->post('payMode', TRUE)) ? $this->input->post('payMode', TRUE) : 'Online';
						 //batch image upload
						if(isset($_FILES['batch_image']) && !empty($_FILES['batch_image']['name'])){
							$config['upload_path'] ='./uploads/batch_image/';
							$config['allowed_types'] = 'jpeg|jpg|png';
							$config['max_size']    = '0';		
							$this->load->library('upload', $config); 
							if ($this->upload->do_upload('batch_image')){
								$uploaddata = $this->upload->data();
								$pic = $uploaddata['raw_name'];
								$pic_ext = $uploaddata['file_ext'];
								$image_name = $pic.'_'.date('ymdHis').$pic_ext;
								rename('./uploads/batch_image/'.$pic.$pic_ext,'./uploads/batch_image/'.$image_name);
								$data_arr['batch_image'] = $image_name;
							}else{
								$resp = array('status'=>'0', 'msg' => $this->upload->display_errors());
								echo json_encode($resp,JSON_UNESCAPED_SLASHES);
								die();
							}
						}
                       
                        $data_arr = $this->security->xss_clean($data_arr);
                        $ins = $this->db_model->insert_data('batches',$data_arr);
                       
                        if($ins){
                            $batch_id = $this->db->insert_id();
                            $data = $this->input->post();
                            
                            $default_teacher = $this->db_model->select_data('id','users',array('role'=>3),1,array('id','asc'));
                            if(!empty($default_teacher)){
                                $default_teacher_id = $default_teacher[0]['id'];
                                $all_subjects = $this->db_model->select_data('id','subjects');
                                $subject_ids = array();
                                if(!empty($all_subjects)){
                                    foreach($all_subjects as $sub){
                                        $subject_ids[] = (string)$sub['id'];
                                    }
                                }
                                $this->db_model->update_data_limit('users',array('teach_subject'=>json_encode($subject_ids)),array('id'=>$default_teacher_id),1);
                            }

                            for($i=0; $i < count($data['batch_subject']); $i++){      
                                $teacher_id = !empty($data['batch_teacher'][$i]) ? $data['batch_teacher'][$i] : (!empty($default_teacher) ? $default_teacher[0]['id'] : 0);
                                $teacherData = $this->db_model->select_data('id,teach_batch,teach_subject','users use index (id)',array('id'=>$teacher_id),1);
                               
                                if(!empty($teacherData)){
                                    if(!empty($teacherData[0]['teach_batch'])){
                                        $newBatch = array_unique(array_merge(explode(',',$teacherData[0]['teach_batch']), array($batch_id)));
                                    }else{
                                        $newBatch = array($batch_id);
                                    }
                                   
                                    $ts_raw = isset($teacherData[0]['teach_subject']) ? $teacherData[0]['teach_subject'] : '';
                                    $ts_arr = !empty($ts_raw) ? json_decode((string)$ts_raw, true) : array();
                                    if (!is_array($ts_arr)) { $ts_arr = array(); }
                                    $ts_arr = array_map('strval', $ts_arr);
                                    $sub_id_str = (string)$data['batch_subject'][$i];
                                    if (!in_array($sub_id_str, $ts_arr, true)) {
                                        $ts_arr[] = $sub_id_str;
                                    }

                                    $this->db_model->update_data_limit('users',array('teach_batch'=>implode(',',$newBatch), 'teach_subject'=>json_encode(array_values($ts_arr))),array('id'=>$teacherData[0]['id']),1);
                                }

                                $bs = $data_arr['start_date'];
                                $be = $data_arr['end_date'];
                                $ssd = (isset($data['sub_start_date'][$i]) && $data['sub_start_date'][$i] !== '') ? date('Y-m-d', strtotime($data['sub_start_date'][$i])) : $bs;
                                $sed = (isset($data['sub_end_date'][$i]) && $data['sub_end_date'][$i] !== '') ? date('Y-m-d', strtotime($data['sub_end_date'][$i])) : $be;
                                $sst = (isset($data['sub_start_time'][$i]) && $data['sub_start_time'][$i] !== '') ? date('H:i:s', strtotime($data['sub_start_time'][$i])) : '00:00:00';
                                $set = (isset($data['sub_end_time'][$i]) && $data['sub_end_time'][$i] !== '') ? date('H:i:s', strtotime($data['sub_end_time'][$i])) : '23:59:59';
                                $subjectData = array(
                                    'batch_id'	=> $batch_id,
                                    'teacher_id' => $teacher_id,
                                    'subject_id' => $data['batch_subject'][$i],
                                    'chapter' => json_encode(json_decode($data['batch_chapter'],true)[$i]),
                                    'sub_start_date' => $ssd,
                                    'sub_end_date'	=> $sed,
                                    'sub_start_time'	=> $sst,
                                    'sub_end_time'	=> $set,
                                ); 

                                $this->db_model->insert_data('batch_subjects',$subjectData);
                            }
							// batch fecherd add
							if(!empty($data['batch_speci_heading'])){
								for($i=0; $i < count($data['batch_speci_heading']); $i++){     
								$speci_heading = array(
        								'batch_id'	=> $batch_id,
        								'batch_specification_heading' => $data['batch_speci_heading'][$i],
        								'batch_fecherd' => json_encode(json_decode($data['batch_sub_fecherd'],true)[$i]),
        							); 

									$this->db_model->insert_data('batch_fecherd',$speci_heading);
								}
                            }
                            $this->persist_batch_course_tracking_from_post((int)$batch_id);
                            $resp = array('status'=>'1', 'msg' => 'Batch added successfully.','url' => base_url('admin/batch-manage'));
                        }else{
                            $resp = array('status'=>'0');
                        }
                    }else{
                        $resp = array('status'=>'2', 'msg' => $this->lang->line('ltr_batch_name_already_msg'));
                    }
                }
                
            } 
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);  
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }  
    }

    // =========================================================================
    //  Function: batchdetails_table (extracted from line 1933)
    // =========================================================================
    function batchdetails_table($uid){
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
                $join = array('subjects',"subjects.subject_name like '%".$post['search']['value']."%' AND subjects.id = batch_subjects.subject_id");
            }else{
                $join = ''; 
            }
            
            $role = $this->session->userdata('uid');
            $cond = array('batch_subjects.teacher_id'=>$uid);
             
            if(isset($get['batch']) || isset($get['subject'])){
                if($get['batch']!='' && $get['subject']!=''){ 
                    $cond['batch_subjects.subject_id'] = $get['subject'];
                    $cond['batch_subjects.batch_id'] = $get['batch'];
                }else if($get['batch']!=''){
                    $cond['batch_subjects.batch_id'] = $get['batch'];
                }else if($get['subject']!=''){
                    $cond['batch_subjects.subject_id'] = $get['subject'];
                }
            }
            
            
            $batchSubjects = $this->db_model->select_data('batch_subjects.*','batch_subjects use index (id)',$cond,$limit,array('id','desc'),'',$join,'');
     //print_r($batchSubjects);die;
            if(!empty($batchSubjects)){
                foreach($batchSubjects as $sub){
                    $completedchaptr = json_decode($sub['chapter_status'],true);
                    if(!empty($completedchaptr)){
                        $dataIndx = implode(',',$completedchaptr);
                    }else{
                        $dataIndx = '';
                    }
    
                    $batchdata = $this->db_model->select_data('batch_name,start_time,end_time,status','batches use index (id)',array('id'=>$sub['batch_id']));
                    $subject_name = $this->db_model->select_data('subject_name','subjects use index (id)',array('id'=>$sub['subject_id']));
                    $chapter_ids = implode(',',json_decode($sub['chapter']));
                    $chapterdata = $this->db_model->select_data('id,chapter_name','chapters use index (id)',"id in ($chapter_ids)");
                    
                    $chapters = '';
                    
                    if(!empty($batchdata)){
                        if(!empty($chapterdata)){
                            $i = 0;
                            $completedDate = json_decode($sub['chapter_complt_date'],true);
                            foreach($chapterdata as $chapter){
                                $style = '';
                                $title = '';
                                if(!empty($completedchaptr) && in_array($chapter['id'],$completedchaptr)){
                                    $style = 'style="background-color:#73d872;"';
                                }
                                
                                if(!empty($completedDate) && array_key_exists($chapter['id'],$completedDate)){
                                    
                                    $title = 'Completed on '.$completedDate[$chapter['id']];
                                }
                                
                                $chapters .= '<p class="chapter_wrap" data-id="'.$sub['id'].'" '.$style.' data-chapter="'.$chapter['id'].'" title="'.$title.'"><span>'.$chapter['chapter_name'].'</span></p>';
                                $i++;
                            }
                        }
                       
                            
                            if($batchdata[0]['status']==1){
                                 $batchon = 2;
                            }else{
                                $batchon = 1;
                            }
                            if($role != 1){
                                $action = '<p class="actions_wrap">
                                    <a href="javascript:;" data-tcsid="'.$sub['subject_id'].'" data-tcbid="'.$sub['batch_id'].'" class="btn_view tc_progress_popup" title="View progress"><i class="fa fa-eye"></i></a>
                                    <a href="'.base_url().'teacher/student-details/'.$sub['batch_id'].'" data-tcsid="'.$sub['subject_id'].'" data-tcbid="'.$sub['batch_id'].'" class="btn_view student_details" title="View progress"><i class="fa fa-users" aria-hidden="true" title="Student Details"></i></a>
                                    <a class="edit_batchDetails btn_edit" data-id="'.$sub['id'].'" data-index="'.$dataIndx.'" data-batchon="'.$batchon.'"><i class="fa fa-edit" title="Edit"></i></a>
                                </p>';
                            }else{              
                                $action = '<p class="actions_wrap"><a href="javascript:;" data-tcsid="'.$sub['subject_id'].'" data-tcbid="'.$sub['batch_id'].'" class="btn_view tc_progress_popup" title="View progress"><i class="fa fa-eye"></i></a></p>';
                            }
                            $complt_date="";
                            if($sub['total_chapter_complt_date'] !='0000-00-00 00:00:00'){
                                $complt_date =date('d-m-Y h:i A',strtotime($sub['total_chapter_complt_date']));
                            }
                            $dataarray[] = array(
                                        $count,
                                        $batchdata[0]['batch_name'],
                                        date('h:i A',strtotime($batchdata[0]['start_time'])).' - '.date('h:i A',strtotime($batchdata[0]['end_time'])),
                                        date('d-m-Y',strtotime($sub['sub_start_date'])).' - '.date('d-m-Y',strtotime($sub['sub_end_date'])),
                                        date('h:i A',strtotime($sub['sub_start_time'])).' - '.date('h:i A',strtotime($sub['sub_end_time'])),
                                        $complt_date,
                                        ($subject_name)? $subject_name[0]['subject_name'] : '',
                                        $chapters,
                                        $action
                                    ); 
                       
                        $count++;
                    }
                      
                }
                 
                $recordsTotal = $this->db_model->countAll('batch_subjects use index (id)',$cond,'','','',$join,'');
                     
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

    // =========================================================================
    //  Function: getBatches (extracted from line 3246)
    // =========================================================================
    function getBatches(){
        $batch = $this->db_model->select_data('sudent_batchs.*','sudent_batchs',array('student_id'=>$_POST['sid']));
        if(empty($batch)){
            $bt =[];
        }else{
            $bt =[];
            foreach($batch as $btch){
                $batch_array = $this->db_model->select_data('id,batch_name','batches use index (id)',array('id'=>$btch['batch_id']))[0];
                array_push($bt,$batch_array);
            }
        }
        echo json_encode(array('status'=>1,'data'=>$bt),JSON_UNESCAPED_SLASHES);
    }

    // =========================================================================
    //  Function: change_student_batch (extracted from line 3534)
    // =========================================================================
    function change_student_batch(){  
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('batch_id',TRUE))){          
                $admin_id = $this->session->userdata('uid');
                $prevRecd = $this->db_model->select_data('batch_id','students use index (id)',array('admin_id'=>$admin_id,'id'=>$this->input->post('id',TRUE)),1);
                $updt = $this->db_model->update_data_limit('students',$this->security->xss_clean(array('batch_id'=>$this->input->post('batch_id',TRUE))),array('id'=>$this->input->post('id',TRUE)),1);
                if($updt){
                    if($prevRecd[0]['batch_id']!=$this->input->post('batch_id',TRUE)){
                        $this->db_model->update_with_increment('batches','no_of_student',array('id'=>$this->input->post('batch_id',TRUE)),'plus',1);
                        $this->db_model->update_with_increment('batches','no_of_student',array('id'=>$prevRecd[0]['batch_id']),'minus',1);
                    }
                    $resp = array('status'=>'1'); 
                }else{
                    $resp = array('status'=>'0'); 
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    // =========================================================================
    //  Function: resolve_batch_label (extracted from line 6305)
    // =========================================================================
    private function resolve_batch_label($batch_value){
        $batch_value = trim((string)$batch_value);
        if($batch_value === ''){
            return '';
        }

        if(ctype_digit($batch_value)){
            $batch = $this->db->select('batch_name')->from('batches')->where('id', (int)$batch_value)->limit(1)->get()->row_array();
            if(!empty($batch) && isset($batch['batch_name'])){
                return trim((string)$batch['batch_name']);
            }
        }

        return $batch_value;
    }

    // =========================================================================
    //  Function: batch_course_tracking_save (extracted from line 8042)
    // =========================================================================
    function batch_course_tracking_save(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if((int)$this->session->userdata('role') !== 1){
                echo json_encode(array('status'=>0,'msg'=>$this->lang->line('ltr_not_allowed_msg')));
                return;
            }
            $this->load->helper('course_progress');
            course_progress_ensure_schema($this->db);
            $batch_id = (int)$this->input->post('batch_id',TRUE);
            $admin_uid = (int)$this->resolve_owner_admin_id_for_current_user();
            if($batch_id <= 0){
                echo json_encode(array('status'=>0,'msg'=>'Invalid batch'));
                return;
            }
            $bchk = $this->db_model->select_data('id','batches use index (id)',array('id'=>$batch_id,'admin_id'=>$admin_uid),1);
            if(empty($bchk)){
                echo json_encode(array('status'=>0,'msg'=>'Batch not found'));
                return;
            }
            $course_id = (int)$this->input->post('course_id',TRUE);
            $attendance_enabled = (int)$this->input->post('attendance_enabled',TRUE) === 1 ? 1 : 0;
            $mandatory_attendance_pct = (float)$this->input->post('mandatory_attendance_pct',TRUE);
            $certificate_progress_enabled = (int)$this->input->post('certificate_progress_enabled',TRUE) === 1 ? 1 : 0;
            $certificate_min_progress_pct = (float)$this->input->post('certificate_min_progress_pct',TRUE);
            $video_weight_pct = (float)$this->input->post('video_weight_pct',TRUE);
            $enforce_progress_for_certificate = (int)$this->input->post('enforce_progress_for_certificate',TRUE) === 1 ? 1 : 0;
            $auto_raw = $this->input->post('auto_issue_certificate', TRUE);
            $auto_issue_certificate = ($auto_raw === null || $auto_raw === '') ? 1 : ((int)$auto_raw === 1 ? 1 : 0);
            if($mandatory_attendance_pct < 0){ $mandatory_attendance_pct = 0; }
            if($mandatory_attendance_pct > 100){ $mandatory_attendance_pct = 100; }
            if($certificate_min_progress_pct < 0){ $certificate_min_progress_pct = 0; }
            if($certificate_min_progress_pct > 100){ $certificate_min_progress_pct = 100; }
            if($video_weight_pct < 0){ $video_weight_pct = 0; }
            if($video_weight_pct > 100){ $video_weight_pct = 100; }
            $course_id_save = ($course_id > 0) ? $course_id : null;
            if($course_id_save !== null){
                $cchk = $this->db_model->select_data('id','courses use index (id)',array('id'=>$course_id_save,'admin_id'=>$admin_uid),1);
                if(empty($cchk)){
                    $course_id_save = null;
                }
            }
            $row = array(
                'admin_id'=>$admin_uid,
                'batch_id'=>$batch_id,
                'course_id'=>$course_id_save,
                'attendance_enabled'=>$attendance_enabled,
                'mandatory_attendance_pct'=>$mandatory_attendance_pct,
                'certificate_progress_enabled'=>$certificate_progress_enabled,
                'certificate_min_progress_pct'=>$certificate_min_progress_pct,
                'video_weight_pct'=>$video_weight_pct,
                'enforce_progress_for_certificate'=>$enforce_progress_for_certificate,
                'auto_issue_certificate'=>$auto_issue_certificate,
                'updated_at'=>date('Y-m-d H:i:s'),
            );
            $exist = $this->db_model->select_data('id','batch_course_tracking',array('batch_id'=>$batch_id),1);
            if(!empty($exist)){
                unset($row['batch_id']);
                $this->db->where('batch_id',$batch_id)->update('batch_course_tracking',$row);
            }else{
                $this->db->insert('batch_course_tracking',$row);
            }
            echo json_encode(array('status'=>1,'msg'=>'Progress & attendance settings saved'));
            return;
        }
        echo $this->lang->line('ltr_not_allowed_msg');
    }

    // =========================================================================
    //  Function: batch_data (extracted from line 13898)
    // =========================================================================
//     function batch_data(){
//          if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
//             $post = $this->input->post(NULL,TRUE);
            
//         $data['exam'] = $this->db_model->select_data('id,name,batch_id','exams  use index (id)',array('batch_id'=> $post['id'],'admin_id'=>$this->session->userdata('uid'),'type'=>1,'mock_sheduled_date <='=>date('Y-m-d')),'1',array('id','desc'));
	
// 		if(!empty($data['exam'])){
// 		$data['top_three'] = $this->db_model->select_data('*','mock_result  use index (id)',array('paper_id'=>$data['exam'][0]['id'],'mock_result.percentage >'=>0),'3',array('mock_result.percentage','desc'),'',array('students','students.id=mock_result.student_id'));

// 	   $data['good'] = $this->db_model->countAll('mock_result',array('paper_id'=>$data['exam'][0]['id'],'mock_result.percentage >='=>80));
	   
// 	   $data['poor'] = $this->db_model->countAll('mock_result',array('paper_id'=>$data['exam'][0]['id'],'mock_result.percentage <'=>60));
	   
// 	   $data['avarage'] = $this->db_model->countAll('mock_result',array('paper_id'=>$data['exam'][0]['id'],'mock_result.percentage <'=>80,'mock_result.percentage >='=>60));
// 		}
// 		$result = $this->load->view('admin/batch_data',$data,true);
// 	           echo json_encode(array('status'=>'1','data'=>$result));
//          }
//     }

    // =========================================================================
    //  Function: batch_data_teacher (extracted from line 13941)
    // =========================================================================
     function batch_data_teacher(){
         if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
            
        $data['exam'] = $this->db_model->select_data('id,name,batch_id','exams  use index (id)',array('batch_id'=> $post['id'],'type'=>1,'mock_sheduled_date <='=>date('Y-m-d')),'1',array('id','desc'));
	
		if(!empty($data['exam'])){
		$data['top_three'] = $this->db_model->select_data('*','mock_result  use index (id)',array('paper_id'=>$data['exam'][0]['id'],'mock_result.percentage >'=>0),'3',array('mock_result.percentage','desc'),'',array('students','students.id=mock_result.student_id'));

	   $data['good'] = $this->db_model->countAll('mock_result',array('paper_id'=>$data['exam'][0]['id'],'mock_result.percentage >='=>80));
	   
	   $data['poor'] = $this->db_model->countAll('mock_result',array('paper_id'=>$data['exam'][0]['id'],'mock_result.percentage <'=>60));
	   
	   $data['avarage'] = $this->db_model->countAll('mock_result',array('paper_id'=>$data['exam'][0]['id'],'mock_result.percentage <'=>80,'mock_result.percentage >='=>60));
		}
		$result = $this->load->view('teacher/batch_data',$data,true);
	           echo json_encode(array('status'=>'1','data'=>$result));
         }
    }

    // =========================================================================
    //  Function: batch_data_student (extracted from line 13961)
    // =========================================================================
    function batch_data_student(){
         if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
        $admin_id = $this->session->userdata('admin_id');
       	$uid = $this->session->userdata('uid');
		$batch_id = $post['id'];
		$batch_id_like = '"'.$post['id'].'"';
		$data['batch_details'] = $this->db_model->custom_slect_query("SELECT sudent_batchs.student_id, batches.* FROM `sudent_batchs` JOIN `batches` ON `batches`.`id` = `sudent_batchs`.`batch_id` WHERE `sudent_batchs`.`student_id` = ?", array((int) $uid));
		// $data['batch_details'] = $this->db_model->select_data('*', 'sudent_batchs',array('student_id' => $uid));
        $data['total_mock_test']=$this->db_model->countAll('exams use index (id)',array('admin_id'=>$admin_id,'status'=>1,'type'=>1,'mock_sheduled_date'=>date('Y-m-d'),'batch_id'=>$batch_id));
        $data['upcoming_mock_test']=$this->db_model->countAll('exams use index (id)',array('admin_id'=>$admin_id,'status'=>1,'type'=>1,'mock_sheduled_date >'=>date('Y-m-d'),'batch_id'=>$batch_id));
        
        $data['previous_mock_test']=$this->db_model->countAll('exams use index (id)',array('admin_id'=>$admin_id,'status'=>1,'type'=>1,'mock_sheduled_date <'=>date('Y-m-d'),'batch_id'=>$batch_id));
		$data['total_homework']=$this->db_model->countAll('homeworks use index (id)',array('admin_id'=>$admin_id,'batch_id'=>$batch_id));
		
		$data['today_homework']=$this->db_model->countAll('homeworks use index (id)',array('admin_id'=>$admin_id,'batch_id'=>$batch_id,'date'=>date('Y-m-d')));
		$data['previous_homework']=$this->db_model->countAll('homeworks use index (id)',array('admin_id'=>$admin_id,'batch_id'=>$batch_id,'date <'=>date('Y-m-d')));
		
		$data['total_extra_class'] = 0;
		$data['total_previous_class'] = 0;
		$data['total_upcoming_class'] = 0;
		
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
		
		$data['paper_list'] = $this->db_model->select_data('id,name,time_duration,total_question,mock_sheduled_date,mock_sheduled_time','exams use index (id)',array('type'=>1,'admin_id'=>$this->session->userdata('admin_id'),'status'=>1,'batch_id'=>$this->session->userdata('batch_id'),'mock_sheduled_date >='=>date('Y-m-d')),'1',array('mock_sheduled_time','desc'));
		
		$result = $this->load->view('student/dashboard_student',$data,true);
	           echo json_encode(array('status'=>'1','data'=>$result));
         }
    }

    // =========================================================================
    //  Function: single_batchdata (extracted from line 14110)
    // =========================================================================
    function single_batchdata(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
           $join = array('subjects', 'batch_subjects.subject_id = subjects.id');
             $subject_data = $this->db_model->select_data('subjects.id,subjects.subject_name','batch_subjects use index (id)',array('batch_id'=>$post['batch_id'],'status'=> 1),'','','',$join);
           
               if($subject_data){
                   foreach($subject_data as $sub){
                      
	                $action = '<option value="'.$sub['id'].'">'.$sub['subject_name'].'</option>';
	   
	                $output = array(
                    "status" => 1,
                    "data" => $action
                    );
                }
            }else{
                
                $action = '<option value="">'.$this->lang->line('ltr_no_result').'</option>';
                $output = array(
                    "status" => 0,
                    "data" => ''
                );
            }
        
         echo json_encode($output,JSON_UNESCAPED_SLASHES);
         
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
        }

    // =========================================================================
    //  Function: my_batchcourse (extracted from line 14142)
    // =========================================================================
        function my_batchcourse(){

        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
            if($post){
           $this->session->set_userdata(array('batch_id' => $post['id']));
                $output = array(
                    "status" => 1
                );
            }else{
                 $output = array(
                    "status" => 0
                    );
            }
	        echo json_encode($output,JSON_UNESCAPED_SLASHES);
         
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    // =========================================================================
    //  Function: get_batchPrice (extracted from line 14445)
    // =========================================================================
        function get_batchPrice(){
         
            if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
                $post = $this->input->post(NULL,TRUE);
                 $batch_data = $this->db_model->select_data('id,batch_offer_price,batch_type','batches use index (id)',array('id'=>$post['batch_id'],'status'=> 1));
               
                   if($batch_data){
                       foreach($batch_data as $batch){
                          
                        // $action = '<option value="'.$batch['id'].'">'.$batch['batch_price'].'</option>';
           
                        $output = array(
                        "status" => 1,
                        "data" => array('id'=>$batch['id'],'price'=>$batch['batch_offer_price'],'batch_type'=>$batch['batch_type'])
                        );
                    }
                }else{
                    
                    // $action = '<option value="">'.$this->lang->line('ltr_no_result').'</option>';
                    $output = array(
                        "status" => 0,
                        "data" => array()
                    );
                }
            
             echo json_encode($output,JSON_UNESCAPED_SLASHES);
             
            }else{
                echo $this->lang->line('ltr_not_allowed_msg');
            } 
            }

    // =========================================================================
    //  Function: get_batch_subjects (extracted from line 15303)
    // =========================================================================
    public function get_batch_subjects() {
        // Set JSON header first
        header('Content-Type: application/json');
        
        // Disable CodeIgniter database error display
        $this->db->db_debug = FALSE;
        
        // Disable PHP error display
        ini_set('display_errors', 0);
        error_reporting(0);
        
        // Clear output buffer
        if (ob_get_level()) ob_clean();
        
        try {
            $batch_id = $this->input->post('batch_id');
            $teacher_id = $this->session->userdata('uid');
            
            if (empty($batch_id)) {
                echo json_encode(['status' => '0', 'html' => '<option value="">Batch ID required</option>'], JSON_UNESCAPED_SLASHES);
                exit;
            }
            
            if (empty($teacher_id)) {
                echo json_encode(['status' => '0', 'html' => '<option value="">Session expired. Please login again.</option>'], JSON_UNESCAPED_SLASHES);
                exit;
            }
            
            $this->db->select('s.id, s.subject_name');
            $this->db->from('batch_subjects bs');
            $this->db->join('subjects s', 'bs.subject_id = s.id');
            $this->db->where('bs.batch_id', $batch_id);
            $this->db->where('bs.teacher_id', $teacher_id);
            $this->db->where('s.status', 1);
            $this->db->order_by('s.subject_name', 'ASC');
            $query = $this->db->get();
            
            // Check for database errors
            $db_error = $this->db->error();
            if (!empty($db_error['message'])) {
                echo json_encode(['status' => '0', 'html' => '<option value="">Database error</option>', 'message' => $db_error['message']], JSON_UNESCAPED_SLASHES);
                exit;
            }
            
            $html = '<option value="">Choose a subject...</option>';
            if ($query && $query->num_rows() > 0) {
                foreach ($query->result() as $row) {
                    $html .= '<option value="'.$row->id.'">'.html_escape($row->subject_name).'</option>';
                }
                echo json_encode(['status' => '1', 'html' => $html], JSON_UNESCAPED_SLASHES);
            } else {
                // Fallback 1: Some installs have incorrect teacher_id mapping in batch_subjects.
                $this->db->select('s.id, s.subject_name');
                $this->db->from('batch_subjects bs');
                $this->db->join('subjects s', 'bs.subject_id = s.id');
                $this->db->where('bs.batch_id', $batch_id);
                $this->db->order_by('s.subject_name', 'ASC');
                $batch_only_query = $this->db->get();

                $batch_only_error = $this->db->error();
                if (empty($batch_only_error['message']) && $batch_only_query && $batch_only_query->num_rows() > 0) {
                    foreach ($batch_only_query->result() as $row) {
                        $html .= '<option value="'.$row->id.'">'.html_escape($row->subject_name).'</option>';
                    }
                    echo json_encode(['status' => '1', 'html' => $html], JSON_UNESCAPED_SLASHES);
                    exit;
                }

                // Fallback: use teacher's assigned subjects from session when batch_subjects mapping is missing
                $subject_ids_csv = (string)$this->session->userdata('subject_id');
                $subject_ids = array_values(array_filter(array_map('intval', explode(',', $subject_ids_csv))));
                
                if (!empty($subject_ids)) {
                    $this->db->select('id, subject_name');
                    $this->db->from('subjects');
                    $this->db->where_in('id', $subject_ids);
                    $this->db->where('status', 1);
                    $this->db->order_by('subject_name', 'ASC');
                    $fallback_query = $this->db->get();
                    
                    $fallback_error = $this->db->error();
                    if (empty($fallback_error['message']) && $fallback_query && $fallback_query->num_rows() > 0) {
                        foreach ($fallback_query->result() as $row) {
                            $html .= '<option value="'.$row->id.'">'.html_escape($row->subject_name).'</option>';
                        }
                        echo json_encode(['status' => '1', 'html' => $html], JSON_UNESCAPED_SLASHES);
                        exit;
                    }
                }
                
                echo json_encode([
                    'status' => '0',
                    'html' => '<option value="">No subjects available</option>',
                    'message' => 'No subject mapping found for batch '.$batch_id.' and teacher '.$teacher_id
                ], JSON_UNESCAPED_SLASHES);
            }
        } catch (Exception $e) {
            echo json_encode(['status' => '0', 'html' => '<option value="">Error</option>', 'message' => $e->getMessage()], JSON_UNESCAPED_SLASHES);
        }
        exit;
    }

} // End class BatchAjax
