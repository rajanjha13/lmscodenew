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
    <link rel="stylesheet" type="text/css" href="  https://cdn.datatables.net/responsive/2.2.9/css/responsive.bootstrap4.min.css"/>
    <link rel="stylesheet" type="text/css" href="<?php echo base_url().'assets/css/toastr.min.css';?>"/>
    <link rel="stylesheet" type="text/css" href="<?php echo base_url().'assets/css/select2.min.css';?>"/>
    <link rel="stylesheet" type="text/css" href="<?php echo base_url().'assets/css/bootstrap.min.css';?>"/> 
    <link rel="stylesheet" type="text/css" href="<?php echo base_url();?>assets/js/timepicker/bootstrap-clockpicker.min.css">
    <link rel="stylesheet" type="text/css" href="<?php echo base_url().'assets/css/magnific-popup.css';?>"/>
    <link rel="stylesheet" type="text/css" href="<?php echo base_url().'assets/css/icofont.css';?>"/>
    <link rel="stylesheet" type="text/css" href="<?php echo base_url().'assets/css/summernote.css';?>"/>
    <link rel="stylesheet" type="text/css" href="<?php echo base_url().'assets/css/admin-fonts.css';?>"/>
    <link rel="stylesheet" type="text/css" href="<?php echo base_url();?>assets/css/backend-rtl.css?<?php echo filemtime(FCPATH . 'assets/css/backend-rtl.css');?>"/>
    <link rel="stylesheet" type="text/css" href="<?php echo base_url();?>assets/css/spectrum.min.css?<?php echo filemtime(FCPATH . 'assets/css/spectrum.min.css');?>"/>                                   
    <link rel="stylesheet" type="text/css" href="<?php echo base_url();?>assets/css/backend.css?<?php echo filemtime(FCPATH . 'assets/css/backend.css');?>"/>
    <!-- Additive dashboard-only enhancement layer; legacy layouts remain intact. -->
    <link rel="stylesheet" type="text/css" href="<?php echo base_url();?>assets/css/dashboard-modern.css?<?php echo filemtime(FCPATH . 'assets/css/dashboard-modern.css');?>"/>
    <!-- favicon links -->
    <link rel="shortcut icon" type="image/x-icon" href="<?php echo html_escape($this->common->siteFavicon); ?>" />
   <?php 
        $colorsData =$this->common->theme_colors;
        $admin_themes = json_decode($colorsData[0]['admin_themes'],true);
        $teacher_themes = json_decode($colorsData[0]['teacher_themes'],true);
        $student_themes = json_decode($colorsData[0]['student_themes'],true);
        $frontend_themes = json_decode($colorsData[0]['frontend_themes'],true);
        $login_themes = json_decode($colorsData[0]['login_themes'],true);
        // print_r($frontend_themes);die;
    ?>
    <style>
        :root {
        --Primary-Color:<?php echo isset($admin_themes['admin_primary'])?$admin_themes['admin_primary']:'#4d4a81';?>;
        --Secondary-Color:<?php echo isset($admin_themes['admin_secondary'])?$admin_themes['admin_secondary']:'#f7f7fb';?> ;
        --delete-Color:<?php echo isset($admin_themes['admin_accent'])?$admin_themes['admin_accent']:'#f62d51';?> ;
        --Alternate-Text-Color:<?php echo isset($admin_themes['admin_text'])?$admin_themes['admin_text']:'#ffffff';?> ;
        --Active-icon-Color:<?php echo isset($admin_themes['admin_alternate'])?$admin_themes['admin_alternate']:'#3ac0da';?>;
         --edit-icon-Color:<?php echo isset($admin_themes['admin_header'])?$admin_themes['admin_header']:'#5fc5ff';?>;
         
        }

        /* Modern admin shell refresh (non-breaking visual overrides) */
        body {
            background: #f6f8fc;
        }
        .edu_header_sidebar {
            min-height: 100vh;
        }
        .edu_left_header {
            background: #ffffff;
            border-right: 1px solid #e6ebf2;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
        }
        .edu_admin_logo {
            background: #ffffff;
            border-bottom: 1px solid #eef2f8;
            padding-top: 16px;
            padding-bottom: 16px;
        }
        .edu_admin_header_right {
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }
        .edu_admin_header_right::-webkit-scrollbar {
            width: 5px;
        }
        .edu_admin_header_right::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 99px;
        }
        .edu_admin_menu {
            padding: 12px 10px 28px;
        }
        .edu_admin_menu > ul > li {
            margin-bottom: 4px;
        }
        .edu_admin_menu > ul > li.nex-nav-divider {
            height: 1px;
            background: #eef2f7;
            margin: 10px 8px;
            list-style: none;
        }
        .edu_admin_menu > ul > li > a {
            display: flex !important;
            align-items: center;
            gap: 12px;
            padding: 10px 14px !important;
            border-radius: 10px;
            font-size: 13.5px !important;
            font-weight: 500;
            color: #334155 !important;
            transition: background-color .18s ease, color .18s ease, box-shadow .18s ease;
            position: relative;
        }
        .edu_admin_menu > ul > li > a span {
            color: inherit;
            line-height: 1.3;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .edu_admin_menu > ul > li > a .nex-nav-icon {
            width: 22px;
            min-width: 22px;
            height: 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            color: #64748b;
            transition: color .18s ease, transform .18s ease;
        }
        .edu_admin_menu > ul > li.active > a:before,
        .edu_admin_menu > ul > li.active > a:after {
            display: none !important;
        }
        .edu_admin_menu > ul > li.active > a,
        .edu_admin_menu > ul > li > a:hover {
            background: #eef2ff !important;
            color: var(--Primary-Color, #4d4a81) !important;
            box-shadow: inset 3px 0 0 var(--Primary-Color, #4d4a81);
            font-weight: 600;
        }
        .edu_admin_menu > ul > li.active > a .nex-nav-icon,
        .edu_admin_menu > ul > li > a:hover .nex-nav-icon {
            color: var(--Primary-Color, #4d4a81);
            transform: scale(1.06);
        }
        .edu_admin_menu ul li.has_sub_menu:after {
            top: 9px !important;
            right: 10px !important;
            width: 22px !important;
            height: 22px !important;
            opacity: 0.55;
        }
        .edu_admin_menu ul li .sub-menu {
            background: #f8fafc !important;
            border-radius: 10px;
            padding: 6px !important;
            margin: 4px 0 6px !important;
            border: 1px solid #eef2f7;
        }
        .edu_admin_menu ul li .sub-menu li {
            padding: 0 !important;
            margin-bottom: 2px;
        }
        .edu_admin_menu ul li .sub-menu li:last-child {
            margin-bottom: 0;
        }
        .edu_admin_menu ul li .sub-menu li a {
            border-radius: 8px;
            padding: 8px 12px 8px 34px !important;
            font-size: 13px !important;
            font-weight: 500;
            color: #475569 !important;
            transition: background-color .15s ease, color .15s ease;
        }
        .edu_admin_menu ul li .sub-menu li a:before {
            left: 14px !important;
            top: 9px !important;
            font-size: 11px !important;
            opacity: 0.55;
        }
        .edu_admin_menu ul li .sub-menu li.active a,
        .edu_admin_menu ul li .sub-menu li a:hover {
            background: #e8eefb !important;
            color: var(--Primary-Color, #4d4a81) !important;
            font-weight: 600;
        }
        @media (min-width: 992px) {
            /* In closed state .edu_left_header is 375px wide at left: -275px, so only the rightmost 100px is visible */
            body.edu_header_closed .edu_admin_menu > ul > li > a {
                justify-content: flex-start !important;
                flex-direction: row-reverse !important;
                padding: 11px 28px 11px 14px !important;
                gap: 0 !important;
                font-size: 0 !important;
            }
            body.edu_header_closed .edu_admin_menu > ul > li > a .nex-nav-icon {
                font-size: 18px;
                width: 24px;
                min-width: 24px;
                margin: 0 !important;
            }
            body.edu_header_closed .edu_admin_menu > ul > li.active > a,
            body.edu_header_closed .edu_admin_menu > ul > li > a:hover {
                box-shadow: inset -3px 0 0 var(--Primary-Color, #4d4a81);
            }
            body.edu_header_closed .edu_header_sidebar:hover .edu_admin_header_right .edu_admin_menu > ul > li > a {
                justify-content: flex-start !important;
                flex-direction: row !important;
                padding: 10px 14px !important;
                gap: 12px !important;
                font-size: 13.5px !important;
            }
            body.edu_header_closed .edu_header_sidebar:hover .edu_admin_header_right .edu_admin_menu > ul > li.active > a,
            body.edu_header_closed .edu_header_sidebar:hover .edu_admin_header_right .edu_admin_menu > ul > li > a:hover {
                box-shadow: inset 3px 0 0 var(--Primary-Color, #4d4a81);
            }
            body.edu_header_closed .edu_header_sidebar:hover .edu_admin_header_right .edu_admin_menu > ul > li > a .nex-nav-icon {
                font-size: 15px;
                width: 22px;
                min-width: 22px;
            }
        }
        .edu_admin_right {
            background: transparent;
            padding: 24px;
        }
        .edu_dashboard_wrap .edu_dashboard_widgets .edu_color_boxes {
            border-radius: 20px;
            border: 1px solid rgba(21, 34, 67, 0.08);
            box-shadow: 0 14px 35px rgba(17, 24, 39, 0.08);
            background: #ffffff;
            transition: transform .24s ease, box-shadow .24s ease;
        }
        .edu_dashboard_wrap .edu_dashboard_widgets .edu_color_boxes:hover {
            transform: translateY(-4px);
            box-shadow: 0 18px 40px rgba(16, 55, 131, 0.16);
        }
        .edu_dashboard_wrap .edu_dash_box_data p {
            letter-spacing: .02em;
            color: #6b7488;
        }
        .edu_dashboard_wrap .edu_dash_box_data h3 {
            font-size: 30px;
            color: #172033;
            font-weight: 700;
        }
        .edu_dashboard_wrap .edu_topper_wrapper,
        .edu_dashboard_wrap .edu_admin_informationdiv.edu_main_wrapper,
        .edu_dashboard_wrap .edu_graph_wrapper,
        .edu_dashboard_wrap .edu_table_wrapper,
        .edu_dashboard_wrap .score_info_wrap .edu_admin_informationdiv {
            border-radius: 20px;
            border: 1px solid rgba(21, 34, 67, 0.08);
            box-shadow: 0 14px 34px rgba(17, 24, 39, 0.07);
            background: #ffffff;
        }
        @media (max-width: 991px) {
            .edu_admin_right {
                padding: 16px;
            }
        }
    </style>
    <script>
    // admin dashboard 
        var admin_primary = "<?php echo isset($admin_themes['admin_primary'])?$admin_themes['admin_primary']:'#4d4a81';?>";
        var admin_secondary = "<?php echo isset($admin_themes['admin_secondary'])?$admin_themes['admin_secondary']:'#f7f7fb';?>";
        var admin_accent = "<?php echo isset($admin_themes['admin_accent'])?$admin_themes['admin_accent']:'#f62d51';?>";
        var admin_text = "<?php echo isset($admin_themes['admin_text'])?$admin_themes['admin_text']:'#ffffff';?>";
        var admin_alternate = "<?php echo isset($admin_themes['admin_alternate'])?$admin_themes['admin_alternate']:'#3ac0da';?>";
        var admin_header = "<?php echo isset($admin_themes['admin_header'])?$admin_themes['admin_header']:'#5fc5ff';?>";
        
        // Teacher dashboard (theme picker page only)
        var teacher_primary = "<?php echo isset($teacher_themes['teacher_primary'])?$teacher_themes['teacher_primary']:'#4d4a81';?>";
        var teacher_secondary = "<?php echo isset($teacher_themes['teacher_secondary'])?$teacher_themes['teacher_secondary']:'#f7f7fb';?>";
        var teacher_accent = "<?php echo isset($teacher_themes['teacher_accent'])?$teacher_themes['teacher_accent']:'#f62d51';?>";
        var teacher_text = "<?php echo isset($teacher_themes['teacher_text'])?$teacher_themes['teacher_text']:'#ffffff';?>";
        var teacher_alternate = "<?php echo isset($teacher_themes['teacher_alternate'])?$teacher_themes['teacher_alternate']:'#3ac0da';?>";
        var teacher_header = "<?php echo isset($teacher_themes['teacher_header'])?$teacher_themes['teacher_header']:'#5fc5ff';?>";
        
        // Student dashboard (theme picker page only)
        var student_primary = "<?php echo isset($student_themes['student_primary'])?$student_themes['student_primary']:'#4d4a81';?>";
        var student_secondary = "<?php echo isset($student_themes['student_secondary'])?$student_themes['student_secondary']:'#f7f7fb';?>";
        var student_accent = "<?php echo isset($student_themes['student_accent'])?$student_themes['student_accent']:'#f62d51';?>";
        var student_text = "<?php echo isset($student_themes['student_text'])?$student_themes['student_text']:'#ffffff';?>";
        var student_alternate = "<?php echo isset($student_themes['student_alternate'])?$student_themes['student_alternate']:'#3ac0da';?>";
        var student_header = "<?php echo isset($student_themes['student_header'])?$student_themes['student_header']:'#5fc5ff';?>";
        
        // frontend 
        var frontend_primary = "<?php echo isset($frontend_themes['frontend_primary'])?$frontend_themes['frontend_primary']:'#4d4a81';?>";
        var frontend_secondary = "<?php echo isset($frontend_themes['frontend_secondary'])?$frontend_themes['frontend_secondary']:'#f7f7fb';?>";
        var frontend_text = "<?php echo isset($frontend_themes['frontend_text'])?$frontend_themes['frontend_text']:'#f62d51';?>";
        var frontend_alternate = "<?php echo isset($frontend_themes['frontend_alternate'])?$frontend_themes['frontend_alternate']:'#ffffff';?>";
        var frontend_header = "<?php echo isset($frontend_themes['frontend_header'])?$frontend_themes['frontend_header']:'#3ac0da';?>";
        var frontend_accent = "<?php echo isset($frontend_themes['frontend_accent'])?$frontend_themes['frontend_accent']:'#5fc5ff';?>";

        // login 
        var login_primary = "<?php echo isset($login_themes['login_primary'])?$login_themes['login_primary']:'#4d4a81';?>";
        var login_secondary = "<?php echo isset($login_themes['login_secondary'])?$login_themes['login_secondary']:'#f7f7fb';?>";
        var login_alternate = "<?php echo isset($login_themes['login_alternate'])?$login_themes['login_alternate']:'#ffffff';?>";
           
        var base_url = "<?php echo base_url();?>";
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
        var ltr_cat_updated_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_cat_updated_msg')); ?>";
        var ltr_cat_add_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_cat_add_msg')); ?>";
        var ltr_cat_name_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_cat_name_msg')); ?>";
        var ltr_cat_exists_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_cat_exists_msg')); ?>";
         var ltr_cat_delete_alert_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_cat_delete_alert_msg')); ?>";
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
        var ltr_benefit  ="<?php echo html_escape($this->common->languageTranslator('ltr_benefit')); ?>";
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
        var ltr_add_blog  ="<?php echo html_escape($this->common->languageTranslator('ltr_add_blog')); ?>";
        var ltr_no_result  ="<?php echo html_escape($this->common->languageTranslator('ltr_no_result')); ?>";
        var ltr_edit_image  ="<?php echo html_escape($this->common->languageTranslator('ltr_edit_image')); ?>";
        var ltr_add_image  ="<?php echo html_escape($this->common->languageTranslator('ltr_add_image')); ?>";
         var ltr_enter_position  ="<?php echo html_escape($this->common->languageTranslator('ltr_enter_position')); ?>";
         var ltr_add_book  ="<?php echo html_escape($this->common->languageTranslator('ltr_add_book')); ?>";
        var ltr_edit_book  ="<?php echo html_escape($this->common->languageTranslator('ltr_edit_book')); ?>";
        var ltr_add  ="<?php echo html_escape($this->common->languageTranslator('ltr_add')); ?>";
        var ltr_edit  ="<?php echo html_escape($this->common->languageTranslator('ltr_edit')); ?>";
        var ltr_add_notes  ="<?php echo html_escape($this->common->languageTranslator('ltr_add_notes')); ?>";
        var ltr_edit_notes ="<?php echo html_escape($this->common->languageTranslator('ltr_edit_notes')); ?>";
        var ltr_add_old_paper  ="<?php echo html_escape($this->common->languageTranslator('ltr_add_old_paper')); ?>";
        var ltr_edit_old_paper ="<?php echo html_escape($this->common->languageTranslator('ltr_edit_old_paper')); ?>";
        var ltr_duplicate_email ="<?php echo html_escape($this->common->languageTranslator('ltr_duplicate_email')); ?>";
        var ltr_password_same_msg ="<?php echo html_escape($this->common->languageTranslator('ltr_password_same_msg')); ?>";
        var mock_config ;
    </script>
    <?php 
        $colorsData =$this->common->theme_colors;
        $admin_themes = json_decode($colorsData[0]['admin_themes'],true);
        $teacher_themes = json_decode($colorsData[0]['teacher_themes'],true);
        $student_themes = json_decode($colorsData[0]['student_themes'],true);
        // print_r($admin_themes['admin_accent']);die;
    ?>
    <style>
        :root {
        --Primary-Color:<?php echo isset($admin_themes['admin_primary'])?$admin_themes['admin_primary']:'#4d4a81';?>;
        --Secondary-Color:<?php echo isset($admin_themes['admin_secondary'])?$admin_themes['admin_secondary']:'#f7f7fb';?> ;
        --delete-Color:<?php echo isset($admin_themes['admin_accent'])?$admin_themes['admin_accent']:'#f62d51';?> ;
        --Alternate-Text-Color:<?php echo isset($admin_themes['admin_text'])?$admin_themes['admin_text']:'#ffffff';?> ;
        --Active-icon-Color:<?php echo isset($admin_themes['admin_alternate'])?$admin_themes['admin_alternate']:'#3ac0da';?>;
         --edit-icon-Color:<?php echo isset($admin_themes['admin_header'])?$admin_themes['admin_header']:'#5fc5ff';?>;
         
        }
    </style>

<style id="nex-admin-mobile-responsive">
@media (max-width: 767px) {
  .edu_main_wrapper, .edu_dashboard_wrapper { padding: 12px !important; max-width: 100% !important; overflow-x: hidden !important; }
  .edu_admin_right { margin-left: 0 !important; width: 100% !important; }
  .dataTables_wrapper, .table-responsive { overflow-x: auto !important; -webkit-overflow-scrolling: touch; }
  .wb-hero, .hg-hero { padding: 16px !important; border-radius: 12px !important; }
  .wb-tabs, .hg-tabs { gap: 6px !important; }
  .wb-tabs .tab, .hg-tabs .tab { padding: 7px 12px !important; font-size: 12px !important; }
  .wb-quick-links { grid-template-columns: 1fr !important; }
  .edu_header_wrapper .edu_title_heading h4, .edu_header_wrapper .edu_title_heading h3 { font-size: 16px !important; }
  .modal-dialog { margin: 10px !important; }
}
</style>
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

$timezoneDB = $this->db_model->select_data('timezone','site_details',array('id'=>1));

if(isset($timezoneDB[0]['timezone']) && !empty($timezoneDB[0]['timezone'])){
    date_default_timezone_set($timezoneDB[0]['timezone']);
}

$cur_arr = explode('/',$_SERVER['REQUEST_URI']); 



$cur_arr = explode('/',$_SERVER['REQUEST_URI']);
$timezoneDB = $this->db_model->select_data('timezone','site_details',array('id'=>1));

if(isset($timezoneDB[0]['timezone']) && !empty($timezoneDB[0]['timezone'])){
    date_default_timezone_set($timezoneDB[0]['timezone']);
} 

$admin_id = $this->session->userdata('admin_id');
$teacher_id = $this->session->userdata('uid');
$condN = "admin_id = $admin_id AND teacher_id = $teacher_id AND status = 1 AND read_status = 0";
$notice_count = $this->db_model->countAll('notices use index(id)',$condN);
$logo = current($this->db_model->select_data('*','users use index (id)',array('id'=>$admin_id)));
    $lastrecord = current($this->db_model->select_data('access','users',array('id' => $this->session->userdata('uid')),1,array('id','desc')));
    $access = new stdClass();
    if(isset($lastrecord['access']) && !empty($lastrecord['access'])) {
        $decoded_access = json_decode($lastrecord['access']);
        if(is_object($decoded_access)) {
            $access = $decoded_access;
        }
    }

  
?>
<div class="edu_header_sidebar">
    <header class="edu_left_header">
        <div class="edu_admin_logo">
            <a href="<?php echo base_url().'admin/dashboard';?>"><img src="<?php echo html_escape($this->common->siteLogo); ?>" class="logoRelativeCls main_logo" alt="Logo"></a>
            <a href="#"><img src="<?php echo html_escape($this->common->siteminiLogo); ?>" class="mini_logo" alt="Minilogo"></a>
            <div class="edu_header_close responsive_btn">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
        <div class="edu_admin_header_right">
            <div class="edu_admin_menu">
                <ul>
                    <li <?php echo in_array("dashboard",$cur_arr)?'class="active"':'';?>><a href="<?php echo base_url()?>admin/dashboard">
                        <i class="fas fa-th-large nex-nav-icon"></i>
                        <span><?php echo html_escape($this->common->languageTranslator('ltr_dashboard')); ?></span>
                        </a>
                     </li>
                    <?php
                        if ((isset($access->academics) && $access->academics == '1') || $this->session->userdata['super_admin']==1){ ?>
                    <li <?php echo in_array("notice-manage",$cur_arr)?'class="active"':'';?>><a href="<?php echo base_url();?>admin/notice-manage">
                        <i class="fas fa-bullhorn nex-nav-icon"></i>
                        <span><?php echo html_escape($this->common->languageTranslator('ltr_notice_manager')); ?></span>
                        </a></li>
                        <?php } ?>
                    <li class="nex-nav-divider" aria-hidden="true"></li>
                    <?php               
                    if(isset($access->academics) || $this->session->userdata['super_admin']==1){
                    if($access->academics == '1' || $this->session->userdata['super_admin']==1){ ?>
                    <li class="has_sub_menu <?php echo (in_array("batch-manage",$cur_arr) || in_array("subject-manage",$cur_arr) || in_array("vacancy-manage",$cur_arr)||in_array("live-class",$cur_arr)||in_array("live-class-history",$cur_arr)||in_array("batch-cat-manage",$cur_arr)||in_array("batch-subcat-manage",$cur_arr)||in_array("jetsi",$cur_arr)||in_array("course-manage",$cur_arr))?'active':''; ?>">
                        <a href="javascript:void(0);" class="">
                            <i class="fas fa-graduation-cap nex-nav-icon"></i>
                            <span><?php echo html_escape($this->common->languageTranslator('ltr_academics')); ?></span>
                        </a>
                        <ul class="sub-menu">
                            <li <?php echo (in_array("create-batch-wizard",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/create-batch-wizard" style="font-weight:700;color:var(--Primary-Color);">Batch Creator Wizard</a></li>
                            <li <?php echo (in_array("batch-cat-manage",$cur_arr) )?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/batch-cat-manage"> <?php echo html_escape($this->common->languageTranslator('ltr_batch_cat_manager')); ?></a></li>
                             <li <?php echo (in_array("batch-subcat-manage",$cur_arr) )?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/batch-subcat-manage"> <?php echo html_escape($this->common->languageTranslator('ltr_batch_subcat_manager')); ?></a></li>
                            <li <?php echo (in_array("batch-manage",$cur_arr) || in_array("add-batch",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/batch-manage"> <?php echo html_escape($this->common->languageTranslator('ltr_batch_manager')); ?></a></li>
                            <li <?php echo (in_array("course-manage",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/course-manage"><?php echo html_escape($this->common->languageTranslator('ltr_manage_course')); ?></a></li>
                            <li <?php echo (in_array("subject-manage",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/subject-manage"><?php echo html_escape($this->common->languageTranslator('ltr_subject_manager')); ?></a></li>
                            <li <?php echo (in_array("live-class",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/live-class"><?php echo html_escape($this->common->languageTranslator('ltr_live_class')); ?></a></li>
                            <li <?php echo (in_array("jetsi",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin_profile/jetsi"><?php echo html_escape($this->common->languageTranslator('ltr_Jetsi_Meet'));?></a></li>
                            <li <?php echo (in_array("live-class-history",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/live-class-history"><?php echo html_escape($this->common->languageTranslator('ltr_live_class_history'));?></a></li>
                        </ul>
                    </li>
                    <?php if(isset($access->video_lecture) || $this->session->userdata['super_admin']==1){
                    if($access->video_lecture == '1' || $this->session->userdata['super_admin']==1){?>
                    <li <?php echo (in_array("video-manage",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/video-manage">
                        <i class="fas fa-play-circle nex-nav-icon"></i>
                        <span><?php echo html_escape($this->common->languageTranslator('ltr_video_lecture_manager'));?></span>
                         </a>
                     </li>
                    <li <?php echo (in_array("video-view-policy",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/video-view-policy">
                        <i class="fas fa-shield-alt nex-nav-icon"></i>
                        <span>Video View Policies</span>
                    </a></li>
                    <li <?php echo (in_array("homework-manage",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/homework-manage">
                        <i class="fas fa-clipboard-list nex-nav-icon"></i>
                        <span>Homework Manager</span>
                    </a></li>
                     <?php }} ?>
                    <?php if(isset($access->library_manager) || $this->session->userdata['super_admin']==1){
                    if($access->library_manager == '1' || $this->session->userdata['super_admin']==1){ ?>
                    <!--library section new-->
                    <li class="has_sub_menu <?php echo (in_array("book-manage",$cur_arr) || in_array("notes-manage",$cur_arr))?'active':''; ?>">
                        <a href="javascript:void(0);">
                             <i class="fas fa-book nex-nav-icon"></i>
                            <span><?php echo html_escape($this->common->languageTranslator('ltr_library_manager'));?></span>
                       </a>
                        <ul class="sub-menu">
                            <li <?php echo (in_array("book-manage",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/book-manage"><?php echo html_escape($this->common->languageTranslator('ltr_books'));?></a></li>
                            <li <?php echo ( in_array("notes-manage",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/notes-manage"><?php echo html_escape($this->common->languageTranslator('ltr_notes'));?></a></li>
                        </ul>
                    </li>
                    <?php }} ?>
                    <?php if($this->session->userdata('role') == '1'){ ?>
                    <li class="<?php echo in_array('free-library',$cur_arr)?'active':''; ?>">
                        <a href="<?php echo base_url('admin/free-library'); ?>">
                            <i class="fas fa-book-open nex-nav-icon"></i>
                            <span>E - Library</span>
                        </a>
                    </li>
                    <?php } ?>
                    <?php /* E - Library (free-books manager): library_manager or super_admin when not institute role 1 — same cohort allowed by Ajaxcall::_library_guard. */
                    if ($this->session->userdata('role') != '1'
                        && ($this->session->userdata['super_admin']==1
                            || (isset($access) && isset($access->library_manager) && $access->library_manager == '1'))) { ?>
                    <li class="<?php echo in_array('free-library',$cur_arr)?'active':''; ?>">
                        <a href="<?php echo base_url('admin/free-library'); ?>">
                            <i class="fas fa-book-open nex-nav-icon"></i>
                            <span>E - Library</span>
                        </a>
                    </li>
                    <?php } ?>
                    <?php if(isset($access->exam) || $this->session->userdata['super_admin']==1){
                    if($access->exam == '1' || $this->session->userdata['super_admin']==1){ ?>
                    <li class="has_sub_menu <?php echo (in_array("create-paper",$cur_arr) || in_array("exam-manage",$cur_arr) || in_array("mock-result",$cur_arr) || in_array("practice-result",$cur_arr) || in_array("test-results",$cur_arr) || in_array("mcq",$cur_arr))?'active':''; ?>">
                        <a href="javascript:void(0);" class="">
                            <i class="fas fa-file-alt nex-nav-icon"></i>
                            <span><?php echo html_escape($this->common->languageTranslator('ltr_exam'));?></span>
                        </a>
                        <ul class="sub-menu">
                            <li <?php echo (in_array("mcq",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/mcq"><i class="fa fa-tasks" style="margin-right:6px;font-size:.8rem;"></i>MCQ Tests (V2)</a></li>
                            <li <?php echo (in_array("progress-report",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/progress-report"><i class="fa fa-chart-bar" style="margin-right:6px;font-size:.8rem;"></i>Progress Report</a></li>
                        </ul>
                    </li> 
                    <?php }} ?>
                    <li class="nex-nav-divider" aria-hidden="true"></li>
                    <?php if(isset($access->student_manage) || $this->session->userdata['super_admin']==1){
                    if($access->student_manage == '1' || $this->session->userdata['super_admin']==1){ ?>
                    <li class="has_sub_menu <?php echo (in_array("add-student",$cur_arr) || in_array("student-manage",$cur_arr))?'active':''; ?>"><a href="javascript:void(0);">
                        <i class="fas fa-user-graduate nex-nav-icon"></i>
                        <span><?php echo html_escape($this->common->languageTranslator('ltr_student_manager'));?></span>
                        </a>
                        <ul class="sub-menu">
                            <li <?php echo (in_array("add-student",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/add-student"><?php echo html_escape($this->common->languageTranslator('ltr_add_student'));?></a></li>
                            
                            <li <?php echo (in_array("student-manage",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/student-manage"><?php echo html_escape($this->common->languageTranslator('ltr_manage_students'));?></a></li>
                            <li <?php echo (in_array("sales-orders",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/sales-orders">Storefront Orders</a></li>
                        </ul> 
                    </li>
                    <?php }} ?>
                    <?php if(isset($access->teacher_manager) || $this->session->userdata['super_admin']==1){
                    if($access->teacher_manager == '1' || $this->session->userdata['super_admin']==1){ ?>
                    <li class="has_sub_menu <?php echo (in_array("teacher-manage",$cur_arr))?'active':''; ?>">
                        <a href="javascript:void(0);">
                            <i class="fas fa-chalkboard-teacher nex-nav-icon"></i>
                            <span><?php echo html_escape($this->common->languageTranslator('ltr_teacher_manager'));?></span>
                       </a>
                        <ul class="sub-menu">
                            <li <?php echo (in_array("teacher-manage",$cur_arr) || in_array("teacher-academic-record",$cur_arr) || in_array("teacher-progress",$cur_arr) || in_array("teacher-notice",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/teacher-manage"><?php echo html_escape($this->common->languageTranslator('ltr_manage_teachers'));?></a></li>
                        </ul>
                    </li>
                    <?php }} ?>
                    <li class="nex-nav-divider" aria-hidden="true"></li>
                    <?php }}
                    /* Sales group — only super_admin / role 1 sees this. */
                    if($this->session->userdata('role') == '1'){
                    ?>
                    <li class="has_sub_menu <?php echo (in_array('sales-dashboard',$cur_arr) || in_array('sales-orders',$cur_arr) || in_array('sales-deliveries',$cur_arr) || in_array('sales-order',$cur_arr) || in_array('soft-copy-products',$cur_arr))?'active':''; ?>">
                        <a href="javascript:void(0);">
                            <i class="fas fa-rupee-sign nex-nav-icon"></i>
                            <span>Sales</span>
                        </a>
                        <ul class="sub-menu">
                            <li <?php echo in_array('sales-dashboard',$cur_arr) ? 'class="active"' : ''; ?>>
                                <a href="<?php echo base_url('admin/sales-dashboard'); ?>">Dashboard</a>
                            </li>
                            <li <?php echo in_array('sales-orders',$cur_arr) ? 'class="active"' : ''; ?>>
                                <a href="<?php echo base_url('admin/sales-orders'); ?>">All orders</a>
                            </li>
                            <li <?php echo in_array('sales-deliveries',$cur_arr) ? 'class="active"' : ''; ?>>
                                <a href="<?php echo base_url('admin/sales-deliveries'); ?>">Home deliveries</a>
                            </li>
                            <li <?php echo in_array('coupons',$cur_arr) ? 'class="active"' : ''; ?>>
                                <a href="<?php echo base_url('admin/coupons'); ?>">Coupons</a>
                            </li>
                        </ul>
                    </li>
                    <?php }
                    /* Website & Growth — only super_admin / role 1 sees this. */
                    if($this->session->userdata('role') == '1'){
                    ?>
                    <li class="has_sub_menu <?php echo (in_array('website-builder',$cur_arr) || in_array('home-gallery',$cur_arr) || in_array('super-profile',$cur_arr) || in_array('marketing',$cur_arr))?'active':''; ?>">
                        <a href="javascript:void(0);">
                            <i class="fas fa-globe nex-nav-icon"></i>
                            <span>Website</span>
                        </a>
                        <ul class="sub-menu">
                            <li <?php echo in_array('website-builder',$cur_arr)?'class="active"':''; ?>>
                                <a href="<?php echo base_url('admin/website-builder'); ?>">Website Builder</a>
                            </li>
                            <li <?php echo in_array('home-gallery',$cur_arr)?'class="active"':''; ?>>
                                <a href="<?php echo base_url('admin/home-gallery'); ?>">Banners &amp; Gallery</a>
                            </li>
                            <li <?php echo in_array('super-profile',$cur_arr)?'class="active"':''; ?>>
                                <a href="<?php echo base_url('admin/super-profile'); ?>">Super Profile</a>
                            </li>
                            <li <?php echo in_array('marketing',$cur_arr)?'class="active"':''; ?>>
                                <a href="<?php echo base_url('admin/marketing'); ?>">Marketing &amp; Pixels</a>
                            </li>
                        </ul>
                    </li>
                    <?php } ?>
                    <?php /* Blog group — only super_admin / role 1 sees this. */
                    if($this->session->userdata('role') == '1'){
                    ?>
                    <li class="has_sub_menu <?php echo (in_array('blog-posts',$cur_arr) || in_array('blog-categories',$cur_arr) || in_array('blog-tags',$cur_arr) || in_array('blog-edit',$cur_arr))?'active':''; ?>">
                        <a href="javascript:void(0);">
                            <i class="fas fa-newspaper nex-nav-icon"></i>
                            <span>Blog</span>
                        </a>
                        <ul class="sub-menu">
                            <li <?php echo in_array('blog-posts',$cur_arr) ? 'class="active"' : ''; ?>>
                                <a href="<?php echo base_url('admin/blog-posts'); ?>">All posts</a>
                            </li>
                            <li <?php echo in_array('blog-edit',$cur_arr) ? 'class="active"' : ''; ?>>
                                <a href="<?php echo base_url('admin/blog-edit'); ?>">+ New post</a>
                            </li>
                            <li <?php echo in_array('blog-categories',$cur_arr) ? 'class="active"' : ''; ?>>
                                <a href="<?php echo base_url('admin/blog-categories'); ?>">Categories</a>
                            </li>
                            <li <?php echo in_array('blog-tags',$cur_arr) ? 'class="active"' : ''; ?>>
                                <a href="<?php echo base_url('admin/blog-tags'); ?>">Tags</a>
                            </li>
                        </ul>
                    </li>


                    <?php } ?>
                    <?php if(isset($access->gallary_manage) || $this->session->userdata['super_admin']==1){
                    if($access->gallary_manage == '1' || $this->session->userdata['super_admin']==1){?>
                    <li <?php echo (in_array("gallery-manage",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/gallery-manage">
                        <i class="fas fa-images nex-nav-icon"></i>
                        <span><?php echo html_escape($this->common->languageTranslator('ltr_gallery_manager'));?></span>
                        </a>
                    </li>
                    <?php }} ?>
                    <li class="nex-nav-divider" aria-hidden="true"></li>
                    <?php if(isset($access->device_manage) || $this->session->userdata['super_admin']==1){
    if($access->device_manage == '1' || $this->session->userdata['super_admin']==1){ ?>
    <li class="treeview <?php echo (in_array('device-setting',$cur_arr) || in_array('device-lock',$cur_arr) || in_array('device-manage',$cur_arr))?'active':''; ?>">
        <a href="javascript:;">
            <i class="fas fa-mobile-alt nex-nav-icon"></i>
            <span><?php echo html_escape($this->common->languageTranslator('ltr_device_manage'));?></span>
        </a>
        <ul class="sub-menu">
            <li <?php echo (in_array('device-lock',$cur_arr) || in_array('device-setting',$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/device-lock">Device Lock</a></li>
            <li <?php echo (in_array('device-manage',$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/device-manage">Device Manage</a></li>
        </ul>
    </li>
                    <?php }} ?>
                    <?php 
                        // print_r($_SESSION);
                    if($this->session->userdata('super_admin')==1 && $this->session->userdata('role')==1){
                        ?>
                            <li <?php echo in_array("certificate",$cur_arr)?'class="active"':'';?>><a href="<?php echo base_url();?>admin/certificate">
                                <i class="fas fa-certificate nex-nav-icon"></i>
                                <span><?php echo html_escape($this->common->languageTranslator('ltr_certificate'));?></span>
                                </a></li>
                                <li <?php echo in_array("themes-option",$cur_arr)?'class="active"':'';?>><a href="<?php echo base_url();?>themes-option">
                                <i class="fas fa-palette nex-nav-icon"></i>
                                <span><?php echo html_escape($this->common->languageTranslator('ltr_themes_option'));?></span>
                                </a></li>
                        <?php 
                    }
                ?>
                    <?php if($this->session->userdata['super_admin']==1){ ?>
                            
                            <li <?php echo in_array("manage-admin",$cur_arr)?'class="active"':'';?>><a href="<?php echo base_url().$profile;?>admin/manage-admin">
                            
                            <i class="fas fa-user-shield nex-nav-icon"></i>
                                <span><?php echo html_escape($this->common->languageTranslator('ltr_manager_admin')); ?></span>
                                </a>
                            </li>
                            
                 <?php  } ?>
                    <?php if($_SESSION['super_admin']==1){?>
                    <li <?php echo (in_array("timezone",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/timezone">
                        <i class="fas fa-clock nex-nav-icon"></i>
                            <span><?php echo html_escape($this->common->languageTranslator('ltr_set_time_zone'));?></span>
                       </a>
                    </li>
                    <?php }?>
                    <?php if($_SESSION['super_admin']==1){
                    ?>
                
                <li class="has_sub_menu <?php echo (in_array("general-settings",$cur_arr) || in_array("site-settings",$cur_arr) || in_array("zoho-payments",$cur_arr) || in_array("language-settings",$cur_arr) || in_array("email-settings",$cur_arr) || in_array("welcome-email",$cur_arr) || in_array("firebase-settings",$cur_arr) || in_array("google-drive-settings",$cur_arr) || in_array("default-batch-settings",$cur_arr))?'active':''; ?>"><a href="javascript:void(0);">
                    <i class="fas fa-cog nex-nav-icon"></i>
                    <span><?php echo html_escape($this->common->languageTranslator('ltr_general_settings'));?></span>
                    </a>
                    <ul class="sub-menu">
                        <li <?php echo (in_array("site-settings",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/site-settings">Site Settings (Logo &amp; Title)</a></li>
                        <li <?php echo (in_array("zoho-payments",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/zoho-payments">Payments (Razorpay / Zoho)</a></li>
                        <li <?php echo (in_array("language-settings",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/language-settings"><?php echo html_escape($this->common->languageTranslator('ltr_language_settings'));?></a></li>
                        <li <?php echo (in_array("email-settings",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/email-settings"><?php echo html_escape($this->common->languageTranslator('ltr_email_settings'));?></a></li>
                        <li <?php echo (in_array("welcome-email",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/welcome-email"><?php echo html_escape($this->common->languageTranslator('ltr_welcome_email_settings'));?></a></li>
                        <li <?php echo (in_array("firebase-settings",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/firebase-settings"><?php echo html_escape($this->common->languageTranslator('ltr_firebase_settings'));?></a></li>
                        <li <?php echo (in_array("google-drive-settings",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/google-drive-settings">Google Drive Storage</a></li>
                        <li <?php echo (in_array("default-batch-settings",$cur_arr))?'class="active"':''; ?>><a href="<?php echo base_url();?>admin/default-batch-settings">Auto-Enroll Batch</a></li>
                    </ul> 
                </li>
                    <?php
                }?>
                </ul>
        </div>  
    </div>
    </header>
</div>
<div class="edu_admin_header edu_top_header">
    <div class="edu_header_left">
        <div class="edu_header_close">
            <span></span>
            <span></span>
            <span></span>
        </div>
        
        <div class="edu_page_title">
    <p><?php if(isset($title) && !empty($title)){ echo html_escape($title);}?></p>
        </div>

    </div>
    
    <div class="edu_admin_header_info">
        <div class="edu_responsive_search">
            <a href="javascript:void(0);" class="edu_srch_btn">
                <i class="icofont-search"></i>
            </a>
        </div>
       
        <div class="edu_admin">
            <div class="edu_admin_inner">
                <?php if($this->session->userdata('role') == '1'){  ?> 
                    <a class="edu_admin_bar" href="javascript:void(0);"> <span class="icofont-user-alt-4"></span><?php echo (isset($this->session->userdata['name']))?$this->session->userdata['name']:'';?>
                        <svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px"
                            viewBox="0 0 451.847 451.847" style="enable-background:new 0 0 451.847 451.847;"
                             xml:space="preserve">
                            <g>
                                <path d="M225.923,354.706c-8.098,0-16.195-3.092-22.369-9.263L9.27,151.157c-12.359-12.359-12.359-32.397,0-44.751
                                    c12.354-12.354,32.388-12.354,44.748,0l171.905,171.915l171.906-171.909c12.359-12.354,32.391-12.354,44.744,0
                                    c12.365,12.354,12.365,32.392,0,44.751L248.292,345.449C242.115,351.621,234.018,354.706,225.923,354.706z"/>
                            </g>
                        </svg>
                    </a>
                <?php } ?>
                <div class="edu_admin_option">
                    <?php if($this->session->userdata('role') == '1'){  ?> 
                        <a href="<?php echo base_url(); ?>admin/change-password"><i class="icofont-user"></i><?php echo html_escape($this->common->languageTranslator('ltr_change_password'));?></a>
                    <?php } ?>
                    <a href="javascript:void(0);" title="Logout" class="cnfmlogOutBtn"><i class="icofont-logout"></i><span><?php echo html_escape($this->common->languageTranslator('ltr_logout'));?></span></a>
                </div>
            </div>
        </div>
    </div>
    
</div>
<input type="hidden" id="base_url" value="<?php echo base_url();?>">
