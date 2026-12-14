<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Home extends CI_Controller {
    function __construct(){
	    	parent::__construct();
			
			$this->load->helper('file');
		$this->load->helper('language');
		$this->lang->load('english_lang', 'english');
	
    }
	
	
	function general_settings($key_text=''){
        $data = $this->db_model->select_data('*','general_settings',array('key_text'=>$key_text),1);
        return $data[0]['velue_text'];
    }

	/** Brand name + logo for login / register / forgot-password (Admin: Welcome email & login branding). */
	private function auth_brand_view_data() {
		$brand_gs = $this->db_model->select_data('*', 'general_settings', array('key_text' => 'welcome_email_brand_name'), 1);
		$brand_name = (!empty($brand_gs)) ? trim((string) $brand_gs[0]['velue_text']) : '';
		$site_row = $this->db_model->select_data('site_title,site_logo', 'site_details', array('id' => 1), 1);
		if ($brand_name === '') {
			$brand_name = (!empty($site_row[0]['site_title'])) ? $site_row[0]['site_title'] : 'E Academy';
		}
		$logo_gs = $this->db_model->select_data('*', 'general_settings', array('key_text' => 'welcome_email_logo'), 1);
		$logo_setting = (!empty($logo_gs)) ? trim((string) $logo_gs[0]['velue_text']) : '';
		if ($logo_setting !== '') {
			if (strpos($logo_setting, 'http://') === 0 || strpos($logo_setting, 'https://') === 0) {
				$logo_url = $logo_setting;
			} else {
				$logo_url = base_url(ltrim($logo_setting, '/'));
			}
		} else {
			if (!empty($site_row[0]['site_logo'])) {
				$logo_url = base_url('uploads/site_data/' . $site_row[0]['site_logo']);
			} else {
				$logo_url = base_url('assets/images/logo.png');
			}
		}
		return array(
			'auth_brand_name' => $brand_name,
			'auth_brand_logo_url' => $logo_url,
		);
	}

    function index(){
      $data['title'] =$this->lang->line('ltr_home');
      $data['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
      
      $data['Allcourses'] = $this->db_model->select_data('*','courses use index (id)',array('status'=>'1','admin_id'=>'1'),'');
      //print_r($data['Allcourses']);
      // die();
      $data['Allfacilities'] = $this->db_model->select_data('*','facilities use index (id)',array('status'=>'1'),6);
      $data['courses'] = $this->db_model->select_data('course_name','courses use index (id)',array('status'=>'1','admin_id'=>'1'),5);
      $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
       $batches = $this->db_model->select_data('*','batches use index (id)',array('status'=>'1','admin_id'=>'1'),3,array('id','DESC'));
	  $data['site_Details'] = $this->db_model->select_data('*','site_details',array('id'=>'1'),1);
       $data['currency_decimal'] =$this->general_settings('currency_decimal_code');
	  if(!empty($batches)){
		  foreach($batches as $key =>$value){
			  $batches[$key]['description'] = $this->readMoreWord($value['description'], 150);
		  }
		  $data['batches']= $batches;
	  }else{
		  $data['batches'] =''; 
	  }
      	  $this->load->view('common/front_header',$data);
		  $this->load->view('frontend/home',$data);
		  $this->load->view('common/front_footer',$data);
    }

    function login(){
      if(isset($this->session->userdata['role']))
      {
        $role = $this->session->userdata['role'];
        if($role==1){
          redirect(base_url().'admin/dashboard');
        }elseif($role==3){
          redirect(base_url().'teacher/dashboard');
        }else if($role=='student'){
          redirect(base_url('student/my-course'));
        }
      } 
      $header['title']=$this->lang->line('ltr_login'); 
      $data = $this->auth_brand_view_data();
      $next = trim((string) $this->input->get('next'));
      if (strpos($next, '://') !== false) {
          $pu = parse_url($next);
          $next = isset($pu['path']) ? ltrim((string) $pu['path'], '/') : '';
      } else {
          $next = ltrim($next, '/');
      }
      $data['login_next'] = '';
      if (preg_match('~^(?i)shop/checkout/[0-9]+$~', $next)) {
          $data['login_next'] = $next;
      }
      $this->load->vars($data);
      $this->load->view('common/auth_header',$header);
      $this->load->view('frontend/login', $data);
      $this->load->view('common/auth_footer');
    }
    
    function register(){
     
      $header['title']=$this->lang->line('ltr_register'); 
      $data = $this->auth_brand_view_data();
      $this->load->view('common/auth_header',$header);
      $this->load->view('frontend/register', $data);
      $this->load->view('common/auth_footer');
    }

    function forgot_password(){
      $header['title']=$this->lang->line('ltr_forgot_password'); 
      $data = $this->auth_brand_view_data();
      $this->load->vars($data);
      $this->load->view('common/auth_header',$header);
      $this->load->view('frontend/forgot_password', $data);
      $this->load->view('common/auth_footer');
    }

    function about(){
      $data['title'] = $this->lang->line('ltr_about'); 
      $data['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
      $data['courses'] = $this->db_model->select_data('course_name','courses use index (id)',array('status'=>'1','admin_id'=>'1'),5);
      $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
      $this->load->view('common/front_header',$data);
      $this->load->view('frontend/about',$data);
      $this->load->view('common/front_footer',$data);
    }
    
    function courses(){
    
     $header['title']=$this->lang->line('ltr_live_class');
   
      $header['title'] =$this->lang->line('ltr_courses_offered'); 
      $header['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
      $data['courses'] = $this->db_model->select_data('course_name','courses use index (id)',array('status'=>'1'),5);
      $data['category_data'] = $this->db_model->select_data('id,name,slug','batch_category use index (id)',array('status'=>'1'));
	  $batches = $this->db_model->select_data('*','batches use index (id)',array('status'=>'1'));
// 	  $batches = $this->db_model->select_data('*','batches use index (id)',array('status'=>'1'),'',array('id','desc'));
	  if(!empty($batches)){
		  foreach($batches as $key =>$value){
			  $batches[$key]['description'] = $this->readMoreWord($value['description'], 150);
		  }
		  $data['batches']= $batches;
	  }else{
		  $data['batches'] =''; 
	  }
	   $data['video_lectures'] = $this->db_model->select_data('*','video_lectures use index (id)',array('status'=>1,'preview_type'=>'preview'),'',array('id','desc'));
    //   $data['Allcourses'] = $this->db_model->select_data('*','courses use index (id)',array('status'=>'1','admin_id'=>'1'),'');
        $data['Allcourses'] = $this->db_model->select_data('*','courses use index (id)',array('status'=>'1'),'');
      $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
	  $data['site_Details'] = $this->db_model->select_data('*','site_details',array('id'=>'1'),1);
	  $data['currency_decimal'] =$this->general_settings('currency_decimal_code');
	  $data['trending_courses'] = $this->db_model->select_data('*','batches use index (id)',array('no_of_student = (SELECT MAX(no_of_student) FROM batches)','status'=>'1'));
	  $data['free_courses'] = $this->db_model->select_data('*','batches use index (id)',array('status'=>'1','batch_type'=>'1'),'',array('id','desc'));
	  //print_r($data['free_courses']);
	  $data['new_courses'] = $this->db_model->select_data('*','batches use index (id)',array('status'=>'1'),'',array('id','desc'));
        $this->load->view('common/front_header',$header);
        $this->load->view('frontend/product',$data);
        $this->load->view('common/front_footer');
    }
    

//     function courses(){
//       $data['title'] =$this->lang->line('ltr_courses_offered'); 
//       $data['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
//       $data['courses'] = $this->db_model->select_data('course_name','courses use index (id)',array('status'=>'1','admin_id'=>'1'),5);
      
// 	  $batches = $this->db_model->select_data('*','batches use index (id)',array('status'=>'1','admin_id'=>'1'));
// 	  if(!empty($batches)){
// 		  foreach($batches as $key =>$value){
// 			  $batches[$key]['description'] = $this->readMoreWord($value['description'], 150);
// 		  }
// 		  $data['batches']= $batches;
// 	  }else{
// 		  $data['batches'] =''; 
// 	  }
//       $data['Allcourses'] = $this->db_model->select_data('*','courses use index (id)',array('status'=>'1','admin_id'=>'1'),'');
//       $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
// 	  $data['site_Details'] = $this->db_model->select_data('*','site_details',array('id'=>'1'),1);
// 	  $data['currency_decimal'] =$this->general_settings('currency_decimal_code');
//       $this->load->view('common/front_header',$data);
//       $this->load->view('frontend/courses',$data);
//       $this->load->view('common/front_footer',$data);
//     }

// 	 function courses_details($id=""){
// 		  $data['title'] =$this->lang->line('ltr_course_details'); 
// 		  $data['currency_decimal'] =$this->general_settings('currency_decimal_code');
// 		  $data['site_Details'] = $this->db_model->select_data('*','site_details',array('id'=>'1'),1);
// 		  $data['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
// 		  $data['singel_batches'] = $this->db_model->select_data('*','batches use index (id)',array('status'=>'1','admin_id'=>'1','id'=>$id));
// 		  $data['batch_fecherd'] = $this->db_model->select_data('*','batch_fecherd',array('batch_id'=>$id));
// 		  $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
// 		  $batches = $this->db_model->select_data('*','batches use index (id)',array('status'=>'1','admin_id'=>'1','id !='=>$id));
// 		  if(!empty($batches)){
// 			  foreach($batches as $key =>$value){
// 				  $batches[$key]['description'] = $this->readMoreWord($value['description'], 150);
// 			  }
// 			  $data['batches']= $batches;
// 		  }else{
// 			  $data['batches'] =''; 
// 		  }
//       $like = array('batch','"'.$id.'"');
//       $data['video_lectures'] = $this->db_model->select_data('*','video_lectures use index (id)',array('status'=>1),'','',$like,'','subject');
// 		  $this->load->view('common/front_header',$data);
// 		  $this->load->view('frontend/courses_details',$data);
// 		  $this->load->view('common/front_footer',$data);
// 	 }
	 
function courses_details($id=""){
	if (empty($id)) {
		redirect(base_url('courses-offered'));
		return;
	}
	$raw_id = trim((string) $id);
	$clean_id = urldecode($raw_id);

	$data['title'] = $this->lang->line('ltr_course_details'); 
	$data['currency_decimal'] = $this->general_settings('currency_decimal_code');
	$data['site_Details'] = $this->db_model->select_data('*','site_details',array('id'=>'1'),1);
	$data['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);

	// 1. Try finding in `batches` by ID or slug
	$singel_batches = array();
	if (ctype_digit($raw_id)) {
		$singel_batches = $this->db_model->select_data('*','batches',array('status'=>'1','id'=>(int)$raw_id));
	} else {
		$singel_batches = $this->db_model->select_data('*','batches',array('status'=>'1','slug'=>$raw_id));
		if (empty($singel_batches) && $clean_id !== $raw_id) {
			$singel_batches = $this->db_model->select_data('*','batches',array('status'=>'1','slug'=>$clean_id));
		}
	}

	// 2. Fallback: Try `courses` table (paid catalog)
	if (empty($singel_batches)) {
		$course_row = array();
		if (ctype_digit($raw_id)) {
			$course_row = $this->db_model->select_data('*','courses',array('id'=>(int)$raw_id),1);
		} else {
			$course_row = $this->db_model->select_data('*','courses',array('slug'=>$raw_id),1);
			if (empty($course_row) && $clean_id !== $raw_id) {
				$course_row = $this->db_model->select_data('*','courses',array('slug'=>$clean_id),1);
			}
			if (empty($course_row)) {
				$course_row = $this->db->query("SELECT * FROM `courses` WHERE `slug` = " . $this->db->escape($raw_id) . " OR `slug` = " . $this->db->escape($clean_id) . " LIMIT 1")->result_array();
			}
		}
		if (!empty($course_row)) {
			$c = $course_row[0];
			$singel_batches = array(array(
				'id' => (int) $c['id'],
				'batch_name' => (string) $c['course_name'],
				'description' => isset($c['short_description']) && $c['short_description'] !== '' ? $c['short_description'] : (isset($c['description']) ? $c['description'] : ''),
				'batch_type' => (isset($c['sale_price']) && (float)$c['sale_price'] > 0) ? 2 : 1,
				'batch_price' => isset($c['mrp']) ? $c['mrp'] : (isset($c['price_regular']) ? $c['price_regular'] : 0),
				'batch_offer_price' => isset($c['sale_price']) ? $c['sale_price'] : 0,
				'batch_image' => isset($c['image']) ? $c['image'] : '',
				'status' => '1',
			));
		}
	}

	// 3. Fallback: Try `library_courses` table (Free E-Library)
	if (empty($singel_batches)) {
		$lib_row = array();
		if (ctype_digit($raw_id)) {
			$lib_row = $this->db_model->select_data('*','library_courses',array('id'=>(int)$raw_id),1);
		} else {
			$lib_row = $this->db_model->select_data('*','library_courses',array('slug'=>$raw_id),1);
			if (empty($lib_row) && $clean_id !== $raw_id) {
				$lib_row = $this->db_model->select_data('*','library_courses',array('slug'=>$clean_id),1);
			}
		}
		if (!empty($lib_row)) {
			$lc = $lib_row[0];
			$singel_batches = array(array(
				'id' => (int) $lc['id'],
				'batch_name' => (string) $lc['name'],
				'description' => isset($lc['description']) ? (string) $lc['description'] : '',
				'batch_type' => 1, // Free
				'batch_price' => 0,
				'batch_offer_price' => 0,
				'batch_image' => isset($lc['cover_image']) ? $lc['cover_image'] : '',
				'status' => '1',
			));
		}
	}

	// If still not found, redirect back
	if (empty($singel_batches)) {
		redirect(base_url('courses-offered'));
		return;
	}

	$batch_id = $singel_batches[0]['id'];
	$data['singel_batches'] = $singel_batches;
	$data['batch_fecherd'] = $this->db_model->select_data('*','batch_fecherd',array('batch_id'=>$batch_id));
	$data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
	$batches = $this->db_model->select_data('*','batches use index (id)',array('status'=>'1','id !='=>$batch_id));
	if(!empty($batches)){
		foreach($batches as $key =>$value){
			$batches[$key]['description'] = $this->readMoreWord($value['description'], 150);
		}
		$data['batches']= $batches;
	}else{
		$data['batches'] =''; 
	}
	$data['getsubjectchapter'] = $this->db_model->select_data('*','batch_subjects use index (id)',array('batch_id'=>$batch_id),'','','','');

	$this->load->view('common/front_header',$data);
	$this->load->view('frontend/courses_details',$data);
	$this->load->view('common/front_footer',$data);
}
	 
	 function enroll_now($id=""){
		  $data['title'] =$this->lang->line('ltr_enroll_now'); 
		  if(isset($_SESSION['uid'])){
		      $cond = array('status'=>'1','id'=>$id);
		  }else{
		      $cond = array('status'=>'1','id'=>$id);
		  }
		  $data['currency_code'] =$this->general_settings('currency_code');
		  $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
		  $data['site_Details'] = $this->db_model->select_data('*','site_details',array('id'=>'1'),1);
		  $data['singel_batches'] = $this->db_model->select_data('*','batches use index (id)',$cond);
		   $data['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
		  $this->load->view('common/front_header',$data);
		  $this->load->view('frontend/enroll_now',$data);
		  $this->load->view('common/front_footer',$data);
	 }
	 
    function facilities(){
      $data['title'] = $this->lang->line('ltr_facilities');
      $data['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
      $data['courses'] = $this->db_model->select_data('course_name','courses use index (id)',array('status'=>'1','admin_id'=>'1'),5);
      $data['Allfacilities'] = $this->db_model->select_data('*','facilities use index (id)',array('status'=>'1'),6);
      $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
      $this->load->view('common/front_header',$data);
      $this->load->view('frontend/facilities',$data);
      $this->load->view('common/front_footer',$data);
    }

    function contact(){
      $data['title'] = $this->lang->line('ltr_contact_us');
      $data['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
      $data['courses'] = $this->db_model->select_data('course_name','courses use index (id)',array('status'=>'1','admin_id'=>'1'),5);
      $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
      $this->load->view('common/front_header',$data);
      $this->load->view('frontend/contact',$data);
      $this->load->view('common/front_footer',$data);
    }

    function gallery(){
      $data['title'] = $this->lang->line('ltr_gallery');
      $data['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
      $data['courses'] = $this->db_model->select_data('course_name','courses use index (id)',array('status'=>'1','admin_id'=>'1'),5);
      $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
      $this->load->view('common/front_header',$data);
      $this->load->view('frontend/gallery',$data);
      $this->load->view('common/front_footer',$data);
    }

    function video_gallery(){
      $data['title'] =$this->lang->line('ltr_video_gallery'); 
      $data['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
      $data['courses'] = $this->db_model->select_data('course_name','courses use index (id)',array('status'=>'1','admin_id'=>'1'),5);
      $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
      $this->load->view('common/front_header',$data);
      $this->load->view('frontend/video_gallery',$data);
      $this->load->view('common/front_footer',$data);
    }
    
    function privacypolicy(){
      $data['title'] = $this->lang->line('ltr_privacy_policy');
      $data['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
      $data['courses'] = $this->db_model->select_data('course_name','courses use index (id)',array('status'=>'1','admin_id'=>'1'),5);
      $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
      $data['policy'] = $this->db_model->select_data('*','privacy_policy_data',array('id'=>'1'),1);
      $this->load->view('common/front_header',$data);
      $this->load->view('frontend/privacypolicy',$data);
      $this->load->view('common/front_footer',$data);
    }
     function privacyandpolicy(){
      $data['title'] = $this->lang->line('ltr_privacy_policy');
      $data['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
      $data['courses'] = $this->db_model->select_data('course_name','courses use index (id)',array('status'=>'1','admin_id'=>'1'),5);
      $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
      $data['policy'] = $this->db_model->select_data('*','privacy_policy_data',array('id'=>'1'),1);
      
      $this->load->view('frontend/privacyandpolicy',$data);
     
    }
    
    function termscondition(){
      $data['title'] = $this->lang->line('ltr_privacy_policy');
      $data['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
      $data['courses'] = $this->db_model->select_data('course_name','courses use index (id)',array('status'=>'1','admin_id'=>'1'),5);
      $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
      $data['terms'] = $this->db_model->select_data('*','term_condition_data',array('id'=>'1'),1);
      $this->load->view('common/front_header',$data);
      $this->load->view('frontend/termscondition',$data);
      $this->load->view('common/front_footer',$data);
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
	
	// Legacy PayPal routes removed — batch "buy now" should use Razorpay via the app or LMS.
	function paypal_success(){
		redirect(base_url('login'));
	}
	function paypal_cancel(){
		redirect(base_url('login'));
	}
	function paypal_ipn(){
		header('HTTP/1.1 410 Gone');
		echo 'disabled';
		exit;
	}
	function paypal_form($batch_id=''){
		redirect(base_url('login'));
	} 
	function themes_option(){
      $data['title'] = $this->lang->line('ltr_themes_option');
      $data['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
      $data['courses'] = $this->db_model->select_data('course_name','courses use index (id)',array('status'=>'1','admin_id'=>'1'),5);
      $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
      $data['terms'] = $this->db_model->select_data('*','term_condition_data',array('id'=>'1'),1);
      $data['theme_color'] = $this->db_model->select_data('*','theme_color use index (id)',array('status'=>'1'),'',array('id','desc'));
      if (empty($data['theme_color'])) {
          $data['theme_color'] = array(array(
              'id' => '',
              'admin_themes' => '{}',
              'teacher_themes' => '{}',
              'student_themes' => '{}',
              'frontend_themes' => '{}',
              'login_themes' => '{}',
          ));
      }
      $this->load->view('common/admin_header',$data);
      $this->load->view('admin/themes_option',$data);
      $this->load->view('common/admin_footer',$data);
	}

	function blog($id=""){ 
      $header['title']=$this->lang->line('ltr_blog');
	  $header['frontend_details'] = $this->db_model->select_data('*','frontend_details',array('id'=>'1'),1);
	  $this->load->view('common/front_header',$header);
	  if(empty($id)){
		  $data['gallery'] = $this->db_model->select_data('image, title','gallery use index (id)',array('status'=>'1','type'=>'Image'),9,array('id','desc'));
		  $data['blog']=$this->db_model->select_data('*','blog',array('status'=>1),5,array('id','desc'));
		  $data['recent_blog']=$this->db_model->select_data('*','blog',array('status'=>1),5,array('id','desc'));
		  $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
		  $this->load->view('frontend/blog',$data);
	  }else{
	      $data['blog']=$this->db_model->select_data('*','blog',array('status'=>1,'id'=>$id));
		  $data['recent_blog']=$this->db_model->select_data('*','blog',array('status'=>1),5,array('id','desc'));
          $data['id'] = $id;	
		  $data['comments'] = $this->db_model->select_data('*','blog_comments',array('blog_id'=>$id,'status'=>1));	
		  $data['facilities'] = $this->db_model->select_data('title','facilities use index (id)',array('status'=>'1'),5);
		   $data['gallery'] = $this->db_model->select_data('image, title','gallery use index (id)',array('status'=>'1','type'=>'Image'),9,array('id','desc'));
		  $this->load->view('frontend/singel_blog',$data);		  
	  }
      $this->load->view('common/front_footer');
    } 
	function convertCurrency(){
		// Legacy helper — currency conversion is handled via Ajaxcall::convertCurrency for admin JS.
		return number_format(0.0, 2, '.', '');
	}
    public function testMail(){
        // Security: Only super-admin can trigger test emails
        if ((int)$this->session->userdata('role') !== 1 || (int)$this->session->userdata('super_admin') !== 1) {
            show_404();
            return;
        }
        $this->SendMail($this->general_settings('smtp_mail'),'Test Email','This is a test email from your LMS.');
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
           echo $this->email->print_debugger();
           echo "dsdas";
            return true;
        }
        
    function test(){
        // Security: disabled debug endpoint
        show_404();
    }
    function ccavenue(){
   
        $this->load->helper('common');
    	$order_id     = rand(1000000,9999999);  
    	$amount       = 1;
    	$currency     = 'INR';
    	$mid          = 'PLACEHOLDER_MID';
    	$redirect_url = base_url('home/ccav_resp');
    	$cancel_url   = base_url('home/ccav_resp');
    
    	$access_code = 'PLACEHOLDER_ACCESS_CODE';	//Shared by CCAVENUES
    	$working_key = 'PLACEHOLDER_WORKING_KEY';	//Shared by CCAVENUES
    
    	$merchant_data = 'currency='.$currency.'&merchant_id='.$mid.'&order_id='.$order_id.'&redirect_url='.$redirect_url.'&cancel_url='.$cancel_url.'&amount='.$amount;
    	$data['encrypted_data'] = encrypt($merchant_data, $working_key); // Method for encrypting the data.
		$data['access_code'] = $access_code;
    	$this->load->view('ccavenue',$data);
    }    
    public function ccav_resp(){
        if(isset($_POST['encResp'])){
            $this->load->helper('common');
            $workingKey     = "PLACEHOLDER_WORKING_KEY";	//Working Key should be provided here.
            $encResponse    = $_POST['encResp'];					//This is the response sent by the CCAvenue Server
            $rcvdString     = decrypt($encResponse, $workingKey);	//Crypto Decryption used as per the specified working key.
            $this->Common_model->insert('test_ccav',array('ccav_resp'=>$rcvdString));
            echo "<pre>".$rcvdString; //decrypted response
        }else{
              redirect(base_url('home/ccavenue'));
        }
    }

    
}