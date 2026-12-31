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

        $this->enforce_student_access();
    }

    private function enforce_student_access(){
        $method = $this->router->fetch_method();
        $public_methods = array('login','chekLogin','logout','student_registration','general_setting','checkLanguage','get_batch_fee');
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
            return;
        }
        $student = $this->db_model->select_data('id,status,login_status,token','students use index (id)',array('id'=>$student_id),1);
        if(empty($student) || $student[0]['status'] != '1'){
            $this->force_logout_student_session($student_id);
            echo json_encode(array('status'=>'false','msg'=>'ID suspended by admin. Please contact support.'));
            exit;
        }
        if((int)$student[0]['login_status'] !== 1){
            echo json_encode(array('status'=>'false','msg'=>$this->lang->line('ltr_logout')));
            exit;
        }
        
        // Security: IDOR Protection. Ensure the request provides a valid token for this student_id
        $token = isset($data['token']) ? trim($data['token']) : '';
        if($token !== '' && $student[0]['token'] !== $token){
            echo json_encode(array('status'=>'false','msg'=>$this->lang->line('ltr_logout')));
            exit;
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

    private function get_active_enrolled_batches($student_id){
        $student_id = (int)$student_id;
        if($student_id <= 0){
            return array();
        }
        $today = date('Y-m-d');
        $cond = "sudent_batchs.student_id = $student_id AND batches.status = '1' AND ("
              . "(batches.end_date IS NULL OR batches.end_date IS NULL OR batches.end_date='0000-00-00' OR batches.end_date >= '$today')"
              . " OR (sudent_batchs.valid_until IS NOT NULL AND sudent_batchs.valid_until IS NOT NULL AND sudent_batchs.valid_until <> '0000-00-00' AND sudent_batchs.valid_until >= '$today')"
              . ")";
        $rows = $this->db_model->select_data('batches.id, batches.batch_name','sudent_batchs',$cond,'',array('batches.id','desc'),'',array('batches','batches.id=sudent_batchs.batch_id'));
        return !empty($rows) ? $rows : array();
    }

    private function has_active_batch_access($student_id, $batch_id){
        $student_id = (int)$student_id;
        $batch_id = (int)$batch_id;
        if($student_id <= 0 || $batch_id <= 0){
            return false;
        }
        $today = date('Y-m-d');
        $cond = "sudent_batchs.student_id = $student_id AND sudent_batchs.batch_id = $batch_id AND batches.status = '1' AND ("
              . "(batches.end_date IS NULL OR batches.end_date IS NULL OR batches.end_date='0000-00-00' OR batches.end_date >= '$today')"
              . " OR (sudent_batchs.valid_until IS NOT NULL AND sudent_batchs.valid_until IS NOT NULL AND sudent_batchs.valid_until <> '0000-00-00' AND sudent_batchs.valid_until >= '$today')"
              . ")";
        $row = $this->db_model->select_data('sudent_batchs.id','sudent_batchs',$cond,1,'','',array('batches','batches.id=sudent_batchs.batch_id'));
        return !empty($row);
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
	    $data['razorpaySecretKey']=$this->general_settings('razorpay_secret_key');
	    $data['paypalClientId']=$this->general_settings('paypal_client_id');
	    $data['paypalSecretKey']=$this->general_settings('paypal_secret_key');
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
            $studentDetails = $this->db_model->select_data('id,admin_id,name,email,enrollment_id,contact_no,image,admission_date,app_version,login_status,status,token','students use index (id)',array('id'=>$student_id),1);
            if(empty($studentDetails)){
                $arr = array('status'=>'false','msg'=>$this->lang->line('ltr_logout'));
            }else{
                $student = $studentDetails[0];
                if($student['status'] != '1'){
                    $this->force_logout_student_session($student_id);
                    $arr = array('status'=>'false','msg'=>'ID suspended by admin. Please contact support.');
                }else if($token !== '' && $student['token'] !== $token){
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
    //   / print_r($data);
    //   die;
        if(isset($data['username']) && isset($data['password']) && isset($data['versionCode'])  && isset($data['token'])){
            $uname = trim($data['username']);
            $pass = trim($data['password']);
            $version= trim($data['versionCode']);
            $token= trim($data['token']);
            $enroll_id = strtoupper($uname);
           
            if(!filter_var($enroll_id, FILTER_VALIDATE_EMAIL)){
                    $stud_cond = array('enrollment_id'=>$enroll_id,'password'=>$pass);
                }else{      
                    $stud_cond = array('email'=>$enroll_id,'password'=>$pass);
                }
            $studentDetails = nex_login_rows($this,'*','students use index (id)',$stud_cond,1);
           
            if(!empty($studentDetails)){
                if($studentDetails[0]['status'] == '1'){
                    $device_id = !empty($data['device_id']) ? trim($data['device_id']) : $token;
                    $device_name = !empty($data['device_name']) ? trim($data['device_name']) : 'iOS Device';
                    $device_os = !empty($data['device_os_version']) ? trim($data['device_os_version']) : 'iOS';

                    $allowed = $this->Device_model->check_login_allowed($studentDetails[0]['id'], $device_id, 0);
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
                        $this->db_model->update_data_limit('students use index (id)',array('login_status'=>1,'app_version'=>$version,'token'=>$token),array('id'=>$studentDetails[0]['id']),1);
                        $this->Device_model->register_device(array(
                            'student_id' => $studentDetails[0]['id'],
                            'name' => $studentDetails[0]['name'],
                            'contact_no' => $studentDetails[0]['contact_no'],
                            'email' => $studentDetails[0]['email'],
                            'device_os_version' => $device_os,
                            'device_name' => $device_name,
                            'device_id' => $device_id,
                            'app_version' => $version,
                            'is_web' => 0
                        ));
                        $arr = array(
                                'studentData' => $studentData,
                                'status' => 'true',
                                'msg' => $this->lang->line('ltr_welcome').' '.$studentDetails[0]['name']
                            );
                    // }else{
                    //     $arr = array('status' => 'false', 'msg'=>$this->lang->line('ltr_batch_in_msg'));
                    // }
                }else{
                    $arr = array('status' => 'false', 'msg'=>$this->lang->line('ltr_contact_to_admin_msg'));
                }
            }else{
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
            $student_id = $data['student_id'];
          $device_id = !empty($data['device_id']) ? trim($data['device_id']) : (!empty($data['token']) ? trim($data['token']) : null);
          $this->Device_model->logout_device($student_id, $device_id, 0);

          $remaining = $this->Device_model->get_active_device_count($student_id);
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
			$this->db_model->insert_data('temp_data',array('temp'=>json_encode($data)));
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
 			$this->db_model->insert_data('temp_data',array('temp'=>json_encode($data)));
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
    					            $cid=implode(', ',json_decode($svalue['chapter']));
    					            $con ="id in ($cid)";
    					            $chapter =$this->db_model->select_data('id,chapter_name as chapterName','chapters use index (id)',$con,'',array('id','desc'));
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
            $chapter = $this->db_model->select_data('chapter_name  as chapterName','chapters use index (id)',array('subject_id'=>$data['subject_id']),'',array('id','desc'));
            if(!empty($chapter)){
                $arr = array(
                    'chapter' => $chapter,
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
  
     function video_lecture(){
        $data = $_REQUEST;
        if(isset($data['admin_id']) && isset($data['page_no']) && $data['batch_id']){
            $startlimit = max(1, (int)$data['page_no']);
            $admin_id = $data['admin_id'];
            $start = ($startlimit - 1) * 10;
            $limit = array(10, $start);
            $chapter_id = '';
            $chapter_name = '';
            $subject_id = 0;
            $subject_name = '';
            
            $chapter_param = isset($data['chapter']) ? trim((string)$data['chapter']) : '';
            if (ctype_digit($chapter_param)) {
                $chapter_id = $chapter_param;
                $chapter_info = $this->db_model->select_data('chapter_name, subject_id', 'chapters', array('id' => $chapter_param), 1);
                if (!empty($chapter_info)) {
                    $chapter_name = $chapter_info[0]['chapter_name'];
                    $subject_id = $chapter_info[0]['subject_id'];
                }
            } else {
                $chapter_name = $chapter_param;
            }
            
            $req_subject = isset($data['subject']) ? trim((string)$data['subject']) : '';
            if ($req_subject !== '') {
                if (ctype_digit($req_subject)) {
                    $subject_id = (int)$req_subject;
                } else {
                    $subject_name = $req_subject;
                }
            }
            
            if ($subject_id && empty($subject_name)) {
                $subject_info = $this->db_model->select_data('subject_name', 'subjects', array('id' => $subject_id), 1);
                if (!empty($subject_info)) {
                    $subject_name = $subject_info[0]['subject_name'];
                }
            }
            
            $conditions = array(
                'batch' => $data['batch_id'],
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
            } elseif (trim((string)$subject_name) !== '') {
                $subject_where = 'LOWER(TRIM(subject)) = '.$this->db->escape(strtolower(trim((string)$subject_name)));
            }
            if (!empty($admin_id)) {
                $conditions['admin_id'] = $admin_id;
            }
            
            // Apply raw SQL clauses with escape=FALSE so CI3 _compile_wh() cannot mangle functions or names containing OR/AND.
            if ($topic_where !== '') {
                $this->db->where($topic_where, NULL, FALSE);
            }
            if ($subject_where !== '') {
                $this->db->where($subject_where, NULL, FALSE);
            }
            $videos = $this->db_model->select_data('id,admin_id as adminId,title,batch,topic,subject,url,status,added_by as addedBy,added_at as addedAt,video_type as videoType, preview_type as previewType, description','video_lectures use index (id)',$conditions,$limit,array('video_lectures.id','desc'),'');
// 			echo $this->db->last_query();		die;	
            if(!empty($videos)){
                foreach($videos as $key=>$value){
                    $url = isset($value['url']) ? (string)$value['url'] : '';
                    preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match);
                    $videos[$key]['videoId'] = isset($match[1]) ? $match[1] : '';
                }
            }			
            if ($topic_where !== '') {
                $this->db->where($topic_where, NULL, FALSE);
            }
            if ($subject_where !== '') {
                $this->db->where($subject_where, NULL, FALSE);
            }
            $num_rows = $this->db_model->countAll('video_lectures use index (id)', $conditions);
            if(!empty($videos)){
                $googleApiKey = getenv('GOOGLE_API_KEY') ?: (string) $this->general_settings('google_api_key');
                $arr = array(
                    'videoLecture' => $videos,
                    'totalCount' => $num_rows,
                    'encCode' => $googleApiKey !== '' ? base64_encode($googleApiKey) : '',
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
                    'practicePaper'=>$newexampaper_test,
                    'mockPaper'=>$mockPaper,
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
    
    function getLiveClassData()
    {
        $data = $_REQUEST;

        if(isset($data['student_id']) && !empty($data['student_id'])){
            $student_id = (int)$data['student_id'];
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

            $data_list = array();
            $seen = array();
            if(!empty($rows_active)){
                foreach($rows_active as $row){
                    $bid = trim((string)(isset($row['batch_id']) ? $row['batch_id'] : ''));
                    if($bid === '' || $bid === '0'){ continue; }
                    if(isset($seen[$bid])){ continue; }
                    $seen[$bid] = true;

                    $setting = $this->db_model->select_data('meeting_number,password','jetsi_setting',array('batch'=>$bid),1,array('id','desc'));
                    $meetingNumber = '';
                    $password = '';

                    if(!empty($setting)){
                        $meetingNumber = trim((string)$setting[0]['meeting_number']);
                        $password = !empty($setting[0]['password']) ? $setting[0]['password'] : '';
                    }
                    if($meetingNumber === ''){
                        $batch_name = !empty($row['batch_name']) ? $row['batch_name'] : ('batch'.$bid);
                        $meetingNumber = preg_replace('/[^a-zA-Z0-9]/', '', $batch_name) . $bid;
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
                        'liveProvider' => 'jitsi',
                        'meetingNumber' => $meetingNumber,
                        'meeting_number' => $meetingNumber,
                        'password' => $password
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

        if(isset($data['batch_id']) && trim((string)$data['batch_id']) !== ''){
            $batch_id = trim((string)$data['batch_id']);
            $setting = $this->db_model->select_data('meeting_number as meetingNumber, password','jetsi_setting',array('batch'=>$batch_id),1,array('id','desc'));
            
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
                $arr = array(
                    'data' => array(array(
                        'meetingNumber' => $meetingNumber,
                        'meeting_number' => $meetingNumber,
                        'password' => $password,
                        'liveProvider' => 'jitsi',
                        'batch_id' => $batch_id,
                        'batchId' => $batch_id,
                    )),
                    'status' => 'true',
                    'msg' => $this->lang->line('ltr_fetch_successfully')
                );
            }else{
                $arr = array('status' => 'false','msg' => $this->lang->line('ltr_no_record_msg'));
            }
        }else{
            $arr = array('status'=>'false','msg'=>$this->lang->line('ltr_missing_parameters_msg'));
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
    
    function getTopScorer(){ 
        $data = $_REQUEST;
      
        if(isset($data['batch_id'])){
            $batch_id = $data['batch_id'];
            $exam = $this->db_model->select_data('id,name','exams  use index (id)',array('batch_id'=>$batch_id,'type'=>1,'mock_sheduled_date <='=>date('Y-m-d')),'1',array('id','desc'));
            //  echo $this->db->last_query();die;
         
            $top_three = $this->db_model->select_data('mock_result.paper_name as paperName,students.name,students.image,mock_result.percentage','mock_result  use index (id)',array('paper_id'=>$exam[0]['id'],'mock_result.percentage >'=>0),'3',array('mock_result.percentage','desc'),'',array('students','students.id=mock_result.student_id'));
                if (!empty($top_three)) {
                    foreach ($top_three as &$tti) {
                        $tti['image'] = nexedu_profile_avatar_filename();
                    }
                    unset($tti);
                }
            if (!empty($top_three)) {
                $arr = array(
                    'topThree' => $top_three,
                    'filesUrl' => nexedu_profile_avatar_files_base(),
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
            $batch_id = trim((string)$data['batch_id']);
            if ($batch_id === '') {
                $arr = array(
                    'status'=>'false',
                    'msg'=>$this->lang->line('ltr_missing_parameters_msg')
                );
                echo json_encode($arr);
                return;
            }

            $this->db->select('users.name,users.teach_image AS teachImage,subjects.subject_name as subjectName,chapters.chapter_name as chapterName,live_class_history.end_time as endTime,live_class_history.type_class as Type');
            $this->db->from('live_class_history');
            $this->db->join('users','users.id = live_class_history.uid');
            $this->db->join('subjects','subjects.id = live_class_history.subject_id','left');
            $this->db->join('chapters','chapters.id = live_class_history.chapter_id','left');
            $this->db->where('live_class_history.batch_id', $batch_id);
            $this->db->where('live_class_history.type_class', 2);
            $this->db->group_start();
            $this->db->where('live_class_history.end_time', '');
            $this->db->or_where('live_class_history.end_time IS NULL', null, false);
            $this->db->or_where('live_class_history.end_time', '0000-00-00 00:00:00');
            $this->db->group_end();
            $this->db->order_by('live_class_history.id','desc');
            $this->db->limit(1);
            $class_row = $this->db->get()->row_array();

            if (!empty($class_row)) {
                $class_row['teachImage'] = nexedu_profile_avatar_filename();
                $meetingId = '';
                $meeting_number = $this->db_model->select_data('meeting_number','jetsi_setting',array('batch'=>$batch_id),1,array('id','desc'));
                if(!empty($meeting_number) && !empty($meeting_number[0]['meeting_number'])){
                    $meetingId = trim($meeting_number[0]['meeting_number']);
                }
                if($meetingId === ''){
                    $batch_info = $this->db_model->select_data('id,batch_name','batches',array('id'=>$batch_id),1);
                    if(!empty($batch_info)){
                        $meetingId = !empty($batch_info[0]['batch_name'])
                            ? preg_replace('/[^a-zA-Z0-9]/', '', $batch_info[0]['batch_name']) . $batch_id
                            : 'batch' . $batch_id;
                    }
                }

                $arr = array(
                    'liveClass' => $class_row,
                    'meeting_number' => $meetingId,
                    'filesUrl' => nexedu_profile_avatar_files_base(),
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
    function checkActiveLiveClass(){ 
        $data = $_REQUEST;
        if(isset($data['batch_id'])){
            $batch_id = $data['batch_id'];
		    $class_data = $this->db_model->select_data('users.name,users.teach_image AS teachImage,subjects.subject_name as subjectName,chapters.chapter_name as chapterName,live_class_history.end_time as endTime','live_class_history',array('batch_id'=>$batch_id,'type_class'=>1),'1',array('live_class_history.id','desc'),'',array('multiple',array(array('users','users.id = live_class_history.uid'),array('subjects','subjects.id = live_class_history.subject_id'),array('chapters','chapters.id = live_class_history.chapter_id'))));
		   
            if (!empty($class_data)) {
                if(empty($class_data[0]['endTime'])){
                    $class_data[0]['teachImage'] = nexedu_profile_avatar_filename();
                    $arr = array(
                    'liveClass' => $class_data[0],
                    'filesUrl' => nexedu_profile_avatar_files_base(),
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
	
	function doubts_class_ask(){
        $data = $_REQUEST;
      
		if(!empty($data['batch_id']) && !empty($data['subject_id']) && !empty($data['student_id'])){
			$batch_id = $data['batch_id'];
			
			$arrayData=array(
							'student_id'=>$data['student_id'],
							'batch_id'=>$data['batch_id'],
							'subjects_id'=>$data['subject_id'],
							);
			if(!empty($data['teacher_id'])){
				$arrayData['teacher_id']= $data['teacher_id'];
			}
			
			if(!empty($data['chapter_id'])){
				$arrayData['chapters_id']= $data['chapter_id'];
			}
			
			if(!empty($data['description'])){
				$arrayData['users_description']= $data['description'];
			}
			
			
		    	 $adm_id = $this->db_model->select_data('*','sudent_batchs',array('student_id'=>$data['student_id'],'batch_id'=>$data['batch_id']));
			$arrayData['admin_id']= $adm_id[0]['admin_id'];
			$checkusers = $this->db_model->select_data('doubt_id','student_doubts_class',array('teacher_id'=>$data['teacher_id'],'batch_id'=>$data['batch_id'],'status'=>0,'student_id'=>$data['student_id'],'subjects_id'=>$data['subject_id'],'chapters_id'=>$data['chapter_id']),'',array('doubt_id ','desc'));
			if(empty($checkusers)){
				/*$coundUsers = count($this->db_model->select_data('doubt_id ','student_doubts_class',array('teacher_id'=>$data['teacher_id'],'batch_id'=>$data['batch_id']),'',array('doubt_id ','desc')));
				
				if($coundUsers<=10){*/
					$data_arr = $this->security->xss_clean($arrayData);
					$ins = $this->db_model->insert_data('student_doubts_class',$data_arr);
					
					$doubts_data = array(
									'doubtId'=>$ins,
									'teacherId'=>$data['teacher_id'],
									'studentId'=>$data['student_id'],
									'batchId'=>$data['batch_id'],
									'subjectsId'=>$data['subject_id'],
									'chaptersId'=>$data['chapter_id'],
									'usersDescription'=>$data['description'],
									'teacherDescription'=>'',
									'appointmentDate'=>'',
									'appointmentTime'=>'',
									'createAt'=>date('Y-m-d H:i:s'),
									'status'=>0
									);
					
					$resp = array('status'=>'true','msg'=>$this->lang->line('ltr_doubt_request_msg'), 'doubtsData'=>$doubts_data);
				/*}else{
					$resp = array('status'=>'false','msg'=>$this->lang->line('ltr_something_msg'));
				}*/
				
			}else{
				$resp = array('status'=>'false','msg'=>$this->lang->line('ltr_doubt_request_already_msg'));
			}
		}else{
			$resp = array('status'=>'false','msg'=>$this->lang->line('ltr_missing_parameters_msg')); 
		} 
		echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        
    }
	
	function get_doubts_ask(){
        $data = $_REQUEST;
		if(!empty($data['student_id'])){
			$adm_id = $this->db_model->select_data('*','students',array('id'=>$data['student_id']));
	    	if($this->session->userdata('role')==1){
                $cond = array('admin_id'=>$_SESSION['uid']);
                if(!empty($get['subject'])){
                    $cond.=" subjects_id=".$get['subject'];
                }
            }else{
                $cond = "teacher_id = $tid";
                if(!empty($get['subject'])){
                    $cond.=" AND subjects_id=".$get['subject'];
                }
            }
			$checkusers = $this->db_model->select_data('doubt_id as doubtId, student_id as studentId, teacher_id as teacherId, batch_id as batchId, subjects_id as subjectsId, chapters_id as chaptersId, users_description as usersDescription, teacher_description as teacherDescription, appointment_date as appointmentDate, appointment_time as appointmentTime, create_at as createAt, status','student_doubts_class',array('student_id'=>$data['student_id'],'batch_id'=>$adm_id[0]['batch_id']),'',array('doubtId ','desc'));
			if(!empty($checkusers)){
				
				foreach($checkusers as $key=>$value){
					
					$teaNam= $this->db_model->select_data('name','users',array('id'=>$value['teacherId']),'',array('id ','desc'));
					$batchNam= $this->db_model->select_data('batch_name','batches',array('id'=>$value['batchId']),'',array('id ','desc'));
					$subNam= $this->db_model->select_data('subject_name','subjects',array('id'=>$value['subjectsId']),'',array('id ','desc'));
					$chrNam= $this->db_model->select_data('chapter_name','chapters',array('id'=>$value['chaptersId']),'',array('id ','desc'));
					
					$checkusers[$key]['teacherName'] = !empty($teaNam[0]['name'])?$teaNam[0]['name']:'';
					$checkusers[$key]['batchName'] = !empty($batchNam[0]['batch_name'])?$batchNam[0]['batch_name']:'';
					$checkusers[$key]['subjectName'] = !empty($subNam[0]['subject_name'])?$subNam[0]['subject_name']:'';
					$checkusers[$key]['chapterName'] = !empty($chrNam[0]['chapter_name'])?$chrNam[0]['chapter_name']:'';
				}
				$resp = array('status'=>'true','msg'=>$this->lang->line('ltr_fetch_successfully'), 'doubtsData'=>$checkusers);
				
			}else{
				$resp = array('status'=>'false','msg'=>$this->lang->line('ltr_no_record_msg'));
			}
		}else{
			$resp = array('status'=>'false','msg'=>$this->lang->line('ltr_missing_parameters_msg')); 
		} 
		echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        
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
					
				    $studentData =$this->db_model->select_data('id as studentId,email as userEmail,name as fullName,enrollment_id as enrollmentId,contact_no as mobile,app_version as versionCode, batch_id as batchId,admin_id as adminId,admission_date as admissionDate, image,password,token','students use index (id)',array('id'=>$data['student_id']),1);
					$studentData[0]['batchName']=!empty($batchData)?$batchData[0]['batch_name']:'';
					$studentData[0]['image']= nexedu_profile_avatar_url();
					$studentData[0]['password'] = $studentData[0]['password'];
					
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
                $email = trim((string) $data['email']);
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
    		    
    		    
    		    $book_pdf =$this->db_model->select_data('id,admin_id as adminId, title, batch, topic, subject, file_name as fileName,  status, added_by as addedBy, added_at as addedAt','book_pdf use index (id)',array('status'=>1,'batch'=>$data['batch_id']),'',array('id','desc'),$like);
    		    if(!empty($book_pdf)){
    		        foreach($book_pdf as $key=>$value){
    		            $book_pdf[$key]['url']= base_url('uploads/book/');
    		            $bFn = (string)($value['fileName'] ?? '');
    		            if ($bFn !== '' && strpos($bFn, '/') === false) $book_pdf[$key]['fileName'] = rawurlencode($bFn);
    		        }
    		    }
    		    $notes_pdf =$this->db_model->select_data('id,admin_id as adminId, title, batch, topic, subject, file_name as fileName,  status, added_by as addedBy, added_at as addedAt','notes_pdf use index (id)',array('status'=>1,'batch'=>$data['batch_id']),'',array('id','desc'),$like);
    		    if(!empty($notes_pdf)){
    		        foreach($notes_pdf as $key=>$value){
    		            $notes_pdf[$key]['url']= base_url('uploads/notes/');
    		            $nFn = (string)($value['fileName'] ?? '');
    		            if ($nFn !== '' && strpos($nFn, '/') === false) $notes_pdf[$key]['fileName'] = rawurlencode($nFn);
    		        }
    		    }
    		    
                $newexampaper =$this->db_model->select_data('id,admin_id as adminId, title, batch, topic, subject, file_name as fileName,  status, added_by as addedBy, added_at as addedAt','old_paper_pdf use index (id)',array('status'=>1,'batch'=>$data['batch_id']),'',array('id','desc'),$like);
    		    if(!empty($newexampaper)){
    		        foreach($newexampaper as $key=>$value){
    		            $newexampaper[$key]['url']= base_url('uploads/oldpaper/');
    		            $opFn = (string)($value['fileName'] ?? '');
    		            if ($opFn !== '' && strpos($opFn, '/') === false) $newexampaper[$key]['fileName'] = rawurlencode($opFn);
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
            	$this->db_model->insert_data('temp_data',array('temp'=>json_encode($data)));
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
                    $em_msg = $this->lang->line('ltr_hey').' '.ucwords($data['name']).', '.$this->lang->line('ltr_congratulation').' <br/><br/>'.$this->lang->line('ltr_successfully_enrolled').'<br/><br/>'.$this->lang->line('ltr_login_details').'<br/><br/> '.$this->lang->line('ltr_enrolment_id').' : '.$enrolid.'<br/><br/>'.$this->lang->line('ltr_password').' : '.$password.'';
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
    		    $classdata=array();
    		    $classdata = current($this->db_model->select_data('users.name,users.teach_image AS teachImage,subjects.subject_name as subjectName,chapters.chapter_name as chapterName,live_class_history.end_time as endTime','live_class_history',array('batch_id'=>$batch_id),'1',array('live_class_history.id','desc'),'',array('multiple',array(array('users','users.id = live_class_history.uid'),array('subjects','subjects.id = live_class_history.subject_id'),array('chapters','chapters.id = live_class_history.chapter_id')))));
                if (!empty($classdata)) {
                    $classdata['teachImage'] = nexedu_profile_avatar_filename();
                }
                $exam = $this->db_model->select_data('id,name','exams  use index (id)',array('batch_id'=>$batch_id,'type'=>1,'mock_sheduled_date <='=>date('Y-m-d')),'1',array('id','desc'));
            $top_three = $this->db_model->select_data('mock_result.paper_name as paperName,students.name,students.image,mock_result.percentage','mock_result  use index (id)',array('paper_id'=>$exam[0]['id'],'mock_result.percentage >'=>0),'3',array('mock_result.percentage','desc'),'',array('students','students.id=mock_result.student_id'));
                if (!empty($top_three)) {
                    foreach ($top_three as &$ttbi) {
                        $ttbi['image'] = nexedu_profile_avatar_filename();
                    }
                    unset($ttbi);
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
                    'practicePaper'=>$newexampaper_test,
                    'mockPaper'=>$newexampaper,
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
}
