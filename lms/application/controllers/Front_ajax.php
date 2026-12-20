<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Front_ajax extends CI_Controller {

	function __construct(){  
		parent::__construct();	
		// Load paypal library 
        $this->load->library('paypal_lib'); 
		
		$timezoneDB = $this->db_model->select_data('timezone','site_details',array('id'=>1));
        if(isset($timezoneDB[0]['timezone']) && !empty($timezoneDB[0]['timezone'])){
            date_default_timezone_set($timezoneDB[0]['timezone']);
        }
		require_once APPPATH . 'libraries/htmlpurifier/HTMLPurifier.auto.php';
    	$this->load->helper('htmlpurifier');
		
		$this->load->helper('language');
		$this->lang->load('english_lang', 'english');

        $this->load->model('Device_model');
		
    }
	
	function general_settings($key_text=''){
        $data = $this->db_model->select_data('*','general_settings',array('key_text'=>$key_text),1);
        return $data[0]['velue_text'];
    }
    function random_strings($length_of_string) 
    { 
  
        // String of all alphanumeric character 
        $str_result = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz'; 
      
        return substr(str_shuffle($str_result),  
                       0, $length_of_string); 
    }

    /**
     * Build session fields for teachers without tripping PHP 8+ TypeErrors when
     * `teach_subject` / `teach_batch` are null or non-JSON (legacy rows).
     *
     * @param array $row users table row
     * @return array{subject_id:string,batch_id:mixed}
     */
    private function teacher_session_extras_from_user_row($row)
    {
        $subject_csv = '';
        $raw_sub = isset($row['teach_subject']) ? $row['teach_subject'] : null;
        if ($raw_sub !== null && $raw_sub !== '') {
            $dec = is_string($raw_sub) ? json_decode($raw_sub, true) : null;
            if (is_array($dec) && !empty($dec)) {
                $flat = array();
                foreach ($dec as $v) {
                    $flat[] = (string) $v;
                }
                $subject_csv = implode(',', $flat);
            }
        }
        $batch_id = isset($row['teach_batch']) ? $row['teach_batch'] : '';
        return array('subject_id' => $subject_csv, 'batch_id' => $batch_id);
    }

    /**
     * Safe redirect target after student login (internal shop checkout paths only).
     */
    private function storefront_safe_shop_login_next($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }
        $raw = preg_replace('~^/+~', '', $raw);
        if (preg_match('~^(?i)(shop/checkout/[0-9]+)$~', $raw, $m)) {
            return base_url($m[1]);
        }
        return '';
    }

    /**
     * Legacy login hook: mark past-end-date courses inactive for this account.
     * Storefront v2 drops `courses.end_date`; skip when the column is gone so
     * login never fatals on MySQL "Unknown column".
     */
    private function deactivate_expired_courses_on_login($owner_user_id)
    {
        $owner_user_id = (int) $owner_user_id;
        if ($owner_user_id <= 0 || !$this->db->table_exists('courses')) {
            return;
        }
        if (!$this->db->field_exists('end_date', 'courses')) {
            return;
        }
        $this->db_model->update_data_limit(
            'courses use index (id)',
            $this->security->xss_clean(array('status' => 0)),
            array('admin_id' => $owner_user_id, 'end_date <= ' => date('Y-m-d'))
        );
    }

    /**
     * Staff login reads from `users`. Some installs never added `contact_no` there;
     * selecting a missing column fails the whole request — and because student login
     * runs the users query first, every role would see HTTP 500.
     */
    private function users_login_select_fields()
    {
        $base = 'id,name,role,status,parent_id,teach_image,email,teach_batch,teach_subject,super_admin';
        if ($this->db->table_exists('users') && $this->db->field_exists('contact_no', 'users')) {
            return $base . ',contact_no';
        }
        return $base;
    }

    private function build_registration_welcome_email($name, $email, $enrolid, $login_url, $hide_password = true, $plain_password = '')
    {
        $this->load->helper('registration_welcome_email');
        return nex_build_registration_welcome_email($this, $name, $email, $enrolid, $login_url, $hide_password, $plain_password);
    }

    private function get_web_device_id(){
        $cookieName = 'WEB_DEVICE_ID';
        if(isset($_COOKIE[$cookieName])){
            $existing = trim((string)$_COOKIE[$cookieName]);
            if($existing !== '' && preg_match('/^[a-f0-9]{40}$/', $existing)){
                return $existing;
            }
        }

        $agent = isset($_SERVER['HTTP_USER_AGENT']) ? (string)$_SERVER['HTTP_USER_AGENT'] : '';
        $seed = $agent.'|'.microtime(true).'|'.mt_rand(100000, 999999);
        $deviceId = sha1($seed);
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie($cookieName, $deviceId, time() + (86400 * 365 * 2), '/', '', $secure, true);
        $_COOKIE[$cookieName] = $deviceId;
        return $deviceId;
    }

    private function get_web_device_name(){
        $agent = isset($_SERVER['HTTP_USER_AGENT']) ? trim((string)$_SERVER['HTTP_USER_AGENT']) : '';
        if($agent === ''){
            return 'Web Browser';
        }
        return substr($agent, 0, 120);
    }

    private function notice_description_html($text = ''){
        $parts = preg_split('~(https?://\S+|www\.\S+)~i', (string)$text, -1, PREG_SPLIT_DELIM_CAPTURE);
        $result = '';
        foreach($parts as $i => $part){
            if($i % 2 === 0){
                $result .= nl2br(html_escape($part));
            } else {
                $clean_url = rtrim($part, '.,;:!?)"\'\>');
                if(!preg_match('~^https?://~i', $clean_url)){
                    $clean_url = 'https://'.$clean_url;
                }
                if(filter_var($clean_url, FILTER_VALIDATE_URL)){
                    $result .= '<a href="'.htmlspecialchars($clean_url, ENT_QUOTES, 'UTF-8').'" target="_blank" rel="noopener noreferrer">'.html_escape($clean_url).'</a>';
                } else {
                    $result .= nl2br(html_escape($part));
                }
            }
        }
        return $result;
    }
    
    // function login(){
    //     if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
    //         if($this->input->post('subAdminId',false)  && !empty($this->input->post('subAdminId',false))){
    //           $userCheckInfo = $this->db_model->select_data('*','users use index (id)',array('id'=>$this->input->post('subAdminId',false)),1);
    //           $userDetails = $this->db_model->select_data('id,name,role,status,parent_id,teach_image,email,teach_batch,teach_subject,super_admin','users use index (id)',array('email'=>$userCheckInfo[0]['email'],'password'=>$userCheckInfo[0]['password']),1);
              
    //              if($userDetails[0]['status']=='1'){
    //                 $brewers_strings = $this->random_strings(10);
    //                 $sess_arr = array(
    //                             'uid'=> $userDetails[0]['id'],
    //                             'name'=> $userDetails[0]['name'],
    //                             'role'=> $userDetails[0]['role'],
    //                             'status'=> $userDetails[0]['status'],
    //                             'admin_id' => $userDetails[0]['parent_id'],
    //                             'profile_img' => $userDetails[0]['teach_image'],
    //                             'email' => $userDetails[0]['email'],
    //                             // 'mobile' => $userDetails[0]['contact_no'],
    //                             'brewers_check' => $brewers_strings,
    //                             'super_admin' => $userDetails[0]['super_admin'],
                               
    //                         );
                        
    //                 $url = '';
    //                 if($userDetails[0]['role']=='1'){
    //                     $url = base_url().'admin/dashboard';
    //                 }

    //                 $this->session->set_userdata($sess_arr);
                    
    //                 $this->db_model->update_data_limit('courses use index (id)',$this->security->xss_clean(array('status'=>0)),array('admin_id'=>$userDetails[0]['id'],'end_date <= '=>date('Y-m-d')));
                   
    //                 if($this->input->post('remember_me',TRUE)){	
    //                     $cookie = setcookie("UML", base64_encode(urlencode(base64_encode($email))), time() + 86400, '/');
    //                     $cookie =setcookie("SSD", base64_encode(urlencode(base64_encode($this->input->post('password',TRUE)))), time() + 86400,'/');
    //                  }
    //                  else{
    //                     $cookie =setcookie("UML", base64_encode(urlencode(base64_encode($email))), time() - 86400, '/');
    //                     $cookie =setcookie("SSD", base64_encode(urlencode(base64_encode($this->input->post('password',TRUE)))), time() - 86400, '/');
    //                 }

    //                 $resp = array('status'=>'1','msg'=>$this->lang->line('ltr_logged_msg_sub'),'url'=>$url,'otp'=>'');
                    
    //                 $this->db_model->update_data_limit('users use index (id)',$this->security->xss_clean(array('token'=>1,'brewers_check'=>$brewers_strings)),array('id'=>$userDetails[0]['id']),1);
    //               }else{
    //                 $resp = array('status' => '0','msg' =>$this->lang->line('ltr_contact_to_admin_msg'));
    //             }
    //         }
    //         else{
    //             if(!empty($this->input->post('email',false)) && !empty($this->input->post('password',false))){			
    //                 $email = trim($this->input->post('email',TRUE));
    //                 $pass = md5(trim($this->input->post('password',TRUE)));		
    //                 if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    //                     $stud_cond = array('enrollment_id'=>$email,'password'=>$pass);
    //                 }else{
    //                     $stud_cond = array('email'=>$email,'password'=>$pass);
    //                 }
    //                 $userDetails = $this->db_model->select_data('id,name,role,status,parent_id,teach_image,email,teach_batch,teach_subject,super_admin','users use index (id)',array('email'=>$email,'password'=>$pass),1);
    //                 $studentDetails = $this->db_model->select_data('id,name,contact_no,batch_id,admin_id,enrollment_id,image,email,status,login_status','students use index (id)',$stud_cond,1);          
                      
    //                 if(!empty($userDetails)){
    //                       if($userDetails[0]['status']=='1'){
    //                         $brewers_strings = $this->random_strings(10);
    //                         $sess_arr = array(
    //                                     'uid'=> $userDetails[0]['id'],
    //                                     'name'=> $userDetails[0]['name'],
    //                                     'role'=> $userDetails[0]['role'],
    //                                     'status'=> $userDetails[0]['status'],
    //                                     'admin_id' => $userDetails[0]['parent_id'],
    //                                     'profile_img' => $userDetails[0]['teach_image'],
    //                                     'email' => $userDetails[0]['email'],
    //                                     // 'mobile' => $userDetails[0]['contact_no'],
    //                                     'brewers_check' => $brewers_strings,
    //                                     'super_admin' => $userDetails[0]['super_admin'],
                                       
    //                                 );
                                
    //                         $url = '';
    //                         if($userDetails[0]['role']=='1'){
    //                             $url = base_url().'admin/dashboard';
    //                         }else if($userDetails[0]['role']=='3'){
    //                             $url = base_url().'teacher/dashboard';
    //                             $sess_arr['subject_id'] =implode(",",json_decode($userDetails[0]['teach_subject'])) ;
    //                             $sess_arr['batch_id'] = $userDetails[0]['teach_batch'];
    //                         }
        
    //                         $this->session->set_userdata($sess_arr);
                            
    //                         $this->db_model->update_data_limit('courses use index (id)',$this->security->xss_clean(array('status'=>0)),array('admin_id'=>$userDetails[0]['id'],'end_date <= '=>date('Y-m-d')));
                           
    //                         if($this->input->post('remember_me',TRUE)){	
    //                             $cookie = setcookie("UML", base64_encode(urlencode(base64_encode($email))), time() + 86400, '/');
    //                             $cookie =setcookie("SSD", base64_encode(urlencode(base64_encode($this->input->post('password',TRUE)))), time() + 86400,'/');
    //                          }
    //                          else{
    //                             $cookie =setcookie("UML", base64_encode(urlencode(base64_encode($email))), time() - 86400, '/');
    //                             $cookie =setcookie("SSD", base64_encode(urlencode(base64_encode($this->input->post('password',TRUE)))), time() - 86400, '/');
    //                         }
        
    //                         $resp = array('status'=>'1','msg'=>$this->lang->line('ltr_logged_msg'),'url'=>$url,'otp'=>'');
                            
    //                         $this->db_model->update_data_limit('users use index (id)',$this->security->xss_clean(array('token'=>1,'brewers_check'=>$brewers_strings)),array('id'=>$userDetails[0]['id']),1);
    //                       }else{
    //                         $resp = array('status' => '0','msg' =>$this->lang->line('ltr_contact_to_admin_msg'));
    //                     }
                      
    //                 }
    //                 else if(!empty($studentDetails)){
    //                     if($studentDetails[0]['status']=='1'){
    //                         $batch_details = $this->db_model->select_data('id,batch_name','batches use index (id)',array('status'=>1,'id'=>$studentDetails[0]['batch_id']),1);
                      
    //                         if($studentDetails[0]['login_status'] == 1){
    //                             $resp = array('status' => '2','student_id' => $studentDetails[0]['id']);
    //                         }else{
    //                             $brewers_strings = $this->random_strings(10);
    //                             $sess_arr = array(
    //                                 'uid'=> $studentDetails[0]['id'],
    //                                 'name'=> $studentDetails[0]['name'],
    //                                 'role'=> 'student',
    //                                 'mobile' => $studentDetails[0]['contact_no'],
    //                                 'admin_id' => $studentDetails[0]['admin_id'],
    //                                 'profile_img' => $studentDetails[0]['image'],
    //                                 'email' => $studentDetails[0]['email'],
    //                                 'batch_id' => $studentDetails[0]['batch_id'],
    //                                 'enrollment_id' => $studentDetails[0]['enrollment_id'],
    //                                 'brewers_check' => $brewers_strings,
    //                             );
        
    //                             $this->session->set_userdata($sess_arr);
                                
    //                             if($this->input->post('remember_me',TRUE)){	
    //                                 $cookie = setcookie("email", base64_encode($email), time() + 86400, '/');
    //                                 $cookie =setcookie("password", base64_encode($this->input->post('password',TRUE)), time() + 86400,'/');
    //                             }
    //                             else{
    //                                 $cookie =setcookie("email", base64_encode($email), time() - 86400, '/');
    //                                 $cookie =setcookie("password", base64_encode($this->input->post('password',TRUE)), time() - 86400, '/');
    //                             }
                                
    //                             $this->db_model->update_data_limit('students use index (id)',$this->security->xss_clean(array('login_status'=>1,'token'=>1,'brewers_check'=>$brewers_strings)),array('id'=>$studentDetails[0]['id']),1);
        
    //                             $resp = array('status'=>'1','msg'=>$this->lang->line('ltr_logged_msg'),'url'=>base_url().'student/my-course','otp'=>'0310');
    //                         }                   
        
    //                       }else{
    //                         $resp = array('status' => '0','msg' =>$this->lang->line('ltr_contact_to_admin_msg'));
    //                     }
    //                 }
    //                 else{
    //                     $resp = array('status' => '0','msg' =>$this->lang->line('ltr_wrong_credentials_msg'));
    //                 }
    //             }else{
    //                 $resp = array('status' => '0','msg' =>$this->lang->line('ltr_wrong_credentials_msg'));
    //             }
    //         }
    //         echo json_encode($resp,JSON_UNESCAPED_SLASHES);
    //     }else{
    //         echo $this->lang->line('ltr_not_allowed_msg');
    //     } 
    // }
    function login(){
        if(true || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest'))){
            $login_identifier = trim((string) $this->input->post('email', true));
            $login_ip = (string) $this->input->ip_address();
            $this->load->library('LoginThrottleService');
            if ($login_identifier !== '' && $this->loginthrottleservice->isBlocked($login_identifier, $login_ip)) {
                echo json_encode(array('status' => '0', 'msg' => 'Too many failed attempts. Please try again in 15 minutes.'), JSON_UNESCAPED_SLASHES);
                return;
            }
            // Security: Rate limiting check (max 5 failed attempts within 15 minutes)
            $failed_attempts = $this->session->userdata('failed_attempts') ? (int)$this->session->userdata('failed_attempts') : 0;
            $last_attempt_time = $this->session->userdata('last_attempt_time') ? (int)$this->session->userdata('last_attempt_time') : 0;
            if ($failed_attempts >= 5 && (time() - $last_attempt_time) < 900) {
                $wait_time = ceil((900 - (time() - $last_attempt_time)) / 60);
                echo json_encode(array('status' => '0', 'msg' => "Too many failed attempts. Please try again in {$wait_time} minutes."), JSON_UNESCAPED_SLASHES);
                return;
            }
            if ($failed_attempts >= 5 && (time() - $last_attempt_time) >= 900) {
                $this->session->unset_userdata('failed_attempts');
                $this->session->unset_userdata('last_attempt_time');
            }

            $resp = array('status' => '0', 'msg' => $this->lang->line('ltr_wrong_credentials_msg'));
            if($this->input->post('subAdminId',false)  && !empty($this->input->post('subAdminId',false))){
              $userCheckInfo = $this->db_model->select_data('*','users use index (id)',array('id'=>$this->input->post('subAdminId',false)),1);
              if(empty($userCheckInfo)){
                $resp = array('status' => '0','msg' =>$this->lang->line('ltr_wrong_credentials_msg'));
              }else{
              $userDetails = $this->db_model->select_data($this->users_login_select_fields(),'users use index (id)',array('email'=>$userCheckInfo[0]['email'],'password'=>$userCheckInfo[0]['password']),1);
                
                 if(!empty($userDetails) && $userDetails[0]['status']=='1'){
                    $brewers_strings = $this->random_strings(10);
                    $sess_arr = array(
                                'uid'=> $userDetails[0]['id'],
                                'name'=> $userDetails[0]['name'],
                                'role'=> $userDetails[0]['role'],
                                'status'=> $userDetails[0]['status'],
                                'admin_id' => $userDetails[0]['parent_id'],
                                'profile_img' => $userDetails[0]['teach_image'],
                                'email' => $userDetails[0]['email'],
                                'mobile' => isset($userDetails[0]['contact_no']) ? $userDetails[0]['contact_no'] : '',
                                'brewers_check' => $brewers_strings,
                                'super_admin' => $userDetails[0]['super_admin'],
                               
                            );
                        
                    $url = '';
                    $role_int = (int)$userDetails[0]['role'];
                    if($role_int === 1){
                        $url = base_url().'admin/dashboard';
                    }elseif($role_int === 3){
                        $url = base_url().'teacher/dashboard';
                        $extras = $this->teacher_session_extras_from_user_row($userDetails[0]);
                        $sess_arr['subject_id'] = $extras['subject_id'];
                        $sess_arr['batch_id'] = $extras['batch_id'];
                    }

                    $this->session->set_userdata($sess_arr);
                    
                    $this->deactivate_expired_courses_on_login((int) $userDetails[0]['id']);
                   
                    $cookie_email = $userDetails[0]['email'];
                    if($this->input->post('remember_me',TRUE)){	
                        $cookie = setcookie("UML", base64_encode(urlencode(base64_encode($cookie_email))), time() + 86400, '/');
                        $cookie = setcookie("SSD", "", time() - 3600, "/", "", true, true);
                     }
                     else{
                        $cookie =setcookie("UML", base64_encode(urlencode(base64_encode($cookie_email))), time() - 86400, '/');
                        $cookie = setcookie("SSD", "", time() - 3600, "/", "", true, true);
                    }

                    $resp = array('status'=>'1','msg'=>$this->lang->line('ltr_logged_msg_sub'),'url'=>$url,'otp'=>'');
                    
                    $this->db_model->update_data_limit('users use index (id)',$this->security->xss_clean(array('token'=>1,'brewers_check'=>$brewers_strings)),array('id'=>$userDetails[0]['id']),1);
                  }else{
                    $resp = array('status' => '0','msg' =>$this->lang->line('ltr_contact_to_admin_msg'));
                }
              }
            }else{
                if(!empty($this->input->post('email',false)) && !empty($this->input->post('password',false))){			
                    $email = strtolower(trim((string) $this->input->post('email',TRUE)));
                    $pass = trim((string) $this->input->post('password',false));		
                    if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
                        $stud_cond = array('enrollment_id'=>$email,'password'=>$pass);
                    }else{
                        $stud_cond = array('email'=>$email,'password'=>$pass);
                    }
                        
                   
                            $userDetails = nex_login_rows($this,$this->users_login_select_fields(),'users use index (id)',array('email'=>$email,'password'=>$pass),1);
                            $studentDetails = nex_login_rows($this,'id,name,contact_no,batch_id,admin_id,enrollment_id,image,email,status,login_status','students use index (id)',$stud_cond,1);          
                            
                            if(!empty($userDetails)){
                                  if($userDetails[0]['status']=='1'){
                                    $brewers_strings = $this->random_strings(10);
                                    $sess_arr = array(
                                                'uid'=> $userDetails[0]['id'],
                                                'name'=> $userDetails[0]['name'],
                                                'role'=> $userDetails[0]['role'],
                                                'status'=> $userDetails[0]['status'],
                                                'admin_id' => $userDetails[0]['parent_id'],
                                                'profile_img' => $userDetails[0]['teach_image'],
                                                'email' => $userDetails[0]['email'],
                                                'mobile' => isset($userDetails[0]['contact_no']) ? $userDetails[0]['contact_no'] : '',
                                                'brewers_check' => $brewers_strings,
                                                'super_admin' => $userDetails[0]['super_admin'],
                                               
                                            );
                                        
                                    $url = '';
                                    $role_int = (int)$userDetails[0]['role'];
                                    if($role_int === 1){
                                        $url = base_url().'admin/dashboard';
                                    }else if($role_int === 3){
                                        $url = base_url().'teacher/dashboard';
                                        $extras = $this->teacher_session_extras_from_user_row($userDetails[0]);
                                        $sess_arr['subject_id'] = $extras['subject_id'];
                                        $sess_arr['batch_id'] = $extras['batch_id'];
                                    }
                
                                    $this->session->set_userdata($sess_arr);
                                    
                                    $this->deactivate_expired_courses_on_login((int) $userDetails[0]['id']);
                                   
                                    if($this->input->post('remember_me',TRUE)){	
                                        $cookie = setcookie("UML", base64_encode(urlencode(base64_encode($email))), time() + 86400, '/');
                                        $cookie = setcookie("SSD", "", time() - 3600, "/", "", true, true);
                                     }
                                     else{
                                        $cookie =setcookie("UML", base64_encode(urlencode(base64_encode($email))), time() - 86400, '/');
                                        $cookie = setcookie("SSD", "", time() - 3600, "/", "", true, true);
                                    }
                
                                    $resp = array('status'=>'1','msg'=>$this->lang->line('ltr_logged_msg'),'url'=>$url,'otp'=>'');
                                    
                                    // Clear failed attempts upon successful login
                                    $this->session->unset_userdata('failed_attempts');
                                    $this->session->unset_userdata('last_attempt_time');
                                    $this->loginthrottleservice->clear($login_identifier, $login_ip);
                                    
                                    $this->db_model->update_data_limit('users use index (id)',$this->security->xss_clean(array('token'=>1,'brewers_check'=>$brewers_strings)),array('id'=>$userDetails[0]['id']),1);
                                  }else{
                                    $resp = array('status' => '0','msg' =>$this->lang->line('ltr_contact_to_admin_msg'));
                                }
                              
                            }else if(!empty($studentDetails)){
                                if($studentDetails[0]['status']=='1'){
                                    $batch_details = $this->db_model->select_data('id,batch_name','batches use index (id)',array('status'=>1,'id'=>$studentDetails[0]['batch_id']),1);
                                    
                                //   if(!empty($batch_details)){
                                    $webDeviceId = $this->get_web_device_id();
                                    $webDeviceName = $this->get_web_device_name();
                                    $allowed = $this->Device_model->check_login_allowed($studentDetails[0]['id'], $webDeviceId, 1);

                                    if(isset($allowed['allowed']) && $allowed['allowed'] === false){
                                        // Recover from stale browser rows created by old web device-id logic.
                                        $this->Device_model->logout_device($studentDetails[0]['id'], null, 1);
                                        $allowed = $this->Device_model->check_login_allowed($studentDetails[0]['id'], $webDeviceId, 1);
                                    }

                                    if(isset($allowed['allowed']) && $allowed['allowed'] === false){
                                        $resp = array('status' => '0', 'msg' => $allowed['msg']);
                                    }else{
                                        $brewers_strings = $this->random_strings(10);
                                        $sess_arr = array(
                                            'uid'=> $studentDetails[0]['id'],
                                            'name'=> $studentDetails[0]['name'],
                                            'role'=> 'student',
                                            'mobile' => $studentDetails[0]['contact_no'],
                                            'admin_id' => $studentDetails[0]['admin_id'],
                                            'profile_img' => $studentDetails[0]['image'],
                                            'email' => $studentDetails[0]['email'],
                                            'batch_id' => $studentDetails[0]['batch_id'],
                                            'enrollment_id' => $studentDetails[0]['enrollment_id'],
                                            'brewers_check' => $brewers_strings,
                                        );
                
                                        $this->session->set_userdata($sess_arr);
                                        
                                        if($this->input->post('remember_me',TRUE)){	
                                            $cookie = setcookie("email", base64_encode($email), time() + 86400, '/');
                                            $cookie = setcookie("password", "", time() - 3600, "/", "", true, true);
                                        }
                                        else{
                                            $cookie =setcookie("email", base64_encode($email), time() - 86400, '/');
                                            $cookie = setcookie("password", "", time() - 3600, "/", "", true, true);
                                        }
                                        
                                        $this->db_model->update_data_limit('students use index (id)',$this->security->xss_clean(array('login_status'=>1,'token'=>1,'brewers_check'=>$brewers_strings)),array('id'=>$studentDetails[0]['id']),1);
                                        $this->Device_model->register_device(array(
                                            'student_id' => $studentDetails[0]['id'],
                                            'name' => $studentDetails[0]['name'],
                                            'contact_no' => $studentDetails[0]['contact_no'],
                                            'email' => $studentDetails[0]['email'],
                                            'device_os_version' => 'Browser',
                                            'device_name' => $webDeviceName,
                                            'device_id' => $webDeviceId,
                                            'token_hash' => hash('sha256', $brewers_strings),
                                            'app_version' => '',
                                            'is_web' => 1
                                        ));
                
                                        $next = $this->storefront_safe_shop_login_next($this->input->post('login_next', true));
                                        $redir = $next !== '' ? $next : base_url() . 'student/my-course';
                                        $resp = array('status'=>'1','msg'=>$this->lang->line('ltr_logged_msg'),'url'=>$redir,'otp'=>'0310');
                                        
                                        // Clear failed attempts upon successful student login
                                        $this->session->unset_userdata('failed_attempts');
                                        $this->session->unset_userdata('last_attempt_time');
                                        $this->loginthrottleservice->clear($login_identifier, $login_ip);
                                    }                   
                
                                  }else{
                                    $resp = array('status' => '0','msg' =>$this->lang->line('ltr_contact_to_admin_msg'));
                                }
                            }else{
                                // Track failed attempts
                                $attempts = $this->session->userdata('failed_attempts') ? $this->session->userdata('failed_attempts') : 0;
                                $this->session->set_userdata('failed_attempts', $attempts + 1);
                                $this->session->set_userdata('last_attempt_time', time());
                                if ($login_identifier !== '') {
                                    $this->loginthrottleservice->recordFailure($login_identifier, $login_ip);
                                }
                                $resp = array('status' => '0','msg' =>$this->lang->line('ltr_wrong_credentials_msg'));
                            }
                       
                    
                }else{
                    // Track failed attempts
                    $attempts = $this->session->userdata('failed_attempts') ? $this->session->userdata('failed_attempts') : 0;
                    $this->session->set_userdata('failed_attempts', $attempts + 1);
                    $this->session->set_userdata('last_attempt_time', time());
                    if ($login_identifier !== '') {
                        $this->loginthrottleservice->recordFailure($login_identifier, $login_ip);
                    }
                    $resp = array('status' => '0','msg' =>$this->lang->line('ltr_wrong_credentials_msg'));
                }
            }
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
     function register(){         
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('name',false)) && !empty($this->input->post('email',false)) && !empty($this->input->post('mobile',false)) && $this->input->post('password', false) !== null && $this->input->post('password', false) !== ''){    
                $name_raw = trim($this->input->post('name', false));
                $email    = strtolower(trim((string) $this->input->post('email', TRUE)));
                $mobile   = $this->input->post('mobile', false);
                $pass_plain    = trim((string) $this->input->post('password', false));
                $pass_confirm  = trim((string) $this->input->post('password_confirm', false));
                $admin_id = 1;

                // --- Security: Validate name field to prevent email injection ---
                // Strip any URLs (http/https/bit.ly etc)
                if (preg_match('#https?://#i', $name_raw) || preg_match('#bit\.ly|t\.co|goo\.gl|tinyurl#i', $name_raw)) {
                    echo json_encode(array('status' => '0', 'msg' => 'Invalid name. Please enter your real name.'), JSON_UNESCAPED_SLASHES);
                    return;
                }
                // Only allow letters, spaces, dots, hyphens, apostrophes (covers most real names worldwide incl. Indian names)
                if (!preg_match('/^[\p{L}\p{M}\s.\'\-]{2,80}$/u', $name_raw)) {
                    echo json_encode(array('status' => '0', 'msg' => 'Name must be 2-80 characters and contain only letters and spaces.'), JSON_UNESCAPED_SLASHES);
                    return;
                }
                // Validate email format
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    echo json_encode(array('status' => '0', 'msg' => 'Please enter a valid email address.'), JSON_UNESCAPED_SLASHES);
                    return;
                }
                // Validate mobile number (digits only, 7-15 chars)
                if (!preg_match('/^\+?[0-9]{7,15}$/', $mobile)) {
                    echo json_encode(array('status' => '0', 'msg' => 'Please enter a valid mobile number.'), JSON_UNESCAPED_SLASHES);
                    return;
                }
                $name = htmlspecialchars(strip_tags($name_raw), ENT_QUOTES, 'UTF-8');


                if (strlen($pass_plain) < 8) {
                    echo json_encode(array('status' => '0', 'msg' => 'Password must be at least 8 characters.'), JSON_UNESCAPED_SLASHES);
                    return;
                }
                if ($pass_plain !== $pass_confirm) {
                    echo json_encode(array('status' => '0', 'msg' => 'Passwords do not match.'), JSON_UNESCAPED_SLASHES);
                    return;
                }
                
                $prevRecd = $this->db->select('id')->from('students')->where('LOWER(TRIM(email))', $email)->limit(1)->get()->result_array();
                 $prevRecd_mobile = $this->db_model->select_data('id','students',array('contact_no'=>$mobile));   
                   
                //  Google Recaptcha V2 Integration 

                 $captcha_response = trim($this->input->post('g-recaptcha-response'));

                    if(empty($prevRecd)){

                        if(empty($prevRecd_mobile)){
                            $siteData = array();
                            $siteData['word_for_enroll'] = $this->common->enrollWord;
                            $data_arr['admin_id'] = $admin_id; 
                            $lastrecord = $this->db_model->select_data('id','students use index (id)',array('admin_id'=>$admin_id),1,array('id','desc'));             
                            if(!empty($lastrecord)){
                                $last_id = $lastrecord[0]['id'];
                            }else{
                                $last_id = 0;
                            }

                            $default_batch_id = 0;
                            $default_batch_row = null;
                            if (defined('NEX_DEFAULT_SELF_REGISTRATION_BATCH_ID') && (int) NEX_DEFAULT_SELF_REGISTRATION_BATCH_ID > 0) {
                                $try_bid = (int) NEX_DEFAULT_SELF_REGISTRATION_BATCH_ID;
                                $default_batch_row = $this->db_model->select_data('*','batches use index (id)',array('id'=>$try_bid,'admin_id'=>$admin_id,'status'=>1),1);
                                if (!empty($default_batch_row)) {
                                    $default_batch_id = (int) $default_batch_row[0]['id'];
                                }
                            }
                    
                            $enrolid = $siteData['word_for_enroll'].$admin_id.$last_id.rand(10,100);
                            $data_arr['name'] = $name;
                            $data_arr['email'] = $email;
                            if ($default_batch_id > 0) {
                                $data_arr['batch_id'] = (string) $default_batch_id;
                                $data_arr['multi_batch'] = json_encode(array((string) $default_batch_id));
                            } else {
                                $data_arr['batch_id'] = '';
                                $data_arr['multi_batch'] = json_encode(array(""));
                            }
                            $data_arr['login_status'] = 0;
                            $data_arr['added_by'] = 'student';
                            $data_arr['status'] = 1;
                            $data_arr['enrollment_id'] = $enrolid;
                            $data_arr['password'] = nex_hash_password($pass_plain);
                            $data_arr['admission_date'] = date('Y-m-d');
                            $data_arr['image']='student_img.png';
                            $data_arr['contact_no']=$mobile;
                            //update app version and login status
                            $data_arr['login_status']= 0;
                            $data_arr['last_login_app']= date("Y-m-d H:i:s");
                            $data_arr['app_version']= '';
                            $data_arr['token']= '';
                            $data_arr['ip_address'] = $this->input->ip_address();
                            $data_arr['google_token']= $captcha_response;
                            // print_r($data_arr);
                            // die();
                            $data_arr = $this->security->xss_clean($data_arr);
                            $ins = $this->db_model->insert_data('students',$data_arr);
                        
                            if($ins){
                                
                                $brewers_strings = $this->random_strings(10);
                                
                                $this->db_model->update_data_limit('students use index (id)',$this->security->xss_clean(array('login_status'=>1,'token'=>1,'brewers_check'=>$brewers_strings)),array('id'=>$ins),1);

                                if ($default_batch_id > 0 && !empty($default_batch_row)) {
                                    $brow = $default_batch_row[0];
                                    if (isset($brow['batch_type']) && (int) $brow['batch_type'] === 2) {
                                        $data_pay = $this->security->xss_clean(array(
                                            'student_id' => $ins,
                                            'batch_id' => $default_batch_id,
                                            'transaction_id' => '',
                                            'amount' => '',
                                            'admin_id' => $admin_id,
                                        ));
                                        $this->db_model->insert_data('student_payment_history', $data_pay);
                                        $this->db_model->update_data_limit('students use index (id)', array('payment_status' => 1), array('id' => $ins), 1);
                                    }
                                    $data_batch = $this->security->xss_clean(array(
                                        'student_id' => $ins,
                                        'batch_id' => $default_batch_id,
                                        'added_by' => 'student',
                                        'admin_id' => $admin_id,
                                    ));
                                    $this->db_model->insert_data('sudent_batchs', $data_batch);
                                }

                                $url = base_url().'login';
                                $built = $this->build_registration_welcome_email($name, $email, $enrolid, $url, true, '');
                                $this->SendMail($email, $built['subject'], $built['html']);
                                   
                                $arr = array('status'=>'1','msg'=>$this->lang->line('ltr_registered_msg'),'url'=>base_url().'login');
                            }
                        }else{
                          $arr = array(
                            'status'=>'0',
                            'msg'=>$this->lang->line('ltr_mobile_already_msg'));    
                        }  
                        
                    }else{
                        $arr = array(
                        'status'=>'0',
                        'msg'=>$this->lang->line('ltr_email_already_msg'));    
                    }
                 echo json_encode($arr,JSON_UNESCAPED_SLASHES);
            } else {
                echo json_encode(array(
                    'status' => '0',
                    'msg' => 'Please fill in all fields, including password and confirm password.',
                ), JSON_UNESCAPED_SLASHES);
            }
        
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    function email_template(){
        
        $this->load->view('frontend/email_template');
    }
    
    //  function sendLoginEmail($to='', $subject = '', $body = ''){
    //     $tos[] = array(
    //     'email' => $to,
    //     'name' => '',
    //     'type' => 'to'
    //     );
    //     $message = array(
    //     'html' => $body,	
    //     'subject' => $subject,
    //     'from_email' => $this->general_settings('smtp_mail'),
    //     'from_name' => 'E Academy',
    //     'to' =>$tos,
    //     ); 	   
    //     $POSTFIELDS = array(
    //     'key' => 'NtSxVXvKNB_5JQOjv5bFTw',
    //     'message' => $message
    //     );
        
    //     $ch = curl_init();
    //     curl_setopt($ch, CURLOPT_URL, 'https://mandrillapp.com/api/1.0/messages/send.json');
    //     curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    //     curl_setopt($ch, CURLOPT_POST, 1);
    //     curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($POSTFIELDS));

    //     $headers = array();
    //     $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    //     curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    //     return $result = curl_exec($ch);
    //     curl_close($ch);
       
        
    // }
function change_student_status(){
        if((int) $this->session->userdata('role') !== 1){
            http_response_code(403);
            echo '0';
            return;
        }
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('id',false))){
                $res = $this->db_model->update_data_limit('students use index (id)',$this->security->xss_clean(array('login_status'=>0)),array('id'=>$this->input->post('id',TRUE)),1);
                if($res)
                    echo '1';
                else    
                    echo '0';
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    
    function reset_password(){  
    
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('email',false))){
                $email = strtolower(trim((string) $this->input->post('email',TRUE)));
                $userDetails = $this->db->select('id,name,email')->from('users')->where('LOWER(TRIM(email))', $email)->limit(1)->get()->result_array();
                $studentDetails = $this->db->select('id,name,email')->from('students')->where('LOWER(TRIM(email))', $email)->limit(1)->get()->result_array();
                // echo $this->db->last_query();
                // print_r($studentDetails);
                if(!empty($userDetails)){
                    $this->load->library('email');
                    $frommail =$this->general_settings('smtp_mail');
                    $frompwd =$this->general_settings('smtp_pwd');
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
                    
                    $a=str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789');
                    $pwd = substr($a, 0, 5);
                    
                    $subj = 'Recover your account password '.$this->common->siteTitle;
                    $em_msg = 'Hi '.ucwords($userDetails[0]['name']).',<br/><br/>We have received your request to reset your account password.<br/><br/>Here is your new password : '.$pwd.'<br/><br/> This is an auto-generated email. Please do not reply to this email.';
                   
                    $from_email = $this->common->siteOwnerEmail;
                    $data['site_logo'] = $this->common->siteLogo;
                    $data['site_Name'] = $this->common->siteTitle;
                    $data['name'] = $userDetails[0]['name'];
                    $data['email'] =$email; 
    			    $data['password'] = $pwd;
    			    $data['link'] =base_url().'login';
    			    $data['status'] ='Reset';
    			    $data['productname'] =array();
                    $data['supportURL'] =$this->common->siteOwnerEmail;
    			    $em_msg= $this->load->view("frontend/email_template",$data,true);  
                    
                    $res=  $this->SendMail($email, $subj, $em_msg);
    
                    if($res){
                        $data = array( 
                            'password'=>nex_hash_password($pwd)
                        );
                        $this->db->where('id', (int)$userDetails[0]['id'])->update('users', $data);
    
                        $resp = array(
                            'status'=>'1',
                            'msg'=>'We\'ve sent an email to '.$email.'.',
                            'url'=>base_url('login') 
                        );
                    }
                    else{
                        $resp = array(
                            'status'=>'0',
                            'msg'=>$this->lang->line('ltr_something_msg')
                        );
                    }
                }else if(!empty($studentDetails)){
                    
                    $this->load->library('email');
                    $frommail =$this->general_settings('smtp_mail');
                    $frompwd =$this->general_settings('smtp_pwd');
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
                    
                    $a=str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789');
                    $pwd = substr($a, 0, 5);
                    
                    
                    $subj = 'Recover your account password '.$this->common->siteTitle;
                    $em_msg = 'Hi '.ucwords($studentDetails[0]['name']).',<br/><br/>We have received your request to reset your account password.<br/><br/>Here is your new password : '.$pwd.'<br/><br/> This is an auto-generated email. Please do not reply to this email.';
                    
                    $from_email = $this->common->siteOwnerEmail;
                    $data['site_logo'] = $this->common->siteLogo;
                    $data['site_Name'] = $this->common->siteTitle;
                    $data['name'] = $studentDetails[0]['name'];
                    $data['email'] =$email; 
    			    $data['password'] = $pwd;
    			    $data['link'] =base_url().'login';
    			    $data['status'] ='Reset';
    			    $data['productname'] =array();
                    $data['supportURL'] =$this->common->siteOwnerEmail;
    			    $em_msg= $this->load->view("frontend/email_template",$data,true);  
                    
                    $res=  $this->SendMail($email, $subj, $em_msg);
                   
                 
                    if($res==1){
                        $password = array( 
                            'password'=>nex_hash_password($pwd)
                        );
                        $this->db->where('id', (int)$studentDetails[0]['id'])->update('students', $password);
    
                        $resp = array(
                            'status'=>'1',
                            'msg'=>'We\'ve sent an email to '.$email.'.',
                            'url'=>base_url('login') 
                        );
                    }
                    else{
                        $resp = array(
                            'status'=>'0',
                            'msg'=>$this->lang->line('ltr_something_msg')
                        );
                    }
                }else{
                    $resp = array(
                        'status'=>'0',
                        'msg'=>$this->lang->line('ltr_email_not_exists_msg')
                    );
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
   
    function logout(){
      
        if($this->session->userdata('role') == 'student'){
            $studentId = $this->session->userdata('uid');
            $this->Device_model->logout_device($studentId, $this->get_web_device_id(), 1);
            $remaining = $this->Device_model->get_active_device_count($studentId);
            $nextLoginStatus = ($remaining > 0) ? 1 : 0;
            $this->db_model->update_data_limit('students use index (id)',$this->security->xss_clean(array('login_status'=>$nextLoginStatus)),array('id'=>$studentId),1);
        }
		if($this->session->all_userdata()){
            $this->session->sess_destroy();
		    header('Location:'. base_url('login'));
		}
	}
	
    function site_settings(){
        if((int) $this->session->userdata('role') !== 1){
            http_response_code(403);
            echo json_encode(array('status'=>'0','msg'=>'Unauthorized'));
            return;
        }
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('site_title',false))){
                /* Strip any inline HTML but DO NOT html_escape — otherwise plain
                 * text characters such as `&` (R&D), `<`, em-dashes inside a site
                 * description get double-encoded and then re-escape on display,
                 * which is what made the description appear to "not support
                 * dashes/commas/ampersands" on the public storefront. */
                $data_arr = html_purify($this->input->post(NULL, false));
                if(is_array($data_arr)){
                    foreach($data_arr as $kk => $vv){
                        if(is_string($vv)){
                            $data_arr[$kk] = html_entity_decode((string)$vv, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        }
                    }
                }
              
                if(isset($_FILES['site_logo']) && !empty($_FILES['site_logo']['name'])){
                    $logo = $this->upload_media('single',$_FILES,'./uploads/site_data/','site_logo');
                    if(is_array($logo)){
                        $resp = array('status'=>'2', 'msg' => $logo['msg']);
                       echo json_encode($resp,JSON_UNESCAPED_SLASHES); 
                      
                        die();
                    }else{
                        $data_arr['site_logo'] = $logo;
                    }
                }
                if(isset($_FILES['site_minilogo']) && !empty($_FILES['site_minilogo']['name'])){
                    $logo = $this->upload_media('single',$_FILES,'./uploads/site_data/','site_minilogo');
                    if(is_array($logo)){
                        $resp = array('status'=>'2', 'msg' => $logo['msg']);
                       echo json_encode($resp,JSON_UNESCAPED_SLASHES); 
                      
                        die();
                    }else{
                        $data_arr['site_minilogo'] = $logo;
                    }
                }
                if(isset($_FILES['site_loader']) && !empty($_FILES['site_loader']['name'])){
                    $loader = $this->upload_media('single',$_FILES,'./uploads/site_data/','site_loader');
                    if(is_array($loader)){
                        $resp = array('status'=>'2', 'msg' => $loader['msg']);
                        die();
                    }else{
                        $data_arr['site_loader'] = $loader;
                    }
                }
                if(isset($_FILES['site_favicon']) && !empty($_FILES['site_favicon']['name'])){
                    $favicon = $this->upload_media('single',$_FILES,'./uploads/site_data/','site_favicon');
                    if(is_array($favicon)){
                        $resp = array('status'=>'2', 'msg' => $favicon['msg']);
                        die();
                    }else{
                        $data_arr['site_favicon'] = $favicon;
                    }
                }
                
                $data_arr['enrollment_word'] = ucwords($data_arr['enrollment_word']);
                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->update_data_limit('site_details',$data_arr,array('id'=>1),1);
                if($ins){
                    $resp = array('status'=>'1', 'msg' =>$this->lang->line('ltr_site_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
	
	function payment_settings(){
        if((int) $this->session->userdata('role') !== 1){
            http_response_code(403);
            echo json_encode(array('status'=>'0','msg'=>'Unauthorized'));
            return;
        }
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $this->load->helper('storefront');
            storefront_ensure_schema($this);
            if ($this->input->post('storefront_payment_gateway', false) !== false
                || !empty($this->input->post('razorpay_key_id', false))
                || !empty($this->input->post('razorpay_secret_key', false))
                || !empty($this->input->post('currency_code'))
                || !empty($this->input->post('currency_converter_api'))
                || $this->input->post('zoho_client_id', false) !== false
                || $this->input->post('zoho_account_id', false) !== false) {
                $ins = true;
                $data_arr = html_escape(html_purify($this->input->post(NULL, false)));
                $currency_sym = array(
                                    'AED' => 'د.إ',
                                    'AFN' => '؋',
                                    'ALL' => 'L',
                                    'AMD' => 'AMD',
                                    'ANG' => 'ƒ',
                                    'AOA' => 'Kz',
                                    'ARS' => '$',
                                    'AUD' => '$',
                                    'AWG' => 'ƒ',
                                    'AZN' => 'AZN',
                                    'BAM' => 'KM',
                                    'BBD' => '$',
                                    'BDT' => '৳ ',
                                    'BGN' => 'лв.',
                                    'BHD' => '.د.ب',
                                    'BIF' => 'Fr',
                                    'BMD' => '$',
                                    'BND' => '$',
                                    'BOB' => 'Bs.',
                                    'BRL' => 'R$',
                                    'BSD' => '$',
                                    'BTC' => '฿',
                                    'BTN' => 'Nu.',
                                    'BWP' => 'P',
                                    'BYR' => 'Br',
                                    'BZD' => '$',
                                    'CAD' => '$',
                                    'CDF' => 'Fr',
                                    'CHF' => 'CHF',
                                    'CLP' => '$',
                                    'CNY' => '¥',
                                    'COP' => '$',
                                    'CRC' => '₡',
                                    'CUC' => '$',
                                    'CUP' => '$',
                                    'CVE' => '$',
                                    'CZK' => 'Kč',
                                    'DJF' => 'Fr',
                                    'DKK' => 'DKK',
                                    'DOP' => 'RD$',
                                    'DZD' => 'د.ج',
                                    'EGP' => 'EGP',
                                    'ERN' => 'Nfk',
                                    'ETB' => 'Br',
                                    'EUR' => '€',
                                    'FJD' => '$',
                                    'FKP' => '£',
                                    'GBP' => '£',
                                    'GEL' => 'ლ',
                                    'GGP' => '£',
                                    'GHS' => '₵',
                                    'GIP' => '£',
                                    'GMD' => 'D',
                                    'GNF' => 'Fr',
                                    'GTQ' => 'Q',
                                    'GYD' => '$',
                                    'HKD' => '$',
                                    'HNL' => 'L',
                                    'HRK' => 'Kn',
                                    'HTG' => 'G',
                                    'HUF' => 'Ft',
                                    'IDR' => 'Rp',
                                    'ILS' => '₪',
                                    'IMP' => '£',
                                    'INR' => '₹',
                                    'IQD' => 'ع.د',
                                    'IRR' => '﷼',
                                    'IRT' => 'تومان',
                                    'ISK' => 'kr.',
                                    'JEP' => '£',
                                    'JMD' => '$',
                                    'JOD' => 'د.ا',
                                    'JPY' => '¥',
                                    'KES' => 'KSh',
                                    'KGS' => 'сом',
                                    'KHR' => '៛',
                                    'KMF' => 'Fr',
                                    'KPW' => '₩',
                                    'KRW' => '₩',
                                    'KWD' => 'د.ك',
                                    'KYD' => '$',
                                    'KZT' => 'KZT',
                                    'LAK' => '₭',
                                    'LBP' => 'ل.ل',
                                    'LKR' => 'රු',
                                    'LRD' => '$',
                                    'LSL' => 'L',
                                    'LYD' => 'ل.د',
                                    'MAD' => 'د.م.',
                                    'MDL' => 'MDL',
                                    'MGA' => 'Ar',
                                    'MKD' => 'ден',
                                    'MMK' => 'Ks',
                                    'MNT' => '₮',
                                    'MOP' => 'P',
                                    'MRO' => 'UM',
                                    'MUR' => '₨',
                                    'MVR' => '.ރ',
                                    'MWK' => 'MK',
                                    'MXN' => '$',
                                    'MYR' => 'RM',
                                    'MZN' => 'MT',
                                    'NAD' => '$',
                                    'NGN' => '₦',
                                    'NIO' => 'C$',
                                    'NOK' => 'kr',
                                    'NPR' => '₨',
                                    'NZD' => '$',
                                    'OMR' => 'ر.ع.',
                                    'PAB' => 'B/.',
                                    'PEN' => 'S/.',
                                    'PGK' => 'K',
                                    'PHP' => '₱',
                                    'PKR' => '₨',
                                    'PLN' => 'zł',
                                    'PRB' => 'р.',
                                    'PYG' => '₲',
                                    'QAR' => 'ر.ق',
                                    'RMB' => '¥',
                                    'RON' => 'lei',
                                    'RSD' => 'дин.',
                                    'RUB' => '₽',
                                    'RWF' => 'Fr',
                                    'SAR' => 'ر.س',
                                    'SBD' => '$',
                                    'SCR' => '₨',
                                    'SDG' => 'ج.س.',
                                    'SEK' => 'kr',
                                    'SGD' => '$',
                                    'SHP' => '£',
                                    'SLL' => 'Le',
                                    'SOS' => 'Sh',
                                    'SRD' => '$',
                                    'SSP' => '£',
                                    'STD' => 'Db',
                                    'SYP' => 'ل.س',
                                    'SZL' => 'L',
                                    'THB' => '฿',
                                    'TJS' => 'ЅМ',
                                    'TMT' => 'm',
                                    'TND' => 'د.ت',
                                    'TOP' => 'T$',
                                    'TRY' => '₺',
                                    'TTD' => '$',
                                    'TWD' => 'NT$',
                                    'TZS' => 'Sh',
                                    'UAH' => '₴',
                                    'UGX' => 'UGX',
                                    'USD' => '$',
                                    'UYU' => '$',
                                    'UZS' => 'UZS',
                                    'VEF' => 'Bs F',
                                    'VND' => '₫',
                                    'VUV' => 'Vt',
                                    'WST' => 'T',
                                    'XAF' => 'Fr',
                                    'XCD' => '$',
                                    'XOF' => 'Fr',
                                    'XPF' => 'Fr',
                                    'YER' => '﷼',
                                    'ZAR' => 'R',
                                    'ZMW' => 'ZK',
                                    );
                if(!empty($_POST['razorpay_key_id'])){
					$data_arrk['velue_text'] =  trim($_POST['razorpay_key_id']);
					$data_arrk = $this->security->xss_clean($data_arrk);
					$ins = $this->db_model->update_data_limit('general_settings',$data_arrk,array('key_text'=>'razorpay_key_id'),1);
				}
				if(!empty($this->input->post('razorpay_secret_key'))){
					$data_arrs['velue_text'] = trim($_POST['razorpay_secret_key']);
					$data_arr = $this->security->xss_clean($data_arrs);
					$ins = $this->db_model->update_data_limit('general_settings',$data_arr,array('key_text'=>'razorpay_secret_key'),1);
				}
				if(!empty($this->input->post('currency_code'))){
					$data_arrpscc['velue_text'] = trim($_POST['currency_code']);
					$data_arr = $this->security->xss_clean($data_arrpscc);
				    $this->db_model->update_data_limit('general_settings',array('velue_text'=>$currency_sym[$_POST['currency_code']]),array('key_text'=>'currency_decimal_code'),1);
				    $this->db_model->update_data_limit('general_settings',$data_arr,array('key_text'=>'currency_code'),1);
				}
				
				if(!empty($this->input->post('currency_converter_api'))){
					$data_arrpsc['velue_text'] = trim($_POST['currency_converter_api']);
					$data_arr = $this->security->xss_clean($data_arrpsc);
				    $this->db_model->update_data_limit('general_settings',$data_arr,array('key_text'=>'currency_converter_api'),1);
				}
				$sg = trim((string)$this->input->post('storefront_payment_gateway', true));
				if ($sg === 'zoho' || $sg === 'razorpay') {
					$this->db_model->update_data_limit('general_settings', array('velue_text' => $sg), array('key_text' => 'storefront_payment_gateway'), 1);
				}
				$zoho_keys = array('zoho_account_id', 'zoho_client_id', 'zoho_client_secret', 'zoho_refresh_token', 'zoho_accounts_domain', 'zoho_payments_host');
				foreach ($zoho_keys as $zk) {
					if ($this->input->post($zk, false) !== false && $this->input->post($zk, false) !== null) {
						$zv = trim((string) $this->input->post($zk, true));
						$this->db_model->update_data_limit('general_settings', array('velue_text' => $zv), array('key_text' => $zk), 1);
					}
				}
                
                if($ins){
                    $resp = array('status'=>'1', 'msg' =>$this->lang->line('ltr_payment_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    function language_settings(){
        if((int) $this->session->userdata('role') !== 1){
            http_response_code(403);
            echo json_encode(array('status'=>'0','msg'=>'Unauthorized'));
            return;
        }
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('language_type',false))){
                $data_arr = html_escape(html_purify($this->input->post(NULL, false)));
                if(!empty($this->input->post('language_type'))){
					$data_arrp['velue_text'] = 'english';
					$data_arr = $this->security->xss_clean($data_arrp);
					$ins = $this->db_model->update_data_limit('general_settings',$data_arr,array('key_text'=>'language_name'),1);
				} 
				
                
                if($ins){
                    $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_language_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    function contact_settings(){
        if((int) $this->session->userdata('role') !== 1){
            http_response_code(403);
            echo json_encode(array('status'=>'0','msg'=>'Unauthorized'));
            return;
        }
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('address',false))){
                $data_arr = html_escape(html_purify($this->input->post(NULL, false)));
                $data_arr['address'] = preg_replace("/(<br\s*\/>\s*)+/", "<br /><br />", nl2br($data_arr['address']));
                $data_arr = $this->security->xss_clean($data_arr);			
                $ins = $this->db_model->update_data_limit('frontend_details',$data_arr,array('id'=>1),1);
                if($ins){
                    $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_contact_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function facility_settings(){
        if((int) $this->session->userdata('role') !== 1){
            http_response_code(403);
            echo json_encode(array('status'=>'0','msg'=>'Unauthorized'));
            return;
        }
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('faci_heading',false))){
                $data_arr = html_escape(html_purify($this->input->post(NULL, false)));
                $data_arr = $this->security->xss_clean($data_arr);			
                $ins = $this->db_model->update_data_limit('frontend_details',$data_arr,array('id'=>1),1);
                if($ins){
                    $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_facility_page_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function about_settings(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('abt_frst_heading',false))){
                $data_arr = html_escape(html_purify($this->input->post(NULL, false)));
               
                if(!empty($_FILES['abt_frst_img']['name']) || !empty($_FILES['abt_sec_img']['name']) || !empty($_FILES['abt_thrd_img']['name'])){
                    foreach($_FILES as $key => $value){
                        $image = $this->upload_media('single',$_FILES,'./uploads/site_data/',$key);
                        if(is_array($image)){
                            $resp = array('status'=>'2', 'msg' => $image['msg']);
                            die();
                        }else{
                            if(!empty($image)){
                                $data_arr[$key] = $image;
                            }
                        }
                    }
                }
    
                $data_arr['abt_frst_desc'] = preg_replace("/(<br\s*\/>\s*)+/", "<br /><br />", nl2br($data_arr['abt_frst_desc']));  
                $data_arr['abt_sec_desc'] = preg_replace("/(<br\s*\/>\s*)+/", "<br /><br />", nl2br($data_arr['abt_sec_desc']));   
                $data_arr['abt_thrd_desc'] = preg_replace("/(<br\s*\/>\s*)+/", "<br /><br />", nl2br($data_arr['abt_thrd_desc']));
                $data_arr = $this->security->xss_clean($data_arr);			
                $ins = $this->db_model->update_data_limit('frontend_details',$data_arr,array('id'=>1),1);
                if($ins){
                    $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_about_page_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function course_settings(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('sec_crse_sub_heading',false))){
                $data_arr = html_escape(html_purify($this->input->post(NULL, false)));     
                $data_arr['frst_crse_desc'] = preg_replace("/(<br\s*\/>\s*)+/", "<br /><br />", nl2br($data_arr['frst_crse_desc'])); $data_arr = $this->security->xss_clean($data_arr);      
                $ins = $this->db_model->update_data_limit('frontend_details',$data_arr,array('id'=>1),1);
                if($ins){
                    $resp = array('status'=>'1', 'msg' =>$this->lang->line('ltr_course_page_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function counter_settings(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('years_of_histry',false))){
                $data_arr = html_escape(html_purify($this->input->post(NULL, false)));
                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->update_data_limit('frontend_details',$data_arr,array('id'=>1),1);
                if($ins){
                    $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_home_page_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
        
    }

    function testimonial_settings(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('testi_heading',false))){
                $testimonial = array_combine(html_escape(html_purify($this->input->post('testi_stud',false))), html_escape(html_purify($this->input->post('testi_desc',false))));
                $ins = $this->db_model->update_data_limit('frontend_details',$this->security->xss_clean(array('testimonial'=>json_encode($testimonial),'testi_heading'=>html_escape(html_purify($this->input->post('testi_heading',false))),'testi_subheading'=>html_escape(html_purify($this->input->post('testi_subheading',false))))),array('id'=>1),1);
                if($ins){
                    $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_home_page_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function teacher_settings(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('no_of_teacher',false))){
                $data_arr = html_escape(html_purify($this->input->post(NULL, false))); 
                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->update_data_limit('frontend_details',$data_arr,array('id'=>1),1);
                if($ins){
                    $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_home_page_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    function client_btn_settings(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            
            $data_arr = html_escape(html_purify($this->input->post(NULL, false)));
            $prevClient = $this->db_model->select_data('client_imgs','frontend_details',array('id'=>1),1);
            
            if(isset($_FILES['client_imgs']) && !empty($_FILES['client_imgs']['name'][0])){
                $client_imgs = $this->upload_media('multiple',$_FILES,'./uploads/site_data/','client_imgs');
                if(is_array($client_imgs)){
                    $resp = array('status'=>'2', 'msg' => $client_imgs['msg']);
                    die();
                }else{
                    $data_arr['client_imgs'] = $client_imgs;
                    if(!empty($prevClient[0]['client_imgs'])){
                        $clients = json_decode($prevClient[0]['client_imgs'],true);
                        foreach($clients as $cln){
                            unlink(FCPATH.'uploads/site_data/'.$cln);
                        }
                    }
                }
            }
            $data_arr = $this->security->xss_clean($data_arr);
            $ins = $this->db_model->update_data_limit('frontend_details',$data_arr,array('id'=>1),1);
            if($ins){
                $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_home_page_updated_msg'));
            }else{
                $resp = array('status'=>'0');
            }
            echo json_encode($resp,JSON_UNESCAPED_SLASHES); 
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function selection_settings(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('selectn_heading',false))){
                $selection = array_combine(html_escape(html_purify($this->input->post('select_stud',false))), html_escape(html_purify($this->input->post('select_desc',false))));
                $ins = $this->db_model->update_data_limit('frontend_details',$this->security->xss_clean(array('selection'=>json_encode($selection),'selectn_heading'=>html_escape(html_purify($this->input->post('selectn_heading',false))),'selectn_subheading'=>html_escape(html_purify($this->input->post('selectn_subheading',false))))),array('id'=>1),1);
                if($ins){
                    $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_home_page_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function slider_settings(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('slider_heading',false))){
                $data_arr = html_escape(html_purify($this->input->post(NULL, false)));
                
                $data_arr = $this->security->xss_clean($data_arr);
                $descs = $data_arr['slider_desc'];
                unset($data_arr['slider_desc']);
                foreach($descs as $desc){
                    $data_arr['slider_desc'][] = preg_replace("/(<br\s*\/>\s*)+/", "<br /><br />", nl2br($desc));    
                }
                
                $prevDetails = $this->db_model->select_data('slider_details','frontend_details',array('id'=>1),1);
                
                if(isset($_FILES['slider_img']) && !empty($_FILES['slider_img']['name'])){
                    $slider_img = $this->upload_media('multiple',$_FILES,'./uploads/site_data/','slider_img',json_decode(base64_decode($data_arr['prev_slides']),true));
                    if(is_array($slider_img)){
                        $resp = array('status'=>'2', 'msg' => $slider_img['msg']);
                        die();
                    }else{
                        $data_arr['slider_img'] = json_decode($slider_img,true);
                    }
                }
                unset($data_arr['prev_slides']);
                $ins = $this->db_model->update_data_limit('frontend_details',array('slider_details'=>json_encode($data_arr)),array('id'=>1),1);
                if($ins){
                    $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_home_page_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    private function upload_media($noOfImg,$files,$path,$file,$prevslide = []){
        
        if($noOfImg == 'single'){
            $config['upload_path'] = $path;
			$config['allowed_types'] = 'jpeg|jpg|png|gif|ico|webp';
            $config['max_size']    = '10240';
            $filename = '';		
            $this->load->library('upload', $config);
            if(!empty($_FILES[$file]['name'])){
                if ($this->upload->do_upload($file)){
                    $uploadData = $this->upload->data();
                    $filename = $uploadData['file_name'];
                    return $filename;
                }else{
                    $resp = array('status'=>'2', 'msg' => $this->upload->display_errors());
                    return $resp;
                }
            }
        }else{
            $file_names = array();
            if(isset($_FILES) && !empty($_FILES[$file])){
                $fileArray = $_FILES;
                $count = count($_FILES[$file]['name']);
                unset($_FILES[$file]);
                
                $arr = [];
                $resp = '';
                for($i=0;$i<$count;$i++){
                        
                    $arr['name'] = $fileArray[$file]['name'][$i];
                    $arr['type'] = $fileArray[$file]['type'][$i];
                    $arr['tmp_name'] = $fileArray[$file]['tmp_name'][$i];
                    $arr['error'] = $fileArray[$file]['error'][$i];
                    $arr['size'] = $fileArray[$file]['size'][$i];
                    
                    $_FILES['newfile_'.$i] = $arr;
            
                    $config['upload_path'] = $path; 
                    $config['allowed_types'] = 'jpg|jpeg|png|docx|doc|pdf';
                    $config['max_size'] = '20480';
            
                    $this->load->library('upload',$config); 
                
                    if($this->upload->do_upload('newfile_'.$i)){
                        $uploadData = $this->upload->data();
                        $filename = $uploadData['file_name'];
                        $prevslide[$i] = $filename;
                    }else{
                        $resp = array('status'=>'2', 'msg' => $this->upload->display_errors());
                    }
                } 
                if(!empty($prevslide))
                    return json_encode($prevslide);
                else 
                    return $resp; 
            }
        } 
        
    }

    function timezone_settings(){
        if((int) $this->session->userdata('role') !== 1){
            http_response_code(403);
            echo json_encode(array('status'=>'0','msg'=>'Unauthorized'));
            return;
        }
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('timezone',false))){
                $data_arr = $this->input->post(NULL, TRUE);
                $data_arr = $this->security->xss_clean($data_arr);			
                $ins = $this->db_model->update_data_limit('site_details',$data_arr,array('id'=>1),1);
                if($ins){
                    $resp = array('status'=>'1', 'msg' =>$this->lang->line('ltr_timezone_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);   
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }
    }

    function enquiry_form(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('email',false))){
                $data_arr = html_escape(html_purify($this->input->post(NULL, false)));
                $data_arr['date'] = date('Y-m-d');
                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->insert_data('enquiry',$data_arr);
                if($ins){
                    $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_contact_send_updated_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }  
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
	
	function comment_form(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('email',false))){
                $data_arr['user_email'] =trim($this->input->post('email',false));
				$data_arr['admin_id'] = $this->db_model->select_data('*','users use index (id)',array('role'=>1),1)[0]['id'];
				$data_arr['blog_id'] =trim($this->input->post('blogId',false));
                if(!empty($this->input->post('name',false))){
					$data_arr['user_name'] =trim($this->input->post('name',false));
				}
				if(!empty($this->input->post('mobile',false))){
					$data_arr['user_mobile'] =trim($this->input->post('mobile',false));
				}
				if(!empty($this->input->post('message',false))){
					$data_arr['comments'] =trim($this->input->post('message',false));
				}
				if(!empty($this->session->userdata('uid'))){
					$data_arr['user_id'] =trim($this->session->userdata('uid'));
					$data_arr['user_role'] =trim($this->session->userdata('role'));
				}
				$data_arr['user_image'] = "student_img.png";
                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->insert_data('blog_comments',$data_arr);
                if($ins){
                    $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_comments_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }  
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    function comment_form_reply(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('email',false))){
                $data_arr['email'] =trim($this->input->post('email',false));
                //$data_arr['admin_id'] = $this->db_model->select_data('*','users use index (id)',array('role'=>1),1)[0]['id'];
                $data_arr['comment_id'] =trim($this->input->post('comment_id',false));
                if(!empty($this->input->post('name',false))){
                    $data_arr['name'] =trim($this->input->post('name',false));
                }
                if(!empty($this->input->post('mobile',false))){
                    $data_arr['mobile'] =trim($this->input->post('mobile',false));
                }
                if(!empty($this->input->post('message',false))){
                    $data_arr['reply'] =trim($this->input->post('message',false));
                }
                if(!empty($this->session->userdata('uid'))){
                    $data_arr['user_id'] =trim($this->session->userdata('uid'));
                   //$data_arr['user_role'] =trim($this->session->userdata('role'));
                }
                $data_arr['image'] = "student_img.png";
                $data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->insert_data('blog_comments_reply',$data_arr);
                if($ins){
                    $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_comments_msg'));
                }else{
                    $resp = array('status'=>'0');
                }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }  
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
	function enroll_check(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('email',false))){
               $check_email = $this->db_model->select_data('*','students',array('email'=>trim($_POST['email'])));
    		    $check_email_t = $this->db_model->select_data('*','users',array('email'=>trim($_POST['email'])));
            $check_mobile = $this->db_model->select_data('*','students',array('contact_no'=>trim($_POST['mobile'])));
    		    if(!empty($check_email_t)){
    		        $resp = array('status'=>'0','msg'=>$this->lang->line('ltr_email_already_msg'));
    		        echo json_encode($resp,JSON_UNESCAPED_SLASHES);
    		        die();
    		    }
            if(empty($check_email) && !empty($check_mobile)){
                $resp = array('status'=>'0','msg'=>$this->lang->line('ltr_mobile_already_msg'));
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                die();
            }
				
    		    if(!empty($check_email)){
    		        $check_batch = $this->db_model->select_data('*','sudent_batchs',array('student_id'=>$check_email[0]['id'],'batch_id'=>$_POST['batchId']));
    		        if(!empty($check_batch)){
    		            $resp = array('status'=>'0','msg'=>$this->lang->line('ltr_email_already_msg'));
    		        }else{
						$check_batch = $this->db_model->select_data('*','batches',array('id'=>$_POST['batchId']));
						if($check_batch[0]['batch_type']==1){
							$this->student_signUp($_POST['name'],$_POST['email'],$check_email[0]['mobile'],$_POST['batchId']);
							$resp = array('status'=>'2',);
						}else{
						    $payment_type = '1';
							$currency = $this->general_settings('currency_code');
							$url = base_url().'buy-now/'.$_POST['batchId'].'?email='.$_POST['email'].'&mobile='.$_POST['mobile'].'&name='.$_POST['name'];
							$data = array('name'=>$_POST['name'],
									  'email'=>$_POST['email'],
									  'mobile'=>$_POST['mobile'],
									  'batchId'=>$_POST['batchId'],
									  'currency'=>$currency,
									  'amount'=>($check_batch[0]['batch_offer_price']!='')?$check_batch[0]['batch_offer_price']:$check_batch[0]['batch_price'],
									  );
								
							$resp = array('status'=>'1','url'=>$url, 'data'=>$data,'payment_type'=>$payment_type);
						}
    		        }
    		    }else{
					$check_batch = $this->db_model->select_data('*','batches',array('id'=>$_POST['batchId']));
					if($check_batch[0]['batch_type']==1){
							$this->student_signUp($_POST['name'],$_POST['email'],$_POST['mobile'],$_POST['batchId']);
							$resp = array('status'=>'2',);
					}else{
						$payment_type = '1';
						$url = base_url().'buy-now/'.$_POST['batchId'].'?email='.$_POST['email'].'&mobile='.$_POST['mobile'].'&name='.$_POST['name'];
						$currency = $this->general_settings('currency_code');
						$data = array('name'=>$_POST['name'],
									  'email'=>$_POST['email'],
									  'mobile'=>$_POST['mobile'],
									  'batchId'=>$_POST['batchId'],
									  'currency'=>$currency,
									  'amount'=>($check_batch[0]['batch_offer_price']!='')?$check_batch[0]['batch_offer_price']:$check_batch[0]['batch_price']);
						$resp = array('status'=>'1','url'=>$url, 'data'=>$data,'payment_type'=>$payment_type);
					}
    		    }
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }  
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
	function razorPaySuccess(){
	    
		 if(!empty($_POST)){
			$admin_id =$this->db_model->select_data('id','users use index (id)',array('role'=>1),1)[0]['id'];
			$name = trim($_POST['name']);
			$email = trim($_POST['email']);
			$mobile = $_POST['mobile'];
			$batchId = $_POST['product_id'];
			$totalAmount = $_POST['totalAmount'];
			$razorpay_payment_id = $_POST['razorpay_payment_id'];
			$prevRecd = $this->db_model->select_data('id as studentId,email as userEmail,name as fullName,enrollment_id as enrollmentId,contact_no as mobile,app_version as versionCode, batch_id as batchId,admin_id as adminId,admission_date as admissionDate, image, token,multi_batch','students use index (id)',array('email'=>$email),1);
            $prevMobile = $this->db_model->select_data('id,email','students use index (id)',array('contact_no'=>$mobile),1);
            if(empty($prevRecd) && !empty($prevMobile)){
                $resp = array('status'=>'0','msg'=>$this->lang->line('ltr_mobile_already_msg'));
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                return;
            }
               
			if(empty($prevRecd)){
				$siteData = array();
				$siteData['word_for_enroll'] = $this->common->enrollWord;
				$data_arr['admin_id'] = $admin_id;            
				$data_arr['login_status'] = 0;
				$lastrecord = $this->db_model->select_data('id','students use index (id)',array('admin_id'=>$admin_id),1,array('id','desc'),'','','',array(array('students.admin_id',0)));
			
				if(!empty($lastrecord)){
					$last_id = $lastrecord[0]['id'];
				}else{
				    $last_id = 0;
				}
			
				$password = $siteData['word_for_enroll'].$admin_id.$last_id.rand(1000,5000);
				$enrolid = $siteData['word_for_enroll'].$admin_id.$last_id.rand(10,100);
				$data_arr['name'] = $name;
				$data_arr['email'] = $email;
				$data_arr['batch_id'] = $batchId;
				$data_arr['added_by'] = 'student';
				$data_arr['status'] = 1;
				$data_arr['enrollment_id'] = $enrolid;
				$data_arr['password'] = nex_hash_password($password);
				$data_arr['admission_date'] = date('Y-m-d');
				$data_arr['image']='student_img.png';
				$data_arr['contact_no']= $mobile;
				$data_arr['login_status']= 0;
				$data_arr['last_login_app']= date("Y-m-d H:i:s");
				 
				$data_arr = $this->security->xss_clean($data_arr);
				$ins = $this->db_model->insert_data('students',$data_arr);
				$arr = array('msg' => 'Payment successfully credited', 'status' => true);
				if($ins){
					$batch_type =$this->db_model->select_data('*','batches use index (id)',array('id'=>$batchId),1);
					if($batch_type[0]['batch_type']==2){
						if(!empty($totalAmount)){
							
						   $amount = $totalAmount;
						}
						
						$data_pay=array(
								   'student_id'=>$ins,
								   'batch_id'=>$batchId,
								   'mode'=> 'Razorpay',
								   'transaction_id'=> !empty($razorpay_payment_id)?$razorpay_payment_id:'',
								   'amount'=> !empty($amount)?$amount:'',
								   'admin_id'=>$_SESSION['admin_id'],
										);
						$data_pay = $this->security->xss_clean($data_pay);
						$insf = $this->db_model->insert_data('student_payment_history',$data_pay);
						
						$this->db_model->update_data_limit('students use index (id)',array('payment_status'=>1),array('id'=>$ins),1);
					}
					$session_arr['customerBatchName']= !empty($batch_type[0]['batch_name'])? trim($batch_type[0]['batch_name']):'';
					$session_arr['customerprice']= !empty($amount)? trim($amount):'';
					//batch asin
					$data_batch= array(
								 'student_id'=>$ins,
								 'batch_id'=>$batchId,
								 'added_by'=>'student',
								 'admin_id'=>$admin_id
										 );
				   $this->db_model->insert_data('sudent_batchs',$data_batch);
					// send email 
					
				   $title = $this->db_model->select_data('site_title','site_details','',1,array('id','desc'))[0]['site_title'];
					$subj = $title.'- '.$this->lang->line('ltr_credentials');
				$em_msg = $this->lang->line('ltr_hey').' '.ucwords($name).', '.$this->lang->line('ltr_congratulation').' <br/><br/>'.$this->lang->line('ltr_successfully_enrolled').'<br/><br/>'.$this->lang->line('ltr_login_details').'<br/><br/> '.$this->lang->line('ltr_enrolment_id').' : '.$enrolid.'<br/><br/>'.$this->lang->line('ltr_password').' : '.$password.'';
					@$this->SendMail($email, $subj, $em_msg);
					$this->session->set_userdata($session_arr);
				}
			}else{
			    
				$siteData = array();
				$data_arr['admin_id'] = $admin_id;
				$data_arr['login_status'] = 0;
				$last_id = $prevRecd[0]['studentId'] ;
				$enrolid = $prevRecd[0]['enrollmentId'];
				$data_arr['name'] = $name;
				$data_arr['batch_id'] = $batchId;
				$data_arr['added_by'] = 'student';
				$data_arr['status'] = 1;
		    	$data_arr['contact_no']= 	$prevRecd[0]['mobile'];
				$data_arr['login_status']= 0;
				$data_arr['last_login_app']= date("Y-m-d H:i:s");
				
				$data_arr = $this->security->xss_clean($data_arr);
				$this->db_model->update_data_limit('students',$data_arr,array('id'=>$last_id));
				
		        $arr = array('msg' => 'Payment successfully credited', 'status' => true);
				 //check batch type
				$batch_type =$this->db_model->select_data('*','batches use index (id)',array('id'=>$batchId),1);
			
                	$data[] = $batch_type[0]['admin_id'];
                    $tempArray = json_decode($prevRecd[0]['multi_batch']);
                    array_push($tempArray, $batch_type[0]['admin_id']);
                    $jsonData = json_encode($tempArray);
			     //   print_r($jsonData);
			     //   die();
			    $this->db_model->update_data_limit('students',array('students.multi_batch'=>$jsonData),array('id'=>$prevRecd[0]['studentId']));
				if($batch_type[0]['batch_type']==2){
					if(!empty($totalAmount)){
							
						   $amount = $totalAmount;
						}
					$data_pay=array(
							   'student_id'=>$last_id,
							   'batch_id'=>$batchId,
							    'mode'=> 'Razorpay',
							 //  'transaction_id'=> !empty($batchId)? $batchId:'',
							 'transaction_id'=> !empty($razorpay_payment_id)?$razorpay_payment_id:'',
							   'amount'=> !empty($amount)?$amount:'',
							 //  'admin_id'=>$_SESSION['admin_id'],
							    'admin_id'=>$batch_type[0]['admin_id'],
									);
					$data_pay = $this->security->xss_clean($data_pay);
					$insg = $this->db_model->insert_data('student_payment_history',$data_pay);
					
					$this->db_model->update_data_limit('students use index (id)',array('payment_status'=>1),array('id'=>$last_id),1);
					
				}
				$session_arr['customerBatchName']= !empty($batch_type[0]['batch_name'])? trim($batch_type[0]['batch_name']):'';
				$session_arr['customerprice']= !empty($amount)? trim($amount):'';
				//batch asin
				$data_batch= array(
								 'student_id'=>$last_id,
								 'batch_id'=>$batchId,
								 'added_by'=>'student',
								  'admin_id'=>$batch_type[0]['admin_id']
										 );
				$this->db_model->insert_data('sudent_batchs',$data_batch);
				// send email 
			   $title = $this->db_model->select_data('site_title','site_details','',1,array('id','desc'))[0]['site_title'];
				$subj = $title.'- '.$this->lang->line('ltr_thanks_msg');
					$em_msg = $this->lang->line('ltr_hey').' '.ucwords($name).', '.$this->lang->line('ltr_congratulations').' <br/><br/>'.$this->lang->line('ltr_successfully_enrolled_in').' '.$batch_type[0]['batch_name'].'<br/><br/>'.$this->lang->line('ltr_enjoy').'<br/><br/> '.$this->lang->line('ltr_thanks_msg').'<br/><br/>'.$this->lang->line('ltr_eacademy');
				@$this->SendMail($email, $subj, $em_msg);
				
				// $session_arr['customerId']= !empty($last_id)? trim($last_id):'';
				// $session_arr['customerPwd']= !empty($password)? trim($password):'';
				// $session_arr['customerBatchId']= !empty($batchId)? trim($batchId):'';
				$this->session->set_userdata($session_arr);
				
			}
			$resp = array('status'=>'1');
			echo json_encode($resp,JSON_UNESCAPED_SLASHES);
		 }
		    
	}
    
    function student_signUp($name='',$email='',$mobile='',$batchId=''){
           
            $batch_type = $this->db_model->select_data('*','batches use index (id)',array('id'=>$batchId),1);
			$admin_id = 1;
			$prevRecd = $this->db_model->select_data('multi_batch,id as studentId,email as userEmail,name as fullName,enrollment_id as enrollmentId,contact_no as mobile,app_version as versionCode, batch_id as batchId,admin_id as adminId,admission_date as admissionDate, image, token,admin_id','students use index (id)',array('email'=>$email),1);
            $prevMobile = $this->db_model->select_data('id,email','students use index (id)',array('contact_no'=>$mobile),1);
            if(empty($prevRecd) && !empty($prevMobile)){
                $resp = array('status'=>'0','msg'=>$this->lang->line('ltr_mobile_already_msg'));
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
                return;
            }
		  
            if(empty($prevRecd)){
				$siteData = array();
				$siteData['word_for_enroll'] = $this->common->enrollWord;
                $data_arr['admin_id'] = $admin_id;
				
				$data_arr['login_status'] = 0;
				$lastrecord = $this->db_model->select_data('id','students use index (id)',array('admin_id'=>$admin_id),1,array('id','desc'));             
				if(!empty($lastrecord)){
					$last_id = $lastrecord[0]['id'];
				}else{
					$last_id = 0;
				}
				$password = $siteData['word_for_enroll'].$admin_id.$last_id.rand(1000,5000);
				$enrolid = $siteData['word_for_enroll'].$admin_id.$last_id.rand(10,100);
				$data_arr['name'] = $name;
				$data_arr['email'] = $email;
				$data_arr['batch_id'] = $batchId;
				$data_arr['added_by'] = 'student';
				$data_arr['status'] = 1;
				$data_arr['enrollment_id'] = $enrolid;
				$data_arr['password'] = nex_hash_password($password);
				$data_arr['admission_date'] = date('Y-m-d');
				$data_arr['image']='student_img.png';
				$data_arr['contact_no']=$mobile;
				//update app version and login status
				$data_arr['login_status']= 0;
				$data_arr['last_login_app']= date("Y-m-d H:i:s");
				$data_arr = $this->security->xss_clean($data_arr);
                $ins = $this->db_model->insert_data('students',$data_arr);
				if($ins){
					//batch asin
					$data_batch= array(
								 'student_id'=>$ins,
								 'batch_id'=>$batchId,
								 'added_by'=>'student',
                                 'admin_id'=>$admin_id
										 );
				   $this->db_model->insert_data('sudent_batchs',$data_batch);
					// send email 
				   $title = $this->db_model->select_data('site_title','site_details','',1,array('id','desc'))[0]['site_title'];
					$subj = $title.'- '.$this->lang->line('ltr_credentials');
					$em_msg = $this->lang->line('ltr_hey').' '.ucwords($name).', '.$this->lang->line('ltr_congratulation').' <br/><br/>'.$this->lang->line('ltr_successfully_enrolled').'<br/><br/>'.$this->lang->line('ltr_login_details').'<br/><br/> '.$this->lang->line('ltr_enrolment_id').' : '.$enrolid.'<br/><br/>'.$this->lang->line('ltr_password').' : '.$password.'';
					$this->SendMail($email, $subj, $em_msg);
					  
				}
            }else{
				$siteData = array();
				$data_arr['login_status'] = 0;
				$last_id = $prevRecd[0]['studentId'];
				$enrolid = $prevRecd[0]['enrollmentId'];
				$password = $prevRecd[0]['password'];
				if($prevRecd[0]['admin_id']==0){
                    $data_arr['admin_id'] = $admin_id; 
				}
				$tempBid = json_decode($prevRecd[0]['batchId']);
                array_push($tempBid, $batch_type[0]['id']);
                $multi_batch_id = json_encode($tempBid);
                
                if($prevRecd[0]['multi_batch']==""){
                    $jsonData =  json_encode(["$admin_id"]);
                }else{
                    $data[] = $prevRecd[0]['admin_id'];
                    $tempArray = json_decode($prevRecd[0]['multi_batch']);
                    array_push($tempArray, $admin_id);
                    $jsonData = json_encode($tempArray);
                }
                // print_r($jsonData);
                // die;
				$data_arr['name'] = $name;
				$data_arr['batch_id'] = $multi_batch_id;
				$data_arr['added_by'] = 'student';
				$data_arr['status'] = 1;
				$data_arr['contact_no']=$prevRecd[0]['mobile'];
				$data_arr['login_status']= 0;
				$data_arr['last_login_app']= date("Y-m-d H:i:s");
			   
				$data_arr = $this->security->xss_clean($data_arr);
				$this->db_model->update_data_limit('students',$data_arr,array('id'=>$last_id));
				$this->db_model->update_with_increment('batches','no_of_student',array('id'=>$batchId),'plus',1);
			    
		       
			    $this->db_model->update_data_limit('students',array('students.multi_batch'=>$jsonData),array('id'=>$prevRecd[0]['studentId']));
			
				//batch asin
                $data_batch= array(
								 'student_id'=>$last_id,
								 'batch_id'=>$batchId,
								 'added_by'=>'student',
                                 'admin_id'=>$admin_id
										 );
				$this->db_model->insert_data('sudent_batchs',$data_batch);
				// send email 
			   $title = $this->db_model->select_data('site_title','site_details','',1,array('id','desc'))[0]['site_title'];
			   	
				$subj = $title.'- '.$this->lang->line('ltr_thanks_msg');
			    $em_msg = $this->lang->line('ltr_hey').' '.ucwords($name).', '.$this->lang->line('ltr_congratulations').' <br/><br/>'.$this->lang->line('ltr_successfully_enrolled_in').' '.$batch_type[0]['batch_name'].'<br/><br/>'.$this->lang->line('ltr_enjoy').'<br/><br/> '.$this->lang->line('ltr_thanks_msg').'<br/><br/>'.$this->lang->line('ltr_eacademy');
				$this->SendMail($email, $subj, $em_msg);
				  
			}
            
    }
	
    function load_moreGallery(){
        if( isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('limit',false))){
                $limit = array(3,$this->input->post('limit',TRUE));
                $html = '';
                $hasBannerLinkField = $this->db->field_exists('banner_link', 'gallery');
                $selectFields = 'image,title,video_url';
                if($hasBannerLinkField){
                    $selectFields .= ',banner_link';
                }
                $gallery = $this->db_model->select_data($selectFields,'gallery use index (id)',array('status'=>1,'type'=>$this->input->post('type',TRUE)),$limit,array('id','desc'));
            
                if(!empty($gallery)){
                    foreach($gallery as $gal){
                        if($this->input->post('type',TRUE) == 'Image'){
                            $bannerLink = ($hasBannerLinkField && !empty($gal['banner_link'])) ? trim($gal['banner_link']) : '';
                            $safeTitle = !empty($gal['title']) ? html_escape($gal['title']) : '';
                            $imageUrl = base_url('uploads/gallery/').$gal['image'];
                            $overlayAnchor = '<a class="gallery-popup-link" href="'.$imageUrl.'" title="'.$safeTitle.'"><span class="icofont-search-2"></span></a>';
                            if($bannerLink != ''){
                                $overlayAnchor = '<a href="'.html_escape($bannerLink).'" target="_blank" rel="noopener noreferrer" title="'.$safeTitle.'"><span class="icofont-link"></span></a>';
                            }
                            $html .= '<div class="col-lg-4 col-md-4 col-sm-6 col-12">
                                <div class="edu_porfolio_section">
                                    <img src="'.$imageUrl.'" alt="'.$safeTitle.'">
                                    <div class="edu_overlay">
                                        '.$overlayAnchor.'
                                    </div>
                                </div>
                            </div>';
                        }else{
                            $url = preg_replace("/\s*[a-zA-Z\/\/:\.]*youtube.com\/watch\?v=([a-zA-Z0-9\-_]+)([a-zA-Z0-9\/\*\-\_\?\&\;\%\=\.]*)/i","https://www.youtube-nocookie.com/embed/$1",$gal['video_url']);
                            $html .= '<div class="col-lg-6 col-md-6 col-sm-6 col-12">
                                <div class="edu_videoGallery_section">
                                    <iframe src="'.$url.'" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                                    <div class="edu_videoGalleryTitle">
                                        <h5>'.$gal['title'].'</h5>
                                    </div>
                                </div>
                            </div>';
                        }
                    }
                } 
                $resp = array('status'=>'1', 'html' =>$html);
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        }   
    }

    /**** Student Section Manage Start ****/

    function notice_table($id){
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
                $like = array('title',$post['search']['value']);
                $or_like = '';
            }else{
               $like = ''; 
               $or_like = ''; 
            }
            $admin_id = $this->session->userdata('admin_id');
            $cond = "admin_id = $admin_id AND status = 1";
            
            if($this->session->userdata('role') == 'student'){
                if($id == 'all'){
                    $cond .= " AND (notice_for = 'Student' OR notice_for = 'Both')";
                }else{
                    $cond .= " AND student_id = $id";
                }
            }else{
                if($id == 'all'){
                    $cond .= " AND (notice_for = 'Teacher' OR notice_for = 'Both')";
                }else{
                    $cond .= " AND teacher_id = $id";
                }
            }
            
            $notices = $this->db_model->select_data('title,description,date','notices use index (id)',$cond,$limit,array('id','desc'),$like,'','',$or_like);
    
            if(!empty($notices)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }
    
                foreach($notices as $not){
                    $dataarray[] = array(
                                $count,
                                html_escape($not['title']),
                                '<div class="notice-description-cell">'.$this->notice_description_html($not['description']).'</div>',
                                date('d-m-Y',strtotime($not['date']))
                            ); 
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('notices use index (id)',$cond,'','',$like,'','',$or_like);
    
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

    function notification_table($id){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $this->cleanup_old_notifications();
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
                $like = array('msg',$post['search']['value']);
                $or_like = '';
            }else{
               $like = ''; 
               $or_like = ''; 
            }
            $admin_id = $this->session->userdata('admin_id');

            $retention_cutoff = $this->db->escape(date('Y-m-d H:i:s', strtotime('-24 hours')));

            if($id === 'teacher'){
                $batch_ids = $this->session->userdata('batch_id');
                $teacher_batches = array();
                if(!empty($batch_ids)){
                    $batch_raw = trim((string)$batch_ids);
                    $decoded = @json_decode($batch_raw, true);
                    if(is_array($decoded)){
                        foreach($decoded as $b){
                            $b = trim((string)$b);
                            if($b !== ''){
                                $teacher_batches[] = $b;
                            }
                        }
                    }else if(strpos($batch_raw, ',') !== false){
                        $parts = array_filter(array_map('trim', explode(',', $batch_raw)));
                        foreach($parts as $b){
                            if($b !== ''){
                                $teacher_batches[] = $b;
                            }
                        }
                    }else if($batch_raw !== ''){
                        $teacher_batches[] = $batch_raw;
                    }
                }

                $teacher_batches = array_values(array_unique(array_filter($teacher_batches)));

                if(!empty($teacher_batches)){
                    $cond_parts = array();
                    foreach($teacher_batches as $tb){
                        $escaped_tb = $this->db->escape($tb);
                        $escaped_like = $this->db->escape_like_str($tb);
                        $cond_parts[] = "batch_id = ".$escaped_tb;
                        $cond_parts[] = "batch_id LIKE '%\"".$escaped_like."\"%'";
                        $cond_parts[] = "batch_id LIKE '".$escaped_like.",%'";
                        $cond_parts[] = "batch_id LIKE '%,".$escaped_like."'";
                        $cond_parts[] = "batch_id LIKE '%,".$escaped_like.",%'";
                    }
                    $teacher_cond = '('.implode(' OR ', $cond_parts).') AND time >= '.$retention_cutoff;
                    $notify = $this->db_model->select_data('notification_type,msg,time,url,batch_id','notifications use index (id)',$teacher_cond,$limit,array('id','desc'),$like,'','',$or_like);
                }else{
                    $notify = array();
                }
            }else{
                $student_batch_id = trim((string)$this->session->userdata('batch_id'));
                $notify_cond_parts = array();
                $notify_cond_parts[] = 'student_id = '.$this->db->escape($id);
                $notify_cond_parts[] = 'student_id = 0';
                $notify_cond_parts[] = "student_id = ''";
                $notify_cond_parts[] = 'student_id IS NULL';

                if($student_batch_id !== ''){
                    $escaped_batch = $this->db->escape($student_batch_id);
                    $escaped_like = $this->db->escape_like_str($student_batch_id);
                    $notify_cond_parts[] = 'batch_id = '.$escaped_batch;
                    $notify_cond_parts[] = "batch_id LIKE '%\"".$escaped_like."\"%'";
                    $notify_cond_parts[] = "batch_id LIKE '".$escaped_like.",%'";
                    $notify_cond_parts[] = "batch_id LIKE '%,".$escaped_like."'";
                    $notify_cond_parts[] = "batch_id LIKE '%,".$escaped_like.",%'";
                    $notify_cond_parts[] = "batch_id = ''";
                    $notify_cond_parts[] = 'batch_id IS NULL';
                }

                $notify = $this->db_model->select_data('notification_type,msg,time,url,batch_id','notifications use index (id)','('.implode(' OR ', array_unique($notify_cond_parts)).') AND time >= '.$retention_cutoff,$limit,array('id','desc'),$like,'','',$or_like);
            }

            if(!empty($notify)){
                $role = $this->session->userdata('role');
                if($role == '1'){  
                    $profile = 'admin';
                }

                foreach($notify as $not){
                    $sec = strtotime( $not['time']);  
                    $newdate = date ("d-m-Y H:i", $sec);  
                    $newDate = $newdate . ":00";  
                   
                    $dataarray[] = array(
                                $count,
                                $not['notification_type'],
                               $not['msg'],
                               $newDate,
                            '<p class="actions_wrap"><a href="'.base_url($not['url']).'" target="_blank" class="btn_view"><i class="fa fa-eye"></i></a>'

                            ); 
                    $count++;
                }
    
                if($id === 'teacher'){
                    if(!empty($teacher_batches)){
                        $count_cond_parts = array();
                        foreach($teacher_batches as $tb){
                            $escaped_tb = $this->db->escape($tb);
                            $escaped_like = $this->db->escape_like_str($tb);
                            $count_cond_parts[] = "batch_id = ".$escaped_tb;
                            $count_cond_parts[] = "batch_id LIKE '%\"".$escaped_like."\"%'";
                            $count_cond_parts[] = "batch_id LIKE '".$escaped_like.",%'";
                            $count_cond_parts[] = "batch_id LIKE '%,".$escaped_like."'";
                            $count_cond_parts[] = "batch_id LIKE '%,".$escaped_like.",%'";
                        }
                        $recordsTotal = $this->db_model->countAll('notifications use index (id)','('.implode(' OR ', $count_cond_parts).') AND time >= '.$retention_cutoff,'',$like,'','',$or_like);
                    }else{
                        $recordsTotal = 0;
                    }
                }else{
                    $student_batch_id = trim((string)$this->session->userdata('batch_id'));
                    $count_cond_parts = array();
                    $count_cond_parts[] = 'student_id = '.$this->db->escape($id);
                    $count_cond_parts[] = 'student_id = 0';
                    $count_cond_parts[] = "student_id = ''";
                    $count_cond_parts[] = 'student_id IS NULL';

                    if($student_batch_id !== ''){
                        $escaped_batch = $this->db->escape($student_batch_id);
                        $escaped_like = $this->db->escape_like_str($student_batch_id);
                        $count_cond_parts[] = 'batch_id = '.$escaped_batch;
                        $count_cond_parts[] = "batch_id LIKE '%\"".$escaped_like."\"%'";
                        $count_cond_parts[] = "batch_id LIKE '".$escaped_like.",%'";
                        $count_cond_parts[] = "batch_id LIKE '%,".$escaped_like."'";
                        $count_cond_parts[] = "batch_id LIKE '%,".$escaped_like.",%'";
                        $count_cond_parts[] = "batch_id = ''";
                        $count_cond_parts[] = 'batch_id IS NULL';
                    }

                    $recordsTotal = $this->db_model->countAll('notifications use index (id)','('.implode(' OR ', array_unique($count_cond_parts)).') AND time >= '.$retention_cutoff,'',$like,'','',$or_like);
                }
    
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
    
    function extraclass_table(){
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
            $get = $this->input->get(NULL,TRUE);
            $like= array('batch_id','"'.$this->session->userdata('batch_id').'"');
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
                $like = array('extra_classes.description',$post['search']['value']);
            }
    
            $cond = array('extra_classes.admin_id'=>$this->session->userdata('admin_id'),'extra_classes.date <= '=>date('Y-m-d',strtotime("-1 days")));
    
            if(isset($get['date'])){
                if($get['date']!=''){ 
                    $cond =   array('extra_classes.admin_id'=>$this->session->userdata('admin_id'),'extra_classes.date'=>date('Y-m-d',strtotime($get['date'])));
                }
            }
    
            $classes = $this->db_model->select_data('extra_classes.*,users.name','extra_classes use index (id)',$cond,$limit,array('id','desc'),$like,array('users','users.id = extra_classes.teacher_id'),'');
            
            if(!empty($classes)){
                
                foreach($classes as $cls){
                    
                    $descriptionWord =$this->readMoreWord($cls['description'], 'Description');
                    $dataarray[] = array(
                        $count,
                        date('d-m-Y',strtotime($cls['date'])),
                        date('h:i A',strtotime($cls['start_time'])).' - '.date('h:i A',strtotime($cls['end_time'])),
                        '<p class="descParaCls">'.$descriptionWord.'</p>',
                        $cls['name'],
                    ); 
    
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('extra_classes use index (id)',$cond,'','',$like,'','');
    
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

    function homewrok_table(){
     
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
                $like = array('homeworks.description',$post['search']['value']);
            }else{
               $like = ''; 
            }
    
            // $cond = array('homeworks.admin_id'=>$this->session->userdata('admin_id'),'homeworks.date >= '=>date('Y-m-d'),'homeworks.batch_id'=>$this->session->userdata('batch_id'));
            $cond = array('homeworks.date >= '=>date('Y-m-d'),'homeworks.batch_id'=>$this->session->userdata('batch_id'));
             
            if(isset($get['date'])){
                if($get['date']!=''){ 
                    $cond =   array('homeworks.admin_id'=>$this->session->userdata('admin_id'),'homeworks.date'=>date('Y-m-d',strtotime($get['date'])),'homeworks.batch_id'=>$this->session->userdata('batch_id'));
                }
            }
    
            $homewrk = $this->db_model->select_data('homeworks.*,users.name,subjects.subject_name','homeworks use index (id)',$cond,$limit,array('id','desc'),$like,array('multiple',array(array('users','users.id = homeworks.teacher_id'),array('subjects','subjects.id = homeworks.subject_id'))),'');
    // print_r($homewrk);die;
            if(!empty($homewrk)){
                
                foreach($homewrk as $hw){
                    $descriptionWord =$this->readMoreWord($hw['description'], 'Description');
                    $dataarray[] = array(
                        $count,
                        date('d-m-Y',strtotime($hw['date'])),
                        $hw['subject_name'],
                        '<p class="descParaCls">'.$descriptionWord.'</p>',
                        $hw['name'],
                    ); 
    
                    $count++;
                }
    
                $recordsTotal = $this->db_model->countAll('homeworks use index (id)',$cond,'','',$like,'','');
    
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

    function get_paper_details(){
     
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            if(!empty($this->input->post('id',false))){
                $timezoneDB = $this->db_model->select_data('timezone','site_details',array('id'=>1));
                $stime = date("h:i:s");
               
                if(isset($timezoneDB[0]['timezone']) && !empty($timezoneDB[0]['timezone'])){
                    date_default_timezone_set($timezoneDB[0]['timezone']);
                }
                
                $this->load->helper(array('test_platform','exam_advanced'));
                nexedu_test_platform_ensure_schema($this->db);
                $paperDetails = $this->db_model->select_data('*','exams use index (id)',array('id'=>$this->input->post('id',TRUE)),1);
                if(!empty($paperDetails)){
                    $paperDetails[0] = nexedu_exam_advanced_row_defaults($paperDetails[0]);
                }
                if(!empty($paperDetails)){
                    if($this->input->post('paper_type',TRUE) == 'practice'){
                        $maxa = isset($paperDetails[0]['max_attempts']) ? $paperDetails[0]['max_attempts'] : null;
                        if($maxa !== null && (string)$maxa !== '' && (int)$maxa > 0){
                            $done = $this->db_model->countAll('practice_result', array(
                                'student_id' => $this->session->userdata('uid'),
                                'admin_id' => $this->session->userdata('admin_id'),
                                'paper_id' => (int)$paperDetails[0]['id'],
                            ));
                            if((int)$done >= (int)$maxa){
                                echo json_encode(array('status'=>'0', 'html'=>'', 'totalTime'=>0, 'msg'=>'You have reached the maximum attempts allowed for this practice test.'), JSON_UNESCAPED_SLASHES);
                                return;
                            }
                        }
                    }
                    if($this->input->post('paper_type',TRUE) == 'practice'){
                        $instructions = '<li>'.$this->lang->line('ltr_all_questions_com').'</li>
                            <li>'.$this->lang->line('ltr_there_will_be_one').$paperDetails[0]['marking_parcent'].' %'.$this->lang->line('ltr_there_will_be_two').'</li>
                            <li>'.$this->lang->line('ltr_please_do_not').'</li>
                            <li>'.$this->lang->line('ltr_please_read').'</li>';
                        $timeRemain = '<p><span class="edu_paper_smallinfo">'.$this->lang->line('ltr_remaining_time').' : </span><span id="timer"> '.$this->lang->line('ltr_min').'</span></p>';
                        $totalTime = $paperDetails[0]['time_duration'];
                    }else{
                        
                        $current_time = date('Y-m-d H:i:s');
                        $start_time = $paperDetails[0]['mock_sheduled_date'].' '.$paperDetails[0]['mock_sheduled_time'];
                        $end_time =  date('Y-m-d H:i:s', strtotime($start_time.' +'.$paperDetails[0]['time_duration'].' minutes'));
                        
                        if($current_time < $end_time){
                            $time_diff = strtotime($end_time) - time();
                            $remaining_time = ($time_diff/60);
                        }else{
                            $remaining_time = '0';
                        }
                        $totalTime = $remaining_time;
                        $timeRemain = '<p><span class="edu_paper_smallinfo">'.$this->lang->line('ltr_remaining_time').' : </span><span id="timer"> '.$this->lang->line('ltr_min').'</span></p>';
                       
                        $instructions = '<li>'.$this->lang->line('ltr_all_questions_com').'</li>
                            <li>'.$this->lang->line('ltr_there_will_be_one').$paperDetails[0]['marking_parcent'].' %'.$this->lang->line('ltr_there_will_be_two').'</li>
                            <li>'.$this->lang->line('ltr_please_do_not').'</li>
                            <li>'.$this->lang->line('ltr_on_time_completion').'</li>
                            <li>'.$this->lang->line('ltr_on_time_completion').'</li>';
                    }
                    // $question_marks = [];
                    // foreach(json_decode($_POST['question_ids']) as $value){
                    //     $prevData_question = $this->db_model->select_data('id,question_mask','questions use index (id)',array('id'=>$value),1);
                    //     array_push($question_marks,$prevData_question[0]['question_mask']);
                    // }
                    $html = ' <!------- Paper Selecion Start -------->
                    <div class="sectionHolder mb_30">
                        <div class="edu_main_wrapper">
                            <h4 class="edu_sub_title padderTop10">'.$this->lang->line('ltr_instructions').'</h4>
                            <ol class="paper_instructions">
                            '.$instructions.'
                            </ol>
                        </div>
                    </div>
                    <!------- Question Papre Start -------->
                    <div class="edu_main_wrapper question_paper_wrapper nex-mock-test-mobile">
                        <div class="question_paper_inner">
                            <div class="question_paper_header">
                                <div class="row">
                                    <div class="col-lg-6 col-md-6 col-sm-12 col-12 ">
                                        <div class="edu_paper_info">
                                            <p><span class="edu_paper_smallinfo">'.$this->lang->line('ltr_paper').' : </span>'.$paperDetails[0]['name'].'</p>
                                            <p><span class="edu_paper_smallinfo">'.$this->lang->line('ltr_total_questions').' : </span>'.$paperDetails[0]['total_question'].'</p>
                                            <p><span class="edu_paper_smallinfo">Total Marks : </span>'.$paperDetails[0]['total_marks'].'</p>
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6 col-sm-12 col-12">
                                            <div class="edu_paper_info">
                                            '.$timeRemain.'<p><span class="edu_paper_smallinfo">'.$this->lang->line('ltr_remaining_questions').': </span><span class="remainingQuest">'.$paperDetails[0]['total_question'].'</span></p>
                                        </div>
                                    </div>
                                </div>
                            </div>';
                    $this->load->helper('exam_sections');
                    exam_sections_ensure_schema($this->db);
                    $questions = json_decode($paperDetails[0]['question_ids'], true);
                    if (!is_array($questions)) {
                        $questions = array();
                    }
                    $sections_raw = isset($paperDetails[0]['sections_json']) ? $paperDetails[0]['sections_json'] : '';
                    $pack = exam_sections_flatten_questions($this->db_model, $questions, $sections_raw, (int)$paperDetails[0]['format'], $this);
                    $questionData = $pack['questions'];
                    $sectionMarkers = isset($pack['sectionMarkers']) ? $pack['sectionMarkers'] : array();

                    $html .= $this->nexedu_build_exam_question_overview_html($questionData, $sectionMarkers);
                    $html .= '<div class="question_paper_body">';

                    $html .= '<style>
.nex-exam-overview { position: sticky; top: 0; z-index: 40; background: #ffffff; border: 1px solid #e3eaf2; border-radius: 12px; padding: 10px 12px; margin-bottom: 14px; box-shadow: 0 1px 3px rgba(15,23,42,.06); }
.nex-exam-overview .nex-overview-toggle { width: 100%; border: 1px solid #1565c0; background: #e3f2fd; color: #0d47a1; border-radius: 10px; padding: 10px 12px; font-weight: 700; cursor: pointer; font-size: 15px; }
.nex-exam-overview .nex-overview-panel { margin-top: 10px; max-height: 320px; overflow-y: auto; padding: 6px 2px 2px; }
.nex-exam-overview .nex-overview-tabs { display: flex; gap: 8px; margin-bottom: 10px; flex-wrap: wrap; }
.nex-exam-overview .nex-overview-tab { border: 1px solid #bbdefb; background: #f5fbff; color: #0d47a1; border-radius: 8px; padding: 6px 10px; font-weight: 700; cursor: pointer; font-size: 12px; }
.nex-exam-overview .nex-overview-tab.active { background: #1565c0; border-color: #1565c0; color: #fff; }
.nex-exam-overview .nex-overview-pane { display: none; }
.nex-exam-overview .nex-overview-pane.active { display: block; }
.nex-exam-overview .nex-ov-section-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; }
.nex-exam-overview .nex-ov-sec-chip { border: 1px solid #d1d9e0; background: #fff; color: #1f2937; border-radius: 999px; padding: 5px 10px; font-size: 12px; font-weight: 600; cursor: pointer; }
.nex-exam-overview .nex-ov-sec-chip.active { background: #e8f1ff; border-color: #1565c0; color: #0d47a1; }
.nex-exam-overview .nex-ov-sec-label { font-size: 13px; font-weight: 700; color: #37474f; margin: 10px 0 6px; }
.nex-exam-overview .nex-ov-pill-row { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 4px; }
.nex-exam-overview .nex-q-pill { min-width: 40px; padding: 8px 10px; border-radius: 10px; border: 1px solid #cfd8dc; background: #ffffff; cursor: pointer; font-weight: 700; font-size: 14px; color: #263238; line-height: 1; }
.nex-exam-overview .nex-q-pill.answered { background: #e8f5e9; border-color: #66bb6a; color: #1b5e20; }
.nex-exam-overview .nex-q-pill.bookmarked { background: #fff8e1; border-color: #f9a825; color: #5d4037; }
.nex-exam-overview .nex-q-pill.current { outline: 3px solid #1565c0; outline-offset: 1px; }
@media (min-width: 992px) {
  .nex-exam-overview .nex-overview-panel { max-height: 320px; }
}
.nex-mock-test-mobile .edu_single_question_wrap { margin-bottom: 18px; }
.nex-mock-test-mobile .edu_question_options ol { padding-left: 0; list-style: none; margin: 0; }
.nex-mock-test-mobile .edu_question_options li label { display: block; padding: 12px 14px; margin-bottom: 10px; border-radius: 12px; border: 1px solid #dbe7f3; background: #fafcfe; font-size: 16px; line-height: 1.45; -webkit-tap-highlight-color: transparent; }
.nex-mock-test-mobile .edu_question_options input[type=radio] { width: 18px; height: 18px; vertical-align: middle; margin-right: 10px; flex-shrink: 0; }
.nex-mock-test-mobile .edu_single_question p { font-size: 16px; line-height: 1.5; word-break: break-word; }
.nex-mock-test-mobile .edu_single_question .question-tools { display: inline-flex; gap: 8px; margin-left: 10px; vertical-align: middle; }
.nex-mock-test-mobile .edu_single_question .bookmarkQuestionBtn { border: 1px solid #f3d28a; background: #fffaf0; color: #8a5a00; border-radius: 8px; padding: 4px 8px; font-size: 12px; font-weight: 700; }
.nex-mock-test-mobile .edu_single_question .bookmarkQuestionBtn.active { background: #f9a825; color: #fff; border-color: #f9a825; }
.nex-mock-test-mobile .nex-section-banner { background: linear-gradient(90deg,#e3f2fd 0%,#ffffff 100%); border: 1px solid #bbdefb; border-radius: 12px; padding: 12px 14px; margin: 18px 0 14px; font-weight: 700; color: #0d47a1; font-size: 1rem; }
.nex-mock-test-mobile .nex-section-banner small { display: block; font-weight: 400; color: #546e7a; margin-top: 6px; font-size: 0.9rem; line-height: 1.4; white-space: pre-wrap; }
@media (max-width: 576px) {
  .nex-mock-test-mobile .question_paper_header .row > div { margin-bottom: 10px; }
  .nex-mock-test-mobile .edu_btn_wrapper .edu_admin_btn { width: 100%; padding: 14px 18px; font-size: 16px; }
}
</style>';
                    $html .= '<div class="edu_question_section">';
                    $flatIdx = 0;
                    $i = 1;
                    $openOl = false;
                    if (!empty($questionData)) {
                        foreach ($questionData as $ques) {
                            foreach ($sectionMarkers as $mk) {
                                if ((int)$mk['start'] === $flatIdx && ($mk['title'] !== '' || $mk['instruction'] !== '')) {
                                    if ($openOl) {
                                        $html .= '</ol>';
                                        $openOl = false;
                                    }
                                    $html .= '<div class="nex-section-banner">'.html_escape($mk['title']);
                                    if ($mk['instruction'] !== '') {
                                        $html .= '<small>'.nl2br(html_escape($mk['instruction'])).'</small>';
                                    }
                                    $html .= '</div><ol start="'.$i.'">';
                                    $openOl = true;
                                    break;
                                }
                            }
                            if (!$openOl) {
                                $html .= '<ol start="'.$i.'">';
                                $openOl = true;
                            }
                            $secLabel = $this->nexedu_overview_section_label_for_flat_index($flatIdx, $sectionMarkers);
                            if ($secLabel === '') {
                                $secLabel = 'Questions';
                            }
                            $html .= '<li>
                                                    <div class="edu_single_question_wrap questionDesrpWrap" id="exam-q-'.$i.'" data-q="'.$i.'" data-id="'.$ques['id'].'" data-ans="'.$ques['answer'].'" data-section="'.html_escape($secLabel).'" data-bookmarked="0">
                                                        <div class="edu_single_question">
                                                            <p><span>'.$i.'.</span>'.$ques['question'].'
                                                            <span class="question-tools">
                                                                <button type="button" class="bookmarkQuestionBtn" data-q="'.$i.'" title="Bookmark question">Bookmark</button>
                                                            </span>
                                                            </p>
                                                            <span class="Question_marks">'.$ques['question_mask'].' Marks</span>
                                                            <div class="edu_rest_btn resetAnswer"><a href="javascript:void(0)"><i class="icofont-ui-reply"></i></a>
                                                            </div>
                                                        </div>
                                                        <div class="edu_question_options">
                                                            <ol>';
                            $options = json_decode($ques['options'], true);
                            $letters = array('A', 'B', 'C', 'D', 'E', 'F', 'G', 'H');
                            $pairs = array();
                            if (is_array($options)) {
                                foreach ($options as $oi => $op) {
                                    if (!isset($letters[$oi])) {
                                        break;
                                    }
                                    $pairs[] = array('letter' => $letters[$oi], 'text' => $op);
                                }
                            }
                            if (!empty($pairs) && !empty($paperDetails[0]['shuffle_options'])) {
                                shuffle($pairs);
                            }
                            foreach ($pairs as $pair) {
                                $html .= '<li><label><input type="radio" name="options_'.$i.'" value="'.$pair['letter'].'" class="questionOptionRad">&nbsp;'.$pair['text'].'</label></li> ';
                            }
                            $html .= '</ol>
                                                    </div>
                                                </div>
                                            </li>';
                            $i++;
                            $flatIdx++;
                        }
                    }
                    if ($openOl) {
                        $html .= '</ol>';
                    }
                    $html .= '</div>
                            </div>
                            <div class="question_paper_footer">
                                <div class="edu_btn_wrapper">
                                    <form method="post">
                                        <input type="hidden" name="paper_id" value="'.$this->input->post('id',TRUE).'">
                                        <input type="hidden" name="paper_name" value="'. $paperDetails[0]['name'].'">
                                        <input type="hidden" name="total_question" value="'. $paperDetails[0]['total_question'].'">
                                        <input type="text" hidden name="" stime="'.$stime.'" id="start_time" value="'.date('H:i:s').'">
                                        <input type="hidden" name="time_duration" value="'.$paperDetails[0]['time_duration'].'">
                                        <input type="hidden" name="submit_time" id="submit_time" value="">
                                        <input type="hidden" name="paper_type" value="'.$this->input->post('paper_type',TRUE).'">
                                        <button type="button" class="edu_admin_btn submitPopupShow">'.$this->lang->line('ltr_submit').'</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                    </div>
                    <!------- Question Papre End -------->';
                    $html .= '<div id="examSecurityBanner" style="display:none;position:fixed;top:0;left:0;right:0;z-index:99999;background:#b71c1c;color:#fff;padding:10px;text-align:center;font-weight:700;"></div>';
                    $html .= '<script>(function(){if(window.__examProctorInstalled){return;}window.__examProctorInstalled=true;var strikes=0,ended=false,startGrace=Date.now()+1800,fsGrace=Date.now()+2800;function banner(msg){var el=document.getElementById("examSecurityBanner");if(el){el.textContent=msg;el.style.display="block";setTimeout(function(){if(el){el.style.display="none";}},4500);}if(typeof toastr!=="undefined"){try{toastr.warning(msg);}catch(e){}}}function submitSecure(){if(ended)return;ended=true;try{if(typeof timeInterval!=="undefined"&&timeInterval){clearInterval(timeInterval);}}catch(e){}if(typeof jQuery==="undefined"){window.location.reload();return;}var questionAttmp={};jQuery(".showQuestionPaperWrapper .questionDesrpWrap").each(function(){var t=jQuery(this);if(t.find("input[type=\'radio\']:checked").length){questionAttmp[t.attr("data-id")]=t.find("input[type=\'radio\']:checked").val();}});var f=jQuery(".showQuestionPaperWrapper form").first();if(!f.length){window.location.reload();return;}var fd=new FormData(f[0]);fd.append("question_answer",JSON.stringify(questionAttmp));var st=jQuery("#start_time").attr("stime")||jQuery("#start_time").val();fd.append("start_time",st);jQuery.ajax({method:"POST",url:(typeof base_url!=="undefined"?base_url:"/")+"front_ajax/submit_paper",data:fd,processData:false,contentType:false,success:function(resp){try{var r=(typeof resp==="string")?jQuery.parseJSON(resp):resp;if(r.url){window.location.href=r.url;}else{window.location.reload();}}catch(e){window.location.reload();}},error:function(){window.location.reload();}});}function onViolation(reason){if(ended)return;if(Date.now()<startGrace){return;}strikes++;if(strikes<=1){banner("Warning: "+reason+" Stay focused — a repeat will auto-submit your answers.");}else{banner("Exam ended: "+reason);submitSecure();}}document.addEventListener("visibilitychange",function(){if(document.visibilityState==="hidden"){onViolation("You left the exam tab.");}});document.addEventListener("fullscreenchange",function(){if(Date.now()<fsGrace)return;if(!document.fullscreenElement&&!document.webkitFullscreenElement){onViolation("Fullscreen was exited.");}});document.addEventListener("webkitfullscreenchange",function(){if(Date.now()<fsGrace)return;if(!document.fullscreenElement&&!document.webkitFullscreenElement){onViolation("Fullscreen was exited.");}});var el=document.documentElement;try{if(el.requestFullscreen){el.requestFullscreen().catch(function(){});}else if(el.webkitRequestFullscreen){el.webkitRequestFullscreen();}}catch(e){}})();</script>';
                    if(isset($end_time) && (date('Y-m-d H:i:s') >= $end_time)){
                        $html = '<div class="sectionHolder mockPaperTimerWrapper mb_30 text-center">
                            <div class="edu_main_wrapper">
                                <div class="row">
                                    <div class="col-lg-12 col-md-12 col-sm-12 col-12">
                                        <h4 class="edu_sub_title nomarginbtm">'.$this->lang->line('ltr_time_over').'</h4>
                                    </div>
                                </div>
                            </div>
                        </div>';
                    }
                    $resp = array('status'=>'1', 'html' => $html,'totalTime' => $totalTime,'paper_type' => $this->input->post('paper_type',TRUE));
                }else{
                    $resp = array('status'=>'0', 'html' => '','totalTime' => 0);
                }
                
                echo json_encode($resp,JSON_UNESCAPED_SLASHES);
            }
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }

    function shuffle_array($array) {
        $keys = array_keys($array);

        shuffle($keys);

        foreach($keys as $key) {
            $new[$key] = $array[$key];
        }

        return $new;
    }

    /**
     * Section title for question at flat index (0-based), from markers produced by exam_sections_flatten_questions.
     */
    private function nexedu_overview_section_label_for_flat_index($flatIdx, $sectionMarkers)
    {
        if (!is_array($sectionMarkers)) {
            return '';
        }
        foreach ($sectionMarkers as $mk) {
            if (!is_array($mk)) {
                continue;
            }
            $start = isset($mk['start']) ? (int)$mk['start'] : -1;
            $length = isset($mk['length']) ? (int)$mk['length'] : 0;
            if ($flatIdx >= $start && $flatIdx < ($start + $length)) {
                $t = isset($mk['title']) ? trim((string)$mk['title']) : '';
                return ($t !== '') ? $t : '';
            }
        }
        return '';
    }

    /**
     * Sticky collapsible question map grouped by section (when sections exist).
     */
    private function nexedu_build_exam_question_overview_html($questionData, $sectionMarkers)
    {
        $n = is_array($questionData) ? count($questionData) : 0;
        if ($n < 1) {
            return '';
        }
        $sectionLabels = array();
        for ($qi = 1; $qi <= $n; $qi++) {
            $flatIdx = $qi - 1;
            $sec = $this->nexedu_overview_section_label_for_flat_index($flatIdx, $sectionMarkers);
            $groupLabel = ($sec !== '') ? $sec : 'Questions';
            if (!in_array($groupLabel, $sectionLabels, true)) {
                $sectionLabels[] = $groupLabel;
            }
        }
        $html = '<div class="nex-exam-overview" id="nexExamOverview">';
        $html .= '<button type="button" class="nex-overview-toggle" id="nexExamOverviewToggle">Question overview</button>';
        $html .= '<div class="nex-overview-panel" id="nexExamOverviewPanel" style="display:none;">';
        $html .= '<div class="nex-overview-tabs">';
        $html .= '<button type="button" class="nex-overview-tab active" data-pane="all">Questions</button>';
        $html .= '<button type="button" class="nex-overview-tab" data-pane="bookmarks">Bookmarked</button>';
        $html .= '</div>';
        $html .= '<div class="nex-overview-pane active" data-pane="all">';
        $html .= '<div class="nex-ov-section-chips">';
        $html .= '<button type="button" class="nex-ov-sec-chip active" data-section="__all__">All sections</button>';
        foreach ($sectionLabels as $lbl) {
            $html .= '<button type="button" class="nex-ov-sec-chip" data-section="'.html_escape($lbl).'">'.html_escape($lbl).'</button>';
        }
        $html .= '</div>';
        $html .= '<div class="nex-ov-pill-row" id="nexOverviewAllPills">';
        for ($qi = 1; $qi <= $n; $qi++) {
            $flatIdx = $qi - 1;
            $sec = $this->nexedu_overview_section_label_for_flat_index($flatIdx, $sectionMarkers);
            $groupLabel = ($sec !== '') ? $sec : 'Questions';
            $html .= '<button type="button" class="nex-q-pill" data-q="'.$qi.'" data-target="#exam-q-'.$qi.'" data-section="'.html_escape($groupLabel).'" aria-label="Go to question '.$qi.'">'.$qi.'</button>';
        }
        $html .= '</div>';
        $html .= '</div>';
        $html .= '<div class="nex-overview-pane" data-pane="bookmarks">';
        $html .= '<div class="nex-ov-pill-row" id="nexOverviewBookmarkPills"><span class="text-muted small">No bookmarks yet.</span></div>';
        $html .= '</div>';
        $html .= '</div></div>';
        return $html;
    }
function submit_paper(){

        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
          
            if(!empty($this->input->post('question_answer',TRUE))){
                $data_arr = $this->input->post(NULL,TRUE);
                if(count(json_decode($data_arr['question_answer'],true))==0){
                    $resp = array('status'=>'5', 'msg' => $this->lang->line('ltr_paper_attempt'));
                }else{
                    if($data_arr['paper_type'] == 'practice'){
                        $table = 'practice_result';
                        $url = base_url('student/practice-result');
                        $prevdata = array();
                    }else{
                        $table = 'mock_result';
                        $url = base_url('student/mock-result');
                        $prevdata = $this->db_model->select_data('id','mock_result use index (id)',array('student_id'=>$this->session->userdata('uid'),'admin_id'=>$this->session->userdata('admin_id'),'paper_id'=>$this->input->post('paper_id',TRUE)),1);
                    }
                    
                        $this->load->helper(array('test_platform','exam_advanced'));
                        nexedu_test_platform_ensure_schema($this->db);
                        $exam_row = $this->db_model->select_data('*','exams use index (id)',array('id'=>$this->input->post('paper_id',TRUE)),1);
                        if(!empty($exam_row)){
                            $exam_row[0] = nexedu_exam_advanced_row_defaults($exam_row[0]);
                            if($data_arr['paper_type'] == 'practice'){
                                $maxa = isset($exam_row[0]['max_attempts']) ? $exam_row[0]['max_attempts'] : null;
                                if($maxa !== null && (string)$maxa !== '' && (int)$maxa > 0){
                                    $done = $this->db_model->countAll('practice_result', array(
                                        'student_id' => $this->session->userdata('uid'),
                                        'admin_id' => $this->session->userdata('admin_id'),
                                        'paper_id' => (int)$this->input->post('paper_id',TRUE),
                                    ));
                                    if((int)$done >= (int)$maxa){
                                        echo json_encode(array('status'=>'4', 'msg' => 'Maximum attempts reached for this practice test.'), JSON_UNESCAPED_SLASHES);
                                        return;
                                    }
                                }
                            }
                        }

                        unset($data_arr['paper_type']);
                        $data_arr['admin_id'] = $this->session->userdata('admin_id');
                        $data_arr['student_id'] = $this->session->userdata('uid');
                        $data_arr['date'] = date('Y-m-d');
                        $data_arr['attempted_question'] = count(json_decode($data_arr['question_answer'],true));
                    
                         $rightCount1 = 0;
                         $wrongCount1 = 0;
                         $wrong_id = [];
                         $wrt_id = [];
                         $attemptedQuestion = json_decode($data_arr['question_answer'],true);
                         if (!is_array($attemptedQuestion)) {
                             $attemptedQuestion = array();
                         }
                         $qid_list = array();
                         foreach (array_keys($attemptedQuestion) as $_qk) {
                             $qid_list[] = (int) $_qk;
                         }
                         $qid_list = array_values(array_filter($qid_list));
                         $question_ids = !empty($qid_list) ? implode(',', $qid_list) : '';
                         $right_ansrs = !empty($question_ids)
                             ? $this->db_model->select_data('id,answer', 'questions use index (id)','id in ('.$question_ids.')')
                             : array();
                         $answer_by_id = array();
                         foreach ($right_ansrs as $ra) {
                             $answer_by_id[(int)$ra['id']] = isset($ra['answer']) ? trim((string)$ra['answer']) : '';
                         }
                         $rightCount = 0;
                         $wrongCount = 0;
                    foreach($attemptedQuestion as $key=>$value){
                        $kid = (int)$key;
                        if (!isset($answer_by_id[$kid])) {
                            continue;
                        }
                        $given = strtoupper(trim((string)$value));
                        $correct = strtoupper(trim($answer_by_id[$kid]));
                        if ($given !== '' && $given === $correct) {
                            $rightCount1++;
                            $wrt_id[] = $kid;
                        } else {
                            $wrongCount1++;
                            $wrong_id[] = $kid;
                        }
                     }
                    foreach($wrong_id as $key=>$value){
                         $wrong_ansrs = $this->db_model->select_data('question_mask', 'questions use index (id)',array('id'=>$value));
                        if(!empty($wrong_ansrs)){
                            $wrongCount += $wrong_ansrs[0]['question_mask'];
                        }
                    }
                    foreach($wrt_id as $key=>$value){
                         $wrong_ansrs = $this->db_model->select_data('question_mask', 'questions use index (id)',array('id'=>$value));
                        if(!empty($wrong_ansrs)){
                            $rightCount += $wrong_ansrs[0]['question_mask'];
                        }
                    }
                    
                    $negative_marking = $this->db_model->select_data('marking_parcent,id,total_marks','exams  use index (id)',array('id'=>$this->input->post('paper_id',TRUE)));
                
                    if($negative_marking[0]['marking_parcent']==0){
                     $total_score = ($rightCount )/$negative_marking[0]['total_marks'];
                    }else if($negative_marking[0]['marking_parcent']!=0){
                     $per = $wrongCount*$negative_marking[0]['marking_parcent'];
                     $total_score = ($rightCount - $per)/$negative_marking[0]['total_marks'];
                    }
              
                    $percent = $total_score*100;
                    if($percent<0){
                         $percentage = 0;
                    }else{
                         $percentage =$percent;
                    }
                    $data_arr['percentage']=number_format((float)$percentage, 2, '.', '');
                  
                    if(empty($prevdata)){
                        $data_arr = $this->security->xss_clean($data_arr);
                     
                        $ins = $this->db_model->insert_data($table,$data_arr);
                        // echo $this->db->last_query();
                        if($ins){
                            if($table === 'mock_result'){
                                $this->load->helper('course_progress');
                                course_progress_ensure_schema($this->db);
                                $sbid = (int)$this->session->userdata('batch_id');
                                $sstu = (int)$this->session->userdata('uid');
                                if($sbid > 0 && $sstu > 0){
                                    course_progress_recompute_student_batch($this,$sstu,$sbid);
                                }
                            }
                            $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_paper_submitted'),'url'=>$url);
                            $this->load->helper('exam_leaderboard');
                            $lb_type = ($table === 'mock_result') ? 1 : 2;
                            if(!empty($exam_row[0]['type'])){
                                $lb_type = (int)$exam_row[0]['type'];
                            }
                            $pid_lb = (int)$this->input->post('paper_id',TRUE);
                            $lb_pack = nexedu_mcqp_leaderboard_with_user($this->db_model, $pid_lb, $lb_type, (int)$this->session->userdata('uid'), 5);
                            $top_rows = isset($lb_pack['top_rows']) ? $lb_pack['top_rows'] : array();
                            $resp['your_percentage'] = isset($lb_pack['your_percentage']) && $lb_pack['your_percentage'] !== null
                                ? number_format((float)$lb_pack['your_percentage'], 2, '.', '')
                                : $data_arr['percentage'];
                            $resp['your_rank'] = isset($lb_pack['your_rank']) ? $lb_pack['your_rank'] : null;
                            $resp['top_scorers'] = array();
                            foreach($top_rows as $ti => $tr){
                                $resp['top_scorers'][] = array(
                                    'rank' => $ti + 1,
                                    'name' => isset($tr['student_name']) ? $tr['student_name'] : '',
                                    'percentage' => isset($tr['percentage']) ? number_format((float)$tr['percentage'], 2, '.', '') : '0.00',
                                );
                            }
                        }else{
                            $resp = array('status'=>'0');
                        }
                        
                    }else{
                        $resp = array('status'=>'3', 'url'=>$url);
                    }
                }
            }else{
                $resp = array('status'=>'2', 'msg' => $this->lang->line('ltr_paper_attempt'));
            }
            echo json_encode($resp,JSON_UNESCAPED_SLASHES);
        }else{
            echo $this->lang->line('ltr_not_allowed_msg');
        } 
    }
    // function submit_paper(){
    //      $current_time = date('H:i:s');

    //     // echo ($current_time);
    //     // print_r($_POST);
    //     // die();
    //     if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
    //         if(!empty($this->input->post('question_answer',TRUE))){
    //             $data_arr = $this->input->post(NULL,TRUE);
    //             if($data_arr['paper_type'] == 'practice'){
    //                 $table = 'practice_result';
    //                 $url = base_url('student/practice-result');
    //                 $prevdata = array();
    //             }else{
    //                 $table = 'mock_result';
    //                 $url = base_url('student/mock-result');
    //                 $prevdata = $this->db_model->select_data('id','mock_result use index (id)',array('student_id'=>$this->session->userdata('uid'),'admin_id'=>$this->session->userdata('admin_id'),'paper_id'=>$this->input->post('paper_id',TRUE)),1);
    //             }
    //             unset($data_arr['paper_type']);
    //             $data_arr['admin_id'] = $this->session->userdata('admin_id');
    //             $data_arr['student_id'] = $this->session->userdata('uid');
    //             $data_arr['date'] = date('Y-m-d');
    //             $data_arr['attempted_question'] = count(json_decode($data_arr['question_answer'],true));
    //             /*code for percentage  calculation */
    //              $rightCount = 0;
    //              $wrongCount = 0;
    //              $attemptedQuestion = json_decode($data_arr['question_answer'],true);
    //              $question_ids = implode(',',array_keys($attemptedQuestion));
               
    //              $right_ansrs = $this->db_model->select_data('id,answer', 'questions use index (id)','id in ('.$question_ids.')');
    //                     $c = 0;
                
    //              foreach($attemptedQuestion as $key=>$value){
    //                 if(isset($right_ansrs[$c])){
    //                     if(($key == $right_ansrs[$c]['id']) && ($value == $right_ansrs[$c]['answer'])){
    //                                 $rightCount++;
    //                             }else{
    //                                 $wrongCount++;
    //                             }
    //                         }
    //                         $c++;
    //              }
    //             //  $pp = (( $rightCount - ($wrongCount*0.25) )*100 );
    //             //  $percentage = ($pp/$data_arr['total_question']);
    //              $total_score = ($rightCount - ($wrongCount*0.25))/$data_arr['total_question'];
    //              $percentage = $total_score*100;
    //              //$percentage = (($rightCount - ($wrongCount*0.25))*100)/$result['total_question'];
    //              $data_arr['percentage']=number_format((float)$percentage, 2, '.', '');
                 
    //              /*code for percentage  calculation End*/
    //             if(empty($prevdata)){
    //                 $data_arr = $this->security->xss_clean($data_arr);
    //                 $ins = $this->db_model->insert_data($table,$data_arr);
    //                 if($ins){
    //                     $resp = array('status'=>'1', 'msg' => $this->lang->line('ltr_paper_submitted'),'url'=>$url);
    //                 }else{
    //                     $resp = array('status'=>'0');
    //                 }
    //             }else{
    //                 $resp = array('status'=>'3', 'url'=>$url);
    //             }
    //         }else{
    //             $resp = array('status'=>'2', 'msg' => $this->lang->line('ltr_paper_attempt'));
    //         }
    //         echo json_encode($resp,JSON_UNESCAPED_SLASHES);
    //     }else{
    //         echo $this->lang->line('ltr_not_allowed_msg');
    //     } 
    // }
    // function result_table($type){
    //     //  print_r($type);
    //     // die();
    //     if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
    //         $post = $this->input->post(NULL,TRUE);
    //         $get = $this->input->get(NULL,TRUE);
    //         if(isset($post['length']) && $post['length']>0){
    //             if(isset($post['start']) && !empty($post['start'])){
    //                 $limit = array($post['length'],$post['start']);
    //                 $count = $post['start']+1;
    //             }else{ 
    //                 $limit = array($post['length'],0);
    //                 $count = 1;
    //             }
    //         }else{
    //             $limit = '';
    //             $count = 1;
    //         }
                            
           
    //         if($post['search']['value'] != ''){
    //             $like = array('name',$post['search']['value']);
    //         }else{
    //           $like = '';
    //         }
            
    //         $cond = array("admin_id"=>$this->session->userdata('admin_id'),'student_id'=>$this->session->userdata('uid'));
    
    //         if(isset($get['month']) || isset($get['year'])){
    //             if($get['month']!='' && $get['year']!=''){ 
    //                 $datefiltr = $get['year'].'-'.$get['month'];
    //                 if($type == 'practice'){
    //                   $like = array('date(added_at)',$datefiltr); 
    //                 }else{
    //                   $like = array('mock_sheduled_date',$datefiltr); 
    //                 }
                     
    //             }
    //         }
    
            
    //         if($type == 'practice'){
    //           $table_name = 'practice_result';
    //           $cond1=array("admin_id"=>$this->session->userdata('admin_id'),'type'=>2,'batch_id'=>$this->session->userdata('batch_id'));
    //         }else{
    //           $table_name = 'mock_result';
    //           $cond1=array("admin_id"=>$this->session->userdata('admin_id'),'type'=>1,'concat(mock_sheduled_date ," ",mock_sheduled_time)<=' => date('Y-m-d H:i:s'),'batch_id'=>$this->session->userdata('batch_id'));
    //         }
            
    //         if(isset($get['paper'])){
    //             if($get['paper']!=''){
    //                 $cond1['id'] = $get['paper'];  
    //             }
    //         }

    //         $exam_Data = $this->db_model->select_data('*', 'exams use index (id)',$cond1,$limit,array('id','desc'),$like);
           
    //         $recordsTotal = $this->db_model->countAll('exams use index (id)',$cond1,'','','');
    //       //    print_r($recordsTotal);
    //       // die();
    //       if($exam_Data){
            
    //       foreach($exam_Data as $exams){
               
    //           $cond['paper_id'] = $exams['id'];  
    //         $result_data = $this->db_model->select_data('*', $table_name.' use index (id)',$cond,'',array('id','desc'));
           
    //         if(!empty($result_data)){
    //             foreach($result_data as $result){
    
    //                 $attemptedQuestion = json_decode($result['question_answer'],true);
    //                 //print_r($attemptedQuestion);
    //                 if(!empty($result['question_answer'])){
    //                     $question_ids = implode(',',array_keys($attemptedQuestion));
    //                     if(!empty($question_ids)){
    //                         $right_ansrs = current($this->db_model->select_data('id,answer', 'questions use index (id)','id in ('.$question_ids.')'));
    //                     }else{
    //                         $right_ansrs = array();
    //                     }
                        
    //                     $rightCount = 0;
    //                     $wrongCount = 0;
    //                     $c = 0;
    //                     foreach($attemptedQuestion as $key=>$value){
    //                         $right_ansrs = current($this->db_model->select_data('id,answer', 'questions use index (id)',array('id'=>$key)));
    //                         if(($key == $right_ansrs['id']) && ($value == $right_ansrs['answer'])){
    //                             $rightCount++;
    //                         }else{
    //                             $wrongCount++;
    //                         }
                          
    //                     }
        
    //                     $per_data = (($rightCount - ($wrongCount*0.25))*100)/$result['total_question'];
    //                     //update percentage
    //                     if($per_data < 0){
    //                         $percentage = 0;
    //                     }else{
    //                         $percentage =$per_data;
    //                     }
    //                     // print_r($percentage);
    //                     // die();
    //                     $PN = number_format((float)$percentage, 2, '.', '');
                        
    //                     $this->db_model->update_data_limit($table_name.' use index (id)',$this->security->xss_clean(array('percentage'=>$PN)),array('id'=>$result['id']));
    //                     $url = base_url('student/answer-sheet/'.$type.'/'.$result['id'].'/'.$exams['id']);
        
    //                     $action = '<p class="actions_wrap"><a href="'.$url.'" target="_blank" class="btn_view"><i class="fa fa-eye"></i></a>';
        
    //                     $time_taken = '';
    //                     if($result['start_time']!="" || $result['submit_time']!=""){
    //                         $stime=strtotime($result['start_time']);
    //                         $etime=strtotime($result['submit_time']);
    //                         $elapsed = $etime - $stime;
    //                         $time_taken = gmdate("H:i", $elapsed);
    //                     }
                       
    //                     // $dataarray[] = array(
    //                     //     $count,
    //                     //     $result['paper_name'],
    //                     //     date('d-m-Y',strtotime($result['date'])),
    //                     //     date('h:i A',strtotime($result['start_time'])),
    //                     //     date('h:i A',strtotime($result['submit_time'])),
    //                     //     $result['total_question'],
    //                     //     $result['attempted_question'],
    //                     //     gmdate("H:i", $result['time_duration']*60),
    //                     //     $time_taken,
    //                     //     $rightCount,
    //                     //     number_format((float)$percentage, 2, '.', ''),
    //                     //     $action,
    //                     // ); 
    //                     $dataarray[] = array(
    //                         $count,
    //                         $result['paper_name'],
    //                         date('d-m-Y',strtotime($result['date'])),
    //                         date('h:i A',strtotime($result['start_time'])),
    //                         date('h:i A',strtotime($result['submit_time'])),
    //                         $result['total_question'],
    //                         $result['attempted_question'],
    //                         gmdate("H:i:s", $result['time_duration']*60),
    //                         $time_taken,
    //                         $rightCount,
    //                         number_format((float)$percentage, 2, '.', ''),
    //                         $action,
    //                     ); 
                        
    //                     $count++;
    //                 }
    //             }
    //         }
    //       }
            
          
    //       $output = array(
    //                 "draw" => $post['draw'],
    //                 "recordsTotal" => $recordsTotal,
    //                 "recordsFiltered" => $recordsTotal,
    //                 "data" => (!empty($dataarray) ? $dataarray : ''),
    //             );
    //       }else{
            
    //           $output = array(
    //                 "draw" => $post['draw'],
    //                 "recordsTotal" => 0,
    //                 "recordsFiltered" => 0,
    //                 "data" => array(),
    //             );
    //       }
           
    //         echo json_encode($output,JSON_UNESCAPED_SLASHES);
    //     }else{
    //         echo $this->lang->line('ltr_not_allowed_msg');
    //     }
    // }
    
   function result_table($type) {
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
            }else{
               $like = '';
            }
            
            $cond = array("admin_id"=>$this->session->userdata('admin_id'),'student_id'=>$this->session->userdata('uid'));
    
            if(isset($get['month']) || isset($get['year'])){
                if($get['month']!='' && $get['year']!=''){ 
                    $datefiltr = $get['year'].'-'.$get['month'];
                    if($type == 'practice'){
                       $like = array('date(added_at)',$datefiltr); 
                    }else{
                       $like = array('mock_sheduled_date',$datefiltr); 
                    }
                     
                }
            }
    
            
            if($type == 'practice'){
               $table_name = 'practice_result';
               $cond1=array('admin_id'=>$this->session->userdata('admin_id'),'type'=>2,'batch_id'=>$this->session->userdata('batch_id'));
            }else{
               $table_name = 'mock_result';
               $cond1=array('type'=>1,'concat(mock_sheduled_date ," ",mock_sheduled_time)<=' => date('Y-m-d H:i:s'),'batch_id'=>$this->session->userdata('batch_id'));
            //   $cond1=array("admin_id"=>$this->session->userdata('admin_id'),'type'=>1,'concat(mock_sheduled_date ," ",mock_sheduled_time)<=' => date('Y-m-d H:i:s'),'batch_id'=>$this->session->userdata('batch_id'));
            }
             
            if(isset($get['paper'])){
                if($get['paper']!=''){
                    $cond1['id'] = $get['paper'];  
                }
            }
          
            $exam_Data = $this->db_model->select_data('*', 'exams use index (id)',$cond1,$limit,array('id','desc'),$like);
            
            $recordsTotal = $this->db_model->countAll('exams use index (id)',$cond1,'','','');
           if($exam_Data){
            
           foreach($exam_Data as $exams){
               
               $cond['paper_id'] = $exams['id'];  
            $result_data = $this->db_model->select_data('*', $table_name.' use index (id)',$cond,'',array('id','desc'));
           
            if(!empty($result_data)){
                foreach($result_data as $result){
    
                    $attemptedQuestion = json_decode($result['question_answer'],true);
                    //print_r($attemptedQuestion);
                    if(!empty($result['question_answer'])){
                        $question_ids = implode(',',array_keys($attemptedQuestion));
                        if(!empty($question_ids)){
                            $right_ansrs = current($this->db_model->select_data('id,answer', 'questions use index (id)','id in ('.$question_ids.')'));
                        }else{
                            $right_ansrs = array();
                        }
                        
                        $rightCount = 0;
                        $wrongCount = 0;
                        $c = 0;
                        foreach($attemptedQuestion as $key=>$value){
                            $right_ansrs = current($this->db_model->select_data('id,answer', 'questions use index (id)',array('id'=>$key)));
                            if(($key == $right_ansrs['id']) && ($value == $right_ansrs['answer'])){
                                $rightCount++;
                            }else{
                                $wrongCount++;
                            }
                          
                        } 
 
                        $url = base_url('student/answer-sheet/'.$type.'/'.$result['id'].'/'.$exams['id']);
        
                        $action = '<p class="actions_wrap"><a href="'.$url.'" target="_blank" class="btn_view"><i class="fa fa-eye"></i></a>';
         
                        $time_taken = ''; 
                        if($result['start_time']!="" || $result['submit_time']!=""){
                            $stime=strtotime($result['start_time']);
                            $etime=strtotime($result['submit_time']); 
                            $elapsed = $etime - $stime;
                            $time_taken = gmdate("H:i:s",$elapsed); 
                           
                        }   
                      
                         
                        $dataarray[] = array( 
                            $count,
                            $result['paper_name'],
                            date('d-m-Y',strtotime($result['date'])),
                            $result['start_time'],
                            $result['submit_time'],
                            $result['total_question'],
                            $result['attempted_question'],
                            gmdate("H:i:s", $result['time_duration']*60),
                            $time_taken,
                            $rightCount,
                            $result['percentage'],
                            $action,
                        ); 
                        
                        $count++;
                    }
                }
            }
           }
           $output = array(
                    "draw" => $post['draw'],
                    "recordsTotal" => $recordsTotal,
                    "recordsFiltered" => $recordsTotal,
                    "data" => (!empty($dataarray) ? $dataarray : ''),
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

    /**** Student Section Manage End ****/
    
    function readMoreWord($story_desc, $title='',$C_word='') {
        $chars = 90;
        if(!empty($C_word)){
            $chars =$C_word;
        }
        
        $count_word = strlen($story_desc);
        if($count_word>$chars){
            $readMore = '<a class="charaViewPopupModel" data-title="'.$title.'" data-word="'.$story_desc.'"  href="javascript:;"> ....</a>';
    	    $story_desc = substr($story_desc,0,$chars);  
    	    $story_desc = substr($story_desc,0,strrpos($story_desc,' '));  
    	    $story_desc = $story_desc.' '.$readMore;  
    	    return $story_desc;  
    	    
        }else{
            return $story_desc; 
        }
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
            
            // Set to, from, message, etc.
            $this->email->initialize($config);
            $this->email->from($frommail, $title);
            $this->email->to($tomail);
            
            $this->email->subject($subject);
            $this->email->message($msg);
            
           @$this->email->send();
            return true;
        }
        
        function search_batch(){
             if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
        $data['batch_Data'] = $this->db_model->select_data('*', 'batches use index (id)',array('status'=>'1'),'',array('id','desc'),array('batch_name',$post['course_name']));
         $data['currency_decimal'] =$this->general_settings('currency_decimal_code');
        if(!empty($data['batch_Data'])){
            $data['batches'] =  $data['batch_Data'] ;
        }
       	    $result = $this->load->view('frontend/search_batch_data',$data,true);
	           echo json_encode(array('status'=>'1','data'=>$result));
             }
            
        }
        
            function search_student_batch(){
             if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
          
        $data['batch_Data'] = $this->db_model->select_data('*', 'batches use index (id)',"batch_name LIKE '%".$post['course_name']."%' AND status=1");
        // echo $this->db->last_query();
         $data['currency_decimal'] =$this->general_settings('currency_decimal_code');
         $data['site_Details'] = $this->db_model->select_data('*','site_details',array('id'=>'1'),1);

        if(!empty($data['batch_Data'])){
            $data['batches'] =  $data['batch_Data'] ;
        }
       	    $result = $this->load->view('frontend/search_studbatch_data',$data,true);
	           echo json_encode(array('status'=>'1','data'=>$result));
             }
            
        }
        
         function search_student_cat(){
             if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
           
        $data['batch_Data'] = $this->db_model->select_data('*', 'batches use index (id)',array('status'=>'1'),'',array('id','desc'),array('sub_cat_id',$post['id']));
        
         $data['currency_decimal'] =$this->general_settings('currency_decimal_code');
         $data['site_Details'] = $this->db_model->select_data('*','site_details',array('id'=>'1'),1);

        if(!empty($data['batch_Data'])){
            $data['batches'] =  $data['batch_Data'];
        }
       	    $result = $this->load->view('frontend/search_studbatch_data',$data,true);
	           echo json_encode(array('status'=>'1','data'=>$result));
             }
            
        }
        
        function search_singleCatData(){
            
             if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && ($_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')){
            $post = $this->input->post(NULL,TRUE);
         
					   $cond = array('status'=>1,'id'=>$post['id']);
					    $data['category'] = $this->db_model->select_data('*','batch_category',$cond);
					   $cond_sub = array('status'=>1,'cat_id'=>$data['category'][0]['id']);
					    $subCategory = $this->db_model->select_data('id as SubcategoryId,name as SubcategoryName','batch_subcategory use index (id)',$cond_sub);
					   // echo $this->db->last_query();
					    if(!empty($subCategory)){
					        
					        foreach($subCategory as $subkey=>$value){
					   
					   $cond_sub1 = array('status'=>1,'sub_cat_id'=>$value['SubcategoryId']);
					   
	                $batchData = $this->db_model->select_data('*','batches use index (id)',$cond_sub1,'',array('id','desc'));
	                
                    $subCategory[$subkey]['batchdata'] = $batchData;
                       
	            }
	            
	            $data['batch_Data'] = $subCategory;
        }
        
         $data['currency_decimal'] =$this->general_settings('currency_decimal_code');
         $data['site_Details'] = $this->db_model->select_data('*','site_details',array('id'=>'1'),1);

        if(!empty($data['batch_Data'])){
            $data['batches'] =  $data['batch_Data'] ;
        }
      
       	    $result = $this->load->view('frontend/singleCatData',$data,true);
	           echo json_encode(array('status'=>'1','data'=>$result));
             }
        }

    /**
     * Get student notifications via AJAX - Returns JSON for notification bell popup
     */
    public function get_student_notifications() {
        if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest') {
            $this->cleanup_old_notifications();
            $student_id = $this->input->post('student_id', TRUE);
            
            if(!$student_id) {
                echo json_encode(['notifications' => [], 'total' => 0]);
                return;
            }

            // Build notification conditions - same logic as notification_table()
            $student_id = trim((string)$student_id);
            $batch_id = trim((string)$this->session->userdata('batch_id'));

            $notify_cond_parts = array();
            if($student_id !== ''){
                $notify_cond_parts[] = 'student_id = '.$this->db->escape($student_id);
            }
            $notify_cond_parts[] = 'student_id = 0';
            $notify_cond_parts[] = "student_id = ''";
            $notify_cond_parts[] = 'student_id IS NULL';

            if($batch_id !== ''){
                $escaped_batch = $this->db->escape($batch_id);
                $escaped_like = $this->db->escape_like_str($batch_id);
                $notify_cond_parts[] = 'batch_id = '.$escaped_batch;
                $notify_cond_parts[] = "batch_id LIKE '%\"".$escaped_like."\"%'";
                $notify_cond_parts[] = "batch_id LIKE '".$escaped_like.",%'";
                $notify_cond_parts[] = "batch_id LIKE '%,".$escaped_like."'";
                $notify_cond_parts[] = "batch_id LIKE '%,".$escaped_like.",%'";
                $notify_cond_parts[] = "batch_id = ''";
                $notify_cond_parts[] = 'batch_id IS NULL';
            }

            $retention_cutoff = $this->db->escape(date('Y-m-d H:i:s', strtotime('-24 hours')));
            $notify_where = '('.implode(' OR ', array_unique($notify_cond_parts)).') AND time >= '.$retention_cutoff;

            // Build deduped unread total for bell badge.
            $raw_unread = $this->db_model->select_data(
                'notification_type,msg,url,batch_id',
                'notifications use index (id)',
                $notify_where.' AND status = 0',
                '500',
                array('id', 'desc')
            );

            $unread_seen = array();
            if(!empty($raw_unread)){
                foreach($raw_unread as $row){
                    $unread_key = md5(
                        strtolower(trim((string)$row['notification_type'])).'|'.
                        preg_replace('/\s+/', ' ', strtolower(trim((string)$row['msg']))).'|'.
                        strtolower(trim((string)$row['url'])).'|'.
                        trim((string)$row['batch_id'])
                    );
                    $unread_seen[$unread_key] = true;
                }
            }
            $total_not = count($unread_seen);

            // Get 8 recent notifications with deduplication
            $raw_notify = $this->db_model->select_data(
                'id,notification_type,msg,time,url,batch_id',
                'notifications use index (id)',
                $notify_where,
                '200',  // Get more to deduplicate robustly
                array('id', 'desc')
            );

            // Deduplicate notifications by content, not DB row id.
            // Notice-manager can create multiple rows with different ids for the same message.
            $seen_keys = array();
            $notifications = array();
            $count = 0;
            $limit = 8; // Show maximum 8 in popup

            if(!empty($raw_notify)){
                foreach($raw_notify as $notif){
                    $dedupe_key = md5(
                        strtolower(trim((string)$notif['notification_type'])).'|'.
                        preg_replace('/\s+/', ' ', strtolower(trim((string)$notif['msg']))).'|'.
                        strtolower(trim((string)$notif['url'])).'|'.
                        trim((string)$notif['batch_id'])
                    );

                    if(isset($seen_keys[$dedupe_key])){
                        continue;
                    }

                    $seen_keys[$dedupe_key] = true;
                    
                    $notifications[] = array(
                        'id' => $notif['id'],
                        'notification_type' => htmlspecialchars($notif['notification_type'], ENT_QUOTES, 'UTF-8'),
                        'msg' => htmlspecialchars($notif['msg'], ENT_QUOTES, 'UTF-8'),
                        'time' => $notif['time'],
                        'url' => htmlspecialchars($notif['url'], ENT_QUOTES, 'UTF-8')
                    );

                    $count++;
                    if($count >= $limit) break;
                }
            }

            // Return JSON response
            echo json_encode([
                'notifications' => $notifications,
                'total' => $total_not
            ], JSON_UNESCAPED_SLASHES);
            
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Not allowed']);
        }
    }

    private function cleanup_old_notifications($hours = 24){
        $this->run_periodic_housekeeping((int)$hours, 90, 1);
    }

    private function run_periodic_housekeeping($notificationHours = 24, $idleMinutes = 90, $runEveryHours = 1){
        $notificationHours = max(1, (int)$notificationHours);
        $idleMinutes = max(30, (int)$idleMinutes);
        $runEveryHours = max(1, (int)$runEveryHours);

        $cachePath = APPPATH . 'cache/front_ajax_housekeeping.json';
        $nowTs = time();
        $minInterval = $runEveryHours * 3600;
        $lastRunTs = 0;

        if(is_file($cachePath)){
            $raw = @file_get_contents($cachePath);
            if($raw !== false){
                $decoded = @json_decode($raw, true);
                if(is_array($decoded) && isset($decoded['last_run'])){
                    $lastRunTs = (int)$decoded['last_run'];
                }
            }
        }

        if($lastRunTs > 0 && ($nowTs - $lastRunTs) < $minInterval){
            return;
        }

        $notificationCutoff = date('Y-m-d H:i:s', strtotime('-'.$notificationHours.' hours', $nowTs));
        $this->db->where('time <', $notificationCutoff);
        $this->db->delete('notifications');

        // Keep live classes active until explicitly ended by teacher.
        // Automatic ending here can make join option disappear unexpectedly.

        @file_put_contents($cachePath, json_encode(array('last_run' => $nowTs)));
    }

    private function auto_end_idle_live_classes($idleMinutes = 90){
        // Disabled intentionally. Live classes must end only via explicit teacher termination.
        return;
    }

    /** AJAX: recompute shop checkout total (must match server-side order creation). */
    function course_checkout_quote()
    {
        $this->load->helper('storefront');
        storefront_ensure_schema($this);
        if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
            echo $this->lang->line('ltr_not_allowed_msg');
            return;
        }
        $course_id = (int) $this->input->post('course_id', true);
        $delivery = trim((string) $this->input->post('delivery_mode', true));
        $opt_books = (int) $this->input->post('opt_hardcopy_books', true) ? 1 : 0;
        $opt_validity = (int) $this->input->post('opt_extra_validity', true) ? 1 : 0;
        $post_book_ship = trim((string) $this->input->post('book_shipping', true));
        if ($course_id <= 0) {
            echo json_encode(array('status' => '0', 'msg' => $this->lang->line('ltr_missing_parameters_msg')), JSON_UNESCAPED_SLASHES);
            return;
        }
        $course = $this->db_model->select_data('*', 'courses use index (id)', array('id' => $course_id, 'status' => 1, 'sell_online' => 1), 1);
        if (empty($course)) {
            echo json_encode(array('status' => '0', 'msg' => 'Course not found.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $c = $course[0];
        if (!empty($c['requires_delivery_address'])) {
            $opt_books = 1;
        }
        if ($delivery === '' && !empty($c['offer_delivery_online']) && !empty($c['offer_delivery_recording'])) {
            $delivery = storefront_default_delivery_choice($c);
        }
        $resolved = storefront_shop_resolve_book_shipping($c, $opt_books, $post_book_ship);
        if (!empty($resolved['error'])) {
            echo json_encode(array('status' => '0', 'msg' => $resolved['error']), JSON_UNESCAPED_SLASHES);
            return;
        }
        $q = storefront_compute_checkout_amount($c, $delivery, $opt_books, $opt_validity, $resolved['book_shipping']);
        if (!$q['ok']) {
            echo json_encode(array('status' => '0', 'msg' => $q['msg']), JSON_UNESCAPED_SLASHES);
            return;
        }
        echo json_encode(array(
            'status' => '1',
            'amount' => $q['amount'],
            'breakdown' => $q['breakdown'],
            'delivery' => $q['delivery'],
        ), JSON_UNESCAPED_SLASHES);
    }

    /** Public course purchase: create pending order + Razorpay order or Zoho hosted URL. Requires student session. */
    function course_purchase_start()
    {
        $this->load->helper('storefront');
        storefront_ensure_schema($this);
        if (function_exists('storefront_v2_ensure_schema')) {
            storefront_v2_ensure_schema($this);
        }
        if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
            echo $this->lang->line('ltr_not_allowed_msg');
            return;
        }
        $this->load->library('session');
        $role = $this->session->userdata('role');
        $uid = (int) $this->session->userdata('uid');
        if ($role !== 'student' || $uid <= 0) {
            echo json_encode(array('status' => '0', 'msg' => 'Please sign in to purchase a course.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $studentRows = $this->db_model->select_data('id,name,email,contact_no', 'students use index (id)', array('id' => $uid, 'status' => 1), 1);
        if (empty($studentRows)) {
            echo json_encode(array('status' => '0', 'msg' => 'Your student account was not found. Please sign in again.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $st = $studentRows[0];
        $name = trim((string) $st['name']);
        $email = trim((string) $st['email']);
        $mobile = trim((string) $st['contact_no']);
        if ($name === '' || $email === '' || $mobile === '') {
            echo json_encode(array('status' => '0', 'msg' => 'Your profile is missing name, email or phone. Update it in your account, then try again.'), JSON_UNESCAPED_SLASHES);
            return;
        }

        $course_id = (int) $this->input->post('course_id', true);
        if ($course_id <= 0) {
            echo json_encode(array('status' => '0', 'msg' => $this->lang->line('ltr_missing_parameters_msg')), JSON_UNESCAPED_SLASHES);
            return;
        }
        $course = $this->db_model->select_data('*', 'courses use index (id)', array('id' => $course_id, 'status' => 1, 'sell_online' => 1), 1);
        if (empty($course)) {
            echo json_encode(array('status' => '0', 'msg' => 'Course is not available for purchase.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $c = $course[0];
        $delivery = trim((string) $this->input->post('delivery_mode', true));
        if ($delivery === '' && !empty($c['offer_delivery_online']) && !empty($c['offer_delivery_recording'])) {
            $delivery = storefront_default_delivery_choice($c);
        }
        $opt_books = (int) $this->input->post('opt_hardcopy_books', true) ? 1 : 0;
        if (!empty($c['requires_delivery_address'])) {
            $opt_books = 1;
        }
        $opt_validity = (int) $this->input->post('opt_extra_validity', true) ? 1 : 0;
        $post_book_ship = trim((string) $this->input->post('book_shipping', true));
        $resolved = storefront_shop_resolve_book_shipping($c, $opt_books, $post_book_ship);
        if (!empty($resolved['error'])) {
            echo json_encode(array('status' => '0', 'msg' => $resolved['error']), JSON_UNESCAPED_SLASHES);
            return;
        }
        $shipping_payload = array();
        if (!empty($resolved['needs_address'])) {
            $line1 = trim((string) $this->input->post('ship_line1', true));
            $line2 = trim((string) $this->input->post('ship_line2', true));
            $city = trim((string) $this->input->post('ship_city', true));
            $state = trim((string) $this->input->post('ship_state', true));
            $pin = trim((string) $this->input->post('ship_pin', true));
            if ($line1 === '' || $city === '' || $state === '' || $pin === '') {
                echo json_encode(array('status' => '0', 'msg' => 'Please provide a complete delivery address (line 1, city, state, PIN).'), JSON_UNESCAPED_SLASHES);
                return;
            }
            $shipping_payload = array(
                'address_line1' => $this->security->xss_clean($line1),
                'address_line2' => $this->security->xss_clean($line2),
                'city' => $this->security->xss_clean($city),
                'state' => $this->security->xss_clean($state),
                'pincode' => $this->security->xss_clean($pin),
            );
        }

        $quote = storefront_compute_checkout_amount($c, $delivery, $opt_books, $opt_validity, $resolved['book_shipping']);
        if (!$quote['ok'] || $quote['amount'] <= 0) {
            echo json_encode(array('status' => '0', 'msg' => $quote['msg'] !== '' ? $quote['msg'] : 'Price is not set for this course.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $amount = (float) $quote['amount'];
        $purchase_options = json_encode(array(
            'delivery_mode' => $quote['delivery'],
            'opt_hardcopy_books' => $opt_books,
            'opt_extra_validity' => $opt_validity,
            'breakdown' => $quote['breakdown'],
            'book_shipping' => $resolved['book_shipping'],
            'shipping_address' => !empty($shipping_payload) ? $shipping_payload : null,
        ));
        $batch_ids = storefront_course_enroll_batch_ids($c);
        if (empty($batch_ids)) {
            echo json_encode(array('status' => '0', 'msg' => 'No batches are linked yet. Contact the institute.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        foreach ($batch_ids as $bid) {
            $b = $this->db_model->select_data('id,admin_id', 'batches use index (id)', array('id' => (int) $bid, 'status' => 1), 1);
            if (empty($b) || (int) $b[0]['admin_id'] !== (int) $c['admin_id']) {
                echo json_encode(array('status' => '0', 'msg' => 'Invalid batch mapping for this course.'), JSON_UNESCAPED_SLASHES);
                return;
            }
        }
        $currency = $this->general_settings('currency_code');
        if ($currency === '') {
            $currency = 'INR';
        }
        $gateway = storefront_gs($this, 'storefront_payment_gateway', 'razorpay');
        if ($gateway !== 'zoho') {
            $gateway = 'razorpay';
        }

        $token = bin2hex(random_bytes(16));
        $snap = json_encode(array_values($batch_ids));
        $order_row = array(
            'public_token' => $token,
            'course_id' => $course_id,
            'admin_id' => (int) $c['admin_id'],
            'buyer_name' => $this->security->xss_clean($name),
            'buyer_email' => $this->security->xss_clean($email),
            'buyer_mobile' => $this->security->xss_clean($mobile),
            'amount' => $amount,
            'currency' => $this->security->xss_clean($currency),
            'gateway' => $gateway,
            'status' => 'pending',
            'enroll_snapshot' => $snap,
            'purchase_options' => $purchase_options,
            'created_at' => date('Y-m-d H:i:s'),
            'student_id' => $uid,
        );
        $del_mode_db = 'none';
        if ($resolved['book_shipping'] === 'home_delivery') {
            $del_mode_db = 'home_delivery';
        } elseif ($resolved['book_shipping'] === 'self_pickup') {
            $del_mode_db = 'self_pickup';
        }
        if ($this->db->table_exists('course_orders')) {
            $co_cols = @array_flip($this->db->list_fields('course_orders'));
            if (is_array($co_cols) && isset($co_cols['delivery_mode'])) {
                $order_row['delivery_mode'] = $del_mode_db;
            }
        }
        $ins = (int) $this->db_model->insert_data('course_orders', $order_row);
        if ($ins <= 0) {
            echo json_encode(array('status' => '0', 'msg' => $this->lang->line('ltr_something_msg')), JSON_UNESCAPED_SLASHES);
            return;
        }
        $order_db_id = $ins;

        if ($gateway === 'zoho') {
            $success = base_url('zoho-course-return');
            $failure = base_url('login?course_pay=failed&course_id=' . (int) $course_id);
            $z = storefront_zoho_create_payment_session(
                $this,
                $amount,
                $currency,
                $email,
                $mobile,
                'Course: ' . $c['course_name'],
                $success,
                $failure,
                $token
            );
            if (!$z['ok']) {
                $this->db_model->update_data_limit('course_orders', array('status' => 'failed'), array('id' => $order_db_id), 1);
                echo json_encode(array('status' => '0', 'msg' => $z['error']), JSON_UNESCAPED_SLASHES);
                return;
            }
            $this->db_model->update_data_limit('course_orders', array(
                'zoho_payment_session_id' => $z['payment_session_id'],
                'zoho_access_key' => $z['access_key'],
            ), array('id' => $order_db_id), 1);
            echo json_encode(array(
                'status' => '1',
                'gateway' => 'zoho',
                'access_key' => $z['access_key'],
                'session_id' => $z['payment_session_id'],
                'public_token' => $token,
            ), JSON_UNESCAPED_SLASHES);
            return;
        }

        $key_id = $this->general_settings('razorpay_key_id');
        $secret = $this->general_settings('razorpay_secret_key');
        if ($key_id === '' || $secret === '') {
            echo json_encode(array('status' => '0', 'msg' => 'Razorpay is not configured.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $paise = (int) round($amount * 100);
        $ch = curl_init('https://api.razorpay.com/v1/orders');
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_USERPWD => $key_id . ':' . $secret,
            CURLOPT_HTTPHEADER => array('Content-Type: application/json'),
            CURLOPT_POSTFIELDS => json_encode(array('amount' => $paise, 'currency' => $currency, 'receipt' => 'co_' . $order_db_id)),
            CURLOPT_TIMEOUT => 30,
        ));
        $result = curl_exec($ch);
        curl_close($ch);
        $res = json_decode($result, true);
        if (empty($res['id'])) {
            echo json_encode(array('status' => '0', 'msg' => 'Could not start Razorpay order.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $this->db_model->update_data_limit('course_orders', array('razorpay_order_id' => $res['id']), array('id' => $order_db_id), 1);
        echo json_encode(array(
            'status' => '1',
            'gateway' => 'razorpay',
            'order_id' => $res['id'],
            'amount' => $amount,
            'currency' => $currency,
            'course_order_id' => $order_db_id,
            'key_id' => $key_id,
            'name' => $name,
            'email' => $email,
            'mobile' => $mobile,
            'description' => 'Course: ' . $c['course_name'],
        ), JSON_UNESCAPED_SLASHES);
    }

    /** Verify Razorpay signature and fulfill course order. */
    function course_purchase_razorpay_verify()
    {
        $this->load->helper('storefront');
        storefront_ensure_schema($this);
        if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
            echo $this->lang->line('ltr_not_allowed_msg');
            return;
        }
        $razorpay_order_id = trim((string) $this->input->post('razorpay_order_id', true));
        $razorpay_payment_id = trim((string) $this->input->post('razorpay_payment_id', true));
        $razorpay_signature = trim((string) $this->input->post('razorpay_signature', true));
        $course_order_id = (int) $this->input->post('course_order_id', true);
        if ($razorpay_order_id === '' || $razorpay_payment_id === '' || $razorpay_signature === '' || $course_order_id <= 0) {
            echo json_encode(array('status' => '0', 'msg' => $this->lang->line('ltr_missing_parameters_msg')), JSON_UNESCAPED_SLASHES);
            return;
        }
        $secret = $this->general_settings('razorpay_secret_key');
        $expected = hash_hmac('sha256', $razorpay_order_id . '|' . $razorpay_payment_id, $secret);
        if (!hash_equals($expected, $razorpay_signature)) {
            echo json_encode(array('status' => '0', 'msg' => 'Invalid payment signature.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $ord = $this->db_model->select_data('*', 'course_orders', array('id' => $course_order_id, 'status' => 'pending'), 1);
        if (empty($ord) || (string) $ord[0]['razorpay_order_id'] !== $razorpay_order_id) {
            echo json_encode(array('status' => '0', 'msg' => 'Order mismatch.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $done = storefront_fulfill_course_order($this, $course_order_id, $razorpay_payment_id, 'Razorpay');
        if (!$done['ok']) {
            echo json_encode(array('status' => '0', 'msg' => $done['msg']), JSON_UNESCAPED_SLASHES);
            return;
        }
        echo json_encode(array('status' => '1', 'msg' => 'Payment successful. You can log in with your email.'), JSON_UNESCAPED_SLASHES);
    }

    /** Zoho hosted page return (browser redirect). */
    function zoho_course_return()
    {
        $this->load->helper('storefront');
        storefront_ensure_schema($this);
        $status = trim((string) $this->input->get('payment_session_status'));
        $payment_id = trim((string) $this->input->get('payment_id'));
        $udf1 = trim((string) $this->input->get('udf1'));
        if ($udf1 === '') {
            redirect(base_url('login?course_pay=invalid'));
        }
        if ($status !== 'succeeded') {
            redirect(base_url('login?course_pay=' . ($status !== '' ? rawurlencode($status) : 'failed')));
        }
        $ord = $this->db_model->select_data('*', 'course_orders', array('public_token' => $udf1, 'status' => 'pending'), 1);
        if (empty($ord)) {
            redirect(base_url('login?course_pay=unknown'));
        }
        $txn = $payment_id !== '' ? $payment_id : 'zoho_' . $ord[0]['id'];
        $done = storefront_fulfill_course_order($this, (int) $ord[0]['id'], $txn, 'Zoho Pay');
        if (!$done['ok']) {
            redirect(base_url('login?course_pay=error&msg=' . rawurlencode((string) $done['msg'])));
        }
        redirect(base_url('login?course_paid=1'));
    }

    /** Zoho checkout widget success AJAX verifier and order fulfiller */
    function zoho_widget_success()
    {
        $this->load->helper('storefront');
        storefront_ensure_schema($this);
        if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
            echo json_encode(array('status' => '0', 'msg' => $this->lang->line('ltr_not_allowed_msg')), JSON_UNESCAPED_SLASHES);
            return;
        }
        $public_token = trim((string) $this->input->post('public_token', true));
        $payment_id = trim((string) $this->input->post('payment_id', true));
        $status = trim((string) $this->input->post('payment_session_status', true));

        if ($public_token === '' || $status !== 'succeeded') {
            echo json_encode(array('status' => '0', 'msg' => 'Invalid payment status.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $ord = $this->db_model->select_data('*', 'course_orders', array('public_token' => $public_token, 'status' => 'pending'), 1);
        if (empty($ord)) {
            echo json_encode(array('status' => '0', 'msg' => 'Order not found or already paid.'), JSON_UNESCAPED_SLASHES);
            return;
        }
        $txn = $payment_id !== '' ? $payment_id : 'zoho_' . $ord[0]['id'];
        $done = storefront_fulfill_course_order($this, (int) $ord[0]['id'], $txn, 'Zoho Pay');
        if (!$done['ok']) {
            echo json_encode(array('status' => '0', 'msg' => $done['msg']), JSON_UNESCAPED_SLASHES);
            return;
        }
        echo json_encode(array('status' => '1', 'msg' => 'Payment verified successfully.'), JSON_UNESCAPED_SLASHES);
    }
}


