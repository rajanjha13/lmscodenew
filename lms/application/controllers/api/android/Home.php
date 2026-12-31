<?php
defined('BASEPATH') OR exit('No direct script access allowed');
class Home extends CI_Controller {
    function __construct()
    {
        error_reporting(0);
        parent::__construct();
        $timezoneDB = $this->db_model->select_data('timezone','site_details',array('id'=>1));
        if(isset($timezoneDB[0]['timezone']) && !empty($timezoneDB[0]['timezone'])){
            date_default_timezone_set($timezoneDB[0]['timezone']);
        }
		
		$this->load->helper('language');
		$this->lang->load('english_lang', 'english');

        $this->load->model('Device_model');
        // Shared read-only enrolment checks; legacy routes keep their current response shape.
        $this->load->library('batch_service');

        $this->enforce_student_access();
    }

    private function enforce_student_access(){
        $method = $this->router->fetch_method();
        $public_methods = array('login','login_with_onesignal','chekLogin','app_sync_state','mark_attendance','logout','student_registration','general_setting','checkLanguage','get_batch_fee','get_banner_images','app_version','update_player_id','reset_password','forgot_password','check_batch','update_last_login','last_login_time','checkActiveLiveClass','checkActiveLiveClassJetsi','getLiveClassData','getActiveLiveClassesAllBatches','teacher_login','teacher_get_doubts','teacher_reply_doubt');
        if(in_array($method, $public_methods, true)){
            return;
        }
        $data = $_REQUEST;
        $student_id = '';
        if(isset($data['student_id'])){
            $student_id = trim($data['student_id']);
        }else if(isset($data['uid'])){
            $student_id = trim($data['uid']);
        }else if(isset($data['user_id'])){
            $student_id = trim($data['user_id']);
        }
        if($student_id === ''){
            // Temporary compatibility for older pre-v47 Android apps that omit student_id
            // on read-only subject/chapter/material endpoints. Updated apps always send student_id + token.
            $legacy_readonly_methods = array('get_chapter','view_subject_list','get_subject','video_lecture','list_book_notes_paper','get_syllabus_data','notices','Homework','extraClass','getTopScorer','viewVacancy');
            if(in_array($method, $legacy_readonly_methods, true)){
                return;
            }
            echo json_encode(array('status'=>'false','msg'=>'Authentication required.'));
            exit;
        }
        $student = $this->db_model->select_data('id,status,login_status,token,token_hash,app_version','students use index (id)',array('id'=>$student_id),1);
        if(empty($student) || $student[0]['status'] != '1'){
            $this->force_logout_student_session($student_id);
            echo json_encode(array('status'=>'false','msg'=>'ID suspended by admin. Please contact support.'));
            exit;
        }
        if((int)$student[0]['login_status'] !== 1){
            echo json_encode(array('status'=>'false','msg'=>$this->lang->line('ltr_logout')));
            exit;
        }
        
        // Security: IDOR Protection. Validate per-device token (supports single/dual/multi_login).
        // Temporary compatibility for older pre-v47 Android apps that either omit `token` on
        // content endpoints or overwrite `token` with their FCM/OneSignal push token.
        $token = isset($data['token']) ? trim($data['token']) : '';
        $token_hash = isset($student[0]['token_hash']) ? (string)$student[0]['token_hash'] : '';
        $legacy_token = (string)$student[0]['token'];
        $app_ver = (int)($student[0]['app_version'] ?? 0);
        $is_legacy_app = ($app_ver < 47);

        $valid_token = ($token !== '' && isset($this->Device_model) && method_exists($this->Device_model, 'validate_student_token'))
            ? $this->Device_model->validate_student_token((int)$student_id, $token, 0, $token_hash, $legacy_token)
            : ($token !== '' && ($token_hash !== '' ? hash_equals($token_hash, hash('sha256', $token)) : ($legacy_token !== '' && hash_equals($legacy_token, $token))));

        if(!$valid_token && !$is_legacy_app){
            echo json_encode(array('status'=>'false','msg'=>$this->lang->line('ltr_logout')));
            exit;
        }
        if($token !== '' && $valid_token && $token_hash === ''){
            $this->db->where('id', (int)$student_id)->update('students', array('token_hash' => hash('sha256', $token), 'token' => ''));
        }

        if(isset($data['batch_id'])){
            $batchRaw = trim((string)$data['batch_id']);
            if($batchRaw !== ''){
                $parts = preg_split('/[^0-9]+/', $batchRaw);
                $batch_id = 0;
                foreach($parts as $part){
                    if($part !== ''){
                        $batch_id = (int)$part;
                        if($batch_id > 0){
                            break;
                        }
                    }
                }
                if($batch_id > 0 && !$this->has_active_batch_access((int)$student_id, $batch_id)){
                    echo json_encode(array('status'=>'false','msg'=>'Course access removed or expired.'));
                    exit;
                }
            }
        }
    }

    private function force_logout_student_session($student_id){
        $student_id = (int)$student_id;
        if($student_id <= 0){
            return;
        }
        $this->db_model->update_data_limit('students use index (id)',array('login_status'=>0),array('id'=>$student_id),1);
        if($this->db->table_exists('devices')){
            $this->db->where('student_id', $student_id);
            $this->db->delete('devices');
        }
    }

    private function safe_device_check_login_allowed($student_id, $device_id, $is_web = 0){
        $student_id = (int)$student_id;
        $device_id = trim((string)$device_id);
        $is_web = (int)$is_web;
        if($student_id <= 0 || $device_id === ''){
            return array('allowed' => true);
        }
        if(!isset($this->Device_model) || !method_exists($this->Device_model, 'check_login_allowed')){
            return array('allowed' => true);
        }
        try{
            $allowed = $this->Device_model->check_login_allowed($student_id, $device_id, $is_web);
            if(!is_array($allowed) || !isset($allowed['allowed'])){
                return array('allowed' => true);
            }
            return $allowed;
        }catch(Exception $e){
            return array('allowed' => true);
        }
    }

    private function safe_device_register_session($payload = array()){
        if(!isset($this->Device_model) || !method_exists($this->Device_model, 'register_device')){
            return;
        }
        try{
            $this->Device_model->register_device($payload);
        }catch(Exception $e){
            return;
        }
    }

    private function safe_device_logout_session($student_id, $device_id = null, $is_web = 0){
        $student_id = (int)$student_id;
        $is_web = (int)$is_web;
        if($student_id <= 0){
            return;
        }
        if(!isset($this->Device_model) || !method_exists($this->Device_model, 'logout_device')){
            return;
        }
        try{
            $this->Device_model->logout_device($student_id, $device_id, $is_web);
        }catch(Exception $e){
            return;
        }
    }

    private function safe_get_active_device_count($student_id){
        $student_id = (int)$student_id;
        if($student_id <= 0){
            return 0;
        }
        if(!isset($this->Device_model) || !method_exists($this->Device_model, 'get_active_device_count')){
            return 0;
        }
        try{
            return (int)$this->Device_model->get_active_device_count($student_id);
        }catch(Exception $e){
            return 0;
        }
    }

    private function get_active_enrolled_batches($student_id){
        return $this->batch_service->get_active_enrolled_batches($student_id);
    }

    private function has_active_batch_access($student_id, $batch_id){
        return $this->batch_service->has_active_batch_access($student_id, $batch_id);
    }
	function general_settings($key_text=''){
		static $cache = array();
		$k = (string) $key_text;
		if (array_key_exists($k, $cache)) {
			return $cache[$k];
		}
		$data = $this->db_model->select_data('velue_text','general_settings',array('key_text'=>$k),1);
		$cache[$k] = (!empty($data) && isset($data[0]['velue_text'])) ? $data[0]['velue_text'] : '';
		return $cache[$k];
	}
	
	function general_setting($key_text=''){
	    $data=array();
	    $data['languageName']=$this->general_settings('language_name');
	    $data['currencyCode']=$this->general_settings('currency_code');
	    $data['currencyDecimalCode']=$this->general_settings('currency_decimal_code');
	    $data['paymentType']=$this->general_settings('payment_type');
	    $data['razorpayKeyId']=$this->general_settings('razorpay_key_id');
	    $data['paypalClientId']=$this->general_settings('paypal_client_id');
		$arr = array(
                    'status'=>'true',
                    'data'=>$data
                        );
        echo json_encode($arr);
	}
	
    function chekLogin(){
        $data = $_REQUEST;
        if(isset($data['student_id'])){
            $student_id = trim($data['student_id']);
            $token = isset($data['token']) ? trim($data['token']) : '';
            $studentDetails = $this->db_model->select_data('id,admin_id,name,email,enrollment_id,contact_no,image,admission_date,app_version,login_status,status,token,token_hash','students use index (id)',array('id'=>$student_id),1);
            if(empty($studentDetails)){
                $arr = array('status'=>'false','msg'=>$this->lang->line('ltr_logout'));
            }else{
                $student = $studentDetails[0];
                $appVer = (int)($student['app_version'] ?? 0);
                $tokenHash = (string)($student['token_hash'] ?? '');
                $legacyTok = (string)($student['token'] ?? '');
                $tokenOk = true;
                if ($token !== '' && $appVer >= 47) {
                    $tokenOk = (isset($this->Device_model) && method_exists($this->Device_model, 'validate_student_token'))
                        ? $this->Device_model->validate_student_token((int)$student_id, $token, 0, $tokenHash, $legacyTok)
                        : ($tokenHash !== '' ? hash_equals($tokenHash, hash('sha256', $token)) : ($legacyTok !== '' && hash_equals($legacyTok, $token)));
                }
                if($student['status'] != '1'){
                    $this->force_logout_student_session($student_id);
                    $arr = array('status'=>'false','msg'=>'ID suspended by admin. Please contact support.');
                }else if(!$tokenOk){
                    $arr = array('status'=>'false','msg'=>$this->lang->line('ltr_logout'));
                }else if((int)$student['login_status'] !== 1){
                    $arr = array('status'=>'false','msg'=>$this->lang->line('ltr_logout'));
                }else{
                    $activeBatches = $this->get_active_enrolled_batches($student_id);
                    $activeIds = array();
                    $primaryBatchName = '';
                    if(!empty($activeBatches)){
                        foreach($activeBatches as $idx => $batch){
                            $activeIds[] = $batch['id'];
                            if($idx === 0){
                                $primaryBatchName = $batch['batch_name'];
                            }
                        }
                    }
                    $batchIdValue = !empty($activeIds) ? implode(',', $activeIds) : '';
                    $studentData = array(
                        'studentId' => $student['id'],
                        'userEmail' => $student['email'],
                        'fullName' => $student['name'],
                        'enrollmentId' => $student['enrollment_id'],
                        'image' => nexedu_profile_avatar_url(),
                        'mobile' => $student['contact_no'],
                        'versionCode' => $student['app_version'],
                        'batchId' => $batchIdValue,
                        'batchName' => $primaryBatchName,
                        'adminId' => $student['admin_id'],
                        'paymentType' => $this->general_settings('payment_type'),
                        'admissionDate' => date('d-m-Y',strtotime($student['admission_date'])),
                        'languageName' => $this->general_settings('language_name')
                    );
                    // Record daily attendance for all active batches on app open
                    $this->nex_record_daily_attendance((int)$student['id'], $activeIds, 'app');

                    $arr = array(
                        'status'=>'true',
                        'msg'=>$this->lang->line('ltr_login_continue'),
                        'languageName' => $this->general_settings('language_name'),
                        'studentData' => $studentData
                    );
                }
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            ); 
        }
        echo json_encode($arr);
    }
    function login(){
        $data = $_REQUEST;
        if(isset($data['username']) && isset($data['password'])){
            $uname = trim($data['username']);
            $pass = trim($data['password']);
            $version = isset($data['versionCode']) && trim((string)$data['versionCode']) !== '' ? trim((string)$data['versionCode']) : '35';
            $token = isset($data['token']) && trim((string)$data['token']) !== '' ? trim((string)$data['token']) : (isset($data['player_id']) && trim((string)$data['player_id']) !== '' ? trim((string)$data['player_id']) : bin2hex(random_bytes(16)));
            $enroll_id = strtoupper($uname);

            $this->load->library('LoginThrottleService');
            $login_ip = (string) $this->input->ip_address();
            if ($this->loginthrottleservice->isBlocked($enroll_id, $login_ip)) {
                echo json_encode(array(
                    'status' => 'false',
                    'msg' => 'Too many sign-in attempts. Please try again in 15 minutes.'
                ));
                return;
            }
           
            if(!filter_var($enroll_id, FILTER_VALIDATE_EMAIL)){
                    $stud_cond = array('enrollment_id'=>$enroll_id,'password'=>$pass);
                }else{      
                    $stud_cond = array('email'=>$enroll_id,'password'=>$pass);
                }
            $studentDetails = nex_login_rows($this,'*','students use index (id)',$stud_cond,1);
           
            if(!empty($studentDetails)){
                if($studentDetails[0]['status'] == '1'){
                    $device_id = !empty($data['device_id']) ? trim($data['device_id']) : $token;
                    $device_name = !empty($data['device_name']) ? trim($data['device_name']) : 'Android Device';
                    $device_os = !empty($data['device_os_version']) ? trim($data['device_os_version']) : 'Android';

                    $allowed = $this->safe_device_check_login_allowed((int)$studentDetails[0]['id'], $device_id, 0);
                    if(isset($allowed['allowed']) && $allowed['allowed'] === false){
                        echo json_encode(array('status' => 'false', 'msg' => $allowed['msg']));
                        return;
                    }

                    $today = date('Y-m-d');
                    $enrolled_rows = $this->db_model->select_data('batch_id','sudent_batchs',array('student_id'=>$studentDetails[0]['id']));
                    $enrolled_ids = array();
                    if(!empty($enrolled_rows)){
                        foreach($enrolled_rows as $enrolled_row){
                            $currentBatchId = (int)$enrolled_row['batch_id'];
                            if($currentBatchId > 0){
                                $enrolled_ids[] = $currentBatchId;
                            }
                        }
                    }
                    $enrolled_ids = array_values(array_unique($enrolled_ids));
                    $batch_details = array();
                    if(!empty($enrolled_ids)){
                        $batch_ids_csv = implode(',',$enrolled_ids);
                        $batch_cond = "id in ($batch_ids_csv) AND status='1' AND (end_date IS NULL OR end_date IS NULL OR end_date='0000-00-00' OR end_date >= '$today')";
                        $batch_details = $this->db_model->select_data('id,batch_name,batch_type','batches use index (id)',$batch_cond,'',array('id','desc'));
                    }
                    $active_batch_ids = array();
                    $primary_batch_name = '';
                    if(!empty($batch_details)){
                        foreach($batch_details as $idx => $batch_row){
                            $active_batch_ids[] = $batch_row['id'];
                            if($idx === 0){
                                $primary_batch_name = $batch_row['batch_name'];
                            }
                        }
                    }
                    $batch_id_value = !empty($active_batch_ids) ? implode(',',$active_batch_ids) : '';
                    $primary_batch_id = !empty($active_batch_ids) ? $active_batch_ids[0] : 0;
                    // if(!empty($batch_details)){
                        $studentData = array(
                            'studentId' => $studentDetails[0]['id'], 
                            'userEmail' => $studentDetails[0]['email'],
                            'fullName' => $studentDetails[0]['name'],
                            'enrollmentId' => $studentDetails[0]['enrollment_id'],
                            'image' => nexedu_profile_avatar_url(),
                            'mobile' => $studentDetails[0]['contact_no'],
                            'versionCode' => $studentDetails[0]['app_version'],
                            'batchId' => $batch_id_value,
                            'batchName'=>$primary_batch_name,
                            'adminId' => $studentDetails[0]['admin_id'],
							'paymentType' => $this->general_settings('payment_type'),
                            'admissionDate' => date('d-m-Y',strtotime($studentDetails[0]['admission_date'])),
							'languageName'=>$this->general_settings('language_name')
                        );
						
                        $fee_details = array();
                        if(!empty($primary_batch_id)){
                            $fee_details = $this->db_model->select_data('*','student_payment_history',array('student_id'=>$studentDetails[0]['id'],'batch_id'=>$primary_batch_id));
                        }
					
						    $studentData['transactionId'] = !empty($fee_details[0]['transaction_id'])?$fee_details[0]['transaction_id']:'';
					
        				$studentData['amount'] = !empty($fee_details[0]['amount'])?$fee_details[0]['amount']:'';
                        //update app version and login status                  
                        $this->db_model->update_data_limit('students use index (id)',array('login_status'=>1,'app_version'=>$version,'token_hash'=>hash('sha256', $token),'token'=>''),array('id'=>$studentDetails[0]['id']),1);
                        $this->safe_device_register_session(array(
                            'student_id' => $studentDetails[0]['id'],
                            'name' => $studentDetails[0]['name'],
                            'contact_no' => $studentDetails[0]['contact_no'],
                            'email' => $studentDetails[0]['email'],
                            'device_os_version' => $device_os,
                            'device_name' => $device_name,
                            'device_id' => $device_id,
                            'token_hash' => hash('sha256', $token),
                            'app_version' => $version,
                            'is_web' => 0
                        ));
                        // Record daily attendance for all active batches on login
                        $this->nex_record_daily_attendance((int)$studentDetails[0]['id'], $active_batch_ids, 'app');

                        $arr = array(
                                'studentData' => $studentData,
                                'status' => 'true',
                                'msg' => $this->lang->line('ltr_welcome').' '.$studentDetails[0]['name']
                            );
                        $this->loginthrottleservice->clear($enroll_id, $login_ip);
                    // }else{
                    //     $arr = array('status' => 'false', 'msg'=>$this->lang->line('ltr_batch_in_msg'));
                    // }
                }else{
                    $arr = array('status' => 'false', 'msg'=>$this->lang->line('ltr_contact_to_admin_msg'));
                }
            }else{
                $this->loginthrottleservice->recordFailure($enroll_id, $login_ip);
                $arr = array('status' => 'false', 'msg'=> $this->lang->line('ltr_invalid_c'));
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            ); 
        }
        echo json_encode($arr);
    }
	function logout(){
        $data = $_REQUEST;
        if(isset($data['student_id'])){
                        $student_id = (int)$data['student_id'];
                        if($student_id <= 0){
                                echo json_encode(array('status'=>'false','msg'=>$this->lang->line('ltr_missing_parameters_msg')));
                                return;
                        }
                    $device_id = !empty($data['device_id']) ? trim($data['device_id']) : (!empty($data['token']) ? trim($data['token']) : null);
                    $this->safe_device_logout_session($student_id, $device_id, 0);

                    $remaining = $this->safe_get_active_device_count($student_id);
                    $nextLoginStatus = ($remaining > 0) ? 1 : 0;
                    $ins = $this->db_model->update_data_limit('students use index (id)',array('login_status'=>$nextLoginStatus),array('id'=>$student_id),1);
            if($ins){
                 $arr =	array('status'=>'true','msg'=>$this->lang->line('ltr_logged_out'));
            }else{
                 $arr =	array('status'=>'false','msg'=>$this->lang->line('ltr_failed_out'));
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            ); 
        }
       	echo json_encode($arr);
    }
	
	function student_registration(){
            $data = $_REQUEST;
			// Do not persist registration request payloads for debugging. They can
			// include passwords and offer no value after the request is handled.
			if(!empty($data['name']) && !empty($data['email']) && !empty($data['mobile'])){
			    
			        // Security: Anti-Spam Registration Validation
                    $name_raw = trim((string)$data['name']);
                    if (preg_match('#https?://#i', $name_raw) || preg_match('#bit\.ly|t\.co|goo\.gl|tinyurl#i', $name_raw)) {
                        echo json_encode(array('status' => 'false', 'msg' => 'Invalid name. URLs are not allowed.'));
                        return;
                    }
                    if (!preg_match('/^[\p{L}\p{M}\s.\'\-]{2,80}$/u', $name_raw)) {
                        echo json_encode(array('status' => 'false', 'msg' => 'Name must be 2-80 characters and contain only letters and spaces.'));
                        return;
                    }
                    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                        echo json_encode(array('status' => 'false', 'msg' => 'Please enter a valid email address.'));
                        return;
                    }
                    $admin_ids = 1;
					
                    $prevRecd = $this->db_model->select_data('id,admin_id','students',array('email'=>$data['email'], 'contact_no'=>$data['mobile']));
                    $prevEmail = $this->db_model->select_data('id','students',array('email'=>$data['email']));
                    $prevMobile = $this->db_model->select_data('id','students',array('contact_no'=>$data['mobile']));
                        $adm_id =$this->db_model->select_data('*','batches use index (id)',array('id'=>$data['batch_id']),1);
                    if(!empty($prevEmail)){
                        $arr = array(
                            'status'=>'false',
                            'msg'=>$this->lang->line('ltr_email_already_msg')
                        );
                    }else if(empty($prevRecd) && !empty($prevMobile)){
                        $arr = array(
                            'status'=>'false',
                            'msg'=>$this->lang->line('ltr_mobile_already_msg')
                        );
                    }else if(empty($prevRecd)){
						$pass_in = isset($data['password']) ? trim((string)$data['password']) : '';
						$pass_cf = isset($data['password_confirm']) ? trim((string)$data['password_confirm']) : '';
						$use_chosen_password = ($pass_in !== '' || $pass_cf !== '');
						if ($use_chosen_password) {
							if (strlen($pass_in) < 8 || $pass_in !== $pass_cf) {
								echo json_encode(array('status'=>'false', 'msg'=>'Password must be at least 8 characters and must match confirmation.'));
								return;
							}
						}
						$siteData = array();
						$siteData['word_for_enroll'] = $this->common->enrollWord;
                        $admin_id = 1;
						$data_arr['admin_id'] =$admin_id;      
						$data_arr['login_status'] = 0;
						$lastrecord = $this->db_model->select_data('id','students use index (id)',array('admin_id'=>$admin_id),1,array('id','desc'));             
						if(!empty($lastrecord)){
							$last_id = $lastrecord[0]['id'];
						}else{
							$last_id = 0;
						}
						
						$enrolid = $siteData['word_for_enroll'].$admin_id.$last_id.rand(10,100);
						if ($use_chosen_password) {
							$password_plain = $pass_in;
						} else {
							$password_plain = $siteData['word_for_enroll'].$admin_id.$last_id.rand(1000,5000);
						}
						$data_arr['name'] = $data['name'];
						$data_arr['email'] = $data['email'];
						$data_arr['batch_id'] = $data['batch_id'];
						$data_arr['added_by'] = 'student';
						$data_arr['status'] = 1;
						$data_arr['enrollment_id'] = $enrolid;
						$data_arr['password'] = nex_hash_password($password_plain);
						$data_arr['admission_date'] = date('Y-m-d');
						$data_arr['image']='student_img.png';
						$data_arr['contact_no']=$this->input->post('mobile',TRUE);
						//update app version and login status
						$data_arr['login_status']= 1;
						$data_arr['last_login_app']= date("Y-m-d H:i:s");
						$data_arr['app_version']= !empty($data['versionCode'])? trim($data['versionCode']):'';
						$data_arr['token']= !empty($data['token'])? trim($data['token']):'';
						$data_arr['ip_address']= $this->input->ip_address();
					
						$data_arr = $this->security->xss_clean($data_arr);
				// 	die(); 
						$ins = $this->db_model->insert_data('students',$data_arr);
						if($ins){
							
							$studentData =$this->db_model->select_data('id as studentId,email as userEmail,name as fullName,enrollment_id as enrollmentId,contact_no as mobile,app_version as versionCode, batch_id as batchId,admin_id as adminId,admission_date as admissionDate, image, token','students use index (id)',array('id'=>$ins),1);
							$studentData[0]['batchName']='';
							$studentData[0]['image']= nexedu_profile_avatar_url();
							$studentData[0]['password'] = $use_chosen_password ? '' : $password_plain;
							$studentData[0]['paymentType'] = $this->general_settings('payment_type');
							$studentData[0]['languageName'] = $this->general_settings('language_name');
							
							 //check batch type
                        $batch_type =$this->db_model->select_data('*','batches use index (id)',array('id'=>$data['batch_id']),1);
                			$admin_ids = 1;
        				    if($batch_type[0]['batch_type']==2){
        				        $studentData[0]['batchName']= $batch_type[0]['batch_name'];
    							$data_pay=array(
    							          'student_id'=>$ins,
    								      'batch_id'=>$data['batch_id'],
    									  'transaction_id'=> !empty($data['transaction_id'])?$data['transaction_id']:'',
										  'amount'=> !empty($data['amount'])?$data['amount']:'',
										  'admin_id'=>$admin_ids,
								        );
    							$data_pay = $this->security->xss_clean($data_pay);
    							$insf = $this->db_model->insert_data('student_payment_history',$data_pay);
            					$studentData[0]['transactionId'] = !empty($data['transaction_id'])?$data['transaction_id']:'';
            					
            				    $studentData[0]['amount'] = !empty($data['amount'])?$data['amount']:'';
        				    	$this->db_model->update_data_limit('students use index (id)',array('payment_status'=>1),array('id'=>$ins),1);
            				}else{
            				    $studentData[0]['batchName']= $batch_type[0]['batch_name'];
        				    	$studentData[0]['transactionId'] = 'free';
        				    	$studentData[0]['amount'] = !empty($amount)?$amount:'';
        				}
        				    
						$arr = array('status'=>'true', 'msg' =>$this->lang->line('ltr_account_created'),'studentData'=>$studentData[0]);
				    	//batch asin
							if(!empty($data['batch_id']) && $data['batch_id']>0){
						    $data_batch= array(
						                 'student_id'=>$ins,
						                 'batch_id'=>$data['batch_id'],
						                 'added_by'=>'student',
						                 'admin_id'=>$admin_ids,
	        					                 );
					 	   $this->db_model->insert_data('sudent_batchs',$data_batch);
						}
						// Also auto-enroll in the configured free/demo default batch (if set in Admin Panel).
						$this->load->helper('default_batch');
						$auto_bid = nex_default_register_batch_id($this);
						if ($auto_bid > 0) {
							nex_enroll_student_in_batch($this, $ins, $auto_bid, $admin_ids, 'auto_register');
						}
					    // send email (welcome template; no plaintext password when user chose password)
					    $this->load->helper('registration_welcome_email');
					    $login_url = base_url('login');
					    $built = nex_build_registration_welcome_email($this, $data['name'], $data['email'], $enrolid, $login_url, $use_chosen_password ? true : false, $use_chosen_password ? '' : $password_plain);
					    $this->SendMail($data['email'], $built['subject'], $built['html']);
                              
						}
					}else{
				
                	$arr = array(
					'status'=>'false',
					'msg'=>$this->lang->line('ltr_email_already_msg')
				);           
                          
					}
				
				
			}else{
				$arr = array(
					'status'=>'false',
					'msg'=>$this->lang->line('ltr_missing_parameters_msg')
				); 
			}
			echo json_encode($arr);
		}
		function checkLanguage(){
			$arr = array(
				'status' => 'true',
				'msg' => $this->lang->line('ltr_fetch_successfully'),
				'languageName' => 'english',
			);
			echo json_encode($arr);
		}

    function get_batch_fee(){
       
			$data = $_REQUEST;
			// Deliberately no request-payload debug write: this endpoint is called
			// frequently by catalogue screens and must not grow temp_data.
			$search = trim($data['search']);
		    $slider_limit = $data['limit'];
		    
			if(!empty($search)){
			  $like_search = array('batch_name',$search);
			}else{
			    $like_search = '';
			}
	
          if(isset($data['length']) && $data['length']>0){
                if(isset($data['start']) && !empty($data['start'])){
                    $limit = array($data['length'],$data['start']);
                    // $count = $data['start']+1;
                }else{ 
                    $limit = array($data['length'],0);
                    // $count = 1;
                }
            }else{
                $limit = '';
                // $count = 1;
            }
			
            $category = $this->db_model->select_data('id as categoryId,name as categoryName','batch_category use index (id)',array('status'=>1),$limit);
    	     if(!empty($category)){
		        foreach($category as $catkey=>$value){
					                 
					   //  }
					   
					   // $cond="id not in ($batch_id) AND status=1 AND cat_id= $value['id']";
					   $cond = array('status'=>1,'cat_id'=>$value['categoryId']);
					   
					    $subCategory = $this->db_model->select_data('id as SubcategoryId,name as SubcategoryName','batch_subcategory use index (id)',$cond,'');
					   // echo $this->db->last_query();
					    if(!empty($subCategory)){
					        
					        foreach($subCategory as $subkey=>$value){
					    
					     
					   $cond_sub1 = array('status'=>1,'sub_cat_id'=>$value['SubcategoryId']);
					   
    	            $batchData = $this->db_model->select_data('id, batch_name as batchName, start_date as startDate, end_date as endDate, start_time as startTime, end_time as endTime, batch_type as batchType, batch_price as batchPrice, no_of_student as noOfStudent ,status,description, batch_image as batchImage, batch_offer_price as batchOfferPrice','batches use index (id)',$cond_sub1,$slider_limit,array('id','desc'),$like_search);
           
    				if(!empty($batchData)){
    					foreach($batchData as $key=>$value){
    						if(!empty($value['batchImage'])){
    							$batchData[$key]['batchImage']= base_url('uploads/batch_image/').$value['batchImage'];
    						}
    						$startDate =$value['startDate'];
    						$endDate =$value['endDate'];
                            $batchData[$key]['startDate']=date('d-m-Y',strtotime($startDate));
                            $batchData[$key]['endDate']=date('d-m-Y',strtotime($endDate));
                           
    						$batch_fecherd =$this->db_model->select_data('batch_specification_heading as batchSpecification, batch_fecherd as fecherd','batch_fecherd',array('batch_id'=>$value['id']));
    						if(!empty($batch_fecherd)){
    							   $batchData[$key]['batchFecherd'] =$batch_fecherd;
    						}else{
    							$batchData[$key]['batchFecherd']=array();
    						}
    	
    					   // add payment type
    					   $batchData[$key]['paymentType'] = $this->general_settings('payment_type');
    					   $batchData[$key]['currencyCode'] = $this->general_settings('currency_code');
    					   $batchData[$key]['currencyDecimalCode'] = $this->general_settings('currency_decimal_code');
    					   
    					   
    					   $batchSubject = $this->db_model->select_data('subjects.id,subjects.subject_name as subjectName, batch_subjects.chapter','subjects use index (id)',array('batch_id'=>$value['id']),'',array('id','desc'),'',array('batch_subjects','batch_subjects.subject_id=subjects.id'));
    					   if(!empty($batchSubject)){
    					       foreach($batchSubject as $skey=>$svalue){
    					            $decoded_cids = json_decode((string)$svalue['chapter'], true);
    					            $cid_arr = is_array($decoded_cids) ? array_values(array_filter(array_map('intval', $decoded_cids))) : array();
    					            if (empty($cid_arr)) continue;
    					            $cid = implode(', ', $cid_arr);
    					            $con = "id IN ($cid)";
    					            $chapter = $this->db_model->select_data('id,chapter_name as chapterName','chapters',$con,'',array('id','desc'));
    					            if(!empty($chapter)){
    					                foreach($chapter as $ckey=>$cvalue){
    					                    
    					                    $sub_like = array('topic',urldecode($cvalue['chapterName']));
    					                    
                    					    $sub_videos = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt,video_type as videoType, preview_type as previewType, description','video_lectures use index (id)',array('status'=>1,'batch'=>$value['id']),'',array('id','desc'),$sub_like);
                                          
                                            if(!empty($sub_videos)){
                                                foreach($sub_videos as $vkey=>$vvalue){
                                                    $url = $vvalue['url'];
                                                    preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                                                    $sub_videos[$vkey]['videoId']=$match[1];
                                                    
                                                    // preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                                                    // $sub_videos[$vkey]['videoId']=$match[1];
                                                }
                                                $chapter[$ckey]['videoLectures']=$sub_videos;
                                            }else{
                                              $chapter[$ckey]['videoLectures'] = array(); 
                                            }
    					                    
    					                    
    					                }
    					                $batchSubject[$skey]['chapter']=$chapter;
    					            }else{
    					             $batchSubject[$skey]['chapter']=array();   
    					            }
    					            
    					            
    					       }
    					       
    					       $batchData[$key]['batchSubject'] = $batchSubject;
    					   }else{
    					     $batchData[$key]['batchSubject'] = array();  
    					   }
    					    $like = array('batch','"'.$value['id'].'"');
    					    $videos = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt,video_type as videoType, preview_type as previewType, description','video_lectures use index (id)',array('status'=>1,'batch'=>$value['id']),'',array('id','desc'),'');
                            // echo $this->db->last_query();
                        //   print_r($like);die;
                            if(!empty($videos)){
                                foreach($videos as $vkey=>$vvalue){
                                    $url = $vvalue['url'];
                                    preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                                    $videos[$vkey]['videoId']=$match[1];
                                }
                                $batchData[$key]['videoLectures']=$videos;
                            }else{
                              $batchData[$key]['videoLectures'] = array(); 
                            }
    					   $student_batch_dtail = $this->db_model->select_data('*','sudent_batchs',array('student_id'=>$data['student_id'],'batch_id' => $value['id'] ),'');
    					   if(!empty($student_batch_dtail)){
    					        $batchData[$key]['purchase_condition'] = true;
    					   }else{
    					       $batchData[$key]['purchase_condition'] = false;
    					   }
    					}
            				$subCategory[$subkey]['BatchData'] = $batchData;
            				
    			    }else{
    			        
    			       unset($subCategory[$subkey]);
    			       
    			       
    			       
    					   	}
    					   	
    					   	if(!empty($subCategory[$subkey]['BatchData'])){
    					   	     $subCategory=array_values($subCategory);  
    					   	$category[$catkey]['subcategory'] = $subCategory;
    					   	}else{
    					   	    unset($subCategory[$subkey]);
    					   	    unset($category[$catkey]['subcategory'][$subkey]);
    					   	}
    					   
    					   
    					}
    					if(!isset($category[$catkey]['subcategory'])){
    					    unset($category[$catkey]);
    					    
    					}
    					 
    					 
    			   }else{
    					       
    				   		$category[$catkey]['subcategory'] = array();
    				   }
				  
				}
			}
			 $category=array_values($category); 
			 if($data['start']==0){
				$getOtherBatch=$this->otherBatchData($data);
				if($getOtherBatch){
				    array_push($category,$getOtherBatch);
				}
			 }

            $yourBatch=array();
            $recommendedBatch=array();
			
            if(!empty($data['student_id'])){
			    
                $batchs_id =$this->db_model->select_data('batch_id','sudent_batchs',array('student_id'=>$data['student_id']));
                   //print_r($batchs_id);
                if(!empty($batchs_id)){
			        
                    $batchId=array();
                    foreach($batchs_id as $key=>$value){
                        $currentBatchId = (int)$value['batch_id'];
                        if($currentBatchId > 0){
                            $batchId[] = $currentBatchId;
                        }
                    }
                    $batchId = array_values(array_unique($batchId));
			
                $batch_id =implode(', ',$batchId);
			  
                if(!empty($batch_id)){
                $today = date('Y-m-d');
                $cond="id in ($batch_id) AND status='1' AND (end_date IS NULL OR end_date IS NULL OR end_date='0000-00-00' OR end_date >= '$today')";
                }else{
                    $cond = '';
                }
			   
                if(!empty($cond)){
                $yourBatch = $this->db_model->select_data('id ,batch_name as batchName, start_date as startDate, end_date as endDate, start_time	as startTime, end_time as endTime, batch_type as batchType, batch_price as batchPrice, no_of_student as noOfStudent ,status,description, batch_image as batchImage, batch_offer_price as batchOfferPrice','batches use index (id)',$cond,'',array('id','desc'));
                }
			 
			                        
			    if(!empty($yourBatch)){
			        
			        foreach($yourBatch as $key=>$value){
						if(!empty($value['batchImage'])){
							$yourBatch[$key]['batchImage']= base_url('uploads/batch_image/').$value['batchImage'];
						}
						$startDate =$value['startDate'];
						$endDate =$value['endDate'];
                        $yourBatch[$key]['startDate']=date('d-m-Y',strtotime($startDate));
                        $yourBatch[$key]['endDate']=date('d-m-Y',strtotime($endDate));
						$batch_fecherd =$this->db_model->select_data('batch_specification_heading as batchSpecification, batch_fecherd as fecherd','batch_fecherd',array('batch_id'=>$value['id']));
						if(!empty($batch_fecherd)){
							   $yourBatch[$key]['batchFecherd'] =$batch_fecherd;
						}else{
							$yourBatch[$key]['batchFecherd']=array();
						}
					   // add payment type
					   $yourBatch[$key]['paymentType'] = $this->general_settings('payment_type');
					   $yourBatch[$key]['currencyCode'] = $this->general_settings('currency_code');
					   $yourBatch[$key]['currencyDecimalCode'] = $this->general_settings('currency_decimal_code');
					   
					   $batchSubject = $this->db_model->select_data('subjects.id,subjects.subject_name as subjectName, batch_subjects.chapter','subjects use index (id)',array('batch_id'=>$value['id']),'',array('id','desc'),'',array('batch_subjects','batch_subjects.subject_id=subjects.id'));
					   if(!empty($batchSubject)){
					       foreach($batchSubject as $skey=>$svalue){
					            $cid=implode(', ',json_decode($svalue['chapter']));
					            $con ="id in ($cid)";
					            
					            $chapter =$this->db_model->select_data('id,chapter_name as chapterName','chapters use index (id)',$con,'',array('id','desc'));
					            if(!empty($chapter)){
					                foreach($chapter as $ckey=>$cvalue){
					                    
					                    $sub_like = array('topic,batch',urldecode($cvalue['chapterName']).',"'.$value['id'].'"');
                					    $sub_videos = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt,video_type as videoType, preview_type as previewType, description','video_lectures use index (id)',array('status'=>1),'',array('id','desc'),$sub_like);
                                        if(!empty($sub_videos)){
                                            foreach($sub_videos as $vkey=>$vvalue){
                                                $url = $vvalue['url'];
                                                preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                                                $sub_videos[$vkey]['videoId']=$match[1];
                                            }
                                            $chapter[$ckey]['videoLectures']=$sub_videos;
                                        }else{
                                          $chapter[$ckey]['videoLectures'] = array(); 
                                        }
					                    
					                    
					                }
					                $batchSubject[$skey]['chapter']=$chapter;
					            }else{
					             $batchSubject[$skey]['chapter']=array();   
					            }
					            
					       }
					       
					       $yourBatch[$key]['batchSubject'] = $batchSubject;
					   }else{
					       $yourBatch[$key]['batchSubject'] = array();  
					   }
					    $like = array('batch','"'.$value['id'].'"');
					    $videos = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt,video_type as videoType, preview_type as previewType, description','video_lectures use index (id)',array('status'=>1),'',array('id','desc'),$like);
                        if(!empty($videos)){
                            foreach($videos as $vkey=>$vvalue){
                                $url = $vvalue['url'];
                                preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                                $videos[$vkey]['videoId']=$match[1];
                            }
                            $yourBatch[$key]['videoLectures']=$videos;
                        }else{
                            $yourBatch[$key]['videoLectures'] = array(); 
                        }

					}
			    }
			        
			    }
			    
			   $categoryData = $this->db_model->select_data('id as categoryId,name as categoryName','batch_category use index (id)',array('status'=>1),'');
			     if(!empty($categoryData)){
			        
			        foreach($categoryData as $key1=>$value){
			                 
			   //  }
			   
			   // $cond="id not in ($batch_id) AND status=1 AND cat_id= $value['id']";
			   $cond = array('status'=>1,'cat_id'=>$value['categoryId']);
			   

			    $subCategory = $this->db_model->select_data('id as SubcategoryId,name as SubcategoryName','batch_subcategory use index (id)',$cond,'');
			   // echo $this->db->last_query();
			    if(!empty($subCategory)){
			        
			        foreach($subCategory as $key2=>$value){
			    
			     
			   $cond_sub = array('status'=>1,'sub_cat_id'=>$value['SubcategoryId']);
			
                $recommendedBatch = $this->db_model->select_data('id ,batch_name as batchName, start_date as startDate, end_date as endDate, start_time	as startTime, end_time as endTime, batch_type as batchType, batch_price as batchPrice, no_of_student as noOfStudent ,status,description, batch_image as batchImage, batch_offer_price as batchOfferPrice','batches use index (id)',$cond_sub,'',array('id','desc'));
                // print_r($recommendedBatch);
                // echo $this->db->last_query();
			    if(!empty($recommendedBatch)){
			        
			        foreach($recommendedBatch as $key=>$value){
						if(!empty($value['batchImage'])){
							$recommendedBatch[$key]['batchImage']= base_url('uploads/batch_image/').$value['batchImage'];
						}
						$startDate =$value['startDate'];
						$endDate =$value['endDate'];
                        $recommendedBatch[$key]['startDate']=date('d-m-Y',strtotime($startDate));
                        $recommendedBatch[$key]['endDate']=date('d-m-Y',strtotime($endDate));
						$batch_fecherd =$this->db_model->select_data('batch_specification_heading as batchSpecification, batch_fecherd as fecherd','batch_fecherd',array('batch_id'=>$value['id']));
						if(!empty($batch_fecherd)){
							   $recommendedBatch[$key]['batchFecherd'] =$batch_fecherd;
						}else{
							$recommendedBatch[$key]['batchFecherd']=array();
						}
					   // add payment type
					   $recommendedBatch[$key]['paymentType'] = $this->general_settings('payment_type');
					   $recommendedBatch[$key]['currencyCode'] = $this->general_settings('currency_code');
					   $recommendedBatch[$key]['currencyDecimalCode'] = $this->general_settings('currency_decimal_code');
					   
					   $batchSubject = $this->db_model->select_data('subjects.id,subjects.subject_name as subjectName, batch_subjects.chapter','subjects use index (id)',array('batch_id'=>$value['id']),'',array('id','desc'),'',array('batch_subjects','batch_subjects.subject_id=subjects.id'));
					   if(!empty($batchSubject)){
					       foreach($batchSubject as $skey=>$svalue){
					            $cid=implode(', ',json_decode($svalue['chapter']));
					            $con ="id in ($cid)";
					            
					            $chapter =$this->db_model->select_data('id,chapter_name as chapterName','chapters use index (id)',$con,'',array('id','desc'));
					            if(!empty($chapter)){
					                foreach($chapter as $ckey=>$cvalue){
					                    
					                    $sub_like = array('topic,batch',urldecode($cvalue['chapterName']).',"'.$value['id'].'"');
                					    $sub_videos = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt,video_type as videoType, preview_type as previewType, description','video_lectures use index (id)',array('status'=>1),'',array('id','desc'),$sub_like);
                                        if(!empty($sub_videos)){
                                            foreach($sub_videos as $vkey=>$vvalue){
                                                $url = $vvalue['url'];
                                                preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                                                $sub_videos[$vkey]['videoId']=$match[1];
                                            }
                                            $chapter[$ckey]['videoLectures']=$sub_videos;
                                        }else{
                                          $chapter[$ckey]['videoLectures'] = array(); 
                                        }
					                    
					                    
					                }
					                $batchSubject[$skey]['chapter']=$chapter;
					            }else{
					             $batchSubject[$skey]['chapter']=array();   
					            }
					       }
					       
					       $recommendedBatch[$key]['batchSubject'] = $batchSubject;
					   }else{
					     $recommendedBatch[$key]['batchSubject'] = array();  
					   }
					   		

					   	}
					   	$subCategory[$key2]['BatchData'] = $recommendedBatch;
					   	
					}
				
			       else{
					   	 $subCategory[$key2]['BatchData'] = array();
					   	 $categoryData[$key1]['subcategory'] = array();
					   	}
					}
		// 			print_r($subCategory);
					 $categoryData[$key1]['subcategory'] = $subCategory;
			   }else{
			   		$categoryData[$key1]['subcategory'] = array();
			   }
			  
			}
		}
			    
			}
		
			$arr = array(
		                'status'=>'true',
		                'msg' =>$this->lang->line('ltr_fetch_successfully'),
		                'batchData'=>$category,
		                'yourBatch'=>$yourBatch,
		                // 'category'=>$categoryData,
		                'recommendedBatch'=>$categoryData
		                );
			
		// }else{
		// 	$arr = array('status'=>'false', 'msg' => $this->lang->line('ltr_no_record_msg')); 
		// }
	echo json_encode($arr);
}
/*other batch function start*/
public function otherBatchData($data){
    $search = trim($data['search']);
		    $slider_limit = $data['limit'];
		    
			if(!empty($search)){
			  $like_search = array('batch_name',$search);
			}else{
			    $like_search = '';
			}
	
          if(isset($data['length']) && $data['length']>0){
                if(isset($data['start']) && !empty($data['start'])){
                    $limit = array($data['length'],$data['start']);
                    // $count = $data['start']+1;
                }else{ 
                    $limit = array($data['length'],0);
                    // $count = 1;
                }
            }else{
                $limit = '';
                // $count = 1;
            }
					     $category=array('categoryId'=>'0','categoryName'=>'other');
					     $subCategory['SubcategoryId']='0';
					     $subCategory['SubcategoryName']='other';
					   $cond_sub1 = array('status'=>1,'sub_cat_id'=>0);
					   
	$batchData = $this->db_model->select_data('id, batch_name as batchName, start_date as startDate, end_date as endDate, start_time as startTime, end_time as endTime, batch_type as batchType, batch_price as batchPrice, no_of_student as noOfStudent ,status,description, batch_image as batchImage, batch_offer_price as batchOfferPrice','batches use index (id)',$cond_sub1,$slider_limit,array('id','desc'),$like_search);
       
				if(!empty($batchData)){
					foreach($batchData as $key=>$value){
						if(!empty($value['batchImage'])){
							$batchData[$key]['batchImage']= base_url('uploads/batch_image/').$value['batchImage'];
						}
						$startDate =$value['startDate'];
						$endDate =$value['endDate'];
                        $batchData[$key]['startDate']=date('d-m-Y',strtotime($startDate));
                        $batchData[$key]['endDate']=date('d-m-Y',strtotime($endDate));
                       
						$batch_fecherd =$this->db_model->select_data('batch_specification_heading as batchSpecification, batch_fecherd as fecherd','batch_fecherd',array('batch_id'=>$value['id']));
						if(!empty($batch_fecherd)){
							   $batchData[$key]['batchFecherd'] =$batch_fecherd;
						}else{
							$batchData[$key]['batchFecherd']=array();
						}
	
					   // add payment type
					   $batchData[$key]['paymentType'] = $this->general_settings('payment_type');
					   $batchData[$key]['currencyCode'] = $this->general_settings('currency_code');
					   $batchData[$key]['currencyDecimalCode'] = $this->general_settings('currency_decimal_code');
					   
					   
					   $batchSubject = $this->db_model->select_data('subjects.id,subjects.subject_name as subjectName, batch_subjects.chapter','subjects use index (id)',array('batch_id'=>$value['id']),'',array('id','desc'),'',array('batch_subjects','batch_subjects.subject_id=subjects.id'));
					   if(!empty($batchSubject)){
					       foreach($batchSubject as $skey=>$svalue){
					            $cid=implode(', ',json_decode($svalue['chapter']));
                                if(!empty($cid)){
					            $con ="id in ($cid)";
					            $chapter =$this->db_model->select_data('id,chapter_name as chapterName','chapters use index (id)',$con,'',array('id','desc'));
					            if(!empty($chapter)){
					                foreach($chapter as $ckey=>$cvalue){
					                    
					                    $sub_like = array('topic,batch',urldecode($cvalue['chapterName']).',"'.$value['id'].'"');
                					    $sub_videos = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt,video_type as videoType, preview_type as previewType, description','video_lectures use index (id)',array('status'=>1),'',array('id','desc'),$sub_like);
                                        if(!empty($sub_videos)){
                                            foreach($sub_videos as $vkey=>$vvalue){
                                                $url = $vvalue['url'];
                                                preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                                                $sub_videos[$vkey]['videoId']=$match[1];
                                            }
                                            $chapter[$ckey]['videoLectures']=$sub_videos;
                                        }else{
                                          $chapter[$ckey]['videoLectures'] = array(); 
                                        }
					                    
					                    
					                }
					                $batchSubject[$skey]['chapter']=$chapter;
					            }else{
					             $batchSubject[$skey]['chapter']=array();   
					            }
                            }else{
                                $batchSubject[$skey]['chapter']=array();   
                               }
					            
					            
					       }
					       
					       $batchData[$key]['batchSubject'] = $batchSubject;
					   }else{
					     $batchData[$key]['batchSubject'] = array();  
					   }
					    $like = array('batch','"'.$value['id'].'"');
					    $videos = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt,video_type as videoType, preview_type as previewType, description','video_lectures use index (id)',array('status'=>1),'',array('id','desc'),$like);
                        if(!empty($videos)){
                            foreach($videos as $vkey=>$vvalue){
                                $url = $vvalue['url'];
                                preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                                $videos[$vkey]['videoId']=$match[1];
                            }
                            $batchData[$key]['videoLectures']=$videos;
                        }else{
                          $batchData[$key]['videoLectures'] = array(); 
                        }
					   $student_batch_dtail = $this->db_model->select_data('*','sudent_batchs',array('student_id'=>$data['student_id'],'batch_id' => $value['id'] ),'');
					   if(!empty($student_batch_dtail)){
					        $batchData[$key]['purchase_condition'] = true;
					   }else{
					       $batchData[$key]['purchase_condition'] = false;
					   }
					}
        				$subCategory['BatchData'] = $batchData;
        				
					    }else{
					        
					       unset($subCategory);
					       
					       
					       
        					   	}
        					   	
        					   	if(!empty($subCategory['BatchData'])){
        					   	     //$subCategory=array_values($subCategory);  
        					   	$category['subcategory'] = array($subCategory);
        					   	}else{
        					   	    unset($subCategory);
        					   	    unset($category['subcategory']);
        					   	}
        					   if(!empty($category['subcategory'])){
        					       return	$category;
        					   }else{
        					       return	false;
        					   }
        					   //print_r($category);
						
}
							/*Other batch functio end*/
    function profile_update(){
        $data = $_REQUEST;
        if(isset($data['name']) && isset($data['password']) && isset($data['student_id'])){
            $data_arr = [];
            $path = 'uploads/students/';
            if($data['name'] != ''){
                $data_arr['name'] = $data['name'];
            }
            $pimage = $this->db_model->select_data('image','students use index (id)',array('id'=>$data['student_id']),1)[0]['image'];         
            if(isset($_FILES['image']) && !empty($_FILES['image']['name'])){
                $image = $this->upload_media($_FILES,$path,'image');
                if(is_array($image)){
                    $arr = array(
                        'status'=>'false',
                        'msg' => $image['msg'],
                    );
                }else{
                    $data_arr['image'] = $image;
                    $pimage = $image;
                }
            }
            if($data['password'] != ''){
                $data_arr['password'] = nex_hash_password($data['password']);
            }
            if(!empty($data_arr)){
                $ins = $this->db_model->update_data_limit('students',$data_arr,array('id'=>$data['student_id']));  
                if($ins==true){
                    $arr = array(
                        'status'=>'true',
                        'name'=>$data['name'],
                        'image'=>nexedu_profile_avatar_url(),
                        'msg'=>$this->lang->line('ltr_profile_updated_msg')
                    );
                }else{
                    $arr = array(
                        'status'=>'false'
                    );
                }
            }else{
                $arr = array(
                    'status'=>'false',
                    'msg'=>$this->lang->line('ltr_name_can_msg')
                ); 
            } 
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            ); 
        }
        echo json_encode($arr);
    }
    function upload_media($files,$path,$file){   
        $config['upload_path'] =$path;
        $config['allowed_types'] = 'jpeg|jpg|png';
        $config['max_size']    = '0';
        $filename = '';		
        $this->load->library('upload', $config);
        if ($this->upload->do_upload($file)){
            $uploadData = $this->upload->data();
            $filename = $uploadData['file_name'];
            return $filename;
        }else{
            $resp = array('status'=>'2', 'msg' => $this->upload->display_errors());
            return $resp;
        }     
    }
    function notice_count(){
        $data = $_REQUEST;
        if(isset($data['admin_id'])){
            $admin_id = $data['admin_id'];
            $unreadNotice=[];
            $cond = "admin_id = $admin_id AND status = 1 AND (notice_for = 'Student' OR notice_for = 'Both')";
            $notice_count = $this->db_model->countAll('notices',$cond);
            if(!empty($notice_count)){
                $arr = array('status'=>'true','unreadNotice'=>$notice_count);
            }else{
                $arr = array('status'=>'false','msg'=>$this->lang->line('ltr_something_msg'));
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            );
        }
		echo json_encode($arr);
    }
    function notices(){
        $data = $_REQUEST;
        if(isset($data['admin_id']) && isset($data['student_id'])){
            $admin_id = $data['admin_id'];
            if(!empty($data['uid'])){
                $this->viewNotificationStatus($data['uid'],'notices');
            }
            $student_id = $data['student_id'];
            $cond = "admin_id = $admin_id AND status = 1";
            if($student_id == 'all'){
                $cond .= " AND (notice_for = 'Student' OR notice_for = 'Both')";
            }else{
                $cond .= " AND student_id = $student_id";
            }
            // $cond = "admin_id = $admin_id AND status = 1 AND (notice_for = 'Student' OR notice_for = 'Both')";
            $notices = $this->db_model->select_data('`id`, `title`, `description`, `notice_for` as noticeFor, `status`, `date`, `admin_id` as adminId, `student_id` as studentId, `teacher_id` as teacherId, `added_by` as addedBy, `read_status` as readStatus, `added_at` as addedAt','notices use index (id)',$cond,'',array('id','desc'));
            if($notices){
                foreach($notices as $key=>$value){
                    
                    $notices[$key]['date']= date('d-m-Y',strtotime($value['date']));
                    $notices[$key]['addedAt']= date('d-m-Y',strtotime($value['addedAt']));
                }
                $this->db_model->update_data('notices use index(id)',array('read_status'=>1),array('student_id'=>$student_id));
                $arr = array('status'=>'true','msg'=>$this->lang->line('ltr_fetch_successfully'),'allNotice'=>$notices);
            }else{
                $arr = array('status'=>'false','msg'=>$this->lang->line('ltr_no_record_msg'));
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            );
        }
    	echo json_encode($arr);		
    }

    private function _build_student_notif_where($student_id, $batch_id) {
        $student_id = trim((string)$student_id);
        $batch_ids = array();
        if (trim((string)$batch_id) !== '') {
            foreach (explode(',', (string)$batch_id) as $b) {
                $b = trim($b);
                if ($b !== '' && $b !== '0') $batch_ids[] = $b;
            }
        }
        if ($student_id !== '') {
            if (method_exists($this, 'get_active_enrolled_batches')) {
                $activeB = $this->get_active_enrolled_batches((int)$student_id);
                if (!empty($activeB)) {
                    foreach ($activeB as $ab) {
                        if (!empty($ab['id'])) $batch_ids[] = trim((string)$ab['id']);
                    }
                }
            }
            $srows = $this->db_model->select_data('batch_id', 'sudent_batchs', array('student_id' => $student_id));
            if (!empty($srows)) {
                foreach ($srows as $sr) {
                    if (!empty($sr['batch_id'])) $batch_ids[] = trim((string)$sr['batch_id']);
                }
            }
            $stu = $this->db_model->select_data('batch_id', 'students use index (id)', array('id' => $student_id), 1);
            if (!empty($stu[0]['batch_id'])) {
                foreach (explode(',', (string)$stu[0]['batch_id']) as $b) {
                    $b = trim($b);
                    if ($b !== '' && $b !== '0') $batch_ids[] = $b;
                }
            }
        }
        $batch_ids = array_values(array_unique($batch_ids));

        $stu_parts = array();
        if ($student_id !== '') {
            $stu_parts[] = 'student_id = ' . $this->db->escape($student_id);
        }
        $stu_parts[] = 'student_id = 0';
        $stu_parts[] = "student_id = ''";
        $stu_parts[] = 'student_id IS NULL';

        $where = '(' . implode(' OR ', array_unique($stu_parts)) . ')';
        if (!empty($batch_ids)) {
            $b_parts = array("batch_id = ''", 'batch_id IS NULL', "batch_id = '0'");
            foreach ($batch_ids as $bid) {
                $esc = $this->db->escape($bid);
                $like = $this->db->escape_like_str($bid);
                $b_parts[] = 'batch_id = ' . $esc;
                $b_parts[] = "batch_id LIKE '%\"" . $like . "\"%'";
                $b_parts[] = "batch_id LIKE '" . $like . ",%'";
                $b_parts[] = "batch_id LIKE '%," . $like . "'";
                $b_parts[] = "batch_id LIKE '%," . $like . ",%'";
            }
            $where .= ' AND (' . implode(' OR ', array_unique($b_parts)) . ')';
        }
        return $where;
    }

    function recent_notifications(){
        $data = $_REQUEST;

        if(isset($data['student_id'])){
            $student_id = trim((string)$data['student_id']);
            $batch_id = isset($data['batch_id']) ? trim((string)$data['batch_id']) : '';
            $limit = isset($data['limit']) ? (int)$data['limit'] : 15;
            if($limit <= 0) $limit = 15;
            if($limit > 50) $limit = 50;

            $notify_where = $this->_build_student_notif_where($student_id, $batch_id);
            $retention_cutoff = $this->db->escape(date('Y-m-d H:i:s', strtotime('-7 days')));
            // Auto-delete notification history older than 7 days
            $this->db->query('DELETE FROM notifications WHERE time IS NOT NULL AND time < ' . $retention_cutoff);

            // Unread deduped total matching Web Student Panel (unread status=0)
            $raw_unread = $this->db_model->select_data(
                'notification_type,msg,url,batch_id',
                'notifications use index (id)',
                $notify_where . ' AND status = 0 AND time >= ' . $retention_cutoff,
                '500',
                array('id', 'desc')
            );
            $unread_seen = array();
            if (!empty($raw_unread)) {
                foreach ($raw_unread as $row) {
                    $ukey = md5(
                        strtolower(trim((string)$row['notification_type'])) . '|' .
                        preg_replace('/\s+/', ' ', strtolower(trim((string)$row['msg']))) . '|' .
                        strtolower(trim((string)$row['url'])) . '|' .
                        trim((string)$row['batch_id'])
                    );
                    $unread_seen[$ukey] = true;
                }
            }
            $unread_total = count($unread_seen);

            $raw_notify = $this->db_model->select_data(
                'id,notification_type,msg,url,status,time,batch_id,student_id',
                'notifications use index (id)',
                $notify_where . ' AND (time IS NULL OR time >= ' . $retention_cutoff . ')',
                '200',
                array('id', 'desc')
            );

            $seen_keys = array();
            $notifications = array();
            if (!empty($raw_notify)) {
                foreach ($raw_notify as $value) {
                    $dkey = md5(
                        strtolower(trim((string)$value['notification_type'])) . '|' .
                        preg_replace('/\s+/', ' ', strtolower(trim((string)$value['msg']))) . '|' .
                        strtolower(trim((string)$value['url'])) . '|' .
                        trim((string)$value['batch_id'])
                    );
                    if (isset($seen_keys[$dkey])) continue;
                    $seen_keys[$dkey] = true;
                    $value['timeFormatted'] = !empty($value['time']) ? date('d-m-Y h:i A', strtotime($value['time'])) : '';
                    $notifications[] = $value;
                    if (count($notifications) >= $limit) break;
                }
            }

            $arr = array(
                'status' => 'true',
                'msg' => $this->lang->line('ltr_fetch_successfully'),
                'unreadTotal' => $unread_total,
                'recentNotifications' => $notifications
            );
        }else{
            $arr = array(
                'status' => 'false',
                'msg' => $this->lang->line('ltr_missing_parameters_msg')
            );
        }

        echo json_encode($arr, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    function mark_notifications_read(){
        $data = $_REQUEST;
        $student_id = isset($data['student_id']) ? trim((string)$data['student_id']) : '';
        $batch_id = isset($data['batch_id']) ? trim((string)$data['batch_id']) : '';
        if ($student_id === '') {
            echo json_encode(array('status' => 'false', 'msg' => 'student_id required'));
            return;
        }
        $where = $this->_build_student_notif_where($student_id, $batch_id) . ' AND status = 0';
        $this->db->where($where, null, false);
        $this->db->update('notifications', array('status' => 1, 'seen_by' => date('Y-m-d H:i:s')));
        echo json_encode(array('status' => 'true', 'unreadTotal' => 0), JSON_UNESCAPED_SLASHES);
    }

    function extraClass(){
        $data = $_REQUEST;
        if(isset($data['admin_id']) && isset($data['type']) && isset($data['page_no']) && isset($data['batch_id'])){
            if(!empty($data['student_id'])){
                $this->viewNotificationStatus($data['student_id'],'extraClass');
            }
            $admin_id = $data['admin_id'];
            $type = $data['type'];
            $startlimit = $data['page_no'];
            $batch_id_like = '"'.$data['batch_id'].'"';
            if($startlimit > 0){
                $start = ((($startlimit)*10)+1)-1; 
            }else{
                $start = 0;
            }
            $limit = array(10,$start);
            if($type=='previous'){
                $cond = array('extra_classes.admin_id'=>$admin_id,'extra_classes.date < '=>date('Y-m-d'));
                $order = array('date','desc');
            }else{
                $cond = array('extra_classes.admin_id'=>$admin_id,'extra_classes.date >= '=>date('Y-m-d'));
                $order = array('date','asc');
            }
            $extraClsData = $this->db_model->select_data(' extra_classes.id,extra_classes.admin_id as adminId, extra_classes.date,extra_classes.start_time as startTime, extra_classes.end_time as endTime,extra_classes.teacher_id as teacherId, extra_classes.description,extra_classes.status,extra_classes.batch_id as batchId,extra_classes.added_at as addedAt,extra_classes.completed_date_time as completedDateTime,users.name,users.teach_gender as teachGender','extra_classes use index (id)',$cond,$limit,$order,array('batch_id',$batch_id_like),array('users','users.id = extra_classes.teacher_id'),'');
            if (!empty($extraClsData)){
                $arr = array(
                    'extraClass' => $extraClsData,
                    'status' => 'true',
                    'msg' => $this->lang->line('ltr_fetch_successfully')
                );
            } else {
                $arr = array(
                    'status' => 'false',
                    'msg' => $this->lang->line('ltr_no_record_msg')
                );
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            );
        }
        echo json_encode($arr);
    }
    function Homework(){ 
        $data = $_REQUEST;
        if(isset($data['admin_id']) && isset($data['batch_id']) && isset($data['homework_date'])){
            
            if(!empty($data['student_id'])){
                $this->viewNotificationStatus($data['student_id'],'homeWork');
            }
            $admin_id = $data['admin_id'];
            $batch_id = $data['batch_id'];
            $date = date('Y-m-d',strtotime($data['homework_date'])); 
            $cond = array('homeworks.admin_id'=>$admin_id,'homeworks.date'=>date('Y-m-d',strtotime($date)),'homeworks.batch_id'=>$batch_id);
            $homewrkData = $this->db_model->select_data('homeworks.id,homeworks.admin_id as adminId,homeworks.teacher_id teacherId, homeworks.date,homeworks.subject_id as studentId, homeworks.batch_id as batchId,homeworks.description,homeworks.added_at as addedAt,users.name,users.teach_gender as teachGender,subjects.subject_name as subjectName','homeworks use index (id)',$cond,'',array('id','desc'),'',array('multiple',array(array('users','users.id = homeworks.teacher_id'),array('subjects','subjects.id = homeworks.subject_id'))),'');
      
            if (!empty($homewrkData)) {
                $arr = array(
                    'homeWork' => $homewrkData,
                    'status' => 'true',
                    'msg' => $this->lang->line('ltr_fetch_successfully')
                );
            }else{
                $arr = array(
                    'status' => 'false',
                    'msg' => $this->lang->line('ltr_no_record_msg')
                );
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            );
        }
        echo json_encode($arr);
    }
    function get_subject(){
        $data = $_REQUEST;
        if(isset($data['admin_id']) && isset($data['batch_id'])){
            if(!empty($data['student_id'])){
                $this->viewNotificationStatus($data['student_id'],'videoLecture');
            }
            $subject = $this->db_model->select_data('subjects.id,subject_name as subjectName','subjects use index (id)',array('batch_subjects.batch_id'=>$data['batch_id']),'',array('id','desc'),'',array('batch_subjects','batch_subjects.subject_id=subjects.id'));
            
            $arr = array(
                'subject' => $subject,
                'status' => 'true',
                'msg' => $this->lang->line('ltr_fetch_successfully')
            ); 
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            ); 
        }
        echo json_encode($arr);
    }
   function get_chapter(){
    $data = $_REQUEST;
    
    if(isset($data['subject_id'])){
        // CRITICAL FIX: Must include 'id' field in SELECT
        $chapter = $this->db_model->select_data(
            'id, chapter_name as chapterName',  // ← ADDED 'id' field
            'chapters use index (id)',
            array('subject_id' => $data['subject_id']),
            '',
            array('id', 'desc')
        );
        
        if(!empty($chapter)){
            $batchIdFilter = isset($data['batch_id']) ? trim((string)$data['batch_id']) : '';
            $onlyWithVideos = !empty($data['only_with_videos']);
            $subjIdFilter = trim((string)$data['subject_id']);
            $subjNameFilter = '';
            if ($subjIdFilter !== '') {
                $sRow = $this->db_model->select_data('subject_name', 'subjects use index (id)', array('id' => $subjIdFilter), 1);
                if (!empty($sRow[0]['subject_name'])) {
                    $subjNameFilter = trim((string)$sRow[0]['subject_name']);
                }
            }
            if ($batchIdFilter !== '') {
                $bInt = (int)$batchIdFilter;
                $bStr = (string)$bInt;
                $sInt = ctype_digit($subjIdFilter) ? (int)$subjIdFilter : 0;
                $subjNameLower = strtolower(trim($subjNameFilter));
                // Single grouped query replaces N+1 COUNT(*) queries inside the chapter loop.
                $subjSql = "(subject = ? OR subject LIKE ? OR subject LIKE ? OR subject LIKE ? OR subject LIKE ? OR subject LIKE ?";
                $subjBinds = array(
                    $subjIdFilter,
                    '%"'.$subjIdFilter.'"%',
                    '%['.$subjIdFilter.',%',
                    '%,'.$subjIdFilter.',%',
                    '%,'.$subjIdFilter.']%',
                    '%['.$subjIdFilter.']%',
                );
                if ($sInt > 0) {
                    $subjSql .= " OR FIND_IN_SET(?, subject) > 0";
                    $subjBinds[] = $sInt;
                }
                if ($subjNameLower !== '') {
                    $subjSql .= " OR LOWER(TRIM(subject)) = ?";
                    $subjBinds[] = $subjNameLower;
                }
                $subjSql .= ")";

                $batchSql = "(batch = ? OR batch LIKE ? OR batch LIKE ? OR batch LIKE ? OR batch LIKE ? OR batch LIKE ?";
                $batchBinds = array(
                    $bStr,
                    '%"'.$bStr.'"%',
                    '%['.$bStr.',%',
                    '%,'.$bStr.',%',
                    '%,'.$bStr.']%',
                    '%['.$bStr.']%',
                );
                if ($bInt > 0) {
                    $batchSql .= " OR FIND_IN_SET(?, batch) > 0";
                    $batchBinds[] = $bInt;
                }
                $batchSql .= ")";

                $vcRows = $this->db->query(
                    "SELECT topic, COUNT(*) AS c FROM video_lectures
                     WHERE status = 1
                       AND $subjSql
                       AND $batchSql
                     GROUP BY topic",
                    array_merge($subjBinds, $batchBinds)
                );
                $vcMap = array();
                if ($vcRows) {
                    foreach ($vcRows->result_array() as $vr) {
                        $tKey = strtolower(trim((string)$vr['topic']));
                        if ($tKey === '') {
                            continue;
                        }
                        $vcMap[$tKey] = isset($vcMap[$tKey]) ? ($vcMap[$tKey] + (int)$vr['c']) : (int)$vr['c'];
                    }
                }
                $filtered = array();
                foreach ($chapter as $ch) {
                    $cidStr = (string)(int)$ch['id'];
                    $cnameKey = isset($ch['chapterName']) ? strtolower(trim((string)$ch['chapterName'])) : '';
                    $vc = isset($vcMap[$cidStr]) ? $vcMap[$cidStr] : 0;
                    if ($cnameKey !== '' && $cnameKey !== $cidStr && isset($vcMap[$cnameKey])) {
                        $vc += $vcMap[$cnameKey];
                    }
                    $ch['videoCount'] = $vc;
                    if (!$onlyWithVideos || $vc > 0) {
                        $filtered[] = $ch;
                    }
                }
                $chapter = $filtered;
            }
            if (!empty($chapter)) {
                $arr = array(
                    'chapter' => $chapter,
                    'status' => 'true',
                    'msg' => $this->lang->line('ltr_fetch_successfully')
                );
            } else {
                $arr = array(
                    'chapter' => array(),
                    'status' => 'false',
                    'msg' => 'No chapters with videos available yet.'
                );
            }
        } else {
            $arr = array(
                'status' => 'false',
                'msg' => $this->lang->line('ltr_no_record_msg')
            ); 
        }
    } else {
        $arr = array(
            'status' => 'false',
            'msg' => $this->lang->line('ltr_missing_parameters_msg')
        ); 
    }
    
    echo json_encode($arr);
}
  
 function video_lecture(){
    $data = $_REQUEST;
    // Request payloads used to be written to temp_data for debugging. That
    // created unbounded storage growth and could retain access parameters.
    
    // Validate required parameters
    if(empty($data['batch_id']) || empty($data['chapter']) || empty($data['page_no'])){
        $arr = array(
            'status' => 'false',
            'msg' => 'Missing required parameters',
            'required' => array('batch_id', 'chapter', 'page_no'),
            'received' => array(
                'batch_id' => isset($data['batch_id']) ? $data['batch_id'] : 'missing',
                'chapter' => isset($data['chapter']) ? $data['chapter'] : 'missing',
                'page_no' => isset($data['page_no']) ? $data['page_no'] : 'missing'
            )
        );
        echo json_encode($arr);
        return;
    }
    
    $batch_id = trim($data['batch_id']);
    $chapter_id = trim($data['chapter']); // PHP receives chapter_id as 'chapter'
    $page_no = intval($data['page_no']);
    $admin_id = isset($data['admin_id']) ? trim($data['admin_id']) : '';
    
    // No pagination limit - return all videos for the chapter
    $limit = '';
    
    // Build query conditions
    // CRITICAL: The 'topic' field stores chapter NAME, not ID
    // We need to get the chapter name from the chapters table first
    $chapter_info = $this->db_model->select_data(
        'chapter_name, subject_id',
        'chapters use index (id)',
        array('id' => $chapter_id),
        1
    );
    
    if (empty($chapter_info)) {
        $arr = array(
            'status' => 'false',
            'msg' => 'Invalid chapter ID',
            'debug' => array(
                'chapter_id' => $chapter_id,
                'batch_id' => $batch_id
            )
        );
        echo json_encode($arr);
        return;
    }
    
    $chapter_name = $chapter_info[0]['chapter_name'];
    $subject_id = isset($chapter_info[0]['subject_id']) ? $chapter_info[0]['subject_id'] : 0;
    $subject_name = '';
    if ($subject_id) {
        $subject_info = $this->db_model->select_data(
            'subject_name',
            'subjects use index (id)',
            array('id' => $subject_id),
            1
        );
        if (!empty($subject_info)) {
            $subject_name = $subject_info[0]['subject_name'];
        }
    }
    
    // Match chapter by chapter ID (exact/JSON/CSV) or trimmed case-insensitive chapter name.
    // Raw SQL clauses are applied via $this->db->where(..., NULL, FALSE) so CI3 _compile_wh()
    // cannot mangle FIND_IN_SET(), LOWER(TRIM()), or names containing "OR"/"AND".
    $conditions = array(
        'batch' => $batch_id,
        'status' => 1
    );
    $topic_where = '';
    $topic_parts = array();
    if ($chapter_id !== '') {
        $ch_id_str = (string)$chapter_id;
        $topic_parts[] = 'topic = '.$this->db->escape($ch_id_str);
        $topic_parts[] = 'topic LIKE '.$this->db->escape('%"'.$ch_id_str.'"%');
        $topic_parts[] = 'topic LIKE '.$this->db->escape('%['.$ch_id_str.',%');
        $topic_parts[] = 'topic LIKE '.$this->db->escape('%,'.$ch_id_str.',%');
        $topic_parts[] = 'topic LIKE '.$this->db->escape('%,'.$ch_id_str.']%');
        $topic_parts[] = 'topic LIKE '.$this->db->escape('%['.$ch_id_str.']%');
        if (ctype_digit($ch_id_str)) {
            $topic_parts[] = 'FIND_IN_SET('.(int)$ch_id_str.', topic) > 0';
        }
    }
    $chapter_name_norm = strtolower(trim((string)$chapter_name));
    if ($chapter_name_norm !== '') {
        $topic_parts[] = 'LOWER(TRIM(topic)) = '.$this->db->escape($chapter_name_norm);
    }
    if (!empty($topic_parts)) {
        $topic_where = '('.implode(' OR ', array_unique($topic_parts)).')';
    }

    $subject_where = '';
    if ($subject_id) {
        $sub_id_str = (string)$subject_id;
        $sub_parts = array(
            'subject = '.$this->db->escape($sub_id_str),
            'subject LIKE '.$this->db->escape('%"'.$sub_id_str.'"%'),
            'subject LIKE '.$this->db->escape('%['.$sub_id_str.',%'),
            'subject LIKE '.$this->db->escape('%,'.$sub_id_str.',%'),
            'subject LIKE '.$this->db->escape('%,'.$sub_id_str.']%'),
            'subject LIKE '.$this->db->escape('%['.$sub_id_str.']%'),
            'subject IS NULL',
            "subject = ''",
        );
        if (ctype_digit($sub_id_str)) {
            $sub_parts[] = 'FIND_IN_SET('.(int)$sub_id_str.', subject) > 0';
        }
        $sub_name_norm = strtolower(trim((string)$subject_name));
        if ($sub_name_norm !== '') {
            $sub_parts[] = 'LOWER(TRIM(subject)) = '.$this->db->escape($sub_name_norm);
        }
        $subject_where = '('.implode(' OR ', array_unique($sub_parts)).')';
    }
    
    // Optional: Filter by admin_id if provided
    if(!empty($admin_id)){
        $conditions['admin_id'] = $admin_id;
    }
    
    // Fetch videos
    if ($topic_where !== '') {
        $this->db->where($topic_where, NULL, FALSE);
    }
    if ($subject_where !== '') {
        $this->db->where($subject_where, NULL, FALSE);
    }
    $videos = $this->db_model->select_data(
        'id, admin_id as adminId, title, batch, topic, subject, url, status, ' .
        'added_by as addedBy, added_at as addedAt, video_type as videoType, ' .
        'preview_type as previewType, description',
        'video_lectures use index (id)',
        $conditions,
        $limit,
        array('id', 'desc')
    );

    // Unlimited batches keep the exact legacy payload. Restricted batches
    // require an authenticated app build and omit playable URLs until a grant.
    $this->load->library('VideoViewRestrictionService', null, 'video_views');
    $student_id = !empty($data['student_id']) ? (int) $data['student_id'] : 0;
    $view_policy = $this->video_views->effective_policy($student_id, (int) $batch_id);
    if (!empty($view_policy['enabled']) && !$student_id) {
        echo json_encode(array(
            'status' => 'false',
            'code' => 'APP_UPDATE_REQUIRED',
            'msg' => 'Please update the app to watch lectures in this course.'
        ));
        return;
    }
    if (!empty($view_policy['enabled'])) {
        $videos = $this->video_views->decorate_videos($student_id, (int) $batch_id, $videos);
    }
    
    // Extract YouTube video IDs & resolve signed stream URLs for private Google Drive videos
    if(!empty($videos)){
        $gdrive_loaded = false;
        foreach($videos as $key => $value){
            $url = isset($value['url']) ? (string)$value['url'] : '';
            $vtype = isset($value['videoType']) ? strtolower(trim((string)$value['videoType'])) : '';
            if ($vtype === 'gdrive_enc') {
                // Pre-encrypted videos require video_play_grant to receive direct Drive URL + bearer + keys
                $videos[$key]['url'] = '';
                $videos[$key]['streamUrl'] = '';
                $videos[$key]['videoId'] = '';
                $videos[$key]['requiresGrant'] = 1;
                $videos[$key]['encrypted'] = 1;
                continue;
            }
            if ($vtype === 'gdrive' && $url !== '' && strpos($url, 'http://') !== 0 && strpos($url, 'https://') !== 0) {
                if (!$gdrive_loaded) {
                    $this->load->library('GoogleDriveCredentialManager', null, 'gdrive_api');
                    $gdrive_loaded = true;
                }
                if (isset($this->gdrive_api) && method_exists($this->gdrive_api, 'buildSignedStreamUrl')) {
                    $signed = $this->gdrive_api->buildSignedStreamUrl(
                        (int)(isset($value['adminId']) ? $value['adminId'] : $admin_id),
                        (int)$value['id'],
                        (int)$student_id,
                        (int)$batch_id,
                        7200
                    );
                    $videos[$key]['url'] = $signed;
                    $videos[$key]['streamUrl'] = $signed;
                }
                $videos[$key]['videoId'] = '';
                continue;
            }

            // Extract YouTube ID using regex
            preg_match(
                '%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i',
                $url,
                $match
            );

            // Add videoId to response
            $videos[$key]['videoId'] = isset($match[1]) ? $match[1] : '';
        }
    }
    
    // Count total videos for pagination
    if ($topic_where !== '') {
        $this->db->where($topic_where, NULL, FALSE);
    }
    if ($subject_where !== '') {
        $this->db->where($subject_where, NULL, FALSE);
    }
    $total_count = $this->db_model->countAll(
        'video_lectures use index (id)',
        $conditions
    );

    // Attach per-video student progress when student_id is provided
    if (!empty($data['student_id']) && !empty($videos)) {
        $sid_prog = (int)$data['student_id'];
        $bid_prog = (int)$batch_id;
        $this->load->helper('course_progress');
        course_progress_ensure_schema($this->db);
        $prog_rows = $this->db_model->select_data(
            'video_lecture_id, progress_pct, watch_seconds, completed',
            'student_video_progress',
            array('student_id' => $sid_prog, 'batch_id' => $bid_prog)
        );
        $prog_map = array();
        foreach ($prog_rows as $pr) {
            $prog_map[(int)$pr['video_lecture_id']] = $pr;
        }
        foreach ($videos as $k => $v) {
            $vid_id = (int)$v['id'];
            $videos[$k]['student_progress'] = isset($prog_map[$vid_id])
                ? array(
                    'progress_pct'  => (float)$prog_map[$vid_id]['progress_pct'],
                    'watch_seconds' => (int)$prog_map[$vid_id]['watch_seconds'],
                    'completed'     => (bool)$prog_map[$vid_id]['completed'],
                )
                : array('progress_pct' => 0.0, 'watch_seconds' => 0, 'completed' => false);
        }
    }
    
    // Return response
    if(!empty($videos)){
        $googleApiKey = getenv('GOOGLE_API_KEY') ?: (string) $this->general_settings('google_api_key');
        $arr = array(
            'videoLecture' => $videos, // Note: "videoLecture" not "videoLectures"
            'totalCount' => $total_count,
            'encCode' => $googleApiKey !== '' ? base64_encode($googleApiKey) : '',
            'status' => 'true',
            'msg' => $this->lang->line('ltr_fetch_successfully')
        );
    } else {
        $arr = array(
            'status' => 'false',
            'msg' => 'No videos found for this chapter'
        );
    }
    
    echo json_encode($arr);
}

/** Authenticated Android playback grant for restricted lectures. */
function video_play_grant(){
    $data = $_REQUEST;
    $student_id = !empty($data['student_id']) ? (int) $data['student_id'] : 0;
    $batch_id = !empty($data['batch_id']) ? (int) $data['batch_id'] : 0;
    $video_id = !empty($data['video_id']) ? (int) $data['video_id'] : 0;
    $token = isset($data['token']) ? trim((string) $data['token']) : '';
    if (!$student_id || !$batch_id || !$video_id || $token === '') {
        echo json_encode(array('status'=>'false','code'=>'AUTH_REQUIRED','msg'=>'Please sign in again.'));
        return;
    }
    // Check app-only policy before granting pre-encrypted direct Drive playback
    $vrow = $this->db->select('id,admin_id,video_type,url')->get_where('video_lectures', array('id' => $video_id), 1)->row_array();
    $vtype = !empty($vrow['video_type']) ? strtolower(trim((string)$vrow['video_type'])) : '';
    if ($vtype === 'gdrive_enc') {
        $cHdr = strtolower(trim((string)$this->input->get_request_header('X-NexEdu-Client', TRUE)));
        $ua = strtolower((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
        $isApp = in_array($cHdr, array('android', 'desktop', 'electron', 'ios', 'apple', 'ipad', 'macos', 'classbackup'), true)
            || strpos($ua, 'okhttp') !== false || strpos($ua, 'electron') !== false || strpos($ua, 'nexedu') !== false || strpos($ua, 'classbackup') !== false;
        if (!$isApp) {
            echo json_encode(array('status'=>'false','success'=>false,'code'=>'APP_ONLY','msg'=>'This encrypted lecture can only be played inside the authorized mobile or desktop app.'));
            return;
        }
    }

    // The constructor has already validated student_id + token + active batch.
    $this->load->library('VideoViewRestrictionService', null, 'video_views');
    $result = $this->video_views->grant($student_id, $batch_id, $video_id);
    if (!empty($result['success'])) {
        $result['videoType'] = $vtype;
        if ($vtype === 'gdrive_enc' && !empty($vrow['url'])) {
            $this->load->library('GoogleDriveCredentialManager', null, 'gdrive_api');
            try {
                $spec = $this->gdrive_api->getDirectEncryptedPlaySpec((int)$vrow['admin_id'], (string)$vrow['url'], $video_id);
                $result['url']           = $spec['stream_url'];
                $result['streamUrl']     = $spec['stream_url'];
                $result['streamHeaders'] = $spec['stream_headers'];
                $result['encrypted']     = true;
                $result['decKey']        = $spec['dec_key'];
                $result['decIv']         = $spec['dec_iv'];
                $result['mimeType']      = $spec['orig_mime'];
            } catch (Exception $e) {
                $result = array('success' => false, 'code' => 'KEY_ERROR', 'message' => $e->getMessage());
            }
        } elseif ($vtype === 'gdrive' && !empty($result['url']) && strpos((string)$result['url'], 'http') !== 0) {
            $this->load->library('GoogleDriveCredentialManager', null, 'gdrive_api');
            if (isset($this->gdrive_api) && method_exists($this->gdrive_api, 'buildSignedStreamUrl')) {
                $signed = $this->gdrive_api->buildSignedStreamUrl((int)$vrow['admin_id'], $video_id, $student_id, $batch_id, 7200);
                $result['url'] = $signed;
                $result['streamUrl'] = $signed;
            }
        }
    }
    $result['status'] = !empty($result['success']) ? 'true' : 'false';
    $result['msg'] = isset($result['message']) ? $result['message'] : (!empty($result['success']) ? 'Playback granted.' : 'Playback denied.');
    echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}
    function viewVacancy()
    {   
        $data = $_REQUEST;
        if(isset($data['admin_id'])){
            
            if(!empty($data['student_id'])){
                $this->viewNotificationStatus($data['student_id'],'vacancy');
             }
            $currentDate = date("Y-m-d");
            $admin_id  =  $data['admin_id'];
            $vid = isset($_POST['vid'])?$_POST['vid']:'';
            if(!empty($vid)){
               $con = array('admin_id'=>$admin_id,'last_date >= '=> $currentDate,'status'=>1,'id'=>$vid);
            }else{
               $con = array('admin_id'=>$admin_id,'last_date >= '=> $currentDate,'status'=>1);
            }
            $vacancy = $this->db_model->select_data('id,title,description,start_date as startDate,last_date as lastDate,mode,files,status,admin_id as adminId,added_at as addedAt','vacancy use index (id)',$con,'',array('id','desc'));
            if (!empty($vacancy)){
                foreach($vacancy as $key=>$value){
                    $vacancy[$key]['startDate']= date('d-m-Y', strtotime($value['startDate']));
                    $vacancy[$key]['lastDate']= date('d-m-Y', strtotime($value['lastDate']));
                    $vacancy[$key]['addedAt']= date('d-m-Y', strtotime($value['addedAt']));
                }
                $arr = array(
                    'vacancy' => $vacancy,
                    'filesUrl' => base_url('uploads/vacancy/'),
                    'status' => 'true',
                    'msg' => $this->lang->line('ltr_fetch_successfully'),
                );
            }else{
                $arr = array(
                    'status' => 'false',
                    'msg' => $this->lang->line('ltr_no_record_msg')
                );
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            ); 
        }
        echo json_encode($arr);
    }
 	function app_version(){
        $appVersion = $this->db_model->select_data('*','app_versions');
 	    if(!empty($appVersion)){
			$arr = array( 
        				'status'=>'true',
        				'version'=>$appVersion[0]['latest_version'],
        			);
		}else{
			$arr = array('status'=>'false');
		}
		echo json_encode($arr);
 	}
 	function update_version(){
        $data =	$_REQUEST;
        if(isset($data['version'])){
            $ins = $this->db_model->update_data_limit('app_versions',array('latest_version'=>$data['version']),array('id'=>1),1);
            if($ins){
               $arr = array(
                   'status' => 'true',
                   'msg' => $this->lang->line('ltr_appv_updated_msg')
               );
           }else{
               $arr = array('status'=>'false');
           }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            ); 
        }
		echo json_encode($arr);
     }
    function last_login_time(){
        $data =	$_REQUEST;
        if(isset($data['student_id'])){
            $ins = $this->db_model->update_data_limit('students',array('last_login_app'=>date('Y-m-d H:i:s')),array('id'=>$data['student_id']),1);
            if($ins){
               $arr = array(
                   'status' => 'true',
               );
           }else{
               $arr = array('status'=>'false');
           }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            ); 
        }
        echo json_encode($arr);
    }
    function db_new_changes(){
        $data =	$_REQUEST;
      
        if(isset($data['admin_id']) && isset($data['student_id']) && isset($data['batch_id'])){
            $admin_id = $data['admin_id'];
            $student_id = $data['student_id'];
            $batch_id = $data['batch_id'];
            
            $last_login = $this->db_model->select_data('last_login_app','students use index(id)',array('id'=>$student_id),1);
       
            if($last_login[0]['last_login_app'] != '0000-00-00 00:00:00'){
                
                $lastLoginTime = $last_login[0]['last_login_app'];
             
                // Show live classes from all batches, not just the student's batch
                $extraData = $this->db_model->select_data('extra_classes.id,extra_classes.admin_id as adminId,extra_classes.date, extra_classes.start_time as startDate,extra_classes.end_time as endTime,extra_classes.teacher_id as teacherId,extra_classes.description,extra_classes.status,extra_classes.batch_id as batchId,extra_classes.added_at as addedAt,extra_classes.completed_date_time as completedDateTime,users.name,users.teach_gender as teachGender','extra_classes use index(id)',array('extra_classes.admin_id'=>$admin_id,'extra_classes.added_at >= '=>$lastLoginTime,'date >=' => date('Y-m-d')),'',array('date','asc'),'',array('users','users.id = extra_classes.teacher_id'));
                $extraClass =array();
                if(!empty($extraData)){
                    foreach($extraData as $key=>$value){
                        $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id >= '=>$student_id,'notice_type'=>'extraClass'));
                        if(empty($view_n)){
                            $extraClass[$key]=$value;
                        }else{
                            if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                $extraClass[$key]=$value;
                            }
                        }
                    }
                }
                
                $homewrk = $this->db_model->select_data('homeworks.id, homeworks.admin_id as adminId,homeworks.teacher_id as teacherId, homeworks.date,homeworks.subject_id as subjectId, homeworks.batch_id as batchId, homeworks.description,homeworks.added_at as addedAt,users.name,users.teach_gender as teachGender,subjects.subject_name as subjectName','homeworks use index (id)',array('homeworks.admin_id'=>$admin_id,'homeworks.added_at >= '=>$lastLoginTime,'homeworks.batch_id'=>$batch_id,'date >=' => date('Y-m-d')),'',array('id','desc'),'',array('multiple',array(array('users','users.id = homeworks.teacher_id'),array('subjects','subjects.id = homeworks.subject_id'))),'');
                $homewrkData=array();
                if(!empty($homewrk)){
                    foreach($homewrk as $key=>$value){
                     $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id >= '=>$student_id,'notice_type'=>'homeWork'));
                        if(empty($view_n)){
                            $homewrkData[$key]=$value;
                        }else{
                            if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                $homewrkData[$key]=$value;
                            }
                        }
                    }
                }
                
                $likev = array('batch',$batch_id);
                $videosData = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt, video_type as videoType','video_lectures use index (id)',array('admin_id'=>$admin_id,'added_at >= '=>$lastLoginTime),'',array('id','desc'),$likev);
                $videos =array();
              
                if(!empty($videosData)){
                    foreach($videosData as $key=>$value){
                        $sub_id =$this->db_model->select_data('subject_id','batch_subjects',array('batch_id'=>$batch_id),1);
                        if(!empty($sub_id)){
                            $sub_name =$this->db_model->select_data('subject_name','subjects',array('id'=>$sub_id[0]['subject_id']),1);
                            if(!empty($sub_name)){
                               // if($sub_name[0]['subject_name']==$value['subject']){
                                    $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id'=>$student_id,'notice_type'=>'videoLecture'));
                                    if(empty($view_n)){
                                        $videos[$key]=$value;
                                        $url = $value['url'];
                                        preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                                        $videos[$key]['videoId']=$match[1];
                                    }else{
                                        if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                            $videos[$key]=$value;
                                            $url = $value['url'];
                                        preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                                        $videos[$key]['videoId']=$match[1];
                                        }
                                    }
                            //  }
                            }
                        }
                        
                    }
                }
                
                $vacancyData = $this->db_model->select_data('id,title,description,start_date as startDate,last_date as lastDate,mode,files,status,admin_id as adminId,added_at as addedAt','vacancy use index (id)',array('admin_id'=>$admin_id,'last_date >= '=> date("Y-m-d"),'status'=>1,'added_at >='=>$lastLoginTime),'',array('id','desc'));
                $vacancy=array();
                if(!empty($vacancyData)){
                    foreach($vacancyData as $key=>$value){
                        $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id >= '=>$student_id,'notice_type'=>'vacancy'));
                        if(empty($view_n)){
                            $vacancy[$key]=$value;
                        }else{
                            if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                $vacancy[$key]=$value;
                            }
                        }
                    }
                }
                
                $noticesData = $this->db_model->select_data('`id`, `title`, `description`, `notice_for` as noticeFor, `status`, `date`, `admin_id` as adminId, `student_id` as studentId, `teacher_id` as teacherId, `added_at` as addedAt, `added_by` as addedBy, `read_status` as readStatus','notices use index (id)',"admin_id = $admin_id AND status = 1 AND (notice_for = 'Student' OR notice_for = 'Both' OR student_id = $student_id) AND added_at >= '$lastLoginTime' AND date >= CURDATE()",'',array('id','desc'));
                
                $notices=array();
                if(!empty($noticesData)){
                    foreach($noticesData as $key=>$value){
                        $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id'=>$student_id,'notice_type'=>'notices'));
                        if(empty($view_n)){
                            $notices[$key]=$value;
                        }else{
                            if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                $notices[$key]=$value;
                            }
                        }
                    }
                }
                
                $practice_paper = $this->db_model->select_data('id,name,time_duration as timeDuration, added_at as addedAt, total_question as totalQuestion','exams use index (id)',array('type'=>2,'admin_id'=>$admin_id,'status'=>1,'batch_id'=>$batch_id,'added_at >='=>$lastLoginTime),'',array('id','desc'));
              
                 $newexampaper_test = array();       
                if(!empty($practice_paper)){
                    foreach($practice_paper as $key=>$pexam){
                            $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id'=>$student_id,'notice_type'=>'practicePaper'));
                            $paperstatus = $this->db_model->select_data('id','practice_result use index (id)',array('admin_id' => $admin_id,'student_id' => $student_id,'paper_id' => $pexam['id']),1);
                         
                            if(empty($paperstatus) && empty($view_n)){
                               // array_push($newexampaper_test,$pexam); 
                               $newexampaper_test[$key]=$pexam;
                            }else{
                                if(!empty($view_n)){
                        
                                    if(strtotime($view_n[0]['views_time'])<strtotime($pexam['addedAt'])){
                                        $newexampaper_test[$key]=$pexam;
                                        
                                      }
                                  
                                }
                            }
                        }
                    }
                    
                    
                $mock_paper = $this->db_model->select_data('id,name,time_duration as timeDuration, added_at as addedAt, total_question as  totalQuestion,mock_sheduled_date as mockSheduledDate,mock_sheduled_time as mockSheduledTime','exams use index (id)',array('type' => 1,'admin_id' => $admin_id,'status' => 1,'batch_id' => $batch_id,'mock_sheduled_date >=' => date('Y-m-d'),'added_at >='=>$lastLoginTime),'',array('id','desc'));
             
                $mockPaper = array();            
                if(!empty($mock_paper)){
                    foreach($mock_paper as $exam){
                         
                            // $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id >= '=>$student_id,'notice_type'=>'mockPaper'));
                            $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id'=>$student_id,'notice_type'=>'mockPaper'));
                            $paperstatus = $this->db_model->select_data('id','mock_result use index (id)',array('admin_id' => $admin_id,'student_id' => $student_id,'paper_id' => $exam['id']),1);
                            
                          if($exam['mockSheduledDate']==date('Y-m-d')){
                               
                                if(strtotime($exam['mockSheduledTime'])>strtotime(date('H:i:s'))){
                                   
                                    if(empty($paperstatus) && empty($view_n)){
                                    array_push($mockPaper,$exam); 
                                    }else{
                                    
                                        if(!empty($view_n)){
                                            if(strtotime($view_n[0]['views_time'])<strtotime($exam['addedAt'])){
                                                //$new_exampaper=$exam;
                                                array_push($mockPaper,$exam);
                                              }
                                          
                                        }
                                    }
                                }
                            }else{
                               
                                if(empty($paperstatus) && empty($view_n)){
                                    
                                array_push($mockPaper,$exam); 
                                    }else{
                                       
                                        if(!empty($view_n)){
                                            if(strtotime($view_n[0]['views_time'])<strtotime($exam['addedAt'])){
                                                array_push($mockPaper,$exam);
                                              }
                                          
                                        }
                                    }
                            }
                         
                            
                        }
                    }
                  
                // MCQ V2 — inject new practice tests (type=2) published since last login
                $prev_dbg = $this->db->db_debug; $this->db->db_debug = false;
                $mcqv2_practice_raw = $this->db->query(
                    "SELECT id, title AS name, duration_seconds AS timeDuration, created_at AS addedAt,
                            (SELECT COUNT(*) FROM mcq_questions WHERE test_id = mcq_tests.id) AS totalQuestion
                     FROM mcq_tests
                     WHERE batch_id = ? AND type = 2 AND status = 'PUBLISHED' AND proctoring_enabled = 0 AND created_at >= ?",
                    array($batch_id, $lastLoginTime)
                );
                $this->db->db_debug = $prev_dbg;
                if ($mcqv2_practice_raw) {
                    foreach ($mcqv2_practice_raw->result_array() as $mp2) {
                        $prev2 = $this->db->db_debug; $this->db->db_debug = false;
                        $att2 = $this->db->query(
                            "SELECT id FROM mcq_attempts WHERE test_id=? AND student_id=? AND status='SUBMITTED' LIMIT 1",
                            array($mp2['id'], $student_id)
                        )->row_array();
                        $this->db->db_debug = $prev2;
                        if (!$att2) { $mp2['source']='mcqv2'; $mp2['test_type']='practice'; $newexampaper_test[] = $mp2; }
                    }
                }
                // MCQ V2 — inject new mock tests (type=1) published since last login
                $prev_dbg = $this->db->db_debug; $this->db->db_debug = false;
                $mcqv2_mock_raw = $this->db->query(
                    "SELECT id, title AS name, duration_seconds AS timeDuration, created_at AS addedAt,
                            scheduled_date AS mockSheduledDate, start_time AS mockSheduledTime,
                            (SELECT COUNT(*) FROM mcq_questions WHERE test_id = mcq_tests.id) AS totalQuestion
                     FROM mcq_tests
                     WHERE batch_id = ? AND type = 1 AND status = 'PUBLISHED' AND proctoring_enabled = 0 AND created_at >= ?",
                    array($batch_id, $lastLoginTime)
                );
                $this->db->db_debug = $prev_dbg;
                if ($mcqv2_mock_raw) {
                    foreach ($mcqv2_mock_raw->result_array() as $mm2) {
                        $prev2 = $this->db->db_debug; $this->db->db_debug = false;
                        $att2 = $this->db->query(
                            "SELECT id FROM mcq_attempts WHERE test_id=? AND student_id=? AND status='SUBMITTED' LIMIT 1",
                            array($mm2['id'], $student_id)
                        )->row_array();
                        $this->db->db_debug = $prev2;
                        if (!$att2) { $mm2['source']='mcqv2'; $mm2['test_type']='mock'; $mockPaper[] = $mm2; }
                    }
                }

                $addNewBook=array();
                $like = array('batch','"'.$batch_id.'"');
    		    $book_pdf =$this->db_model->select_data('id,admin_id as adminId, title, batch, topic, subject, file_name as fileName,  status, added_by as addedBy, added_at as addedAt','book_pdf use index (id)',array('status'=>1,'added_at >= '=>$lastLoginTime),'',array('id','desc'),$like);
    		    if(!empty($book_pdf)){
    		        foreach($book_pdf as $key=>$value){
    		            $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id >= '=>$student_id,'notice_type'=>'book_notes_paper'));
                        if(empty($view_n)){
                            $addNewBook[$key]=$value;
                            $addNewBook[$key]['url']= base_url('uploads/book/');
                        }else{
                            if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                $addNewBook[$key]=$value;
                                $addNewBook[$key]['url']= base_url('uploads/book/');
                            }
                        }
    		        }
    		    }
    		    
    		    $addNewNotes=array();
    		    $notes_pdf =$this->db_model->select_data('id,admin_id as adminId, title, batch, topic, subject, file_name as fileName,  status, added_by as addedBy, added_at as addedAt','notes_pdf use index (id)',array('status'=>1,'added_at >= '=>$lastLoginTime),'',array('id','desc'),$like);
    		    if(!empty($notes_pdf)){
    		        foreach($notes_pdf as $key=>$value){
    		            
    		            $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id >= '=>$student_id,'notice_type'=>'book_notes_paper'));
                        if(empty($view_n)){
                            $addNewNotes[$key]=$value;
                            $addNewNotes[$key]['url']= base_url('uploads/notes/');
                        }else{
                            if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                $addNewNotes[$key]=$value;
                                $addNewNotes[$key]['url']= base_url('uploads/notes/');
                            }
                        }
    		        }
    		    }
    		    
    		    $addOldPaper=array();
                $newexampaper =$this->db_model->select_data('id,admin_id as adminId, title, batch, topic, subject, file_name as fileName,  status, added_by as addedBy, added_at as addedAt','old_paper_pdf use index (id)',array('status'=>1,'added_at >= '=>$lastLoginTime),'',array('id','desc'),$like);
    		    
    		    if(!empty($newexampaper)){
    		        foreach($newexampaper as $key=>$value){
    		            
    		            $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id >= '=>$student_id,'notice_type'=>'book_notes_paper'));
                        if(empty($view_n)){
                            $addOldPaper[$key]=$value;
                            $addOldPaper[$key]['url']= base_url('uploads/oldpaper/');
                        }else{
                            if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                $addOldPaper[$key]=$value;
                                $addOldPaper[$key]['url']= base_url('uploads/oldpaper/');
                            }
                        }
    		        }
    		    }
                
                $arr = array(
                    'status'=>'true',
                    'extraClass'=> $extraClass,
                    'homeWork'=>$homewrkData,
                    'videoLecture'=>$videos,
                    'vacancy'=>$vacancy,
                    'notices'=>$notices,
                    'practicePaper'=>array_values($newexampaper_test),
                    'mockPaper'=>array_values($mockPaper),
                    'addOldPaper'=>$addOldPaper,
                    'addNewBook'=>$addNewBook,
                    'addNewNotes'=>$addNewNotes,
                ); 
                
            }else{
                $arr = array('status'=>'false','msg'=>$this->lang->line('ltr_its_first_login'));
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            ); 
        }
        echo json_encode($arr);
    }
    
    function viewNotificationStatus($student_id='',$notice_type=''){
        $data = $_REQUEST;
        if(!empty($student_id) && !empty($notice_type)){
            
           
             $data_arr=array();
             $cu_date = date('Y-m-d H:i:s');
             $data_arr['student_id']=$student_id;
             $data_arr['notice_type']=$notice_type;
             $noticeD = $this->db_model->select_data('*','views_notification_student',array('student_id'=>$student_id,'notice_type'=>$notice_type),1);
             if(!empty($noticeD)){
                 $this->db_model->update_data_limit('views_notification_student ',array('views_time'=>$cu_date),array('n_id'=>$noticeD[0]['n_id']),1);
             }else{
                 $data_arr = $this->security->xss_clean($data_arr);
                 $ins = $this->db_model->insert_data('views_notification_student',$data_arr);
                
             }
        }
                
            return;
            
    }
    
    
   function getLiveClassData() {
    $data = $_REQUEST;

    if(isset($data['student_id']) && !empty($data['student_id'])) {
        $student_id = (int)$data['student_id'];
        $student = $this->db_model->select_data('id,status,login_status,token,token_hash,app_version','students use index (id)',array('id'=>$student_id),1);
        if(empty($student) || (string)$student[0]['status'] !== '1'){
            echo json_encode(array('status'=>'false','msg'=>'ID suspended by admin. Please contact support.'));
            return;
        }
        if((int)$student[0]['login_status'] !== 1){
            echo json_encode(array('status'=>'false','msg'=>$this->lang->line('ltr_logout')));
            return;
        }
        $token = isset($data['token']) ? trim((string)$data['token']) : '';
        $app_ver = (int)($student[0]['app_version'] ?? 0);
        if($token !== '' && $app_ver >= 47){
            $token_hash = (string)($student[0]['token_hash'] ?? '');
            $legacy_token = (string)($student[0]['token'] ?? '');
            $valid_token = (isset($this->Device_model) && method_exists($this->Device_model, 'validate_student_token'))
                ? $this->Device_model->validate_student_token($student_id, $token, 0, $token_hash, $legacy_token)
                : ($token_hash !== '' ? hash_equals($token_hash, hash('sha256', $token)) : ($legacy_token !== '' && hash_equals($legacy_token, $token)));
            if(!$valid_token){
                echo json_encode(array('status'=>'false','msg'=>$this->lang->line('ltr_logout')));
                return;
            }
        }

        $batch_ids = array();
        $add_batch_id = function ($raw) use (&$batch_ids) {
            $s = trim((string)$raw);
            if ($s === '' || $s === '0') {
                return;
            }
            if (!in_array($s, $batch_ids, true)) {
                $batch_ids[] = $s;
            }
        };

        // Prefer active enrolled batches across all student enrollments
        if (method_exists($this, 'get_active_enrolled_batches')) {
            $activeBatches = $this->get_active_enrolled_batches($student_id);
            if (!empty($activeBatches)) {
                foreach ($activeBatches as $ab) {
                    $add_batch_id(isset($ab['id']) ? $ab['id'] : '');
                }
            }
        }
        // Also merge sudent_batchs and students.batch_id (active batches only) so nothing is missed
        $rows = $this->db_model->select_data('batch_id','sudent_batchs',array('student_id'=>$student_id));
        if(!empty($rows)){
            foreach($rows as $r){
                $add_batch_id(isset($r['batch_id']) ? $r['batch_id'] : '');
            }
        }
        $stu_batch = $this->db_model->select_data('batch_id','students use index (id)',array('id'=>$student_id),1);
        if(!empty($stu_batch) && isset($stu_batch[0]['batch_id'])){
            $add_batch_id($stu_batch[0]['batch_id']);
        }

        $batch_ids = array_values(array_unique($batch_ids));

        if(empty($batch_ids)){
            echo json_encode(array('status'=>'false','msg'=>$this->lang->line('ltr_no_record_msg')));
            return;
        }

        $live_sel = 'live_class_history.id,live_class_history.batch_id,live_class_history.subject_id,live_class_history.chapter_id,live_class_history.start_time,live_class_history.date,live_class_history.type_class,users.name,batches.batch_name,subjects.subject_name,chapters.chapter_name';
        if ($this->db->field_exists('meeting_number', 'live_class_history')) {
            $live_sel .= ',live_class_history.meeting_number AS history_meeting_number';
        }
        if ($this->db->field_exists('students_camera_allowed', 'live_class_history')) {
            $live_sel .= ',live_class_history.students_camera_allowed';
        }
        $this->db->select($live_sel);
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
        $this->db->or_where('live_class_history.end_time', '00:00:00');
        $this->db->group_end();
        $this->db->order_by('live_class_history.id','desc');
        $rows_active = $this->db->get()->result_array();

        $data_list = array();
        $seen = array();
        $this->load->helper('livekit');
        $lkCfgList = function_exists('nexedu_livekit_get_config') ? nexedu_livekit_get_config($this) : array('effectiveProvider' => 'jitsi', 'wsUrl' => '');
        $lkProvider = ($lkCfgList['effectiveProvider'] === 'livekit') ? 'livekit' : 'jitsi';
        if(!empty($rows_active)){
            foreach($rows_active as $row){
                $bid = trim((string)(isset($row['batch_id']) ? $row['batch_id'] : ''));
                if($bid === '' || $bid === '0'){ continue; }
                if(isset($seen[$bid])){ continue; }
                $seen[$bid] = true;

                $setting = $this->db_model->select_data('meeting_number,password','jetsi_setting',array('batch'=>$bid),1,array('id','desc'));
                $meetingNumber = !empty($row['history_meeting_number']) ? trim((string)$row['history_meeting_number']) : '';
                $password = '';

                if(!empty($setting)){
                    if($meetingNumber === ''){
                        $meetingNumber = trim((string)$setting[0]['meeting_number']);
                    }
                    $password = !empty($setting[0]['password']) ? $setting[0]['password'] : '';
                }
                if($meetingNumber === ''){
                    $batch_name = !empty($row['batch_name']) ? $row['batch_name'] : ('batch'.$bid);
                    $meetingNumber = preg_replace('/[^a-zA-Z0-9]/', '', $batch_name) . $bid;
                }

                $cam_allow = 0;
                if (isset($row['students_camera_allowed']) && (int)$row['students_camera_allowed'] === 1) {
                    $cam_allow = 1;
                }

                $data_list[] = array(
                    'id' => $row['id'],
                    'batch_id' => $bid,
                    'batchName' => !empty($row['batch_name']) ? $row['batch_name'] : ('Batch '.$bid),
                    'name' => !empty($row['name']) ? $row['name'] : 'Teacher',
                    'subjectName' => !empty($row['subject_name']) ? $row['subject_name'] : 'Live Class',
                    'chapterName' => !empty($row['chapter_name']) ? $row['chapter_name'] : 'Session Active',
                    'start_time' => !empty($row['start_time']) ? $row['start_time'] : '',
                    'date' => !empty($row['date']) ? $row['date'] : date('Y-m-d'),
                    'type_class' => 2,
                    'liveProvider' => $lkProvider,
                    'livekitWsUrl' => ($lkProvider === 'livekit') ? (string)$lkCfgList['wsUrl'] : '',
                    'meetingNumber' => $meetingNumber,
                    'meeting_number' => $meetingNumber,
                    'password' => $password,
                    'students_camera_allowed' => $cam_allow
                );
            }
        }

        if(!empty($data_list)){
            echo json_encode(array('status'=>'true','data'=>$data_list,'msg'=>$this->lang->line('ltr_fetch_successfully')));
        }else{
            echo json_encode(array('status'=>'false','msg'=>$this->lang->line('ltr_no_record_msg')));
        }
        return;
    }

    if(isset($data['batch_id']) && trim((string)$data['batch_id']) !== '') {
        // Match checkActiveLiveClassJetsi: do not (int)-cast request batch_id (non-numeric → 0 breaks lookups).
        $batch_id = trim((string)$data['batch_id']);
        $setting = $this->db_model->select_data('meeting_number as meetingNumber, password','jetsi_setting',array('batch' => $batch_id),1,array('id', 'desc'));

        $meetingNumber = '';
        $password = '';

        if (!empty($setting)) {
            $meetingNumber = trim((string)$setting[0]['meetingNumber']);
            $password = !empty($setting[0]['password']) ? $setting[0]['password'] : '';
        }
        if ($meetingNumber === '') {
            $batch_info = $this->db_model->select_data('id,batch_name','batches',array('id'=>$batch_id),1);
            if(!empty($batch_info)){
                $meetingNumber = !empty($batch_info[0]['batch_name'])
                    ? preg_replace('/[^a-zA-Z0-9]/', '', $batch_info[0]['batch_name']) . $batch_id
                    : 'batch' . $batch_id;
            }
        }

        if ($meetingNumber !== '') {
            $this->load->helper('livekit');
            $lkCfgBatch = function_exists('nexedu_livekit_get_config') ? nexedu_livekit_get_config($this) : array('effectiveProvider' => 'jitsi', 'wsUrl' => '');
            $lkBatchProvider = ($lkCfgBatch['effectiveProvider'] === 'livekit') ? 'livekit' : 'jitsi';
            $arr = array(
                'data' => array(array(
                    'meetingNumber' => $meetingNumber,
                    'meeting_number' => $meetingNumber,
                    'password' => $password,
                    'liveProvider' => $lkBatchProvider,
                    'livekitWsUrl' => ($lkBatchProvider === 'livekit') ? (string)$lkCfgBatch['wsUrl'] : '',
                    'batch_id' => $batch_id,
                    'batchId' => $batch_id,
                )),
                'status' => 'true',
                'msg' => $this->lang->line('ltr_fetch_successfully')
            );
        } else {
            $arr = array('status' => 'false', 'msg' => $this->lang->line('ltr_no_record_msg'));
        }
    } else {
        $arr = array('status' => 'false', 'msg' => $this->lang->line('ltr_missing_parameters_msg'));
    }

    echo json_encode($arr);
}

    function getAttendance(){ 
        $data = $_REQUEST;
        if(isset($data['student_id']) && isset($data['month']) && isset($data['year'])){
            $student_id = $data['student_id'];
            $year=$data['year'];
            $month=$data['month'];
            $like = array('date',$year.'-'.$month);
            $attendance = $this->db_model->select_data('student_id as studentId,added_id as addedId,date,time','attendance use index (id)',array('student_id'=>$student_id),'','',$like,'','');
            if (!empty($attendance)) {
                $arr = array(
                    'attendance' => $attendance,
                    'status' => 'true',
                    'msg' => $this->lang->line('ltr_fetch_successfully')
                );
            }else{
                $arr = array(
                    'status' => 'false',
                    'msg' => $this->lang->line('ltr_no_record_msg')
                );
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            );
        }
        echo json_encode($arr);
    }

    /** App: lecture watch ping (POST student_id, batch_id, video_id, current_time, duration, delta_sec). */
    function student_video_progress_ping(){
        $data = $_REQUEST;
        $student_id = isset($data['student_id']) ? (int)trim((string)$data['student_id']) : 0;
        $batch_id = isset($data['batch_id']) ? (int)trim((string)$data['batch_id']) : 0;
        $video_id = isset($data['video_id']) ? (int)trim((string)$data['video_id']) : 0;
        $current_time = isset($data['current_time']) ? (float)$data['current_time'] : 0.0;
        $duration = isset($data['duration']) ? (float)$data['duration'] : 0.0;
        $delta_sec = isset($data['delta_sec']) ? (int)$data['delta_sec'] : 0;

        if ($student_id <= 0 || $batch_id <= 0 || $video_id <= 0) {
            echo json_encode(array('status' => 'false', 'msg' => $this->lang->line('ltr_missing_parameters_msg')));
            return;
        }

        $this->load->helper('course_progress');
        course_progress_ensure_schema($this->db);

        $stu = $this->db_model->select_data('batch_id', 'students use index (id)', array('id' => $student_id), 1);
        if (empty($stu)) {
            echo json_encode(array('status' => 'false', 'msg' => 'Invalid student'));
            return;
        }
        $pb = (int)$stu[0]['batch_id'];
        if ($pb !== $batch_id) {
            $enr = $this->db_model->select_data('id', 'sudent_batchs', array('student_id' => $student_id, 'batch_id' => $batch_id), 1);
            if (empty($enr)) {
                echo json_encode(array('status' => 'false', 'msg' => 'Batch mismatch'));
                return;
            }
        }

        $vid = $this->db_model->select_data('id,batch', 'video_lectures', array('id' => $video_id, 'status' => 1), 1);
        if (empty($vid) || trim((string)$vid[0]['batch']) !== (string)$batch_id) {
            echo json_encode(array('status' => 'false', 'msg' => 'Invalid video'));
            return;
        }

        $progress_pct = 0;
        if (is_finite($duration) && $duration > 0 && is_finite($current_time) && $current_time >= 0) {
            $progress_pct = min(100, round(($current_time / $duration) * 100, 2));
        }
        $completed = ($progress_pct >= 90) ? 1 : 0;
        $existing = $this->db_model->select_data('*', 'student_video_progress', array('student_id' => $student_id, 'video_lecture_id' => $video_id, 'batch_id' => $batch_id), 1);
        $watch_add = ($delta_sec > 0 && $delta_sec <= 120) ? $delta_sec : 0;
        if (!empty($existing)) {
            $prev_pct = (float)$existing[0]['progress_pct'];
            $ws = (int)$existing[0]['watch_seconds'] + $watch_add;
            $new_pct = max($prev_pct, $progress_pct);
            $completed = ($completed || !empty($existing[0]['completed']) || $new_pct >= 90) ? 1 : 0;
            $this->db->where('id', (int)$existing[0]['id'])->update('student_video_progress', array(
                'progress_pct' => $new_pct,
                'watch_seconds' => $ws,
                'completed' => $completed,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        } else {
            $this->db->insert('student_video_progress', array(
                'student_id' => $student_id,
                'video_lecture_id' => $video_id,
                'batch_id' => $batch_id,
                'progress_pct' => $progress_pct,
                'watch_seconds' => $watch_add,
                'completed' => $completed,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
        course_progress_recompute_student_batch($this, $student_id, $batch_id);
        echo json_encode(array('status' => 'true', 'msg' => 'ok'));
    }

    /** App: batch progress snapshot (POST student_id, batch_id). */
    function get_course_progress(){
        $data = $_REQUEST;
        $student_id = isset($data['student_id']) ? (int)trim((string)$data['student_id']) : 0;
        $batch_id = isset($data['batch_id']) ? (int)trim((string)$data['batch_id']) : 0;
        if ($student_id <= 0 || $batch_id <= 0) {
            echo json_encode(array('status' => 'false', 'msg' => $this->lang->line('ltr_missing_parameters_msg')));
            return;
        }
        $this->load->helper('course_progress');
        course_progress_ensure_schema($this->db);
        $tr = $this->db_model->select_data('*', 'batch_course_tracking', array('batch_id' => $batch_id), 1);
        $row = !empty($tr) ? $tr[0] : array(
            'attendance_enabled' => 0,
            'mandatory_attendance_pct' => 75.0,
            'certificate_progress_enabled' => 0,
            'certificate_min_progress_pct' => 80.0,
        );
        $snap = course_progress_recompute_student_batch($this, $student_id, $batch_id);
        if ($snap === null) {
            echo json_encode(array('status' => 'false', 'msg' => 'Unable to load progress'));
            return;
        }
        $certIssued = $this->db_model->select_data('id', 'certificate', array('student_id' => $student_id, 'batch_id' => $batch_id), 1);
        $certificate_download_url = '';
        if (!empty($certIssued)) {
            // Lazy-render the PDF if it's missing so the app's "Download
            // certificate" button always resolves to a real file (covers
            // legacy installs where the PDF was never written to disk).
            $this->load->helper('certificate');
            $cert_render = nexedu_render_certificate_pdf($this, $student_id, $batch_id, false);
            if (!empty($cert_render['ok'])) {
                $certificate_download_url = $cert_render['url'];
            }
        }
        $criteria_met = (((int)$snap['certificate_ready']) === 1) || !empty($certIssued);
        $this->load->helper('avatar');
        $completion_leaderboard = course_progress_leaderboard_batch($this, $batch_id, 10, $student_id);
        foreach ($completion_leaderboard as &$lbrow) {
            $lbrow['image'] = nexedu_profile_avatar_filename();
        }
        unset($lbrow);
        echo json_encode(array(
            'status' => 'true',
            'tracking_enabled' => true,
            'progress' => $snap,
            'certificate_issued' => !empty($certIssued),
            'certificate_criteria_met' => $criteria_met ? 1 : 0,
            'certificate_download_url' => $certificate_download_url,
            'completion_leaderboard' => $completion_leaderboard,
            'leaderboard_files_url' => nexedu_profile_avatar_files_base(),
            'settings' => array(
                'attendance_enabled' => !empty($row['attendance_enabled']) ? 1 : 0,
                'mandatory_attendance_pct' => isset($row['mandatory_attendance_pct']) ? (float)$row['mandatory_attendance_pct'] : 75.0,
                'certificate_progress_enabled' => !empty($row['certificate_progress_enabled']) ? 1 : 0,
                'certificate_min_progress_pct' => isset($row['certificate_min_progress_pct']) ? (float)$row['certificate_min_progress_pct'] : 80.0,
            ),
        ));
    }
    
    function getTopScorer(){ 
        $data = $_REQUEST;
      
        if(isset($data['batch_id'])){
            $batch_id = (int)$data['batch_id'];
            $top_three = array();

            // Try legacy exams table first
            $exam = $this->db_model->select_data('id,name','exams use index (id)',array('batch_id'=>$batch_id,'type'=>1,'mock_sheduled_date <='=>date('Y-m-d')),'1',array('id','desc'));
            if (!empty($exam)) {
                $top_three = $this->db_model->select_data(
                    'mock_result.paper_name as paperName,students.name,students.image,mock_result.percentage',
                    'mock_result use index (id)',
                    array('paper_id'=>$exam[0]['id'],'mock_result.percentage >'=>0),
                    '3',array('mock_result.percentage','desc'),'',
                    array('students','students.id=mock_result.student_id')
                );
                if (!empty($top_three)) {
                    foreach ($top_three as &$tt) { $tt['image'] = nexedu_profile_avatar_filename(); $tt['source'] = 'legacy'; }
                    unset($tt);
                }
            }

            // Fallback (or supplement) with MCQ V2 leaderboard
            if (empty($top_three)) {
                $prev_dbg = $this->db->db_debug; $this->db->db_debug = false;
                $v2_test = $this->db->query(
                    "SELECT id, title AS name FROM mcq_tests WHERE batch_id=? AND type=1 AND status='PUBLISHED' AND proctoring_enabled = 0 ORDER BY created_at DESC LIMIT 1",
                    array($batch_id)
                )->row_array();
                $this->db->db_debug = $prev_dbg;
                if ($v2_test) {
                    $prev_dbg = $this->db->db_debug; $this->db->db_debug = false;
                    $v2_leaders = $this->db->query(
                        "SELECT a.score, a.max_score,
                                ROUND((a.score/NULLIF(a.max_score,0))*100,2) AS percentage,
                                s.name, s.image
                         FROM mcq_attempts a
                         JOIN students s ON s.id = a.student_id
                         WHERE a.test_id=? AND a.status='SUBMITTED' AND a.score > 0
                         ORDER BY a.score DESC, a.time_taken_secs ASC
                         LIMIT 3",
                        array($v2_test['id'])
                    )->result_array();
                    $this->db->db_debug = $prev_dbg;
                    foreach ($v2_leaders as &$vl) {
                        $vl['paperName'] = $v2_test['name'];
                        $vl['image']     = nexedu_profile_avatar_filename();
                        $vl['source']    = 'mcqv2';
                    }
                    unset($vl);
                    $top_three = $v2_leaders;
                }
            }

            if (!empty($top_three)) {
                $arr = array(
                    'topThree' => $top_three,
                    'filesUrl' => nexedu_profile_avatar_files_base(),
                    'status' => 'true',
                    'msg' => $this->lang->line('ltr_fetch_successfully')
                );
            } else {
                $arr = array('status' => 'false', 'msg' => $this->lang->line('ltr_no_record_msg'));
            }
        } else {
            $arr = array('status'=>'false','msg'=>$this->lang->line('ltr_missing_parameters_msg'));
        }
        echo json_encode($arr);
    }
    
    function getAcademicRecord(){ 
        $data = $_REQUEST;
        if(isset($data['student_id']) && isset($data['month']) && isset($data['year']) && isset($data['batch_id'])){
            $student_id = $data['student_id'];
            $year=$data['year'];
            $month=$data['month'];
            $like = $year.'-'.$month.'-';
            $batch_id=$data['batch_id'];
            $like_batch_id='"'.$data['batch_id'].'"';
		    $data1['extraClass'] = $this->db_model->countAll('extra_class_attendance',array('student_id'=>$student_id),'','',array('date',$like));
		    $data1['totalExtraClass'] = $this->db_model->countAll('extra_classes','',array('batch_id'=>$like_batch_id),'',array('date',$like));
    	    
    		$pr_q = $this->db_model->custom_slect_query(
				"SELECT COUNT(*) AS `numrows` FROM ( SELECT practice_result.id FROM `practice_result` JOIN `exams` ON `exams`.`id`=`practice_result`.`paper_id` WHERE `student_id` = ? AND date(added_at) LIKE ? ESCAPE '!' GROUP BY `paper_id` ) a",
				array((int) $student_id, '%' . $this->db->escape_like_str($like) . '%')
			);
			$data1['practiceResult'] = isset($pr_q[0]['numrows']) ? (int) $pr_q[0]['numrows'] : 0;
    		
    		$data1['totalPracticeTest'] = $this->db_model->countAll('exams',array('batch_id'=>$batch_id,'type'=>2),'','',array('date(added_at)',$like));
    		
		    $data1['mockResult'] = $this->db_model->countAll('mock_result',array('student_id'=>$student_id),'','',array('date',$like));
		    
		    $data1['totalMockTest'] = $this->db_model->countAll('exams',array('batch_id'=>$batch_id,'type'=>1),'','',array('date(added_at)',$like));
		  
            if (!empty($data1)) {
                $arr = array(
                    'academicRecord' => $data1,
                    'status' => 'true',
                    'msg' => $this->lang->line('ltr_fetch_successfully')
                );
            }else{
                $arr = array(
                    'status' => 'false',
                    'msg' => $this->lang->line('ltr_no_record_msg')
                );
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            );
        }
        echo json_encode($arr);
    }
    
    function checkActiveLiveClassJetsi(){ 
        $data = $_REQUEST;
        if(isset($data['batch_id'])){
            // Do not cast with (int): non-numeric strings become 0 and every poll returns false → app hangs up immediately.
            $batch_id = trim((string)$data['batch_id']);
            if ($batch_id === '') {
                $arr = array(
                    'status'=>'false',
                    'msg'=>$this->lang->line('ltr_missing_parameters_msg')
                );
                echo json_encode($arr);
                return;
            }

            $selJetsi = 'users.name,users.teach_image AS teachImage,subjects.subject_name as subjectName,chapters.chapter_name as chapterName,live_class_history.end_time as endTime,live_class_history.type_class as Type';
            if ($this->db->field_exists('meeting_number', 'live_class_history')) {
                $selJetsi .= ',live_class_history.meeting_number as historyMeetingNumber';
            }
            $this->db->select($selJetsi);
            $this->db->from('live_class_history');
            $this->db->join('users','users.id = live_class_history.uid','left');
            $this->db->join('subjects','subjects.id = live_class_history.subject_id','left');
            $this->db->join('chapters','chapters.id = live_class_history.chapter_id','left');
            $this->db->where('live_class_history.batch_id', $batch_id);
            $this->db->where('live_class_history.type_class', 2);
            $this->db->group_start();
            $this->db->where('live_class_history.end_time', '');
            $this->db->or_where('live_class_history.end_time IS NULL', null, false);
            $this->db->or_where('live_class_history.end_time', '0000-00-00 00:00:00');
            $this->db->or_where('live_class_history.end_time', '00:00:00');
            $this->db->group_end();
            $this->db->order_by('live_class_history.id','desc');
            $this->db->limit(1);
            $class_row = $this->db->get()->row_array();

            if (!empty($class_row)) {
                $class_row['teachImage'] = nexedu_profile_avatar_filename();
                // Prefer exact meeting_number saved when teacher started the class (matches Student_profile)
                $meetingId = !empty($class_row['historyMeetingNumber']) ? trim((string)$class_row['historyMeetingNumber']) : '';
                unset($class_row['historyMeetingNumber']);
                if ($meetingId === '') {
                    $js = $this->db_model->select_data('meeting_number,password','jetsi_setting',array('batch'=>$batch_id),1,array('id','desc'));
                    $meetingId = !empty($js[0]['meeting_number']) ? trim($js[0]['meeting_number']) : '';
                }

                // Fallback jitsi room from batch name
                if ($meetingId === '') {
                    $batch_info = $this->db_model->select_data('id,batch_name','batches',array('id'=>$batch_id),1);
                    if (!empty($batch_info)) {
                        $meetingId = !empty($batch_info[0]['batch_name'])
                            ? preg_replace('/[^a-zA-Z0-9]/', '', $batch_info[0]['batch_name']) . $batch_id
                            : 'batch' . $batch_id;
                    }
                }

                $this->load->helper('livekit');
                $lkCfgPoll = function_exists('nexedu_livekit_get_config') ? nexedu_livekit_get_config($this) : array('effectiveProvider' => 'jitsi');
                $lkPollProvider = ($lkCfgPoll['effectiveProvider'] === 'livekit') ? 'livekit' : 'jitsi';
                $arr = array(
                    'liveClass'      => $class_row,
                    'meeting_number' => $meetingId,
                    'meetingNumber'  => $meetingId,
                    'platform'       => $lkPollProvider,
                    'liveProvider'   => $lkPollProvider,
                    'filesUrl'       => nexedu_profile_avatar_files_base(),
                    'status'         => 'true',
                    'msg'            => $this->lang->line('ltr_fetch_successfully')
                );
            } else {
                $arr = array(
                    'status' => 'false',
                    'msg' => $this->lang->line('ltr_no_record_msg')
                );
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            );
        }
        echo json_encode($arr);
    }
function checkActiveLiveClass() { 
    $data = $_REQUEST;
    
    if(isset($data['batch_id']) && !empty($data['batch_id'])) {
        $batch_id = $data['batch_id'];
        
        // Check in live_class_history for active class (end_time is NULL or empty)
        // type_class = 1 for Zoom, type_class = 2 for Jitsi
        $class_data = $this->db_model->select_data(
            'users.name, users.teach_image AS teachImage, subjects.subject_name as subjectName, 
             chapters.chapter_name as chapterName, live_class_history.end_time as endTime,
             live_class_history.type_class as typeClass',
            'live_class_history',
            array('batch_id' => $batch_id),  // Removed type_class filter to check all
            '1',
            array('live_class_history.id', 'desc'),
            '',
            array('multiple', array(
                array('users', 'users.id = live_class_history.uid'),
                array('subjects', 'subjects.id = live_class_history.subject_id'),
                array('chapters', 'chapters.id = live_class_history.chapter_id')
            ))
        );

        if (!empty($class_data)) {
            // Check if class is still active (end_time is empty or NULL)
            if (empty($class_data[0]['endTime']) || $class_data[0]['endTime'] == '0000-00-00 00:00:00') {
                $class_data[0]['teachImage'] = nexedu_profile_avatar_filename();
                $arr = array(
                    'liveClass' => $class_data[0],
                    'filesUrl' => nexedu_profile_avatar_files_base(),
                    'status' => 'true',
                    'msg' => $this->lang->line('ltr_fetch_successfully')
                );
            } else {
                $arr = array(
                    'status' => 'false',
                    'msg' => 'Class has ended'
                );
            }
        } else {
            // No live class history found, but still check if meeting settings exist
            $meeting_settings = $this->db_model->select_data(
                'meeting_number, password, status',
                'jetsi_setting',
                array('batch' => $batch_id, 'status' => 1),
                '1',
                array('id', 'desc')
            );
            
            if (!empty($meeting_settings) && !empty($meeting_settings[0]['meeting_number'])) {
                // Meeting is configured, return as active
                $arr = array(
                    'liveClass' => array(
                        'name' => 'Teacher',
                        'subjectName' => 'Live Class',
                        'chapterName' => 'In Session',
                        'endTime' => ''
                    ),
                    'status' => 'true',
                    'msg' => 'Live class available'
                );
            } else {
                $arr = array(
                    'status' => 'false',
                    'msg' => $this->lang->line('ltr_no_record_msg')
                );
            }
        }
    } else {
        $arr = array(
            'status' => 'false',
            'msg' => $this->lang->line('ltr_missing_parameters_msg')
        );
    }
    
    echo json_encode($arr);
}

    // Universal endpoint for Android app: returns all currently active live classes
    // from all batches where the student is enrolled.
    function getActiveLiveClassesAllBatches(){
        $data = $_REQUEST;

        if(!isset($data['student_id']) || empty($data['student_id'])){
            $arr = array(
                'status' => 'false',
                'msg' => $this->lang->line('ltr_missing_parameters_msg')
            );
            echo json_encode($arr);
            return;
        }

        $student_id = $data['student_id'];
        $today = date('Y-m-d');

        $batch_ids = array();
        $add_batch_id = function ($raw) use (&$batch_ids) {
            $s = trim((string)$raw);
            if ($s === '' || $s === '0') {
                return;
            }
            if (!in_array($s, $batch_ids, true)) {
                $batch_ids[] = $s;
            }
        };

        $student_batches = $this->db_model->select_data('batch_id','sudent_batchs',array('student_id'=>$student_id));
        if(!empty($student_batches)){
            foreach($student_batches as $batch){
                $add_batch_id(isset($batch['batch_id']) ? $batch['batch_id'] : '');
            }
        }
        $stu_batch = $this->db_model->select_data('batch_id','students use index (id)',array('id'=>$student_id),1);
        if(!empty($stu_batch) && isset($stu_batch[0]['batch_id'])){
            $add_batch_id($stu_batch[0]['batch_id']);
        }

        if(empty($batch_ids)){
            $arr = array(
                'status' => 'false',
                'msg' => $this->lang->line('ltr_no_record_msg')
            );
            echo json_encode($arr);
            return;
        }

        $this->db->select('live_class_history.id as historyId, live_class_history.batch_id as batchId, live_class_history.date, live_class_history.start_time as startTime, live_class_history.end_time as endTime, live_class_history.type_class as typeClass, live_class_history.uid as teacherId, users.name, users.teach_image as teachImage, subjects.subject_name as subjectName, chapters.chapter_name as chapterName, batches.batch_name as batchName');
        $this->db->from('live_class_history');
        $this->db->join('users', 'users.id = live_class_history.uid', 'left');
        $this->db->join('subjects', 'subjects.id = live_class_history.subject_id', 'left');
        $this->db->join('chapters', 'chapters.id = live_class_history.chapter_id', 'left');
        $this->db->join('batches', 'batches.id = live_class_history.batch_id', 'left');
        $this->db->where_in('live_class_history.batch_id', $batch_ids);
        $this->db->where('live_class_history.date', $today);
        $this->db->group_start();
        $this->db->where('live_class_history.end_time', '');
        $this->db->or_where('live_class_history.end_time IS NULL', null, false);
        $this->db->group_end();
        $this->db->order_by('live_class_history.id', 'desc');

        $rows = $this->db->get()->result_array();

        if(empty($rows)){
            $arr = array(
                'status' => 'false',
                'msg' => $this->lang->line('ltr_no_record_msg')
            );
            echo json_encode($arr);
            return;
        }

        // Keep only latest active row per batch.
        $this->load->helper('livekit');
        $lkCfgAll = function_exists('nexedu_livekit_get_config') ? nexedu_livekit_get_config($this) : array('effectiveProvider' => 'jitsi', 'wsUrl' => '');
        $lkAllProvider = ($lkCfgAll['effectiveProvider'] === 'livekit') ? 'livekit' : 'jitsi';
        $unique_by_batch = array();
        foreach($rows as $row){
            $batch_key = trim((string)(isset($row['batchId']) ? $row['batchId'] : ''));
            if ($batch_key === '' || $batch_key === '0') {
                continue;
            }
            if(!isset($unique_by_batch[$batch_key])){
                $type_class = !empty($row['typeClass']) ? (int)$row['typeClass'] : 2;
                if ($type_class !== 2) {
                    continue;
                }
                $meeting_number = !empty($row['meeting_number']) ? trim((string)$row['meeting_number']) : '';
                $password = '';

                $jetsi = $this->db_model->select_data('meeting_number,password','jetsi_setting',array('batch'=>$batch_key),1,array('id','desc'));
                if(!empty($jetsi)){
                    if ($meeting_number === '') {
                        $meeting_number = !empty($jetsi[0]['meeting_number']) ? trim($jetsi[0]['meeting_number']) : '';
                    }
                    $password = !empty($jetsi[0]['password']) ? $jetsi[0]['password'] : '';
                }
                if ($meeting_number === '') {
                    $batch_name = !empty($row['batchName']) ? $row['batchName'] : ('batch'.$batch_key);
                    $meeting_number = preg_replace('/[^a-zA-Z0-9]/', '', $batch_name) . $batch_key;
                }

                $row['meetingNumber'] = $meeting_number;
                $row['meeting_number'] = $meeting_number;
                $row['password'] = $password;
                $row['joinPath'] = 'class-start/'.$batch_key;
                $row['liveProvider'] = $lkAllProvider;
                if ($lkAllProvider === 'livekit') {
                    $row['livekitWsUrl'] = (string)$lkCfgAll['wsUrl'];
                }
                $row['platform'] = $lkAllProvider;
                $row['isLive'] = 1;
                $row['teachImage'] = nexedu_profile_avatar_filename();
                $unique_by_batch[$batch_key] = $row;
            }
        }

        $arr = array(
            'liveClasses' => array_values($unique_by_batch),
            'filesUrl' => nexedu_profile_avatar_files_base(),
            'status' => 'true',
            'msg' => $this->lang->line('ltr_fetch_successfully')
        );

        echo json_encode($arr);
    }

    // function certificate(){
      
    //    $data = $_REQUEST;
    //     if(isset($data['batch_id']) && isset($data['student_id']) ){
    //         $id=$data['student_id'];
    //     	$batch_id = $data['batch_id'];
    //     	$data['student_certificate']=$this->db_model->select_data('*','certificate',array('student_id'=>$id,'batch_id'=>$batch_id),1,array('id','desc'));
    //     	if(!empty($data['student_certificate'])){
    //     	    $data['certificate_details']=$this->db_model->select_data('*','certificate_setting','',1,array('id','desc'));
    //         	$data['site_details_logo']=$this->db_model->select_data('site_logo','site_details','',1,array('id','desc'));
    //         	$data['student_details']=$this->db_model->select_data('name','students',array('id'=>$id),1,array('id','desc'));
    //         	$data['batchdata']=$this->db_model->select_data('batch_name','batches',array('id'=>$batch_id),1,array('id','desc'));
    //         	$data['baseurl'] = base_url();
    //             $html=	$this->load->view("student/certificate_pdf",$data,true); 
    //             $this->load->library('pdf'); // change to pdf_ssl for ssl
    //             $filename = "certificate_".$id."_".$batch_id;
    //             $result=$this->pdf->create($html);
                
    //             $file_path= explode("application",APPPATH);
    //             file_put_contents($file_path[0].'uploads/certificate/'.$filename.'.pdf', $result);
    //             $arr = array(
    //                 'fileName' => $filename.'.pdf',
    //                 'filesUrl' => base_url('uploads/certificate/'),
    //                 'status' => 'true',
    //                 'msg' => $this->lang->line('ltr_fetch_successfully')
    //             );
    //         }else{
    //             $arr = array(
    //                 'status' => 'false',
    //                 'msg' => $this->lang->line('ltr_no_record_msg')
    //             );
    //         }
    //     }else{
    //         $arr = array(
    //             'status'=>'false',
    //             'msg'=>$this->lang->line('ltr_missing_parameters_msg')
    //         );
    //     }
    //     echo json_encode($arr);
    // }
    
    function apply_leave(){
        $data = $_REQUEST;
            if(!empty($data['from_date']) && !empty($data['to_date']) && !empty($data['subject']) && !empty($data['uid'])){
        
                $data_arr['from_date'] = date('Y-m-d', strtotime($data['from_date']));
                $data_arr['to_date'] = date('Y-m-d', strtotime($data['to_date']));
                $data_arr['subject'] = $data['subject'];
                $data_arr['leave_msg'] = $data['leave_msg'];
                $data_arr['student_id'] = $data['uid'];
                $data_arr['admin_id'] = 1;
                $data_arr['status'] = 0; 
                $Datediff = strtotime($data['to_date']) - strtotime($data['from_date']);               
                $data_arr['total_days'] = abs(round($Datediff / 86400)); 
                
                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->insert_data('leave_management',$data_arr);
                if($ins==true){
                    $resp = array('status'=>'true','msg'=>$this->lang->line('ltr_leave_apply_msg'));
                }else{
                    $resp = array('status'=>'false','msg'=>$this->lang->line('ltr_leave_apply_msg'));
                }
            }else{
                $resp = array('status'=>'false','msg'=>$this->lang->line('ltr_missing_parameters_msg')); 
            } 
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        
    }
    
    function view_leave(){
        $data = $_REQUEST;
            if(!empty($data['uid'])){
                $student_id = $data['uid'];
                $leave_data = $this->db_model->select_data('id,status, subject, leave_msg as leaveMsg, from_date as fromDate, to_date as toDate, total_days as totalDays, added_at as addedAt','leave_management',array('student_id'=>$student_id),'',array('id','desc'));
		   
                if(!empty($leave_data)){
                    $resp = array('status'=>'true','msg'=>$this->lang->line('ltr_fetch_successfully'), 'leaveData'=>$leave_data);
                }else{
                    $resp = array('status'=>'false','msg'=>$this->lang->line('ltr_no_record_msg'));
                }
            }else{
                $resp = array('status'=>'false','msg'=>$this->lang->line('ltr_missing_parameters_msg')); 
            } 
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        
    }
    
    function view_subject_list(){
        $data = $_REQUEST;
            if(!empty($data['batch_id'])){
                $batch_id = $data['batch_id'];
                $arrayData=array();
                if(!empty($batch_id) && empty($data['subject_id']) && empty($data['teacher_id'])){
                    $arrayData= array('batch_id'=>$batch_id);
                    
                }else if(!empty($batch_id) && !empty($data['subject_id']) && empty($data['teacher_id'])){
                    
                    $arrayData= array(
                                    'batch_id'=>$batch_id,
                                    'subject_id'=>$data['subject_id']
                                    );
                    
                }else if(!empty($batch_id) && !empty($data['subject_id']) && !empty($data['teacher_id'])){
                    
                    $arrayData= array(
                                    'batch_id'=>$batch_id,
                                    'subject_id'=>$data['subject_id'],
                                    'teacher_id'=>$data['teacher_id']
                                    );
                    
                }
                
                $sub_data = $this->db_model->select_data('id,teacher_id as teacherId, subject_id as subjectId, chapter','batch_subjects',$arrayData,'',array('id','desc'));
                
                if(!empty($sub_data)){
                    foreach($sub_data as $key=>$value){
                        
                        $sub_name = $this->db_model->select_data('id, subject_name','subjects',array('id'=>$value['subjectId']),'',array('id','desc'));
                        
                        $sub_data[$key]['subjectName']= !empty($sub_name)?$sub_name[0]['subject_name']:'';
                        if(!empty($batch_id) && (!empty($data['subject_id']) || !empty($data['teacher_id']))){
                            $teacher_name = $this->db_model->select_data('id, name','users',array('id'=>$value['teacherId']),'',array('id','desc'));
                            
                            $sub_data[$key]['teacherData']= !empty($teacher_name)?$teacher_name:'';
                            
                            $chap_id =implode(', ', json_decode($value['chapter']));
                            $chapterCon = "id in ($chap_id)";
        	                $chapterName = $this->db_model->select_data('id,chapter_name','chapters',$chapterCon,'');
        	                if(!empty($chapterName)){
        	                    
                                $sub_data[$key]['chapterData']=$chapterName;
        	                }else{
        	                    $sub_data[$key]['chapterData']='';
        	                }
                    
                        }
                        
                        unset($sub_data[$key]['teacherId']);
                        unset($sub_data[$key]['chapter']);
                        
    	                
                    }
                    
                    
                    
                    $resp = array('status'=>'true','msg'=>$this->lang->line('ltr_fetch_successfully'), 'subjectData'=>$sub_data);
                }else{
                    $resp = array('status'=>'false','msg'=>$this->lang->line('ltr_no_record_msg'));
                }
            }else{
                $resp = array('status'=>'false','msg'=>$this->lang->line('ltr_missing_parameters_msg')); 
            } 
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        
    }
	
	private function _handle_doubt_attachment($student_id) {
		$fileKey = !empty($_FILES['attachment']['tmp_name']) ? 'attachment' : (!empty($_FILES['file']['tmp_name']) ? 'file' : '');
		if ($fileKey === '') {
			$errCode = isset($_FILES['attachment']['error']) ? (int)$_FILES['attachment']['error'] : (isset($_FILES['file']['error']) ? (int)$_FILES['file']['error'] : UPLOAD_ERR_NO_FILE);
			if ($errCode !== UPLOAD_ERR_NO_FILE && $errCode !== 0) {
				return array('error' => 'File upload failed (error code ' . $errCode . '). Ensure file is <= 100 MB.');
			}
			return array('path' => '', 'type' => '');
		}

		$f = $_FILES[$fileKey];
		if (!empty($f['error']) && (int)$f['error'] !== UPLOAD_ERR_OK) {
			return array('error' => 'Attachment upload error (' . (int)$f['error'] . '). Max allowed size is 100 MB.');
		}
		$tmp = $f['tmp_name'];
		if (!is_uploaded_file($tmp) && !file_exists($tmp)) {
			return array('error' => 'Uploaded file missing on server.');
		}

		$maxBytes = 100 * 1024 * 1024; // 100 MB hard ceiling
		$origSize = @filesize($tmp);
		$origName = (string)($f['name'] ?? 'file');
		$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
		$mime = '';
		if (function_exists('finfo_open')) {
			$fi = @finfo_open(FILEINFO_MIME_TYPE);
			if ($fi) {
				$mime = (string)@finfo_file($fi, $tmp);
				@finfo_close($fi);
			}
		}

		$isPdf = ($mime === 'application/pdf' || $ext === 'pdf');
		$isImage = (strpos($mime, 'image/') === 0 || in_array($ext, array('jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'), true));
		if (!$isPdf && !$isImage) {
			return array('error' => 'Only Image (JPG/PNG/WEBP) screenshots or PDF documents are allowed.');
		}

		$relDir = 'uploads/doubts';
		$absDir = FCPATH . $relDir;
		if (!is_dir($absDir)) {
			@mkdir($absDir, 0775, true);
		}
		$uniq = date('YmdHis') . '_' . bin2hex(random_bytes(4));

		if ($isImage) {
			$destRel = $relDir . '/doubt_' . (int)$student_id . '_' . $uniq . '.jpg';
			$destAbs = FCPATH . $destRel;
			$raw = @file_get_contents($tmp);
			$img = $raw ? @imagecreatefromstring($raw) : false;
			if ($img) {
				$w = imagesx($img);
				$h = imagesy($img);
				$maxDim = 1600;
				$target = $img;
				if ($w > $maxDim || $h > $maxDim) {
					$scale = min($maxDim / max(1, $w), $maxDim / max(1, $h));
					$nw = max(1, (int)round($w * $scale));
					$nh = max(1, (int)round($h * $scale));
					$resized = imagecreatetruecolor($nw, $nh);
					$white = imagecolorallocate($resized, 255, 255, 255);
					imagefill($resized, 0, 0, $white);
					imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
					imagedestroy($img);
					$target = $resized;
				} else {
					$flat = imagecreatetruecolor($w, $h);
					$white = imagecolorallocate($flat, 255, 255, 255);
					imagefill($flat, 0, 0, $white);
					imagecopy($flat, $img, 0, 0, 0, 0, $w, $h);
					imagedestroy($img);
					$target = $flat;
				}
				imagejpeg($target, $destAbs, 78);
				imagedestroy($target);
			} else {
				if ($origSize > $maxBytes) {
					return array('error' => 'Image exceeds 100 MB limit.');
				}
				$safeExt = in_array($ext, array('jpg','jpeg','png','webp','gif'), true) ? $ext : 'jpg';
				$destRel = $relDir . '/doubt_' . (int)$student_id . '_' . $uniq . '.' . $safeExt;
				$destAbs = FCPATH . $destRel;
				@move_uploaded_file($tmp, $destAbs) || @copy($tmp, $destAbs);
			}
			if (!file_exists($destAbs) || filesize($destAbs) > $maxBytes) {
				@unlink($destAbs);
				return array('error' => 'Compressed image exceeds 100 MB limit.');
			}
			return array('path' => $destRel, 'type' => 'image');
		}

		// PDF handling: compress using Ghostscript when available, keep smallest <= 100 MB
		$destRel = $relDir . '/doubt_' . (int)$student_id . '_' . $uniq . '.pdf';
		$destAbs = FCPATH . $destRel;
		$gsOut = $destAbs . '.gs.pdf';
		$gsBin = is_executable('/usr/bin/gs') ? '/usr/bin/gs' : '';
		if ($gsBin !== '') {
			$cmd = escapeshellcmd($gsBin) . ' -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/ebook -dNOPAUSE -dQUIET -dBATCH -sOutputFile=' . escapeshellarg($gsOut) . ' ' . escapeshellarg($tmp) . ' 2>/dev/null';
			@exec($cmd, $outLines, $rc);
			if ($rc === 0 && file_exists($gsOut) && filesize($gsOut) > 100) {
				if ($origSize > 0 && filesize($gsOut) < $origSize) {
					@rename($gsOut, $destAbs);
				} else {
					@unlink($gsOut);
				}
			} else {
				@unlink($gsOut);
			}
		}
		if (!file_exists($destAbs)) {
			if (!@move_uploaded_file($tmp, $destAbs)) {
				@copy($tmp, $destAbs);
			}
		}
		if (!file_exists($destAbs)) {
			return array('error' => 'Failed to save PDF attachment.');
		}
		if (filesize($destAbs) > $maxBytes) {
			@unlink($destAbs);
			return array('error' => 'Compressed PDF exceeds the 100 MB max file size limit.');
		}
		return array('path' => $destRel, 'type' => 'pdf');
	}

	function doubts_class_ask(){
        $data = $_REQUEST;
        $student_id = !empty($data['student_id']) ? (int)$data['student_id'] : 0;
        $descClean = trim((string)($data['description'] ?? ''));
        $hasFile = !empty($_FILES['attachment']['tmp_name']) || !empty($_FILES['file']['tmp_name']);

		if($student_id > 0 && ($descClean !== '' || $hasFile)){
			$batch_id = !empty($data['batch_id']) ? (int)$data['batch_id'] : 0;
			$subject_id = !empty($data['subject_id']) ? (int)$data['subject_id'] : 0;
			$tId = !empty($data['teacher_id']) ? (int)$data['teacher_id'] : 0;
			$cId = !empty($data['chapter_id']) ? (int)$data['chapter_id'] : 0;

			$att = $this->_handle_doubt_attachment($student_id);
			if (!empty($att['error'])) {
				echo json_encode(array('status' => 'false', 'msg' => $att['error']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
				return;
			}
			$attPath = (string)($att['path'] ?? '');
			$attType = (string)($att['type'] ?? '');

			if ($tId <= 0 && $batch_id > 0 && $subject_id > 0) {
				$bs = $this->db_model->select_data('teacher_id', 'batch_subjects', array('batch_id' => $batch_id, 'subject_id' => $subject_id), 1, array('id', 'desc'));
				if (!empty($bs[0]['teacher_id'])) {
					$tId = (int)$bs[0]['teacher_id'];
				}
			}
			$admVal = 1;
			if ($batch_id > 0) {
				$adm_id = $this->db_model->select_data('admin_id','sudent_batchs',array('student_id'=>$student_id,'batch_id'=>$batch_id), 1);
				if (!empty($adm_id[0]['admin_id'])) $admVal = (int)$adm_id[0]['admin_id'];
			} else {
				$stuRow = $this->db_model->select_data('admin_id','students',array('id'=>$student_id), 1);
				if (!empty($stuRow[0]['admin_id'])) $admVal = (int)$stuRow[0]['admin_id'];
			}

			$nowStr = date('Y-m-d H:i:s');
			$arrayData = array(
				'student_id' => $student_id,
				'batch_id' => $batch_id,
				'subjects_id' => $subject_id,
				'chapters_id' => $cId,
				'teacher_id' => $tId,
				'users_description' => $descClean,
				'attachment' => $attPath,
				'attachment_type' => $attType,
				'admin_id' => $admVal,
				'status' => 0,
				'create_at' => $nowStr,
			);
			$data_arr = $this->security->xss_clean($arrayData);
			$data_arr['attachment'] = $attPath;
			$data_arr['attachment_type'] = $attType;
			$ins = $this->db_model->insert_data('student_doubts_class', $data_arr);

			$teaNam = $tId > 0 ? $this->db_model->select_data('name', 'users', array('id' => $tId), 1) : array();
			$batchNam = $batch_id > 0 ? $this->db_model->select_data('batch_name', 'batches', array('id' => $batch_id), 1) : array();
			$subNam = $subject_id > 0 ? $this->db_model->select_data('subject_name', 'subjects', array('id' => $subject_id), 1) : array();
			$chrNam = $cId > 0 ? $this->db_model->select_data('chapter_name', 'chapters', array('id' => $cId), 1) : array();

			$doubts_data = array(
				'doubtId' => $ins,
				'teacherId' => (string)$tId,
				'teacherName' => !empty($teaNam[0]['name']) ? $teaNam[0]['name'] : '',
				'studentId' => (string)$student_id,
				'batchId' => (string)$batch_id,
				'batchName' => !empty($batchNam[0]['batch_name']) ? $batchNam[0]['batch_name'] : 'General',
				'subjectsId' => (string)$subject_id,
				'subjectName' => !empty($subNam[0]['subject_name']) ? $subNam[0]['subject_name'] : '',
				'chaptersId' => (string)$cId,
				'chapterName' => !empty($chrNam[0]['chapter_name']) ? $chrNam[0]['chapter_name'] : '',
				'usersDescription' => $descClean,
				'teacherDescription' => '',
				'attachment' => $attPath,
				'attachmentUrl' => $attPath !== '' ? base_url($attPath) : '',
				'attachmentType' => $attType,
				'appointmentDate' => '',
				'appointmentTime' => '',
				'createAt' => $nowStr,
				'status' => 0
			);
			$resp = array('status'=>'true','msg'=>$this->lang->line('ltr_doubt_request_msg'), 'doubtsData'=>$doubts_data);
		}else{
			$resp = array('status'=>'false','msg'=>'Please enter your doubt or attach an image/PDF.'); 
		} 
		echo json_encode($resp,JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
	
	function get_doubts_ask(){
        $data = $_REQUEST;
		if(!empty($data['student_id'])){
			$sid = (int)$data['student_id'];
			$strictBatch = !empty($data['strict_batch']) && (string)$data['strict_batch'] === '1';
			$reqBatch = isset($data['batch_id']) && trim((string)$data['batch_id']) !== '' && trim((string)$data['batch_id']) !== 'all' ? (int)$data['batch_id'] : 0;

			// Collect all active enrolled batches for this student so past doubts
			// are shown across all active batches (+ General batch_id = 0).
			$enrolledIds = array();
			$sbRows = $this->db->select('batch_id')->from('sudent_batchs')->where('student_id', $sid)->get()->result_array();
			if (!empty($sbRows)) {
				foreach ($sbRows as $sr) {
					$bid = (int)($sr['batch_id'] ?? 0);
					if ($bid > 0) $enrolledIds[$bid] = $bid;
				}
			}
			$stRow = $this->db->select('batch_id')->from('students')->where('id', $sid)->limit(1)->get()->row_array();
			if (!empty($stRow['batch_id']) && (int)$stRow['batch_id'] > 0) {
				$enrolledIds[(int)$stRow['batch_id']] = (int)$stRow['batch_id'];
			}

			$activeBatchIds = array(0);
			if (!empty($enrolledIds)) {
				$actRows = $this->db->select('id')->from('batches')
					->where_in('id', array_values($enrolledIds))
					->where('status', 1)
					->get()->result_array();
				if (!empty($actRows)) {
					foreach ($actRows as $ar) {
						$aid = (int)($ar['id'] ?? 0);
						if ($aid > 0) $activeBatchIds[] = $aid;
					}
				}
			}

			$this->db->select('doubt_id as doubtId, student_id as studentId, teacher_id as teacherId, admin_id as adminId, batch_id as batchId, subjects_id as subjectsId, chapters_id as chaptersId, users_description as usersDescription, teacher_description as teacherDescription, attachment, attachment_type as attachmentType, appointment_date as appointmentDate, appointment_time as appointmentTime, create_at as createAt, status');
			$this->db->from('student_doubts_class');
			$this->db->where('student_id', $sid);
			if ($strictBatch && $reqBatch > 0) {
				$this->db->where_in('batch_id', array($reqBatch, 0));
			} else {
				$this->db->where_in('batch_id', array_values(array_unique($activeBatchIds)));
			}
			$this->db->order_by('doubt_id', 'desc');
			$this->db->limit(150);
			$checkusers = $this->db->get()->result_array();

			if(!empty($checkusers)){
				foreach($checkusers as $key=>$value){
					$replierId = !empty($value['teacherId']) ? (int)$value['teacherId'] : (!empty($value['adminId']) ? (int)$value['adminId'] : 0);
					$teaNam= $replierId > 0 ? $this->db_model->select_data('name','users',array('id'=>$replierId),'',array('id ','desc')) : array();
					$batchNam= !empty($value['batchId']) ? $this->db_model->select_data('batch_name','batches',array('id'=>$value['batchId']),'',array('id ','desc')) : array();
					$subNam= !empty($value['subjectsId']) ? $this->db_model->select_data('subject_name','subjects',array('id'=>$value['subjectsId']),'',array('id ','desc')) : array();
					$chrNam= !empty($value['chaptersId']) ? $this->db_model->select_data('chapter_name','chapters',array('id'=>$value['chaptersId']),'',array('id ','desc')) : array();
					
					$checkusers[$key]['teacherName'] = !empty($teaNam[0]['name'])?$teaNam[0]['name']:'';
					$checkusers[$key]['batchName'] = !empty($batchNam[0]['batch_name'])?$batchNam[0]['batch_name']:'General';
					$checkusers[$key]['subjectName'] = !empty($subNam[0]['subject_name'])?$subNam[0]['subject_name']:'';
					$checkusers[$key]['chapterName'] = !empty($chrNam[0]['chapter_name'])?$chrNam[0]['chapter_name']:'';
					$attP = (string)($value['attachment'] ?? '');
					$checkusers[$key]['attachmentUrl'] = $attP !== '' ? base_url($attP) : '';
					$checkusers[$key]['attachmentType'] = (string)($value['attachmentType'] ?? '');
				}
				$resp = array('status'=>'true','msg'=>$this->lang->line('ltr_fetch_successfully'), 'doubtsData'=>$checkusers);
			}else{
				$resp = array('status'=>'true','msg'=>$this->lang->line('ltr_no_record_msg'), 'doubtsData'=>array());
			}
		}else{
			$resp = array('status'=>'false','msg'=>$this->lang->line('ltr_missing_parameters_msg')); 
		} 
		echo json_encode($resp,JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    
	function pay_batch_fee(){
			$data = $_REQUEST;
		
			if(!empty($data['student_id']) && !empty($data['batch_id'])){
				
				$batch_type =$this->db_model->select_data('batch_type','batches use index (id)',array('id'=>$data['batch_id']),1)[0]['batch_type'];
				
				if($batch_type==2){
					if(!empty($data['transaction_id']) && !empty($data['amount'])){
					
						$chackPayment =$this->db_model->select_data('*','student_payment_history ',array('batch_id'=>$data['batch_id'],'student_id'=>$data['student_id']));
					
						if(empty($chackPayment)){
							$data_pay=array(
							              'student_id'=>$data['student_id'],
										  'batch_id'=>$data['batch_id'],
										  'transaction_id'=>$data['transaction_id'],
										  'amount'=>$data['amount'],
											);
							$data_pay = $this->security->xss_clean($data_pay);
							$ins = $this->db_model->insert_data('student_payment_history',$data_pay);
						}else{
							$arr = array(
								'status'=>'false',
								'msg'=>$this->lang->line('ltr_payment_already')
							);
							echo json_encode($arr);
						    die();
						}
						
					}else{
						$arr = array(
							'status'=>'false',
							'msg'=>$this->lang->line('ltr_missing_parameters_msg'),

						);
						echo json_encode($arr);
						die();
					}
					
				}
				
					//update app version and login status                  
					$this->db_model->update_data_limit('students use index (id)',array('status'=>1,'batch_id'=>$data['batch_id'],'payment_status'=>1),array('id'=>$data['student_id']),1);
					
					$batchData =$this->db_model->select_data('*','batches use index (id)',array('id'=>$data['batch_id']),1);
					
				    $studentData =$this->db_model->select_data('id as studentId,email as userEmail,name as fullName,enrollment_id as enrollmentId,contact_no as mobile,app_version as versionCode, batch_id as batchId,admin_id as adminId,admission_date as admissionDate, image,token','students use index (id)',array('id'=>$data['student_id']),1);
					$studentData[0]['batchName']=!empty($batchData)?$batchData[0]['batch_name']:'';
					$studentData[0]['image']= nexedu_profile_avatar_url();
					// Security: never return password hash in API response
					unset($studentData[0]['password']);
					
					$studentData[0]['transactionId'] = !empty($data['transaction_id'])?$data['transaction_id']:'';
    				$studentData[0]['amount'] = !empty($data['amount'])?$data['amount']:'';
					
				    $arr = array('status'=>'true', 'msg' =>$this->lang->line('ltr_payment_processed'),'studentData'=>$studentData[0]);
				
				
			}else{
				$arr = array(
					'status'=>'false',
					'msg'=>$this->lang->line('ltr_missing_parameters_msg')
				); 
			}
			echo json_encode($arr);
    }
	
	function get_payment_history(){
        $data = $_REQUEST;
		if(!empty($data['student_id'])){
			
			$payData= $this->db_model->select_data('id, batch_id as batchId,transaction_id as transactionId, amount, create_at as createAt','student_payment_history',array('student_id'=>$data['student_id']),'',array('id ','desc'));
			if(!empty($payData)){
				foreach($payData as $key=>$value){
					$batchData =$this->db_model->select_data('*','batches use index (id)',array('id'=>$value['batchId']),1);
					
					$payData[$key]['batchName'] =!empty($batchData)?$batchData[0]['batch_name']:'';
					$payData[$key]['startDate'] =!empty($batchData)?$batchData[0]['start_date']:'';
					$payData[$key]['endDate'] =!empty($batchData)?$batchData[0]['end_date']:'';
					$payData[$key]['startTime'] =!empty($batchData)?$batchData[0]['start_time']:'';
					$payData[$key]['endTime'] =!empty($batchData)?$batchData[0]['end_time']:'';
					$payData[$key]['batchType'] =!empty($batchData)?$batchData[0]['batch_type']:'';
					$payData[$key]['batchPrice'] =!empty($batchData)?$batchData[0]['batch_price']:'';
					$payData[$key]['description'] =!empty($batchData)?$batchData[0]['description']:'';
					$payData[$key]['status'] =!empty($batchData)?$batchData[0]['status']:'';
					$payData[$key]['batchOfferPrice'] =!empty($batchData)?$batchData[0]['batch_offer_price']:'';
					$payData[$key]['currencyCode'] = $this->general_settings('currency_code');
					$payData[$key]['currencyDecimalCode'] = $this->general_settings('currency_decimal_code');
				}
				$resp = array('status'=>'true','msg'=>$this->lang->line('ltr_fetch_successfully'), 'paymentData'=>$payData);
				
			}else{
				$resp = array('status'=>'false','msg'=>$this->lang->line('ltr_no_record_msg'));
			}
		}else{
			$resp = array('status'=>'false','msg'=>$this->lang->line('ltr_missing_parameters_msg')); 
		} 
		echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        
    }
    
    function convertCurrency($amount,$from_currency,$to_currency){
          $apikey = $this->general_settings('currency_converter_api');
        
          $from_Currency = urlencode($from_currency);
          $to_Currency = urlencode($to_currency);
          $query =  "{$from_Currency}_{$to_Currency}";
        
          // change to the free URL if you're using the free version
          @$json = file_get_contents("https://free.currconv.com/api/v7/convert?q={$query}&compact=ultra&apiKey={$apikey}");
          $obj = json_decode($json, true);
        
          $val = floatval($obj["$query"]);
        
        
          $total = $val * $amount;
          return number_format($total, 2, '.', '');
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
            // Set to, from, message, etc.
            
            $this->email->from($frommail, $title);
            $this->email->to($tomail);
            
            $this->email->subject($subject);
            $this->email->message($msg);
            
           @$this->email->send();
            return true;
        }
        function check_batch(){
            $data = $_REQUEST;
    		if(!empty($data['email'])){
    		    $check_email = $this->db_model->select_data('*','students',array('email'=>trim($_POST['email'])));
    		    $check_email_t = $this->db_model->select_data('*','users',array('email'=>trim($_POST['email'])));
    		    if(!empty($check_email_t)){
    		        $resp = array('isEmailExist'=>'true');
    		        echo json_encode($resp,JSON_UNESCAPED_SLASHES);
    		        die();
    		    }
    		    if(!empty($check_email)){
    		        $check_batch = $this->db_model->select_data('*','batches',array('id'=>$check_email[0]['batch_id'],'status'=>1));
    		        if(!empty($check_batch)){
    		            $resp = array('isEmailExist'=>'true');
    		        }else{
    		            $resp = array('isEmailExist'=>'false');
    		        }
    		    }else{
    		        $resp = array('isEmailExist'=>'false');
    		    }
    		}else{
    			$resp = array('status'=>'false','msg'=>$this->lang->line('ltr_missing_parameters_msg')); 
    		} 
    		echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }
         function reset_password(){
            $data = $_REQUEST;
            if(!empty($data['email'])){
                $email = trim((string)$data['email']);
                $check_email = $this->db_model->select_data('*','students',array('email'=>$email));
                if(!empty($check_email)){
                    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
                    $pwd = '';
                    $maxIdx = strlen($alphabet) - 1;
                    for ($pi = 0; $pi < 10; $pi++) {
                        $pwd .= $alphabet[random_int(0, $maxIdx)];
                    }
                    $studentName = !empty($check_email[0]['name']) ? ucwords($check_email[0]['name']) : 'Student';
                    
                    $subj = 'Recover your account password '.$this->common->siteTitle;
                    $em_msg = 'Hi '.html_escape($studentName).',<br/><br/>We have received your request to reset your account password.<br/><br/>Here is your new password : '.html_escape($pwd).'<br/><br/>Please change your password after signing in. This is an auto-generated email. Please do not reply to this email.';
                    $response = $this->SendMail($email,$subj, $em_msg);
                   
                    if($response==true){
                        $resetData = array(
                            'password'     => nex_hash_password($pwd),
                            'login_status' => 0,
                            'token'        => '',
                            'token_hash'   => null,
                        );
                        $this->db_model->update_data('students', $resetData, array('email'=>$email));
                        if (!empty($check_email[0]['id']) && $this->db->table_exists('devices')) {
                            $this->db->where('student_id', (int) $check_email[0]['id'])->delete('devices');
                        }
    
                        $resp = array(
                            'status'=>'true',
                            'msg'=>'We\'ve sent an email to '.$email.'.' 
                        );
                    }
                    else{
                        $resp = array(
                            'status'=>'false',
                            'msg'=>$this->lang->line('ltr_something_msg')
                        );
                    }
                }else{
                    $resp = array('status'=>'false','msg'=>$this->lang->line('ltr_email_not_exists_msg'));
                }
            }else{
                $resp = array('status'=>'false','msg'=>$this->lang->line('ltr_missing_parameters_msg')); 
            } 
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }
        
        //new update
        function list_book_notes_paper(){
            $data = $_REQUEST;
    		if(!empty($data['student_id']) && !empty($data['batch_id'])){
    		    
    		    if(!empty($data['student_id'])){
                    $this->viewNotificationStatus($data['student_id'],'book_notes_paper');
                 }
    		    // The exact batch condition below enforces access; this optional helper
    		    // filter keeps legacy comma-separated batch values compatible on PHP 8.
    		    $like = array('batch', (string) $data['batch_id']);
    		    
    		    
    		    $this->load->library('GoogleDriveCredentialManager', null, 'gdrive');
    		    $driveTokenCache = array();
    		    $attachMaterialMeta = function (&$row, $matType, $rawFileName) use (&$driveTokenCache) {
    		        $adm = max(1, (int)($row['adminId'] ?? 1));
    		        if (strpos($rawFileName, 'gdrive_enc:') === 0) {
    		            try {
    		                if (!isset($driveTokenCache[$adm])) {
    		                    $driveTokenCache[$adm] = $this->gdrive->getValidAccessToken($adm);
    		                }
    		                $spec = $this->gdrive->getDirectEncryptedMaterialSpec($adm, $rawFileName, $matType, (int)$row['id'], $driveTokenCache[$adm]);
    		                $row['materialType']  = $matType;
    		                $row['url']           = $spec['stream_url'] . '&nx=1';
    		                $row['streamUrl']     = $spec['stream_url'];
    		                $row['streamHeaders'] = $spec['stream_headers'];
    		                $row['encrypted']     = true;
    		                $row['decKey']        = $spec['dec_key'];
    		                $row['decIv']         = $spec['dec_iv'];
    		                $row['mimeType']      = $spec['orig_mime'];
    		                $row['fileName']      = $matType . '_' . (int)$row['id'] . '.pdf';
    		                return;
    		            } catch (Exception $e) {
    		                log_message('error', 'Home::list_book_notes_paper direct spec error: ' . $e->getMessage());
    		            }
    		        }
    		        if (strpos($rawFileName, 'gdrive:') === 0 || strpos($rawFileName, 'gdrive_enc:') === 0) {
    		            $row['materialType'] = $matType;
    		            $row['url']          = $this->gdrive->buildSignedMaterialUrl($adm, $matType, (int)$row['id'], 0, 7200);
    		            $row['fileName']     = $matType . '_' . (int)$row['id'] . '.pdf';
    		        } else {
    		            $row['materialType'] = $matType;
    		            $row['url']          = base_url($matType === 'book' ? 'uploads/book/' : 'uploads/notes/');
    		            if ($rawFileName !== '' && strpos($rawFileName, '/') === false) {
    		                $row['fileName'] = rawurlencode($rawFileName);
    		            }
    		        }
    		    };
    		    $book_pdf =$this->db_model->select_data('id,admin_id as adminId, title, batch, topic, subject, file_name as fileName,  status, added_by as addedBy, added_at as addedAt','book_pdf use index (id)',array('status'=>1,'batch'=>$data['batch_id']),'',array('id','desc'),$like);
    		    if(!empty($book_pdf)){
    		        foreach($book_pdf as $key=>$value){
    		            $attachMaterialMeta($book_pdf[$key], 'book', (string)($value['fileName'] ?? ''));
    		        }
    		    }
    		    $notes_pdf =$this->db_model->select_data('id,admin_id as adminId, title, batch, topic, subject, file_name as fileName,  status, added_by as addedBy, added_at as addedAt','notes_pdf use index (id)',array('status'=>1,'batch'=>$data['batch_id']),'',array('id','desc'),$like);
    		    if(!empty($notes_pdf)){
    		        foreach($notes_pdf as $key=>$value){
    		            $attachMaterialMeta($notes_pdf[$key], 'notes', (string)($value['fileName'] ?? ''));
    		        }
    		    }
    		    
                $newexampaper =$this->db_model->select_data('id,admin_id as adminId, title, batch, topic, subject, file_name as fileName,  status, added_by as addedBy, added_at as addedAt','old_paper_pdf use index (id)',array('status'=>1,'batch'=>$data['batch_id']),'',array('id','desc'),$like);
    		    if(!empty($newexampaper)){
    		        foreach($newexampaper as $key=>$value){
    		            $newexampaper[$key]['url']= base_url('uploads/oldpaper/');
    		            $opFn = (string)($value['fileName'] ?? '');
    		            if ($opFn !== '' && strpos($opFn, '/') === false) {
    		                $newexampaper[$key]['fileName'] = rawurlencode($opFn);
    		            }
    		        }
    		    }
    		    
    		     $resp = array(
                            'status'=>'true',
                            'msg'=>$this->lang->line('ltr_fetch_successfully'),
                            'bookPdf'=> $book_pdf,
                            'notesPdf'=> $notes_pdf,
                            'oldPapers'=>$newexampaper,
                        );
    		    
    		}else{
                $resp = array('status'=>'false','msg'=>$this->lang->line('ltr_missing_parameters_msg')); 
            } 
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }
        
        function changeMyBatch(){
         
            $data = $_REQUEST;
    		// Security: removed debug insert of raw POST data to temp_data table
    		if(!empty($data['student_id']) && !empty($data['batch_id'])){
    		    
    		    $checkBatch =$this->db_model->select_data('*','sudent_batchs',array('batch_id'=>$data['batch_id'],'student_id'=>$data['student_id']),1);
    		    if(!empty($checkBatch)){
    		        
        		    $studentData =$this->db_model->select_data('id as studentId,email as userEmail,name as fullName,enrollment_id as enrollmentId,contact_no as mobile,app_version as versionCode, batch_id as batchId,admin_id as adminId,admission_date as admissionDate, image, token','students use index (id)',array('id'=>$data['student_id']),1);
    				$studentData[0]['batchName']='';
    				$studentData[0]['image']= nexedu_profile_avatar_url();
    				$studentData[0]['password'] = $password;
    				$studentData[0]['paymentType'] = $this->general_settings('payment_type');
    				$studentData[0]['languageName'] = $this->general_settings('language_name');
    				
    				 //check batch type
    				$batch_type =$this->db_model->select_data('*','batches use index (id)',array('id'=>$data['batch_id']),1);
    				
    			    if(!empty($batch_type)){
    			        $studentData[0]['batchName']= $batch_type[0]['batch_name'];
    			        $studentData[0]['batchId']= $batch_type[0]['id'];
    			        if($batch_type[0]['batch_type']==2){
        			            
        			        $batch_his=   $this->db_model->select_data('*','student_payment_history',array('batch_id'=>$data['batch_id'], 'student_id'=>$data['student_id']),1);
        					$studentData[0]['transactionId'] = !empty($batch_his[0]['transaction_id'])?$batch_his[0]['transaction_id']:'';
        			    	$studentData[0]['amount'] = !empty($batch_his[0]['amount'])?$batch_his[0]['amount']:'';
    			            
    			        }else{
    			            $studentData[0]['transactionId'] = 'free';
    			    	    $studentData[0]['amount'] = '';
    			        }
    			    	$update_value =array('batch_id'=>$data['batch_id']);
    				}else{
    				    $resp = array('status'=>'false', 'msg' =>$this->lang->line('ltr_batch_in_msg'));
    				}
    			    
    			    $this->db_model->update_data_limit('students use index (id)',$update_value,array('id'=>$data['student_id']),1);
    			    
    				$resp = array('status'=>'true', 'msg' =>$this->lang->line('ltr_batch_change_msg'),'studentData'=>$studentData[0]);
    				//batch asin
    			   
    		    }else{
    		        
        		    $studentData =$this->db_model->select_data('id as studentId,email as userEmail,name as fullName,enrollment_id as enrollmentId,contact_no as mobile,app_version as versionCode, batch_id as batchId,admin_id,admission_date as admissionDate, image, token','students use index (id)',array('id'=>$data['student_id']),1);
    				$studentData[0]['batchName']='';
    				$studentData[0]['image']= nexedu_profile_avatar_url();
    				$studentData[0]['password'] = $password;
    				$studentData[0]['paymentType'] = $this->general_settings('payment_type');
    				$studentData[0]['languageName'] = $this->general_settings('language_name');
    				
    				 //check batch type
    				$batch_type =$this->db_model->select_data('*','batches use index (id)',array('id'=>$data['batch_id']),1);
    			
					if(!empty($batch_type)){
        				    $admin_ids = $batch_type[0]['admin_id'];
				    }else{
				            $admin_ids = 0;
				    }
				    
				    
    				$studentData[0]['batchId']= $batch_type[0]['id'];
    			    if($batch_type[0]['batch_type']==2){
    			        $studentData[0]['batchName']= $batch_type[0]['batch_name'];
    					$data_pay=array(
    					           'student_id'=>$data['student_id'],
    						       'batch_id'=>$data['batch_id'],
    							   'transaction_id'=> !empty($data['transaction_id'])?$data['transaction_id']:'',
    								  'amount'=> !empty($data['amount'])?$data['amount']:'',
    								  'admin_id'=>$admin_ids
    									);
    					$data_pay = $this->security->xss_clean($data_pay);
    					$insf = $this->db_model->insert_data('student_payment_history',$data_pay);
    					$studentData[0]['transactionId'] = !empty($data['transaction_id'])?$data['transaction_id']:'';
    			    	$studentData[0]['amount'] = !empty($data['amount'])?$data['amount']:'';
    			    	$update_value =array(
    			    	    'payment_status'=>1,
    			    	    'batch_id'=>$data['batch_id']
    			    	    );
    				}else{
    				    $studentData[0]['batchName']= $batch_type[0]['batch_name'];
    			    	$studentData[0]['transactionId'] = 'free';
    			    	$studentData[0]['amount'] = !empty($amount)?$amount:'';
    			    	$update_value =array(
    			    	    'batch_id'=>$data['batch_id']
    			    	    );
    				}
    			    
    			    $this->db_model->update_data_limit('students use index (id)',$update_value,array('id'=>$data['student_id']),1);
    			    if($studentData[0]['admin_id']==0){
    			        $update_value =array(
    			    	    'admin_id'=>$batch_type[0]['admin_id']
    			    	    );
    				    // $data_arr = $batch_type[0]['admin_id'];
    				    $this->db_model->update_data_limit('students use index (id)',$update_value,array('id'=>$data['student_id']),1);
    				}
    				$resp = array('status'=>'true', 'msg' =>$this->lang->line('ltr_account_created'),'studentData'=>$studentData[0]);
    				//batch asin
    			    $data_batch= array(
    			                 'student_id'=>$data['student_id'],
    			                 'batch_id'=>$data['batch_id'],
    			                 'added_by'=>'student',
    			                 'admin_id'=>$admin_ids
    					                 );
    		 	   $this->db_model->insert_data('sudent_batchs',$data_batch);
    			    // send email 
    			   $title = $this->db_model->select_data('site_title','site_details','',1,array('id','desc'))[0]['site_title'];
                    $subj = $title.'- '.$this->lang->line('ltr_credentials');
                    $em_msg = $this->lang->line('ltr_hey').' '.ucwords($data['name']).', '.$this->lang->line('ltr_congratulation').' <br/><br/>'.$this->lang->line('ltr_successfully_enrolled').'<br/><br/>'.$this->lang->line('ltr_login_details').'<br/><br/> '.$this->lang->line('ltr_email').' : '.$data['email'].'<br/><br/>'.$this->lang->line('ltr_password').' : '.$password.'';
                    $this->SendMail($data['email'], $subj, $em_msg);
        		}
                
            }else{
                $resp = array('status'=>'false','msg'=>$this->lang->line('ltr_missing_parameters_msg')); 
            } 
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }
        
    function db_new_changes_all_batch(){
        $data =	$_REQUEST;
        if(isset($data['admin_id']) && isset($data['student_id'])){
            $admin_id = $data['admin_id'];
            $student_id = $data['student_id'];
            //$batch_id = $data['batch_id'];
            
            $last_login = $this->db_model->select_data('last_login_app','students use index(id)',array('id'=>$student_id),1);
            
            if($last_login[0]['last_login_app'] != '0000-00-00 00:00:00'){
                $today = date('Y-m-d');
                $batch_cond = "sudent_batchs.student_id = '$student_id' AND batches.status = '1' AND ("
                            . "(batches.end_date IS NULL OR batches.end_date IS NULL OR batches.end_date='0000-00-00' OR batches.end_date >= '$today')"
                            . " OR (sudent_batchs.valid_until IS NOT NULL AND sudent_batchs.valid_until IS NOT NULL AND sudent_batchs.valid_until <> '0000-00-00' AND sudent_batchs.valid_until >= '$today')"
                            . ")";
                $batch_details = $this->db_model->select_data('*','sudent_batchs ',$batch_cond,'','','',array('batches','batches.id=sudent_batchs.batch_id'));
                foreach($batch_details as $batch_detail){
                $lastLoginTime = $last_login[0]['last_login_app'];
                $batch_id = $batch_detail['batch_id'];
                $likeEX = array('batch_id','"'.$batch_id.'"');
                $extraData = $this->db_model->select_data('extra_classes.id,extra_classes.admin_id as adminId,extra_classes.date, extra_classes.start_time as startDate,extra_classes.end_time as endTime,extra_classes.teacher_id as teacherId,extra_classes.description,extra_classes.status,extra_classes.batch_id as batchId,extra_classes.added_at as addedAt,extra_classes.completed_date_time as completedDateTime,users.name,users.teach_gender as teachGender','extra_classes use index(id)',array('extra_classes.admin_id'=>$admin_id,'extra_classes.added_at >= '=>$lastLoginTime,'date >=' => date('Y-m-d')),'',array('date','asc'),$likeEX,array('users','users.id = extra_classes.teacher_id'));
                $extraClass =array();
                if(!empty($extraData)){
                    foreach($extraData as $key=>$value){
                        $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id >= '=>$student_id,'notice_type'=>'extraClass'));
                        if(empty($view_n)){
                            $extraClass[$key]=$value;
                        }else{
                            if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                $extraClass[$key]=$value;
                            }
                        }
                    }
                }
                
                $homewrk = $this->db_model->select_data('homeworks.id, homeworks.admin_id as adminId,homeworks.teacher_id as teacherId, homeworks.date,homeworks.subject_id as subjectId, homeworks.batch_id as batchId, homeworks.description,homeworks.added_at as addedAt,users.name,users.teach_gender as teachGender,subjects.subject_name as subjectName','homeworks use index (id)',array('homeworks.admin_id'=>$admin_id,'homeworks.added_at >= '=>$lastLoginTime,'homeworks.batch_id'=>$batch_id,'date >=' => date('Y-m-d')),'',array('id','desc'),'',array('multiple',array(array('users','users.id = homeworks.teacher_id'),array('subjects','subjects.id = homeworks.subject_id'))),'');
                $homewrkData=array();
                if(!empty($homewrk)){
                    foreach($homewrk as $key=>$value){
                     $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id >= '=>$student_id,'notice_type'=>'homeWork'));
                        if(empty($view_n)){
                            $homewrkData[$key]=$value;
                        }else{
                            if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                $homewrkData[$key]=$value;
                            }
                        }
                    }
                }
                
                $likev = array('batch','"'.$batch_id.'"');
                $videosData = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt, video_type as videoType','video_lectures use index (id)',array('admin_id'=>$admin_id,'added_at >= '=>$lastLoginTime),'',array('id','desc'),$likev);
                $videos =array();
               
                if(!empty($videosData)){
                    foreach($videosData as $key=>$value){
                        $sub_id =$this->db_model->select_data('subject_id','batch_subjects',array('batch_id'=>$batch_id),1);
                        if(!empty($sub_id)){
                            $sub_name =$this->db_model->select_data('subject_name','subjects',array('id'=>$sub_id[0]['subject_id']),1);
                            if(!empty($sub_name)){
                               // if($sub_name[0]['subject_name']==$value['subject']){
                                    $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id'=>$student_id,'notice_type'=>'videoLecture'));
                                    if(empty($view_n)){
                                        $videos[$key]=$value;
                                        $url = $value['url'];
                                        preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                                        $videos[$key]['videoId']=$match[1];
                                    }else{
                                        if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                            $videos[$key]=$value;
                                            $url = $value['url'];
                                        preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                                        $videos[$key]['videoId']=$match[1];
                                        }
                                    }
                            //  }
                            }
                        }
                        
                    }
                }
                
                $vacancyData = $this->db_model->select_data('id,title,description,start_date as startDate,last_date as lastDate,mode,files,status,admin_id as adminId,added_at as addedAt','vacancy use index (id)',array('admin_id'=>$admin_id,'last_date >= '=> date("Y-m-d"),'status'=>1,'added_at >='=>$lastLoginTime),'',array('id','desc'));
                $vacancy=array();
                if(!empty($vacancyData)){
                    foreach($vacancyData as $key=>$value){
                        $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id >= '=>$student_id,'notice_type'=>'vacancy'));
                        if(empty($view_n)){
                            $vacancy[$key]=$value;
                        }else{
                            if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                $vacancy[$key]=$value;
                            }
                        }
                    }
                }
                
                $noticesData = $this->db_model->select_data('`id`, `title`, `description`, `notice_for` as noticeFor, `status`, `date`, `admin_id` as adminId, `student_id` as studentId, `teacher_id` as teacherId, `added_at` as addedAt, `added_by` as addedBy, `read_status` as readStatus','notices use index (id)',"admin_id = $admin_id AND status = 1 AND (notice_for = 'Student' OR notice_for = 'Both' OR student_id = $student_id) AND added_at >= '$lastLoginTime' AND date >= CURDATE()",'',array('id','desc'));
                
                $notices=array();
                if(!empty($noticesData)){
                    foreach($noticesData as $key=>$value){
                        $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id'=>$student_id,'notice_type'=>'notices'));
                        if(empty($view_n)){
                            $notices[$key]=$value;
                        }else{
                            if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                $notices[$key]=$value;
                            }
                        }
                    }
                }
                
                $practice_paper = $this->db_model->select_data('id,name,time_duration as timeDuration, added_at as addedAt, total_question as totalQuestion','exams use index (id)',array('type'=>2,'status'=>1,'batch_id'=>$batch_id,'added_at >='=>$lastLoginTime),'',array('id','desc'));
                
                 $newexampaper_test = array();       
                if(!empty($practice_paper)){
                    foreach($practice_paper as $key=>$pexam){
                            $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id'=>$student_id,'notice_type'=>'practicePaper'));
                            $paperstatus = $this->db_model->select_data('id','practice_result use index (id)',array('admin_id' => $admin_id,'student_id' => $student_id,'paper_id' => $pexam['id']),1);
                         
                            if(empty($paperstatus) && empty($view_n)){
                               // array_push($newexampaper_test,$pexam); 
                               $newexampaper_test[$key]=$pexam;
                            }else{
                                if(!empty($view_n)){
                        
                                    if(strtotime($view_n[0]['views_time'])<strtotime($pexam['addedAt'])){
                                        $newexampaper_test[$key]=$pexam;
                                        
                                      }
                                  
                                }
                            }
                        }
                    }
                    
                    
                $mock_paper = $this->db_model->select_data('id,name,time_duration as timeDuration, added_at as addedAt, total_question as  totalQuestion,mock_sheduled_date as mockSheduledDate,mock_sheduled_time as mockSheduledTime','exams use index (id)',array('type' => 1,'admin_id' => $admin_id,'status' => 1,'batch_id' => $batch_id,'mock_sheduled_date >=' => date('Y-m-d'),'added_at >='=>$lastLoginTime),'',array('id','desc'));
           
                $newexampaper = array();          
                if(!empty($mock_paper)){
                    foreach($mock_paper as $exam){
                            $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id >= '=>$student_id,'notice_type'=>'mockPaper'));
                            $paperstatus = $this->db_model->select_data('id','mock_result use index (id)',array('admin_id' => $admin_id,'student_id' => $student_id,'paper_id' => $exam['id']),1);
                            if($exam['mockSheduledDate']==date('Y-m-d')){
                                if(strtotime($exam['mockSheduledTime'])>strtotime(date('H:i:s'))){
                                    if(empty($paperstatus) && empty($view_n)){
                                array_push($newexampaper,$exam); 
                                    }else{
                                        if(!empty($view_n)){
                                            if(strtotime($view_n[0]['views_time'])<strtotime($exam['addedAt'])){
                                                array_push($newexampaper,$exam);
                                              }
                                          
                                        }
                                    }
                                }
                            }else{
                                if(empty($paperstatus) && empty($view_n)){
                                array_push($newexampaper,$exam); 
                                    }else{
                                        if(!empty($view_n)){
                                            if(strtotime($view_n[0]['views_time'])<strtotime($exam['addedAt'])){
                                                array_push($newexampaper,$exam);
                                              }
                                          
                                        }
                                    }
                            }
                         
                            
                        }
                    }
                    
                // MCQ V2 — inject new practice tests (type=2) published since last login
                $prev_dbg2 = $this->db->db_debug; $this->db->db_debug = false;
                $mcqv2p2_raw = $this->db->query(
                    "SELECT id, title AS name, duration_seconds AS timeDuration, created_at AS addedAt,
                            (SELECT COUNT(*) FROM mcq_questions WHERE test_id = mcq_tests.id) AS totalQuestion
                     FROM mcq_tests WHERE batch_id=? AND type=2 AND status='PUBLISHED' AND proctoring_enabled = 0 AND created_at>=?",
                    array($batch_id, $lastLoginTime)
                );
                $this->db->db_debug = $prev_dbg2;
                if ($mcqv2p2_raw) {
                    foreach ($mcqv2p2_raw->result_array() as $mp2b) {
                        $prev2b = $this->db->db_debug; $this->db->db_debug = false;
                        $att2b = $this->db->query(
                            "SELECT id FROM mcq_attempts WHERE test_id=? AND student_id=? AND status='SUBMITTED' LIMIT 1",
                            array($mp2b['id'], $student_id)
                        )->row_array();
                        $this->db->db_debug = $prev2b;
                        if (!$att2b) { $mp2b['source']='mcqv2'; $mp2b['test_type']='practice'; $newexampaper_test[] = $mp2b; }
                    }
                }
                // MCQ V2 — inject new mock tests (type=1); stored separately to avoid $newexampaper collision
                $mcqv2_mock_extra = array();
                $prev_dbg2 = $this->db->db_debug; $this->db->db_debug = false;
                $mcqv2m2_raw = $this->db->query(
                    "SELECT id, title AS name, duration_seconds AS timeDuration, created_at AS addedAt,
                            scheduled_date AS mockSheduledDate, start_time AS mockSheduledTime,
                            (SELECT COUNT(*) FROM mcq_questions WHERE test_id = mcq_tests.id) AS totalQuestion
                     FROM mcq_tests WHERE batch_id=? AND type=1 AND status='PUBLISHED' AND proctoring_enabled = 0 AND created_at>=?",
                    array($batch_id, $lastLoginTime)
                );
                $this->db->db_debug = $prev_dbg2;
                if ($mcqv2m2_raw) {
                    foreach ($mcqv2m2_raw->result_array() as $mm2b) {
                        $prev2b = $this->db->db_debug; $this->db->db_debug = false;
                        $att2b = $this->db->query(
                            "SELECT id FROM mcq_attempts WHERE test_id=? AND student_id=? AND status='SUBMITTED' LIMIT 1",
                            array($mm2b['id'], $student_id)
                        )->row_array();
                        $this->db->db_debug = $prev2b;
                        if (!$att2b) { $mm2b['source']='mcqv2'; $mm2b['test_type']='mock'; $mcqv2_mock_extra[] = $mm2b; }
                    }
                }
                // Merge V2 mocks with old-system mocks already in $newexampaper
                $newexampaper = array_merge($newexampaper, $mcqv2_mock_extra);

                $addNewBook=array();
                $like = array('batch','"'.$batch_id.'"');
    		    $book_pdf =$this->db_model->select_data('id,admin_id as adminId, title, batch, topic, subject, file_name as fileName,  status, added_by as addedBy, added_at as addedAt','book_pdf use index (id)',array('status'=>1,'added_at >= '=>$lastLoginTime),'',array('id','desc'),$like);
    		    if(!empty($book_pdf)){
    		        foreach($book_pdf as $key=>$value){
    		            $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id >= '=>$student_id,'notice_type'=>'book_notes_paper'));
                        if(empty($view_n)){
                            $addNewBook[$key]=$value;
                            $addNewBook[$key]['url']= base_url('uploads/book/');
                        }else{
                            if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                $addNewBook[$key]=$value;
                                $addNewBook[$key]['url']= base_url('uploads/book/');
                            }
                        }
    		        }
    		    }
    		    
    		    $addNewNotes=array();
    		    $notes_pdf =$this->db_model->select_data('id,admin_id as adminId, title, batch, topic, subject, file_name as fileName,  status, added_by as addedBy, added_at as addedAt','notes_pdf use index (id)',array('status'=>1,'added_at >= '=>$lastLoginTime),'',array('id','desc'),$like);
    		    if(!empty($notes_pdf)){
    		        foreach($notes_pdf as $key=>$value){
    		            
    		            $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id >= '=>$student_id,'notice_type'=>'book_notes_paper'));
                        if(empty($view_n)){
                            $addNewNotes[$key]=$value;
                            $addNewNotes[$key]['url']= base_url('uploads/notes/');
                        }else{
                            if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                $addNewNotes[$key]=$value;
                                $addNewNotes[$key]['url']= base_url('uploads/notes/');
                            }
                        }
    		        }
    		    }
    		    
    		    $addOldPaper=array();
                $oldpaper_rows =$this->db_model->select_data('id,admin_id as adminId, title, batch, topic, subject, file_name as fileName,  status, added_by as addedBy, added_at as addedAt','old_paper_pdf use index (id)',array('status'=>1,'added_at >= '=>$lastLoginTime),'',array('id','desc'),$like);
    		    if(!empty($oldpaper_rows)){
    		        foreach($oldpaper_rows as $key=>$value){
    		            
    		            $view_n =$this->db_model->select_data('views_time','views_notification_student',array('student_id >= '=>$student_id,'notice_type'=>'book_notes_paper'));
                        if(empty($view_n)){
                            $addOldPaper[$key]=$value;
                            $addOldPaper[$key]['url']= base_url('uploads/oldpaper/');
                        }else{
                            if(strtotime($view_n[0]['views_time'])<strtotime($value['addedAt'])){
                                $addOldPaper[$key]=$value;
                                $addOldPaper[$key]['url']= base_url('uploads/oldpaper/');
                            }
                        }
    		        }
    		    }
    		    $classdata=array();
    		    $classdata = current($this->db_model->select_data('users.name,users.teach_image AS teachImage,subjects.subject_name as subjectName,chapters.chapter_name as chapterName,live_class_history.end_time as endTime','live_class_history',array('batch_id'=>$batch_id),'1',array('live_class_history.id','desc'),'',array('multiple',array(array('users','users.id = live_class_history.uid'),array('subjects','subjects.id = live_class_history.subject_id'),array('chapters','chapters.id = live_class_history.chapter_id')))));
                if (!empty($classdata)) {
                    $classdata['teachImage'] = nexedu_profile_avatar_filename();
                }
                $exam = $this->db_model->select_data('id,name','exams  use index (id)',array('batch_id'=>$batch_id,'type'=>1,'mock_sheduled_date <='=>date('Y-m-d')),'1',array('id','desc'));
            $top_three = $this->db_model->select_data('mock_result.paper_name as paperName,students.name,students.image,mock_result.percentage','mock_result  use index (id)',array('paper_id'=>$exam[0]['id'],'mock_result.percentage >'=>0),'3',array('mock_result.percentage','desc'),'',array('students','students.id=mock_result.student_id'));
                if (!empty($top_three)) {
                    foreach ($top_three as &$ttb) {
                        $ttb['image'] = nexedu_profile_avatar_filename();
                    }
                    unset($ttb);
                }
                $arr_dd = array(
                    'topThreeData' => $top_three,
                    'filesUrl' => nexedu_profile_avatar_files_base()
                );
    		         
    		         
                $arr1[] = array(
                    'batchName'=>$batch_detail['batch_name'],
                    'batchId'=>$batch_detail['id'],
                    'extraClass'=> $extraClass,
                    'homeWork'=>$homewrkData,
                    'videoLecture'=>$videos,
                    'vacancy'=>$vacancy,
                    'notices'=>$notices,
                    'practicePaper'=>array_values($newexampaper_test),
                    'mockPaper'=>array_values($newexampaper),
                    'addOldPaper'=>$addOldPaper,
                    'addNewBook'=>$addNewBook,
                    'addNewNotes'=>$addNewNotes,
                    'liveClass' => ($classdata['endTime']=='' && !empty($classdata))?$classdata:null,
                    'topThree' => $arr_dd,
                ); 
                }
              
                $arr['status']=isset($arr1) && !empty($arr1) ? 'true' : 'false';
                $arr['msg']= $this->lang->line('ltr_fetch_successfully');
                $arr['noticesCount']=count($notices) + count($extraClass) + count($homewrkData) + count($videos) + count($vacancy) + count($addNewNotes) + count($addNewBook) + count($addOldPaper) + count($newexampaper) + count($newexampaper_test);
                $arr['data']=$arr1;
                
            }else{
                $arr = array('status'=>'false','msg'=>$this->lang->line('ltr_its_first_login'));
            }
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            ); 
        }
        echo json_encode($arr);
    }
    
    function get_syllabus_data(){
        
          $data =	$_REQUEST;
        if(isset($data['batch_id'])){
            $join = array('batch_subjects',"batch_subjects.batch_id = batches.id");
            $batchData = $this->db_model->select_data('batch_subjects.*, batches.batch_name as batchName','batches use index (id)',array('status'=>1,'batch_id'=>$data['batch_id']),'',array('id','desc'),'',$join);  
            
          if(!empty($batchData)){
            foreach($batchData as $key => $value){ 
                            
            $t_name = $this->db_model->select_data('users.name','users use index (id)',array('id'=>$batchData[$key]['teacher_id']));  
    
            $data_arr['batchId'] = $batchData[$key]['batch_id'];
            $data_arr['batchName'] = $batchData[$key]['batchName'];
            $data_arr['teacherId'] = $batchData[$key]['teacher_id'];
            $data_arr['teacherName'] = $t_name[0]['name'];
            // $data_arr['chapterStatus']=implode(', ',json_decode($batchData[$key]['chapter_status']));
             $batchSubject = $this->db_model->select_data('subjects.id,subjects.subject_name as subjectName, batch_subjects.chapter','subjects use index (id)',array('batch_id'=>$data_arr['batchId']),'',array('id','desc'),'',array('batch_subjects','batch_subjects.subject_id=subjects.id'));
				
					   if(!empty($batchSubject)){
					       foreach($batchSubject as $skey=>$svalue){
					            $cid=implode(', ',json_decode($svalue['chapter']));
					            $complete_id = json_decode($value['chapter_status']);
					           
					            $con ="id in ($cid)";
					            $chapter = $this->db_model->select_data('id,chapter_name as chapterName','chapters use index (id)',$con,'',array('id','desc'));
					            if(!empty($chapter)){
					                foreach($chapter as $ckey=>$cvalue){
					              if (in_array($cvalue['id'], $complete_id))
                                {
                                 $chapter[$ckey]['complete'] = true;
                                  }
                                else
                                  {
                                    $chapter[$ckey]['complete'] = false;
                                  }
					              
					                }
					                $batchSubject[$skey]['chapter']= $chapter;
					              
					            }else{
					             $batchSubject[$skey]['chapter']=array();   
					            }
					            
					       }
					       
					       $data_arr['batchSubject']= $batchSubject;
					   }else{
					     $data_arr['batchSubject'] = array();  
					   }
            }
                      
                   
              $arr = array(
                 'data' => $data_arr,
                'status'=>'True',
                'msg'=>$this->lang->line('ltr_fetch_successfully')
            ); 
        }else{
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_no_record_msg')
            ); 
        }
 }
        else{  
            $arr = array(
                'status'=>'false',
                'msg'=>$this->lang->line('ltr_missing_parameters_msg')
            ); 
        }
        echo json_encode($arr);
    }
  
  
    function get_all_data(){
        $data = $_REQUEST;
        
        $subcat = $data['subcat'];
        if(!empty($subcat)){
       
                 
      if(isset($data['length']) && $data['length']>0){
            if(isset($data['start']) && !empty($data['start'])){
                $limit = array($data['length'],$data['start']);
                // $count = $data['start']+1;
            }else{ 
                $limit = array($data['length'],0);
                // $count = 1;
            }
        }else{
            $limit = '';
            // $count = 1;
        }
        
         $slider_limit = $data['limit'];
        $category = $this->db_model->select_data('id as categoryId,name as categoryName','batch_category use index (id)',array('status'=>1));
                     if(!empty($category)){
                        
                        foreach($category as $catkey=>$value){
                                 

            $cond = array('status'=>1,'cat_id'=>$value['categoryId'],'id'=>$subcat);
            
                    $subCategory = $this->db_model->select_data('id as SubcategoryId,name as SubcategoryName','batch_subcategory use index (id)',$cond,'','');
            
                    if(!empty($subCategory)){
                        
                        foreach($subCategory as $subkey=>$value){
                    
                     $search = trim($data['search']);
                    if(!empty($search)){
                      $like_search = array('batch_name',$search);
                       $cond_sub1='';
                    }
                    
                    else{
                        
                        $like_search = '';
                        $cond_sub1 = array('status'=>1,'sub_cat_id'=>$value['SubcategoryId']);
                        //$cond_sub1 = array('status'=>1,'id'=>$value['SubcategoryId']);
                    }
                  
                   
$batchData = $this->db_model->select_data('id, batch_name as batchName, start_date as startDate, end_date as endDate, start_time as startTime, end_time as endTime, batch_type as batchType, batch_price as batchPrice, no_of_student as noOfStudent ,status,description, batch_image as batchImage, batch_offer_price as batchOfferPrice','batches use index (id)',$cond_sub1,$limit,array('id','desc'),$like_search);
 
            if(!empty($batchData)){
                foreach($batchData as $key=>$value){
                    if(!empty($value['batchImage'])){
                        $batchData[$key]['batchImage']= base_url('uploads/batch_image/').$value['batchImage'];
                    }
                    $startDate =$value['startDate'];
                    $endDate =$value['endDate'];
                    $batchData[$key]['startDate']=date('d-m-Y',strtotime($startDate));
                    $batchData[$key]['endDate']=date('d-m-Y',strtotime($endDate));
                   
                    $batch_fecherd =$this->db_model->select_data('batch_specification_heading as batchSpecification, batch_fecherd as fecherd','batch_fecherd',array('batch_id'=>$value['id']));
                    if(!empty($batch_fecherd)){
                           $batchData[$key]['batchFecherd'] =$batch_fecherd;
                    }else{
                        $batchData[$key]['batchFecherd']=array();
                    }

                   // add payment type
                   $batchData[$key]['paymentType'] = $this->general_settings('payment_type');
                   $batchData[$key]['currencyCode'] = $this->general_settings('currency_code');
                   $batchData[$key]['currencyDecimalCode'] = $this->general_settings('currency_decimal_code');
                   
                   
                   $batchSubject = $this->db_model->select_data('subjects.id,subjects.subject_name as subjectName, batch_subjects.chapter','subjects use index (id)',array('batch_id'=>$value['id']),'',array('id','desc'),'',array('batch_subjects','batch_subjects.subject_id=subjects.id'));
                   if(!empty($batchSubject)){
                       foreach($batchSubject as $skey=>$svalue){
                            $cid=implode(', ',json_decode($svalue['chapter']));
                            $con ="id in ($cid)";
                            $chapter =$this->db_model->select_data('id,chapter_name as chapterName','chapters use index (id)',$con,'',array('id','desc'));
                            if(!empty($chapter)){
                                foreach($chapter as $ckey=>$cvalue){
                                    
                                    $sub_like = array('topic,batch',urldecode($cvalue['chapterName']).',"'.$value['id'].'"');
                                    $sub_videos = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt,video_type as videoType, preview_type as previewType, description','video_lectures use index (id)',array('status'=>1),'',array('id','desc'),$sub_like);
                                    if(!empty($sub_videos)){
                                        foreach($sub_videos as $vkey=>$vvalue){
                                            $url = $vvalue['url'];
                                            preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                                            $sub_videos[$vkey]['videoId']=$match[1];
                                        }
                                        $chapter[$ckey]['videoLectures']=$sub_videos;
                                    }else{
                                      $chapter[$ckey]['videoLectures'] = array(); 
                                    }
                                    
                                    
                                }
                                $batchSubject[$skey]['chapter']=$chapter;
                            }else{
                             $batchSubject[$skey]['chapter']=array();   
                            }
                       
                       }
                       
                       $batchData[$key]['batchSubject'] = $batchSubject;
                   }else{
                     $batchData[$key]['batchSubject'] = array();  
                   }
                    $like = array('batch','"'.$value['id'].'"');
                    $videos = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt,video_type as videoType, preview_type as previewType, description','video_lectures use index (id)',array('status'=>1),'',array('id','desc'),$like);
                    if(!empty($videos)){
                        foreach($videos as $vkey=>$vvalue){
                            $url = $vvalue['url'];
                            preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                            $videos[$vkey]['videoId']=$match[1];
                        }
                        $batchData[$key]['videoLectures']=$videos;
                    }else{
                      $batchData[$key]['videoLectures'] = array(); 
                    }
                   $student_batch_dtail = $this->db_model->select_data('*','sudent_batchs',array('student_id'=>$data['student_id'],'batch_id' => $value['id'] ),'');
                   if(!empty($student_batch_dtail)){
                        $batchData[$key]['purchase_condition'] = true;
                   }else{
                       $batchData[$key]['purchase_condition'] = false;
                   }
                }
                    $subCategory[$subkey]['BatchData'] = $batchData;
                    }else{
                       
                                $subCategory[$subkey]['BatchData'] = array();
                               }
                        }
                         $category[$catkey]['subcategory'] = $subCategory;
                   }else{
                           $category[$catkey]['subcategory'] = array();
                   }
                  
                }
            
            }
                    
                 if($data['subcat']=='other'){
                    $getOther_Batch=$this->otherBatch_data($data);
                 /*print_r($getOther_Batch);
                die();*/
                    if($getOther_Batch){
                        array_push($category,$getOther_Batch);
                    }
                 }
                        
                     $category=array_values($category);    
            $arr = array(           
                            'status'=>'true',
                            'msg' =>$this->lang->line('ltr_fetch_successfully'),
                            'batchData'=>$category
                            );
        }
            
   //     elseif(!empty($data['search'])){
            
   //       $search = trim($data['search']);
         // $like_search = array('batch_name',$search);
          
   // 	if(isset($data['length']) && $data['length']>0){
//             if(isset($data['start']) && !empty($data['start'])){
//                 $limit = array($data['length'],$data['start']);
//                 // $count = $data['start']+1;
//             }else{ 
//                 $limit = array($data['length'],0);
//                 // $count = 1;
//             }
//         }else{
//             $limit = '';
//             // $count = 1;
//         }

   //         //  $slider_limit = $data['limit'];
   //         $category = $this->db_model->select_data('id as categoryId,name as categoryName','batch_category use index (id)',array('status'=>1),$limit);
            // 	     if(!empty($category)){
                        
            // 	        foreach($category as $catkey=>$value){
                                 
            // 	   //  }
                   
            // 	   // $cond="id not in ($batch_id) AND status=1 AND cat_id= $value['id']";
            // 	   $cond = array('status'=>1,'cat_id'=>$value['categoryId']);
                   
            // 	     $subCategory = $this->db_model->select_data('id as SubcategoryId,name as SubcategoryName','batch_subcategory use index (id)',$cond,'','',array('id',$data['subcat']));
            // 	   // echo $this->db->last_query();
            // 	    if(!empty($subCategory)){
                        
            // 	        foreach($subCategory as $subkey=>$value){
                    
                     
            // 	   $cond_sub1 = array('status'=>1,'sub_cat_id'=>$value['SubcategoryId']);
                   
   //                $batchData = $this->db_model->select_data('id, batch_name as batchName, start_date as startDate, end_date as endDate, start_time as startTime, end_time as endTime, batch_type as batchType, batch_price as batchPrice, no_of_student as noOfStudent ,status,description, batch_image as batchImage, batch_offer_price as batchOfferPrice','batches use index (id)',$cond_sub1,$slider_limit,array('id','desc'),$like_search);
   
            // if(!empty($batchData)){
            // 	foreach($batchData as $key=>$value){
            // 		if(!empty($value['batchImage'])){
            // 			$batchData[$key]['batchImage']= base_url('uploads/batch_image/').$value['batchImage'];
            // 		}
            // 		$startDate =$value['startDate'];
            // 		$endDate =$value['endDate'];
//                     $batchData[$key]['startDate']=date('d-m-Y',strtotime($startDate));
//                     $batchData[$key]['endDate']=date('d-m-Y',strtotime($endDate));
                   
            // 		$batch_fecherd =$this->db_model->select_data('batch_specification_heading as batchSpecification, batch_fecherd as fecherd','batch_fecherd',array('batch_id'=>$value['id']));
            // 		if(!empty($batch_fecherd)){
            // 			   $batchData[$key]['batchFecherd'] =$batch_fecherd;
            // 		}else{
            // 			$batchData[$key]['batchFecherd']=array();
            // 		}

            // 	   // add payment type
            // 	   $batchData[$key]['paymentType'] = $this->general_settings('payment_type');
            // 	   $batchData[$key]['currencyCode'] = $this->general_settings('currency_code');
            // 	   $batchData[$key]['currencyDecimalCode'] = $this->general_settings('currency_decimal_code');
                   
                   
            // 	   $batchSubject = $this->db_model->select_data('subjects.id,subjects.subject_name as subjectName, batch_subjects.chapter','subjects use index (id)',array('batch_id'=>$value['id']),'',array('id','desc'),'',array('batch_subjects','batch_subjects.subject_id=subjects.id'));
            // 	   if(!empty($batchSubject)){
            // 	       foreach($batchSubject as $skey=>$svalue){
            // 	            $cid=implode(', ',json_decode($svalue['chapter']));
            // 	            $con ="id in ($cid)";
            // 	            $chapter =$this->db_model->select_data('id,chapter_name as chapterName','chapters use index (id)',$con,'',array('id','desc'));
            // 	            if(!empty($chapter)){
            // 	                foreach($chapter as $ckey=>$cvalue){
                                    
            // 	                    $sub_like = array('topic,batch',urldecode($cvalue['chapterName']).',"'.$value['id'].'"');
//             					    $sub_videos = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt,video_type as videoType, preview_type as previewType, description','video_lectures use index (id)',array('status'=>1),'',array('id','desc'),$sub_like);
//                                     if(!empty($sub_videos)){
//                                         foreach($sub_videos as $vkey=>$vvalue){
//                                             $url = $vvalue['url'];
//                                             preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
//                                             $sub_videos[$vkey]['videoId']=$match[1];
//                                         }
//                                         $chapter[$ckey]['videoLectures']=$sub_videos;
//                                     }else{
//                                       $chapter[$ckey]['videoLectures'] = array(); 
//                                     }
                                    
                                    
            // 	                }
            // 	                $batchSubject[$skey]['chapter']=$chapter;
            // 	            }else{
            // 	             $batchSubject[$skey]['chapter']=array();   
            // 	            }
                            
                            
            // 	       }
                       
            // 	       $batchData[$key]['batchSubject'] = $batchSubject;
            // 	   }else{
            // 	     $batchData[$key]['batchSubject'] = array();  
            // 	   }
            // 	    $like = array('batch','"'.$value['id'].'"');
            // 	    $videos = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt,video_type as videoType, preview_type as previewType, description','video_lectures use index (id)',array('status'=>1),'',array('id','desc'),$like);
//                     if(!empty($videos)){
//                         foreach($videos as $vkey=>$vvalue){
//                             $url = $vvalue['url'];
//                             preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
//                             $videos[$vkey]['videoId']=$match[1];
//                         }
//                         $batchData[$key]['videoLectures']=$videos;
//                     }else{
//                       $batchData[$key]['videoLectures'] = array(); 
//                     }
            // 	   $student_batch_dtail = $this->db_model->select_data('*','sudent_batchs',array('student_id'=>$data['student_id'],'batch_id' => $value['id'] ),'');
            // 	   if(!empty($student_batch_dtail)){
            // 	        $batchData[$key]['purchase_condition'] = true;
            // 	   }else{
            // 	       $batchData[$key]['purchase_condition'] = false;
            // 	   }
            // 	}
//     			$subCategory[$subkey]['BatchData'] = $batchData;
            
            // 	    }else{
                       
//     					   	 $subCategory[$subkey]['BatchData'] = array();
//     					   	}
            // 			}
            // 			 $category[$catkey]['subcategory'] = $subCategory;
            // 	   }else{
            // 	   		$category[$catkey]['subcategory'] = array();
            // 	   }
                  
            // 	}
            // }

   //         $arr = array(           
   //                         'status'=>'true',
            //                 'msg' =>$this->lang->line('ltr_fetch_successfully'),
            //                 'batchData'=>$category
            //                 );
              
            // }
            
            else{
                $arr = array('status'=>'false', 'msg' => $this->lang->line('ltr_missing_parameters_msg')); 
            }
        echo json_encode($arr);
    }

    public function otherBatch_data($data){
        $search = trim($data['search']);
        $slider_limit = $data['limit'];
        
        if(!empty($search)){
          $like_search = array('batch_name',$search);
        }else{
            $like_search = '';
        }

      if(isset($data['length']) && $data['length']>0){
            if(isset($data['start']) && !empty($data['start'])){
                $limit = array($data['length'],$data['start']);
                // $count = $data['start']+1;
            }else{ 
                $limit = array($data['length'],0);
                // $count = 1;
            }
        }else{
            $limit = '';
            // $count = 1;
        }
                     $category=array('categoryId'=>'0','categoryName'=>'other');
                     $subCategory['SubcategoryId']='0';
                     $subCategory['SubcategoryName']='other';
                   $cond_sub1 = array('status'=>1,'sub_cat_id'=>0);
                   
            $batchData = $this->db_model->select_data('id, batch_name as batchName, start_date as startDate, end_date as endDate, start_time as startTime, end_time as endTime, batch_type as batchType, batch_price as batchPrice, no_of_student as noOfStudent ,status,description, batch_image as batchImage, batch_offer_price as batchOfferPrice','batches use index (id)',$cond_sub1,$limit,array('id','desc'),$like_search);

            if(!empty($batchData)){
                foreach($batchData as $key=>$value){
                    if(!empty($value['batchImage'])){
                        $batchData[$key]['batchImage']= base_url('uploads/batch_image/').$value['batchImage'];
                    }
                    $startDate =$value['startDate'];
                    $endDate =$value['endDate'];
                    $batchData[$key]['startDate']=date('d-m-Y',strtotime($startDate));
                    $batchData[$key]['endDate']=date('d-m-Y',strtotime($endDate));
                   
                    $batch_fecherd =$this->db_model->select_data('batch_specification_heading as batchSpecification, batch_fecherd as fecherd','batch_fecherd',array('batch_id'=>$value['id']));
                    if(!empty($batch_fecherd)){
                           $batchData[$key]['batchFecherd'] =$batch_fecherd;
                    }else{
                        $batchData[$key]['batchFecherd']=array();
                    }

                   // add payment type
                   $batchData[$key]['paymentType'] = $this->general_settings('payment_type');
                   $batchData[$key]['currencyCode'] = $this->general_settings('currency_code');
                   $batchData[$key]['currencyDecimalCode'] = $this->general_settings('currency_decimal_code');
                   
                   
                   $batchSubject = $this->db_model->select_data('subjects.id,subjects.subject_name as subjectName, batch_subjects.chapter','subjects use index (id)',array('batch_id'=>$value['id']),'',array('id','desc'),'',array('batch_subjects','batch_subjects.subject_id=subjects.id'));
                   if(!empty($batchSubject)){
                       foreach($batchSubject as $skey=>$svalue){
                            $cid=implode(', ',json_decode($svalue['chapter']));
                              if(!empty($cid)){
                            $con ="id in ($cid)";
                            $chapter =$this->db_model->select_data('id,chapter_name as chapterName','chapters use index (id)',$con,'',array('id','desc'));
                            if(!empty($chapter)){
                                foreach($chapter as $ckey=>$cvalue){
                                    
                                    $sub_like = array('topic,batch',urldecode($cvalue['chapterName']).',"'.$value['id'].'"');
                                    $sub_videos = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt,video_type as videoType, preview_type as previewType, description','video_lectures use index (id)',array('status'=>1),'',array('id','desc'),$sub_like);
                                    if(!empty($sub_videos)){
                                        foreach($sub_videos as $vkey=>$vvalue){
                                            $url = $vvalue['url'];
                                            preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                                            $sub_videos[$vkey]['videoId']=$match[1];
                                        }
                                        $chapter[$ckey]['videoLectures']=$sub_videos;
                                    }else{
                                      $chapter[$ckey]['videoLectures'] = array(); 
                                    }
                                    
                                }
                                $batchSubject[$skey]['chapter']=$chapter;
                            }else{
                             $batchSubject[$skey]['chapter']=array();   
                            }
                              }else{
                             $batchSubject[$skey]['chapter']=array();   
                            }
                       }
                       
                       $batchData[$key]['batchSubject'] = $batchSubject;
                   }else{
                     $batchData[$key]['batchSubject'] = array();  
                   }
                    $like = array('batch','"'.$value['id'].'"');
                    $videos = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt,video_type as videoType, preview_type as previewType, description','video_lectures use index (id)',array('status'=>1),'',array('id','desc'),$like);
                    if(!empty($videos)){
                        foreach($videos as $vkey=>$vvalue){
                            $url = $vvalue['url'];
                            preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                            $videos[$vkey]['videoId']=$match[1];
                        }
                        $batchData[$key]['videoLectures']=$videos;
                    }else{
                      $batchData[$key]['videoLectures'] = array(); 
                    }
                   $student_batch_dtail = $this->db_model->select_data('*','sudent_batchs',array('student_id'=>$data['student_id'],'batch_id' => $value['id'] ),'');
                   
                   
                   if(!empty($student_batch_dtail)){
                        $batchData[$key]['purchase_condition'] = true;
                   }else{
                       $batchData[$key]['purchase_condition'] = false;
                   }
        
                    $subCategory['BatchData'] = $batchData;
                
                }
                    }else{
                                $subCategory['BatchData'] = array();
                               }
                    
                         $category['subcategory'][] = $subCategory;
                    
                         if(!empty($category)){
                               return $category;
                           }else{
                               return false;
                           }
    }
    
   	public function certificate(){
        $req = $_REQUEST;
        $id  = isset($req['student_id']) ? (int)$req['student_id'] : 0;
        if($id <= 0){
            echo json_encode(array(
                'status' => 'false',
                'msg'    => $this->lang->line('ltr_missing_parameters_msg'),
            ));
            return;
        }
        $cond = array('sudent_batchs.student_id' => $id);
        $join = array('batches', 'sudent_batchs.batch_id = batches.id');
        $batches = $this->db_model->select_data(
            'batches.batch_name,sudent_batchs.batch_id,sudent_batchs.student_id',
            'sudent_batchs',
            $cond, '', array('sudent_batchs.id','desc'), '', $join
        );
        if(empty($batches)){
            echo json_encode(array(
                'status' => 'false',
                'msg'    => $this->lang->line('ltr_no_record_msg'),
            ));
            return;
        }
        $this->load->helper('certificate');
        $files_url = base_url('uploads/certificate/');
        $out = array();
        foreach($batches as $cert){
            $bid = (int)$cert['batch_id'];
            $assigned_row = $this->db_model->select_data(
                'id', 'certificate',
                array('student_id' => $id, 'batch_id' => $bid),
                1, array('id','desc')
            );
            $assigned = !empty($assigned_row);
            $row = array(
                'student_id' => $id,
                'batch_id'   => $bid,
                'batch_name' => $cert['batch_name'],
                'assign'     => $assigned,
                'filename'   => '',
                'filesUrl'   => $files_url,
                'fileUrl'    => '',
            );
            if($assigned){
                $r = nexedu_render_certificate_pdf($this, $id, $bid, false);
                if(!empty($r['ok'])){
                    $row['filename'] = $r['filename'];
                    $row['fileUrl']  = $r['url'];
                }
            }
            $out[] = $row;
        }
        echo json_encode(array(
            'data'   => $out,
            'status' => 'true',
            'msg'    => $this->lang->line('ltr_fetch_successfully'),
        ));
    }
    function SendMailSmtp($to='', $subject = '', $body = ''){
        // Credentials loaded strictly from environment variables or general_settings (no hardcoded secrets).
        $smtpHost = getenv('SMTP_HOST') ?: (string) $this->general_settings('smtp_host');
        $smtpUser = getenv('SMTP_USER') ?: (string) $this->general_settings('smtp_mail');
        $smtpPass = getenv('SMTP_PASS') ?: (string) $this->general_settings('smtp_pwd');
        $smtpPort = getenv('SMTP_PORT') ?: (string) $this->general_settings('smtp_port');
        $smtpCryp = getenv('SMTP_CRYPTO') ?: (string) $this->general_settings('smtp_encryption');
        $smtpFrom = getenv('SMTP_FROM') ?: $smtpUser;
        if ($smtpHost === '' || $smtpUser === '' || $smtpPass === '') {
            log_message('error', 'SendMailSmtp skipped: SMTP credentials are not configured in env or general_settings.');
            return 0;
        }
        $config = array(
            'protocol'    => 'smtp',
            'smtp_host'   => $smtpHost,
            'smtp_user'   => $smtpUser,
            'smtp_pass'   => $smtpPass,
            'smtp_port'   => $smtpPort !== '' ? (int) $smtpPort : 587,
            'smtp_crypto' => $smtpCryp !== '' ? $smtpCryp : 'tls',
            'mailtype'    => 'html',
            'charset'     => 'UTF-8',
        );
        $this->email->initialize($config);
        $this->email->set_newline("\r\n");
        $this->email->from($smtpFrom);
        $this->email->to($to);
        $this->email->subject($subject);
        $this->email->message($body);
        if (!$this->email->send()) {
            log_message('error', 'SendMailSmtp failed: ' . strip_tags($this->email->print_debugger(array('headers'))));
            return 0;
        }
        return 1;
    }
      function  order_id_gen(){
        $data = $_REQUEST;
       if(!empty($data['amount']) && !empty($data['currency'])){
            $razorpay_key_id = $this->general_settings('razorpay_key_id');
            $razorpay_secret_key = $this->general_settings('razorpay_secret_key');
            // $razorpay_key_id = $this->general_settings('razorpay_key_id');
            // $razorpay_secret_key = $this->general_settings('razorpay_secret_key');
            $currency_code = $this->general_settings('currency_code');
           
            $am = $data['amount']*100;
            $crny = isset($data['currency']) && !empty($data['currency'])?$data['currency']:$currency_code;
          
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, 'https://api.razorpay.com/v1/orders');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, "{\n  \"amount\": $am,\n  \"currency\": \"$crny\"}");
            curl_setopt($ch, CURLOPT_USERPWD, $razorpay_key_id . ':' . $razorpay_secret_key);
            
            $headers = array();
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            
            $result = curl_exec($ch);
            if (curl_errno($ch)) {
                echo 'Error:' . curl_error($ch);
            }
            curl_close($ch);
            $res =  json_decode($result,true);
            $arr = array(
                 'status'=>'true',
                 'order_id'=>$res['id']
            );
       }else{
             $arr = array(
                 'status'=>'false',
                 'msg'=>$this->lang->line('ltr_missing_parameters_msg')
             );
       } 
        echo json_encode($arr,JSON_UNESCAPED_SLASHES);
        die;
    
    }  
    
    function deleteAccount(){
        $data = $_REQUEST;
        if(!empty($data['student_id'])){
            $student_id = trim($data['student_id']);
            $check = $this->db_model->update_data_limit('students use index (id)',array('status'=>0,),array('id'=>$student_id),1);
            if($check){
               $arr = array(
                   'status'=>true,
                   'message'=>$this->lang->line('ltr_accountDelete')
                   );
            }else{
               $arr = array(
                   'status'=>false,
                   'message'=>$this->lang->line('ltr_something_msg')
                   );
            }
        }else{
             $arr = array(
                 'status'=>false,
                 'message'=>$this->lang->line('ltr_missing_parameters_msg')
             );
        }
        echo json_encode($arr,JSON_UNESCAPED_SLASHES);
        die;
    }
    
/**
 * Zoom endpoints — removed. Return clean error for backwards compatibility with mobile apps.
 */
function zoom_mobile_join_ticket() {
    echo json_encode(array('status'=>'false','msg'=>'Zoom has been removed. Use Jitsi to join live classes.'), JSON_UNESCAPED_SLASHES);
}

function zoom_signature() {
    echo json_encode(array('status'=>'false','message'=>'Zoom has been removed. Use Jitsi to join live classes.'));
}

function zoom_video_sdk_token() {
    echo json_encode(array('status'=>'false','message'=>'Zoom has been removed. Use Jitsi to join live classes.'));
}


function get_banner_images() {
    $data = $_REQUEST;
    $hasBannerLinkField = $this->db->field_exists('banner_link', 'gallery');
    $selectFields = 'id, title, type, upload, image, video_url, video, status, admin_id as adminId';
    if($hasBannerLinkField){
        $selectFields .= ', banner_link';
    }
    
    // Fetch latest 3 images from gallery table
    $gallery_images = $this->db_model->select_data(
        $selectFields,
        'gallery',
        array('status' => 1, 'type' => 'Image'),  // Only fetch active images
        '3',  // Limit to 3 images
        array('id', 'desc')  // Latest first
    );
    
    if (!empty($gallery_images)) {
        // Add full image URLs
        foreach ($gallery_images as $key => $value) {
            if (!empty($value['image'])) {
                $gallery_images[$key]['imageUrl'] = base_url('uploads/gallery/') . $value['image'];
            } else {
                $gallery_images[$key]['imageUrl'] = base_url('uploads/') . 'default_banner.jpg';
            }

            $rawBannerLink = ($hasBannerLinkField && !empty($value['banner_link'])) ? trim($value['banner_link']) : '';
            if($rawBannerLink != '' && !preg_match('/^https?:\/\//i', $rawBannerLink)){
                $rawBannerLink = 'https://' . $rawBannerLink;
            }

            // Multiple keys are returned so old and new app builds can both consume click URLs.
            $gallery_images[$key]['bannerLink'] = $rawBannerLink;
            $gallery_images[$key]['link'] = $rawBannerLink;
            $gallery_images[$key]['isClickable'] = ($rawBannerLink != '') ? 1 : 0;
        }
        
        $arr = array(
            'status' => 'true',
            'msg' => $this->lang->line('ltr_fetch_successfully'),
            'bannerImages' => $gallery_images
        );
    } else {
        $arr = array(
            'status' => 'false',
            'msg' => $this->lang->line('ltr_no_record_msg')
        );
    }
    
    echo json_encode($arr);
}
    public function login_with_onesignal() {
        // Temporary compatibility bridge for older Android app builds that still post to login_with_onesignal
        return $this->login();
    }
    

    public function add_video_lecture_notification($video_data) {
        $this->load->library('OneSignalHelper');
        
        // Send notification to batch students
        $response = $this->onesignalhelper->sendNewVideoNotification(
            $video_data['batch_id'],
            $video_data['title'],
            $video_data['subject'],
            $video_data['chapter'],
            $video_data['video_id']
        );
        
        // Log the response
        if($response['success']) {
            log_message('info', 'OneSignal video notification sent successfully');
        } else {
            log_message('error', 'OneSignal notification failed: ' . json_encode($response));
        }
    }
    
    /**
     * Example: Trigger notification for live class
     * Add this when starting a live class
     */
    public function start_live_class_notification($class_data) {
        $this->load->library('OneSignalHelper');
        
        $response = $this->onesignalhelper->sendLiveClassNotification(
            $class_data['batch_id'],
            $class_data['subject'],
            $class_data['teacher_name'],
            $class_data['start_time']
        );
        
        return $response;
    }
    
    /**
     * Example: Trigger notification for extra class
     * Add this when scheduling extra class
     */
    public function schedule_extra_class_notification($class_data) {
        $this->load->library('OneSignalHelper');
        
        $response = $this->onesignalhelper->sendExtraClassNotification(
            $class_data['batch_id'],
            $class_data['date'],
            $class_data['time'],
            $class_data['subject']
        );
        
        return $response;
    }
    
    /**
     * Example: Trigger notification for homework
     * Add this when assigning homework
     */
    public function assign_homework_notification($homework_data) {
        $this->load->library('OneSignalHelper');
        
        $response = $this->onesignalhelper->sendHomeworkNotification(
            $homework_data['batch_id'],
            $homework_data['subject'],
            $homework_data['date'],
            $homework_data['description']
        );
        
        return $response;
    }
    
    /**
     * Example: Trigger notification for new notice
     * Add this when creating a notice
     */
    public function create_notice_notification($notice_data) {
        $this->load->library('OneSignalHelper');
        
        $response = $this->onesignalhelper->sendNoticeNotification(
            $notice_data['batch_id'],
            $notice_data['title'],
            $notice_data['description']
        );
        
        return $response;
    }
    
    /**
     * Example: Trigger notification for mock test
     * Add this when creating a mock test
     */
    public function create_mock_test_notification($test_data) {
        $this->load->library('OneSignalHelper');
        
        $response = $this->onesignalhelper->sendMockTestNotification(
            $test_data['batch_id'],
            $test_data['name'],
            $test_data['date'],
            $test_data['time']
        );
        
        return $response;
    }
    
    /**
     * Example: Trigger notification for practice paper
     * Add this when adding practice paper
     */
    public function add_practice_paper_notification($paper_data) {
        $this->load->library('OneSignalHelper');
        
        $response = $this->onesignalhelper->sendPracticePaperNotification(
            $paper_data['batch_id'],
            $paper_data['name'],
            $paper_data['subject']
        );
        
        return $response;
    }
    
    /**
     * Example: Trigger notification for study material
     * Add this when uploading books/notes/old papers
     */
    public function add_study_material_notification($material_data) {
        $this->load->library('OneSignalHelper');
        
        $response = $this->onesignalhelper->sendStudyMaterialNotification(
            $material_data['batch_id'],
            $material_data['type'], // 'book', 'notes', or 'old_paper'
            $material_data['title'],
            $material_data['subject']
        );
        
        return $response;
    }
    
    /**
     * Example: Trigger notification for vacancy
     * Add this when posting a vacancy
     */
    public function post_vacancy_notification($vacancy_data) {
        $this->load->library('OneSignalHelper');
        
        $response = $this->onesignalhelper->sendVacancyNotification(
            $vacancy_data['admin_id'],
            $vacancy_data['title'],
            $vacancy_data['last_date']
        );
        
        return $response;
    }
    
    /**
     * Backward-compatible endpoint: player_id now contains an FCM token.
     */
    public function update_player_id() {
        $data = $_REQUEST;
        
        if(isset($data['student_id']) && isset($data['player_id'])) {
            $studentId = (int) $data['student_id'];
            $token = trim((string) $data['player_id']);

            $this->load->library('FirebaseMessagingService');
            $registered = $this->firebasemessagingservice->registerDeviceToken(
                $studentId,
                $token,
                array(
                    'platform' => isset($data['platform']) ? $data['platform'] : 'android',
                    'app_package' => isset($data['app_package']) ? $data['app_package'] : 'com.nexedu.classes',
                    'app_version' => isset($data['app_version']) ? $data['app_version'] : null,
                    'device_model' => isset($data['device_model']) ? $data['device_model'] : null,
                )
            );
            
            if(!empty($registered['success'])) {
                $arr = array(
                    'status' => 'true',
                    'msg' => 'Player ID updated successfully',
                    'provider' => 'firebase'
                );
            } else {
                $arr = array(
                    'status' => 'false',
                    'msg' => 'Failed to update player ID',
                    'error' => !empty($registered['error']) ? $registered['error'] : 'update_failed'
                );
            }
        } else {
            $arr = array(
                'status' => 'false',
                'msg' => $this->lang->line('ltr_missing_parameters_msg')
            );
        }
        
        echo json_encode($arr);
    }
    
    /**
     * NEW API ENDPOINT: Send test notification
     */
    public function send_test_notification() {
        $this->load->library('OneSignalHelper');
        $data = $_REQUEST;
        
        if(isset($data['student_id'])) {
            $response = $this->onesignalhelper->sendToStudents(
                array($data['student_id']),
                'Test Notification',
                'This is a test notification from ' . (!empty($this->common->siteTitle) ? $this->common->siteTitle : 'Your Institute'),
                array('type' => 'test')
            );
            
            if($response['success']) {
                $arr = array(
                    'status' => 'true',
                    'msg' => 'Test notification sent successfully',
                    'response' => $response
                );
            } else {
                $arr = array(
                    'status' => 'false',
                    'msg' => 'Failed to send notification',
                    'response' => $response
                );
            }
        } else {
            $arr = array(
                'status' => 'false',
                'msg' => 'Student ID required'
            );
        }
        
        echo json_encode($arr);
    }

    // -----------------------------------------------------------------------
    // Video progress — bulk fetch for a student+batch
    // -----------------------------------------------------------------------

    /**
     * Return all video progress records for a student in a batch.
     * The app uses this to paint progress rings/bars on the chapter/video list.
     * POST: student_id, batch_id
     *
     * Response: { status, progress: { <video_id>: {progress_pct, watch_seconds, completed} } }
     */
    public function get_video_progress_batch()
    {
        $data       = $_REQUEST;
        $student_id = (int)($data['student_id'] ?? 0);
        $batch_id   = (int)($data['batch_id']   ?? 0);

        if (!$student_id || !$batch_id) {
            echo json_encode(array('status' => 'false', 'msg' => 'student_id and batch_id required'));
            return;
        }

        $this->load->helper('course_progress');
        course_progress_ensure_schema($this->db);

        $rows = $this->db_model->select_data(
            'video_lecture_id, progress_pct, watch_seconds, completed',
            'student_video_progress',
            array('student_id' => $student_id, 'batch_id' => $batch_id)
        );

        $progress_map = array();
        foreach ($rows as $r) {
            $progress_map[(int)$r['video_lecture_id']] = array(
                'progress_pct'  => (float)$r['progress_pct'],
                'watch_seconds' => (int)$r['watch_seconds'],
                'completed'     => (bool)$r['completed'],
            );
        }

        // Also fetch the overall batch progress snapshot (video_pct, login_days, etc.)
        $snap = $this->db_model->select_data(
            'video_pct, mock_pct, live_pct, overall_progress_pct, attendance_pct, login_days, meets_attendance, certificate_ready, updated_at',
            'student_batch_progress',
            array('student_id' => $student_id, 'batch_id' => $batch_id),
            1
        );

        echo json_encode(array(
            'status'           => 'true',
            'progress'         => $progress_map,
            'total_videos'     => count($progress_map),
            'completed_videos' => count(array_filter($progress_map, function($p) { return $p['completed']; })),
            'batch_snapshot'   => !empty($snap) ? $snap[0] : null,
        ));
    }

    // -----------------------------------------------------------------------
    // MCQ V2 — Android student endpoints
    // -----------------------------------------------------------------------

    /**
     * Load and schema-boot the MCQ model once per request.
     * Safe to call multiple times (noop after first call).
     */
    private function mcq_load()
    {
        static $loaded = false;
        if ($loaded) { return; }
        $prev = $this->db->db_debug;
        $this->db->db_debug = false;
        $this->load->model('Mcq_model', 'mcq');
        try { $this->mcq->ensure_schema(); } catch (Exception $e) {}
        $this->db->db_debug = $prev;
        $loaded = true;
    }

    /**
     * Verify the student is enrolled in the given batch.
     * Returns true if enrolled via sudent_batchs or primary batch_id.
     */
    private function mcq_is_enrolled($student_id, $batch_id)
    {
        return (bool)$this->has_active_batch_access((int)$student_id, (int)$batch_id);
    }

    /**
     * MCQ question image_url is stored as a site-relative path (e.g. uploads/mcq_images/x.png).
     * The web prepends base_url in JS; the Android app loads the string as a URL — must be absolute.
     */
    private function mcq_absolute_media_url($path)
    {
        $path = trim((string)$path);
        if ($path === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        if (strpos($path, '//') === 0) {
            return (is_https() ? 'https:' : 'http:') . $path;
        }
        return rtrim(base_url(), '/') . '/' . ltrim(str_replace('\\', '/', $path), '/');
    }

    private function mcq_questions_absolute_images(array $questions)
    {
        foreach ($questions as &$q) {
            if (!empty($q['image_url'])) {
                $q['image_url'] = $this->mcq_absolute_media_url($q['image_url']);
            }
        }
        unset($q);
        return $questions;
    }

    /**
     * GET tests available to the student for a batch.
     * POST: student_id, batch_id, type (1=Mock, 2=Practice, omit for both)
     *
     * Response: { status, tests: [{...test fields, attempt_status, attempt_id, secs_left?}] }
     */
    public function mcq_tests()
    {
        $data       = $_REQUEST;
        $student_id = (int)($data['student_id'] ?? 0);
        $batch_id   = (int)($data['batch_id']   ?? 0);
        $type       = isset($data['type']) && $data['type'] !== '' ? (int)$data['type'] : null;

        if (!$student_id || !$batch_id) {
            echo json_encode(array('status' => 'false', 'msg' => 'student_id and batch_id required'));
            return;
        }
        if (!$this->mcq_is_enrolled($student_id, $batch_id)) {
            echo json_encode(array('status' => 'false', 'msg' => 'Not enrolled in this batch'));
            return;
        }

        $this->mcq_load();
        $tests = $this->mcq->get_student_tests($batch_id, $type, false);

        if (!empty($tests)) {
            // Batch-load all attempts for this student in ONE query.
            $test_ids     = array_column($tests, 'id');
            $placeholders = implode(',', array_fill(0, count($test_ids), '?'));
            $binds        = array_merge([(int)$student_id], $test_ids);
            $att_rows = $this->db->query(
                "SELECT id, test_id, status, score, max_score, deadline_at,
                        correct_count, incorrect_count, submitted_at
                 FROM mcq_attempts
                 WHERE student_id = ? AND test_id IN ($placeholders)
                 ORDER BY id DESC",
                $binds
            )->result_array();

            $attempt_map = [];
            foreach ($att_rows as $row) {
                $tid = $row['test_id'];
                if (!isset($attempt_map[$tid]) || $row['status'] === 'IN_PROGRESS') {
                    $attempt_map[$tid] = $row;
                }
            }

            foreach ($tests as &$t) {
                $att = $attempt_map[$t['id']] ?? null;
                if (!$att) {
                    $t['attempt_status'] = 'NOT_STARTED';
                    $t['attempt_id']     = null;
                } else {
                    $t['attempt_status'] = $att['status'];
                    $t['attempt_id']     = (int)$att['id'];
                    if ($att['status'] === 'IN_PROGRESS') {
                        $t['secs_left'] = max(0, strtotime($att['deadline_at']) - time());
                    } elseif ($att['status'] === 'SUBMITTED') {
                        $max = (float)$att['max_score'];
                        $t['score_pct']      = $max > 0 ? round(((float)$att['score'] / $max) * 100, 2) : 0;
                        $t['submitted_at']   = $att['submitted_at'];
                    }
                }
            }
            unset($t);
        }

        echo json_encode(array('status' => 'true', 'tests' => $tests));
    }

    /**
     * Start a new attempt or resume an existing one.
     * POST: student_id, test_id
     *
     * Response: { status, attempt_id, secs_left, deadline, resumed }
     */
    public function mcq_start_test()
    {
        $data       = $_REQUEST;
        $student_id = (int)($data['student_id'] ?? 0);
        $test_id    = (int)($data['test_id']    ?? 0);

        if (!$student_id || !$test_id) {
            echo json_encode(array('status' => 'false', 'msg' => 'student_id and test_id required'));
            return;
        }

        $this->mcq_load();
        $test = $this->mcq->get_test($test_id);
        if (!$test || $test['status'] !== 'PUBLISHED') {
            echo json_encode(array('status' => 'false', 'msg' => 'Test not available'));
            return;
        }

        // Verify batch enrollment
        if (!$this->mcq_is_enrolled($student_id, (int)$test['batch_id'])) {
            echo json_encode(array('status' => 'false', 'msg' => 'Not enrolled in the batch for this test'));
            return;
        }

        // Already submitted?
        $already = $this->db->get_where('mcq_attempts',
            array('test_id' => $test_id, 'student_id' => $student_id, 'status' => 'SUBMITTED')
        )->row_array();
        if ($already) {
            echo json_encode(array(
                'status'     => 'false',
                'msg'        => 'You have already submitted this test',
                'attempt_id' => (int)$already['id'],
            ));
            return;
        }

        // Resume in-progress?
        $active = $this->mcq->get_active_attempt($test_id, $student_id);
        if ($active) {
            $secs_left = max(0, strtotime($active['deadline_at']) - time());
            if ($secs_left === 0) {
                $this->mcq->submit_attempt((int)$active['id'], $student_id, 'TIME_UP');
                echo json_encode(array('status' => 'false', 'msg' => 'Time is up. Test auto-submitted.', 'attempt_id' => (int)$active['id']));
                return;
            }
            echo json_encode(array(
                'status'     => 'true',
                'msg'        => 'Resumed',
                'attempt_id' => (int)$active['id'],
                'secs_left'  => $secs_left,
                'deadline'   => $active['deadline_at'],
                'resumed'    => true,
            ));
            return;
        }

        // New attempt
        $deadline_at = date('Y-m-d H:i:s', time() + (int)$test['duration_seconds']);
        $att_id      = $this->mcq->start_attempt($test_id, $student_id, $deadline_at);
        echo json_encode(array(
            'status'     => 'true',
            'msg'        => 'Started',
            'attempt_id' => $att_id,
            'secs_left'  => (int)$test['duration_seconds'],
            'deadline'   => $deadline_at,
            'resumed'    => false,
        ));
    }

    /**
     * Load all questions for an ongoing attempt.
     * SECURITY: correct_key is NEVER included in the response.
     * POST: student_id, attempt_id
     *
     * Response: { status, test, sections, questions, answers, secs_left }
     */
    public function mcq_exam_data()
    {
        $data       = $_REQUEST;
        $student_id = (int)($data['student_id'] ?? 0);
        $attempt_id = (int)($data['attempt_id'] ?? 0);

        if (!$student_id || !$attempt_id) {
            echo json_encode(array('status' => 'false', 'msg' => 'student_id and attempt_id required'));
            return;
        }

        $this->mcq_load();
        $attempt = $this->mcq->get_attempt($attempt_id, $student_id);
        if (!$attempt || $attempt['status'] !== 'IN_PROGRESS') {
            echo json_encode(array('status' => 'false', 'msg' => 'Attempt not found or already submitted'));
            return;
        }

        // Auto-submit if past deadline
        if (time() > strtotime($attempt['deadline_at'])) {
            $this->mcq->submit_attempt($attempt_id, $student_id, 'TIME_UP');
            echo json_encode(array('status' => 'false', 'msg' => 'Time is up. Test auto-submitted.', 'attempt_id' => $attempt_id));
            return;
        }

        $test      = $this->mcq->get_test($attempt['test_id']);
        $questions = $this->mcq_questions_absolute_images($this->mcq->get_questions($attempt['test_id']));
        $sections  = $this->mcq->get_sections($attempt['test_id']);
        $answers   = array();
        foreach ($this->mcq->get_answers($attempt_id) as $a) {
            $answers[$a['question_id']] = array(
                'selected_key'         => $a['selected_key'],
                'is_bookmarked'        => (bool)$a['is_bookmarked'],
                'is_marked_for_review' => (bool)$a['is_marked_for_review'],
            );
        }

        // SECURITY: strip correct_key so answer cannot be derived client-side
        $clean_q = array_map(function($q) {
            unset($q['correct_key']);
            return $q;
        }, $questions);

        $secs_left = max(0, strtotime($attempt['deadline_at']) - time());

        echo json_encode(array(
            'status'    => 'true',
            'test'      => array(
                'id'             => $test['id'],
                'title'          => $test['title'],
                'instructions'   => $test['instructions'],
                'duration'       => $test['duration_seconds'],
                'negative_marks' => $test['negative_marks'],
                'shuffle_questions' => (bool)$test['shuffle_questions'],
                'shuffle_options'   => (bool)$test['shuffle_options'],
            ),
            'sections'  => $sections,
            'questions' => $clean_q,
            'answers'   => $answers,
            'secs_left' => $secs_left,
        ));
    }

    /**
     * Save (or clear) a student's answer for one question.
     * POST: student_id, attempt_id, question_id, selected_key (A/B/C/D or '' to clear)
     */
    public function mcq_save_answer()
    {
        $data        = $_REQUEST;
        $student_id  = (int)($data['student_id']  ?? 0);
        $attempt_id  = (int)($data['attempt_id']  ?? 0);
        $question_id = (int)($data['question_id'] ?? 0);
        $key_raw     = isset($data['selected_key']) ? strtoupper(trim($data['selected_key'])) : '';

        if (!$student_id || !$attempt_id || !$question_id) {
            echo json_encode(array('status' => 'false', 'msg' => 'student_id, attempt_id and question_id required'));
            return;
        }

        $this->mcq_load();
        $attempt = $this->mcq->get_attempt($attempt_id, $student_id);
        if (!$attempt || $attempt['status'] !== 'IN_PROGRESS') {
            echo json_encode(array('status' => 'false', 'msg' => 'Invalid attempt'));
            return;
        }
        if (time() > strtotime($attempt['deadline_at'])) {
            $this->mcq->submit_attempt($attempt_id, $student_id, 'TIME_UP');
            echo json_encode(array('status' => 'false', 'msg' => 'Time is up. Test auto-submitted.'));
            return;
        }

        // Validate the selected key — only A/B/C/D accepted (or empty to clear)
        $key = in_array($key_raw, array('A','B','C','D'), true) ? $key_raw : null;
        $this->mcq->upsert_answer($attempt_id, $question_id, $key);
        echo json_encode(array('status' => 'true', 'msg' => 'Answer saved'));
    }

    /**
     * Toggle bookmark or "mark for review" flag on a question.
     * POST: student_id, attempt_id, question_id, flag_type ('bookmark' | 'review')
     *
     * Response: { status, bookmarked } or { status, marked_review }
     */
    public function mcq_toggle_flag()
    {
        $data        = $_REQUEST;
        $student_id  = (int)($data['student_id']  ?? 0);
        $attempt_id  = (int)($data['attempt_id']  ?? 0);
        $question_id = (int)($data['question_id'] ?? 0);
        $flag_type   = isset($data['flag_type']) ? trim($data['flag_type']) : 'bookmark';

        if (!$student_id || !$attempt_id || !$question_id) {
            echo json_encode(array('status' => 'false', 'msg' => 'student_id, attempt_id and question_id required'));
            return;
        }

        $this->mcq_load();
        $attempt = $this->mcq->get_attempt($attempt_id, $student_id);
        if (!$attempt || $attempt['status'] !== 'IN_PROGRESS') {
            echo json_encode(array('status' => 'false', 'msg' => 'Invalid attempt'));
            return;
        }

        $ans = $this->db->get_where('mcq_answers',
            array('attempt_id' => $attempt_id, 'question_id' => $question_id)
        )->row_array();

        if ($flag_type === 'review') {
            $new = $ans ? !((bool)$ans['is_marked_for_review']) : true;
            $this->mcq->upsert_answer($attempt_id, $question_id, null, null, $new);
            echo json_encode(array('status' => 'true', 'marked_review' => $new));
        } else {
            $new = $ans ? !((bool)$ans['is_bookmarked']) : true;
            $this->mcq->upsert_answer($attempt_id, $question_id, null, $new, null);
            echo json_encode(array('status' => 'true', 'bookmarked' => $new));
        }
    }

    /**
     * Log an anti-cheat violation. Auto-submits on 3rd+ violation.
     * Mobile-specific types: APP_BACKGROUND (screen lock / home press)
     * POST: student_id, attempt_id, type (TAB_SWITCH|WINDOW_BLUR|BACK_PRESS|APP_BACKGROUND|FULLSCREEN_EXIT)
     *
     * Response: { status, auto_submitted, violation_count }
     */
    public function mcq_log_violation()
    {
        $data       = $_REQUEST;
        $student_id = (int)($data['student_id'] ?? 0);
        $attempt_id = (int)($data['attempt_id'] ?? 0);
        $type       = strtoupper(trim($data['type'] ?? ''));

        if (!$student_id || !$attempt_id || !$type) {
            echo json_encode(array('status' => 'false', 'msg' => 'student_id, attempt_id and type required'));
            return;
        }

        $this->mcq_load();
        $attempt = $this->mcq->get_attempt($attempt_id, $student_id);
        if (!$attempt || $attempt['status'] !== 'IN_PROGRESS') {
            echo json_encode(array('status' => 'false', 'msg' => 'Invalid attempt'));
            return;
        }

        $this->mcq->log_violation($attempt_id, $type);

        // Reload to get updated count
        $fresh     = $this->mcq->get_attempt($attempt_id, $student_id);
        $new_count = (int)$fresh['violation_count'];

        if ($new_count >= 3) {
            $this->mcq->submit_attempt($attempt_id, $student_id, $type);
            echo json_encode(array(
                'status'        => 'true',
                'auto_submitted'=> true,
                'violation_count'=> $new_count,
                'msg'           => 'Auto-submitted due to repeated violations',
            ));
            return;
        }

        echo json_encode(array(
            'status'         => 'true',
            'auto_submitted' => false,
            'violation_count'=> $new_count,
        ));
    }

    /**
     * Submit a test attempt (manual or forced).
     * POST: student_id, attempt_id, reason (optional, default MANUAL)
     *
     * Response: { status, msg, result:{score, max_score, correct_count, ...} }
     */
    public function mcq_submit_test()
    {
        $data       = $_REQUEST;
        $student_id = (int)($data['student_id'] ?? 0);
        $attempt_id = (int)($data['attempt_id'] ?? 0);
        $reason     = !empty($data['reason']) ? strtoupper(trim($data['reason'])) : 'MANUAL';

        if (!$student_id || !$attempt_id) {
            echo json_encode(array('status' => 'false', 'msg' => 'student_id and attempt_id required'));
            return;
        }

        $this->mcq_load();
        $attempt = $this->mcq->get_attempt($attempt_id, $student_id);
        if (!$attempt) {
            echo json_encode(array('status' => 'false', 'msg' => 'Attempt not found'));
            return;
        }
        if ($attempt['status'] === 'SUBMITTED') {
            echo json_encode(array('status' => 'true', 'msg' => 'Already submitted', 'attempt_id' => $attempt_id));
            return;
        }

        $result = $this->mcq->submit_attempt($attempt_id, $student_id, $reason);
        if (!$result) {
            echo json_encode(array('status' => 'false', 'msg' => 'Could not submit test'));
            return;
        }

        $pct = $result['max_score'] > 0
            ? round(($result['score'] / $result['max_score']) * 100, 2)
            : 0;

        echo json_encode(array(
            'status'     => 'true',
            'msg'        => 'Test submitted successfully',
            'attempt_id' => $attempt_id,
            'score'      => $result['score'],
            'max_score'  => $result['max_score'],
            'percentage' => $pct,
            'correct_count'    => $result['correct_count'],
            'incorrect_count'  => $result['incorrect_count'],
            'unanswered_count' => $result['unanswered_count'],
            'time_taken_secs'  => $result['time_taken_secs'],
        ));
    }

    /**
     * Get detailed result for a submitted attempt (full review with correct answers).
     * POST: student_id, attempt_id
     *
     * Response: { status, attempt, test, percentage, q_review:[...] }
     */
    public function mcq_result()
    {
        $data       = $_REQUEST;
        $student_id = (int)($data['student_id'] ?? 0);
        $attempt_id = (int)($data['attempt_id'] ?? 0);

        if (!$student_id || !$attempt_id) {
            echo json_encode(array('status' => 'false', 'msg' => 'student_id and attempt_id required'));
            return;
        }

        $this->mcq_load();
        $attempt = $this->mcq->get_attempt($attempt_id, $student_id);
        if (!$attempt || $attempt['status'] !== 'SUBMITTED') {
            echo json_encode(array('status' => 'false', 'msg' => 'Result not available'));
            return;
        }

        $test      = $this->mcq->get_test($attempt['test_id']);
        $questions = $this->mcq->get_questions($attempt['test_id']);
        $answers   = array();
        foreach ($this->mcq->get_answers($attempt_id) as $a) {
            $answers[$a['question_id']] = $a;
        }

        $q_review = array_map(function($q) use ($answers) {
            $a = isset($answers[$q['id']]) ? $answers[$q['id']] : null;
            return array(
                'id'           => $q['id'],
                'question'     => $q['question_text'],
                'image_url'    => $this->mcq_absolute_media_url(isset($q['image_url']) ? $q['image_url'] : ''),
                'options'      => array(
                    'A' => $q['option_a'],
                    'B' => $q['option_b'],
                    'C' => $q['option_c'],
                    'D' => $q['option_d'],
                ),
                'correct_key'  => $q['correct_key'],        // revealed only after submission
                'selected_key' => $a ? $a['selected_key'] : null,
                'is_correct'   => $a && $a['selected_key'] === $q['correct_key'],
                'is_bookmarked'=> $a ? (bool)$a['is_bookmarked'] : false,
                'section_name' => isset($q['section_name']) ? $q['section_name'] : '',
                'marks'        => $q['marks'],
                'negative_marks' => $q['negative_marks'],
            );
        }, $questions);

        $pct = $attempt['max_score'] > 0
            ? round(($attempt['score'] / $attempt['max_score']) * 100, 2)
            : 0;

        echo json_encode(array(
            'status'     => 'true',
            'attempt'    => $attempt,
            'test'       => $test,
            'percentage' => $pct,
            'q_review'   => $q_review,
        ));
    }

    /**
     * Get test leaderboard for a specific test (top 10 + student's own rank).
     * POST: student_id, test_id
     *
     * Response: { status, leaders:[{rank,student_id,name,score,pct,time}], my_rank }
     */
    public function mcq_leaderboard()
    {
        $data       = $_REQUEST;
        $student_id = (int)($data['student_id'] ?? 0);
        $test_id    = (int)($data['test_id']    ?? 0);

        if (!$student_id || !$test_id) {
            echo json_encode(array('status' => 'false', 'msg' => 'student_id and test_id required'));
            return;
        }

        $this->mcq_load();
        $test = $this->mcq->get_test($test_id);
        if (!$test) {
            echo json_encode(array('status' => 'false', 'msg' => 'Test not found'));
            return;
        }

        $prev = $this->db->db_debug; $this->db->db_debug = false;
        $rows = $this->db->query(
            "SELECT a.student_id, s.name AS student_name, a.score, a.max_score,
                    ROUND((a.score/NULLIF(a.max_score,0))*100,2) AS pct,
                    a.correct_count, a.time_taken_secs
             FROM mcq_attempts a
             JOIN students s ON s.id = a.student_id
             WHERE a.test_id = ? AND a.status = 'SUBMITTED'
             ORDER BY a.score DESC, a.time_taken_secs ASC
             LIMIT 10",
            array($test_id)
        );
        $this->db->db_debug = $prev;
        $leaders = $rows ? $rows->result_array() : array();

        $rank_list = array();
        $my_rank   = null;
        foreach ($leaders as $i => $r) {
            $entry = array(
                'rank'          => $i + 1,
                'student_id'    => (int)$r['student_id'],
                'name'          => $r['student_name'],
                'score'         => $r['score'],
                'percentage'    => (float)$r['pct'],
                'correct_count' => $r['correct_count'],
                'time_taken_secs' => $r['time_taken_secs'],
                'is_you'        => (int)$r['student_id'] === $student_id,
            );
            $rank_list[] = $entry;
            if ((int)$r['student_id'] === $student_id) {
                $my_rank = $i + 1;
            }
        }

        // If student is outside top-10, fetch their own rank
        if ($my_rank === null) {
            $prev = $this->db->db_debug; $this->db->db_debug = false;
            $own  = $this->db->query(
                "SELECT a.score, a.time_taken_secs FROM mcq_attempts a
                 WHERE a.test_id = ? AND a.student_id = ? AND a.status = 'SUBMITTED'
                 LIMIT 1",
                array($test_id, $student_id)
            );
            $this->db->db_debug = $prev;
            if ($own && $own->num_rows() > 0) {
                $os = $own->row_array();
                $rq = $this->db->query(
                    "SELECT COUNT(*)+1 AS rnk FROM mcq_attempts a
                     WHERE a.test_id = ? AND a.status = 'SUBMITTED'
                     AND (a.score > ? OR (a.score = ? AND a.time_taken_secs < ?))",
                    array($test_id, $os['score'], $os['score'], $os['time_taken_secs'])
                );
                $my_rank = $rq ? (int)$rq->row_array()['rnk'] : null;
            }
        }

        echo json_encode(array(
            'status'  => 'true',
            'leaders' => $rank_list,
            'my_rank' => $my_rank,
        ));
    }

    // -----------------------------------------------------------------------
    // Daily attendance helpers
    // -----------------------------------------------------------------------

    /**
     * Insert today's attendance rows for the given student + batch IDs.
     * The UNIQUE KEY prevents duplicates — safe to call on every app open.
     */
    private function nex_record_daily_attendance($student_id, $batch_ids = array(), $source = 'app')
    {
        $student_id = (int)$student_id;
        if ($student_id <= 0) {
            return;
        }
        $today = date('Y-m-d');
        if (empty($batch_ids)) {
            @$this->db->query(
                "INSERT IGNORE INTO student_daily_attendance (student_id, batch_id, attended_date, source) VALUES (?,0,?,?)",
                array($student_id, $today, $source)
            );
            return;
        }
        foreach ($batch_ids as $bid) {
            $bid = (int)$bid;
            if ($bid <= 0) { continue; }
            @$this->db->query(
                "INSERT IGNORE INTO student_daily_attendance (student_id, batch_id, attended_date, source) VALUES (?,?,?,?)",
                array($student_id, $bid, $today, $source)
            );
        }
    }

    /**
     * Explicit app-open attendance endpoint.
     * POST: student_id, batch_id (comma-separated or single), source (optional, default 'app')
     */
    public function mark_attendance()
    {
        $data = $_REQUEST;
        $student_id = isset($data['student_id']) ? (int)$data['student_id'] : 0;
        if ($student_id <= 0) {
            echo json_encode(array('status' => 'false', 'msg' => 'student_id required'));
            return;
        }
        $source = isset($data['source']) ? trim($data['source']) : 'app';
        $source = in_array($source, array('app', 'web'), true) ? $source : 'app';

        $batch_ids = array();
        if (!empty($data['batch_id'])) {
            $parts = preg_split('/[^0-9]+/', trim((string)$data['batch_id']));
            foreach ($parts as $p) {
                if ($p !== '') { $batch_ids[] = (int)$p; }
            }
        }
        $this->nex_record_daily_attendance($student_id, $batch_ids, $source);
        echo json_encode(array('status' => 'true', 'msg' => 'attendance recorded'));
    }

    /**
     * Lightweight single-request background sync manifest (`POST api/android/home/app_sync_state`).
     * Replaces 5-6 redundant startup/resume calls with one fast (<5 ms) delta check.
     */
    /**
     * Issue a signed LiveKit student join token for an active batch live class.
     * Protected by Home::__construct() -> enforce_student_access() (student_id + token + active batch_id).
     * POST: student_id, batch_id, token
     */
    public function livekit_join_token()
    {
        $data = $_REQUEST;
        $student_id = isset($data['student_id']) ? (int)$data['student_id'] : 0;
        $batch_id   = isset($data['batch_id']) ? (int)$data['batch_id'] : 0;
        if ($student_id <= 0 || $batch_id <= 0) {
            echo json_encode(array('status' => 'false', 'msg' => 'student_id and batch_id are required.'));
            return;
        }
        if (!$this->has_active_batch_access($student_id, $batch_id)) {
            echo json_encode(array('status' => 'false', 'code' => 'NOT_ENROLLED', 'msg' => 'Course access removed or expired.'));
            return;
        }

        $this->load->helper('livekit');
        $cfg = nexedu_livekit_get_config($this);
        if ($cfg['effectiveProvider'] !== 'livekit') {
            echo json_encode(array(
                'status'       => 'false',
                'code'         => 'LIVEKIT_DISABLED',
                'liveProvider' => 'jitsi',
                'msg'          => 'LiveKit is not enabled for this institute.',
            ));
            return;
        }

        $this->load->helper('live_class');
        $activeRow = nexedu_live_active_history_row($this, $batch_id);
        if (empty($activeRow)) {
            echo json_encode(array('status' => 'false', 'code' => 'NO_ACTIVE_CLASS', 'msg' => 'No live class is active right now.'));
            return;
        }

        $studentRow = $this->db_model->select_data('id,name,enrollment_id', 'students use index (id)', array('id' => $student_id), 1);
        $studentName = !empty($studentRow[0]['name']) ? trim((string)$studentRow[0]['name']) : ('Student ' . $student_id);

        $js = $this->db_model->select_data('meeting_number', 'jetsi_setting', array('batch' => (string)$batch_id), 1, array('id', 'desc'));
        $meetingNum = !empty($js[0]['meeting_number']) ? trim((string)$js[0]['meeting_number']) : '';
        $roomName = nexedu_livekit_room_name($batch_id, $meetingNum);
        $canPublish = !empty($activeRow['students_camera_allowed']);

        $jwt = nexedu_livekit_create_token($cfg['apiKey'], $cfg['apiSecret'], array(
            'identity'          => 'student_' . $student_id,
            'name'              => $studentName,
            'room'              => $roomName,
            'canPublish'        => true,
            'canPublishSources' => array('microphone'),
            'canSubscribe'      => true,
            'canPublishData'    => true,
            'ttlSeconds'        => 7200,
        ));

        if ($jwt === '') {
            echo json_encode(array('status' => 'false', 'code' => 'TOKEN_ERROR', 'msg' => 'Could not generate LiveKit join token.'));
            return;
        }

        echo json_encode(array(
            'status'       => 'true',
            'liveProvider' => 'livekit',
            'wsUrl'        => $cfg['wsUrl'],
            'roomName'     => $roomName,
            'token'        => $jwt,
            'canPublish'   => $canPublish,
            'studentName'  => $studentName,
        ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function app_sync_state()
    {
        $data = $_REQUEST;
        $student_id = isset($data['student_id']) ? (int) $data['student_id'] : 0;
        $batch_id   = isset($data['batch_id']) ? (int) $data['batch_id'] : 0;
        $token      = isset($data['token']) ? trim((string) $data['token']) : '';

        if ($student_id <= 0) {
            echo json_encode(array(
                'status'       => 'false',
                'sessionValid' => false,
                'forceLogout'  => true,
                'msg'          => 'Authentication required.',
            ), JSON_UNESCAPED_SLASHES);
            return;
        }

        $studentRows = $this->db_model->select_data(
            'id,admin_id,name,status,login_status,token,token_hash',
            'students use index (id)',
            array('id' => $student_id),
            1
        );
        if (empty($studentRows)) {
            echo json_encode(array(
                'status'       => 'false',
                'sessionValid' => false,
                'forceLogout'  => true,
                'msg'          => $this->lang->line('ltr_logout') ?: 'Please login again.',
            ), JSON_UNESCAPED_SLASHES);
            return;
        }

        $student = $studentRows[0];
        if ((string) $student['status'] !== '1') {
            $this->force_logout_student_session($student_id);
            echo json_encode(array(
                'status'       => 'false',
                'sessionValid' => false,
                'forceLogout'  => true,
                'msg'          => 'ID suspended by admin. Please contact support.',
            ), JSON_UNESCAPED_SLASHES);
            return;
        }
        if ((int) $student['login_status'] !== 1) {
            echo json_encode(array(
                'status'       => 'false',
                'sessionValid' => false,
                'forceLogout'  => true,
                'msg'          => $this->lang->line('ltr_logout') ?: 'Session expired. Please login again.',
            ), JSON_UNESCAPED_SLASHES);
            return;
        }

        if ($token !== '') {
            $tokenHash = isset($student['token_hash']) ? (string) $student['token_hash'] : '';
            $legacyTok = isset($student['token']) ? (string) $student['token'] : '';
            $validTok  = (isset($this->Device_model) && method_exists($this->Device_model, 'validate_student_token'))
                ? $this->Device_model->validate_student_token($student_id, $token, 0, $tokenHash, $legacyTok)
                : ($tokenHash !== '' ? hash_equals($tokenHash, hash('sha256', $token)) : ($legacyTok === '' || hash_equals($legacyTok, $token)));
            if (!$validTok) {
                echo json_encode(array(
                    'status'       => 'false',
                    'sessionValid' => false,
                    'forceLogout'  => true,
                    'msg'          => $this->lang->line('ltr_logout') ?: 'Logged in on another device.',
                ), JSON_UNESCAPED_SLASHES);
                return;
            }
        }

        // Reconcile any offline play events queued by Desktop/Mobile while disconnected
        $syncedOfflineViewsCount = 0;
        if (!empty($data['offline_views'])) {
            $offEvents = json_decode((string) $data['offline_views'], true);
            if (is_array($offEvents) && !empty($offEvents)) {
                $this->load->library('VideoViewRestrictionService', null, 'video_views');
                $syncedOfflineViewsCount = $this->video_views->record_offline_views($student_id, $offEvents);
            }
        }

        $admin_id = (int) $student['admin_id'];
        $activeBatches = method_exists($this, 'get_active_enrolled_batches')
            ? $this->get_active_enrolled_batches($student_id)
            : array();

        $enrolledPayload = array();
        $batchIdList = array();
        foreach ($activeBatches as $b) {
            $bid = (int) $b['id'];
            if ($bid <= 0) continue;
            $batchIdList[] = (string) $bid;
            $img = !empty($b['batch_image']) ? base_url('uploads/batch_image/' . $b['batch_image']) : '';
            $enrolledPayload[] = array(
                'id'                  => (string) $bid,
                'batchName'           => (string) (isset($b['batch_name']) ? $b['batch_name'] : ''),
                'courseName'          => '',
                'batchImage'          => $img,
                'description'         => isset($b['description']) ? (string) $b['description'] : '',
                'startDate'           => isset($b['start_date']) ? (string) $b['start_date'] : '',
                'batchType'           => isset($b['batch_type']) ? (string) $b['batch_type'] : '1',
                'batchPrice'          => isset($b['batch_price']) ? (string) $b['batch_price'] : '0',
                'batchOfferPrice'     => isset($b['batch_offer_price']) ? (string) $b['batch_offer_price'] : '0',
                'currencyDecimalCode' => '₹',
            );
        }

        if ($batch_id <= 0 && !empty($batchIdList)) {
            $batch_id = (int) $batchIdList[0];
        } elseif ($batch_id > 0 && !empty($batchIdList) && !in_array((string) $batch_id, $batchIdList, true)) {
            $batch_id = (int) $batchIdList[0];
        }

        // Fast active live classes check across ALL enrolled batches
        $livePayload = array();
        if (!empty($batchIdList) && $this->db->table_exists('live_class_history')) {
            $intBatches = array_map('intval', $batchIdList);
            $ph = implode(',', array_fill(0, count($intBatches), '?'));
            $liveRows = $this->db->query(
                "SELECT h.id, h.batch_id, h.subject_id, h.chapter_id, u.name AS teacher_name, b.batch_name, s.subject_name, c.chapter_name
                   FROM live_class_history h
              LEFT JOIN users u ON u.id = h.uid
              LEFT JOIN batches b ON b.id = h.batch_id
              LEFT JOIN subjects s ON s.id = h.subject_id
              LEFT JOIN chapters c ON c.id = h.chapter_id
                  WHERE h.batch_id IN ($ph) AND h.type_class = 2
                    AND (h.end_time IS NULL OR h.end_time = '' OR h.end_time = '00:00:00' OR h.end_time = '0000-00-00 00:00:00')
               ORDER BY h.id DESC",
                $intBatches
            )->result_array();
            $seenLiveBatches = array();
            foreach ($liveRows as $lr) {
                $lbid = (string) (int) $lr['batch_id'];
                if ($lbid === '0' || isset($seenLiveBatches[$lbid])) {
                    continue;
                }
                $seenLiveBatches[$lbid] = true;
                $js = $this->db_model->select_data('meeting_number,password', 'jetsi_setting', array('batch' => $lbid), 1, array('id', 'desc'));
                $meetingNum = !empty($js[0]['meeting_number']) ? trim((string) $js[0]['meeting_number']) : '';
                $meetingPwd = !empty($js[0]['password']) ? (string) $js[0]['password'] : '';
                if ($meetingNum === '') {
                    $bName = !empty($lr['batch_name']) ? $lr['batch_name'] : ('batch' . $lbid);
                    $meetingNum = preg_replace('/[^a-zA-Z0-9]/', '', $bName) . $lbid;
                }
                $this->load->helper('livekit');
                $lkCfg = nexedu_livekit_get_config($this);
                $liveItem = array(
                    'id'             => (string) $lr['id'],
                    'batch_id'       => $lbid,
                    'batchName'      => (string) ($lr['batch_name'] ?? ('Batch ' . $lbid)),
                    'name'           => (string) ($lr['teacher_name'] ?? 'Teacher'),
                    'subjectName'    => (string) ($lr['subject_name'] ?? 'Live Class'),
                    'chapterName'    => (string) ($lr['chapter_name'] ?? 'Session Active'),
                    'meetingNumber'  => $meetingNum,
                    'meeting_number' => $meetingNum,
                    'password'       => $meetingPwd,
                    'liveProvider'   => $lkCfg['effectiveProvider'],
                );
                if ($lkCfg['effectiveProvider'] === 'livekit') {
                    $liveItem['livekitWsUrl'] = $lkCfg['wsUrl'];
                    $liveItem['livekitRoom']  = nexedu_livekit_room_name($lbid, $meetingNum);
                }
                $livePayload[] = $liveItem;
            }
        }

        // Fast lightweight content version stamps for the active batch
        $vStamp = array('max_id' => 0, 'cnt' => 0);
        $nStamp = array('max_id' => 0, 'cnt' => 0);
        $bStamp = array('max_id' => 0, 'cnt' => 0);
        $hStamp = array('max_id' => 0, 'cnt' => 0);

        if ($batch_id > 0) {
            $bStr   = (string) $batch_id;
            $bEsc   = $this->db->escape($bStr);
            $bLike1 = $this->db->escape('%"' . $bStr . '"%');
            $bLike2 = $this->db->escape('%[' . $bStr . ',%');
            $bLike3 = $this->db->escape('%,' . $bStr . ',%');
            $bLike4 = $this->db->escape('%,' . $bStr . ']%');
            $bLike5 = $this->db->escape('%[' . $bStr . ']%');

            $batchExpr = function ($col) use ($batch_id, $bEsc, $bLike1, $bLike2, $bLike3, $bLike4, $bLike5) {
                return "($col = $bEsc OR $col LIKE $bLike1 OR $col LIKE $bLike2 OR $col LIKE $bLike3 OR $col LIKE $bLike4 OR $col LIKE $bLike5 OR FIND_IN_SET(" . (int) $batch_id . ", $col) > 0)";
            };

            $vStamp = $this->db->query(
                "SELECT COALESCE(MAX(id),0) AS max_id, COUNT(*) AS cnt FROM video_lectures WHERE admin_id = ? AND status = 1 AND " . $batchExpr('batch'),
                array($admin_id)
            )->row_array() ?: $vStamp;

            $nStamp = $this->db->query(
                "SELECT COALESCE(MAX(id),0) AS max_id, COUNT(*) AS cnt FROM notes_pdf WHERE admin_id = ? AND status = 1 AND " . $batchExpr('batch'),
                array($admin_id)
            )->row_array() ?: $nStamp;

            $bStamp = $this->db->query(
                "SELECT COALESCE(MAX(id),0) AS max_id, COUNT(*) AS cnt FROM book_pdf WHERE admin_id = ? AND status = 1 AND " . $batchExpr('batch'),
                array($admin_id)
            )->row_array() ?: $bStamp;

            if ($this->db->table_exists('homeworks')) {
                $hwStatusSql = $this->db->field_exists('status', 'homeworks') ? ' AND status = 1' : '';
                $hStamp = $this->db->query(
                    "SELECT COALESCE(MAX(id),0) AS max_id, COUNT(*) AS cnt FROM homeworks WHERE admin_id = ?{$hwStatusSql} AND " . $batchExpr('batch_id'),
                    array($admin_id)
                )->row_array() ?: $hStamp;
            }
        }

        echo json_encode(array(
            'status'            => 'true',
            'sessionValid'      => true,
            'forceLogout'       => false,
            'activeBatchId'     => $batch_id > 0 ? (string) $batch_id : '',
            'enrolledBatches'   => $enrolledPayload,
            'activeLiveClasses' => $livePayload,
            'versionStamp'      => array(
                'batchesHash'   => substr(sha1(implode(',', $batchIdList)), 0, 16),
                'videoMaxId'    => (int) $vStamp['max_id'],
                'videoCount'    => (int) $vStamp['cnt'],
                'notesMaxId'    => (int) $nStamp['max_id'],
                'notesCount'    => (int) $nStamp['cnt'],
                'booksMaxId'    => (int) $bStamp['max_id'],
                'booksCount'    => (int) $bStamp['cnt'],
                'homeworkMaxId' => (int) $hStamp['max_id'],
                'homeworkCount' => (int) $hStamp['cnt'],
            ),
            'syncedOfflineViews' => isset($syncedOfflineViewsCount) ? (int) $syncedOfflineViewsCount : 0,
            'serverTime'         => time(),
        ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Structured Batch -> Subject -> Topic (Chapter) Homework endpoint for Android app.
     * POST: student_id, batch_id, admin_id (optional), subject_id, chapter_id (optional)
     */
    public function homework_list()
    {
        $data = $_REQUEST;
        $student_id = isset($data['student_id']) ? (int) $data['student_id'] : 0;
        $batch_id   = isset($data['batch_id']) ? (int) $data['batch_id'] : 0;
        $subject_id = isset($data['subject_id']) ? (int) $data['subject_id'] : 0;
        $chapter_id = isset($data['chapter_id']) ? trim((string) $data['chapter_id']) : '';

        if ($student_id <= 0 || $batch_id <= 0) {
            echo json_encode(array('status' => 'false', 'msg' => 'Missing student or batch parameter.'), JSON_UNESCAPED_SLASHES);
            return;
        }

        if (!$this->has_active_batch_access($student_id, $batch_id)) {
            echo json_encode(array('status' => 'false', 'msg' => 'Batch access is not active.'), JSON_UNESCAPED_SLASHES);
            return;
        }

        $stRow = $this->db->select('admin_id')->get_where('students', array('id' => $student_id, 'status' => 1), 1)->row_array();
        if (!$stRow) {
            echo json_encode(array('status' => 'false', 'msg' => 'Student account unavailable.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $admin_id = (int) $stRow['admin_id'];

        $hasTitle  = $this->db->field_exists('title', 'homeworks');
        $hasTopic  = $this->db->field_exists('topic', 'homeworks');
        $hasFile   = $this->db->field_exists('file_name', 'homeworks');
        $hasStatus = $this->db->field_exists('status', 'homeworks');

        $cols = "h.id, h.teacher_id, h.date, h.subject_id, h.batch_id, h.description, h.added_at, "
            . ($hasTitle ? "h.title, " : "'' AS title, ")
            . ($hasTopic ? "h.topic, c.chapter_name, " : "'' AS topic, '' AS chapter_name, ")
            . ($hasFile ? "h.file_name, " : "NULL AS file_name, ")
            . "s.subject_name, u.name AS teacher_name";

        $this->db->select($cols, false)
            ->from('homeworks h')
            ->join('subjects s', 's.id = h.subject_id', 'left')
            ->join('users u', 'u.id = h.teacher_id', 'left');
        if ($hasTopic) {
            $this->db->join('chapters c', 'c.id = h.topic', 'left');
        }
        $this->db->where('h.admin_id', $admin_id);
        if ($subject_id > 0) {
            $this->db->where('h.subject_id', $subject_id);
        }
        if ($hasStatus) {
            $this->db->where('h.status', 1);
        }
        $rows = $this->db->order_by('h.id', 'DESC')->get()->result_array();

        $parseBatches = function ($raw) {
            $out = array();
            $s = trim((string) $raw);
            if ($s === '') return $out;
            $dec = json_decode($s, true);
            if (is_array($dec)) {
                foreach ($dec as $v) {
                    $n = (int) trim((string) $v, " \t\n\r\0\x0B\"[]");
                    if ($n > 0) $out[] = (string) $n;
                }
            } else {
                foreach (explode(',', $s) as $p) {
                    $n = (int) trim($p, " \t\n\r\0\x0B\"[]");
                    if ($n > 0) $out[] = (string) $n;
                }
            }
            return $out;
        };

        $matched = array();
        foreach ($rows as $r) {
            if (in_array((string) $batch_id, $parseBatches($r['batch_id']), true)) {
                $matched[] = $r;
            }
        }

        // Mode 1: Subject selected, no chapter selected -> return chapters with homework counts
        if ($subject_id > 0 && $chapter_id === '') {
            $chapters = $this->db->select('id, chapter_name')
                ->from('chapters')
                ->where(array('subject_id' => $subject_id, 'status' => 1))
                ->order_by('chapter_name', 'ASC')
                ->get()->result_array();

            $counts = array();
            $generalCnt = 0;
            foreach ($matched as $hw) {
                $tid = trim((string) $hw['topic']);
                if ($tid === '' || $tid === '0') {
                    $generalCnt++;
                } else {
                    $counts[$tid] = isset($counts[$tid]) ? ($counts[$tid] + 1) : 1;
                }
            }

            $chapterList = array();
            foreach ($chapters as $ch) {
                $cid = (string) $ch['id'];
                $chapterList[] = array(
                    'id'            => $cid,
                    'chapterName'   => (string) $ch['chapter_name'],
                    'homeworkCount' => isset($counts[$cid]) ? (int) $counts[$cid] : 0,
                );
            }
            if ($generalCnt > 0) {
                $chapterList[] = array(
                    'id'            => 'general',
                    'chapterName'   => 'General Homework',
                    'homeworkCount' => $generalCnt,
                );
            }

            echo json_encode(array(
                'status'   => 'true',
                'chapters' => $chapterList,
            ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return;
        }

        // Mode 2: Return Homework items (filtered by chapter_id if supplied)
        $this->load->library('GoogleDriveCredentialManager', null, 'gdrive');
        $hwToken = '';
        $homeworks = array();
        foreach ($matched as $r) {
            $tid = trim((string) $r['topic']);
            if ($chapter_id !== '') {
                if ($chapter_id === 'general') {
                    if ($tid !== '' && $tid !== '0') continue;
                } else {
                    if ($tid !== $chapter_id) continue;
                }
            }

            $title = trim((string) $r['title']);
            if ($title === '') {
                $title = (!empty($r['subject_name']) ? $r['subject_name'] : 'Homework') . ' — ' . date('d M Y', strtotime($r['date']));
            }

            $fname = !empty($r['file_name']) ? (string) $r['file_name'] : '';
            $ext   = $fname !== '' ? strtolower(pathinfo($fname, PATHINFO_EXTENSION)) : '';
            $attUrl = $fname !== ''
                ? base_url('homework/file/' . (int) $r['id'] . '?student_id=' . $student_id . '&batch_id=' . $batch_id)
                : '';

            $hwEncPayload = array();
            if ($fname !== '' && strpos($fname, 'gdrive_enc:') === 0) {
                try {
                    if ($hwToken === '') {
                        $hwToken = $this->gdrive->getValidAccessToken($admin_id);
                    }
                    $spec = $this->gdrive->getDirectEncryptedMaterialSpec($admin_id, $fname, 'homework', (int) $r['id'], $hwToken);
                    $attUrl = $spec['stream_url'];
                    $ext = (!empty($spec['orig_mime']) && strpos($spec['orig_mime'], 'pdf') !== false) ? 'pdf' : $ext;
                    $hwEncPayload = array(
                        'streamUrl'     => $spec['stream_url'],
                        'streamHeaders' => $spec['stream_headers'],
                        'encrypted'     => true,
                        'decKey'        => $spec['dec_key'],
                        'decIv'         => $spec['dec_iv'],
                        'mimeType'      => $spec['orig_mime'],
                    );
                } catch (Exception $e) {
                    log_message('error', 'Home::homework_list direct spec error: ' . $e->getMessage());
                }
            }

            $homeworks[] = array_merge(array(
                'id'             => (string) $r['id'],
                'materialType'   => 'homework',
                'title'          => $title,
                'description'    => (string) $r['description'],
                'date'           => (string) $r['date'],
                'dateFormatted'  => !empty($r['date']) ? date('d M Y', strtotime($r['date'])) : '',
                'subjectId'      => (string) $r['subject_id'],
                'subjectName'    => !empty($r['subject_name']) ? (string) $r['subject_name'] : '',
                'chapterId'      => $tid !== '' ? $tid : 'general',
                'chapterName'    => !empty($r['chapter_name']) ? (string) $r['chapter_name'] : 'General',
                'teacherName'    => !empty($r['teacher_name']) ? (string) $r['teacher_name'] : 'Faculty',
                'hasAttachment'  => $fname !== '',
                'attachmentName' => $fname,
                'attachmentUrl'  => $attUrl,
                'attachmentType' => $ext,
                'addedAt'        => (string) $r['added_at'],
            ), $hwEncPayload);
        }

        echo json_encode(array(
            'status'    => 'true',
            'homeworks' => $homeworks,
        ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Fresh direct Google Drive URL + Bearer token + per-material decryption key for Laptop/Android Apps (0 VPS bytes).
     * POST api/android/home/material_access
     */
    public function material_access()
    {
        $data = $_REQUEST;
        $student_id   = isset($data['student_id']) ? (int) $data['student_id'] : 0;
        $batch_id     = isset($data['batch_id']) ? (int) $data['batch_id'] : 0;
        $item_id      = isset($data['item_id']) ? (int) $data['item_id'] : 0;
        $materialType = isset($data['material_type']) ? strtolower(trim((string) $data['material_type'])) : '';

        if ($student_id <= 0 || $batch_id <= 0 || $item_id <= 0 || !in_array($materialType, array('book', 'notes', 'homework'), true)) {
            echo json_encode(array('status' => 'false', 'msg' => 'Invalid material request.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        if (!$this->has_active_batch_access($student_id, $batch_id)) {
            echo json_encode(array('status' => 'false', 'msg' => 'Batch access expired or inactive.'), JSON_UNESCAPED_SLASHES);
            return;
        }

        $tableMap = array('book' => 'book_pdf', 'notes' => 'notes_pdf', 'homework' => 'homeworks');
        $row = $this->db->select('id, admin_id, file_name')
            ->from($tableMap[$materialType])
            ->where('id', $item_id)
            ->limit(1)
            ->get()
            ->row_array();
        if (!$row || empty($row['file_name'])) {
            echo json_encode(array('status' => 'false', 'msg' => 'Material not found.'), JSON_UNESCAPED_SLASHES);
            return;
        }

        $this->load->library('GoogleDriveCredentialManager', null, 'gdrive');
        $rawFn = (string) $row['file_name'];
        $adminId = !empty($row['admin_id']) ? (int) $row['admin_id'] : 1;

        if (strpos($rawFn, 'gdrive_enc:') === 0) {
            try {
                $spec = $this->gdrive->getDirectEncryptedMaterialSpec($adminId, $rawFn, $materialType, $item_id);
                echo json_encode(array(
                    'status'        => 'true',
                    'streamUrl'     => $spec['stream_url'],
                    'streamHeaders' => $spec['stream_headers'],
                    'encrypted'     => true,
                    'decKey'        => $spec['dec_key'],
                    'decIv'         => $spec['dec_iv'],
                    'mimeType'      => $spec['orig_mime'],
                ), JSON_UNESCAPED_SLASHES);
                return;
            } catch (Exception $e) {
                echo json_encode(array('status' => 'false', 'msg' => $e->getMessage()), JSON_UNESCAPED_SLASHES);
                return;
            }
        }

        if (strpos($rawFn, 'gdrive:') === 0) {
            $u = $this->gdrive->buildSignedMaterialUrl($adminId, $materialType, $item_id, $student_id, 7200);
            echo json_encode(array('status' => 'true', 'streamUrl' => $u, 'encrypted' => false), JSON_UNESCAPED_SLASHES);
            return;
        }

        $dir = ($materialType === 'book') ? 'uploads/book/' : (($materialType === 'notes') ? 'uploads/notes/' : 'uploads/homework/');
        echo json_encode(array('status' => 'true', 'streamUrl' => base_url($dir . basename($rawFn)), 'encrypted' => false), JSON_UNESCAPED_SLASHES);
    }

    /**
     * Unified Student Test Results across MCQ V2 attempts + Legacy Practice/Mock results.
     * POST api/android/home/student_all_results (student_id, batch_id)
     */
    public function student_all_results()
    {
        $data = $_REQUEST;
        $student_id = isset($data['student_id']) ? (int) $data['student_id'] : 0;
        $batch_id   = isset($data['batch_id']) ? (int) $data['batch_id'] : 0;
        if ($student_id <= 0) {
            echo json_encode(array('status' => 'false', 'msg' => 'student_id required'), JSON_UNESCAPED_SLASHES);
            return;
        }

        $mcqResults = array();
        if ($this->db->table_exists('mcq_attempts') && $this->db->table_exists('mcq_tests')) {
            $sql = "SELECT a.id AS attempt_id, a.test_id, a.score, a.max_score, a.correct_count, a.incorrect_count,
                           a.unanswered_count, a.time_taken_secs, a.submitted_at, t.title, t.type, t.batch_id
                    FROM mcq_attempts a
                    JOIN mcq_tests t ON t.id = a.test_id
                    WHERE a.student_id = ? AND a.status = 'SUBMITTED'";
            $binds = array($student_id);
            if ($batch_id > 0) {
                $sql .= " AND t.batch_id = ?";
                $binds[] = $batch_id;
            }
            $sql .= " ORDER BY a.id DESC";
            $rows = $this->db->query($sql, $binds)->result_array();
            foreach ($rows as $r) {
                $max = (float) ($r['max_score'] ?? 0);
                $r['percentage'] = $max > 0 ? round(((float) $r['score'] / $max) * 100, 2) : 0;
                $r['examType'] = ((int) ($r['type'] ?? 2) === 1) ? 'mock' : 'practice';
                $mcqResults[] = $r;
            }
        }

        $legacyPractice = $this->db->select('pr.id AS resultId, pr.paper_id AS paperId, pr.paper_name AS paperName, pr.date, pr.start_time AS startTime, pr.submit_time AS submitTime, pr.total_question AS totalQuestion, pr.attempted_question AS attemptedQuestion, pr.percentage, pr.added_on AS addedOn, "practice" AS examType')
            ->from('practice_result pr')
            ->where('pr.student_id', $student_id)
            ->order_by('pr.id', 'DESC')
            ->limit(100)
            ->get()
            ->result_array();

        $legacyMock = $this->db->select('mr.id AS resultId, mr.paper_id AS paperId, mr.paper_name AS paperName, mr.date, mr.start_time AS startTime, mr.submit_time AS submitTime, mr.total_question AS totalQuestion, mr.attempted_question AS attemptedQuestion, mr.percentage, mr.added_on AS addedOn, "mock" AS examType')
            ->from('mock_result mr')
            ->where('mr.student_id', $student_id)
            ->order_by('mr.id', 'DESC')
            ->limit(100)
            ->get()
            ->result_array();

        echo json_encode(array(
            'status'         => 'true',
            'mcqResults'     => $mcqResults,
            'practiceResults'=> $legacyPractice,
            'mockResults'    => $legacyMock,
        ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }


    // ── TEACHER APP APIs (Doubts by assigned batches) ────────────────────────
    private function _resolve_teacher_batch_ids($teacher_id) {
        $teacher_id = (int)$teacher_id;
        $batch_ids = array();
        $add_id = function ($raw) use (&$batch_ids) {
            if (is_array($raw)) {
                foreach ($raw as $x) {
                    $ix = (int)$x;
                    if ($ix > 0) $batch_ids[] = $ix;
                }
                return;
            }
            $str = trim((string)$raw);
            if ($str === '') return;
            if ($str[0] === '[') {
                $dec = json_decode($str, true);
                if (is_array($dec)) {
                    foreach ($dec as $x) {
                        $ix = (int)$x;
                        if ($ix > 0) $batch_ids[] = $ix;
                    }
                    return;
                }
            }
            foreach (explode(',', $str) as $part) {
                $ix = (int)trim($part);
                if ($ix > 0) $batch_ids[] = $ix;
            }
        };

        $u = $this->db_model->select_data('id,teach_batch,role,admin_id', 'users', array('id' => $teacher_id), 1);
        if (!empty($u[0]['teach_batch'])) {
            $add_id($u[0]['teach_batch']);
        }
        $bs = $this->db->distinct()->select('batch_id')->from('batch_subjects')->where('teacher_id', $teacher_id)->get()->result_array();
        if (!empty($bs)) {
            foreach ($bs as $row) $add_id($row['batch_id'] ?? 0);
        }
        $sdc = $this->db->distinct()->select('batch_id')->from('student_doubts_class')->where('teacher_id', $teacher_id)->get()->result_array();
        if (!empty($sdc)) {
            foreach ($sdc as $row) $add_id($row['batch_id'] ?? 0);
        }
        return array_values(array_unique($batch_ids));
    }

    private function _authenticate_teacher($teacher_id, $token) {
        $teacher_id = (int)$teacher_id;
        $token = trim((string)$token);
        if ($teacher_id <= 0 || $token === '') return null;
        $rows = $this->db_model->select_data('id,name,email,role,admin_id,teach_batch,teach_subject,token,status', 'users', array('id' => $teacher_id, 'status' => 1), 1);
        if (empty($rows[0])) return null;
        $u = $rows[0];
        if (!in_array((int)$u['role'], array(1, 3), true)) return null;
        if (!empty($u['token']) && hash_equals((string)$u['token'], $token)) return $u;
        return null;
    }

    public function teacher_login() {
        $data = $_REQUEST;
        $username = trim((string)($data['username'] ?? ($data['email'] ?? '')));
        $password = (string)($data['password'] ?? '');
        if ($username === '' || $password === '') {
            echo json_encode(array('status' => 'false', 'msg' => 'Email and password are required'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $rows = $this->db->where('email', $username)
            ->where('status', 1)
            ->where_in('role', array(1, 3))
            ->limit(1)
            ->get('users')
            ->result_array();
        $u = !empty($rows[0]) ? $rows[0] : null;
        $storedHash = $u ? (string)($u['password'] ?? '') : '';
        $pwOk = false;
        if ($u && $storedHash !== '') {
            $this->load->helper('nex_password');
            if (function_exists('nex_password_matches')) {
                $pwOk = nex_password_matches($password, $storedHash);
            } elseif (strpos($storedHash, '$') === 0) {
                $pwOk = password_verify($password, $storedHash);
            }
            if (!$pwOk && hash_equals($storedHash, md5($password))) {
                $pwOk = true;
            }
            if ($pwOk && function_exists('nex_upgrade_password_after_login')) {
                nex_upgrade_password_after_login($this, 'users', $u, $password, $storedHash);
            } elseif ($pwOk && function_exists('nex_hash_password') && hash_equals($storedHash, md5($password))) {
                // Transparently upgrade legacy MD5 password hash to modern hash on login.
                $this->db_model->update_data_limit('users', array('password' => nex_hash_password($password)), array('id' => (int)$u['id']), 1);
            }
        }
        if (!$pwOk) {
            echo json_encode(array('status' => 'false', 'msg' => 'Invalid faculty credentials or inactive account'), JSON_UNESCAPED_SLASHES);
            return;
        }
        // Always generate CSPRNG session token server-side (prevents session fixation).
        $token = bin2hex(random_bytes(32));
        $this->db_model->update_data_limit('users', array('token' => $token), array('id' => (int)$u['id']), 1);
        $batch_ids = $this->_resolve_teacher_batch_ids((int)$u['id']);
        $batches = array();
        if (!empty($batch_ids)) {
            $batches = $this->db->select('id,batch_name')
                ->from('batches')
                ->where_in('id', $batch_ids)
                ->order_by('id', 'desc')
                ->get()
                ->result_array();
        }
        echo json_encode(array(
            'status' => 'true',
            'msg' => 'Login successful',
            'token' => $token,
            'teacherData' => array(
                'teacherId' => (string)$u['id'],
                'name' => $u['name'],
                'email' => $u['email'],
                'role' => (int)$u['role'],
                'adminId' => (string)($u['admin_id'] ?: 1),
                'batchIds' => $batch_ids,
                'batches' => $batches,
            )
        ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function teacher_get_doubts() {
        $data = $_REQUEST;
        $teacher_id = (int)($data['teacher_id'] ?? 0);
        $token = (string)($data['token'] ?? '');
        $teacher = $this->_authenticate_teacher($teacher_id, $token);
        if (!$teacher) {
            echo json_encode(array('status' => 'false', 'msg' => 'Teacher authentication failed'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $assigned_batches = $this->_resolve_teacher_batch_ids($teacher_id);
        $req_batch_id = (int)($data['batch_id'] ?? 0);
        $req_subject_id = (int)($data['subject_id'] ?? 0);
        $has_status_filter = isset($data['status']) && $data['status'] !== '';
        $req_status = $has_status_filter ? (int)$data['status'] : -1;

        if ((int)$teacher['role'] !== 1) {
            if (empty($assigned_batches)) {
                echo json_encode(array('status' => 'true', 'doubtsData' => array(), 'batches' => array()), JSON_UNESCAPED_SLASHES);
                return;
            }
            if ($req_batch_id > 0 && !in_array($req_batch_id, $assigned_batches, true)) {
                echo json_encode(array('status' => 'false', 'msg' => 'Access denied for this batch'), JSON_UNESCAPED_SLASHES);
                return;
            }
        }

        $this->db->select('d.doubt_id as doubtId, d.student_id as studentId, d.teacher_id as teacherId, d.batch_id as batchId, d.subjects_id as subjectsId, d.chapters_id as chaptersId, d.users_description as usersDescription, d.teacher_description as teacherDescription, d.attachment, d.attachment_type as attachmentType, d.appointment_date as appointmentDate, d.appointment_time as appointmentTime, d.create_at as createAt, d.status, s.name as studentName, s.enrollment_id as enrollmentId, b.batch_name as batchName, sub.subject_name as subjectName, ch.chapter_name as chapterName, u.name as teacherName');
        $this->db->from('student_doubts_class d');
        $this->db->join('students s', 's.id = d.student_id', 'left');
        $this->db->join('batches b', 'b.id = d.batch_id', 'left');
        $this->db->join('subjects sub', 'sub.id = d.subjects_id', 'left');
        $this->db->join('chapters ch', 'ch.id = d.chapters_id', 'left');
        $this->db->join('users u', 'u.id = d.teacher_id', 'left');

        if ($req_batch_id > 0) {
            $this->db->where('d.batch_id', $req_batch_id);
        } elseif ((int)$teacher['role'] !== 1) {
            $bIdsSql = implode(',', array_map('intval', $assigned_batches));
            $this->db->group_start();
                $this->db->where_in('d.batch_id', $assigned_batches);
                $this->db->or_where('d.teacher_id', $teacher_id);
                if ($bIdsSql !== '') {
                    $this->db->or_where("(d.batch_id = 0 AND (s.batch_id IN ($bIdsSql) OR EXISTS (SELECT 1 FROM sudent_batchs sb WHERE sb.student_id = d.student_id AND sb.batch_id IN ($bIdsSql))))", null, false);
                }
            $this->db->group_end();
        }
        if ($req_subject_id > 0) {
            $this->db->where('d.subjects_id', $req_subject_id);
        }
        if ($has_status_filter && in_array($req_status, array(0, 1, 2), true)) {
            $this->db->where('d.status', $req_status);
        }
        $this->db->order_by('d.status', 'ASC');
        $this->db->order_by('d.doubt_id', 'DESC');
        $this->db->limit(150);
        $rows = $this->db->get()->result_array();
        if (!empty($rows)) {
            foreach ($rows as &$r) {
                $r['batchName'] = !empty($r['batchName']) ? $r['batchName'] : 'General';
                $r['attachmentUrl'] = !empty($r['attachment']) ? base_url($r['attachment']) : '';
                $r['attachmentType'] = (string)($r['attachmentType'] ?? '');
            }
            unset($r);
        }

        $batches = array();
        if (!empty($assigned_batches)) {
            $batches = $this->db->select('id,batch_name')->from('batches')->where_in('id', $assigned_batches)->order_by('id', 'desc')->get()->result_array();
        } elseif ((int)$teacher['role'] === 1) {
            $batches = $this->db->select('id,batch_name')->from('batches')->where('status', 1)->order_by('id', 'desc')->limit(100)->get()->result_array();
        }

        echo json_encode(array(
            'status' => 'true',
            'doubtsData' => $rows ?: array(),
            'batches' => $batches,
        ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function teacher_reply_doubt() {
        $data = $_REQUEST;
        $teacher_id = (int)($data['teacher_id'] ?? 0);
        $token = (string)($data['token'] ?? '');
        $doubt_id = (int)($data['doubt_id'] ?? 0);
        $reply = trim((string)($data['reply'] ?? ($data['teacher_description'] ?? '')));

        $teacher = $this->_authenticate_teacher($teacher_id, $token);
        if (!$teacher) {
            echo json_encode(array('status' => 'false', 'msg' => 'Teacher authentication failed'), JSON_UNESCAPED_SLASHES);
            return;
        }
        if ($doubt_id <= 0 || $reply === '') {
            echo json_encode(array('status' => 'false', 'msg' => 'doubt_id and reply are required'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $doubt = $this->db_model->select_data('*', 'student_doubts_class', array('doubt_id' => $doubt_id), 1);
        if (empty($doubt[0])) {
            echo json_encode(array('status' => 'false', 'msg' => 'Doubt not found'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $dRow = $doubt[0];
        $assigned_batches = $this->_resolve_teacher_batch_ids($teacher_id);
        $allowedGeneral = false;
        if ((int)$dRow['batch_id'] === 0 && !empty($assigned_batches)) {
            $stuRows = $this->db->select('batch_id')->from('students')->where('id', (int)$dRow['student_id'])->get()->result_array();
            if (!empty($stuRows[0]['batch_id']) && in_array((int)$stuRows[0]['batch_id'], $assigned_batches, true)) {
                $allowedGeneral = true;
            } else {
                $sbRows = $this->db->select('batch_id')->from('sudent_batchs')->where('student_id', (int)$dRow['student_id'])->where_in('batch_id', $assigned_batches)->limit(1)->get()->result_array();
                if (!empty($sbRows)) $allowedGeneral = true;
            }
        }
        if ((int)$teacher['role'] !== 1 && (int)$dRow['teacher_id'] !== $teacher_id && !in_array((int)$dRow['batch_id'], $assigned_batches, true) && !$allowedGeneral) {
            echo json_encode(array('status' => 'false', 'msg' => 'You are not assigned to this student batch'), JSON_UNESCAPED_SLASHES);
            return;
        }

        $upd = array(
            'teacher_id' => $teacher_id,
            'teacher_description' => $this->security->xss_clean($reply),
            'status' => isset($data['status']) && $data['status'] !== '' ? (int)$data['status'] : 1,
        );
        if (!empty($data['appointment_date'])) {
            $upd['appointment_date'] = date('Y-m-d', strtotime($data['appointment_date']));
        }
        if (!empty($data['appointment_time'])) {
            $upd['appointment_time'] = trim((string)$data['appointment_time']);
        }
        $this->db_model->update_data_limit('student_doubts_class', $upd, array('doubt_id' => $doubt_id), 1);

        // Notify student in-app
        $shortReply = mb_substr($reply, 0, 140);
        $this->db_model->insert_data('notifications', array(
            'student_id' => (int)$dRow['student_id'],
            'batch_id' => (int)$dRow['batch_id'],
            'notification_type' => 'Doubt Reply',
            'msg' => $teacher['name'] . ' replied: ' . $shortReply,
            'url' => 'doubts',
            'status' => 0,
            'time' => date('Y-m-d H:i:s'),
        ));

        echo json_encode(array(
            'status' => 'true',
            'msg' => 'Reply saved & student notified',
            'doubtId' => $doubt_id,
        ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

}
