<!DOCTYPE html>
<html lang="en" dir="ltr">
<!--<![endif]-->
<!-- Header Start --> 
<head>
	<meta name="robots" content="noindex, nofollow">
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
	<title> <?php echo html_escape($this->common->siteTitle).((isset($title) && !empty($title)) ? ' | '.$title:'');?></title>
	<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate" />
	<meta http-equiv="Pragma" content="no-cache" />
	<meta http-equiv="Expires" content="0" />
	
	<meta content="width=device-width, initial-scale=1.0" name="viewport" />
	<meta name="description"  content="<?php echo html_escape($this->common->siteDescription); ?>"/>
	<meta name="keywords" content="<?php echo html_escape($this->common->siteKeywords); ?>"/>
	<meta name="author"  content="<?php echo html_escape($this->common->siteAuthorName); ?>"/>
	<meta name="MobileOptimized" content="320"/>

	<!-- main css section start-->
	<link rel="stylesheet" type="text/css" href="<?php echo base_url().'assets/css/fontawesome.min.css';?>"/>
	<link rel="stylesheet" type="text/css" href="<?php echo base_url().'assets/css/jquery-ui.css';?>"/>
	<link rel="stylesheet" type="text/css" href="<?php echo base_url();?>assets/js/datatable/dataTables.bootstrap.css">
	<link rel="stylesheet" type="text/css" href="<?php echo base_url().'assets/css/toastr.min.css';?>"/>
	<link rel="stylesheet" type="text/css" href="<?php echo base_url().'assets/css/bootstrap.min.css';?>"/>	
	<link rel="stylesheet" type="text/css" href="<?php echo base_url();?>assets/js/timepicker/bootstrap-clockpicker.min.css">
	<link rel="stylesheet" type="text/css" href="<?php echo base_url().'assets/css/magnific-popup.css';?>"/>
	<link rel="stylesheet" type="text/css" href="<?php echo base_url().'assets/css/icofont.css';?>"/>
	<link rel="stylesheet" type="text/css" href="<?php echo base_url().'assets/css/font.css';?>"/>
	<link rel="stylesheet" type="text/css" href="<?php echo base_url().'assets/css/select2.min.css';?>"/>
	<!-- File-versioned cache: retains cached CSS until the stylesheet actually changes. -->
	<link rel="stylesheet" type="text/css" href="<?php echo base_url();?>assets/css/backend.css?<?php echo filemtime(FCPATH . 'assets/css/backend.css');?>"/>
	<!-- Additive dashboard-only enhancement layer; legacy layouts remain intact. -->
	<link rel="stylesheet" type="text/css" href="<?php echo base_url();?>assets/css/dashboard-modern.css?<?php echo filemtime(FCPATH . 'assets/css/dashboard-modern.css');?>"/>
    <link rel="stylesheet" type="text/css" href="<?php echo base_url();?>assets/css/backend-rtl.css?<?php echo filemtime(FCPATH . 'assets/css/backend-rtl.css');?>"/>
	<!-- favicon links -->
	<link rel="shortcut icon" type="image/x-icon" href="<?php echo html_escape($this->common->siteFavicon); ?>" />
    	<?php 
    $colorsData =$this->common->theme_colors;
    
    $student_themes = json_decode($colorsData[0]['student_themes'],true);
    // print_r($student_themes);die;
    ?>
    <style>
    :root {
    --Primary-Color:<?php echo isset($student_themes['student_primary'])?$student_themes['student_primary']:'#4d4a81';?>;
    --Secondary-Color:<?php echo isset($student_themes['student_secondary'])?$student_themes['student_secondary']:'#f7f7fb';?> ;
    --delete-Color:<?php echo isset($student_themes['student_accent'])?$student_themes['student_accent']:'#f62d51';?> ;
    --Alternate-Text-Color:<?php echo isset($student_themes['student_text'])?$student_themes['student_text']:'#ffffff';?> ;
    --Active-icon-Color:<?php echo isset($student_themes['student_alternate'])?$student_themes['student_alternate']:'#3ac0da';?>;
     --edit-icon-Color:<?php echo isset($student_themes['student_header'])?$student_themes['student_header']:'#5fc5ff';?>;
     
    }
    </style>
	<script>
		var base_url = "<?php echo base_url();?>";
		var site_logo = "<?php echo base_url();?>assets/images/favicon.png";
		var rzp_key ="<?php echo $this->common->rzp_key ?>";
        var ltr_status_msg = "<?php echo html_escape($this->common->languageTranslator('ltr_status_msg')); ?>";
		var ltr_matching_msg = "<?php echo html_escape($this->common->languageTranslator('ltr_matching_msg')); ?>";
		var ltr_select_chapter ="<?php echo html_escape($this->common->languageTranslator('ltr_select_chapter')); ?>";
		var ltr_select_subject ="<?php echo html_escape($this->common->languageTranslator('ltr_select_subject')); ?>";
		var ltr_subject ="<?php echo html_escape($this->common->languageTranslator('ltr_subject')); ?>";
		var ltr_teacher ="<?php echo html_escape($this->common->languageTranslator('ltr_teacher')); ?>";
		var ltr_select_teacher ="<?php echo html_escape($this->common->languageTranslator('ltr_select_teacher')); ?>";
		var ltr_start_date ="<?php echo html_escape($this->common->languageTranslator('ltr_start_date')); ?>";
		var ltr_end_date ="<?php echo html_escape($this->common->languageTranslator('ltr_end_date')); ?>";
		var ltr_start_time ="<?php echo html_escape($this->common->languageTranslator('ltr_start_time')); ?>";
		var ltr_end_time ="<?php echo html_escape($this->common->languageTranslator('ltr_end_time')); ?>";
        var ltr_cant_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_cant_msg')); ?>";
        var ltr_are_you_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_are_you_msg')); ?>";
        var ltr_add_course ="<?php echo html_escape($this->common->languageTranslator('ltr_add_course')); ?>";
        var ltr_edit_course ="<?php echo html_escape($this->common->languageTranslator('ltr_edit_course')); ?>";
        var ltr_add_doubts_date_class ="<?php echo html_escape($this->common->languageTranslator('ltr_add_doubts_date_class')); ?>";
        var ltr_add_new_exam ="<?php echo html_escape($this->common->languageTranslator('ltr_add_new_exam')); ?>";
        var ltr_end_date_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_end_date_msg')); ?>";
        var ltr_subject_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_subject_msg')); ?>";
        var ltr_characters_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_characters_msg')); ?>";
        var ltr_password_student_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_password_student_msg')); ?>";
        var ltr_enrollment_id ="<?php echo html_escape($this->common->languageTranslator('ltr_enrollment_id')); ?>";
        var ltr_password ="<?php echo html_escape($this->common->languageTranslator('ltr_password')); ?>";
        var ltr_add_another_student ="<?php echo html_escape($this->common->languageTranslator('ltr_add_another_student')); ?>";
        var ltr_select_batch_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_select_batch_msg')); ?>";
		var ltr_select_batch ="<?php echo html_escape($this->common->languageTranslator('ltr_select_batch')); ?>";
        var ltr_changed_batch_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_changed_batch_msg')); ?>";
        var ltr_changed_password_for_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_changed_password_for_msg')); ?>";
        var ltr_confirm_password_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_confirm_password_msg')); ?>";
        var ltr_password_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_password_msg')); ?>";
        var ltr_subject_name_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_subject_name_msg')); ?>";
        var ltr_letters_characters_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_letters_characters_msg')); ?>";
        var ltr_subject_updated_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_subject_updated_msg')); ?>";
        var ltr_subject_add_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_subject_add_msg')); ?>";
        var ltr_subject_exists_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_subject_exists_msg')); ?>";
        var ltr_are_you_so_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_are_you_so_msg')); ?>";
        var ltr_subject_delete_alert_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_subject_delete_alert_msg')); ?>";
        var ltr_atleast_chapter_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_atleast_chapter_msg')); ?>";
        var ltr_add_chapter_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_add_chapter_msg')); ?>";
        var ltr_exists_chapter_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_exists_chapter_msg')); ?>";
        var ltr_chapter_name_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_chapter_name_msg')); ?>";
        var ltr_chapter_updated_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_chapter_updated_msg')); ?>";
        var ltr_chapter_delete_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_chapter_delete_msg')); ?>";
        var ltr_loading_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_loading_msg')); ?>";
        var ltr_select_subject_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_select_subject_msg')); ?>";
        var ltr_select_subject_both_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_select_subject_both_msg')); ?>";
        var ltr_word_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_word_msg')); ?>";
        var ltr_answer_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_answer_msg')); ?>";
        var ltr_start_date_greater_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_start_date_greater_msg')); ?>";
        var ltr_add_teacher ="<?php echo html_escape($this->common->languageTranslator('ltr_add_teacher')); ?>";
        var ltr_edit_teacher ="<?php echo html_escape($this->common->languageTranslator('ltr_edit_teacher')); ?>";
        var ltr_update_teacher ="<?php echo html_escape($this->common->languageTranslator('ltr_update_teacher')); ?>";
        var ltr_add_extra_class ="<?php echo html_escape($this->common->languageTranslator('ltr_add_extra_class')); ?>";
        var ltr_add_class ="<?php echo html_escape($this->common->languageTranslator('ltr_add_class')); ?>";
        var ltr_edit_extra_class ="<?php echo html_escape($this->common->languageTranslator('ltr_edit_extra_class')); ?>";
        var ltr_update_class ="<?php echo html_escape($this->common->languageTranslator('ltr_update_class')); ?>";
        var ltr_past_time_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_past_time_msg')); ?>";
        var ltr_end_greater_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_end_greater_msg')); ?>";
        var ltr_today_greater_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_today_greater_msg')); ?>";
        var ltr_class_already_added_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_class_already_added_msg')); ?>";
        var ltr_valid_time_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_valid_time_msg')); ?>";
        var ltr_select_date_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_select_date_msg')); ?>";
        var ltr_atleast_question_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_atleast_question_msg')); ?>";
        var ltr_select_year_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_select_year_msg')); ?>";
        var ltr_select_paper_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_select_paper_msg')); ?>";
        var ltr_add_facility ="<?php echo html_escape($this->common->languageTranslator('ltr_add_facility')); ?>";
        var ltr_edit_facility ="<?php echo html_escape($this->common->languageTranslator('ltr_edit_facility')); ?>";
        var ltr_add_assignment ="<?php echo html_escape($this->common->languageTranslator('ltr_add_assignment')); ?>";
        var ltr_edit_assignment ="<?php echo html_escape($this->common->languageTranslator('ltr_edit_assignment')); ?>";
        var ltr_update_assignment ="<?php echo html_escape($this->common->languageTranslator('ltr_update_assignment')); ?>";
        var ltr_select_from_date_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_select_from_date_msg')); ?>";
        var ltr_select_to_date_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_select_to_date_msg')); ?>";
        var ltr_batch_inactive_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_batch_inactive_msg')); ?>";
        var ltr_mark_complete ="<?php echo html_escape($this->common->languageTranslator('ltr_mark_complete')); ?>";
        var ltr_complete ="<?php echo html_escape($this->common->languageTranslator('ltr_complete')); ?>";
        var ltr_all_fields_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_all_fields_msg')); ?>";
        var ltr_hide_password ="<?php echo html_escape($this->common->languageTranslator('ltr_hide_password')); ?>";
        var ltr_change_password ="<?php echo html_escape($this->common->languageTranslator('ltr_change_password')); ?>";
        var ltr_new_password_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_new_password_msg')); ?>";
        var ltr_all_test_record_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_all_test_record_msg')); ?>";
        var ltr_once_deleted_alert_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_once_deleted_alert_msg')); ?>";
        var ltr_are_deleted_alert_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_are_deleted_alert_msg')); ?>";
        var ltr_updated_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_updated_msg')); ?>";
        var ltr_alert_updated_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_alert_updated_msg')); ?>";
        var ltr_category_changed_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_category_changed_msg')); ?>";
        var ltr_invalid_birth_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_invalid_birth_msg')); ?>";
        var ltr_to_greater_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_to_greater_msg')); ?>";
        var ltr_message ="<?php echo html_escape($this->common->languageTranslator('ltr_message')); ?>";
        var ltr_add_live_class ="<?php echo html_escape($this->common->languageTranslator('ltr_add_live_class')); ?>";
        var ltr_edit_live_class ="<?php echo html_escape($this->common->languageTranslator('ltr_edit_live_class')); ?>";
        var ltr_atleast_student_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_atleast_student_msg')); ?>";
        var ltr_atleast_date_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_atleast_date_msg')); ?>";
        var ltr_maximum40_characters_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_maximum40_characters_msg')); ?>";
        var ltr_maximum50_characters_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_maximum50_characters_msg')); ?>";
        var ltr_double_class_date_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_double_class_date_msg')); ?>";
		var ltr_ok ="<?php echo html_escape($this->common->languageTranslator('ltr_ok')); ?>";
		var ltr_cancel ="<?php echo html_escape($this->common->languageTranslator('ltr_cancel')); ?>";
		var ltr_select_student ="<?php echo html_escape($this->common->languageTranslator('ltr_select_student')); ?>";
		var ltr_description ="<?php echo html_escape($this->common->languageTranslator('ltr_description')); ?>";
		var ltr_can_remove_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_can_remove_msg')); ?>";
		var ltr_some_required ="<?php echo html_escape($this->common->languageTranslator('ltr_some_required')); ?>";
        var ltr_only_letters_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_only_letters_msg')); ?>";
        var ltr_search ="<?php echo html_escape($this->common->languageTranslator('ltr_search')); ?>";
        var ltr_show ="<?php echo html_escape($this->common->languageTranslator('ltr_show')); ?>";
        var ltr_heading  ="<?php echo html_escape($this->common->languageTranslator('ltr_heading')); ?>";
        var ltr_sub_heading  ="<?php echo html_escape($this->common->languageTranslator('ltr_sub_heading')); ?>";
        var ltr_batch_speci_heading  ="<?php echo html_escape($this->common->languageTranslator('ltr_batch_speci_heading')); ?>";
        var ltr_fecherd  ="<?php echo html_escape($this->common->languageTranslator('ltr_fecherd')); ?>";
        var ltr_email  ="<?php echo html_escape($this->common->languageTranslator('ltr_email')); ?>";
        var ltr_wrong_credentials_msg  ="<?php echo html_escape($this->common->languageTranslator('ltr_wrong_credentials_msg')); ?>";
        var ltr_batch_spe_msg  ="<?php echo html_escape($this->common->languageTranslator('ltr_batch_spe_msg')); ?>";
        var ltr_you_delete  ="<?php echo html_escape($this->common->languageTranslator('ltr_you_delete')); ?>";
        var ltr_i_learn  ="<?php echo html_escape($this->common->languageTranslator('ltr_i_learn')); ?>";
        var ltr_chapters  ="<?php echo html_escape($this->common->languageTranslator('ltr_chapters')); ?>";
        var ltr_offer_price_msg  ="<?php echo html_escape($this->common->languageTranslator('ltr_offer_price_msg')); ?>";
        var ltr_batch_price_msg  ="<?php echo html_escape($this->common->languageTranslator('ltr_batch_price_msg')); ?>";
        var ltr_payment_msg  ="<?php echo html_escape($this->common->languageTranslator('ltr_payment_msg')); ?>";
        var ltr_something_msg  ="<?php echo html_escape($this->common->languageTranslator('ltr_something_msg')); ?>";
        var ltr_live_class_msg  ="<?php echo html_escape($this->common->languageTranslator('ltr_live_class_msg')); ?>";
        var mock_config ;
	</script>
</head>
<body class="">
<!----- Preloader Box ----->
<div class="edu_preloader">
	<div class="edu_status">
		<img src="<?php echo html_escape($this->common->siteLoader); ?>" alt="loader">
	</div>
</div>
<!----- Preloader Box ----->
<script>
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        var p = document.querySelector('.edu_preloader');
        if (p && p.style.display !== 'none') {
            p.style.transition = 'opacity .2s ease';
            p.style.opacity = '0';
            setTimeout(function(){ p.style.display = 'none'; }, 220);
        }
    }, 350);
});
</script>
<?php
	$cur_arr = explode('/',$_SERVER['REQUEST_URI']); 
	$timezoneDB = $this->db_model->select_data('timezone','site_details',array('id'=>1));

	if(isset($timezoneDB[0]['timezone']) && !empty($timezoneDB[0]['timezone'])){
		date_default_timezone_set($timezoneDB[0]['timezone']);
	}
	
	$admin_id = $this->session->userdata('admin_id');
	$student_id = $this->session->userdata('uid');
	$student_batches_for_top = $this->db_model->select_data(
		'batches.id as batch_id,batches.batch_name',
		'batches use index (id)',
		array('batches.status' => '1', 'student_id' => $student_id),
		'',
		array('batches.batch_name', 'asc'),
		'',
		array('sudent_batchs', 'sudent_batchs.batch_id=batches.id')
	);
	$condN = "admin_id = $admin_id AND student_id = $student_id AND status = 1 AND read_status = 0";
	$notice_count = $this->db_model->countAll('notices use index(id)',$condN);

	$nex_student_uri_seg2 = strtolower((string)$this->uri->segment(2));
	$nex_hide_student_header_back = ($nex_student_uri_seg2 === 'my-course');

?>
<div class="edu_header_sidebar">
	<header class="edu_left_header">
		<div class="edu_admin_logo">
			<a href="<?php echo base_url('student/my-course')?>"><img src="<?php echo html_escape($this->common->siteLogo); ?>" class="logoRelativeCls main_logo" alt="Logo"></a>
			<a href="#"><img src="<?php echo html_escape($this->common->siteminiLogo); ?>" class="mini_logo" alt="Minilogo"></a>
		    <div class="edu_header_close responsive_btn">
        		<span></span>
                <span></span>
                <span></span>
        	</div>
		</div>
		<div class="edu_admin_header_right">
			<div class="edu_admin_menu">
			    <div class="edu_page_title mr-3 desktop-res-none">
            <a href="<?php echo base_url('student/my-course');?>" class="edu_admin_btn">My Courses</a>
        </div>
				<ul>
					<li <?php echo in_array("dashboard",$cur_arr)?'class="active"':'';?>><a href="<?php echo base_url();?>student/dashboard">
					     <svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px"	
                        	 viewBox="0 0 30 30" enable-background="new 0 0 30 30" xml:space="preserve">	
                            <g>	
                            	<g>	
                            		<path d="M23.047,9.399c-0.305-0.301-0.783-0.345-1.141-0.105c-1.344,0.902-8.088,5.438-8.813,6.151	
                            			c-1.051,1.037-1.051,2.721,0,3.756c0.525,0.514,1.217,0.773,1.906,0.773c0.691,0,1.381-0.26,1.907-0.773	
                            			c0.725-0.715,5.332-7.354,6.248-8.678C23.398,10.172,23.354,9.7,23.047,9.399z M15.634,17.949c-0.35,0.346-0.92,0.346-1.27,0	
                            			c-0.35-0.344-0.352-0.906,0-1.25c0.281-0.273,2.196-1.621,4.551-3.232C17.279,15.786,15.914,17.672,15.634,17.949z M7.642,21.436	
                            			l-1.107,0.533c-0.813-1.426-1.238-3.016-1.238-4.645c0-1.195,0.225-2.34,0.633-3.394l1.27,0.601	
                            			c0.125,0.059,0.258,0.086,0.389,0.086c0.334,0,0.656-0.185,0.811-0.502c0.215-0.439,0.025-0.968-0.422-1.18l-1.254-0.593	
                            			c1.559-2.504,4.258-4.249,7.379-4.533v1.331c0,0.488,0.402,0.884,0.898,0.884s0.898-0.396,0.898-0.884V7.81	
                            			c1.071,0.096,2.106,0.364,3.09,0.801c0.451,0.201,0.984,0.003,1.188-0.442c0.205-0.445,0.004-0.969-0.449-1.17	
                            			C18.238,6.336,16.646,6,15,6c-3.072,0-5.959,1.178-8.131,3.316S3.5,14.298,3.5,17.324c0,2.232,0.674,4.406,1.949,6.283	
                            			C5.621,23.859,5.904,24,6.195,24c0.133,0,0.268-0.029,0.395-0.09l1.842-0.885c0.445-0.213,0.631-0.742,0.414-1.182	
                            			C8.626,21.404,8.089,21.223,7.642,21.436z M25.486,12.668c-0.203-0.445-0.736-0.643-1.188-0.442	
                            			c-0.453,0.201-0.654,0.726-0.449,1.171c0.566,1.236,0.854,2.558,0.854,3.928c0,1.631-0.428,3.225-1.24,4.65l-1.158-0.541	
                            			c-0.447-0.211-0.984-0.023-1.197,0.418c-0.213,0.439-0.023,0.969,0.424,1.178l1.887,0.885C23.543,23.973,23.674,24,23.805,24	
                            			c0.291,0,0.576-0.141,0.748-0.393c1.273-1.877,1.947-4.051,1.947-6.283C26.5,15.701,26.16,14.135,25.486,12.668z"/>	
                            	</g>	
                            </g>	
                        </svg>	
					    <span><?php echo html_escape($this->common->languageTranslator('ltr_dashboard')); ?></span>
					  </a></li>
					  

					  <li <?php echo in_array("syllabus",$cur_arr)?'class="active"':'';?>><a href="<?=(!empty($this->session->userdata('batch_id')))?base_url('student/syllabus/').$this->session->userdata('batch_id'):'javascript:void(0)';?>">
					   <svg version="1.1" id="Layer_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 512.004 512.004" style="enable-background:new 0 0 512.004 512.004;" xml:space="preserve">
                        <g>
                            <g>
                                <g>
                                    <path d="M291.057,242.811c1.51,2.953,4.514,4.659,7.62,4.659c1.297,0,2.628-0.299,3.866-0.93
                                        c0.503-0.256,50.731-25.771,75.503-33.596c4.489-1.425,6.98-6.221,5.555-10.709c-1.417-4.489-6.178-6.989-10.709-5.572
                                        c-26.095,8.252-75.981,33.596-78.097,34.671C290.596,233.467,288.924,238.605,291.057,242.811z"></path>
                                    <path d="M298.677,145.071c1.297,0,2.628-0.299,3.866-0.93c0.503-0.256,50.731-25.771,75.503-33.596
                                        c4.489-1.425,6.98-6.221,5.555-10.709c-1.417-4.489-6.178-6.989-10.709-5.572c-26.095,8.252-75.981,33.596-78.097,34.671
                                        c-4.198,2.133-5.871,7.27-3.738,11.477C292.567,143.364,295.571,145.071,298.677,145.071z"></path>
                                    <path d="M503.469,128.004c-4.719,0-8.533,3.823-8.533,8.533v332.8c0,14.114-11.486,25.6-25.6,25.6h-204.8v-19.635
                                        c12.442-4.352,44.851-14.498,76.8-14.498c74.334,0,124.809,16.461,125.312,16.631c2.568,0.853,5.436,0.427,7.68-1.178
                                        c2.227-1.604,3.541-4.181,3.541-6.921V93.871c0-4.002-2.773-7.467-6.682-8.329c0,0-6.69-1.493-18.125-3.593
                                        c-4.617-0.853-9.079,2.219-9.933,6.844c-0.853,4.642,2.21,9.088,6.844,9.941c4.361,0.802,8.013,1.51,10.829,2.074v357.188
                                        c-19.337-5.069-62.276-14.259-119.467-14.259c-37.18,0-73.702,12.211-85.001,16.35c-10.044-4.437-40.405-16.35-77.133-16.35
                                        c-58.778,0-107.196,9.694-128,14.618V100.475c17.041-4.19,67.371-15.138,128-15.138c31.113,0,57.796,9.685,68.267,14.063v335.804
                                        c0,3.072,1.655,5.914,4.326,7.424c2.671,1.519,5.965,1.476,8.602-0.111c0.845-0.503,85.393-51.004,160.435-76.015
                                        c3.49-1.169,5.837-4.42,5.837-8.098V8.537c0-2.799-1.374-5.419-3.678-7.014c-2.287-1.596-5.222-1.963-7.859-0.981
                                        C346.856,26.15,277.771,69.141,277.079,69.568c-3.994,2.5-5.214,7.765-2.714,11.759c2.492,3.994,7.757,5.214,11.759,2.714
                                        c0.631-0.401,60.732-37.794,123.477-63.027v331.281c-58.249,20.241-119.066,53.291-145.067,68.087V93.871
                                        c0-3.234-1.826-6.187-4.719-7.637c-1.468-0.725-36.437-17.963-80.614-17.963c-77.107,0-136.388,16.683-138.88,17.399
                                        c-3.661,1.041-6.187,4.395-6.187,8.201v375.467c0,2.671,1.263,5.197,3.388,6.81c1.502,1.135,3.311,1.724,5.146,1.724
                                        c0.785,0,1.57-0.111,2.338-0.333c0.589-0.162,59.597-16.734,134.195-16.734c31.198,0,57.856,9.711,68.267,14.071v20.062h-204.8
                                        c-14.114,0-25.6-11.486-25.6-25.6v-332.8c0-4.71-3.823-8.533-8.533-8.533s-8.533,3.823-8.533,8.533v332.8
                                        c0,23.526,19.14,42.667,42.667,42.667h426.667c23.526,0,42.667-19.14,42.667-42.667v-332.8
                                        C512.002,131.827,508.188,128.004,503.469,128.004z"></path>
                                    <path d="M291.057,191.611c1.51,2.953,4.514,4.659,7.62,4.659c1.297,0,2.628-0.299,3.866-0.93
                                        c0.503-0.256,50.731-25.771,75.503-33.596c4.489-1.425,6.98-6.221,5.555-10.709c-1.417-4.489-6.178-6.989-10.709-5.572
                                        c-26.095,8.252-75.981,33.596-78.097,34.671C290.596,182.267,288.924,187.405,291.057,191.611z"></path>
                                    <path d="M291.057,294.011c1.51,2.953,4.514,4.659,7.62,4.659c1.297,0,2.628-0.299,3.866-0.93
                                        c0.503-0.256,50.731-25.771,75.503-33.596c4.489-1.425,6.98-6.221,5.555-10.709c-1.417-4.489-6.178-6.989-10.709-5.572
                                        c-26.095,8.252-75.981,33.596-78.097,34.671C290.596,284.667,288.924,289.805,291.057,294.011z"></path>
                                    <path d="M206.748,158.366c-52.693-12.365-112.572,3.388-115.089,4.062c-4.548,1.22-7.253,5.896-6.033,10.453
                                        c1.024,3.814,4.471,6.323,8.235,6.323c0.734,0,1.476-0.094,2.219-0.29c0.572-0.162,58.223-15.326,106.778-3.934
                                        c4.565,1.067,9.182-1.775,10.257-6.366C214.189,164.032,211.339,159.441,206.748,158.366z"></path>
                                    <path d="M206.748,209.566c-52.693-12.356-112.572,3.388-115.089,4.062c-4.548,1.22-7.253,5.897-6.033,10.453
                                        c1.024,3.814,4.471,6.323,8.235,6.323c0.734,0,1.476-0.094,2.219-0.29c0.572-0.162,58.223-15.326,106.778-3.934
                                        c4.565,1.067,9.182-1.775,10.257-6.366C214.189,215.232,211.339,210.641,206.748,209.566z"></path>
                                    <path d="M291.057,345.211c1.51,2.953,4.514,4.659,7.62,4.659c1.297,0,2.628-0.299,3.866-0.93
                                        c0.503-0.256,50.731-25.771,75.503-33.596c4.489-1.425,6.98-6.221,5.555-10.709c-1.417-4.488-6.178-6.989-10.709-5.572
                                        c-26.095,8.252-75.981,33.596-78.097,34.671C290.596,335.867,288.924,341.005,291.057,345.211z"></path>
                                    <path d="M206.748,260.766c-52.693-12.356-112.572,3.379-115.089,4.062c-4.548,1.22-7.253,5.897-6.033,10.453
                                        c1.024,3.814,4.471,6.332,8.235,6.332c0.734,0,1.476-0.102,2.219-0.299c0.572-0.162,58.223-15.326,106.778-3.934
                                        c4.565,1.067,9.182-1.775,10.257-6.366C214.189,266.432,211.339,261.841,206.748,260.766z"></path>
                                    <path d="M206.748,363.166c-52.693-12.365-112.572,3.388-115.089,4.062c-4.548,1.22-7.253,5.897-6.033,10.453
                                        c1.024,3.814,4.471,6.332,8.235,6.332c0.734,0,1.476-0.102,2.219-0.299c0.572-0.162,58.223-15.326,106.778-3.934
                                        c4.565,1.058,9.182-1.775,10.257-6.366C214.189,368.832,211.339,364.241,206.748,363.166z"></path>
                                    <path d="M206.748,311.966c-52.693-12.365-112.572,3.379-115.089,4.062c-4.548,1.22-7.253,5.897-6.033,10.453
                                        c1.024,3.814,4.471,6.332,8.235,6.332c0.734,0,1.476-0.102,2.219-0.299c0.572-0.162,58.223-15.326,106.778-3.934
                                        c4.565,1.067,9.182-1.775,10.257-6.366C214.189,317.632,211.339,313.041,206.748,311.966z"></path>
                                </g>
                            </g>
                        </g>
                        <g>
                        </g>
                        <g>
                        </g>
                        <g>
                        </g>
                        <g>
                        </g>
                        <g>
                        </g>
                        <g>
                        </g>
                        <g>
                        </g>
                        <g>
                        </g>
                        <g>
                        </g>
                        <g>
                        </g>
                        <g>
                        </g>
                        <g>
                        </g>
                        <g>
                        </g>
                        <g>
                        </g>
                        <g>
                        </g>
                        </svg>
					    <span><?php echo html_escape($this->common->languageTranslator('ltr_syllabus')); ?></span>
					    </a></li>
					  
					  	<li hidden <?php echo in_array("start-class",$cur_arr)?'class="active"':'';?>><a href="<?=(!empty($this->session->userdata('batch_id')))?base_url('student/start-class/').$this->session->userdata('batch_id'):'javascript:void(0)';?>">
					    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><g><path d="M472,72H376V40a8,8,0,0,0-11.97-6.95L320,58.21V40a8,8,0,0,0-8-8H144a8,8,0,0,0-8,8V72H40A32.036,32.036,0,0,0,8,104V376a32.036,32.036,0,0,0,32,32H204.9l-10.67,32H168a8,8,0,0,0-8,8v24a8,8,0,0,0,8,8H344a8,8,0,0,0,8-8V448a8,8,0,0,0-8-8H317.77L307.1,408H472a32.042,32.042,0,0,0,32-32V104A32.042,32.042,0,0,0,472,72ZM320,76.64l40-22.85V154.21l-40-22.85ZM152,48H304V160H152ZM336,456v8H176v-8ZM211.1,440l10.67-32h68.46l10.67,32ZM488,376a16.021,16.021,0,0,1-16,16H40a16.021,16.021,0,0,1-16-16V360H488Zm0-32H24V104A16.021,16.021,0,0,1,40,88h96v80a8,8,0,0,0,8,8H312a8,8,0,0,0,8-8V149.79l44.03,25.16A8,8,0,0,0,376,168V88h96a16.021,16.021,0,0,1,16,16Z"/><path d="M96,368H48a8,8,0,0,0,0,16H96a8,8,0,0,0,0-16Z"/><path d="M128,368h-8a8,8,0,0,0,0,16h8a8,8,0,0,0,0-16Z"/><path d="M160,312H352a32.036,32.036,0,0,0,32-32V224a32.036,32.036,0,0,0-32-32H160a32.036,32.036,0,0,0-32,32v56A32.036,32.036,0,0,0,160,312Zm-16-88a16.019,16.019,0,0,1,16-16H352a16.019,16.019,0,0,1,16,16v56a16.019,16.019,0,0,1-16,16H160a16.019,16.019,0,0,1-16-16Z"/><path d="M168,288h32a8,8,0,0,0,0-16H176V224a8,8,0,0,0-16,0v56A8,8,0,0,0,168,288Z"/><path d="M224,288a8,8,0,0,0,8-8V224a8,8,0,0,0-16,0v56A8,8,0,0,0,224,288Z"/><path d="M312,288h32a8,8,0,0,0,0-16H320V256h8a8,8,0,0,0,0-16h-8v-8h24a8,8,0,0,0,0-16H312a8,8,0,0,0-8,8v56A8,8,0,0,0,312,288Z"/><path d="M264.308,282.2a8,8,0,0,0,15.384,0l16-56a8,8,0,1,0-15.384-4.4L272,250.88,263.692,221.8a8,8,0,1,0-15.384,4.4Z"/></g></svg>
					    <span><?php echo html_escape($this->common->languageTranslator('ltr_live_class')); ?></span>
					    </a></li>
              
                  	<li class="has_sub_menu <?php echo (in_array("book",$cur_arr) || in_array("notes",$cur_arr) || in_array("homework",$cur_arr))?'active':''; ?>">
					    <a href="javascript:void(0);">
					        <svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px"
                            	 viewBox="0 0 30 30" enable-background="new 0 0 30 30" xml:space="preserve">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M24.537,23.995c0,0.157,0,0.313,0,0.471
                                	c-0.102,0.233-0.256,0.412-0.5,0.511c-0.164,0.063-0.316,0.154-0.477,0.224c-2.129,0.944-4.355,1.498-6.672,1.689
                                	c-0.258,0.022-0.516,0.055-0.772,0.081c-0.705,0-1.41,0-2.115,0c-0.069-0.013-0.138-0.035-0.208-0.041
                                	c-0.672-0.07-1.349-0.109-2.017-0.212c-1.977-0.303-3.873-0.883-5.695-1.707c-0.27-0.122-0.505-0.259-0.62-0.545
                                	c0-0.157,0-0.313,0-0.471c0.017-0.101,0.036-0.203,0.053-0.303c0.269-1.603,0.868-3.065,1.873-4.349
                                	c0.775-0.992,1.729-1.644,3.066-1.493c0.063,0.006,0.128,0,0.192,0c-0.026-0.049-0.049-0.062-0.073-0.068
                                	c-0.037-0.011-0.076-0.017-0.114-0.025c-1.444-0.317-2.445-1.147-2.939-2.553c-0.223-0.633-0.326-1.293-0.286-1.961
                                	c0.054-0.922,0.15-1.841,0.23-2.763C7.561,9.36,7.849,8.288,8.367,7.29c1.285-2.475,3.274-3.965,6.086-4.229
                                	c1.267-0.12,2.498,0.105,3.643,0.679c2.432,1.215,3.777,3.244,4.311,5.854c0.15,0.738,0.205,1.496,0.291,2.245
                                	c0.105,0.91,0.139,1.821-0.047,2.725c-0.346,1.672-1.318,2.753-2.996,3.166c-0.102,0.025-0.205,0.054-0.307,0.082
                                	c0.227,0.04,0.447,0.037,0.668,0.042c0.145,0.002,0.289,0,0.43,0.021c0.656,0.104,1.193,0.444,1.652,0.904
                                	c1.203,1.204,1.875,2.692,2.271,4.321C24.441,23.394,24.482,23.696,24.537,23.995z M11.765,16.759
                                	c0.06-0.479,0.038-0.517-0.202-0.865c-0.28-0.406-0.537-0.831-0.813-1.242c-0.044-0.066-0.128-0.11-0.201-0.153
                                	c-0.243-0.146-0.538-0.241-0.725-0.438c-0.694-0.734-1.013-1.619-0.861-2.632c0.079-0.523,0.36-0.896,0.892-1.085
                                	c0.47-0.168,0.935-0.371,1.369-0.617c1.455-0.822,2.579-1.957,3.219-3.529c0.101-0.248,0.295-0.375,0.566-0.37
                                	c0.272,0.004,0.441,0.146,0.557,0.387c0.177,0.369,0.343,0.75,0.566,1.09c0.977,1.493,2.365,2.461,4.025,3.05
                                	c0.469,0.167,0.754,0.479,0.84,0.943c0.213,1.172-0.154,2.159-1.043,2.944c-0.125,0.112-0.311,0.155-0.461,0.244
                                	c-0.09,0.052-0.182,0.116-0.236,0.2c-0.26,0.384-0.471,0.803-0.764,1.156c-0.238,0.291-0.189,0.583-0.189,0.931
                                	c0.338-0.062,0.654-0.103,0.959-0.178c0.967-0.238,1.689-0.767,2.025-1.742c0.232-0.675,0.303-1.376,0.256-2.082
                                	c-0.059-0.837-0.148-1.673-0.25-2.507c-0.154-1.272-0.605-2.433-1.363-3.47c-1.697-2.324-4.653-3.196-7.252-2.066
                                	c-2.316,1.007-3.506,2.903-3.931,5.328c-0.11,0.627-0.163,1.265-0.225,1.9c-0.079,0.819-0.116,1.641,0.066,2.453
                                	c0.151,0.68,0.441,1.283,1.03,1.697C10.26,16.556,10.993,16.698,11.765,16.759z M19.141,19.022c-0.018,0.083-0.037,0.146-0.043,0.21
                                	c-0.084,0.795-0.164,1.593-0.248,2.389c-0.088,0.861-0.172,1.725-0.271,2.583c-0.063,0.534-0.523,0.748-0.973,0.458
                                	c-0.873-0.563-1.745-1.134-2.625-1.707c-0.029,0.026-0.065,0.065-0.109,0.092c-0.847,0.552-1.69,1.109-2.545,1.648
                                	c-0.37,0.23-0.845-0.012-0.9-0.447c-0.068-0.536-0.116-1.074-0.172-1.611c-0.087-0.835-0.174-1.672-0.261-2.507
                                	c-0.034-0.324-0.065-0.647-0.11-0.97c-0.007-0.052-0.073-0.138-0.113-0.138c-0.339-0.006-0.682-0.028-1.016,0.016
                                	c-0.515,0.063-0.887,0.396-1.208,0.774c-0.957,1.12-1.533,2.421-1.805,3.864c-0.026,0.138-0.066,0.249,0.12,0.329
                                	c2.551,1.105,5.213,1.703,7.994,1.755c1.175,0.02,2.344-0.074,3.502-0.266c1.66-0.272,3.252-0.763,4.779-1.467
                                	c0.131-0.062,0.18-0.131,0.141-0.271c-0.17-0.58-0.297-1.173-0.51-1.737c-0.334-0.881-0.801-1.698-1.471-2.379
                                	c-0.303-0.305-0.641-0.57-1.086-0.612C19.863,18.997,19.51,19.022,19.141,19.022z M18.99,11.216c0.047,0.2,0.123,0.391,0.129,0.584
                                	c0.014,0.647-0.26,1.19-0.682,1.659c-0.789,0.874-2.229,0.785-2.86-0.213c-0.196-0.311-0.392-0.394-0.708-0.354
                                	c-0.013,0.001-0.026,0.002-0.039,0c-0.152-0.027-0.226,0.042-0.292,0.182c-0.407,0.846-1.672,1.274-2.449,0.803
                                	c-0.771-0.469-1.176-1.185-1.208-2.089c-0.006-0.194,0.081-0.39,0.125-0.583c-0.246,0.093-0.504,0.182-0.753,0.293
                                	c-0.06,0.027-0.123,0.126-0.124,0.193c-0.016,0.584,0.161,1.103,0.561,1.535c0.033,0.036,0.102,0.061,0.151,0.058
                                	c0.434-0.028,0.566,0.069,0.769,0.445c0.281,0.521,0.571,1.04,0.901,1.53c0.362,0.54,0.822,0.997,1.39,1.33
                                	c0.732,0.43,1.468,0.435,2.206,0.009c0.477-0.275,0.861-0.65,1.207-1.072c0.461-0.564,0.828-1.187,1.131-1.847
                                	c0.141-0.312,0.361-0.424,0.686-0.392c0.061,0.005,0.145-0.025,0.186-0.068c0.393-0.421,0.561-0.931,0.557-1.498
                                	c0-0.069-0.037-0.177-0.088-0.199C19.52,11.406,19.246,11.312,18.99,11.216z M14.999,7.809c-0.842,1.338-1.953,2.326-3.286,3.085
                                	c0.357,0.026,0.702,0.031,1.045,0.025c0.79-0.015,1.602,0.496,1.859,1.246c0.087,0.256,0.342,0.076,0.516,0.114
                                	c0.097,0.021,0.211,0.037,0.264-0.12c0.195-0.58,0.614-0.948,1.183-1.131c0.236-0.076,0.496-0.093,0.746-0.107
                                	c0.316-0.017,0.633-0.004,0.949-0.004c0.006-0.018,0.014-0.036,0.021-0.054C16.949,10.128,15.839,9.141,14.999,7.809z
                                	 M12.972,17.402c0,0.408-0.006,0.783,0.005,1.158c0.003,0.094,0.042,0.207,0.103,0.277c0.504,0.591,1.017,1.175,1.527,1.759
                                	c0.131,0.15,0.263,0.299,0.407,0.462c0.07-0.076,0.122-0.133,0.173-0.191c0.492-0.564,0.964-1.151,1.482-1.691
                                	c0.336-0.349,0.514-0.713,0.445-1.197c-0.029-0.193-0.004-0.394-0.004-0.636C15.725,18.364,14.366,18.376,12.972,17.402z
                                	 M12.82,13.389c0.005,0.016,0.011,0.032,0.016,0.048c0.237-0.081,0.485-0.138,0.707-0.25c0.295-0.148,0.494-0.4,0.494-0.743
                                	c0-0.346-0.208-0.585-0.502-0.737c-0.588-0.305-1.208-0.265-1.828-0.13c-0.169,0.037-0.237,0.17-0.207,0.347
                                	c0.081,0.472,0.304,0.87,0.654,1.193C12.338,13.288,12.551,13.413,12.82,13.389z M17.57,11.473c0,0.006-0.002,0.012-0.002,0.018
                                	c-0.104,0-0.209-0.006-0.313,0.002c-0.371,0.026-0.719,0.125-1.004,0.375c-0.212,0.185-0.336,0.415-0.271,0.709
                                	c0.148,0.674,1.152,1.059,1.725,0.648c0.426-0.305,0.68-0.73,0.779-1.243c0.053-0.27-0.027-0.4-0.295-0.446
                                	C17.986,11.501,17.777,11.493,17.57,11.473z M12.514,23.143c0.593-0.386,1.147-0.745,1.721-1.12
                                	c-0.685-0.754-1.351-1.491-2.018-2.226c-0.016,0.009-0.032,0.016-0.049,0.023C12.281,20.911,12.395,22.003,12.514,23.143z
                                	 M17.486,23.143c0.119-1.145,0.232-2.236,0.344-3.326c-0.018-0.004-0.035-0.009-0.055-0.013c-0.664,0.734-1.328,1.467-2.01,2.221
                                	C16.34,22.397,16.893,22.757,17.486,23.143z"/>
                            </svg>
                            <span><?php echo html_escape($this->common->languageTranslator('ltr_library_manager'));?></span>
					   </a>
						<ul class="sub-menu">
							  <li <?php echo in_array("book",$cur_arr)?'class="active"':'';?>><a href="<?=(!empty($this->session->userdata('batch_id')))?base_url('student/book'):'javascript:void(0)';?>"><?php echo html_escape($this->common->languageTranslator('ltr_books'));?></a></li>
							 <li <?php echo in_array("notes",$cur_arr)?'class="active"':'';?>><a href="<?=(!empty($this->session->userdata('batch_id')))?base_url('student/notes'):'javascript:void(0)';?>"><?php echo html_escape($this->common->languageTranslator('ltr_notes'));?></a></li>
							 <li <?php echo in_array("homework",$cur_arr)?'class="active"':'';?>><a href="<?=(!empty($this->session->userdata('batch_id')))?base_url('student/homework'):'javascript:void(0)';?>">Homework</a></li>
						</ul>
					</li>


					<li <?php echo in_array("video-lecture",$cur_arr)?'class="active"':'';?>><a href="<?=(!empty($this->session->userdata('batch_id')))?base_url('student/video-lecture'):'javascript:void(0)';?>">
					    <svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px"
                            	 viewBox="0 0 30 30" enable-background="new 0 0 30 30" xml:space="preserve">
                            <g>
                            	<path fill-rule="evenodd" clip-rule="evenodd" d="M25.753,23.958c-7.167,0-14.334,0-21.506,0
                            		c0-5.968,0-11.938,0-17.916c7.166,0,14.336,0,21.506,0C25.753,12.009,25.753,17.981,25.753,23.958z M22.153,23.233
                            		c0-5.502,0-10.986,0-16.465c-4.784,0-9.551,0-14.314,0c0,5.497,0,10.976,0,16.465C12.612,23.233,17.375,23.233,22.153,23.233z
                            		 M4.975,6.761c0,0.722,0,1.427,0,2.125c0.721,0,1.425,0,2.124,0c0-0.717,0-1.416,0-2.125C6.389,6.761,5.69,6.761,4.975,6.761z
                            		 M22.903,6.755c0,0.712,0,1.421,0,2.133c0.712,0,1.416,0,2.117,0c0-0.719,0-1.423,0-2.133C24.31,6.755,23.615,6.755,22.903,6.755z
                            		 M7.095,11.761c0-0.722,0-1.426,0-2.124c-0.72,0-1.424,0-2.125,0c0,0.717,0,1.416,0,2.124C5.682,11.761,6.38,11.761,7.095,11.761z
                            		 M25.021,11.761c0-0.722,0-1.426,0-2.124c-0.72,0-1.424,0-2.124,0c0,0.717,0,1.416,0,2.124
                            		C23.607,11.761,24.307,11.761,25.021,11.761z M7.099,14.629c0-0.725,0-1.424,0-2.128c-0.715,0-1.42,0-2.123,0
                            		c0,0.718,0,1.421,0,2.128C5.69,14.629,6.389,14.629,7.099,14.629z M22.9,12.497c0,0.722,0,1.425,0,2.124c0.72,0,1.426,0,2.125,0
                            		c0-0.717,0-1.416,0-2.124C24.315,12.497,23.615,12.497,22.9,12.497z M7.101,15.371c-0.722,0-1.426,0-2.123,0
                            		c0,0.72,0,1.424,0,2.124c0.717,0,1.415,0,2.123,0C7.101,16.784,7.101,16.086,7.101,15.371z M25.021,17.498c0-0.723,0-1.428,0-2.126
                            		c-0.72,0-1.424,0-2.124,0c0,0.718,0,1.416,0,2.126C23.607,17.498,24.307,17.498,25.021,17.498z M7.106,18.242
                            		c-0.711,0-1.421,0-2.133,0c0,0.711,0,1.416,0,2.116c0.72,0,1.424,0,2.133,0C7.106,19.647,7.106,18.954,7.106,18.242z M22.9,18.232
                            		c0,0.723,0,1.427,0,2.126c0.72,0,1.426,0,2.125,0c0-0.718,0-1.416,0-2.126C24.315,18.232,23.615,18.232,22.9,18.232z M4.976,21.102
                            		c0,0.722,0,1.427,0,2.124c0.721,0,1.424,0,2.123,0c0-0.719,0-1.416,0-2.124C6.389,21.102,5.688,21.102,4.976,21.102z
                            		 M25.021,23.233c0-0.724,0-1.427,0-2.124c-0.72,0-1.424,0-2.124,0c0,0.717,0,1.416,0,2.124
                            		C23.607,23.233,24.307,23.233,25.021,23.233z"/>
                            	<path fill-rule="evenodd" clip-rule="evenodd" d="M12.131,14.996c0-0.918-0.001-1.836,0-2.755
                            		c0.001-0.434,0.253-0.586,0.624-0.374c1.617,0.923,3.234,1.846,4.851,2.771c0.356,0.204,0.355,0.511-0.002,0.717
                            		c-1.616,0.923-3.233,1.848-4.851,2.77c-0.37,0.212-0.621,0.06-0.622-0.375C12.13,16.833,12.131,15.914,12.131,14.996z
                            		 M12.864,12.758c0,1.506,0,2.98,0,4.479c1.313-0.749,2.6-1.485,3.92-2.241C15.459,14.239,14.175,13.506,12.864,12.758z"/>
                            </g>
                        </svg>
					    <span><?php echo html_escape($this->common->languageTranslator('ltr_video_lecture')); ?></span>
					  </a>
                    </li>
                   
					<li <?php echo in_array("notice",$cur_arr)?'class="active"':'';?>><a href="<?=(!empty($this->session->userdata('batch_id')))?base_url('student/notice'):'javascript:void(0)';?>">
					    <svg enable-background="new 0 0 512 512" viewBox="0 0 512 512" xmlns="http://www.w3.org/2000/svg"><g><path d="m488.5 61h-465c-12.958 0-23.5 10.542-23.5 23.5v276.143c0 4.143 3.358 7.5 7.5 7.5s7.5-3.357 7.5-7.5v-276.143c0-4.687 3.813-8.5 8.5-8.5h465c4.687 0 8.5 3.813 8.5 8.5v59.571c0 4.143 3.358 7.5 7.5 7.5s7.5-3.357 7.5-7.5v-59.571c0-12.958-10.542-23.5-23.5-23.5z"/><path d="m504.5 171.571c-4.142 0-7.5 3.357-7.5 7.5v248.429c0 4.687-3.813 8.5-8.5 8.5h-465c-4.687 0-8.5-3.813-8.5-8.5v-31.857c0-4.143-3.358-7.5-7.5-7.5s-7.5 3.357-7.5 7.5v31.857c0 12.958 10.542 23.5 23.5 23.5h465c12.958 0 23.5-10.542 23.5-23.5v-248.429c0-4.142-3.358-7.5-7.5-7.5z"/><path d="m461.5 414.542c8.547 0 15.5-6.953 15.5-15.5v-286.084c0-8.547-6.953-15.5-15.5-15.5h-411c-8.547 0-15.5 6.953-15.5 15.5v286.084c0 8.547 6.953 15.5 15.5 15.5zm-411.5-15.5v-286.084c0-.275.224-.5.5-.5h411c.276 0 .5.225.5.5v286.084c0 .275-.224.5-.5.5h-411c-.276 0-.5-.225-.5-.5z"/><path d="m320.501 263.75c2.171 7.119 9.689 11.156 16.851 8.975l93.979-28.662c7.119-2.172 11.145-9.731 8.975-16.851 0-.001 0-.001 0-.001l-28.663-93.978c-2.174-7.127-9.698-11.153-16.852-8.976l-25.047 7.639c-4.318-6.382-11.623-10.586-19.892-10.586-13.224 0-23.984 10.752-23.999 23.972l-25.041 7.637c-7.12 2.172-11.146 9.731-8.974 16.851zm29.352-127.438c4.034 0 7.589 2.695 8.666 6.622 1.604 5.879-2.87 11.378-8.666 11.378-5.015 0-9-4.115-9-9 0-4.963 4.038-9 9-9zm-19.323 23.228c4.331 5.891 11.377 9.696 19.11 9.766 13.134.09 23.596-10.235 24.184-22.865.002-.036.006-.072.007-.108l23.901-7.29 27.788 91.109-91.109 27.787-27.787-91.108z"/><path d="m85.953 293.097h41.626v69.918c0 7.444 6.056 13.5 13.5 13.5h98.252c7.444 0 13.5-6.056 13.5-13.5v-98.252c0-7.444-6.056-13.5-13.5-13.5h-26.333c-2.378-7.209-8.084-12.915-15.293-15.293v-54.625c0-7.444-6.056-13.5-13.5-13.5h-26.333c-3.157-9.571-12.179-16.5-22.793-16.5s-19.636 6.929-22.793 16.5h-26.333c-7.444 0-13.5 6.056-13.5 13.5v98.252c0 7.444 6.056 13.5 13.5 13.5zm127.052-26.834h24.826v95.252h-95.252v-75.918-19.334h24.826c3.223 9.767 12.427 16.5 22.8 16.5 10.333 0 19.558-6.677 22.8-16.5zm-22.8-16.5c4.962 0 9 4.037 9 9s-4.038 9-9 9c-5.042 0-9-4.146-9-9 0-4.963 4.037-9 9-9zm-55.126-83.418c4.962 0 9 4.037 9 9s-4.038 9-9 9-9-4.037-9-9 4.037-9 9-9zm-47.626 16.5h24.826c.022.067.051.131.074.198 3.289 9.683 12.411 16.302 22.726 16.302 10.386 0 19.574-6.724 22.8-16.5h24.826v53.118c-.091.03-.179.067-.269.098-6.98 2.396-12.509 7.89-14.927 14.913-.033.097-.073.191-.105.289h-26.326c-7.444 0-13.5 6.056-13.5 13.5v13.334h-40.125z"/></g></svg>
					    <span><?php echo html_escape($this->common->languageTranslator('ltr_notice')); ?></span>
					    </a></li>
					
				</ul>
			</div>  
		</div>
	</header>
</div>
<div class="edu_admin_header edu_top_header">
	<style>
		/* ================================================================
		   NEX Student Portal — Top-nav only, no sidebar
		   ================================================================ */
		.edu_left_header  { display: none !important; }
		.edu_header_sidebar { display: none !important; }

		/* ── CSS custom properties (map to admin “Student theme” :root vars) ── */
		:root {
			--nex-navy:        var(--Primary-Color, #0f2a4c);
			--nex-navy-dark:   var(--Primary-Color, #001f3f);
			--nex-blue-mid:    var(--Active-icon-Color, #143d6b);
			--nex-text-main:   var(--Primary-Color, #0f2a4c);
			--nex-text-sub:    #5f738f;
			--nex-card-border: #e5edf7;
			--nex-card-shadow: 0 8px 22px rgba(15, 42, 76, 0.07);
			--nex-card-radius: 14px;
			--nex-header-h:    64px;   /* desktop */
		}

		/* ── Nuke sidebar offsets from backend.css ─────────────────── */
		.edu_admin_header.edu_top_header,
		.edu_top_header {
			margin-left: 0 !important;
		}
		.edu_admin_content {
			padding-left: 40px !important;  /* override the 250px/300px sidebar offset */
		}

		/* ── Top header bar ────────────────────────────────────────── */
		.edu_admin_header.edu_top_header {
			position: fixed !important;
			top: 0;
			left: 0;
			right: 0;
			z-index: 1000;
			width: 100% !important;
			max-height: none !important;
			background: #ffffff !important;
			box-shadow: 0 2px 16px rgba(15, 42, 76, 0.10) !important;
			border-bottom: 1px solid #e8edf5;
			/* two flex children: left-bar + right-bar */
			display: flex !important;
			flex-direction: row !important;
			align-items: center !important;
			justify-content: space-between !important;
			padding: 0 20px !important;
			height: var(--nex-header-h);
			box-sizing: border-box;
		}

		/* ── Left section: back btn + page title ───────────────────── */
		.edu_header_left {
			display: flex !important;
			align-items: center;
			flex: 0 1 auto;
			min-width: 0;
			gap: 8px;
			height: 100%;
		}
		.edu_header_left .edu_header_close { display: none !important; }

		.edu_page_title p {
			font-size: 17px !important;
			font-weight: 700 !important;
			color: var(--nex-text-main) !important;
			letter-spacing: .01em;
			white-space: nowrap;
			overflow: hidden;
			text-overflow: ellipsis;
			max-width: 260px;
			margin: 0;
		}

		/* ── Right section: batch + icons row ──────────────────────── */
		.edu_admin_header_info {
			display: flex !important;
			flex-direction: row !important;
			align-items: center !important;
			gap: 10px;
			flex: 0 0 auto;
			height: 100%;
		}

		/* ── Back button ───────────────────────────────────────────── */
		.nex-back-btn {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			width: 36px;
			height: 36px;
			border-radius: 10px;
			border: 1px solid #dbe4f1;
			background: #fff;
			color: var(--nex-text-main);
			text-decoration: none !important;
			transition: background .18s, border-color .18s, transform .18s;
			flex-shrink: 0;
		}
		.nex-back-btn:hover {
			background: #f2f7ff;
			border-color: #bfd2ec;
			transform: translateY(-1px);
		}
		.nex-back-btn.nex-back-btn--hidden { display: none !important; }

		/* ── Batch selector ────────────────────────────────────────── */
		.nex-student-top-batch {
			display: flex;
			align-items: center;
			gap: 8px;
		}
		.nex-student-top-batch .batch-label {
			flex-shrink: 0;
			font-size: 10px;
			font-weight: 800;
			text-transform: uppercase;
			letter-spacing: .08em;
			white-space: nowrap;
			color: #fff !important;
			padding: 6px 10px;
			border-radius: 8px;
			background: linear-gradient(135deg, var(--nex-navy-dark) 0%, var(--nex-blue-mid) 100%);
			box-shadow: 0 2px 6px rgba(0,31,63,.22);
			line-height: 1.2;
		}
		.nex-student-top-batch select {
			height: 36px;
			border-radius: 10px;
			border: 1px solid #d8e1ef;
			background: #f8fbff;
			color: var(--nex-text-main);
			font-size: 13px;
			padding: 0 10px;
			box-shadow: none !important;
			min-width: 160px;
			max-width: 240px;
		}

		/* ── Notification bell ─────────────────────────────────────── */
		.notification-bell-wrapper {
			display: inline-flex;
			position: relative;
			flex-shrink: 0;
		}
		.notification-bell {
			display: flex;
			align-items: center;
			justify-content: center;
			width: 38px;
			height: 38px;
			border-radius: 50%;
			background: #eef4ff;
			color: var(--nex-text-main);
			font-size: 18px;
			text-decoration: none;
			transition: background .18s, transform .18s;
		}
		.notification-bell:hover { background: #dde8fb; transform: scale(1.05); }

		/* ── Live Class button ─────────────────────────────────────── */
		.live-class-btn-new {
			position: static !important;
			top: auto !important;
			right: auto !important;
			flex-shrink: 0;
		}

		/* ── Profile bar ────────────────────────────────────────────── */
		a.edu_admin_bar.edu_admin_with_img img {
			min-width: 34px !important;
			max-width: 34px !important;
			min-height: 34px !important;
			max-height: 34px !important;
			margin-right: 8px !important;
			object-fit: contain !important;
			border-radius: 50% !important;
			border: 1px solid #dbe4f1 !important;
			background: transparent !important;
			box-shadow: none !important;
		}

		/* ── Page content offset ───────────────────────────────────── */
		.edu_admin_content {
			padding-top: calc(var(--nex-header-h) + 18px) !important;
			padding-left: 40px !important;   /* overrides 250px/300px sidebar offsets */
			padding-right: 40px !important;
			padding-bottom: 32px !important;
			background: var(--Secondary-Color, #f4f7fb);
			box-sizing: border-box;
			display: block !important;       /* override inline-block from backend.css */
			width: 100% !important;
			min-height: 100vh;
		}

		/* ── Center all main content containers ─────────────────────── */
		.edu_admin_content .edu_admin_right,
		.edu_admin_content > .edu_admin_right {
			display: block !important;
			width: 100% !important;
			max-width: 1200px !important;
			margin-left: auto !important;
			margin-right: auto !important;
		}

		/* ── Card / wrapper design tokens ──────────────────────────── */
		.edu_main_wrapper,
		.edu_admin_informationdiv,
		.edu_table_wrapper .sectionHolder {
			border-radius: var(--nex-card-radius) !important;
			border: 1px solid var(--nex-card-border);
			box-shadow: var(--nex-card-shadow);
			background: #fff;
		}
		.edu_admin_btn {
			border-radius: 10px !important;
			font-weight: 700 !important;
			letter-spacing: .01em;
		}
		.edu_title,
		.edu_page_title p,
		.edu_dash_box_data p,
		.library_doc_title { color: var(--nex-text-main) !important; font-weight: 700; }
		.edu_main_wrapper p,
		.edu_admin_informationdiv p,
		.table td, .table th { color: var(--nex-text-sub); }
		.table thead th {
			background: #f3f7fd;
			border-bottom: 1px solid #dce7f5;
			font-weight: 700;
		}
		.table tbody tr:hover { background: #f8fbff; }

		/* ── Video-lecture cards ────────────────────────────────────── */
		.subject-card, .chapter-card, .video-card {
			border-radius: var(--nex-card-radius) !important;
			border: 1px solid var(--nex-card-border) !important;
			box-shadow: 0 6px 18px rgba(15,42,76,.07) !important;
			background: #fff !important;
			color: var(--nex-text-main) !important;
		}
		.subject-card span, .chapter-card span {
			color: var(--nex-text-main) !important;
			font-weight: 600 !important;
			font-size: 16px !important;
		}
		.edu_admin_content > #subject-section h3,
		.edu_admin_content > #chapter-section h3,
		.edu_admin_content > #video-section h3 {
			color: var(--nex-text-main) !important;
			font-weight: 700 !important;
		}
		.edu_admin_content > #subject-section,
		.edu_admin_content > #chapter-section,
		.edu_admin_content > #video-section {
			width: 100% !important;
			max-width: 1200px !important;
			margin-left: auto !important;
			margin-right: auto !important;
		}
		.video-card .title { color: var(--nex-text-main) !important; font-weight: 700 !important; }
		.video-description, .video-meta { color: var(--nex-text-sub) !important; }

		/* ── Dashboard boxes ────────────────────────────────────────── */
		.edu_dashboard_wrap .edu_color_boxes {
			justify-content: space-between !important;
			align-items: center !important;
			padding: 18px 22px !important;
			gap: 14px;
		}
		.edu_dashboard_wrap .edu_dash_box_data {
			flex: 1 1 auto !important;
			min-width: 0 !important;
			width: auto !important;
			padding-right: 12px !important;
		}
		.edu_dashboard_wrap .edu_color_boxes .edu_dash_box_icon {
			flex-shrink: 0;
			margin-left: auto;
		}

		/* ── sectionHolder inner centering ─────────────────────────── */
		.edu_admin_content .sectionHolder {
			display: block !important;
			width: 100% !important;
			max-width: 1200px !important;
			margin-left: auto !important;
			margin-right: auto !important;
		}
		.edu_admin_right { padding: 18px 0 !important; }

		/* ================================================================
		   RESPONSIVE — tablet 768–1024
		   ================================================================ */
		@media (max-width: 1024px) {
			.edu_page_title p { max-width: 200px; font-size: 15px !important; }
			.nex-student-top-batch select { min-width: 130px; max-width: 180px; }
			.edu_admin_content {
				padding-left: 24px !important;
				padding-right: 24px !important;
			}
		}

		/* ================================================================
		   RESPONSIVE — mobile ≤ 767px
		   Two-row header:
		     Row 1 (50px): back-btn + page title
		     Row 2 (56px): BATCH dropdown | Bell | Live Class icon | Avatar
		   ================================================================ */
		@media (max-width: 767px) {
			:root { --nex-header-h: 108px; }

			/* ── 2-row header container ──────────────────────────── */
			.edu_admin_header.edu_top_header {
				flex-direction: column !important;
				align-items: stretch !important;
				justify-content: flex-start !important;
				height: var(--nex-header-h);
				padding: 0 12px !important;
				gap: 0;
				overflow: visible;
			}

			/* ── Row 1: back btn + page title (50px) ────────────── */
			.edu_header_left {
				display: flex !important;
				align-items: center !important;
				width: 100%;
				height: 50px;
				flex-shrink: 0;
				gap: 8px;
				border-bottom: 1px solid #eef2f8;
				overflow: hidden;
			}
			.edu_page_title p {
				font-size: 15px !important;
				max-width: calc(100vw - 80px);
			}

			/* ── Row 2: all controls inline (56px) ──────────────── */
			.edu_admin_header_info {
				display: flex !important;
				flex-direction: row !important;
				align-items: center !important;
				justify-content: flex-start !important;
				flex-wrap: nowrap !important;
				width: 100%;
				height: 56px;
				flex-shrink: 0;
				gap: 6px;
				overflow: hidden;
			}

			/* Batch grows to fill available space */
			.nex-student-top-batch {
				flex: 1 1 0 !important;
				min-width: 0;
				max-width: none;
				display: flex !important;
				align-items: center;
				gap: 4px;
			}
			.nex-student-top-batch select {
				flex: 1 1 0;
				min-width: 0;
				max-width: none;
				font-size: 12px;
				height: 34px;
			}
			.nex-student-top-batch .batch-label {
				font-size: 9px;
				padding: 4px 7px;
				flex-shrink: 0;
			}

			/* Bell compact */
			.notification-bell-wrapper {
				flex-shrink: 0;
				margin-right: 0 !important;
			}
			.notification-bell {
				width: 34px !important;
				height: 34px !important;
				font-size: 15px !important;
			}

			/* edu_admin wrapper divs → behave as flex items */
			.edu_admin_header_info .edu_admin {
				display: flex !important;
				align-items: center;
				flex-shrink: 0;
				width: auto !important;
				position: relative; /* keep for dropdown menu */
			}
			.edu_admin_inner {
				display: flex !important;
				align-items: center;
			}

			/* Live Class button — icon only, no text */
			.live-class-btn-new {
				position: static !important;
				padding: 7px 10px !important;
				font-size: 13px !important;
				border-radius: 14px !important;
				white-space: nowrap;
				gap: 0 !important;
				flex-shrink: 0;
			}
			.live-class-btn-new .btn-text { display: none !important; }

			/* Profile — avatar icon only, no name/chevron */
			.edu_admin_bar.edu_admin_with_img {
				position: static !important;
				display: flex !important;
				align-items: center !important;
				flex-wrap: nowrap !important;
				font-size: 0 !important; /* hides the text node (name) */
				gap: 0;
			}
			a.edu_admin_bar.edu_admin_with_img img {
				min-width: 30px !important;
				max-width: 30px !important;
				min-height: 30px !important;
				max-height: 30px !important;
				margin-right: 0 !important;
				border-radius: 50% !important;
				border: 1px solid #dbe4f1 !important;
			}
			/* Hide dropdown chevron arrow on mobile */
			.edu_admin_bar.edu_admin_with_img svg { display: none !important; }

			/* Search icon — hide to save space */
			.edu_responsive_search { display: none !important; }

			/* Content area */
			.edu_admin_content {
				padding-top: calc(var(--nex-header-h) + 14px) !important;
				padding-left: 12px !important;
				padding-right: 12px !important;
			}
		}

		/* ================================================================
		   RESPONSIVE — small phone ≤ 400px
		   ================================================================ */
		@media (max-width: 400px) {
			:root { --nex-header-h: 110px; }
			.nex-student-top-batch .batch-label { display: none !important; }
			.edu_page_title p { font-size: 14px !important; }
			.live-badge-new { display: none !important; }
		}
	</style>
    <div class="edu_header_left">
		<a href="javascript:void(0);" onclick="if(window.history.length>1){window.history.back();}else{window.location.href='<?php echo base_url('student/my-course'); ?>';}" class="nex-back-btn<?php if($nex_hide_student_header_back){ echo ' nex-back-btn--hidden'; } ?>" title="Go back" aria-label="Go back">
			<i class="fa fa-arrow-left" aria-hidden="true"></i>
		</a>
        <div class="edu_header_close">
    	    <span></span>
            <span></span>
            <span></span>
        </div>
    	<div class="edu_page_title">
    		<p><?php if(isset($title) && !empty($title)){ echo html_escape($title);}?></p>
    	</div>
        <!--<div class="edu_page_title ml-3">-->
        <!--    <?php $batches = $this->db_model->select_data('batch_name','batches use index (id)',array('id'=>$this->session->userdata('batch_id'))); ?>-->
        <!--    <a href="<?php echo base_url('student/my-course');?>" class="edu_admin_btn"><?php echo html_escape($this->common->languageTranslator('ltr_my_course'));?> <?=($batches)?' -> '.$batches[0]['batch_name']:''?></a>-->
        <!--</div>-->
      
        <!--<div class="edu_page_title ml-3">-->
        <!--    <a href="<?php echo base_url('student/courses-data/free');?>" class="edu_admin_btn"><?php echo html_escape($this->common->languageTranslator('ltr_free_course'));?></a>-->
        <!--</div>-->
        <!-- <div class="edu_page_title ml-3">-->
        <!--    <a href="<?php echo base_url('student/courses-data/paid');?>" class="edu_admin_btn"><?php echo html_escape($this->common->languageTranslator('ltr_paid_course'));?></a>-->
        <!--</div>-->
    </div>
    
    <div class="edu_admin_header_info">
          <div class="nex-student-top-batch">
			<label class="batch-label" for="topBatchSelect">Batch</label>
			<select id="topBatchSelect" class="form-control">
				<?php if(!empty($student_batches_for_top)){ foreach($student_batches_for_top as $tb){ ?>
					<option value="<?php echo (int)$tb['batch_id']; ?>" <?php echo ((int)$this->session->userdata('batch_id') === (int)$tb['batch_id']) ? 'selected' : ''; ?>>
						<?php echo html_escape($tb['batch_name']); ?>
					</option>
				<?php } } else { ?>
					<option value=""><?php echo html_escape($this->common->languageTranslator('ltr_no_data_msg')); ?></option>
				<?php } ?>
			</select>
        </div>
        <div class="edu_responsive_search">
            <a href="javascript:void(0);" class="edu_srch_btn">
                <i class="icofont-search"></i>
            </a>
        </div>
        <input type="hidden" id="student_id" value="<?php echo $this->session->userdata('uid'); ?>">
       <!-- Modern Notification Bell -->
<div class="notification-bell-wrapper">
	<a href="javascript:void(0);" class="notification-bell" id="notificationBell" title="View Notifications">
		<i class="fas fa-bell"></i>
		<span class="notification-count" id="notificationCount">0</span>
	</a>
</div>

<!-- Notification Modal Popup -->
<div class="notification-modal" id="notificationModal">
	<div class="notification-modal-content">
		<div class="notification-header">
			<h2>Notifications</h2>
			<button class="notification-close" id="closeNotifyBtn">&times;</button>
		</div>
		<div class="notification-body" id="notificationBody">
			<div class="notification-loading">
				<i class="fas fa-spinner fa-spin"></i>
				<p>Loading notifications...</p>
			</div>
		</div>
		<div class="notification-footer">
			<a href="<?php echo base_url('student/notification'); ?>" class="notification-view-all-btn">View All Notifications</a>
		</div>
	</div>
</div>

<!-- Notification Styles -->
<style>
	.notification-bell-wrapper {
		display: inline-block;
		position: relative;
		margin-right: 20px;
	}

	.notification-bell {
		position: relative;
		font-size: 22px;
		color: #0f2a4c;
		cursor: pointer;
		transition: all 0.3s ease;
		text-decoration: none;
		display: flex;
		align-items: center;
		justify-content: center;
		width: 40px;
		height: 40px;
		border-radius: 50%;
		background: #eef4ff;
	}

	.notification-bell:hover {
		background: #dde8fb;
		transform: scale(1.05);
		color: #001f3f;
	}

	.notification-count {
		position: absolute;
		top: -5px;
		right: -5px;
		background: linear-gradient(135deg, #ff4757 0%, #ee5a6f 100%);
		color: white;
		border-radius: 50%;
		padding: 2px 6px;
		font-size: 10px;
		font-weight: bold;
		min-width: 20px;
		text-align: center;
		box-shadow: 0 2px 8px rgba(255, 71, 87, 0.3);
		display: none;
	}

	.notification-count.active {
		display: inline-block;
		animation: pulse-badge 2s infinite;
	}

	@keyframes pulse-badge {
		0%, 100% { transform: scale(1); }
		50% { transform: scale(1.2); }
	}

	/* Modal Styles */
	.notification-modal {
		position: fixed;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		background: rgba(0, 0, 0, 0.5);
		display: none;
		align-items: center;
		justify-content: center;
		z-index: 100000;
		padding: 20px;
		animation: fadeIn 0.3s ease;
	}

	.notification-modal.active {
		display: flex;
	}

	@keyframes fadeIn {
		from { opacity: 0; }
		to { opacity: 1; }
	}

	.notification-modal-content {
		background: white;
		border-radius: 16px;
		max-width: 500px;
		width: 100%;
		max-height: 80vh;
		overflow: hidden;
		box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
		display: flex;
		flex-direction: column;
		animation: slideUp 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
	}

	@keyframes slideUp {
		from {
			transform: translateY(40px);
			opacity: 0;
		}
		to {
			transform: translateY(0);
			opacity: 1;
		}
	}

	.notification-header {
		padding: 20px 24px;
		background: linear-gradient(135deg, #001f3f 0%, #0d3a68 100%);
		color: white;
		display: flex;
		justify-content: space-between;
		align-items: center;
		border-radius: 16px 16px 0 0;
	}

	.notification-header h2 {
		margin: 0;
		font-size: 20px;
		font-weight: 700;
		letter-spacing: -0.5px;
		color: #ffffff !important;
	}

	.notification-close {
		background: rgba(255, 255, 255, 0.2);
		border: none;
		color: white;
		font-size: 28px;
		cursor: pointer;
		width: 36px;
		height: 36px;
		display: flex;
		align-items: center;
		justify-content: center;
		border-radius: 50%;
		transition: all 0.2s ease;
		padding: 0;
	}

	.notification-close:hover {
		background: rgba(255, 255, 255, 0.3);
		transform: rotate(90deg);
	}

	.notification-body {
		padding: 16px;
		overflow-y: auto;
		flex: 1;
		max-height: calc(80vh - 160px);
	}

	.notification-body::-webkit-scrollbar {
		width: 6px;
	}

	.notification-body::-webkit-scrollbar-track {
		background: #f1f1f1;
	}

	.notification-body::-webkit-scrollbar-thumb {
		background: #888;
		border-radius: 3px;
	}

	.notification-body::-webkit-scrollbar-thumb:hover {
		background: #555;
	}

	.notification-loading {
		text-align: center;
		padding: 40px 20px;
		color: #999;
	}

	.notification-loading i {
		font-size: 32px;
		margin-bottom: 12px;
		color: #667eea;
	}

	.notification-item {
		display: flex;
		padding: 14px;
		margin-bottom: 10px;
		border-radius: 10px;
		background: #f9fafb;
		border-left: 4px solid #0d3a68;
		transition: all 0.3s ease;
		cursor: pointer;
	}

	.notification-item:hover {
		background: #f0f2f7;
		transform: translateX(4px);
		box-shadow: 0 4px 12px rgba(102, 126, 234, 0.1);
	}

	.notification-item-icon {
		font-size: 20px;
		width: 40px;
		height: 40px;
		background: linear-gradient(135deg, #001f3f 0%, #0d3a68 100%);
		color: white;
		border-radius: 50%;
		display: flex;
		align-items: center;
		justify-content: center;
		margin-right: 12px;
		flex-shrink: 0;
	}

	.notification-item-content {
		flex: 1;
		min-width: 0;
	}

	.notification-item-type {
		font-size: 12px;
		color: #0d3a68;
		font-weight: 700;
		text-transform: uppercase;
		letter-spacing: 0.5px;
		margin-bottom: 4px;
	}

	.notification-item-message {
		font-size: 13px;
		color: #2d3748;
		line-height: 1.4;
		word-break: break-word;
		margin-bottom: 6px;
	}

	.notification-item-time {
		font-size: 11px;
		color: #718096;
	}

	.notification-item-link {
		color: #667eea;
		text-decoration: none;
		transition: color 0.2s ease;
	}

	.notification-item-link:hover {
		color: #5568d3;
	}

	.notification-empty {
		text-align: center;
		padding: 50px 20px;
		color: #a0aec0;
	}

	.notification-empty-icon {
		font-size: 60px;
		margin-bottom: 16px;
		opacity: 0.5;
	}

	.notification-empty-text {
		font-size: 15px;
		font-weight: 500;
	}

	.notification-footer {
		padding: 14px 24px;
		border-top: 1px solid #f0f2f7;
		text-align: center;
		background: #fafbfc;
		border-radius: 0 0 16px 16px;
	}

	.notification-view-all-btn {
		color: #0d3a68;
		text-decoration: none;
		font-weight: 600;
		transition: all 0.2s ease;
		display: inline-block;
	}

	.notification-view-all-btn:hover {
		color: #001f3f;
		text-decoration: underline;
	}

	/* Mobile Responsive */
	@media (max-width: 768px) {
		.notification-modal-content {
			max-width: 95vw;
			max-height: 90vh;
			border-radius: 12px;
		}

		.notification-header {
			padding: 16px;
		}

		.notification-header h2 {
			font-size: 18px;
		}

		.notification-body {
			max-height: calc(90vh - 120px);
		}

		.notification-item {
			padding: 12px;
		}

		.notification-item-icon {
			width: 36px;
			height: 36px;
			font-size: 16px;
		}

		.notification-item-type {
			font-size: 11px;
		}

		.notification-item-message {
			font-size: 12px;
		}
	}

	@media (max-width: 480px) {
		.notification-modal {
			padding: 10px;
		}

		.notification-modal-content {
			max-height: 95vh;
		}

		.notification-item-content {
			padding-right: 8px;
		}

		.notification-header h2 {
			font-size: 16px;
		}
	}
</style>

<!-- Notification JavaScript -->
<script>
	document.addEventListener('DOMContentLoaded', function() {
		var bell = document.getElementById('notificationBell');
		var modal = document.getElementById('notificationModal');
		var closeBtn = document.getElementById('closeNotifyBtn');
		var body = document.getElementById('notificationBody');
		var count = document.getElementById('notificationCount');
		var studentId = document.getElementById('student_id').value;

		function loadNotifications() {
			body.innerHTML = '<div class="notification-loading"><i class="fas fa-spinner fa-spin"></i><p>Loading notifications...</p></div>';
			
			fetch(base_url + 'front_ajax/get_student_notifications', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded',
					'X-Requested-With': 'XMLHttpRequest'
				},
				body: 'student_id=' + encodeURIComponent(studentId)
			})
			.then(response => response.json())
			.then(data => {
				if (data.notifications && data.notifications.length > 0) {
					count.textContent = data.total;
					count.classList.add('active');
					
					var html = '';
					data.notifications.forEach(function(notif) {
						html += '<div class="notification-item">' +
							'<div class="notification-item-icon"><i class="fas fa-bell"></i></div>' +
							'<div class="notification-item-content">' +
							'<div class="notification-item-type">' + escapeHtml(notif.notification_type) + '</div>' +
							'<div class="notification-item-message">' + escapeHtml(notif.msg) + '</div>' +
							'<div class="notification-item-time">' + notif.time + '</div>' +
							'</div>' +
							'</div>';
					});
					body.innerHTML = html;
				} else {
					count.textContent = '0';
					count.classList.remove('active');
					body.innerHTML = '<div class="notification-empty">' +
						'<div class="notification-empty-icon"><i class="fas fa-inbox"></i></div>' +
						'<div class="notification-empty-text">No new notifications</div>' +
						'</div>';
				}
			})
			.catch(error => {
				console.error('Error:', error);
				body.innerHTML = '<div class="notification-empty"><div class="notification-empty-icon"><i class="fas fa-exclamation-circle"></i></div><div class="notification-empty-text">Error loading notifications</div></div>';
			});
		}

		function escapeHtml(text) {
			var map = {
				'&': '&amp;',
				'<': '&lt;',
				'>': '&gt;',
				'"': '&quot;',
				"'": '&#039;'
			};
			return text.replace(/[&<>"']/g, function(m) { return map[m]; });
		}

		bell.addEventListener('click', function(e) {
			e.preventDefault();
			modal.classList.add('active');
			loadNotifications();
		});

		closeBtn.addEventListener('click', function() {
			modal.classList.remove('active');
		});

		modal.addEventListener('click', function(e) {
			if (e.target === modal) {
				modal.classList.remove('active');
			}
		});

		// Load notification count on page load
		loadNotifications();
		
		// Refresh every 30 seconds
		setInterval(loadNotifications, 30000);
	});
</script>

       <div class="edu_admin">
	<button type="button" class="live-class-btn-new" id="openLiveClassModal" title="Join Live Class">
		<i class="fa fa-video-camera"></i>
		<span class="btn-text">Live Class</span>
		<span class="live-badge-new" id="liveClassBadge">0</span>
	</button>
</div>

<!-- Live Classes Modal -->
<div id="liveClassModal" class="educeyo-modal-new" style="display:none;">
	<div class="modal-content-new">
		<div class="modal-header-new">
			<div class="modal-title-wrapper">
				<h3><i class="fa fa-video-camera"></i> Available Live Classes</h3>
			</div>
			<button type="button" class="close-new" id="closeLiveClassModal">&times;</button>
		</div>
		<div class="modal-body-new">
			<div id="liveClassesList" class="live-classes-list-new">
				<div class="loading-spinner">
					<div class="spinner"></div>
					<p>Loading live classes...</p>
				</div>
			</div>
		</div>
	</div>
</div>

<style>
/* Live Class Button Styles */
.live-class-btn-wrapper {
	display: inline-block;
	margin-right: 20px;
	position: relative;
}

.live-class-btn-new {
	background: linear-gradient(135deg, #001f3f 0%, #0d3a68 100%);
	color: white;
	border: none;
	padding: 10px 18px;
	border-radius: 25px;
	cursor: pointer;
	font-size: 14px;
	font-weight: 600;
	display: flex;
	align-items: center;
	gap: 8px;
	transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
	position: relative;
	box-shadow: 0 4px 15px rgba(0, 31, 63, 0.35);
	overflow: hidden;
}

.live-class-btn-new::before {
	content: '';
	position: absolute;
	top: 0;
	left: -100%;
	width: 100%;
	height: 100%;
	background: rgba(255, 255, 255, 0.1);
	transition: left 0.3s ease;
	border-radius: 25px;
}

.live-class-btn-new:hover::before {
	left: 100%;
}

.live-class-btn-new:hover {
	transform: translateY(-3px);
	box-shadow: 0 6px 20px rgba(0, 31, 63, 0.45);
}

.live-class-btn-new:active {
	transform: translateY(-1px);
}

.live-class-btn-new i {
	font-size: 16px;
	animation: pulse-icon 2s ease-in-out infinite;
}

@keyframes pulse-icon {
	0%, 100% {
		opacity: 1;
		transform: scale(1);
	}
	50% {
		opacity: 0.7;
		transform: scale(1.1);
	}
}

.live-class-btn-new .btn-text {
	font-size: 14px;
	letter-spacing: 0.5px;
}

.live-badge-new {
	position: absolute;
	top: -8px;
	right: -8px;
	background: #ffb300;
	color: #08213f;
	border-radius: 50%;
	width: 24px;
	height: 24px;
	display: flex;
	align-items: center;
	justify-content: center;
	font-size: 11px;
	font-weight: bold;
	box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
	animation: badge-pulse 2s ease-in-out infinite;
}

@keyframes badge-pulse {
	0%, 100% {
		transform: scale(1);
	}
	50% {
		transform: scale(1.15);
	}
}

/* Modal Styles */
.educeyo-modal-new {
	position: fixed;
	z-index: 10000;
	left: 0;
	top: 0;
	width: 100%;
	height: 100%;
	background-color: rgba(0, 0, 0, 0.5);
	display: flex;
	align-items: center;
	justify-content: center;
	animation: fadeInModal 0.3s ease;
	backdrop-filter: blur(3px);
}

@keyframes fadeInModal {
	from {
		opacity: 0;
	}
	to {
		opacity: 1;
	}
}

.modal-content-new {
	background-color: #ffffff;
	border-radius: 12px;
	box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
	width: 90%;
	max-width: 700px;
	max-height: 85vh;
	display: flex;
	flex-direction: column;
	animation: slideUpModal 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
	overflow: hidden;
}

@keyframes slideUpModal {
	from {
		opacity: 0;
		transform: translateY(50px);
	}
	to {
		opacity: 1;
		transform: translateY(0);
	}
}

.modal-header-new {
	padding: 25px;
	background: linear-gradient(135deg, #001f3f 0%, #0d3a68 100%);
	color: white;
	display: flex;
	justify-content: space-between;
	align-items: center;
}

.modal-title-wrapper h3 {
	margin: 0;
	font-size: 20px;
	font-weight: 700;
	display: flex;
	align-items: center;
	gap: 10px;
	color: #ffffff !important;
}

.modal-title-wrapper i {
	font-size: 24px;
	animation: float-icon 3s ease-in-out infinite;
	color: #ffffff !important;
}

@keyframes float-icon {
	0%, 100% {
		transform: translateY(0);
	}
	50% {
		transform: translateY(-5px);
	}
}

.close-new {
	background: none;
	border: none;
	color: #ffffff !important;
	font-size: 32px;
	font-weight: 300;
	cursor: pointer;
	padding: 0;
	width: 40px;
	height: 40px;
	display: flex;
	align-items: center;
	justify-content: center;
	transition: transform 0.2s ease;
	border-radius: 50%;
}

.close-new:hover {
	transform: rotate(90deg);
	background: rgba(255, 255, 255, 0.2);
}

.modal-body-new {
	padding: 25px;
	overflow-y: auto;
	flex: 1;
}

.live-classes-list-new {
	display: flex;
	flex-direction: column;
	gap: 15px;
}

.loading-spinner {
	display: flex;
	flex-direction: column;
	align-items: center;
	justify-content: center;
	padding: 60px 20px;
	color: #999;
}

.spinner {
	border: 4px solid #f3f3f3;
	border-top: 4px solid #0d3a68;
	border-radius: 50%;
	width: 40px;
	height: 40px;
	animation: spin 1s linear infinite;
	margin-bottom: 15px;
}

@keyframes spin {
	0% { transform: rotate(0deg); }
	100% { transform: rotate(360deg); }
}

.live-class-card-new {
	border: 1px solid #eee;
	border-radius: 10px;
	padding: 18px;
	background: linear-gradient(135deg, #FFFFFF 0%, #F8F9FF 100%);
	transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
	border-left: 4px solid #0d3a68;
	position: relative;
	overflow: hidden;
}

.live-class-card-new::before {
	content: '';
	position: absolute;
	top: 0;
	right: -100%;
	width: 100%;
	height: 100%;
	background: rgba(13, 58, 104, 0.06);
	transition: right 0.3s ease;
}

.live-class-card-new:hover {
	border-color: #0d3a68;
	box-shadow: 0 8px 24px rgba(13, 58, 104, 0.18);
	transform: translateY(-4px);
}

.live-class-card-new:hover::before {
	right: 100%;
}

.live-class-card-new h4 {
	margin: 0 0 12px 0;
	color: #333;
	font-size: 16px;
	font-weight: 700;
	display: flex;
	align-items: center;
	gap: 10px;
}

.live-badge-live {
	display: inline-block;
	background: #0d3a68;
	color: white;
	padding: 3px 10px;
	border-radius: 20px;
	font-size: 11px;
	font-weight: bold;
	animation: blink 1.5s ease-in-out infinite;
}

@keyframes blink {
	0%, 100% {
		opacity: 1;
	}
	50% {
		opacity: 0.6;
	}
}

.class-details-grid {
	display: grid;
	grid-template-columns: 1fr 1fr;
	gap: 12px;
	margin: 15px 0;
}

.class-detail-item {
	display: flex;
	align-items: flex-start;
	gap: 10px;
	font-size: 13px;
	color: #666;
}

.class-detail-item i {
	color: #0d3a68;
	font-size: 16px;
	margin-top: 2px;
	min-width: 16px;
}

.class-detail-item strong {
	color: #333;
	font-weight: 600;
}

.join-class-btn-new {
	width: 100%;
	background: linear-gradient(135deg, #001f3f 0%, #0d3a68 100%);
	color: white;
	border: none;
	padding: 12px 20px;
	border-radius: 8px;
	cursor: pointer;
	font-size: 14px;
	font-weight: 600;
	transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
	margin-top: 12px;
	box-shadow: 0 4px 12px rgba(0, 31, 63, 0.28);
	overflow: hidden;
	position: relative;
}

.join-class-btn-new::before {
	content: '';
	position: absolute;
	top: 0;
	left: -100%;
	width: 100%;
	height: 100%;
	background: rgba(255, 255, 255, 0.15);
	transition: left 0.3s ease;
}

.join-class-btn-new:hover::before {
	left: 100%;
}

.join-class-btn-new:hover {
	transform: translateY(-2px);
	box-shadow: 0 6px 16px rgba(0, 31, 63, 0.38);
}

.join-class-btn-new:active {
	transform: translateY(0);
}

.no-classes-message {
	text-align: center;
	padding: 50px 20px;
	color: #999;
}

.no-classes-icon {
	font-size: 60px;
	color: #ddd;
	margin-bottom: 15px;
	opacity: 0.7;
}

.no-classes-message p {
	font-size: 16px;
	margin: 0;
}

@media (max-width: 768px) {
	.modal-content-new {
		width: 95%;
		max-height: 90vh;
	}

	.edu_admin {
		display: block !important;
	}
	
	.class-details-grid {
		grid-template-columns: 1fr;
	}
	
	.live-class-btn-new {
		position: relative;
		padding: 8px 12px;
		font-size: 12px;
		border-radius: 18px;
	}
	
	.live-class-btn-new .btn-text {
		display: inline;
	}

	.live-badge-new {
		top: -6px;
		right: -6px;
		width: 20px;
		height: 20px;
		font-size: 10px;
	}
}
</style>

<script>
// Live Class Modal functionality without jQuery dependency.
document.addEventListener('DOMContentLoaded', function () {
	var loadClassesTimer = null;
	var openBtn = document.getElementById('openLiveClassModal');
	var closeBtn = document.getElementById('closeLiveClassModal');
	var modal = document.getElementById('liveClassModal');
	var listEl = document.getElementById('liveClassesList');
	var badgeEl = document.getElementById('liveClassBadge');

	if (!openBtn || !closeBtn || !modal || !listEl || !badgeEl) {
		return;
	}

	function openModal() {
		modal.style.display = 'flex';
		loadLiveClasses();
		if (loadClassesTimer) {
			clearInterval(loadClassesTimer);
		}
		loadClassesTimer = setInterval(updateLiveClassesBadge, 30000);
	}

	function closeModal() {
		modal.style.display = 'none';
		if (loadClassesTimer) {
			clearInterval(loadClassesTimer);
			loadClassesTimer = null;
		}
	}

	async function fetchLiveClasses() {
		var controller = new AbortController();
		var timeoutId = setTimeout(function () {
			controller.abort();
		}, 10000);

		try {
			var response = await fetch(base_url + 'student/get_live_classes_json', {
				method: 'GET',
				headers: { 'Accept': 'application/json' },
				signal: controller.signal,
				credentials: 'same-origin'
			});

			if (!response.ok) {
				throw new Error('HTTP ' + response.status);
			}

			return await response.json();
		} finally {
			clearTimeout(timeoutId);
		}
	}

	function updateBadge(count) {
		if (count > 0) {
			badgeEl.textContent = count;
			badgeEl.style.display = 'flex';
		} else {
			badgeEl.textContent = '0';
			badgeEl.style.display = 'none';
		}
	}

	function escapeHtml(value) {
		if (value === null || value === undefined) {
			return '';
		}
		return String(value)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	function formatDate(dateString) {
		var d = new Date(dateString);
		if (isNaN(d.getTime())) {
			return escapeHtml(dateString || 'N/A');
		}
		return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
	}

	function displayLiveClasses(classes) {
		var html = '';
		for (var i = 0; i < classes.length; i++) {
			var classData = classes[i];
			var classTime = escapeHtml(classData.start_time || 'TBD');
			var batchName = escapeHtml(classData.batch_name || 'Class');
			var teacherName = escapeHtml(classData.name || 'Teacher');
			var description = escapeHtml(classData.description || 'Live Class');
			var batchId = parseInt(classData.batch_id, 10);

			html += '<div class="live-class-card-new">' +
				'<h4><i class="fa fa-play-circle" style="color:#0d3a68;"></i>' + description + '</h4>' +
				'<div class="class-details-grid">' +
				'<div class="class-detail-item"><i class="icofont-teacher"></i><div><strong>Instructor:</strong><br/>' + teacherName + '</div></div>' +
				'<div class="class-detail-item"><i class="icofont-calendar"></i><div><strong>Date:</strong><br/>' + formatDate(classData.date) + '</div></div>' +
				'<div class="class-detail-item"><i class="icofont-clock-time"></i><div><strong>Time:</strong><br/>' + classTime + '</div></div>' +
				'<div class="class-detail-item"><i class="icofont-list"></i><div><strong>Batch:</strong><br/>' + batchName + '</div></div>' +
				'</div>' +
				'<button class="join-class-btn-new" onclick="joinLiveClass(' + (isNaN(batchId) ? 0 : batchId) + ',' + parseInt(classData.type_class || 1, 10) + ')"><i class="fa fa-arrow-right" style="margin-right: 8px;"></i>Join Class</button>' +
				'</div>';
		}

		listEl.innerHTML = html;
	}

	async function loadLiveClasses() {
		listEl.innerHTML = '<div class="loading-spinner"><div class="spinner"></div><p>Loading live classes...</p></div>';
		try {
			var response = await fetchLiveClasses();
			if (response.status == 'true' && response.classes && response.classes.length > 0) {
				displayLiveClasses(response.classes);
				updateBadge(response.classes.length);
			} else {
				listEl.innerHTML = '<div class="no-classes-message"><div class="no-classes-icon"><i class="fa fa-video-camera"></i></div><p>No live classes available right now</p><p style="font-size: 12px; margin-top: 10px;">Check back later for upcoming live sessions</p></div>';
				updateBadge(0);
			}
		} catch (e) {
			console.error('Error loading live classes:', e);
			listEl.innerHTML = '<div class="no-classes-message"><div class="no-classes-icon"><i class="fa fa-exclamation-circle"></i></div><p>Error loading live classes</p><p style="font-size: 12px; margin-top: 10px;">Please try again</p></div>';
		}
	}

	async function updateLiveClassesBadge() {
		try {
			var response = await fetchLiveClasses();
			if (response.status == 'true' && response.classes && response.classes.length > 0) {
				updateBadge(response.classes.length);
			} else {
				updateBadge(0);
			}
		} catch (e) {
			updateBadge(0);
		}
	}

	openBtn.addEventListener('click', function (e) {
		e.preventDefault();
		openModal();
	});

	closeBtn.addEventListener('click', function () {
		closeModal();
	});

	window.addEventListener('click', function (e) {
		if (e.target === modal) {
			closeModal();
		}
	});

	updateLiveClassesBadge();
});

// Join live class function - Uses batch_id to set session and redirect.
function joinLiveClass(batchId, typeClass) {
	if (!batchId || parseInt(batchId, 10) <= 0) {
		return;
	}

	var safeBatchId = parseInt(batchId, 10);
	var safeTypeClass = parseInt(typeClass || 1, 10);

	if (safeTypeClass === 2) {
		window.location.href = base_url + 'class-start/' + safeBatchId;
		return;
	}

	window.location.href = base_url + 'student/start-class/' + safeBatchId;
}
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
	var topBatch = document.getElementById('topBatchSelect');
	if (!topBatch) return;
	topBatch.addEventListener('change', function () {
		var bid = String(this.value || '').trim();
		if (!bid) return;
		$.ajax({
			method: "POST",
			url: base_url + "ajaxcall/my_batchcourse",
			data: { id: bid },
			success: function(resp) {
				try {
					var j = (typeof resp === 'object') ? resp : $.parseJSON(resp);
					if (j && (j.status == '1' || j.status === 1 || j.status === true)) {
						window.location.reload(true);
					}
				} catch (e) {}
			}
		});
	});
});
</script>
		<div class="edu_admin">
		    <div class="edu_admin_inner">
                <a class="edu_admin_bar edu_admin_with_img" href="javascript:void(0);"> 
					<?php 
					echo '<img src="'.nexedu_profile_avatar_url().'" alt="" />';
					echo (isset($this->session->userdata['name']))?$this->session->userdata['name']:'';?>
					<svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px"
                    	viewBox="0 0 451.847 451.847" xml:space="preserve">
                    	<g>
                    		<path d="M225.923,354.706c-8.098,0-16.195-3.092-22.369-9.263L9.27,151.157c-12.359-12.359-12.359-32.397,0-44.751
                    			c12.354-12.354,32.388-12.354,44.748,0l171.905,171.915l171.906-171.909c12.359-12.354,32.391-12.354,44.744,0
                    			c12.365,12.354,12.365,32.392,0,44.751L248.292,345.449C242.115,351.621,234.018,354.706,225.923,354.706z"/>
                    	</g>
                    </svg>
				</a>
    			<div class="edu_admin_option">
    			    <ul>
    			        <li>
                            <a href="<?php echo base_url(); ?>student/profile"><i class="icofont-user"></i><?php echo html_escape($this->common->languageTranslator('ltr_my_profile')); ?></a>
                    	</li>
                        <li><a href="<?php echo base_url('student/my-purchases'); ?>"><i class="icofont-download"></i> My Purchases</a></li>
                    	<li>
                            <a href="javascript:;" class="edu_admin_bar"><i class="fa fa-book" aria-hidden="true"></i><?php echo html_escape($this->common->languageTranslator('ltr_my_course')); ?></a>
                           
                            <div class="edu_admin_option">
                              
                			    <ul>
                			      <?php 
                			      //$batch = $this->db_model->select_data('*,sudent_batchs.batch_id','batches use index (id)',array('batches.status'=>'1','admin_id'=>'1','student_id'=>$this->session->userdata('uid')),'','','',array('sudent_batchs','sudent_batchs.batch_id=batches.id'));
                			      $batch = $this->db_model->select_data('*,sudent_batchs.batch_id','batches use index (id)',array('batches.status'=>'1','student_id'=>$this->session->userdata('uid')),'','','',array('sudent_batchs','sudent_batchs.batch_id=batches.id'));
                			        if(!empty($batch)) {
                			        foreach($batch as $bat){?>
                			        <li>
                                     <?php 
                                        if($this->uri->segment(2)=="syllabus"){
                                            ?>
                                              <a href="<?= base_url()?>student/syllabus/<?php echo $bat['batch_id']; ?>" data-batchId="<?php echo $bat['batch_id']; ?>" data-studentId="<?php echo $bat['student_id']; ?>" class="courseData <?php if($_SESSION['batch_id']==$bat['batch_id']){echo  'active';}?>" ><?php echo $bat['batch_name']; ?></a>
                                            <?php
                                        }else{
  ?>
                                              <a href="javascript:;" data-batchId="<?php echo $bat['batch_id']; ?>" data-studentId="<?php echo $bat['student_id']; ?>" class="courseData <?php if($_SESSION['batch_id']==$bat['batch_id']){echo  'active';}?>" ><?php echo $bat['batch_name']; ?></a>
                                            <?php
                                        }
                                     ?>
                                	</li>
                                	<?php } }else{ ?>
                                	<li><a href="javascript:;"></a><?php echo html_escape($this->common->languageTranslator('ltr_no_data_msg')); ?></li>
                                	<?php } ?>
                			    </ul>
                			</div>
    				    </li>
    				    <li>
    				        <a href="javascript:void(0);" title="Logout" class="cnfmlogOutBtn"><i class="icofont-logout"></i><?php echo html_escape($this->common->languageTranslator('ltr_logout')); ?></a>
    		            </li>
    			    </ul>
    			</div>
		    </div>
		</div>
	</div>
</div>
<input type="hidden" id="base_url" value="<?php echo base_url();?>">
